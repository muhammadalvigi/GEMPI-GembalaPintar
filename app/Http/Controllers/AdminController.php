<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class AdminController extends Controller
{
    private static bool $schemaChecked = false;

    public function __construct()
    {
        if (Schema::hasTable('kunjungan')) {
            \App\Models\Kunjungan::firstOrCreate([
                'ip_address' => request()->ip() ?? '127.0.0.1',
                'tanggal'    => now()->toDateString(),
            ]);
        }
    }

    private function getUserTable(): string
    {
        return Schema::hasTable('user') ? 'user' : 'users';
    }

    private function normalizeKelas(?string $kelas): ?string
    {
        if ($kelas === null) {
            return null;
        }
        $clean = trim(preg_replace('/^kelas\s*/i', '', trim($kelas)));
        return $clean === '' ? null : $clean;
    }

    private function isNonTeachingJabatan(?string $jabatan): bool
    {
        $jabLower = mb_strtolower(trim((string) $jabatan));
        if ($jabLower === '') {
            return false;
        }
        $nonGuruKeywords = ['tata usaha', 'kebersihan', 'keamanan', 'satpam', 'penjaga', 'operator', 'staf', 'staff', 'karyawan'];
        foreach ($nonGuruKeywords as $kw) {
            if (str_contains($jabLower, $kw)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Membuat kunci urutan kronologis Tahun Ajaran + Semester (Ganjil = 1, Genap = 2)
     */
    private function getTaOrderKey($ta): string
    {
        $namaTahun = trim((string) ($ta->nama_tahun ?? '0000/0000'));
        $semOrder  = mb_strtolower(trim((string) ($ta->semester ?? 'ganjil'))) === 'genap' ? '2' : '1';
        return $namaTahun . '-' . $semOrder;
    }

    /**
     * Ambil ID tahun ajaran paling awal untuk menampung data yatim/inisialisasi awal
     */
    private function getEarliestTahunAjaranId(): int
    {
        $taAwal = TahunAjaran::orderBy('nama_tahun', 'asc')
            ->orderByRaw("CASE WHEN LOWER(TRIM(semester)) = 'ganjil' THEN 1 ELSE 2 END ASC")
            ->first();

        return $taAwal ? (int) $taAwal->id : $this->getTahunAjaranAktifId();
    }

    /**
     * Ambil seluruh data siswa yang terikat pada Tahun Ajaran tertentu melalui tabel riwayat_kelas
     */
    private function getSiswaCollectionByTa($ta, bool $includeEarlierAlumni = true)
    {
        if (!$ta || !Schema::hasTable('riwayat_kelas')) {
            return collect();
        }

        $targetId  = (int) $ta->id;
        $targetKey = $this->getTaOrderKey($ta);

        $semuaRiwayat = DB::table('riwayat_kelas')
            ->join('tahun_ajaran', 'riwayat_kelas.tahun_ajaran_id', '=', 'tahun_ajaran.id')
            ->select(
                'riwayat_kelas.*',
                'tahun_ajaran.nama_tahun',
                'tahun_ajaran.semester'
            )
            ->orderBy('tahun_ajaran.nama_tahun', 'asc')
            ->orderByRaw("CASE WHEN LOWER(TRIM(tahun_ajaran.semester)) = 'ganjil' THEN 1 ELSE 2 END ASC")
            ->get();

        $riwayatPerUser = $semuaRiwayat->groupBy('user_id');

        $riwayatPadaTa = $semuaRiwayat
            ->filter(fn ($r) => (int) $r->tahun_ajaran_id === $targetId)
            ->keyBy('user_id');

        $alumniSebelumnya = collect();
        if ($includeEarlierAlumni) {
            foreach ($riwayatPerUser as $uid => $rows) {
                if ($riwayatPadaTa->has($uid)) {
                    continue;
                }
                $lulusSebelumnya = $rows->filter(function ($r) use ($targetKey) {
                    return $r->status === 'lulus' && strcmp($this->getTaOrderKey($r), $targetKey) < 0;
                })->last();

                if ($lulusSebelumnya) {
                    $alumniSebelumnya->put($uid, $lulusSebelumnya);
                }
            }
        }

        $userIds = $riwayatPadaTa->keys()
            ->merge($alumniSebelumnya->keys())
            ->unique()
            ->values()
            ->all();

        if (empty($userIds)) {
            return collect();
        }

        $users = User::where('role', 'ortu')
            ->whereIn('id', $userIds)
            ->get();

        return $users->map(function ($siswa) use ($riwayatPadaTa, $alumniSebelumnya, $riwayatPerUser, $ta) {
            $rkPeriode = $riwayatPadaTa->get($siswa->id);
            $rkLulus   = $alumniSebelumnya->get($siswa->id);

            if ($rkPeriode) {
                $kelasPadaTa = $this->normalizeKelas($rkPeriode->nama_kelas) ?? '1';
                $statusTa    = $rkPeriode->status ?: 'aktif';
                $catatanTa   = $rkPeriode->catatan ?? null;
                $taLulusLbl  = $statusTa === 'lulus' ? "{$ta->nama_tahun} {$ta->semester}" : null;
            } else {
                $kelasPadaTa = $this->normalizeKelas($rkLulus->nama_kelas) ?? '6';
                $statusTa    = 'lulus';
                $catatanTa   = $rkLulus->catatan ?? null;
                $taLulusLbl  = "{$rkLulus->nama_tahun} {$rkLulus->semester}";
            }

            $siswa->kelas              = $kelasPadaTa;
            $siswa->kelas_pada_ta      = $kelasPadaTa;
            $siswa->status_pada_ta     = $statusTa;
            $siswa->status_siswa       = ($statusTa === 'lulus') ? 'alumni' : 'aktif';
            $siswa->catatan_pada_ta    = $catatanTa;
            $siswa->ta_lulus_label     = $taLulusLbl;
            $siswa->riwayat_kelas_list = $riwayatPerUser->get($siswa->id, collect());

            return $siswa;
        })->sortBy(function ($s) {
            $angka = (int) preg_replace('/\D/', '', (string) $s->kelas);
            return sprintf('%05d_%s_%s', $angka, mb_strtolower((string) $s->kelas), mb_strtolower((string) $s->name));
        })->values();
    }

    /**
     * Membuat tabel riwayat_kelas & memastikan kolom tahun_ajaran_id konsisten di semua tabel transaksi
     * (dijalankan maksimal sekali per request dan backfill hanya saat tabel riwayat_kelas masih kosong)
     */
    private function ensureAcademicConsistencySchema(): void
    {
        if (self::$schemaChecked) {
            return;
        }
        self::$schemaChecked = true;

        if (!Schema::hasTable('riwayat_kelas')) {
            Schema::create('riwayat_kelas', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('tahun_ajaran_id')->index();
                $table->unsignedBigInteger('kelas_id')->nullable()->index();
                $table->string('nama_kelas', 50);
                $table->enum('status', ['aktif', 'naik_kelas', 'tinggal_kelas', 'lulus'])->default('aktif');
                $table->text('catatan')->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'tahun_ajaran_id'], 'unik_siswa_per_tahun_ajaran');
            });
        }

        // Arahkan data yatim (NULL) ke TA paling awal agar tidak tersedot ke TA baru saat berpindah periode
        $taAwalId = $this->getEarliestTahunAjaranId();

        $transactionalTables = ['jadwal', 'materi', 'tugas', 'absensi', 'nilai_rapor', 'status_rapor', 'nilai', 'penilaian_k13'];
        foreach ($transactionalTables as $tbl) {
            if (Schema::hasTable($tbl)) {
                if (!Schema::hasColumn($tbl, 'tahun_ajaran_id')) {
                    Schema::table($tbl, function (\Illuminate\Database\Schema\Blueprint $table) {
                        $table->unsignedBigInteger('tahun_ajaran_id')->nullable()->index();
                    });
                }
                DB::table($tbl)->whereNull('tahun_ajaran_id')->update(['tahun_ajaran_id' => $taAwalId]);
            }
        }

        // Backfill riwayat_kelas HANYA saat tabel masih benar-benar kosong (inisialisasi pertama)
        $userTable = $this->getUserTable();
        if (Schema::hasTable($userTable) && DB::table('riwayat_kelas')->count() === 0) {
            $qSiswa = DB::table($userTable)->where('role', 'ortu');
            $hasStatusCol = Schema::hasColumn($userTable, 'status_siswa');

            $kelasMap = Schema::hasTable('kelas')
                ? DB::table('kelas')->pluck('id', 'nama_kelas')->toArray()
                : [];

            foreach ($qSiswa->get() as $siswa) {
                $namaKelas = $this->normalizeKelas($siswa->kelas ?? null) ?? '1';
                $statusAwal = ($hasStatusCol && ($siswa->status_siswa ?? null) === 'alumni')
                    ? 'lulus'
                    : 'aktif';

                DB::table('riwayat_kelas')->insert([
                    'user_id'         => $siswa->id,
                    'tahun_ajaran_id' => $taAwalId,
                    'kelas_id'        => $kelasMap[$namaKelas] ?? null,
                    'nama_kelas'      => $namaKelas,
                    'status'          => $statusAwal,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);
            }
        }
    }

    /**
     * Sinkronkan catatan kelas siswa pada tabel riwayat_kelas untuk tahun ajaran tertentu
     */
    private function syncRiwayatKelasSiswa(int $userId, string $namaKelas, ?int $taId = null, string $status = 'aktif', ?string $catatan = null): void
    {
        $this->ensureAcademicConsistencySchema();

        $taId = $taId ?? $this->getTahunAjaranAktifId();
        $kelasClean = $this->normalizeKelas($namaKelas) ?? '1';
        $kelasId = Schema::hasTable('kelas')
            ? DB::table('kelas')->where('nama_kelas', $kelasClean)->value('id')
            : null;

        $existing = DB::table('riwayat_kelas')
            ->where('user_id', $userId)
            ->where('tahun_ajaran_id', $taId)
            ->first();

        $payload = [
            'kelas_id'   => $kelasId,
            'nama_kelas' => $kelasClean,
            'status'     => $status,
            'updated_at' => now(),
        ];
        if ($catatan !== null) {
            $payload['catatan'] = $catatan;
        }

        if ($existing) {
            DB::table('riwayat_kelas')->where('id', $existing->id)->update($payload);
        } else {
            $payload['user_id']         = $userId;
            $payload['tahun_ajaran_id'] = $taId;
            $payload['created_at']      = now();
            DB::table('riwayat_kelas')->insert($payload);
        }
    }

    /**
     * Sinkronkan model guru dari tabel users ke tabel master guru/gurus tanpa menimpa foto
     */
    private function syncGuruModelToMaster($guru): void
    {
        if (!$guru) {
            return;
        }
        $this->syncUserKeTabelGuru((int) $guru->id, [
            'name'               => $guru->name,
            'username'           => $guru->username,
            'email'              => $guru->email,
            'jabatan'            => $guru->jabatan ?? null,
            'wali_kelas'         => $guru->wali_kelas ?? null,
            'mata_pelajaran'     => $guru->mata_pelajaran ?? null,
            'riwayat_pendidikan' => $guru->riwayat_pendidikan ?? null,
            'npwp'               => $guru->npwp ?? null,
            'ttl'                => $guru->ttl ?? null,
            'tmt_kerja'          => $guru->tmt_kerja ?? null,
            'masa_kerja'         => $guru->masa_kerja ?? null,
            'golongan'           => $guru->golongan ?? null,
            'alamat'             => $guru->alamat ?? null,
        ]);
    }

    /**
     * Sinkronkan akun guru pada tabel users dengan tabel master guru/gurus (jika ada)
     */
    private function syncUserKeTabelGuru(int $userId, array $data): void
    {
        $userTable = $this->getUserTable();
        $userRow = DB::table($userTable)->where('id', $userId)->first();
        if (!$userRow) {
            return;
        }

        foreach (['guru', 'gurus'] as $tblGuru) {
            if (!Schema::hasTable($tblGuru)) {
                continue;
            }

            $guruRow = null;
            if (Schema::hasColumn($tblGuru, 'user_id')) {
                $guruRow = DB::table($tblGuru)->where('user_id', $userId)->first();
            }
            if (!$guruRow && !empty($data['username'])) {
                foreach (['nip', 'nuptk', 'username'] as $idCol) {
                    if (Schema::hasColumn($tblGuru, $idCol)) {
                        $guruRow = DB::table($tblGuru)->where($idCol, $data['username'])->first();
                        if ($guruRow) {
                            break;
                        }
                    }
                }
            }
            if (!$guruRow && !empty($data['email']) && Schema::hasColumn($tblGuru, 'email')) {
                $guruRow = DB::table($tblGuru)->where('email', $data['email'])->first();
            }

            $payload = [];
            if (Schema::hasColumn($tblGuru, 'user_id'))            $payload['user_id'] = $userId;
            if (Schema::hasColumn($tblGuru, 'nama'))               $payload['nama'] = $data['name'];
            if (Schema::hasColumn($tblGuru, 'name'))               $payload['name'] = $data['name'];
            if (Schema::hasColumn($tblGuru, 'nama_guru'))          $payload['nama_guru'] = $data['name'];
            if (Schema::hasColumn($tblGuru, 'nip'))                $payload['nip'] = $data['username'];
            if (Schema::hasColumn($tblGuru, 'nuptk'))              $payload['nuptk'] = $data['username'];
            if (Schema::hasColumn($tblGuru, 'username'))           $payload['username'] = $data['username'];
            if (Schema::hasColumn($tblGuru, 'email'))              $payload['email'] = $data['email'];
            if (Schema::hasColumn($tblGuru, 'jabatan'))            $payload['jabatan'] = $data['jabatan'] ?? null;
            if (Schema::hasColumn($tblGuru, 'wali_kelas'))         $payload['wali_kelas'] = $data['wali_kelas'] ?? null;
            if (Schema::hasColumn($tblGuru, 'mata_pelajaran'))     $payload['mata_pelajaran'] = $data['mata_pelajaran'] ?? null;
            if (Schema::hasColumn($tblGuru, 'riwayat_pendidikan')) $payload['riwayat_pendidikan'] = $data['riwayat_pendidikan'] ?? null;
            if (Schema::hasColumn($tblGuru, 'pendidikan'))         $payload['pendidikan'] = $data['riwayat_pendidikan'] ?? null;
            if (Schema::hasColumn($tblGuru, 'npwp'))               $payload['npwp'] = $data['npwp'] ?? null;
            if (Schema::hasColumn($tblGuru, 'ttl'))                $payload['ttl'] = $data['ttl'] ?? null;
            if (Schema::hasColumn($tblGuru, 'tmt_kerja'))          $payload['tmt_kerja'] = $data['tmt_kerja'] ?? null;
            if (Schema::hasColumn($tblGuru, 'masa_kerja'))         $payload['masa_kerja'] = $data['masa_kerja'] ?? null;
            if (Schema::hasColumn($tblGuru, 'golongan'))           $payload['golongan'] = $data['golongan'] ?? null;
            if (Schema::hasColumn($tblGuru, 'alamat'))             $payload['alamat'] = $data['alamat'] ?? null;
            if (Schema::hasColumn($tblGuru, 'foto') && array_key_exists('foto', $data)) {
                $payload['foto'] = $data['foto'];
            }
            if (Schema::hasColumn($tblGuru, 'updated_at'))         $payload['updated_at'] = now();

            if ($guruRow) {
                DB::table($tblGuru)->where('id', $guruRow->id)->update($payload);
            } else {
                if (Schema::hasColumn($tblGuru, 'created_at')) {
                    $payload['created_at'] = now();
                }
                DB::table($tblGuru)->insert($payload);
            }
        }
    }

    private function generateUniqueKodeMapel(string $namaMapel): string
    {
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

        $lower = mb_strtolower(trim($namaMapel));
        if (isset($presetCodes[$lower])) {
            $baseKode = $presetCodes[$lower];
        } else {
            $words = array_values(array_filter(preg_split('/\s+/', preg_replace('/[^a-zA-Z0-9\s]/', '', $namaMapel))));
            if (count($words) === 1) {
                $baseKode = strtoupper(substr($words[0], 0, 6));
            } else {
                $baseKode = strtoupper(implode('', array_map(fn ($w) => substr($w, 0, 1), $words)));
            }
            $baseKode = $baseKode !== '' ? substr($baseKode, 0, 10) : 'MPL';
        }

        $kode = $baseKode;
        if (Schema::hasColumn('mata_pelajaran', 'kode_mapel')) {
            $counter = 2;
            while (\App\Models\MataPelajaran::where('kode_mapel', $kode)->exists()) {
                $kode = substr($baseKode, 0, 8) . $counter;
                $counter++;
            }
        }

        return $kode;
    }

    private function syncNamaMapelToMaster(array|string|null $mapelInput): array
    {
        if (!Schema::hasTable('mata_pelajaran')) {
            return is_array($mapelInput)
                ? array_values(array_filter(array_map('trim', $mapelInput)))
                : array_values(array_filter(array_map('trim', explode(',', (string) $mapelInput))));
        }

        $rawItems = is_array($mapelInput)
            ? $mapelInput
            : explode(',', (string) $mapelInput);

        $cleanItems = array_values(array_unique(array_filter(array_map('trim', $rawItems))));
        if (empty($cleanItems)) {
            return [];
        }

        $existingMapels = \App\Models\MataPelajaran::all();
        $canonicalNames = [];

        foreach ($cleanItems as $item) {
            $found = $existingMapels->first(
                fn ($m) => mb_strtolower(trim((string) $m->nama_mapel)) === mb_strtolower($item)
            );

            if ($found) {
                $canonicalNames[] = $found->nama_mapel;
            } else {
                $payload = [
                    'nama_mapel' => $item,
                    'kkm'        => 75,
                ];
                if (Schema::hasColumn('mata_pelajaran', 'kode_mapel')) {
                    $payload['kode_mapel'] = $this->generateUniqueKodeMapel($item);
                }
                $created = \App\Models\MataPelajaran::create($payload);
                $existingMapels->push($created);
                $canonicalNames[] = $created->nama_mapel;
            }
        }

        return array_values(array_unique($canonicalNames));
    }

    private function syncExistingGuruMapelsToMaster(bool $forceSeedStandar = false): array
    {
        $addedMapels = 0;
        $linkedGurus = 0;

        if (!Schema::hasTable('mata_pelajaran')) {
            return ['added' => 0, 'linked' => 0];
        }

        $gurus = User::where('role', 'guru')->get();

        foreach ($gurus as $guru) {
            if ($this->isNonTeachingJabatan($guru->jabatan)) {
                continue;
            }
            if (!empty(trim((string) $guru->mata_pelajaran))) {
                $this->syncNamaMapelToMaster($guru->mata_pelajaran);
            }
        }

        if ($forceSeedStandar || \App\Models\MataPelajaran::count() < 5) {
            $standarSD = [
                ['kode' => 'PAI',  'nama' => 'Agama',                'aliases' => ['agama', 'pendidikan agama']],
                ['kode' => 'PPKN', 'nama' => 'Pendidikan Pancasila', 'aliases' => ['pendidikan pancasila', 'ppkn', 'pkn']],
                ['kode' => 'BIN',  'nama' => 'Bahasa Indonesia',     'aliases' => ['bahasa indonesia']],
                ['kode' => 'MTK',  'nama' => 'Matematika',           'aliases' => ['matematika']],
                ['kode' => 'IPAS', 'nama' => 'IPAS',                 'aliases' => ['ipas', 'ipa', 'ips']],
                ['kode' => 'SBDP', 'nama' => 'Seni Budaya',          'aliases' => ['seni budaya', 'sbdp']],
                ['kode' => 'PJOK', 'nama' => 'PJOK',                 'aliases' => ['pjok', 'penjas', 'olahraga']],
                ['kode' => 'BING', 'nama' => 'Inggris',              'aliases' => ['inggris', 'bahasa inggris']],
                ['kode' => 'BMND', 'nama' => 'Mandarin',             'aliases' => ['mandarin', 'bahasa mandarin']],
                ['kode' => 'TIK',  'nama' => 'TIK',                  'aliases' => ['tik', 'informatika']],
            ];

            $existing = \App\Models\MataPelajaran::all();
            $hasKodeCol = Schema::hasColumn('mata_pelajaran', 'kode_mapel');

            foreach ($standarSD as $item) {
                $alreadyExists = $existing->contains(function ($m) use ($item) {
                    $ml = mb_strtolower(trim((string) $m->nama_mapel));
                    return in_array($ml, $item['aliases'], true);
                });

                if (!$alreadyExists) {
                    $payload = [
                        'nama_mapel' => $item['nama'],
                        'kkm'        => 75,
                    ];
                    if ($hasKodeCol) {
                        $kode = \App\Models\MataPelajaran::where('kode_mapel', $item['kode'])->exists()
                            ? $this->generateUniqueKodeMapel($item['nama'])
                            : $item['kode'];
                        $payload['kode_mapel'] = $kode;
                    }
                    $created = \App\Models\MataPelajaran::create($payload);
                    $existing->push($created);
                    $addedMapels++;
                }
            }

            $masterMapels = \App\Models\MataPelajaran::pluck('nama_mapel')->toArray();

            foreach ($gurus as $guru) {
                if ($this->isNonTeachingJabatan($guru->jabatan)) {
                    continue;
                }
                if (empty(trim((string) $guru->mata_pelajaran))) {
                    $jabatan = (string) ($guru->jabatan ?: (!empty($guru->wali_kelas) ? 'Wali Kelas ' . $guru->wali_kelas : ''));
                    $resolved = $this->resolveMapelByJabatanDanPendidikan(
                        $jabatan,
                        (string) ($guru->riwayat_pendidikan ?? ''),
                        $masterMapels
                    );
                    if (!empty($resolved)) {
                        $guru->update(['mata_pelajaran' => $resolved]);
                        $this->syncGuruModelToMaster($guru);
                        $linkedGurus++;
                    }
                }
            }
        }

        if (Schema::hasColumn('mata_pelajaran', 'guru_id')) {
            $freshGurus = User::where('role', 'guru')->get();
            foreach (\App\Models\MataPelajaran::all() as $mapel) {
                $matched = $this->getConnectedGurusForMapel($mapel, $freshGurus);
                $firstGuruId = $matched->first()->id ?? null;
                if ((int) ($mapel->guru_id ?? 0) !== (int) ($firstGuruId ?? 0)) {
                    $mapel->update(['guru_id' => $firstGuruId]);
                }
            }
        }

        return ['added' => $addedMapels, 'linked' => $linkedGurus];
    }

    private function resolveMapelByJabatanDanPendidikan(string $jabatan, string $pendidikan, array $masterMapels): ?string
    {
        $jabLower = mb_strtolower(trim($jabatan));
        $pendLower = mb_strtolower(trim($pendidikan));

        if ($this->isNonTeachingJabatan($jabLower)) {
            return null;
        }

        if (str_contains($jabLower, 'wali kelas')) {
            $mapelUmum = array_values(array_filter($masterMapels, function ($m) {
                $ml = mb_strtolower($m);
                return !str_contains($ml, 'agama')
                    && !str_contains($ml, 'mandarin')
                    && !str_contains($ml, 'inggris')
                    && !str_contains($ml, 'tik')
                    && !str_contains($ml, 'pjok');
            }));
            return count($mapelUmum) > 0 ? implode(', ', $mapelUmum) : null;
        }

        $keywords = [
            'agama'    => ['agama', 'pendidikan agama'],
            'mandarin' => ['mandarin', 'bahasa mandarin'],
            'inggris'  => ['inggris', 'bahasa inggris'],
            'tik'      => ['tik', 'informatika', 'komputer'],
            'pjok'     => ['pjok', 'penjas', 'olahraga', 'jasmani'],
        ];

        foreach ($keywords as $key => $terms) {
            if (str_contains($jabLower, $key) || str_contains($pendLower, $key)) {
                foreach ($masterMapels as $m) {
                    foreach ($terms as $t) {
                        if (str_contains(mb_strtolower($m), $t)) {
                            return $m;
                        }
                    }
                }
                return ($key === 'pjok' || $key === 'tik') ? strtoupper($key) : ucfirst($key);
            }
        }

        if (str_contains($jabLower, 'kepala sekolah')) {
            return null;
        }

        return trim(preg_replace('/^guru\s+/i', '', $jabatan)) ?: null;
    }

    private function getTahunAjaranAktif()
    {
        $ta = TahunAjaran::aktif();
        if (!$ta) {
            // Fallback ke periode terbaru yang sudah ada agar tidak menduplikasi baris 2026/2027 Ganjil
            $ta = TahunAjaran::orderBy('nama_tahun', 'desc')
                ->orderByRaw("CASE WHEN LOWER(TRIM(semester)) = 'ganjil' THEN 1 ELSE 2 END DESC")
                ->first();

            if (!$ta) {
                $ta = TahunAjaran::create([
                    'nama_tahun' => '2026/2027',
                    'semester'   => 'Ganjil',
                    'is_active'  => true,
                ]);
            }
        }
        return $ta;
    }

    private function getTahunAjaranAktifId(): int
    {
        return (int) $this->getTahunAjaranAktif()->id;
    }

    private function ensureUserColumns(?string $userTable = null): void
    {
        $userTable = $userTable ?: $this->getUserTable();
        if (!Schema::hasTable($userTable)) {
            return;
        }

        Schema::table($userTable, function (\Illuminate\Database\Schema\Blueprint $table) use ($userTable) {
            if (!Schema::hasColumn($userTable, 'jabatan'))            $table->string('jabatan', 100)->nullable();
            if (!Schema::hasColumn($userTable, 'wali_kelas'))         $table->string('wali_kelas', 50)->nullable();
            if (!Schema::hasColumn($userTable, 'mata_pelajaran'))     $table->text('mata_pelajaran')->nullable();
            if (!Schema::hasColumn($userTable, 'riwayat_pendidikan')) $table->string('riwayat_pendidikan', 150)->nullable();
            if (!Schema::hasColumn($userTable, 'npwp'))               $table->string('npwp', 50)->nullable();
            if (!Schema::hasColumn($userTable, 'ttl'))                $table->string('ttl', 120)->nullable();
            if (!Schema::hasColumn($userTable, 'tmt_kerja'))          $table->string('tmt_kerja', 60)->nullable();
            if (!Schema::hasColumn($userTable, 'masa_kerja'))         $table->string('masa_kerja', 30)->nullable();
            if (!Schema::hasColumn($userTable, 'golongan'))           $table->string('golongan', 30)->nullable();
            if (!Schema::hasColumn($userTable, 'alamat'))             $table->text('alamat')->nullable();
            if (!Schema::hasColumn($userTable, 'kelas'))              $table->string('kelas', 20)->nullable();
            if (!Schema::hasColumn($userTable, 'status_siswa'))       $table->string('status_siswa', 20)->default('aktif');
            if (!Schema::hasColumn($userTable, 'nama_ortu'))          $table->string('nama_ortu')->nullable();
            if (!Schema::hasColumn($userTable, 'no_hp'))              $table->string('no_hp', 30)->nullable();
            if (!Schema::hasColumn($userTable, 'siswa_id'))           $table->unsignedBigInteger('siswa_id')->nullable();
            if (!Schema::hasColumn($userTable, 'foto'))               $table->string('foto')->nullable();
        });
    }

    private function ensureUserSiswaColumns(?string $userTable = null): void
    {
        $this->ensureUserColumns($userTable);
    }

    private function querySiswaAktif()
    {
        $userTable = $this->getUserTable();
        $query = User::where('role', 'ortu');

        if (Schema::hasColumn($userTable, 'status_siswa')) {
            $query->where(function ($q) {
                $q->whereNull('status_siswa')
                  ->orWhere('status_siswa', '!=', 'alumni');
            });
        }

        return $query;
    }

    private function syncUserKeTabelSiswa(int $userId, array $data): void
    {
        $userTable = $this->getUserTable();
        $userRow = DB::table($userTable)->where('id', $userId)->first();
        if (!$userRow) {
            return;
        }

        foreach (['siswa', 'siswas'] as $tblSiswa) {
            if (!Schema::hasTable($tblSiswa)) {
                continue;
            }

            $siswaRow = null;
            if (!empty($userRow->siswa_id)) {
                $siswaRow = DB::table($tblSiswa)->where('id', $userRow->siswa_id)->first();
            }
            if (!$siswaRow && Schema::hasColumn($tblSiswa, 'user_id')) {
                $siswaRow = DB::table($tblSiswa)->where('user_id', $userId)->first();
            }
            if (!$siswaRow && !empty($data['username']) && Schema::hasColumn($tblSiswa, 'nisn')) {
                $siswaRow = DB::table($tblSiswa)->where('nisn', $data['username'])->first();
            }

            $payload = [];
            if (Schema::hasColumn($tblSiswa, 'user_id'))      $payload['user_id'] = $userId;
            if (Schema::hasColumn($tblSiswa, 'nama'))         $payload['nama'] = $data['name'];
            if (Schema::hasColumn($tblSiswa, 'name'))         $payload['name'] = $data['name'];
            if (Schema::hasColumn($tblSiswa, 'nisn'))         $payload['nisn'] = $data['username'];
            if (Schema::hasColumn($tblSiswa, 'nis'))          $payload['nis'] = $data['username'];
            if (Schema::hasColumn($tblSiswa, 'kelas'))        $payload['kelas'] = $data['kelas'];
            if (Schema::hasColumn($tblSiswa, 'status_siswa') && isset($data['status_siswa'])) {
                $payload['status_siswa'] = $data['status_siswa'];
            }
            if (Schema::hasColumn($tblSiswa, 'nama_ortu'))    $payload['nama_ortu'] = $data['nama_ortu'] ?? null;
            if (Schema::hasColumn($tblSiswa, 'nama_wali'))    $payload['nama_wali'] = $data['nama_ortu'] ?? null;
            if (Schema::hasColumn($tblSiswa, 'no_hp'))        $payload['no_hp'] = $data['no_hp'] ?? null;
            if (Schema::hasColumn($tblSiswa, 'no_telp'))      $payload['no_telp'] = $data['no_hp'] ?? null;
            if (Schema::hasColumn($tblSiswa, 'telepon'))      $payload['telepon'] = $data['no_hp'] ?? null;
            if (Schema::hasColumn($tblSiswa, 'foto') && array_key_exists('foto', $data)) {
                $payload['foto'] = $data['foto'];
            }
            if (Schema::hasColumn($tblSiswa, 'updated_at'))   $payload['updated_at'] = now();

            if ($siswaRow) {
                DB::table($tblSiswa)->where('id', $siswaRow->id)->update($payload);
                if (Schema::hasColumn($userTable, 'siswa_id') && empty($userRow->siswa_id)) {
                    DB::table($userTable)->where('id', $userId)->update(['siswa_id' => $siswaRow->id]);
                }
            } else {
                if (Schema::hasColumn($tblSiswa, 'created_at')) {
                    $payload['created_at'] = now();
                }
                $newSiswaId = DB::table($tblSiswa)->insertGetId($payload);
                if (Schema::hasColumn($userTable, 'siswa_id')) {
                    DB::table($userTable)->where('id', $userId)->update(['siswa_id' => $newSiswaId]);
                }
            }
        }
    }

    private function sortGurusByKelas($gurus, $jadwals = null, array $kelasMap = [])
    {
        if ($jadwals === null) {
            if (Schema::hasTable('jadwal')) {
                $qJadwal = \App\Models\Jadwal::query();
                if (Schema::hasColumn('jadwal', 'tahun_ajaran_id')) {
                    $qJadwal->where('tahun_ajaran_id', $this->getTahunAjaranAktifId());
                }
                $jadwals = $qJadwal->get();
            } else {
                $jadwals = collect();
            }
        }

        if (empty($kelasMap) && Schema::hasTable('kelas')) {
            $kelasMap = \App\Models\Kelas::pluck('nama_kelas', 'id')->toArray();
        }

        $getRank = function ($guru) use ($jadwals, $kelasMap) {
            $jabLower = mb_strtolower(trim((string) ($guru->jabatan ?? '')));

            if (str_contains($jabLower, 'kepala sekolah')) {
                return 0;
            }

            if ($this->isNonTeachingJabatan($jabLower)) {
                return 10000;
            }

            $wk = $this->normalizeKelas($guru->wali_kelas ?? '');
            if ($wk !== null && preg_match('/\d+/', $wk, $m)) {
                return (int) $m[0];
            }
            if ($wk !== null) {
                return 500;
            }

            $taughtNums = $jadwals->where('guru_id', $guru->id)
                ->map(function ($j) use ($kelasMap) {
                    $k = $this->normalizeKelas($kelasMap[$j->kelas_id] ?? '');
                    return ($k !== null && preg_match('/\d+/', $k, $m)) ? (int) $m[0] : null;
                })
                ->filter(fn ($v) => $v !== null);

            return $taughtNums->isNotEmpty() ? (100 + (int) $taughtNums->min()) : 9999;
        };

        return collect($gurus)->sort(function ($a, $b) use ($getRank) {
            $rankA = $getRank($a);
            $rankB = $getRank($b);
            if ($rankA !== $rankB) {
                return $rankA <=> $rankB;
            }
            return strcasecmp((string) $a->name, (string) $b->name);
        })->values();
    }

    private function getConnectedGurusForMapel($mapel, $gurus)
    {
        $targetNama = mb_strtolower(trim((string) ($mapel->nama_mapel ?? '')));
        $matched = collect();

        $directGuruId = $mapel->guru_id ?? ($mapel->user_id ?? null);
        if (!empty($directGuruId)) {
            $guruById = $gurus->firstWhere('id', (int) $directGuruId);
            if ($guruById) {
                $matched->push($guruById);
            }
        }

        foreach ($gurus as $guru) {
            if ($matched->contains('id', $guru->id)) {
                continue;
            }
            $listMapelGuru = array_filter(array_map(
                fn ($item) => mb_strtolower(trim($item)),
                explode(',', (string) ($guru->mata_pelajaran ?? ''))
            ));
            if ($targetNama !== '' && in_array($targetNama, $listMapelGuru, true)) {
                $matched->push($guru);
            }
        }

        return $matched->values();
    }

    // ==========================================
    // DASBOR UTAMA ADMINISTRATOR (RINGKASAN SISTEM)
    // ==========================================
    public function dashboard()
    {
        $this->ensureAcademicConsistencySchema();

        $ta_aktif  = $this->getTahunAjaranAktif();
        $taAktifId = (int) $ta_aktif->id;

        $siswaTa      = $this->getSiswaCollectionByTa($ta_aktif, true);
        $total_guru   = User::where('role', 'guru')->count();
        $total_siswa  = $siswaTa->where('status_pada_ta', '!=', 'lulus')->count();
        $total_alumni = $siswaTa->where('status_pada_ta', 'lulus')->count();

        $total_kelas = Schema::hasTable('kelas') ? \App\Models\Kelas::count() : 0;
        $total_mapel = Schema::hasTable('mata_pelajaran') ? \App\Models\MataPelajaran::count() : 0;

        $total_jadwal_aktif = 0;
        if (Schema::hasTable('jadwal')) {
            $qJadwal = \App\Models\Jadwal::query();
            if (Schema::hasColumn('jadwal', 'tahun_ajaran_id')) {
                $qJadwal->where('tahun_ajaran_id', $taAktifId);
            }
            $total_jadwal_aktif = $qJadwal->count();
        }

        $pengumuman_terbaru = Schema::hasTable('pengumuman')
            ? \App\Models\Pengumuman::latest()->take(3)->get()
            : collect();

        $kunjungan = Schema::hasTable('kunjungan')
            ? \App\Models\Kunjungan::where('tanggal', now()->toDateString())->count()
            : 0;

        $guru_terbaru = User::where('role', 'guru')->latest()->take(5)->get();
        $siswa_terbaru = $siswaTa
            ->where('status_pada_ta', '!=', 'lulus')
            ->sortByDesc('created_at')
            ->take(5)
            ->values();

        return view('admin.dasbor-admin', compact(
            'ta_aktif',
            'total_guru',
            'total_siswa',
            'total_alumni',
            'total_kelas',
            'total_mapel',
            'total_jadwal_aktif',
            'pengumuman_terbaru',
            'kunjungan',
            'guru_terbaru',
            'siswa_terbaru'
        ));
    }

    public function backupDatabase()
    {
        $userTable = $this->getUserTable();

        $data = [
            'exported_at'        => now()->toDateTimeString(),
            'tahun_ajaran'       => Schema::hasTable('tahun_ajaran') ? TahunAjaran::all() : [],
            'riwayat_kelas'      => Schema::hasTable('riwayat_kelas') ? DB::table('riwayat_kelas')->get() : [],
            'user'               => Schema::hasTable($userTable) ? User::all() : [],
            'kelas'              => Schema::hasTable('kelas') ? \App\Models\Kelas::all() : [],
            'mata_pelajaran'     => Schema::hasTable('mata_pelajaran') ? \App\Models\MataPelajaran::all() : [],
            'jadwal'             => Schema::hasTable('jadwal') ? \App\Models\Jadwal::all() : [],
            'absensi'            => Schema::hasTable('absensi') ? DB::table('absensi')->get() : [],
            'materi'             => Schema::hasTable('materi') ? DB::table('materi')->get() : [],
            'tugas'              => Schema::hasTable('tugas') ? DB::table('tugas')->get() : [],
            'nilai_rapor'        => Schema::hasTable('nilai_rapor') ? \App\Models\NilaiRapor::all() : [],
            'status_rapor'       => Schema::hasTable('status_rapor') ? \App\Models\StatusRapor::all() : [],
            'pengumuman'         => Schema::hasTable('pengumuman') ? \App\Models\Pengumuman::all() : [],
            'kunjungan_hari_ini' => Schema::hasTable('kunjungan') ? \App\Models\Kunjungan::where('tanggal', now()->toDateString())->count() : 0,
        ];

        $fileName = 'Backup_SD_Gembala_Baik_1_' . date('Y-m-d_H-i') . '.json';
        return response(json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), 200, [
            'Content-Type'        => 'application/json',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }

    // ==========================================
    // MASTER DATA MATA PELAJARAN
    // ==========================================
    public function indexMapel()
    {
        $this->syncExistingGuruMapelsToMaster(false);

        $taAktifId = $this->getTahunAjaranAktifId();
        $mapels = Schema::hasTable('mata_pelajaran')
            ? \App\Models\MataPelajaran::orderBy('nama_mapel', 'asc')->get()
            : collect();

        $kelasMap = Schema::hasTable('kelas')
            ? \App\Models\Kelas::pluck('nama_kelas', 'id')->toArray()
            : [];

        if (Schema::hasTable('jadwal')) {
            $qJadwal = \App\Models\Jadwal::query();
            if (Schema::hasColumn('jadwal', 'tahun_ajaran_id')) {
                $qJadwal->where('tahun_ajaran_id', $taAktifId);
            }
            $jadwals = $qJadwal->get();
        } else {
            $jadwals = collect();
        }

        $gurus = $this->sortGurusByKelas(
            User::where('role', 'guru')->get()->reject(fn ($g) => $this->isNonTeachingJabatan($g->jabatan)),
            $jadwals,
            $kelasMap
        );

        foreach ($mapels as $mapel) {
            $connectedGurus = $this->getConnectedGurusForMapel($mapel, $gurus);
            $targetLower = mb_strtolower(trim((string) $mapel->nama_mapel));

            $connectedGurus->transform(function ($guru) use ($jadwals, $kelasMap, $mapel, $targetLower) {
                $kelasDiajar = $jadwals->filter(function ($j) use ($guru, $mapel, $targetLower) {
                    if ((int) ($j->guru_id ?? 0) !== (int) $guru->id) {
                        return false;
                    }
                    $byId = !empty($j->mapel_id) && (int) $j->mapel_id === (int) $mapel->id;
                    $byName = !empty($j->mata_pelajaran) && mb_strtolower(trim((string) $j->mata_pelajaran)) === $targetLower;
                    return $byId || $byName;
                })->map(function ($j) use ($kelasMap) {
                    return $this->normalizeKelas($kelasMap[$j->kelas_id] ?? '');
                })->filter()->unique()->sort(SORT_NATURAL)->values()->toArray();

                $guru->kelas_diajar = $kelasDiajar;
                return $guru;
            });

            $mapel->connected_gurus = $connectedGurus;
            $mapel->connected_guru_id = $connectedGurus->first()->id ?? null;
            $mapel->nama_guru = $connectedGurus->pluck('name')->implode(', ') ?: null;
        }

        return view('admin.datamaster.mapel', compact('mapels', 'gurus'));
    }

    public function storeMapel(Request $request)
    {
        if ($request->input('preset_sd') === '1') {
            $res = $this->syncExistingGuruMapelsToMaster(true);
            return redirect()->back()->with('success', "Sinkronisasi selesai! {$res['added']} mata pelajaran ditambahkan dan {$res['linked']} guru/wali kelas terhubung otomatis.");
        }

        $request->merge([
            'kode_mapel' => strtoupper(trim((string) $request->kode_mapel)),
            'nama_mapel' => trim((string) $request->nama_mapel),
        ]);

        $request->validate([
            'kode_mapel' => 'required|string|max:20|unique:mata_pelajaran,kode_mapel',
            'nama_mapel' => 'required|string|max:100|unique:mata_pelajaran,nama_mapel',
            'kkm'        => 'required|integer|min:1|max:100',
        ], [
            'kode_mapel.required' => 'Kode mata pelajaran wajib diisi.',
            'kode_mapel.unique'   => 'Kode mata pelajaran sudah terdaftar.',
            'nama_mapel.required' => 'Nama mata pelajaran wajib diisi.',
            'nama_mapel.unique'   => 'Nama mata pelajaran sudah terdaftar.',
        ]);

        $mapel = \App\Models\MataPelajaran::create([
            'kode_mapel' => $request->kode_mapel,
            'nama_mapel' => $request->nama_mapel,
            'kkm'        => $request->kkm,
        ]);

        $gurus = User::where('role', 'guru')->get();
        foreach ($gurus as $guru) {
            $listMapel = array_filter(array_map('trim', explode(',', (string) $guru->mata_pelajaran)));
            $updatedList = array_map(
                fn ($item) => mb_strtolower($item) === mb_strtolower($mapel->nama_mapel) ? $mapel->nama_mapel : $item,
                $listMapel
            );
            if ($listMapel !== $updatedList) {
                $guru->update(['mata_pelajaran' => implode(', ', array_unique($updatedList))]);
                $this->syncGuruModelToMaster($guru);
            }
        }

        return redirect()->back()->with('success', 'Mata pelajaran baru berhasil ditambahkan & disinkronkan dengan Data Guru!');
    }

    public function updateMapel(Request $request, $id)
    {
        $mapel = \App\Models\MataPelajaran::findOrFail($id);
        $namaLama = trim((string) $mapel->nama_mapel);

        $request->merge([
            'kode_mapel' => strtoupper(trim((string) $request->kode_mapel)),
            'nama_mapel' => trim((string) $request->nama_mapel),
        ]);

        $request->validate([
            'kode_mapel' => 'required|string|max:20|unique:mata_pelajaran,kode_mapel,' . $id,
            'nama_mapel' => 'required|string|max:100|unique:mata_pelajaran,nama_mapel,' . $id,
            'kkm'        => 'required|integer|min:1|max:100',
        ], [
            'kode_mapel.unique' => 'Kode mata pelajaran sudah digunakan mapel lain.',
            'nama_mapel.unique' => 'Nama mata pelajaran sudah digunakan mapel lain.',
        ]);

        $namaBaru = $request->nama_mapel;

        $mapel->update([
            'kode_mapel' => $request->kode_mapel,
            'nama_mapel' => $namaBaru,
            'kkm'        => $request->kkm,
        ]);

        if (mb_strtolower($namaLama) !== mb_strtolower($namaBaru)) {
            $gurus = User::where('role', 'guru')->get();
            foreach ($gurus as $guru) {
                $listMapel = array_filter(array_map('trim', explode(',', (string) $guru->mata_pelajaran)));
                $updatedList = array_map(
                    fn ($item) => mb_strtolower($item) === mb_strtolower($namaLama) ? $namaBaru : $item,
                    $listMapel
                );
                if ($listMapel !== $updatedList) {
                    $guru->update([
                        'mata_pelajaran' => implode(', ', array_unique($updatedList)),
                    ]);
                    $this->syncGuruModelToMaster($guru);
                }
            }

            if (Schema::hasTable('jadwal')) {
                $hasMapelId = Schema::hasColumn('jadwal', 'mapel_id');
                $hasMapelNama = Schema::hasColumn('jadwal', 'mata_pelajaran');
                $jadwalUpdate = [];
                if ($hasMapelId) {
                    $jadwalUpdate['mapel_id'] = $mapel->id;
                }
                if ($hasMapelNama) {
                    $jadwalUpdate['mata_pelajaran'] = $namaBaru;
                }
                if (!empty($jadwalUpdate)) {
                    DB::table('jadwal')
                        ->where(function ($q) use ($mapel, $namaLama, $hasMapelId, $hasMapelNama) {
                            if ($hasMapelId) {
                                $q->where('mapel_id', $mapel->id);
                            }
                            if ($hasMapelNama) {
                                if ($hasMapelId) {
                                    $q->orWhere('mata_pelajaran', $namaLama);
                                } else {
                                    $q->where('mata_pelajaran', $namaLama);
                                }
                            }
                        })
                        ->update($jadwalUpdate);
                }
            }

            if (Schema::hasTable('nilai_rapor') && Schema::hasColumn('nilai_rapor', 'mata_pelajaran')) {
                DB::table('nilai_rapor')
                    ->where('mata_pelajaran', $namaLama)
                    ->update(['mata_pelajaran' => $namaBaru]);
            }
        }

        return redirect()->back()->with('success', 'Data Mata Pelajaran berhasil diperbarui dan disinkronkan ke Data Guru, Jadwal, serta Rapor Siswa!');
    }

    public function destroyMapel($id)
    {
        $mapel = \App\Models\MataPelajaran::findOrFail($id);
        $namaMapel = trim((string) $mapel->nama_mapel);

        if (Schema::hasTable('jadwal')) {
            $hasMapelId = Schema::hasColumn('jadwal', 'mapel_id');
            $hasMapelNama = Schema::hasColumn('jadwal', 'mata_pelajaran');
            if ($hasMapelId || $hasMapelNama) {
                $dipakaiJadwal = DB::table('jadwal')
                    ->where(function ($q) use ($mapel, $namaMapel, $hasMapelId, $hasMapelNama) {
                        if ($hasMapelId) {
                            $q->where('mapel_id', $mapel->id);
                        }
                        if ($hasMapelNama) {
                            if ($hasMapelId) {
                                $q->orWhere('mata_pelajaran', $namaMapel);
                            } else {
                                $q->where('mata_pelajaran', $namaMapel);
                            }
                        }
                    })
                    ->count();

                if ($dipakaiJadwal > 0) {
                    return redirect()->back()->withErrors([
                        "Mata pelajaran \"{$namaMapel}\" tidak dapat dihapus karena masih digunakan pada {$dipakaiJadwal} jadwal pelajaran (termasuk arsip)."
                    ]);
                }
            }
        }

        if (Schema::hasTable('nilai_rapor') && Schema::hasColumn('nilai_rapor', 'mata_pelajaran')) {
            $dipakaiRapor = DB::table('nilai_rapor')
                ->whereRaw('LOWER(TRIM(mata_pelajaran)) = ?', [mb_strtolower($namaMapel)])
                ->count();

            if ($dipakaiRapor > 0) {
                return redirect()->back()->withErrors([
                    "Mata pelajaran \"{$namaMapel}\" tidak dapat dihapus karena masih memiliki {$dipakaiRapor} data nilai rapor."
                ]);
            }
        }

        $gurus = User::where('role', 'guru')->get();
        foreach ($gurus as $guru) {
            $listMapel = array_filter(array_map('trim', explode(',', (string) $guru->mata_pelajaran)));
            $filteredList = array_filter(
                $listMapel,
                fn ($item) => mb_strtolower($item) !== mb_strtolower($namaMapel)
            );
            if (count($listMapel) !== count($filteredList)) {
                $guru->update([
                    'mata_pelajaran' => count($filteredList) > 0 ? implode(', ', $filteredList) : null,
                ]);
                $this->syncGuruModelToMaster($guru);
            }
        }

        $mapel->delete();
        return redirect()->back()->with('success', 'Data Mata Pelajaran berhasil dihapus!');
    }

    // ==========================================
    // DATA GURU & KARYAWAN
    // ==========================================
    public function indexGuru()
    {
        $userTable = $this->getUserTable();
        $this->ensureUserColumns($userTable);
        $this->syncExistingGuruMapelsToMaster(false);

        $gurus = $this->sortGurusByKelas(User::where('role', 'guru')->get());
        $daftar_kelas = Schema::hasTable('kelas')
            ? \App\Models\Kelas::orderByRaw("CAST(nama_kelas AS UNSIGNED), nama_kelas")->get()
            : collect();
        $mapels = Schema::hasTable('mata_pelajaran')
            ? \App\Models\MataPelajaran::orderBy('nama_mapel', 'asc')->get()
            : collect();

        return view('admin.data-guru', compact('gurus', 'daftar_kelas', 'mapels'));
    }

    public function storeGuru(Request $request)
    {
        $userTable = $this->getUserTable();
        $this->ensureUserColumns($userTable);

        $request->validate([
            'name'               => 'required|string|max:255',
            'username'           => 'required|string|max:50|unique:' . $userTable . ',username',
            'email'              => 'required|email|unique:' . $userTable . ',email',
            'jabatan'            => 'required|string|max:100',
            'password'           => 'required|string|min:6',
            'wali_kelas'         => 'nullable|string|max:50',
            'mata_pelajaran'     => 'nullable|array',
            'mata_pelajaran.*'   => 'string|max:100',
            'riwayat_pendidikan' => 'nullable|string',
            'npwp'               => 'nullable|string|max:50',
            'ttl'                => 'nullable|string|max:120',
            'tmt_kerja'          => 'nullable|string|max:60',
            'masa_kerja'         => 'nullable|string|max:30',
            'golongan'           => 'nullable|string|max:30',
            'alamat'             => 'nullable|string',
            'foto'               => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ], [
            'jabatan.required' => 'Jabatan wajib diisi atau dipilih.',
        ]);

        $namaGuruClean  = trim((string) $request->name);
        $jabatanClean   = trim((string) $request->jabatan);
        $waliKelasClean = $this->normalizeKelas($request->wali_kelas);
        if (empty($waliKelasClean) && preg_match('/wali\s*kelas\s*([0-9a-zA-Z]+)/i', $jabatanClean, $m)) {
            $waliKelasClean = $this->normalizeKelas($m[1]);
        }

        $isNonTeaching  = $this->isNonTeachingJabatan($jabatanClean);
        $isKepsek       = str_contains(mb_strtolower($jabatanClean), 'kepala sekolah');

        $mapelList = array_unique(array_filter(array_map('trim', (array) $request->input('mata_pelajaran', []))));
        if (empty($mapelList) && !empty($waliKelasClean) && Schema::hasTable('mata_pelajaran')) {
            $masterMapels = \App\Models\MataPelajaran::pluck('nama_mapel')->toArray();
            $mapelList = array_values(array_filter($masterMapels, function ($m) {
                $ml = mb_strtolower($m);
                return !str_contains($ml, 'agama')
                    && !str_contains($ml, 'mandarin')
                    && !str_contains($ml, 'inggris')
                    && !str_contains($ml, 'tik')
                    && !str_contains($ml, 'pjok');
            }));
        }

        if (empty($mapelList) && !$isNonTeaching && !$isKepsek) {
            return redirect()->back()->withInput()->withErrors([
                'mata_pelajaran' => 'Pilih minimal 1 mata pelajaran untuk guru ini.',
            ]);
        }

        if (!$isNonTeaching && count($mapelList) > 0) {
            $mapelList = $this->syncNamaMapelToMaster($mapelList);
        }

        $mapelGabungan = (!$isNonTeaching && count($mapelList) > 0) ? implode(', ', $mapelList) : null;

        $fotoPath = null;
        if ($request->hasFile('foto')) {
            $fotoPath = $request->file('foto')->store('profil_guru', 'public');
        }

        DB::transaction(function () use ($request, $namaGuruClean, $jabatanClean, $waliKelasClean, $mapelGabungan, $fotoPath) {
            if (!empty($waliKelasClean)) {
                $mantanWali = User::where('role', 'guru')
                    ->where('wali_kelas', $waliKelasClean)
                    ->get();
                foreach ($mantanWali as $mw) {
                    $mw->update(['wali_kelas' => null]);
                    $this->syncGuruModelToMaster($mw);
                }
            }

            $userData = [
                'name'               => $namaGuruClean,
                'username'           => trim((string) $request->username),
                'email'              => trim((string) $request->email),
                'password'           => Hash::make($request->password),
                'role'               => 'guru',
                'jabatan'            => $jabatanClean,
                'wali_kelas'         => $waliKelasClean,
                'mata_pelajaran'     => $mapelGabungan,
                'riwayat_pendidikan' => $request->riwayat_pendidikan,
                'npwp'               => $request->npwp,
                'ttl'                => $request->ttl,
                'tmt_kerja'          => $request->tmt_kerja,
                'masa_kerja'         => $request->masa_kerja,
                'golongan'           => $request->golongan,
                'alamat'             => $request->alamat,
                'foto'               => $fotoPath,
            ];

            $newGuru = User::create($userData);
            $this->syncUserKeTabelGuru((int) $newGuru->id, $userData);

            if (!empty($waliKelasClean) && Schema::hasTable('kelas')) {
                \App\Models\Kelas::where('wali_kelas', $namaGuruClean)
                    ->where('nama_kelas', '!=', $waliKelasClean)
                    ->update(['wali_kelas' => null]);

                \App\Models\Kelas::updateOrCreate(
                    ['nama_kelas' => $waliKelasClean],
                    [
                        'tingkat'    => substr($waliKelasClean, 0, 1),
                        'wali_kelas' => $namaGuruClean,
                    ]
                );
            }
        });

        return redirect()->back()->with('success', 'Data Guru / Karyawan berhasil ditambahkan & disinkronkan!');
    }

    public function updateGuru(Request $request, $id)
    {
        $userTable = $this->getUserTable();
        $this->ensureUserColumns($userTable);

        $guru = User::where('role', 'guru')->findOrFail($id);
        $namaLama = $guru->name;
        $waliKelasLama = $this->normalizeKelas($guru->wali_kelas);

        if ($request->input('master_mapel_empty') === '1') {
            return redirect()->route('admin.mapel')->withErrors([
                'Master Mata Pelajaran masih kosong. Tambahkan mata pelajaran terlebih dahulu sebelum menghubungkan ke guru.'
            ]);
        }

        $request->validate([
            'name'               => 'required|string|max:255',
            'username'           => 'required|string|max:50|unique:' . $userTable . ',username,' . $id,
            'email'              => 'required|email|unique:' . $userTable . ',email,' . $id,
            'jabatan'            => 'required|string|max:100',
            'password'           => 'nullable|string|min:6',
            'wali_kelas'         => 'nullable|string|max:50',
            'mata_pelajaran'     => 'nullable|array',
            'mata_pelajaran.*'   => 'string|max:100',
            'riwayat_pendidikan' => 'nullable|string',
            'npwp'               => 'nullable|string|max:50',
            'ttl'                => 'nullable|string|max:120',
            'tmt_kerja'          => 'nullable|string|max:60',
            'masa_kerja'         => 'nullable|string|max:30',
            'golongan'           => 'nullable|string|max:30',
            'alamat'             => 'nullable|string',
            'foto'               => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ], [
            'jabatan.required' => 'Jabatan wajib diisi atau dipilih.',
        ]);

        $namaBaru      = trim((string) $request->name);
        $jabatanBaru   = trim((string) $request->jabatan);
        $waliKelasBaru = $this->normalizeKelas($request->wali_kelas);
        if (empty($waliKelasBaru) && preg_match('/wali\s*kelas\s*([0-9a-zA-Z]+)/i', $jabatanBaru, $m)) {
            $waliKelasBaru = $this->normalizeKelas($m[1]);
        }

        $isNonTeaching = $this->isNonTeachingJabatan($jabatanBaru);
        $isKepsek      = str_contains(mb_strtolower($jabatanBaru), 'kepala sekolah');

        $mapelList = array_unique(array_filter(array_map('trim', (array) $request->input('mata_pelajaran', []))));
        if (empty($mapelList) && !empty($waliKelasBaru) && !$request->has('mapel_form_submitted') && Schema::hasTable('mata_pelajaran')) {
            $masterMapels = \App\Models\MataPelajaran::pluck('nama_mapel')->toArray();
            $mapelList = array_values(array_filter($masterMapels, function ($m) {
                $ml = mb_strtolower($m);
                return !str_contains($ml, 'agama')
                    && !str_contains($ml, 'mandarin')
                    && !str_contains($ml, 'inggris')
                    && !str_contains($ml, 'tik')
                    && !str_contains($ml, 'pjok');
            }));
        }

        if (empty($mapelList) && !$isNonTeaching && !$isKepsek && !$request->has('mapel_form_submitted')) {
            return redirect()->back()->withInput()->withErrors([
                'mata_pelajaran' => 'Pilih minimal 1 mata pelajaran untuk guru ini.',
            ]);
        }

        if (!$isNonTeaching && count($mapelList) > 0) {
            $mapelList = $this->syncNamaMapelToMaster($mapelList);
        }

        $mapelGabungan = (!$isNonTeaching && count($mapelList) > 0) ? implode(', ', $mapelList) : null;

        $fotoPath = $guru->foto;
        if ($request->hasFile('foto')) {
            if ($fotoPath && Storage::disk('public')->exists($fotoPath)) {
                Storage::disk('public')->delete($fotoPath);
            }
            $fotoPath = $request->file('foto')->store('profil_guru', 'public');
        }

        $data = [
            'name'               => $namaBaru,
            'username'           => trim((string) $request->username),
            'email'              => trim((string) $request->email),
            'jabatan'            => $jabatanBaru,
            'wali_kelas'         => $waliKelasBaru,
            'mata_pelajaran'     => $mapelGabungan,
            'riwayat_pendidikan' => $request->has('riwayat_pendidikan') ? $request->riwayat_pendidikan : $guru->riwayat_pendidikan,
            'npwp'               => $request->has('npwp') ? $request->npwp : $guru->npwp,
            'ttl'                => $request->has('ttl') ? $request->ttl : $guru->ttl,
            'tmt_kerja'          => $request->has('tmt_kerja') ? $request->tmt_kerja : $guru->tmt_kerja,
            'masa_kerja'         => $request->has('masa_kerja') ? $request->masa_kerja : $guru->masa_kerja,
            'golongan'           => $request->has('golongan') ? $request->golongan : $guru->golongan,
            'alamat'             => $request->has('alamat') ? $request->alamat : $guru->alamat,
            'foto'               => $fotoPath,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        DB::transaction(function () use ($guru, $data, $namaLama, $namaBaru, $waliKelasLama, $waliKelasBaru) {
            $guru->update($data);
            $this->syncUserKeTabelGuru((int) $guru->id, $data);

            if (Schema::hasTable('kelas')) {
                if (!empty($waliKelasLama) && $waliKelasLama !== $waliKelasBaru) {
                    \App\Models\Kelas::where('nama_kelas', $waliKelasLama)
                        ->update(['wali_kelas' => null]);
                }

                if ($namaLama !== $namaBaru) {
                    \App\Models\Kelas::where('wali_kelas', $namaLama)
                        ->update(['wali_kelas' => $waliKelasBaru ? $namaBaru : null]);
                }

                if (!empty($waliKelasBaru)) {
                    $mantanWali = User::where('role', 'guru')
                        ->where('id', '!=', $guru->id)
                        ->where('wali_kelas', $waliKelasBaru)
                        ->get();
                    foreach ($mantanWali as $mw) {
                        $mw->update(['wali_kelas' => null]);
                        $this->syncGuruModelToMaster($mw);
                    }

                    \App\Models\Kelas::whereIn('wali_kelas', [$namaLama, $namaBaru])
                        ->where('nama_kelas', '!=', $waliKelasBaru)
                        ->update(['wali_kelas' => null]);

                    \App\Models\Kelas::updateOrCreate(
                        ['nama_kelas' => $waliKelasBaru],
                        [
                            'tingkat'    => substr($waliKelasBaru, 0, 1),
                            'wali_kelas' => $namaBaru,
                        ]
                    );
                } else {
                    \App\Models\Kelas::whereIn('wali_kelas', [$namaLama, $namaBaru])
                        ->update(['wali_kelas' => null]);
                }
            }
        });

        return redirect()->back()->with('success', 'Data Guru / Karyawan & Mata Pelajaran Pengampu berhasil diperbarui & disinkronkan!');
    }

    public function destroyGuru($id)
    {
        $guru = User::where('role', 'guru')->findOrFail($id);
        $taAktifId = $this->getTahunAjaranAktifId();

        // Cegah penghapusan jika guru masih memiliki jadwal pada tahun ajaran aktif
        if (Schema::hasTable('jadwal')) {
            $qJadwalAktif = \App\Models\Jadwal::where('guru_id', $guru->id);
            if (Schema::hasColumn('jadwal', 'tahun_ajaran_id')) {
                $qJadwalAktif->where('tahun_ajaran_id', $taAktifId);
            }
            $jumlahJadwalAktif = $qJadwalAktif->count();
            if ($jumlahJadwalAktif > 0) {
                return redirect()->back()->withErrors([
                    "Guru \"{$guru->name}\" tidak dapat dihapus karena masih memiliki {$jumlahJadwalAktif} jadwal mengajar aktif. Alihkan atau hapus jadwalnya terlebih dahulu di menu Jadwal Pelajaran."
                ]);
            }
        }

        if ($guru->foto && Storage::disk('public')->exists($guru->foto)) {
            Storage::disk('public')->delete($guru->foto);
        }

        if (Schema::hasTable('kelas')) {
            $qKelas = \App\Models\Kelas::where('wali_kelas', $guru->name);
            $waliKelasNorm = $this->normalizeKelas($guru->wali_kelas);
            if (!empty($waliKelasNorm)) {
                $qKelas->orWhere('nama_kelas', $waliKelasNorm);
            }
            $qKelas->update(['wali_kelas' => null]);
        }

        foreach (['guru', 'gurus'] as $tblGuru) {
            if (!Schema::hasTable($tblGuru)) {
                continue;
            }
            if (Schema::hasColumn($tblGuru, 'user_id')) {
                DB::table($tblGuru)->where('user_id', $guru->id)->delete();
            }
            foreach (['nip', 'nuptk', 'username'] as $idCol) {
                if (!empty($guru->username) && Schema::hasColumn($tblGuru, $idCol)) {
                    DB::table($tblGuru)->where($idCol, $guru->username)->delete();
                }
            }
        }

        $guru->delete();
        return redirect()->back()->with('success', 'Data Guru / Karyawan berhasil dihapus permanen!');
    }

    public function cetakGuru(Request $request)
    {
        $format = $request->query('format', 'print');
        $gurus = $this->sortGurusByKelas(User::where('role', 'guru')->get());

        if ($format === 'excel') {
            $fileName = "Data_Guru_dan_Karyawan_" . date('Y-m-d') . ".csv";
            $headers = [
                "Content-type"        => "text/csv; charset=UTF-8",
                "Content-Disposition" => "attachment; filename=$fileName",
                "Pragma"              => "no-cache",
                "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
                "Expires"             => "0",
            ];
            $columns = ['No', 'Nama Lengkap', 'NUPTK/Username', 'Jabatan', 'Mata Pelajaran', 'Wali Kelas', 'Pendidikan', 'Golongan', 'Alamat'];
            $callback = function () use ($gurus, $columns) {
                $file = fopen('php://output', 'w');
                fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
                fputcsv($file, $columns);
                foreach ($gurus as $index => $guru) {
                    fputcsv($file, [
                        $index + 1,
                        $guru->name,
                        $guru->username,
                        $guru->jabatan ?? ($guru->wali_kelas ? 'Wali Kelas ' . $guru->wali_kelas : 'Guru Mata Pelajaran'),
                        $guru->mata_pelajaran ?? '-',
                        $guru->wali_kelas ? 'Kelas ' . $guru->wali_kelas : '-',
                        $guru->riwayat_pendidikan ?? '-',
                        $guru->golongan ?? '-',
                        $guru->alamat ?? '-',
                    ]);
                }
                fclose($file);
            };
            return response()->stream($callback, 200, $headers);
        }

        return view('admin.cetak-guru', compact('gurus'));
    }

    public function importGuru(Request $request)
    {
        $userTable = $this->getUserTable();
        $this->ensureUserColumns($userTable);

        $uploadedFile = $request->file('file_excel') ?? $request->file('file');

        if (!$uploadedFile) {
            return redirect()->back()->withErrors(['file_excel' => 'Silakan pilih file Excel (.xlsx / .csv) terlebih dahulu.']);
        }

        $validator = Validator::make(
            ['file_excel' => $uploadedFile],
            ['file_excel' => 'required|file|mimes:xlsx,xls,csv,txt|max:5120'],
            [
                'file_excel.mimes' => 'Format file harus berupa Excel (.xlsx, .xls) atau CSV (.csv).',
                'file_excel.max'   => 'Ukuran file maksimal 5 MB.',
            ]
        );
        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator);
        }

        try {
            $rows = $this->parseSpreadsheetRows(
                $uploadedFile->getRealPath(),
                strtolower($uploadedFile->getClientOriginalExtension())
            );
        } catch (\Throwable $e) {
            return redirect()->back()->withErrors(['file_excel' => 'Gagal membaca file Excel: ' . $e->getMessage()]);
        }

        if (count($rows) < 2) {
            return redirect()->back()->withErrors(['file_excel' => 'File kosong atau tidak memiliki data guru yang dapat diimpor.']);
        }

        $masterMapels = Schema::hasTable('mata_pelajaran')
            ? \App\Models\MataPelajaran::pluck('nama_mapel')->toArray()
            : [];

        $reportHeaderIdx = null;
        foreach ($rows as $idx => $r) {
            $joined = mb_strtolower(implode(' ', array_map('strval', $r)));
            if (str_contains($joined, 'nama/nuptk') || (str_contains($joined, 'jabatan') && str_contains($joined, 'pendidikan'))) {
                $reportHeaderIdx = $idx;
                break;
            }
        }

        $parsedGurus = [];

        if ($reportHeaderIdx !== null) {
            for ($i = $reportHeaderIdx + 1; $i < count($rows); $i++) {
                $row = $rows[$i];
                $noVal = trim((string) ($row[0] ?? ''));
                $namaRaw = trim((string) ($row[1] ?? ''));

                if ($noVal === '' || !is_numeric($noVal) || $namaRaw === '') {
                    continue;
                }

                $namaVal = $namaRaw;
                $nuptk = '';

                if (preg_match('/^(.*?)\r?\n\s*NUPTK\.?\s*(.+)$/is', $namaRaw, $mCell)) {
                    $namaVal = trim($mCell[1]);
                    $cleanNuptk = trim($mCell[2]);
                    if ($cleanNuptk !== '' && $cleanNuptk !== '-') {
                        $nuptk = $cleanNuptk;
                    }
                }

                if ($nuptk === '' && isset($rows[$i + 1])) {
                    $nextCol1 = trim((string) ($rows[$i + 1][1] ?? ''));
                    if (stripos($nextCol1, 'NUPTK') !== false) {
                        $cleanNuptk = trim(preg_replace('/^NUPTK\.?\s*/i', '', $nextCol1));
                        if ($cleanNuptk !== '' && $cleanNuptk !== '-') {
                            $nuptk = $cleanNuptk;
                        }
                    }
                }

                $npwpVal       = trim((string) ($row[2] ?? ''));
                $ttlVal        = trim((string) ($row[3] ?? ''));
                $tmtKerjaVal   = trim((string) ($row[4] ?? ''));
                $masaKerjaVal  = trim((string) ($row[5] ?? ''));
                $jabatan       = trim((string) ($row[6] ?? ''));
                $golonganVal   = trim((string) ($row[7] ?? ''));
                $pendidikan    = trim((string) ($row[10] ?? ''));
                $alamatVal     = trim((string) ($row[11] ?? ''));

                $waliKelas = null;
                if (preg_match('/wali\s*kelas\s*(\d+)/i', $jabatan, $m)) {
                    $waliKelas = $this->normalizeKelas($m[1]);
                }

                $jabatanFinal = $jabatan !== ''
                    ? $jabatan
                    : ($waliKelas ? 'Wali Kelas ' . $waliKelas : 'Guru Mata Pelajaran');

                $parsedGurus[] = [
                    'name'               => $namaVal,
                    'username'           => $nuptk,
                    'email'              => '',
                    'jabatan'            => $jabatanFinal,
                    'wali_kelas'         => $waliKelas,
                    'mata_pelajaran'     => $this->resolveMapelByJabatanDanPendidikan($jabatanFinal, $pendidikan, $masterMapels),
                    'riwayat_pendidikan' => $pendidikan !== '' ? $pendidikan : null,
                    'npwp'               => $npwpVal !== '' && $npwpVal !== '-' ? $npwpVal : null,
                    'ttl'                => $ttlVal !== '' && $ttlVal !== '-' ? $ttlVal : null,
                    'tmt_kerja'          => $tmtKerjaVal !== '' && $tmtKerjaVal !== '-' ? $tmtKerjaVal : null,
                    'masa_kerja'         => $masaKerjaVal !== '' && $masaKerjaVal !== '-' ? $masaKerjaVal . ' Tahun' : null,
                    'golongan'           => $golonganVal !== '' && $golonganVal !== '-' ? $golonganVal : null,
                    'alamat'             => $alamatVal !== '' && $alamatVal !== '-' ? $alamatVal : null,
                    'password'           => '',
                ];
            }
        } else {
            $header = array_map(fn ($h) => strtolower(trim(preg_replace('/[^a-zA-Z0-9_]/', '_', (string) $h), '_')), $rows[0]);
            $hasJabatanCol = array_search('jabatan', $header) !== false;

            if ($hasJabatanCol) {
                $map = [
                    'name'               => array_search('nama_guru', $header) !== false ? array_search('nama_guru', $header) : (array_search('nama', $header) !== false ? array_search('nama', $header) : 0),
                    'username'           => array_search('nuptk', $header) !== false ? array_search('nuptk', $header) : (array_search('username', $header) !== false ? array_search('username', $header) : 1),
                    'email'              => array_search('email', $header) !== false ? array_search('email', $header) : 2,
                    'jabatan'            => array_search('jabatan', $header),
                    'wali_kelas'         => array_search('wali_kelas', $header) !== false ? array_search('wali_kelas', $header) : 4,
                    'mata_pelajaran'     => array_search('mata_pelajaran', $header) !== false ? array_search('mata_pelajaran', $header) : 5,
                    'riwayat_pendidikan' => array_search('riwayat_pendidikan', $header) !== false ? array_search('riwayat_pendidikan', $header) : 6,
                    'password'           => array_search('password', $header) !== false ? array_search('password', $header) : 7,
                ];
            } else {
                $map = [
                    'name'               => array_search('nama_guru', $header) !== false ? array_search('nama_guru', $header) : (array_search('nama', $header) !== false ? array_search('nama', $header) : 0),
                    'username'           => array_search('nuptk', $header) !== false ? array_search('nuptk', $header) : (array_search('username', $header) !== false ? array_search('username', $header) : 1),
                    'email'              => array_search('email', $header) !== false ? array_search('email', $header) : 2,
                    'jabatan'            => null,
                    'wali_kelas'         => array_search('wali_kelas', $header) !== false ? array_search('wali_kelas', $header) : 3,
                    'mata_pelajaran'     => array_search('mata_pelajaran', $header) !== false ? array_search('mata_pelajaran', $header) : 4,
                    'riwayat_pendidikan' => array_search('riwayat_pendidikan', $header) !== false ? array_search('riwayat_pendidikan', $header) : 5,
                    'password'           => array_search('password', $header) !== false ? array_search('password', $header) : 6,
                ];
            }

            for ($i = 1; $i < count($rows); $i++) {
                $r = $rows[$i];
                $namaVal = trim((string) ($r[$map['name']] ?? ''));
                if ($namaVal === '') {
                    continue;
                }
                $wkRaw = trim((string) ($r[$map['wali_kelas']] ?? ''));
                $wkClean = $wkRaw !== '' ? $this->normalizeKelas($wkRaw) : null;
                $jabRaw = $map['jabatan'] !== null ? trim((string) ($r[$map['jabatan']] ?? '')) : '';
                $jabFinal = $jabRaw !== '' ? $jabRaw : ($wkClean ? 'Wali Kelas ' . $wkClean : 'Guru Mata Pelajaran');
                if ($wkClean === null && preg_match('/wali\s*kelas\s*([0-9a-zA-Z]+)/i', $jabFinal, $m)) {
                    $wkClean = $this->normalizeKelas($m[1]);
                }

                $pendRaw = trim((string) ($r[$map['riwayat_pendidikan']] ?? ''));
                $mapelRaw = trim((string) ($r[$map['mata_pelajaran']] ?? ''));

                $parsedGurus[] = [
                    'name'               => $namaVal,
                    'username'           => trim((string) ($r[$map['username']] ?? '')),
                    'email'              => trim((string) ($r[$map['email']] ?? '')),
                    'jabatan'            => $jabFinal,
                    'wali_kelas'         => $wkClean,
                    'mata_pelajaran'     => $this->isNonTeachingJabatan($jabFinal)
                        ? null
                        : ($mapelRaw !== '' ? $mapelRaw : $this->resolveMapelByJabatanDanPendidikan($jabFinal, $pendRaw, $masterMapels)),
                    'riwayat_pendidikan' => $pendRaw !== '' ? $pendRaw : null,
                    'npwp'               => null,
                    'ttl'                => null,
                    'tmt_kerja'          => null,
                    'masa_kerja'         => null,
                    'golongan'           => null,
                    'alamat'             => null,
                    'password'           => trim((string) ($r[$map['password']] ?? '')),
                ];
            }
        }

        $inserted = 0;
        $updated = 0;

        foreach ($parsedGurus as $item) {
            $namaClean = $item['name'];
            $existing = User::where('role', 'guru')
                ->where(function ($q) use ($namaClean, $item) {
                    $q->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($namaClean)]);
                    if ($item['username'] !== '') {
                        $q->orWhere('username', $item['username']);
                    }
                })
                ->first();

            if ($item['username'] !== '') {
                $usernameSave = $item['username'];
            } elseif ($existing && !empty($existing->username)) {
                $usernameSave = $existing->username;
            } else {
                $baseSlug = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', explode(',', $namaClean)[0])) ?: 'guru';
                $usernameSave = DB::table($userTable)->where('username', $baseSlug)->exists()
                    ? $baseSlug . '_' . rand(10, 99)
                    : $baseSlug;
            }

            if ($item['email'] !== '' && filter_var($item['email'], FILTER_VALIDATE_EMAIL)) {
                $emailSave = $item['email'];
            } elseif ($existing && !empty($existing->email)) {
                $emailSave = $existing->email;
            } else {
                $sanitized = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $usernameSave)) ?: 'guru';
                $baseEmail = $sanitized . '@guru.gempi.local';
                $emailSave = DB::table($userTable)->where('email', $baseEmail)->exists()
                    ? $sanitized . '_' . uniqid() . '@guru.gempi.local'
                    : $baseEmail;
            }

            $waliKelasClean = $item['wali_kelas'];

            if (!empty($waliKelasClean)) {
                $mantanWali = User::where('role', 'guru')
                    ->when($existing, fn ($q) => $q->where('id', '!=', $existing->id))
                    ->where('wali_kelas', $waliKelasClean)
                    ->get();
                foreach ($mantanWali as $mw) {
                    $mw->update(['wali_kelas' => null]);
                    $this->syncGuruModelToMaster($mw);
                }
            }

            $syncedMapels = $this->syncNamaMapelToMaster($item['mata_pelajaran']);
            $mapelFinal = count($syncedMapels) > 0 ? implode(', ', $syncedMapels) : null;

            $payload = [
                'name'               => $namaClean,
                'username'           => $usernameSave,
                'email'              => $emailSave,
                'role'               => 'guru',
                'jabatan'            => $item['jabatan'],
                'wali_kelas'         => $waliKelasClean,
                'mata_pelajaran'     => $mapelFinal,
                'riwayat_pendidikan' => $item['riwayat_pendidikan'],
                'npwp'               => $item['npwp'] ?? ($existing->npwp ?? null),
                'ttl'                => $item['ttl'] ?? ($existing->ttl ?? null),
                'tmt_kerja'          => $item['tmt_kerja'] ?? ($existing->tmt_kerja ?? null),
                'masa_kerja'         => $item['masa_kerja'] ?? ($existing->masa_kerja ?? null),
                'golongan'           => $item['golongan'] ?? ($existing->golongan ?? null),
                'alamat'             => $item['alamat'] ?? ($existing->alamat ?? null),
            ];

            if ($existing) {
                if ($item['password'] !== '') {
                    $payload['password'] = Hash::make($item['password']);
                }
                $existing->update($payload);
                $this->syncUserKeTabelGuru((int) $existing->id, $payload);
                $updated++;
            } else {
                $payload['password'] = Hash::make($item['password'] !== '' ? $item['password'] : $usernameSave);
                $createdGuru = User::create($payload);
                $this->syncUserKeTabelGuru((int) $createdGuru->id, $payload);
                $inserted++;
            }

            if (!empty($waliKelasClean) && Schema::hasTable('kelas')) {
                \App\Models\Kelas::where('wali_kelas', $namaClean)
                    ->where('nama_kelas', '!=', $waliKelasClean)
                    ->update(['wali_kelas' => null]);

                \App\Models\Kelas::updateOrCreate(
                    ['nama_kelas' => $waliKelasClean],
                    [
                        'tingkat'    => substr($waliKelasClean, 0, 1),
                        'wali_kelas' => $namaClean,
                    ]
                );
            }
        }

        $totalDiproses = $inserted + $updated;
        $msg = "Impor Data Guru & Karyawan selesai ({$totalDiproses} data diproses): {$inserted} data baru ditambahkan, {$updated} data diperbarui, dan mata pelajaran otomatis disinkronkan.";

        return redirect()->back()->with('success', $msg);
    }

    public function downloadTemplateGuru()
    {
        $fileName = 'Template_Impor_Guru_SD_Gembala_Baik_1.csv';
        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ];

        $callback = function () {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($file, ['nama_guru', 'nuptk', 'email', 'jabatan', 'wali_kelas', 'mata_pelajaran', 'riwayat_pendidikan', 'password']);
            fputcsv($file, ['Winarno, S.Pd', '1843751654220002', 'winarno@guru.gempi.local', 'Kepala Sekolah', '', 'PJOK', 'S1 PJOK', '123456']);
            fputcsv($file, ['Cicilia Susanti, S.Pd.SD.', '4736750652300062', 'cicilia@guru.gempi.local', 'Wali Kelas 6', '6', 'Matematika, Bahasa Indonesia', 'S1 PGSD', '123456']);
            fputcsv($file, ['Willy Adam Yulio, S.E', 'willyadamyulio', 'willy@guru.gempi.local', 'Tata Usaha', '', '', 'S1 Manajemen Keuangan', '123456']);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    // ==========================================
    // DATA SISWA, ORANG TUA, RIWAYAT KELAS, IMPOR & KENAIKAN KELAS
    // ==========================================
    public function indexSiswa(Request $request)
    {
        $userTable = $this->getUserTable();
        $this->ensureUserColumns($userTable);
        $this->ensureAcademicConsistencySchema();

        $ta_aktif = $this->getTahunAjaranAktif();
        $daftar_ta = TahunAjaran::orderBy('nama_tahun', 'asc')
            ->orderByRaw("CASE WHEN LOWER(TRIM(semester)) = 'ganjil' THEN 1 ELSE 2 END ASC")
            ->get();

        $selectedTaId = (int) $request->query('tahun_ajaran_id', $ta_aktif->id);
        $ta_terpilih = $daftar_ta->firstWhere('id', $selectedTaId) ?? $ta_aktif;
        $is_periode_aktif = ((int) $ta_terpilih->id === (int) $ta_aktif->id);

        $terpilihKey = $this->getTaOrderKey($ta_terpilih);
        $ta_sebelumnya = $daftar_ta
            ->filter(fn ($t) => strcmp($this->getTaOrderKey($t), $terpilihKey) < 0)
            ->last();

        $daftar_kelas = Schema::hasTable('kelas')
            ? \App\Models\Kelas::orderByRaw("CAST(nama_kelas AS UNSIGNED), nama_kelas")->get()
            : collect();
        $gurus = $this->sortGurusByKelas(
            User::where('role', 'guru')->get()->reject(fn ($g) => $this->isNonTeachingJabatan($g->jabatan))
        );

        $kelasAktifRaw = $request->query('kelas', 'Semua Kelas');
        $kelasAktif = $kelasAktifRaw === 'Semua Kelas' ? 'Semua Kelas' : $this->normalizeKelas($kelasAktifRaw);

        $statusAktif = $request->query('status', 'aktif');
        if (!in_array($statusAktif, ['aktif', 'naik_kelas', 'tinggal_kelas', 'alumni', 'semua'], true)) {
            $statusAktif = 'aktif';
        }

        // Ambil seluruh siswa yang TERIKAT ke $ta_terpilih melalui riwayat_kelas
        $semuaSiswaTa = $this->getSiswaCollectionByTa($ta_terpilih, true);

        // KPI Card dihitung berdasarkan Tahun Ajaran yang sedang dipilih
        $jumlahAktif  = $semuaSiswaTa->where('status_pada_ta', '!=', 'lulus')->count();
        $jumlahAlumni = $semuaSiswaTa->where('status_pada_ta', 'lulus')->count();
        $jumlahSemua  = $semuaSiswaTa->count();

        $siswas = $semuaSiswaTa->filter(function ($siswa) use ($kelasAktif, $statusAktif) {
            if ($kelasAktif !== 'Semua Kelas' && $this->normalizeKelas($siswa->kelas) !== $kelasAktif) {
                return false;
            }
            if ($statusAktif === 'aktif') {
                return in_array($siswa->status_pada_ta, ['aktif', 'naik_kelas', 'tinggal_kelas'], true);
            }
            if ($statusAktif === 'naik_kelas') {
                return $siswa->status_pada_ta === 'naik_kelas';
            }
            if ($statusAktif === 'tinggal_kelas') {
                return $siswa->status_pada_ta === 'tinggal_kelas';
            }
            if ($statusAktif === 'alumni') {
                return $siswa->status_pada_ta === 'lulus';
            }
            return true;
        })->values();

        return view('admin.data-siswa', compact(
            'siswas',
            'daftar_kelas',
            'kelasAktif',
            'statusAktif',
            'gurus',
            'ta_aktif',
            'daftar_ta',
            'ta_terpilih',
            'is_periode_aktif',
            'ta_sebelumnya',
            'jumlahAktif',
            'jumlahAlumni',
            'jumlahSemua'
        ));
    }

    public function storeSiswa(Request $request)
    {
        $userTable = $this->getUserTable();
        $this->ensureUserColumns($userTable);
        $this->ensureAcademicConsistencySchema();

        $taAktifId = $this->getTahunAjaranAktifId();
        if ($request->filled('tahun_ajaran_id') && (int) $request->input('tahun_ajaran_id') !== $taAktifId) {
            return redirect()->back()->withErrors([
                'Penambahan siswa baru hanya dapat dilakukan pada tahun ajaran yang sedang aktif.'
            ]);
        }

        $request->validate([
            'name'      => 'required|string|max:255',
            'nama_ortu' => 'nullable|string|max:255',
            'username'  => 'required|string|max:100|unique:' . $userTable . ',username',
            'kelas'     => 'required|string|max:50',
            'no_hp'     => 'required|string|max:30',
            'email'     => 'nullable|email|max:255|unique:' . $userTable . ',email',
            'password'  => 'required|string|min:6',
            'foto'      => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $kelasClean    = $this->normalizeKelas($request->kelas);
        $usernameClean = trim($request->username);
        $noHpClean     = trim($request->no_hp);

        if ($request->filled('email')) {
            $emailSave = trim((string) $request->email);
        } else {
            $sanitizedUser = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $usernameClean)) ?: 'siswa';
            $baseEmail = $sanitizedUser . '@siswa.gempi.local';
            $emailSave = DB::table($userTable)->where('email', $baseEmail)->exists()
                ? $sanitizedUser . '_' . uniqid() . '@siswa.gempi.local'
                : $baseEmail;
        }

        $fotoPath = null;
        if ($request->hasFile('foto')) {
            $fotoPath = $request->file('foto')->store('profil_siswa', 'public');
        }

        $data = [
            'name'         => trim($request->name),
            'nama_ortu'    => trim((string) $request->nama_ortu) ?: null,
            'username'     => $usernameClean,
            'kelas'        => $kelasClean,
            'status_siswa' => 'aktif',
            'no_hp'        => $noHpClean,
            'email'        => $emailSave,
            'foto'         => $fotoPath,
            'password'     => Hash::make($request->password),
            'role'         => 'ortu',
        ];

        if (Schema::hasColumn($userTable, 'no_telp')) {
            $data['no_telp'] = $noHpClean;
        }
        if (Schema::hasColumn($userTable, 'telepon')) {
            $data['telepon'] = $noHpClean;
        }
        if (Schema::hasColumn($userTable, 'created_at')) {
            $data['created_at'] = now();
        }
        if (Schema::hasColumn($userTable, 'updated_at')) {
            $data['updated_at'] = now();
        }

        DB::transaction(function () use ($userTable, $data, $kelasClean, $taAktifId) {
            if (!empty($kelasClean) && Schema::hasTable('kelas')) {
                \App\Models\Kelas::firstOrCreate(
                    ['nama_kelas' => $kelasClean],
                    ['tingkat' => substr($kelasClean, 0, 1)]
                );
            }

            $newUserId = DB::table($userTable)->insertGetId($data);
            $this->syncUserKeTabelSiswa((int) $newUserId, $data);
            $this->syncRiwayatKelasSiswa((int) $newUserId, $kelasClean, $taAktifId, 'aktif');
        });

        return redirect()->back()->with('success', 'Data Siswa "' . $data['name'] . '" & Riwayat Kelas berhasil ditambahkan!');
    }

    public function updateSiswa(Request $request, $id)
    {
        $userTable = $this->getUserTable();
        $this->ensureUserColumns($userTable);
        $this->ensureAcademicConsistencySchema();

        $taAktifId = $this->getTahunAjaranAktifId();
        if ($request->filled('tahun_ajaran_id') && (int) $request->input('tahun_ajaran_id') !== $taAktifId) {
            return redirect()->back()->withErrors([
                'Data siswa pada tahun ajaran arsip sudah dikunci dan tidak dapat diubah.'
            ]);
        }

        $existingUser = DB::table($userTable)->where('id', $id)->first();
        abort_unless((bool) $existingUser, 404, 'Data siswa tidak ditemukan.');

        $request->validate([
            'name'         => 'required|string|max:255',
            'nama_ortu'    => 'nullable|string|max:255',
            'username'     => 'required|string|max:100|unique:' . $userTable . ',username,' . $id,
            'kelas'        => 'required|string|max:50',
            'status_siswa' => 'nullable|in:aktif,alumni',
            'no_hp'        => 'required|string|max:30',
            'email'        => 'nullable|email|max:255|unique:' . $userTable . ',email,' . $id,
            'password'     => 'nullable|string|min:6',
            'foto'         => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $kelasClean    = $this->normalizeKelas($request->kelas);
        $usernameClean = trim($request->username);
        $noHpClean     = trim($request->no_hp);
        $statusBaru    = $request->filled('status_siswa')
            ? $request->status_siswa
            : ($existingUser->status_siswa ?? 'aktif');

        if ($request->filled('email')) {
            $emailSave = trim((string) $request->email);
        } elseif (!empty($existingUser->email)) {
            $emailSave = $existingUser->email;
        } else {
            $sanitizedUser = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $usernameClean)) ?: 'siswa';
            $baseEmail = $sanitizedUser . '@siswa.gempi.local';
            $emailSave = DB::table($userTable)->where('email', $baseEmail)->where('id', '!=', $id)->exists()
                ? $sanitizedUser . '_' . uniqid() . '@siswa.gempi.local'
                : $baseEmail;
        }

        $fotoPath = $existingUser->foto ?? null;
        if ($request->hasFile('foto')) {
            if (!empty($fotoPath) && Storage::disk('public')->exists($fotoPath)) {
                Storage::disk('public')->delete($fotoPath);
            }
            $fotoPath = $request->file('foto')->store('profil_siswa', 'public');
        }

        $data = [
            'name'         => trim($request->name),
            'nama_ortu'    => trim((string) $request->nama_ortu) ?: null,
            'username'     => $usernameClean,
            'kelas'        => $kelasClean,
            'status_siswa' => $statusBaru,
            'no_hp'        => $noHpClean,
            'email'        => $emailSave,
            'foto'         => $fotoPath,
        ];

        if (Schema::hasColumn($userTable, 'no_telp')) {
            $data['no_telp'] = $noHpClean;
        }
        if (Schema::hasColumn($userTable, 'telepon')) {
            $data['telepon'] = $noHpClean;
        }
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }
        if (Schema::hasColumn($userTable, 'updated_at')) {
            $data['updated_at'] = now();
        }

        DB::transaction(function () use ($userTable, $id, $data, $kelasClean, $statusBaru, $taAktifId, $existingUser) {
            $rkAktif = DB::table('riwayat_kelas')
                ->where('user_id', $id)
                ->where('tahun_ajaran_id', $taAktifId)
                ->first();

            // Pertahankan status naik_kelas/tinggal_kelas/lulus jika sudah terkunci di TA aktif
            if ($rkAktif && in_array($rkAktif->status, ['naik_kelas', 'tinggal_kelas', 'lulus'], true)) {
                unset($data['kelas'], $data['status_siswa']);
                DB::table($userTable)->where('id', $id)->update($data);
                $this->syncUserKeTabelSiswa((int) $id, array_merge((array) $existingUser, $data));
                return;
            }

            // Jangan buat baris riwayat baru di TA aktif untuk alumni dari periode sebelumnya
            $sudahAlumniLama = !$rkAktif
                && ($existingUser->status_siswa ?? 'aktif') === 'alumni'
                && $statusBaru === 'alumni';

            if ($sudahAlumniLama) {
                unset($data['kelas'], $data['status_siswa']);
                DB::table($userTable)->where('id', $id)->update($data);
                $this->syncUserKeTabelSiswa((int) $id, array_merge((array) $existingUser, $data));
                return;
            }

            if (!empty($kelasClean) && Schema::hasTable('kelas')) {
                \App\Models\Kelas::firstOrCreate(
                    ['nama_kelas' => $kelasClean],
                    ['tingkat' => substr($kelasClean, 0, 1)]
                );
            }

            DB::table($userTable)->where('id', $id)->update($data);
            $this->syncUserKeTabelSiswa((int) $id, $data);

            $statusRiwayat = $statusBaru === 'alumni' ? 'lulus' : 'aktif';
            $this->syncRiwayatKelasSiswa((int) $id, $kelasClean, $taAktifId, $statusRiwayat);
        });

        return redirect()->back()->with('success', 'Perubahan Data Siswa "' . $data['name'] . '" berhasil disimpan & disinkronkan!');
    }

    public function importSiswa(Request $request)
    {
        $userTable = $this->getUserTable();
        $this->ensureUserColumns($userTable);
        $this->ensureAcademicConsistencySchema();

        $taAktifId = $this->getTahunAjaranAktifId();
        if ($request->filled('tahun_ajaran_id') && (int) $request->input('tahun_ajaran_id') !== $taAktifId) {
            return redirect()->back()->withErrors([
                'Impor data siswa hanya dapat dilakukan pada tahun ajaran yang sedang aktif.'
            ]);
        }

        $uploadedFile = $request->file('file_excel') ?? $request->file('file') ?? $request->file('import_file');
        if (!$uploadedFile) {
            return redirect()->back()->withErrors(['file_excel' => 'Silakan pilih file Excel (.xlsx / .csv) terlebih dahulu.']);
        }

        $validator = Validator::make(
            ['file_excel' => $uploadedFile],
            ['file_excel' => 'required|file|mimes:xlsx,xls,csv,txt|max:5120'],
            [
                'file_excel.mimes' => 'Format file harus berupa Excel (.xlsx, .xls) atau CSV (.csv).',
                'file_excel.max'   => 'Ukuran file maksimal 5 MB.',
            ]
        );
        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator);
        }

        $ext = strtolower($uploadedFile->getClientOriginalExtension());
        $path = $uploadedFile->getRealPath();

        try {
            $rows = $this->parseSpreadsheetRows($path, $ext);
        } catch (\Throwable $e) {
            return redirect()->back()->withErrors(['file_excel' => 'Gagal membaca file Excel: ' . $e->getMessage()]);
        }

        if (count($rows) < 2) {
            return redirect()->back()->withErrors(['file_excel' => 'File kosong atau hanya berisi baris header.']);
        }

        $headerRow = array_map(function ($h) {
            return strtolower(trim(preg_replace('/[^a-zA-Z0-9_]/', '_', (string) $h), '_'));
        }, $rows[0]);

        $colMap = [
            'name'      => null,
            'nama_ortu' => null,
            'username'  => null,
            'kelas'     => null,
            'no_hp'     => null,
            'email'     => null,
            'password'  => null,
        ];

        $aliases = [
            'name'      => ['nama', 'nama_siswa', 'name', 'nama_lengkap', 'siswa'],
            'nama_ortu' => ['nama_ortu', 'orang_tua', 'nama_orang_tua', 'wali', 'nama_wali', 'ortu'],
            'username'  => ['nisn', 'username', 'nis', 'nisn_username', 'no_induk'],
            'kelas'     => ['kelas', 'tingkat', 'rombel', 'ruang_kelas'],
            'no_hp'     => ['no_hp', 'hp', 'no_telp', 'telepon', 'whatsapp', 'wa', 'no_wa', 'nomor_hp'],
            'email'     => ['email', 'surel', 'alamat_email'],
            'password'  => ['password', 'kata_sandi', 'sandi', 'pass'],
        ];

        foreach ($headerRow as $idx => $colName) {
            foreach ($aliases as $field => $possibleNames) {
                if ($colMap[$field] === null && in_array($colName, $possibleNames, true)) {
                    $colMap[$field] = $idx;
                }
            }
        }

        $hasRecognizedHeader = ($colMap['name'] !== null || $colMap['username'] !== null);
        if (!$hasRecognizedHeader) {
            $colMap = [
                'name'      => 0,
                'nama_ortu' => 1,
                'username'  => 2,
                'kelas'     => 3,
                'no_hp'     => 4,
                'password'  => 5,
                'email'     => 6,
            ];
            $startIndex = 0;
        } else {
            $startIndex = 1;
        }

        $inserted = 0;
        $updated = 0;
        $skipped = 0;

        for ($i = $startIndex; $i < count($rows); $i++) {
            $row = $rows[$i];
            if (!is_array($row) || count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $getValue = function (string $key) use ($row, $colMap): string {
                $idx = $colMap[$key] ?? null;
                if ($idx === null || !array_key_exists($idx, $row)) {
                    return '';
                }
                return trim((string) $row[$idx]);
            };

            $namaSiswa = $getValue('name');
            $username  = $getValue('username');
            $kelasRaw  = $getValue('kelas');

            if ($namaSiswa === '' || $username === '') {
                $skipped++;
                continue;
            }

            $noHp = $getValue('no_hp');
            if ($noHp !== '' && preg_match('/^8\d{7,13}$/', $noHp)) {
                $noHp = '0' . $noHp;
            }

            $kelasClean = $this->normalizeKelas($kelasRaw) ?: '1';
            $namaOrtu   = $getValue('nama_ortu') ?: null;
            $rawPass    = $getValue('password');
            $rawEmail   = $getValue('email');

            $existing = DB::table($userTable)->where('username', $username)->first();

            // Jangan pernah menimpa akun guru/admin lewat import siswa
            if ($existing && ($existing->role ?? 'ortu') !== 'ortu') {
                $skipped++;
                continue;
            }

            if ($rawEmail !== '' && filter_var($rawEmail, FILTER_VALIDATE_EMAIL)) {
                $emailSave = $rawEmail;
            } elseif ($existing && !empty($existing->email)) {
                $emailSave = $existing->email;
            } else {
                $sanitizedUser = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $username)) ?: 'siswa';
                $baseEmail = $sanitizedUser . '@siswa.gempi.local';
                $qEmail = DB::table($userTable)->where('email', $baseEmail);
                if ($existing) {
                    $qEmail->where('id', '!=', $existing->id);
                }
                $emailSave = $qEmail->exists()
                    ? $sanitizedUser . '_' . uniqid() . '@siswa.gempi.local'
                    : $baseEmail;
            }

            $payload = [
                'name'         => $namaSiswa,
                'nama_ortu'    => $namaOrtu,
                'username'     => $username,
                'kelas'        => $kelasClean,
                'status_siswa' => 'aktif',
                'no_hp'        => $noHp ?: '-',
                'email'        => $emailSave,
                'role'         => 'ortu',
            ];

            if (Schema::hasColumn($userTable, 'no_telp')) {
                $payload['no_telp'] = $noHp ?: '-';
            }
            if (Schema::hasColumn($userTable, 'telepon')) {
                $payload['telepon'] = $noHp ?: '-';
            }
            if (Schema::hasColumn($userTable, 'updated_at')) {
                $payload['updated_at'] = now();
            }

            if ($existing) {
                $rkAktif = DB::table('riwayat_kelas')
                    ->where('user_id', $existing->id)
                    ->where('tahun_ajaran_id', $taAktifId)
                    ->first();

                $terkunciDiTa = $rkAktif && in_array($rkAktif->status, ['naik_kelas', 'tinggal_kelas', 'lulus'], true);
                $alumniLama   = !$rkAktif && ($existing->status_siswa ?? 'aktif') === 'alumni';

                if ($rawPass !== '') {
                    $payload['password'] = Hash::make($rawPass);
                }

                if ($terkunciDiTa || $alumniLama) {
                    unset($payload['kelas'], $payload['status_siswa']);
                    DB::table($userTable)->where('id', $existing->id)->update($payload);
                    $this->syncUserKeTabelSiswa((int) $existing->id, array_merge((array) $existing, $payload));
                } else {
                    if (Schema::hasTable('kelas')) {
                        \App\Models\Kelas::firstOrCreate(
                            ['nama_kelas' => $kelasClean],
                            ['tingkat' => substr($kelasClean, 0, 1)]
                        );
                    }
                    DB::table($userTable)->where('id', $existing->id)->update($payload);
                    $this->syncUserKeTabelSiswa((int) $existing->id, $payload);
                    $this->syncRiwayatKelasSiswa((int) $existing->id, $kelasClean, $taAktifId, 'aktif');
                }
                $updated++;
            } else {
                if (Schema::hasTable('kelas')) {
                    \App\Models\Kelas::firstOrCreate(
                        ['nama_kelas' => $kelasClean],
                        ['tingkat' => substr($kelasClean, 0, 1)]
                    );
                }
                $payload['password'] = Hash::make($rawPass !== '' ? $rawPass : $username);
                if (Schema::hasColumn($userTable, 'created_at')) {
                    $payload['created_at'] = now();
                }
                $newId = DB::table($userTable)->insertGetId($payload);
                $this->syncUserKeTabelSiswa((int) $newId, $payload);
                $this->syncRiwayatKelasSiswa((int) $newId, $kelasClean, $taAktifId, 'aktif');
                $inserted++;
            }
        }

        $msg = "Impor Excel selesai! {$inserted} siswa baru ditambahkan, {$updated} data siswa diperbarui, dan riwayat kelas tercatat.";
        if ($skipped > 0) {
            $msg .= " ({$skipped} baris dilewati karena Nama/NISN kosong).";
        }

        return redirect()->back()->with('success', $msg);
    }

    public function downloadTemplateSiswa()
    {
        $fileName = 'Template_Impor_Siswa_SD_Gembala_Baik_1.csv';
        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ];

        $callback = function () {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($file, ['nama_siswa', 'nama_ortu', 'nisn', 'kelas', 'no_hp', 'password']);
            fputcsv($file, ['Contoh Siswa Satu', 'Bapak Budi Santoso', '19260601', '3', '081234567890', '19260601']);
            fputcsv($file, ['Contoh Siswa Dua', 'Ibu Siti Aminah', '19260602', '4', '085142808393', '123456']);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function parseSpreadsheetRows(string $filePath, string $extension): array
    {
        if (in_array($extension, ['csv', 'txt'], true)) {
            $rows = [];
            $handle = fopen($filePath, 'r');
            if (!$handle) {
                return [];
            }
            $firstLine = fgets($handle);
            rewind($handle);
            $delimiter = (substr_count((string) $firstLine, ';') > substr_count((string) $firstLine, ',')) ? ';' : ',';

            while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
                if (isset($data[0])) {
                    $data[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $data[0]);
                }
                $rows[] = $data;
            }
            fclose($handle);
            return $rows;
        }

        if (class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)) {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
            return $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
        }

        if ($extension === 'xls') {
            throw new \RuntimeException('Format file .xls lama tidak didukung tanpa pustaka PhpSpreadsheet. Silakan simpan ulang file sebagai .xlsx atau .csv lalu unggah kembali.');
        }

        if (!class_exists(\ZipArchive::class)) {
            throw new \RuntimeException('Ekstensi PHP ZipArchive tidak aktif. Silakan simpan file Excel sebagai CSV (.csv) lalu unggah kembali.');
        }

        $zip = new \ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new \RuntimeException('File .xlsx tidak dapat dibuka.');
        }

        $sharedStrings = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $sxe = simplexml_load_string($sharedXml);
            if ($sxe) {
                foreach ($sxe->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } else {
                        $text = '';
                        foreach ($si->r as $run) {
                            $text .= (string) ($run->t ?? '');
                        }
                        $sharedStrings[] = $text;
                    }
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            throw new \RuntimeException('Sheet pertama tidak ditemukan di dalam file Excel.');
        }

        $sheet = simplexml_load_string($sheetXml);
        if (!$sheet || !isset($sheet->sheetData->row)) {
            return [];
        }

        $rows = [];
        foreach ($sheet->sheetData->row as $row) {
            $rowData = [];
            foreach ($row->c as $c) {
                $ref = (string) ($c['r'] ?? '');
                $colIdx = $this->columnLetterToIndex($ref);
                $type = (string) ($c['t'] ?? '');

                if ($type === 's') {
                    $val = $sharedStrings[(int) ($c->v ?? 0)] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = (string) ($c->is->t ?? '');
                } else {
                    $val = (string) ($c->v ?? '');
                }

                $rowData[$colIdx] = $val;
            }
            if (!empty($rowData)) {
                $maxCol = max(array_keys($rowData));
                $filled = [];
                for ($cIdx = 0; $cIdx <= $maxCol; $cIdx++) {
                    $filled[] = $rowData[$cIdx] ?? '';
                }
                $rows[] = $filled;
            }
        }

        return $rows;
    }

    private function columnLetterToIndex(string $cellRef): int
    {
        $letters = preg_replace('/[^A-Z]/', '', strtoupper($cellRef));
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - 64);
        }
        return max(0, $index - 1);
    }

    /**
     * Kenaikan Kelas / Lanjut Semester / Tinggal Kelas / Kelulusan terikat Tahun Ajaran Asal & Tujuan
     */
    public function kenaikanKelas(Request $request)
    {
        $userTable = $this->getUserTable();
        $this->ensureUserColumns($userTable);
        $this->ensureAcademicConsistencySchema();

        $request->validate([
            'tahun_ajaran_asal_id'   => 'required|exists:tahun_ajaran,id',
            'tahun_ajaran_tujuan_id' => 'required|exists:tahun_ajaran,id|different:tahun_ajaran_asal_id',
            'tujuan'                 => 'nullable|in:1,2,3,4,5,6,naik_kelas,lanjut_semester,tinggal_kelas,alumni',
            'siswa_ids'              => 'required|array|min:1',
            'siswa_ids.*'            => 'integer',
            'keputusan'              => 'nullable|array',
            'keputusan.*'            => 'in:naik_kelas,lanjut_semester,tinggal_kelas,lulus,alumni',
        ], [
            'tahun_ajaran_asal_id.required'    => 'Tahun ajaran asal wajib dipilih.',
            'tahun_ajaran_tujuan_id.required'  => 'Tahun ajaran tujuan wajib dipilih.',
            'tahun_ajaran_tujuan_id.different' => 'Tahun ajaran tujuan tidak boleh sama dengan tahun ajaran asal.',
            'siswa_ids.required'               => 'Pilih minimal 1 siswa yang akan diproses.',
        ]);

        $taAsal   = TahunAjaran::findOrFail($request->tahun_ajaran_asal_id);
        $taTujuan = TahunAjaran::findOrFail($request->tahun_ajaran_tujuan_id);
        $taAktifId = $this->getTahunAjaranAktifId();

        // Validasi kronologis penuh (termasuk mencegah Genap -> Ganjil di tahun ajaran yang sama)
        if (strcmp($this->getTaOrderKey($taTujuan), $this->getTaOrderKey($taAsal)) <= 0) {
            return redirect()->back()->withInput()->withErrors([
                'tahun_ajaran_tujuan_id' => "Tahun ajaran tujuan ({$taTujuan->nama_tahun} {$taTujuan->semester}) harus lebih baru dari tahun ajaran asal ({$taAsal->nama_tahun} {$taAsal->semester})."
            ]);
        }

        // Bedakan Ganti Semester (Ganjil -> Genap di tahun yang sama) vs Ganti Tahun Ajaran (Kenaikan Kelas)
        $isGantiSemester = ($taAsal->nama_tahun === $taTujuan->nama_tahun);

        $siswaIds       = array_values(array_unique(array_map('intval', $request->siswa_ids)));
        $keputusanMap   = $request->input('keputusan', []);
        $tujuanDefault  = $request->input('tujuan');

        $jumlahNaik     = 0;
        $jumlahLanjut   = 0;
        $jumlahTinggal  = 0;
        $jumlahLulus    = 0;
        $jumlahTerkunci = 0;

        DB::transaction(function () use (
            $userTable,
            $siswaIds,
            $keputusanMap,
            $tujuanDefault,
            $taAsal,
            $taTujuan,
            $taAktifId,
            $isGantiSemester,
            &$jumlahNaik,
            &$jumlahLanjut,
            &$jumlahTinggal,
            &$jumlahLulus,
            &$jumlahTerkunci
        ) {
            foreach ($siswaIds as $uid) {
                $siswa = DB::table($userTable)->where('role', 'ortu')->where('id', $uid)->first();
                if (!$siswa) {
                    continue;
                }

                $sudahDiTujuan = DB::table('riwayat_kelas')
                    ->where('user_id', $uid)
                    ->where('tahun_ajaran_id', $taTujuan->id)
                    ->exists();

                if ($sudahDiTujuan) {
                    $jumlahTerkunci++;
                    continue;
                }

                $riwayatAsal = DB::table('riwayat_kelas')
                    ->where('user_id', $uid)
                    ->where('tahun_ajaran_id', $taAsal->id)
                    ->first();

                if ($riwayatAsal && in_array($riwayatAsal->status, ['naik_kelas', 'tinggal_kelas', 'lulus'], true)) {
                    $jumlahTerkunci++;
                    continue;
                }

                // Cegah alumni lama dibuatkan baris aktif baru di TA asal
                if (!$riwayatAsal && Schema::hasColumn($userTable, 'status_siswa') && ($siswa->status_siswa ?? 'aktif') === 'alumni') {
                    $jumlahTerkunci++;
                    continue;
                }

                $kelasAsal = $riwayatAsal
                    ? ($this->normalizeKelas($riwayatAsal->nama_kelas) ?? '1')
                    : ($this->normalizeKelas($siswa->kelas) ?? '1');

                if (!$riwayatAsal) {
                    $this->syncRiwayatKelasSiswa($uid, $kelasAsal, (int) $taAsal->id, 'aktif');
                }

                $aksiSiswa         = $keputusanMap[$uid] ?? null;
                $isTinggalKelas    = ($aksiSiswa === 'tinggal_kelas' || $tujuanDefault === 'tinggal_kelas');
                $isLanjutEksplisit = ($aksiSiswa === 'lanjut_semester' || $tujuanDefault === 'lanjut_semester');
                $angkaKelasAsal    = (int) preg_replace('/\D/', '', $kelasAsal);

                // Otomatis luluskan siswa Kelas 6 saat ganti tahun ajaran (bukan ganti semester & bukan tinggal kelas)
                $otomatisLulusKelas6 = !$isGantiSemester
                    && !$isTinggalKelas
                    && !$isLanjutEksplisit
                    && $angkaKelasAsal >= 6
                    && !in_array((string) $tujuanDefault, ['1', '2', '3', '4', '5', '6'], true);

                // 1. Kelulusan / Alumni
                if ($aksiSiswa === 'lulus' || $aksiSiswa === 'alumni' || $tujuanDefault === 'alumni' || $otomatisLulusKelas6) {
                    DB::table('riwayat_kelas')
                        ->where('user_id', $uid)
                        ->where('tahun_ajaran_id', $taAsal->id)
                        ->update([
                            'status'     => 'lulus',
                            'catatan'    => "Lulus dari Kelas {$kelasAsal} ({$taAsal->nama_tahun} {$taAsal->semester})",
                            'updated_at' => now(),
                        ]);

                    if ((int) $taTujuan->id === $taAktifId || (int) $taAsal->id === $taAktifId) {
                        $userUpdate = ['status_siswa' => 'alumni'];
                        if (Schema::hasColumn($userTable, 'updated_at')) {
                            $userUpdate['updated_at'] = now();
                        }
                        DB::table($userTable)->where('id', $uid)->update($userUpdate);

                        $this->syncUserKeTabelSiswa($uid, [
                            'name'         => $siswa->name,
                            'username'     => $siswa->username,
                            'kelas'        => $kelasAsal,
                            'status_siswa' => 'alumni',
                            'nama_ortu'    => $siswa->nama_ortu ?? null,
                            'no_hp'        => $siswa->no_hp ?? null,
                        ]);
                    }

                    $jumlahLulus++;
                    continue;
                }

                // 2. Tinggal Kelas vs Lanjut Semester vs Naik Kelas
                if ($isTinggalKelas) {
                    $kelasTujuan   = $kelasAsal;
                    $statusAsal    = 'tinggal_kelas';
                    $catatanAsal   = "Tidak naik kelas (tinggal di Kelas {$kelasAsal}) ke TA {$taTujuan->nama_tahun} {$taTujuan->semester}";
                    $catatanTujuan = "Mengulang Kelas {$kelasTujuan} dari TA {$taAsal->nama_tahun} {$taAsal->semester}";
                    $jumlahTinggal++;
                } elseif ($isLanjutEksplisit || ($isGantiSemester && $aksiSiswa !== 'naik_kelas' && !in_array((string) $tujuanDefault, ['1', '2', '3', '4', '5', '6'], true))) {
                    $kelasTujuan   = $kelasAsal;
                    $statusAsal    = 'aktif';
                    $catatanAsal   = "Lanjut Semester dari {$taAsal->nama_tahun} {$taAsal->semester} ke {$taTujuan->nama_tahun} {$taTujuan->semester}";
                    $catatanTujuan = "Melanjutkan Kelas {$kelasTujuan} dari {$taAsal->nama_tahun} {$taAsal->semester}";
                    $jumlahLanjut++;
                } else {
                    if (in_array((string) $tujuanDefault, ['1', '2', '3', '4', '5', '6'], true) && $aksiSiswa === null) {
                        $kelasTujuan = (string) $tujuanDefault;
                    } else {
                        $kelasTujuan = $angkaKelasAsal >= 6 ? '6' : (string) max(1, $angkaKelasAsal + 1);
                    }
                    $statusAsal    = 'naik_kelas';
                    $catatanAsal   = "Naik dari Kelas {$kelasAsal} ke Kelas {$kelasTujuan} (TA {$taTujuan->nama_tahun} {$taTujuan->semester})";
                    $catatanTujuan = "Naik kelas dari Kelas {$kelasAsal} (TA {$taAsal->nama_tahun} {$taAsal->semester})";
                    $jumlahNaik++;
                }

                // Baris TA Asal: nama_kelas TIDAK diubah agar arsip historis tetap utuh!
                DB::table('riwayat_kelas')
                    ->where('user_id', $uid)
                    ->where('tahun_ajaran_id', $taAsal->id)
                    ->update([
                        'status'     => $statusAsal,
                        'catatan'    => $catatanAsal,
                        'updated_at' => now(),
                    ]);

                if (Schema::hasTable('kelas')) {
                    \App\Models\Kelas::firstOrCreate(
                        ['nama_kelas' => $kelasTujuan],
                        ['tingkat' => substr($kelasTujuan, 0, 1)]
                    );
                }

                // Baris BARU di TA Tujuan
                $this->syncRiwayatKelasSiswa($uid, $kelasTujuan, (int) $taTujuan->id, 'aktif', $catatanTujuan);

                // Cache di tabel users HANYA disinkronkan jika TA Tujuan adalah TA yang sedang aktif
                if ((int) $taTujuan->id === $taAktifId) {
                    $userUpdate = [
                        'kelas'        => $kelasTujuan,
                        'status_siswa' => 'aktif',
                    ];
                    if (Schema::hasColumn($userTable, 'updated_at')) {
                        $userUpdate['updated_at'] = now();
                    }
                    DB::table($userTable)->where('id', $uid)->update($userUpdate);

                    $this->syncUserKeTabelSiswa($uid, [
                        'name'         => $siswa->name,
                        'username'     => $siswa->username,
                        'kelas'        => $kelasTujuan,
                        'status_siswa' => 'aktif',
                        'nama_ortu'    => $siswa->nama_ortu ?? null,
                        'no_hp'        => $siswa->no_hp ?? null,
                    ]);
                }
            }
        });

        $ringkasan = [];
        if ($jumlahNaik > 0)     $ringkasan[] = "{$jumlahNaik} siswa naik kelas";
        if ($jumlahLanjut > 0)   $ringkasan[] = "{$jumlahLanjut} siswa lanjut semester";
        if ($jumlahTinggal > 0)  $ringkasan[] = "{$jumlahTinggal} siswa tinggal kelas";
        if ($jumlahLulus > 0)    $ringkasan[] = "{$jumlahLulus} siswa lulus/alumni";
        if ($jumlahTerkunci > 0) $ringkasan[] = "{$jumlahTerkunci} siswa dilewati karena sudah terkunci di tahun ajaran tujuan atau sudah alumni";

        $pesan = "Proses penetapan kelas dari TA {$taAsal->nama_tahun} ({$taAsal->semester}) ke TA {$taTujuan->nama_tahun} ({$taTujuan->semester}) selesai: "
            . (count($ringkasan) > 0 ? implode(', ', $ringkasan) . '.' : 'Tidak ada perubahan baru.');

        return redirect()
            ->route('admin.siswa', [
                'tahun_ajaran_id' => $taTujuan->id,
                'kelas'           => 'Semua Kelas',
                'status'          => ($jumlahLulus > 0 && $jumlahNaik === 0 && $jumlahLanjut === 0 && $jumlahTinggal === 0) ? 'alumni' : 'aktif',
            ])
            ->with('success', $pesan);
    }

    public function destroySiswa($id)
    {
        $taAktifId = $this->getTahunAjaranAktifId();
        if (request()->filled('tahun_ajaran_id') && (int) request()->input('tahun_ajaran_id') !== $taAktifId) {
            return redirect()->back()->withErrors([
                'Data siswa pada tahun ajaran arsip sudah dikunci dan tidak dapat dihapus.'
            ]);
        }

        if (Schema::hasTable('riwayat_kelas')) {
            $punyaArsip = DB::table('riwayat_kelas')
                ->where('user_id', $id)
                ->where('tahun_ajaran_id', '!=', $taAktifId)
                ->exists();
            if ($punyaArsip) {
                return redirect()->back()->withErrors([
                    'Siswa ini memiliki arsip di tahun ajaran lain sehingga tidak dapat dihapus permanen.'
                ]);
            }
        }

        $userTable = $this->getUserTable();
        $userRow = DB::table($userTable)->where('id', $id)->first();

        if ($userRow) {
            if (!empty($userRow->foto) && Storage::disk('public')->exists($userRow->foto)) {
                Storage::disk('public')->delete($userRow->foto);
            }

            if (Schema::hasTable('riwayat_kelas')) {
                DB::table('riwayat_kelas')->where('user_id', $id)->delete();
            }

            foreach (['siswa', 'siswas'] as $tblSiswa) {
                if (!Schema::hasTable($tblSiswa)) {
                    continue;
                }
                if (!empty($userRow->siswa_id)) {
                    DB::table($tblSiswa)->where('id', $userRow->siswa_id)->delete();
                } elseif (Schema::hasColumn($tblSiswa, 'user_id')) {
                    DB::table($tblSiswa)->where('user_id', $id)->delete();
                }
            }

            DB::table($userTable)->where('id', $id)->delete();
        }

        return redirect()->back()->with('success', 'Data Siswa berhasil dihapus permanen!');
    }

    public function destroyAllSiswa(Request $request)
    {
        $this->ensureAcademicConsistencySchema();

        $taAktif   = $this->getTahunAjaranAktif();
        $taAktifId = (int) $taAktif->id;

        if ($request->filled('tahun_ajaran_id') && (int) $request->input('tahun_ajaran_id') !== $taAktifId) {
            return redirect()->back()->withErrors([
                'Data siswa pada tahun ajaran arsip sudah dikunci dan tidak dapat dihapus.'
            ]);
        }

        $request->merge([
            'konfirmasi' => strtoupper(trim((string) $request->input('konfirmasi'))),
        ]);

        $request->validate([
            'konfirmasi' => 'required|in:HAPUS SEMUA',
            'scope'      => 'nullable|in:semua,filter',
        ], [
            'konfirmasi.required' => 'Ketik HAPUS SEMUA untuk mengonfirmasi penghapusan.',
            'konfirmasi.in'       => 'Konfirmasi tidak sesuai. Ketik tepat: HAPUS SEMUA',
        ]);

        $userTable = $this->getUserTable();
        $scope     = $request->input('scope', 'semua');
        $kelasRaw  = $request->input('kelas', 'Semua Kelas');
        $kelasNorm = ($kelasRaw === '' || $kelasRaw === 'Semua Kelas') ? 'Semua Kelas' : $this->normalizeKelas($kelasRaw);
        $statusReq = $request->input('status', 'semua');

        if ($scope === 'filter') {
            $kandidatIds = $this->getSiswaCollectionByTa($taAktif, false)
                ->filter(function ($siswa) use ($kelasNorm, $statusReq) {
                    if ($kelasNorm !== 'Semua Kelas' && $this->normalizeKelas($siswa->kelas) !== $kelasNorm) {
                        return false;
                    }
                    if ($statusReq === 'aktif') {
                        return in_array($siswa->status_pada_ta, ['aktif', 'naik_kelas', 'tinggal_kelas'], true);
                    }
                    if ($statusReq === 'naik_kelas') {
                        return $siswa->status_pada_ta === 'naik_kelas';
                    }
                    if ($statusReq === 'tinggal_kelas') {
                        return $siswa->status_pada_ta === 'tinggal_kelas';
                    }
                    if ($statusReq === 'alumni') {
                        return $siswa->status_pada_ta === 'lulus';
                    }
                    return true;
                })
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();
        } else {
            $kandidatIds = DB::table($userTable)
                ->where('role', 'ortu')
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();
        }

        if (empty($kandidatIds)) {
            return redirect()->back()->withErrors([
                'Tidak ada data siswa yang dapat dihapus.'
            ]);
        }

        $arsipUserIds = [];
        if (Schema::hasTable('riwayat_kelas')) {
            $arsipUserIds = DB::table('riwayat_kelas')
                ->whereIn('user_id', $kandidatIds)
                ->where('tahun_ajaran_id', '!=', $taAktifId)
                ->pluck('user_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();
        }

        $eligibleIds = array_values(array_diff($kandidatIds, $arsipUserIds));
        $jumlahDilewatiArsip = count($kandidatIds) - count($eligibleIds);

        if (empty($eligibleIds)) {
            return redirect()->back()->withErrors([
                'Tidak ada siswa yang dapat dihapus karena seluruh data terpilih memiliki arsip di tahun ajaran lain.'
            ]);
        }

        $users = DB::table($userTable)
            ->where('role', 'ortu')
            ->whereIn('id', $eligibleIds)
            ->get();

        if ($users->isEmpty()) {
            return redirect()->back()->withErrors([
                'Tidak ada data siswa yang cocok untuk dihapus.'
            ]);
        }

        $userIds  = $users->pluck('id')->map(fn ($id) => (int) $id)->all();
        $siswaIds = $users->pluck('siswa_id')->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
        $fotos    = $users->pluck('foto')->filter()->values()->all();

        DB::transaction(function () use ($userTable, $userIds, $siswaIds) {
            if (Schema::hasTable('riwayat_kelas')) {
                DB::table('riwayat_kelas')->whereIn('user_id', $userIds)->delete();
            }

            foreach (['siswa', 'siswas'] as $tblSiswa) {
                if (!Schema::hasTable($tblSiswa)) {
                    continue;
                }
                if (!empty($siswaIds)) {
                    DB::table($tblSiswa)->whereIn('id', $siswaIds)->delete();
                }
                if (Schema::hasColumn($tblSiswa, 'user_id')) {
                    DB::table($tblSiswa)->whereIn('user_id', $userIds)->delete();
                }
            }

            DB::table($userTable)
                ->where('role', 'ortu')
                ->whereIn('id', $userIds)
                ->delete();
        });

        foreach ($fotos as $foto) {
            if (!empty($foto) && Storage::disk('public')->exists($foto)) {
                Storage::disk('public')->delete($foto);
            }
        }

        $jumlahTerhapus = count($userIds);
        $keterangan = $scope === 'filter'
            ? ($kelasNorm !== 'Semua Kelas' ? " di Kelas {$kelasNorm}" : '') . ($statusReq !== 'semua' ? " (status: " . str_replace('_', ' ', $statusReq) . ")" : '')
            : ' secara keseluruhan';

        $pesan = "Berhasil menghapus {$jumlahTerhapus} data siswa{$keterangan} secara permanen!";
        if ($jumlahDilewatiArsip > 0) {
            $pesan .= " ({$jumlahDilewatiArsip} siswa dilewati karena memiliki arsip di tahun ajaran lain).";
        }

        return redirect()->back()->with('success', $pesan);
    }

    public function cetakSiswa(Request $request)
    {
        $this->ensureAcademicConsistencySchema();

        $ta_default = $this->getTahunAjaranAktif();
        $ta_terpilih = $request->filled('tahun_ajaran_id')
            ? (TahunAjaran::find($request->query('tahun_ajaran_id')) ?? $ta_default)
            : $ta_default;

        $kelasAktifRaw = $request->query('kelas', 'Semua Kelas');
        $kelasAktif = $kelasAktifRaw === 'Semua Kelas' ? 'Semua Kelas' : $this->normalizeKelas($kelasAktifRaw);
        $statusAktif = $request->query('status', 'aktif');
        $format = $request->query('format', 'print');

        $siswas = $this->getSiswaCollectionByTa($ta_terpilih, true)
            ->map(function ($siswa) {
                $siswa->jejak_kelas = $siswa->riwayat_kelas_list
                    ->map(fn ($r) => "Kelas {$this->normalizeKelas($r->nama_kelas)} ({$r->nama_tahun} {$r->semester})")
                    ->implode(' -> ');
                return $siswa;
            })
            ->filter(function ($siswa) use ($kelasAktif, $statusAktif) {
                if ($kelasAktif !== 'Semua Kelas' && $this->normalizeKelas($siswa->kelas) !== $kelasAktif) {
                    return false;
                }
                if ($statusAktif === 'aktif') {
                    return in_array($siswa->status_pada_ta, ['aktif', 'naik_kelas', 'tinggal_kelas'], true);
                }
                if ($statusAktif === 'naik_kelas') {
                    return $siswa->status_pada_ta === 'naik_kelas';
                }
                if ($statusAktif === 'tinggal_kelas') {
                    return $siswa->status_pada_ta === 'tinggal_kelas';
                }
                if ($statusAktif === 'alumni') {
                    return $siswa->status_pada_ta === 'lulus';
                }
                return true;
            })->values();

        if ($format === 'excel') {
            $labelTa = str_replace(['/', ' '], ['-', '_'], "{$ta_terpilih->nama_tahun}_{$ta_terpilih->semester}");
            $fileName = "Data_Siswa_Kelas_{$kelasAktif}_{$labelTa}_" . date('Y-m-d') . ".csv";
            $headers = [
                "Content-type"        => "text/csv; charset=UTF-8",
                "Content-Disposition" => "attachment; filename=$fileName",
                "Pragma"              => "no-cache",
                "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
                "Expires"             => "0",
            ];
            $columns = [
                'No',
                'Nama Siswa',
                'Nama Orang Tua',
                'NISN / Username',
                'Kelas (' . $ta_terpilih->nama_tahun . ' ' . $ta_terpilih->semester . ')',
                'Status Periode',
                'Riwayat Seluruh Kelas',
                'No. HP / WhatsApp Ortu',
            ];
            $callback = function () use ($siswas, $columns) {
                $file = fopen('php://output', 'w');
                fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
                fputcsv($file, $columns);
                foreach ($siswas as $index => $siswa) {
                    $statusLabel = strtoupper(str_replace('_', ' ', (string) ($siswa->status_pada_ta ?? 'aktif')));
                    fputcsv($file, [
                        $index + 1,
                        $siswa->name,
                        $siswa->nama_ortu ?? '-',
                        $siswa->username,
                        $siswa->kelas ? 'Kelas ' . $siswa->kelas : '-',
                        $statusLabel,
                        $siswa->jejak_kelas ?: ($siswa->kelas ? 'Kelas ' . $siswa->kelas : '-'),
                        $siswa->no_hp ?? '-',
                    ]);
                }
                fclose($file);
            };
            return response()->stream($callback, 200, $headers);
        }

        return view('admin.cetak-siswa', compact('siswas', 'kelasAktif', 'ta_terpilih'));
    }

    // ==========================================
    // MANAJEMEN KELAS
    // ==========================================
    public function indexKelas(Request $request)
    {
        $this->ensureAcademicConsistencySchema();

        $ta_aktif = $this->getTahunAjaranAktif();
        $daftar_ta = TahunAjaran::orderBy('nama_tahun', 'asc')
            ->orderByRaw("CASE WHEN LOWER(TRIM(semester)) = 'ganjil' THEN 1 ELSE 2 END ASC")
            ->get();
        $selectedTaId = (int) $request->query('tahun_ajaran_id', $ta_aktif->id);
        $ta_terpilih = $daftar_ta->firstWhere('id', $selectedTaId) ?? $ta_aktif;
        $is_periode_aktif = ((int) $ta_terpilih->id === (int) $ta_aktif->id);

        $daftar_kelas = \App\Models\Kelas::orderByRaw("CAST(nama_kelas AS UNSIGNED), nama_kelas")->get();
        $gurus = $this->sortGurusByKelas(
            User::where('role', 'guru')->get()->reject(fn ($g) => $this->isNonTeachingJabatan($g->jabatan))
        );
        $siswas = $this->getSiswaCollectionByTa($ta_terpilih, false);

        foreach ($daftar_kelas as $kelas) {
            $namaClean = $this->normalizeKelas($kelas->nama_kelas);
            $guruWali = $gurus->first(function ($g) use ($namaClean) {
                return $this->normalizeKelas($g->wali_kelas) === $namaClean;
            });
            $kelas->wali_kelas_tersinkron = $guruWali ? $guruWali->name : $kelas->wali_kelas;
        }
        return view('admin.manajemen-kelas', compact(
            'daftar_kelas',
            'gurus',
            'ta_aktif',
            'daftar_ta',
            'ta_terpilih',
            'is_periode_aktif',
            'siswas'
        ));
    }

    public function storeKelas(Request $request)
    {
        $namaKelasClean = $this->normalizeKelas($request->nama_kelas);
        $request->merge(['nama_kelas' => $namaKelasClean]);

        $request->validate([
            'nama_kelas' => 'required|string|max:50|unique:kelas,nama_kelas',
            'wali_kelas' => 'nullable|string|max:255',
        ]);

        $tingkat = substr((string) $namaKelasClean, 0, 1);

        $waliKelasName = trim((string) $request->wali_kelas) ?: null;
        if (empty($waliKelasName)) {
            $guruExisting = User::where('role', 'guru')->where('wali_kelas', $namaKelasClean)->first();
            $waliKelasName = $guruExisting ? $guruExisting->name : null;
        }

        if (!empty($waliKelasName)) {
            \App\Models\Kelas::where('wali_kelas', $waliKelasName)
                ->where('nama_kelas', '!=', $namaKelasClean)
                ->update(['wali_kelas' => null]);
        }

        \App\Models\Kelas::create([
            'nama_kelas' => $namaKelasClean,
            'tingkat'    => $tingkat,
            'wali_kelas' => $waliKelasName,
        ]);

        if (!empty($waliKelasName)) {
            $mantanWali = User::where('role', 'guru')->where('wali_kelas', $namaKelasClean)->get();
            foreach ($mantanWali as $mw) {
                $mw->update(['wali_kelas' => null]);
                $this->syncGuruModelToMaster($mw);
            }
            $guru = User::where('name', $waliKelasName)->where('role', 'guru')->first();
            if ($guru) {
                $guru->update(['wali_kelas' => $namaKelasClean]);
                $this->syncGuruModelToMaster($guru);
            }
        }

        return redirect()->route('admin.kelas')->with('success', 'Ruang kelas berhasil ditambahkan & disinkronkan dengan Data Guru!');
    }

    public function updateKelas(Request $request, $id)
    {
        $namaKelasClean = $this->normalizeKelas($request->nama_kelas);
        $request->merge(['nama_kelas' => $namaKelasClean]);

        $request->validate([
            'nama_kelas' => 'required|string|max:50|unique:kelas,nama_kelas,' . $id,
            'wali_kelas' => 'nullable|string|max:255',
        ]);

        $kelas = \App\Models\Kelas::findOrFail($id);
        $kelasLama = $this->normalizeKelas($kelas->nama_kelas);
        $tingkat = substr((string) $namaKelasClean, 0, 1);

        $waliKelasName = trim((string) $request->wali_kelas) ?: null;
        if (empty($waliKelasName) && !$request->exists('wali_kelas')) {
            $guruExisting = User::where('role', 'guru')->where('wali_kelas', $namaKelasClean)->first();
            $waliKelasName = $guruExisting ? $guruExisting->name : null;
        }

        if (!empty($waliKelasName)) {
            \App\Models\Kelas::where('wali_kelas', $waliKelasName)
                ->where('id', '!=', $kelas->id)
                ->update(['wali_kelas' => null]);
        }

        $kelas->update([
            'nama_kelas' => $namaKelasClean,
            'tingkat'    => $tingkat,
            'wali_kelas' => $waliKelasName,
        ]);

        $taAktifId = $this->getTahunAjaranAktifId();

        if ($kelasLama && $kelasLama !== $namaKelasClean) {
            $guruLamaList = User::where('role', 'guru')->where('wali_kelas', $kelasLama)->get();
            foreach ($guruLamaList as $gl) {
                $gl->update(['wali_kelas' => null]);
                $this->syncGuruModelToMaster($gl);
            }

            if (Schema::hasTable('riwayat_kelas')) {
                $siswaAktifDiKelasLama = DB::table('riwayat_kelas')
                    ->where('tahun_ajaran_id', $taAktifId)
                    ->where('nama_kelas', $kelasLama)
                    ->pluck('user_id')
                    ->all();

                DB::table('riwayat_kelas')
                    ->where('tahun_ajaran_id', $taAktifId)
                    ->where('nama_kelas', $kelasLama)
                    ->update(['nama_kelas' => $namaKelasClean]);

                if (!empty($siswaAktifDiKelasLama)) {
                    User::where('role', 'ortu')
                        ->whereIn('id', $siswaAktifDiKelasLama)
                        ->update(['kelas' => $namaKelasClean]);
                }
            } else {
                User::where('role', 'ortu')->where('kelas', $kelasLama)->update(['kelas' => $namaKelasClean]);
            }
        }

        $mantanWali = User::where('role', 'guru')->where('wali_kelas', $namaKelasClean)->get();
        foreach ($mantanWali as $mw) {
            $mw->update(['wali_kelas' => null]);
            $this->syncGuruModelToMaster($mw);
        }

        if (!empty($waliKelasName)) {
            $guruBaru = User::where('name', $waliKelasName)->where('role', 'guru')->first();
            if ($guruBaru) {
                $guruBaru->update(['wali_kelas' => $namaKelasClean]);
                $this->syncGuruModelToMaster($guruBaru);
            }
        }

        return redirect()->route('admin.kelas')->with('success', 'Data ruang kelas berhasil diperbarui & disinkronkan!');
    }

    public function destroyKelas($id)
    {
        $kelas = \App\Models\Kelas::findOrFail($id);
        $namaClean = $this->normalizeKelas($kelas->nama_kelas);
        $taAktif = $this->getTahunAjaranAktif();
        $taAktifId = (int) $taAktif->id;

        // Lindungi ruang kelas yang masih memiliki siswa aktif pada tahun ajaran berjalan
        $jumlahSiswaKelas = $this->getSiswaCollectionByTa($taAktif, false)
            ->filter(function ($s) use ($namaClean) {
                return $s->status_pada_ta !== 'lulus' && $this->normalizeKelas($s->kelas) === $namaClean;
            })->count();

        if ($jumlahSiswaKelas > 0) {
            return redirect()->back()->withErrors([
                "Ruang Kelas {$namaClean} tidak dapat dihapus karena masih memiliki {$jumlahSiswaKelas} siswa aktif pada TA {$taAktif->nama_tahun} {$taAktif->semester}."
            ]);
        }

        if (Schema::hasTable('jadwal')) {
            $qJadwalKelas = \App\Models\Jadwal::where('kelas_id', $kelas->id);
            if (Schema::hasColumn('jadwal', 'tahun_ajaran_id')) {
                $qJadwalKelas->where('tahun_ajaran_id', $taAktifId);
            }
            $jumlahJadwalKelas = $qJadwalKelas->count();
            if ($jumlahJadwalKelas > 0) {
                return redirect()->back()->withErrors([
                    "Ruang Kelas {$namaClean} masih memiliki {$jumlahJadwalKelas} jadwal pelajaran aktif. Hapus jadwal kelas tersebut terlebih dahulu."
                ]);
            }
        }

        $guruWaliList = User::where('role', 'guru')->where('wali_kelas', $namaClean)->get();
        foreach ($guruWaliList as $gw) {
            $gw->update(['wali_kelas' => null]);
            $this->syncGuruModelToMaster($gw);
        }

        $kelas->delete();
        return redirect()->back()->with('success', 'Ruang Kelas berhasil dihapus permanen!');
    }

    // ==========================================
    // JADWAL PELAJARAN (TERKUNCI PER TAHUN AJARAN + DUKUNGAN ARSIP)
    // ==========================================
    public function indexJadwal(Request $request)
    {
        $this->ensureAcademicConsistencySchema();

        $ta_aktif = $this->getTahunAjaranAktif();
        $daftar_ta = TahunAjaran::orderByDesc('is_active')
            ->orderByDesc('nama_tahun')
            ->orderByRaw("CASE WHEN LOWER(TRIM(semester)) = 'ganjil' THEN 1 ELSE 2 END ASC")
            ->get();

        $selectedTaId = (int) $request->query('tahun_ajaran_id', $ta_aktif->id);
        $ta_terpilih = $daftar_ta->firstWhere('id', $selectedTaId) ?? $ta_aktif;
        $is_periode_aktif = ((int) $ta_terpilih->id === (int) $ta_aktif->id);

        $kelasAktif = $request->query('kelas', 'Semua Kelas');
        $daftar_kelas = \App\Models\Kelas::orderByRaw("CAST(nama_kelas AS UNSIGNED), nama_kelas")->get();
        $kelasList = $daftar_kelas;
        $gurus = $this->sortGurusByKelas(
            User::where('role', 'guru')->get()->reject(fn ($g) => $this->isNonTeachingJabatan($g->jabatan))
        );

        $riwayatKelasCount = [];
        if (Schema::hasTable('riwayat_kelas')) {
            $rkRows = DB::table('riwayat_kelas')
                ->where('tahun_ajaran_id', $ta_terpilih->id)
                ->get();
            foreach ($rkRows as $rk) {
                $kNorm = $this->normalizeKelas($rk->nama_kelas);
                if ($kNorm !== null) {
                    $riwayatKelasCount[$kNorm] = ($riwayatKelasCount[$kNorm] ?? 0) + 1;
                }
            }
        }

        $mapels = Schema::hasTable('mata_pelajaran')
            ? \App\Models\MataPelajaran::orderBy('nama_mapel', 'asc')->get()
            : collect();

        $mapelGuruList = collect();
        foreach ($mapels as $mapel) {
            $connectedGurus = $this->getConnectedGurusForMapel($mapel, $gurus);

            if ($connectedGurus->isNotEmpty()) {
                foreach ($connectedGurus as $guru) {
                    $mapelGuruList->push((object) [
                        'mapel_id'   => $mapel->id,
                        'nama_mapel' => $mapel->nama_mapel,
                        'kode_mapel' => $mapel->kode_mapel ?? null,
                        'guru_id'    => $guru->id,
                        'guru_name'  => $guru->name,
                        'has_guru'   => true,
                    ]);
                }
            } else {
                $mapelGuruList->push((object) [
                    'mapel_id'   => $mapel->id,
                    'nama_mapel' => $mapel->nama_mapel,
                    'kode_mapel' => $mapel->kode_mapel ?? null,
                    'guru_id'    => '',
                    'guru_name'  => 'Belum ada guru pengampu',
                    'has_guru'   => false,
                ]);
            }
        }

        $query = \App\Models\Jadwal::with(['kelas', 'guru'])
            ->orderByRaw("CASE hari WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 WHEN 'Sabtu' THEN 6 ELSE 7 END ASC")
            ->orderBy('jam_mulai');

        if (Schema::hasColumn('jadwal', 'tahun_ajaran_id')) {
            $query->where('tahun_ajaran_id', $ta_terpilih->id);
        }

        if ($request->filled('kelas_id')) {
            $query->where('kelas_id', $request->kelas_id);
            $kelasById = $daftar_kelas->firstWhere('id', (int) $request->kelas_id);
            if ($kelasById) {
                $kelasAktif = $kelasById->nama_kelas;
            }
        } elseif ($kelasAktif !== 'Semua Kelas') {
            $kelasObj = \App\Models\Kelas::where('nama_kelas', $this->normalizeKelas($kelasAktif))->first();
            if ($kelasObj) {
                $query->where('kelas_id', $kelasObj->id);
            }
        }

        $jadwals = $query->get()->map(function ($jadwal) use ($mapels, $gurus, $riwayatKelasCount) {
            $mapelObj = !empty($jadwal->mapel_id) ? $mapels->firstWhere('id', (int) $jadwal->mapel_id) : null;
            if (!$mapelObj && !empty($jadwal->mata_pelajaran)) {
                $targetLower = mb_strtolower(trim((string) $jadwal->mata_pelajaran));
                $mapelObj = $mapels->first(fn ($m) => mb_strtolower(trim((string) $m->nama_mapel)) === $targetLower);
            }

            $guruObj = $jadwal->guru ?: (!empty($jadwal->guru_id) ? $gurus->firstWhere('id', (int) $jadwal->guru_id) : null);

            $namaMapelResolved = '-';
            if ($mapelObj && !empty($mapelObj->nama_mapel)) {
                $namaMapelResolved = $mapelObj->nama_mapel;
            } elseif (!empty($jadwal->mata_pelajaran)) {
                $namaMapelResolved = $jadwal->mata_pelajaran;
            } elseif ($guruObj && !empty($guruObj->mata_pelajaran)) {
                $namaMapelResolved = $guruObj->mata_pelajaran;
            }

            $jadwal->rel_nama_mapel = $namaMapelResolved;
            $jadwal->rel_nama_guru  = $guruObj->name ?? 'Guru Belum Diatur';

            $kelasClean = $this->normalizeKelas($jadwal->kelas->nama_kelas ?? '');
            $jadwal->jumlah_siswa = (int) ($riwayatKelasCount[$kelasClean] ?? 0);

            return $jadwal;
        });

        return view('admin.jadwal.jadwal', compact(
            'jadwals',
            'gurus',
            'daftar_kelas',
            'kelasList',
            'kelasAktif',
            'mapels',
            'mapelGuruList',
            'ta_aktif',
            'daftar_ta',
            'ta_terpilih',
            'is_periode_aktif'
        ));
    }

    public function storeJadwal(Request $request)
    {
        $taAktifId = $this->getTahunAjaranAktifId();

        if ($request->filled('tahun_ajaran_id') && (int) $request->input('tahun_ajaran_id') !== $taAktifId) {
            return redirect()->back()->withErrors([
                'Penambahan jadwal hanya dapat dilakukan pada tahun ajaran yang sedang aktif.'
            ]);
        }

        $request->validate([
            'hari'        => 'required',
            'kelas_id'    => 'required',
            'mapel_id'    => 'required|exists:mata_pelajaran,id',
            'guru_id'     => 'nullable',
            'jam_mulai'   => 'required',
            'jam_selesai' => 'required|after:jam_mulai',
        ]);

        $mapel = \App\Models\MataPelajaran::findOrFail($request->mapel_id);
        $gurus = $this->sortGurusByKelas(User::where('role', 'guru')->get());
        $connectedGurus = $this->getConnectedGurusForMapel($mapel, $gurus);

        $guruId = $request->guru_id;
        if (!empty($guruId) && $connectedGurus->isNotEmpty() && !$connectedGurus->contains('id', (int) $guruId)) {
            $guruId = $connectedGurus->first()->id;
        } elseif (empty($guruId) && $connectedGurus->isNotEmpty()) {
            $guruId = $connectedGurus->first()->id;
        }

        if (empty($guruId)) {
            return redirect()->back()->withInput()->withErrors([
                'guru_id' => 'Mata pelajaran "' . $mapel->nama_mapel . '" belum memiliki Guru Pengampu.'
            ]);
        }

        $qBentrokGuru = \App\Models\Jadwal::where('guru_id', $guruId)
            ->where('hari', $request->hari)
            ->where(function ($query) use ($request) {
                $query->where('jam_mulai', '<', $request->jam_selesai)
                      ->where('jam_selesai', '>', $request->jam_mulai);
            });
        if (Schema::hasColumn('jadwal', 'tahun_ajaran_id')) {
            $qBentrokGuru->where('tahun_ajaran_id', $taAktifId);
        }
        $bentrokGuru = $qBentrokGuru->first();

        if ($bentrokGuru) {
            return redirect()->back()->withInput()->withErrors([
                'bentrok' => 'Sistem Menolak: Guru pengampu (' . ($bentrokGuru->guru->name ?? 'Guru') . ') sudah memiliki jadwal mengajar di rentang waktu tersebut (di Kelas ' . ($bentrokGuru->kelas->nama_kelas ?? '-') . ').'
            ]);
        }

        $qBentrokKelas = \App\Models\Jadwal::where('kelas_id', $request->kelas_id)
            ->where('hari', $request->hari)
            ->where(function ($query) use ($request) {
                $query->where('jam_mulai', '<', $request->jam_selesai)
                      ->where('jam_selesai', '>', $request->jam_mulai);
            });
        if (Schema::hasColumn('jadwal', 'tahun_ajaran_id')) {
            $qBentrokKelas->where('tahun_ajaran_id', $taAktifId);
        }
        $bentrokKelas = $qBentrokKelas->first();

        if ($bentrokKelas) {
            return redirect()->back()->withInput()->withErrors([
                'bentrok' => 'Sistem Menolak: Kelas ini sudah memiliki mata pelajaran lain pada rentang waktu tersebut.'
            ]);
        }

        $jadwal = new \App\Models\Jadwal();
        if (Schema::hasColumn($jadwal->getTable(), 'tahun_ajaran_id')) {
            $jadwal->tahun_ajaran_id = $taAktifId;
        }
        $jadwal->hari = $request->hari;
        $jadwal->jam_mulai = $request->jam_mulai;
        $jadwal->jam_selesai = $request->jam_selesai;
        $jadwal->guru_id = $guruId;
        $jadwal->kelas_id = $request->kelas_id;
        if (Schema::hasColumn($jadwal->getTable(), 'mapel_id')) {
            $jadwal->mapel_id = $mapel->id;
        }
        if (Schema::hasColumn($jadwal->getTable(), 'mata_pelajaran')) {
            $jadwal->mata_pelajaran = $mapel->nama_mapel;
        }
        $jadwal->save();

        $guruTerpilih = $gurus->firstWhere('id', (int) $guruId);
        return redirect()->back()->with('success', 'Jadwal pelajaran ' . $mapel->nama_mapel . ' (' . ($guruTerpilih->name ?? '-') . ') berhasil ditambahkan & dikunci ke tahun ajaran aktif!');
    }

    public function updateJadwal(Request $request, $id)
    {
        $jadwal = \App\Models\Jadwal::findOrFail($id);
        $taAktifId = $this->getTahunAjaranAktifId();

        if (!empty($jadwal->tahun_ajaran_id) && (int) $jadwal->tahun_ajaran_id !== $taAktifId) {
            return redirect()->back()->withErrors([
                'Jadwal pelajaran dari tahun ajaran sebelumnya sudah dikunci sebagai arsip dan tidak dapat diubah.'
            ]);
        }

        $request->validate([
            'hari'        => 'required',
            'kelas_id'    => 'required',
            'mapel_id'    => 'required|exists:mata_pelajaran,id',
            'guru_id'     => 'nullable',
            'jam_mulai'   => 'required',
            'jam_selesai' => 'required|after:jam_mulai',
        ]);

        $mapel = \App\Models\MataPelajaran::findOrFail($request->mapel_id);
        $gurus = $this->sortGurusByKelas(User::where('role', 'guru')->get());
        $connectedGurus = $this->getConnectedGurusForMapel($mapel, $gurus);

        $guruId = $request->guru_id;
        if (!empty($guruId) && $connectedGurus->isNotEmpty() && !$connectedGurus->contains('id', (int) $guruId)) {
            $guruId = $connectedGurus->first()->id;
        } elseif (empty($guruId) && $connectedGurus->isNotEmpty()) {
            $guruId = $connectedGurus->first()->id;
        }

        if (empty($guruId)) {
            return redirect()->back()->withInput()->withErrors([
                'guru_id' => 'Mata pelajaran "' . $mapel->nama_mapel . '" belum memiliki Guru Pengampu.'
            ]);
        }

        $qBentrokGuru = \App\Models\Jadwal::where('id', '!=', $id)
            ->where('guru_id', $guruId)
            ->where('hari', $request->hari)
            ->where(function ($query) use ($request) {
                $query->where('jam_mulai', '<', $request->jam_selesai)
                      ->where('jam_selesai', '>', $request->jam_mulai);
            });
        if (Schema::hasColumn('jadwal', 'tahun_ajaran_id')) {
            $qBentrokGuru->where('tahun_ajaran_id', $taAktifId);
        }
        $bentrokGuru = $qBentrokGuru->first();

        if ($bentrokGuru) {
            return redirect()->back()->withInput()->withErrors([
                'bentrok' => 'Sistem Menolak: Guru pengampu (' . ($bentrokGuru->guru->name ?? 'Guru') . ') sudah memiliki jadwal mengajar di rentang waktu tersebut.'
            ]);
        }

        $qBentrokKelas = \App\Models\Jadwal::where('id', '!=', $id)
            ->where('kelas_id', $request->kelas_id)
            ->where('hari', $request->hari)
            ->where(function ($query) use ($request) {
                $query->where('jam_mulai', '<', $request->jam_selesai)
                      ->where('jam_selesai', '>', $request->jam_mulai);
            });
        if (Schema::hasColumn('jadwal', 'tahun_ajaran_id')) {
            $qBentrokKelas->where('tahun_ajaran_id', $taAktifId);
        }
        $bentrokKelas = $qBentrokKelas->first();

        if ($bentrokKelas) {
            return redirect()->back()->withInput()->withErrors([
                'bentrok' => 'Sistem Menolak: Kelas ini sudah memiliki mata pelajaran lain pada rentang waktu tersebut.'
            ]);
        }

        if (Schema::hasColumn($jadwal->getTable(), 'tahun_ajaran_id')) {
            $jadwal->tahun_ajaran_id = $taAktifId;
        }
        $jadwal->hari = $request->hari;
        $jadwal->jam_mulai = $request->jam_mulai;
        $jadwal->jam_selesai = $request->jam_selesai;
        $jadwal->guru_id = $guruId;
        $jadwal->kelas_id = $request->kelas_id;
        if (Schema::hasColumn($jadwal->getTable(), 'mapel_id')) {
            $jadwal->mapel_id = $mapel->id;
        }
        if (Schema::hasColumn($jadwal->getTable(), 'mata_pelajaran')) {
            $jadwal->mata_pelajaran = $mapel->nama_mapel;
        }
        $jadwal->save();

        $guruTerpilih = $gurus->firstWhere('id', (int) $guruId);
        return redirect()->back()->with('success', 'Jadwal pelajaran ' . $mapel->nama_mapel . ' (' . ($guruTerpilih->name ?? '-') . ') berhasil diperbarui!');
    }

    public function destroyJadwal($id)
    {
        $jadwal = \App\Models\Jadwal::findOrFail($id);
        $taAktifId = $this->getTahunAjaranAktifId();

        if (!empty($jadwal->tahun_ajaran_id) && (int) $jadwal->tahun_ajaran_id !== $taAktifId) {
            return redirect()->back()->withErrors([
                'Jadwal pelajaran dari tahun ajaran sebelumnya sudah dikunci sebagai arsip dan tidak dapat dihapus.'
            ]);
        }

        $jadwal->delete();
        return redirect()->back()->with('success', 'Jadwal pelajaran berhasil dihapus!');
    }

    // ==========================================
    // PENGUMUMAN, PENGATURAN, SEARCH & RAPOR
    // ==========================================
    public function indexPengumuman()
    {
        $pengumumans = Schema::hasTable('pengumuman')
            ? \App\Models\Pengumuman::orderBy('created_at', 'desc')->get()
            : collect();
        return view('admin.pengumuman', compact('pengumumans'));
    }

    public function storePengumuman(Request $request)
    {
        $request->validate([
            'judul'    => 'required|string|max:255',
            'kategori' => 'required|string',
            'isi'      => 'required|string',
        ]);

        \App\Models\Pengumuman::create([
            'judul'    => $request->judul,
            'kategori' => $request->kategori,
            'isi'      => $request->isi,
            'penulis'  => 'Administrator',
        ]);

        return redirect()->back()->with('success', 'Pengumuman baru berhasil diterbitkan!');
    }

    public function updatePengumuman(Request $request, $id)
    {
        $request->validate([
            'judul'    => 'required|string|max:255',
            'kategori' => 'required|string',
            'isi'      => 'required|string',
        ]);

        \App\Models\Pengumuman::findOrFail($id)->update([
            'judul'    => $request->judul,
            'kategori' => $request->kategori,
            'isi'      => $request->isi,
        ]);

        return redirect()->back()->with('success', 'Perubahan pengumuman berhasil disimpan!');
    }

    public function destroyPengumuman($id)
    {
        \App\Models\Pengumuman::findOrFail($id)->delete();
        return redirect()->back()->with('success', 'Pengumuman berhasil dihapus!');
    }

    public function pengaturan()
    {
        $admin = auth()->user();
        if (!$admin) {
            return redirect()->route('login.admin')->withErrors(['username' => 'Sesi Anda telah berakhir, silakan login kembali.']);
        }
        return view('admin.pengaturan', compact('admin'));
    }

    public function updatePengaturan(Request $request)
    {
        $admin = auth()->user();
        if (!$admin) {
            return redirect()->route('login.admin')->withErrors(['username' => 'Sesi Anda telah berakhir, silakan login kembali.']);
        }

        $userTable = $this->getUserTable();

        $request->validate([
            'name'     => 'required|string|max:255',
            'username' => 'required|string|max:50|unique:' . $userTable . ',username,' . $admin->id,
            'email'    => 'required|email|unique:' . $userTable . ',email,' . $admin->id,
            'password' => 'nullable|string|min:6|confirmed',
            'foto'     => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $fotoPath = $admin->foto;
        if ($request->hasFile('foto')) {
            if ($fotoPath && Storage::disk('public')->exists($fotoPath)) {
                Storage::disk('public')->delete($fotoPath);
            }
            $fotoPath = $request->file('foto')->store('profil_admin', 'public');
        }

        $admin->name = trim((string) $request->name);
        $admin->username = trim((string) $request->username);
        $admin->email = trim((string) $request->email);
        $admin->foto = $fotoPath;
        if ($request->filled('password')) {
            $admin->password = Hash::make($request->password);
        }
        $admin->save();

        return redirect()->back()->with('success', 'Pengaturan profil, foto, dan akun Administrator berhasil diperbarui!');
    }

    public function search(Request $request)
    {
        $keyword = trim((string) $request->query('q'));
        $taAktifObj = $this->getTahunAjaranAktif();
        $taAktifId = (int) $taAktifObj->id;
        $userTable = $this->getUserTable();

        if ($keyword === '') {
            return redirect()->route('admin.dasbor');
        }

        $gurus = $this->sortGurusByKelas(
            User::where('role', 'guru')
                ->where(function ($q) use ($keyword) {
                    $q->where('name', 'like', "%{$keyword}%")
                      ->orWhere('mata_pelajaran', 'like', "%{$keyword}%")
                      ->orWhere('jabatan', 'like', "%{$keyword}%");
                })->get()
        );

        $hasNoHp     = Schema::hasColumn($userTable, 'no_hp');
        $hasNamaOrtu = Schema::hasColumn($userTable, 'nama_ortu');

        $siswas = User::where('role', 'ortu')
            ->where(function ($q) use ($keyword, $hasNoHp, $hasNamaOrtu) {
                $q->where('name', 'like', "%{$keyword}%")
                  ->orWhere('username', 'like', "%{$keyword}%");
                if ($hasNoHp) {
                    $q->orWhere('no_hp', 'like', "%{$keyword}%");
                }
                if ($hasNamaOrtu) {
                    $q->orWhere('nama_ortu', 'like', "%{$keyword}%");
                }
            })->get();

        if (Schema::hasTable('riwayat_kelas')) {
            $riwayatAktifMap = DB::table('riwayat_kelas')
                ->where('tahun_ajaran_id', $taAktifId)
                ->get()
                ->keyBy('user_id');

            $siswas = $siswas->map(function ($siswa) use ($riwayatAktifMap) {
                $rk = $riwayatAktifMap->get($siswa->id);
                if ($rk) {
                    $siswa->kelas = $this->normalizeKelas($rk->nama_kelas) ?? $siswa->kelas;
                    $siswa->status_siswa = ($rk->status === 'lulus') ? 'alumni' : 'aktif';
                }
                return $siswa;
            });
        }

        $mapels = Schema::hasTable('mata_pelajaran')
            ? \App\Models\MataPelajaran::where('nama_mapel', 'like', "%{$keyword}%")
                ->orWhere('kode_mapel', 'like', "%{$keyword}%")->get()
            : collect();

        $kelas = Schema::hasTable('kelas')
            ? \App\Models\Kelas::where('nama_kelas', 'like', "%{$keyword}%")
                ->orWhere('wali_kelas', 'like', "%{$keyword}%")->get()
            : collect();

        $jadwals = collect();
        if (Schema::hasTable('jadwal')) {
            $hasMapelCol = Schema::hasColumn('jadwal', 'mata_pelajaran');
            $qJadwalSearch = \App\Models\Jadwal::with(['kelas', 'guru'])
                ->where(function ($q) use ($keyword, $hasMapelCol) {
                    $q->where('hari', 'like', "%{$keyword}%");
                    if ($hasMapelCol) {
                        $q->orWhere('mata_pelajaran', 'like', "%{$keyword}%");
                    }
                    $q->orWhereHas('guru', fn ($qg) => $qg->where('name', 'like', "%{$keyword}%"));
                });
            if (Schema::hasColumn('jadwal', 'tahun_ajaran_id')) {
                $qJadwalSearch->where('tahun_ajaran_id', $taAktifId);
            }
            $jadwals = $qJadwalSearch->get();
        }

        $pengumumans = Schema::hasTable('pengumuman')
            ? \App\Models\Pengumuman::where('judul', 'like', "%{$keyword}%")
                ->orWhere('isi', 'like', "%{$keyword}%")->get()
            : collect();

        return view('admin.search', compact('keyword', 'gurus', 'siswas', 'mapels', 'kelas', 'jadwals', 'pengumumans'));
    }

    public function indexRapor(Request $request)
    {
        $this->ensureAcademicConsistencySchema();

        $ta_aktif = $this->getTahunAjaranAktif();
        $daftar_ta = TahunAjaran::orderByDesc('is_active')
            ->orderByDesc('nama_tahun')
            ->orderByRaw("CASE WHEN LOWER(TRIM(semester)) = 'ganjil' THEN 1 ELSE 2 END ASC")
            ->get();

        $selectedTaId = (int) $request->query('tahun_ajaran_id', $ta_aktif->id);
        $ta_terpilih = $daftar_ta->firstWhere('id', $selectedTaId) ?? $ta_aktif;
        $is_periode_aktif = ((int) $ta_terpilih->id === (int) $ta_aktif->id);

        $kelasAktifRaw = $request->query('kelas', 'Semua Kelas');
        $kelasAktif = $kelasAktifRaw === 'Semua Kelas' ? 'Semua Kelas' : $this->normalizeKelas($kelasAktifRaw);
        $daftar_kelas = \App\Models\Kelas::orderByRaw("CAST(nama_kelas AS UNSIGNED), nama_kelas")->get();

        $siswas = $this->getSiswaCollectionByTa($ta_terpilih, false);
        if ($kelasAktif !== 'Semua Kelas') {
            $siswas = $siswas->filter(function ($siswa) use ($kelasAktif) {
                return $this->normalizeKelas($siswa->kelas) === $kelasAktif;
            })->values();
        }

        $hasStatusTable = Schema::hasTable('status_rapor');
        $hasStatusTaCol = $hasStatusTable && Schema::hasColumn('status_rapor', 'tahun_ajaran_id');

        foreach ($siswas as $siswa) {
            if ($hasStatusTable) {
                $qStatus = \App\Models\StatusRapor::where('siswa_id', $siswa->id);
                if ($hasStatusTaCol) {
                    $qStatus->where('tahun_ajaran_id', $ta_terpilih->id);
                }
                $status = $qStatus->first();
                $siswa->is_locked = $status ? (bool) $status->is_locked : !$is_periode_aktif;
            } else {
                $siswa->is_locked = !$is_periode_aktif;
            }
        }

        return view('admin.rapor.index', compact(
            'siswas',
            'daftar_kelas',
            'kelasAktif',
            'daftar_ta',
            'ta_aktif',
            'ta_terpilih',
            'is_periode_aktif'
        ));
    }

    public function inputNilai($siswa_id)
    {
        $siswa = User::where('role', 'ortu')->findOrFail($siswa_id);
        $taAktifId = $this->getTahunAjaranAktifId();

        if (request()->filled('tahun_ajaran_id') && (int) request()->input('tahun_ajaran_id') !== $taAktifId) {
            return redirect()->route('admin.rapor.index')->withErrors([
                'Nilai rapor pada tahun ajaran arsip sudah dikunci dan tidak dapat diubah.'
            ]);
        }

        if (Schema::hasTable('riwayat_kelas')) {
            $rk = DB::table('riwayat_kelas')
                ->where('user_id', $siswa->id)
                ->where('tahun_ajaran_id', $taAktifId)
                ->first();
            if (!$rk) {
                return redirect()->route('admin.rapor.index')->withErrors([
                    'Siswa ini tidak terdaftar pada tahun ajaran aktif sehingga nilai tidak dapat diinput.'
                ]);
            }
            if (!empty($rk->nama_kelas)) {
                $siswa->kelas = $this->normalizeKelas($rk->nama_kelas) ?? $siswa->kelas;
            }
        }

        if (Schema::hasTable('status_rapor')) {
            $qStatus = \App\Models\StatusRapor::where('siswa_id', $siswa->id);
            if (Schema::hasColumn('status_rapor', 'tahun_ajaran_id')) {
                $qStatus->where('tahun_ajaran_id', $taAktifId);
            }
            $status = $qStatus->first();
            if ($status && $status->is_locked) {
                return redirect()->route('admin.rapor.index')->withErrors(['Data nilai siswa ini pada semester aktif telah dikunci dan tidak bisa diubah lagi.']);
            }
        }

        $mapels = Schema::hasTable('mata_pelajaran')
            ? \App\Models\MataPelajaran::orderBy('nama_mapel')->get()
            : collect();

        if (Schema::hasTable('nilai_rapor')) {
            $qNilai = \App\Models\NilaiRapor::where('siswa_id', $siswa_id);
            if (Schema::hasColumn('nilai_rapor', 'tahun_ajaran_id')) {
                $qNilai->where('tahun_ajaran_id', $taAktifId);
            }
            $nilai_siswa = $qNilai->get()->keyBy('mata_pelajaran');
        } else {
            $nilai_siswa = collect();
        }

        return view('admin.rapor.input', compact('siswa', 'mapels', 'nilai_siswa'));
    }

    public function simpanNilai(Request $request, $siswa_id)
    {
        if (!Schema::hasTable('nilai_rapor')) {
            return redirect()->back()->withErrors(['Tabel database nilai belum siap.']);
        }

        $siswa = User::where('role', 'ortu')->findOrFail($siswa_id);
        $taAktifId = $this->getTahunAjaranAktifId();

        if ($request->filled('tahun_ajaran_id') && (int) $request->input('tahun_ajaran_id') !== $taAktifId) {
            return redirect()->route('admin.rapor.index')->withErrors([
                'Nilai rapor pada tahun ajaran arsip sudah dikunci dan tidak dapat diubah.'
            ]);
        }

        if (Schema::hasTable('riwayat_kelas')) {
            $terdaftarAktif = DB::table('riwayat_kelas')
                ->where('user_id', $siswa->id)
                ->where('tahun_ajaran_id', $taAktifId)
                ->exists();
            if (!$terdaftarAktif) {
                return redirect()->route('admin.rapor.index')->withErrors([
                    'Siswa ini tidak terdaftar pada tahun ajaran aktif sehingga nilai tidak dapat disimpan.'
                ]);
            }
        }

        if (Schema::hasTable('status_rapor')) {
            $qStatus = \App\Models\StatusRapor::where('siswa_id', $siswa->id);
            if (Schema::hasColumn('status_rapor', 'tahun_ajaran_id')) {
                $qStatus->where('tahun_ajaran_id', $taAktifId);
            }
            $status = $qStatus->first();
            if ($status && $status->is_locked) {
                return redirect()->route('admin.rapor.index')->withErrors(['Data nilai siswa ini sudah dikunci pada semester aktif.']);
            }
        }

        $request->validate([
            'mapel'             => 'required|array|min:1',
            'mapel.*.tugas'     => 'nullable|numeric|min:0|max:100',
            'mapel.*.uts'       => 'nullable|numeric|min:0|max:100',
            'mapel.*.uas'       => 'nullable|numeric|min:0|max:100',
            'mapel.*.deskripsi' => 'nullable|string|max:1000',
        ]);

        $hasTaCol = Schema::hasColumn('nilai_rapor', 'tahun_ajaran_id');
        $mapel_data = $request->input('mapel', []);

        foreach ($mapel_data as $nama_mapel => $nilai) {
            $nilaiTugas = floatval($nilai['tugas'] ?? 0);
            $nilaiUts   = floatval($nilai['uts'] ?? 0);
            $nilaiUas   = floatval($nilai['uas'] ?? 0);

            $nilaiAkhir = ($nilaiTugas * 0.3) + ($nilaiUts * 0.3) + ($nilaiUas * 0.4);

            $predikat = 'D';
            if ($nilaiAkhir >= 90) {
                $predikat = 'A';
            } elseif ($nilaiAkhir >= 80) {
                $predikat = 'B';
            } elseif ($nilaiAkhir >= 70) {
                $predikat = 'C';
            }

            $keys = ['siswa_id' => $siswa->id, 'mata_pelajaran' => $nama_mapel];
            if ($hasTaCol) {
                $keys['tahun_ajaran_id'] = $taAktifId;
            }

            \App\Models\NilaiRapor::updateOrCreate(
                $keys,
                [
                    'nilai_tugas' => $nilaiTugas,
                    'nilai_uts'   => $nilaiUts,
                    'nilai_uas'   => $nilaiUas,
                    'nilai_akhir' => round($nilaiAkhir),
                    'predikat'    => $predikat,
                    'deskripsi'   => $nilai['deskripsi'] ?? null,
                ]
            );
        }

        return redirect()->route('admin.rapor.index')->with('success', 'Data Nilai Rapor semester aktif berhasil disimpan.');
    }

    public function kunciNilai(Request $request, $siswa_id)
    {
        if (!Schema::hasTable('status_rapor')) {
            return redirect()->back()->withErrors(['Tabel database status rapor belum siap.']);
        }

        $taAktifId = $this->getTahunAjaranAktifId();
        if ($request->filled('tahun_ajaran_id') && (int) $request->input('tahun_ajaran_id') !== $taAktifId) {
            return redirect()->back()->withErrors([
                'Status kunci rapor tahun ajaran arsip tidak dapat diubah.'
            ]);
        }

        $siswa = User::where('role', 'ortu')->findOrFail($siswa_id);
        if (Schema::hasTable('riwayat_kelas')) {
            $terdaftarAktif = DB::table('riwayat_kelas')
                ->where('user_id', $siswa->id)
                ->where('tahun_ajaran_id', $taAktifId)
                ->exists();
            if (!$terdaftarAktif) {
                return redirect()->back()->withErrors([
                    'Siswa ini tidak terdaftar pada tahun ajaran aktif.'
                ]);
            }
        }

        $keys = ['siswa_id' => $siswa->id];
        if (Schema::hasColumn('status_rapor', 'tahun_ajaran_id')) {
            $keys['tahun_ajaran_id'] = $taAktifId;
        }

        \App\Models\StatusRapor::updateOrCreate($keys, ['is_locked' => true]);

        return redirect()->back()->with('success', 'Rapor atas nama "' . $siswa->name . '" berhasil dikunci!');
    }

    public function bukaKunciNilai(Request $request, $siswa_id)
    {
        if (!Schema::hasTable('status_rapor')) {
            return redirect()->back()->withErrors(['Tabel database status rapor belum siap.']);
        }

        $taAktifId = $this->getTahunAjaranAktifId();
        if ($request->filled('tahun_ajaran_id') && (int) $request->input('tahun_ajaran_id') !== $taAktifId) {
            return redirect()->back()->withErrors([
                'Kunci rapor pada tahun ajaran arsip tidak dapat dibuka kembali.'
            ]);
        }

        $siswa = User::where('role', 'ortu')->findOrFail($siswa_id);
        if (Schema::hasTable('riwayat_kelas')) {
            $terdaftarAktif = DB::table('riwayat_kelas')
                ->where('user_id', $siswa->id)
                ->where('tahun_ajaran_id', $taAktifId)
                ->exists();
            if (!$terdaftarAktif) {
                return redirect()->back()->withErrors([
                    'Siswa ini tidak terdaftar pada tahun ajaran aktif.'
                ]);
            }
        }

        $keys = ['siswa_id' => $siswa->id];
        if (Schema::hasColumn('status_rapor', 'tahun_ajaran_id')) {
            $keys['tahun_ajaran_id'] = $taAktifId;
        }

        \App\Models\StatusRapor::updateOrCreate($keys, ['is_locked' => false]);

        return redirect()->back()->with('success', 'Kunci rapor atas nama "' . $siswa->name . '" berhasil dibuka untuk revisi!');
    }

    public function kunciSemuaNilai(Request $request)
    {
        if (!Schema::hasTable('status_rapor')) {
            return redirect()->back()->withErrors(['Tabel database status rapor belum siap.']);
        }

        $taObj = $this->getTahunAjaranAktif();
        $taAktifId = (int) $taObj->id;

        if ($request->filled('tahun_ajaran_id') && (int) $request->input('tahun_ajaran_id') !== $taAktifId) {
            return redirect()->back()->withErrors([
                'Penguncian massal rapor hanya berlaku untuk tahun ajaran yang sedang aktif.'
            ]);
        }

        $hasTaCol = Schema::hasColumn('status_rapor', 'tahun_ajaran_id');
        $siswas = Schema::hasTable('riwayat_kelas')
            ? $this->getSiswaCollectionByTa($taObj, false)
            : $this->querySiswaAktif()->get();

        foreach ($siswas as $siswa) {
            $keys = ['siswa_id' => $siswa->id];
            if ($hasTaCol) {
                $keys['tahun_ajaran_id'] = $taAktifId;
            }
            \App\Models\StatusRapor::updateOrCreate($keys, ['is_locked' => true]);
        }

        return redirect()->back()->with('success', 'Seluruh data nilai rapor pada semester aktif berhasil dikunci!');
    }

    public function bukaKunciSemuaNilai(Request $request)
    {
        if (!Schema::hasTable('status_rapor')) {
            return redirect()->back()->withErrors(['Tabel database status rapor belum siap.']);
        }

        $taObj = $this->getTahunAjaranAktif();
        $taAktifId = (int) $taObj->id;

        if ($request->filled('tahun_ajaran_id') && (int) $request->input('tahun_ajaran_id') !== $taAktifId) {
            return redirect()->back()->withErrors([
                'Pembukaan kunci massal rapor hanya berlaku untuk tahun ajaran yang sedang aktif.'
            ]);
        }

        $hasTaCol = Schema::hasColumn('status_rapor', 'tahun_ajaran_id');
        $siswas = Schema::hasTable('riwayat_kelas')
            ? $this->getSiswaCollectionByTa($taObj, false)
            : $this->querySiswaAktif()->get();

        foreach ($siswas as $siswa) {
            $keys = ['siswa_id' => $siswa->id];
            if ($hasTaCol) {
                $keys['tahun_ajaran_id'] = $taAktifId;
            }
            \App\Models\StatusRapor::updateOrCreate($keys, ['is_locked' => false]);
        }

        return redirect()->back()->with('success', 'Seluruh kunci rapor pada semester aktif berhasil dibuka kembali!');
    }

    public function cetakRapor(Request $request, $siswa_id)
    {
        $siswa = User::where('role', 'ortu')->findOrFail($siswa_id);
        $ta_default = $this->getTahunAjaranAktif();
        $ta_aktif = $request->filled('tahun_ajaran_id')
            ? (TahunAjaran::find($request->query('tahun_ajaran_id')) ?? $ta_default)
            : $ta_default;

        if (Schema::hasTable('riwayat_kelas')) {
            $rk = DB::table('riwayat_kelas')
                ->where('user_id', $siswa->id)
                ->where('tahun_ajaran_id', $ta_aktif->id)
                ->first();
            if ($rk && !empty($rk->nama_kelas)) {
                $siswa->kelas = $this->normalizeKelas($rk->nama_kelas) ?? $siswa->kelas;
            }
        }

        $nilais = collect();
        if (Schema::hasTable('nilai_rapor')) {
            $qNilai = \App\Models\NilaiRapor::where('siswa_id', $siswa_id);
            if (Schema::hasColumn('nilai_rapor', 'tahun_ajaran_id')) {
                $qNilai->where('tahun_ajaran_id', $ta_aktif->id);
            }
            $nilais = $qNilai->get();
        }

        return view('admin.rapor.cetak', compact('siswa', 'nilais', 'ta_aktif'));
    }
}