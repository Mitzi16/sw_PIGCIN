<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::guard('admin')->attempt($credentials)) {
            $request->session()->regenerate();
            return redirect()->intended('/admin/dashboard');
        }

        return back()->withErrors([
            'email' => 'Credenciales incorrectas.',
        ]);
    }

    // 👇 Aquí va el método de logout
    public function logout(Request $request)
    {
        Auth::guard('admin')->logout();

        // NO uses $request->session()->invalidate() aquí,
        // porque destruiría también la sesión del guard 'web'.
        $request->session()->regenerateToken();

        return redirect('/admin/login');
    }
}