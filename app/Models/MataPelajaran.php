<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class MataPelajaran extends Model
{
    protected $table = 'mata_pelajaran';

    protected $fillable = [
        'kode_mapel',
        'nama_mapel',
        'kkm',
        'guru_id',
    ];

    /**
     * Otomatis mendaftarkan semua mata pelajaran yang tertulis di Data Guru ke tabel mata_pelajaran
     */
    public static function syncFromGurus(): void
    {
        if (!Schema::hasTable('mata_pelajaran')) {
            return;
        }

        $presetCodes = [
            'agama'                => 'PAI',
            'pendidikan agama'     => 'PAI',
            'pendidikan pancasila' => 'PPKN',
            'bahasa indonesia'     => 'BIN',
            'matematika'           => 'MTK',
            'ipas'                 => 'IPAS',
            'seni budaya'          => 'SBDP',
            'pjok'                 => 'PJOK',
            'inggris'              => 'BING',
            'bahasa inggris'       => 'BING',
            'mandarin'             => 'BMND',
            'bahasa mandarin'      => 'BMND',
            'tik'                  => 'TIK',
        ];

        $gurus = User::where('role', 'guru')->get();
        $existingMapels = static::all();
        $hasKodeCol = Schema::hasColumn('mata_pelajaran', 'kode_mapel');

        foreach ($gurus as $guru) {
            $jabLower = mb_strtolower(trim((string) ($guru->jabatan ?? '')));
            if (preg_match('/tata usaha|kebersihan|keamanan|satpam|penjaga|operator|staf|staff|karyawan/i', $jabLower)) {
                continue;
            }

            $items = array_filter(array_map('trim', explode(',', (string) ($guru->mata_pelajaran ?? ''))));
            foreach ($items as $namaMapel) {
                $lower = mb_strtolower($namaMapel);
                $exists = $existingMapels->contains(
                    fn ($m) => mb_strtolower(trim((string) $m->nama_mapel)) === $lower
                );

                if (!$exists) {
                    $payload = [
                        'nama_mapel' => $namaMapel,
                        'kkm'        => 75,
                    ];

                    if ($hasKodeCol) {
                        if (isset($presetCodes[$lower])) {
                            $baseKode = $presetCodes[$lower];
                        } else {
                            $words = array_values(array_filter(preg_split('/\s+/', preg_replace('/[^a-zA-Z0-9\s]/', '', $namaMapel))));
                            $baseKode = count($words) === 1
                                ? strtoupper(substr($words[0], 0, 6))
                                : strtoupper(implode('', array_map(fn ($w) => substr($w, 0, 1), $words)));
                            $baseKode = $baseKode !== '' ? substr($baseKode, 0, 10) : 'MPL';
                        }

                        $kode = $baseKode;
                        $counter = 2;
                        while (static::where('kode_mapel', $kode)->exists()) {
                            $kode = substr($baseKode, 0, 8) . $counter;
                            $counter++;
                        }
                        $payload['kode_mapel'] = $kode;
                    }

                    $created = static::create($payload);
                    $existingMapels->push($created);
                }
            }
        }
    }

    /**
     * Ambil daftar guru pengampu yang mengajar mata pelajaran ini
     */
    public function getConnectedGurus($gurus = null)
    {
        $gurus = $gurus ?? User::where('role', 'guru')->get();
        $targetNama = mb_strtolower(trim((string) ($this->nama_mapel ?? '')));
        $matched = collect();

        if (!empty($this->guru_id)) {
            $guruById = $gurus->firstWhere('id', (int) $this->guru_id);
            if ($guruById) {
                $matched->push($guruById);
            }
        }

        foreach ($gurus as $guru) {
            if ($matched->contains('id', $guru->id)) {
                continue;
            }
            $listMapel = array_filter(array_map(
                fn ($item) => mb_strtolower(trim($item)),
                explode(',', (string) ($guru->mata_pelajaran ?? ''))
            ));
            if ($targetNama !== '' && in_array($targetNama, $listMapel, true)) {
                $matched->push($guru);
            }
        }

        return $matched->values();
    }
}