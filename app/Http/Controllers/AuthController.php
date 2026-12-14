<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [], ['username' => 'username', 'password' => 'kata sandi']);

        if (! Auth::attempt(['username' => $data['username'], 'password' => $data['password'], 'status_aktif' => true])) {
            return back()->withInput($request->only('username'))
                ->withErrors(['username' => 'Username atau kata sandi salah, atau akun tidak aktif.']);
        }

        $request->session()->regenerate();
        return redirect()->route('beranda');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    /** Menu utama sesuai peran. */
    public function beranda(Request $request)
    {
        return match ($request->user()->role->kode) {
            'user' => redirect()->route('formulir.create'),
            'rendal' => redirect()->route('tanpa-ir.index'),
            default => redirect()->route('dashboard'),
        };
    }
}
