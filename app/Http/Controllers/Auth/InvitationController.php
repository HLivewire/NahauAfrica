<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Nahau\Panel;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class InvitationController extends Controller
{
    public function acceptForm(string $token)
    {
        $user = User::where('invitation_token', $token)->first();

        if (! $user) {
            return redirect('/')->with('message', 'This invitation link is invalid or has already been used.')->with('type', 'error');
        }

        // Check if token expired (7 days)
        if ($user->invitation_sent_at && Carbon::parse($user->invitation_sent_at)->addDays(7)->isPast()) {
            return redirect('/')->with('message', 'This invitation has expired (valid for 7 days). Please contact the administrator.')->with('type', 'error');
        }

        $roleName = Panel::roleName($user);

        return view('auth.accept-invitation', [
            'user' => $user,
            'token' => $token,
            'roleName' => $roleName,
        ]);
    }

    public function acceptStore(Request $request, string $token)
    {
        $user = User::where('invitation_token', $token)->first();

        if (! $user) {
            return redirect('/')->with('message', 'This invitation link is invalid or has expired.')->with('type', 'error');
        }

        $request->validate([
            'password' => ['required', 'confirmed', 'min:10', 'regex:/\d/'],
            'password_confirmation' => 'required|same:password',
        ], [
            'password.required' => 'Please enter your new password.',
            'password.min' => 'Password must be at least 10 characters long.',
            'password.regex' => 'Password must contain at least one number (0-9).',
            'password.confirmed' => 'Passwords do not match.',
            'password_confirmation.required' => 'Please confirm your password.',
            'password_confirmation.same' => 'Passwords do not match.',
        ]);

        $user->forceFill([
            'password' => Hash::make($request->password),
            'must_change_password' => false,
            'invitation_token' => null,
            'invitation_sent_at' => null,
            'email_verified_at' => now(),
            'is_active' => 1,
            'is_approve' => 1,
        ])->save();

        // Sync linked Author profile: switch status from "Invitation sent" -> "Active"
        \App\Models\NahauAuthor::where('user_id', $user->id)
            ->orWhere('email', $user->email)
            ->update([
                'invitation_status' => null,
                'show_on_home' => 1,
                'user_id' => $user->id,
            ]);

        \App\Nahau\Audit::log('invitation_accepted', $user, 'Invitation accepted and password set for: ' . $user->email);

        return redirect('/')->withInput(['email' => $user->email])
            ->with('nahau_panel', 'login')
            ->with('message', 'Your password has been successfully created! Please sign in with your email and new password.')
            ->with('type', 'success');
    }
}
