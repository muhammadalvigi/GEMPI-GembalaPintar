<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'username', // Telah ditambahkan agar diizinkan masuk ke database
        'email',
        'password',
        'role',     // Telah ditambahkan agar diizinkan masuk ke database
        'wali_kelas',
        'kelas', // Tambahkan baris ini
        'foto',                // TAMBAHAN BARU
        'mata_pelajaran',      // TAMBAHAN BARU
        'riwayat_pendidikan',  // TAMBAHAN BARU
    ];

    protected $table = 'user';
    
    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
    // Jika user bertindak sebagai siswa

}