<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\PendingRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class SigninController extends Controller
{
    public function maanSigninLogin(Request $request)
    {
        $email = strtolower(trim((string) $request->input('email')));
        $password = (string) $request->input('password');
        $returnUrl = $request->input('return_to') ?: session()->pull('url.intended');

        // Staff (admin / super admin / editors / writers) sign in first and go straight to modern dashboard.
        $staff = \App\Models\User::where('email', $email)->first();
        if ($staff && (int) $staff->is_active !== 0 && \Illuminate\Support\Facades\Hash::check($password, $staff->password)) {
            Auth::guard('web')->login($staff);
            $request->session()->regenerate();
            if ($returnUrl) {
                return redirect($returnUrl);
            }
            return redirect()->intended(route('admin.dashboard'));
        }

        $credentials = ['email' => $email, 'password' => $password];

        if (Auth::guard('maanuser')->attempt($credentials)) {
            $request->session()->regenerate();
            Session::flash('message', 'Welcome back to Nahau Africa!');
            if ($returnUrl) {
                return redirect($returnUrl);
            }
            return redirect()->intended(route('account.dashboard'));
        }

        // If the user started registering but hasn't verified their 6-digit email OTP yet, guide them back to Verify.
        if ($email !== '' && PendingRegistration::where('email', $email)->exists()) {
            $request->session()->put('nahau_verify_email', $email);
            return redirect()->back()
                ->withInput(['email' => $email])
                ->with('nahau_panel', 'verify')
                ->with('nahau_verify_email', $email)
                ->withErrors(['code' => __('Please verify your email address using the 6-digit code sent to your inbox before signing in.')]);
        }

        \App\Nahau\Audit::log('login_failed', null, 'Kuingia kumeshindwa: ' . $email, null, 'web');
        $this->setError('Invalid Email or Password !');
        return redirect()->back()->withInput(['email' => $email])->with('nahau_panel', 'login');
    }

    public function maanSignout()
    {
        // Reader sign out: leave both guards and drop the whole session, so the menu really shows signed-out.
        \Illuminate\Support\Facades\Auth::guard('maanuser')->logout();
        \Illuminate\Support\Facades\Auth::guard('web')->logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();
        return redirect('/')->with('message', 'Umetoka kwa usalama. Karibu tena!')->with('type', 'success');
    }
}
