<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /**
     * Display a listing of the login.
     *
     */
    public function maanIndex()
    {
        // One sign-in for everybody: the site's own login drawer (the "Get Started" button).
        if (auth()->check()) {
            return redirect(\App\Nahau\Panel::homeRoute());
        }
        // Preserve session-timeout flash messages across the /login -> / redirect
        if (session()->has('message') || session()->has('nahau_session_expired')) {
            session()->reflash();
        }
        return redirect('/')->with('nahau_panel', 'login');
    }
    /**
     * Check login user email password.
     *
     */
    public function maanLogin(Request $request)
    {
        $email = \App\Nahau\LoginThrottle::normalize((string) $request->email);
        if (\App\Nahau\AccountBlocker::isEmailBlocked($email)) {
            \App\Nahau\Audit::log('login_blocked', null, 'Blocked staff sign-in attempt: ' . $email, null, 'web');
            $this->setError(__('Your account has been blocked by an administrator. Please contact support.'));

            return redirect('/')
                ->withInput(['email' => $email])
                ->with('nahau_panel', 'login');
        }

        $lockStatus = \App\Nahau\LoginThrottle::status($email);
        if ($lockStatus['locked']) {
            \App\Nahau\Audit::log('login_locked', null, 'Blocked staff login during 5m lockout: ' . $email, null, 'web');

            return redirect('/')
                ->withInput(['email' => $email])
                ->with('nahau_panel', 'login')
                ->with('nahau_lockout', $lockStatus);
        }

        $u = \App\Models\User::where('email', $email)->first();
        if ($u && (int) $u->is_active !== 0 && \Illuminate\Support\Facades\Hash::check((string) $request->password, $u->password)) {
            \App\Nahau\LoginThrottle::clear($email);
            $expiredReturn = $request->session()->pull('nahau_expired_return');
            Auth::guard('web')->login($u);
            $request->session()->regenerate();
            $request->session()->put('nahau_last_activity', time());
            $this->setSuccess('User login Successfully !');
            if ($expiredReturn) {
                return redirect()->to($expiredReturn);
            }
            return redirect()->intended(\App\Nahau\Panel::homeRoute($u));
        } else {
            \App\Nahau\Audit::log('login_failed', null, 'Kuingia kumeshindwa: ' . $email, null, 'web');
            $failure = \App\Nahau\LoginThrottle::recordFailure($email);
            if ($failure['locked']) {
                return redirect('/')
                    ->withInput(['email' => $email])
                    ->with('nahau_panel', 'login')
                    ->with('nahau_lockout', $failure);
            }

            $this->setError(__('Invalid email or password.'));

            return redirect('/')
                ->withInput(['email' => $email])
                ->with('nahau_panel', 'login');
        }
    }
    public function maanLogout()
    {
        //If logout redirect to login page
        // Sign out of BOTH guards (staff and readers) and drop the whole session, so nobody stays half signed in.
        \Illuminate\Support\Facades\Auth::guard('web')->logout();
        \Illuminate\Support\Facades\Auth::guard('maanuser')->logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();
        return redirect('/')->with('message', 'Umetoka kwa usalama. Karibu tena!')->with('type', 'success');
    }
}
