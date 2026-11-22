<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PasswordResetController extends Controller
{
    // 1. Menampilkan Halaman Input Email
    public function showLinkRequestForm()
    {
        return view('auth.forgot-password');
    }

    // 2. Memproses Pengiriman Email
    public function sendResetLinkEmail(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        // Menggunakan sistem bawaan Laravel untuk mengirim token
        $status = Password::sendResetLink($request->only('email'));

        return $status === Password::RESET_LINK_SENT
                    ? back()->with(['status' => 'Tautan pemulihan kata sandi telah dikirim ke email Anda! (Cek file laravel.log jika di localhost)'])
                    : back()->withErrors(['email' => 'Email tidak ditemukan di sistem kami.']);
    }

    // 3. Menampilkan Halaman Input Password Baru (dari Link Email)
    public function showResetForm(Request $request, $token = null)
    {
        return view('auth.reset-password')->with(
            ['token' => $token, 'email' => $request->email]
        );
    }

    // 4. Memproses Perubahan Password di Database
    public function reset(Request $request)
    {
        // Validasi input
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:8|confirmed', // Harus ada '_confirmation' dan min 8 huruf
        ], [
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal 8 karakter.'
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                // Simpan password baru yang sudah dienkripsi (Hash)
                $user->forceFill([
                    'password' => Hash::make($password)
                ])->setRememberToken(Str::random(60));

                $user->save();
            }
        );

        return $status === Password::PASSWORD_RESET
                    ? redirect()->route('home')->with('status', 'Kata sandi berhasil diubah! Silakan login dengan sandi baru.')
                    : back()->withErrors(['email' => 'Token kedaluwarsa atau email tidak valid.']);
    }
}