<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class AuthController extends Controller
{
    /**
     * Proses Login Administrator
     */
    public function loginAdmin(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $credentials = [
            'username' => $request->username,
            'password' => $request->password,
            'role'     => 'admin'
        ];

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            return redirect()->intended(route('admin.dasbor'))->with('success', 'Berhasil masuk sebagai Administrator!');
        }

        return back()->withErrors([
            'username' => 'Username atau Kata Sandi Admin salah.',
        ])->onlyInput('username');
    }

    /**
     * Proses Login Guru
     */
    public function loginGuru(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $credentials = [
            'username' => $request->username,
            'password' => $request->password,
            'role'     => 'guru'
        ];

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            return redirect()->intended(route('guru.dasbor'))->with('success', 'Berhasil masuk ke Portal Guru!');
        }

        return back()->withErrors([
            'username' => 'NUPTK / Username atau Kata Sandi Guru salah.',
        ])->onlyInput('username');
    }

    /**
     * Proses Login Wali Murid (Ortu)
     * Menggunakan NISN / Username yang diinput Admin dengan role 'ortu'
     */
    public function loginOrtu(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ], [
            'username.required' => 'NISN / Username wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $credentials = [
            'username' => $request->username,
            'password' => $request->password,
            'role'     => 'ortu'
        ];

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            return redirect()->intended(route('ortu.dasbor'))->with('success', 'Berhasil masuk ke Portal Wali Murid!');
        }

        return back()->withErrors([
            'username' => 'NISN / Username atau Kata Sandi salah, atau akun tidak terdaftar sebagai Wali Murid.',
        ])->onlyInput('username');
    }

    /**
     * Proses Logout Universal
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('success', 'Anda telah berhasil keluar sistem.');
    }
}