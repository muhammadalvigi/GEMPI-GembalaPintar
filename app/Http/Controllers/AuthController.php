<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    /**
     * Proses Login Administrator
     */
    public function loginAdmin(Request $request)
    {
        return $this->attemptLogin($request, 'admin', 'admin.dasbor', 'Berhasil masuk sebagai Administrator!', 'Username atau Kata Sandi Admin salah.');
    }

    /**
     * Proses Login Guru
     */
    public function loginGuru(Request $request)
    {
        return $this->attemptLogin($request, 'guru', 'guru.dasbor', 'Berhasil masuk ke Portal Guru!', 'NUPTK / Username atau Kata Sandi Guru salah.');
    }

    /**
     * Proses Login Wali Murid (Ortu)
     * Menggunakan NISN / Username yang diinput Admin dengan role 'ortu'
     */
    public function loginOrtu(Request $request)
    {
        return $this->attemptLogin($request, 'ortu', 'ortu.dasbor', 'Berhasil masuk ke Portal Wali Murid!', 'NISN / Username atau Kata Sandi salah, atau akun tidak terdaftar sebagai Wali Murid.');
    }

    /**
     * Percobaan login satu portal.
     *
     * Username diterima apa adanya maupun sebagai email (label form admin
     * memang "Username / Email"), tidak peka huruf besar/kecil. Kegagalan
     * selalu kembali ke form dengan pesan error yang ditampilkan view, dan
     * alasannya dicatat ke log (tanpa kata sandi) agar login yang diam
     * tanpa pesan bisa didiagnosa dari storage/logs/laravel.log.
     */
    private function attemptLogin(Request $request, string $role, string $dashboardRoute, string $successMessage, string $failureMessage)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $identifier = trim($request->username);

        $user = User::query()
            ->whereRaw('LOWER(username) = ?', [mb_strtolower($identifier)])
            ->orWhereRaw('LOWER(email) = ?', [mb_strtolower($identifier)])
            ->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            Log::warning('Login gagal: kredensial tidak cocok.', [
                'portal' => $role,
                'username' => $identifier,
                'user_found' => (bool) $user,
            ]);

            return back()->withErrors([
                'username' => $failureMessage,
            ])->onlyInput('username');
        }

        if ($user->role !== $role) {
            Log::warning('Login gagal: role akun tidak cocok dengan portal.', [
                'portal' => $role,
                'username' => $identifier,
                'role_akun' => $user->role,
            ]);

            return back()->withErrors([
                'username' => 'Akun ini terdaftar sebagai '.ucfirst((string) $user->role).', bukan '.ucfirst($role).'. Gunakan portal yang sesuai.',
            ])->onlyInput('username');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return $this->redirectAfterLogin($role, $dashboardRoute)->with('success', $successMessage);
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

    /**
     * Redirect setelah login memakai path relatif.
     *
     * URL intended yang tersimpan di sesi bisa absolut menunjuk
     * http://localhost:8000/... bila aplikasi diakses lewat tunnel;
     * mengikutinya membuat cookie sesi domain tunnel tidak terkirim dan
     * pengguna kembali ke halaman login tanpa pesan error. Ambil path-nya
     * saja agar tetap di host yang sedang dipakai browser.
     *
     * Intended juga hanya diterima bila menunjuk area portal role ini.
     * Intended yang menunjuk halaman login (atau area role lain) membuat
     * login yang sebenarnya berhasil tampak berputar di form login tanpa
     * pesan apa pun, karena rute login tidak menolak pengguna yang sudah
     * masuk.
     */
    private function redirectAfterLogin(string $role, string $routeName)
    {
        $intended = session()->pull('url.intended');

        if ($intended) {
            $path = parse_url($intended, PHP_URL_PATH) ?: '/';
            $query = parse_url($intended, PHP_URL_QUERY);

            if (str_starts_with($path, '/'.$role.'/') || $path === '/'.$role) {
                return redirect($query ? $path.'?'.$query : $path);
            }
        }

        return redirect(route($routeName, [], false));
    }
}
