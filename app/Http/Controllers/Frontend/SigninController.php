<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class SigninController extends Controller
{
    public function maanSigninLogin(Request $request)
    {
        $returnUrl = $request->input('return_to') ?: session()->pull('url.intended');

        // Staff (admin / super admin / editors / writers) sign in first and go straight to modern dashboard.
        $staff = \App\Models\User::where('email', $request->email)->first();
        if ($staff && (int) $staff->is_active !== 0 && \Illuminate\Support\Facades\Hash::check((string) $request->password, $staff->password)) {
            Auth::guard('web')->login($staff);
            $request->session()->regenerate();
            if ($returnUrl) {
                return redirect($returnUrl);
            }
            return redirect()->intended(route('admin.dashboard'));
        }

        $credentials = ['email' => $request->email, 'password' => $request->password];

        if (Auth::guard('maanuser')->attempt($credentials)) {
            $request->session()->regenerate();
            Session::flash('message', 'Success message !');
            if ($returnUrl) {
                return redirect($returnUrl);
            }
            return redirect()->intended('/');
        }

        \App\Nahau\Audit::log('login_failed', null, 'Kuingia kumeshindwa: '.$request->email, null, 'web');
        $this->setError('Invalid Email or Password !');
        return redirect()->back()->withInput($request->only('email'))->with('nahau_panel', 'login');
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
