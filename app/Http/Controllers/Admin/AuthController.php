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
        $u = \App\Models\User::where('email', $request->email)->first();
        if ($u && (int) $u->is_active !== 0 && \Illuminate\Support\Facades\Hash::check((string) $request->password, $u->password)) {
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
            \App\Nahau\Audit::log('login_failed', null, 'Kuingia kumeshindwa: '.$request->email, null, 'web');
            $this->setError('Invalid Email or Password !');
            return redirect('/')->withInput($request->only('email'))->with('nahau_panel', 'login');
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
