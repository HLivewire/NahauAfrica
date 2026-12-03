<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Mail\EmailVerificationCodeMail;
use App\Models\Maanuser;
use App\Models\PendingRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Throwable;

class SignupController extends Controller
{
    public const OTP_EXPIRY_MINUTES = 10;
    public const OTP_MAX_ATTEMPTS = 5;
    public const OTP_RESEND_COOLDOWN_SECONDS = 60;

    /**
     * Step 1: Validate registration details (email only, no phone),
     * generate a cryptographically random 6-digit OTP, store pending registration
     * with a fast constant-time HMAC-SHA256 OTP hash, and dispatch the email cleanly.
     */
    public function maanSignupStore(Request $request)
    {
        $normalizedEmail = strtolower(trim((string) $request->input('email')));
        $request->merge(['email' => $normalizedEmail]);

        $validator = Validator::make($request->all(), [
            'first_name' => 'required|string|min:2|max:100',
            'last_name' => 'required|string|min:2|max:100',
            'email' => 'required|string|email:rfc|max:191|unique:maanusers,email',
            'password' => 'required|string|min:6|max:128|confirmed',
        ], [
            'email.unique' => __('An account with this email already exists. Please sign in instead.'),
            'password.confirmed' => __('The password confirmation does not match.'),
            'password.min' => __('Password must be at least 6 characters.'),
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => $validator->errors()->first(),
                    'errors' => $validator->errors(),
                ], 422);
            }

            return redirect()->back()
                ->withErrors($validator)
                ->withInput($request->except('password', 'password_confirmation'))
                ->with('nahau_panel', 'register');
        }

        // Opportunistically clean up stale abandoned pending registrations (~10% of requests).
        if (random_int(1, 10) === 1) {
            PendingRegistration::where('expires_at', '<', now()->subHours(24))->delete();
        }

        $firstName = trim((string) $request->input('first_name'));
        $lastName = trim((string) $request->input('last_name'));
        $code = $this->generateOtpCode();

        try {
            PendingRegistration::updateOrCreate(
                ['email' => $normalizedEmail],
                [
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'password' => Hash::make((string) $request->input('password')),
                    'code_hash' => $this->hashOtp($normalizedEmail, $code),
                    'attempts' => 0,
                    'expires_at' => now()->addMinutes(self::OTP_EXPIRY_MINUTES),
                    'last_sent_at' => now(),
                ]
            );

            $this->deliverVerificationEmail($normalizedEmail, $firstName, $code);
        } catch (Throwable $e) {
            report($e);

            $errorMsg = __('We could not send the verification email right now. Please check your email address and try again.');
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => $errorMsg,
                ], 500);
            }

            return redirect()->back()
                ->withErrors(['email' => $errorMsg])
                ->withInput($request->except('password', 'password_confirmation'))
                ->with('nahau_panel', 'register');
        }

        $request->session()->put('nahau_verify_email', $normalizedEmail);

        $notice = __('We sent a 6-digit verification code to :email.', ['email' => $normalizedEmail]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'email' => $normalizedEmail,
                'cooldown' => self::OTP_RESEND_COOLDOWN_SECONDS,
                'expires_in' => self::OTP_EXPIRY_MINUTES * 60,
                'message' => $notice,
            ]);
        }

        return redirect()->back()
            ->with('nahau_panel', 'verify')
            ->with('nahau_verify_email', $normalizedEmail)
            ->with('nahau_notice', $notice);
    }

    /**
     * Step 2: Verify the 6-digit OTP code. If valid, atomically create the verified
     * Maanuser account (without auto-login) and direct the drawer to the Login panel
     * with the user's email pre-filled.
     */
    public function verifyCode(Request $request)
    {
        $normalizedEmail = strtolower(trim((string) ($request->input('email') ?: $request->session()->get('nahau_verify_email'))));
        $code = preg_replace('/\D+/', '', (string) $request->input('code'));

        $validator = Validator::make(
            ['email' => $normalizedEmail, 'code' => $code],
            [
                'email' => 'required|email',
                'code' => 'required|digits:6',
            ],
            [
                'code.required' => __('Please enter the 6-digit verification code.'),
                'code.digits' => __('The verification code must be exactly 6 numbers.'),
            ]
        );

        if ($validator->fails()) {
            return $this->verifyFail($request, $validator->errors()->first(), 422, ['errors' => $validator->errors()]);
        }

        $pending = PendingRegistration::where('email', $normalizedEmail)->first();

        if (! $pending) {
            if (Maanuser::where('email', $normalizedEmail)->exists()) {
                $request->session()->forget('nahau_verify_email');
                $msg = __('Your email is already verified. Please enter your password to sign in.');
                return $this->verifySuccess($request, $normalizedEmail, $msg);
            }

            return $this->verifyFail(
                $request,
                __('No pending verification found for this email. Please create your account again.'),
                422
            );
        }

        if ($pending->expires_at && $pending->expires_at->isPast()) {
            return $this->verifyFail(
                $request,
                __('This verification code has expired. Please click "Resend code" to receive a new one.'),
                422,
                ['expired' => true]
            );
        }

        if ($pending->attempts >= self::OTP_MAX_ATTEMPTS) {
            return $this->verifyFail(
                $request,
                __('Too many incorrect attempts. Please click "Resend code" for a fresh verification code.'),
                429,
                ['locked' => true]
            );
        }

        if (! $this->verifyOtpHash($normalizedEmail, $code, (string) $pending->code_hash)) {
            $pending->increment('attempts');
            $remaining = max(0, self::OTP_MAX_ATTEMPTS - (int) $pending->attempts);

            $msg = $remaining > 0
                ? __('Invalid verification code. :count attempts remaining.', ['count' => $remaining])
                : __('Too many incorrect attempts. Please click "Resend code" to get a new code.');

            return $this->verifyFail($request, $msg, 422, ['remaining' => $remaining]);
        }

        // Valid 6-digit OTP -> Atomically create verified user and remove pending record.
        DB::transaction(function () use ($normalizedEmail) {
            $lockedPending = PendingRegistration::where('email', $normalizedEmail)->lockForUpdate()->first();
            if (! $lockedPending) {
                return;
            }

            if (! Maanuser::where('email', $normalizedEmail)->exists()) {
                $user = new Maanuser();
                $user->first_name = $lockedPending->first_name;
                $user->last_name = $lockedPending->last_name;
                $user->email = $lockedPending->email;
                $user->email_verified_at = now();
                $user->password = $lockedPending->password; // Already bcrypt-hashed
                $user->save();
            }

            $lockedPending->delete();
        });

        $request->session()->forget(['nahau_verify_email', 'url.intended']);

        $successMsg = __('Email verified! Enter your password to sign in.');
        return $this->verifySuccess($request, $normalizedEmail, $successMsg);
    }

    /**
     * Resend a fresh 6-digit OTP code with server-side cooldown enforcement.
     */
    public function resendCode(Request $request)
    {
        $normalizedEmail = strtolower(trim((string) ($request->input('email') ?: $request->session()->get('nahau_verify_email'))));

        if ($normalizedEmail === '' || ! filter_var($normalizedEmail, FILTER_VALIDATE_EMAIL)) {
            return $this->verifyFail($request, __('Please enter your registration details again.'), 422);
        }

        $pending = PendingRegistration::where('email', $normalizedEmail)->first();
        if (! $pending) {
            return $this->verifyFail($request, __('No pending registration found for this email. Please create your account again.'), 404);
        }

        $elapsed = $pending->last_sent_at
            ? (now()->getTimestamp() - $pending->last_sent_at->getTimestamp())
            : self::OTP_RESEND_COOLDOWN_SECONDS;
        if ($elapsed < self::OTP_RESEND_COOLDOWN_SECONDS) {
            $wait = self::OTP_RESEND_COOLDOWN_SECONDS - max(0, $elapsed);
            return $this->verifyFail(
                $request,
                __('Please wait :seconds seconds before requesting a new code.', ['seconds' => $wait]),
                429,
                ['cooldown' => $wait]
            );
        }

        $code = $this->generateOtpCode();

        try {
            $pending->code_hash = $this->hashOtp($normalizedEmail, $code);
            $pending->attempts = 0;
            $pending->expires_at = now()->addMinutes(self::OTP_EXPIRY_MINUTES);
            $pending->last_sent_at = now();
            $pending->save();

            $this->deliverVerificationEmail($normalizedEmail, $pending->first_name, $code);
        } catch (Throwable $e) {
            report($e);
            return $this->verifyFail($request, __('Could not send a new verification email right now. Please try again.'), 500);
        }

        $msg = __('A new 6-digit verification code has been sent to :email.', ['email' => $normalizedEmail]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'email' => $normalizedEmail,
                'cooldown' => self::OTP_RESEND_COOLDOWN_SECONDS,
                'message' => $msg,
            ]);
        }

        return redirect()->back()
            ->with('nahau_panel', 'verify')
            ->with('nahau_verify_email', $normalizedEmail)
            ->with('nahau_notice', $msg);
    }

    /**
     * Deliver OTP email with minimal user-facing latency:
     * - Under PHP-FPM / FastCGI (Laravel Cloud, Nginx), dispatches afterResponse() so
     *   the HTTP JSON response flushes to Android/iOS immediately (~0.4s) while Gmail SMTP
     *   completes right afterward in the same worker without needing a separate queue daemon.
     * - In CLI/local server or unit tests, sends directly so errors surface immediately.
     */
    private function deliverVerificationEmail(string $email, string $firstName, string $code): void
    {
        $mailable = new EmailVerificationCodeMail($firstName, $code, self::OTP_EXPIRY_MINUTES);

        if (function_exists('fastcgi_finish_request') && ! app()->runningUnitTests()) {
            dispatch(static function () use ($email, $mailable): void {
                try {
                    Mail::to($email)->send($mailable);
                } catch (Throwable $e) {
                    report($e);
                }
            })->afterResponse();
            return;
        }

        Mail::to($email)->send($mailable);
    }

    /**
     * Generate a cryptographically secure 6-digit numeric OTP code (000000 - 999999).
     */
    private function generateOtpCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Fast, constant-time, unforgeable HMAC-SHA256 hash keyed with APP_KEY (~0.01ms vs ~500ms bcrypt).
     */
    private function hashOtp(string $email, string $code): string
    {
        return 'hmac:' . hash_hmac('sha256', strtolower(trim($email)) . '|' . $code, (string) config('app.key'));
    }

    /**
     * Constant-time OTP verification supporting both HMAC-SHA256 and legacy bcrypt hashes.
     */
    private function verifyOtpHash(string $email, string $code, string $storedHash): bool
    {
        if (str_starts_with($storedHash, 'hmac:')) {
            return hash_equals($storedHash, $this->hashOtp($email, $code));
        }

        return Hash::check($code, $storedHash);
    }

    private function verifySuccess(Request $request, string $email, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'email' => $email,
                'message' => $message,
            ]);
        }

        return redirect()->back()
            ->with('nahau_panel', 'login')
            ->withInput(['email' => $email])
            ->with('nahau_notice', $message);
    }

    private function verifyFail(Request $request, string $message, int $status = 422, array $extra = [])
    {
        if ($request->expectsJson()) {
            return response()->json(array_merge([
                'ok' => false,
                'message' => $message,
            ], $extra), $status);
        }

        return redirect()->back()
            ->with('nahau_panel', 'verify')
            ->withErrors(['code' => $message]);
    }
}
