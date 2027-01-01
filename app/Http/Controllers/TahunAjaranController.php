<?php

namespace App\Http\Controllers;

use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class TahunAjaranController extends Controller
{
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

    /**
     * Kunci urutan kronologis Tahun Ajaran + Semester (Ganjil = 1, Genap = 2)
     */
    private function getTaOrderKey($ta): string
    {
        $namaTahun = trim((string) ($ta->nama_tahun ?? '0000/0000'));
        $semOrder  = mb_strtolower(trim((string) ($ta->semester ?? 'ganjil'))) === 'genap' ? '2' : '1';
        return $namaTahun . '-' . $semOrder;
    }

    /**
     * Tentukan URL redirect aman setelah Admin mengganti Tahun Ajaran dari dropdown global
     */
    private function resolveSafeRedirectAfterSwitch(?string $targetUrl): string
    {
        $fallback = route('admin.dasbor');
        if (empty($targetUrl)) {
            return $fallback;
        }

        $parts = parse_url($targetUrl);
        if ($parts === false) {
            return $fallback;
        }

        // Cegah open redirect ke host eksternal
        if (!empty($parts['host']) && strcasecmp($parts['host'], request()->getHost()) !== 0) {
            return $fallback;
        }

        $path = $parts['path'] ?? '/admin/dasbor';

        // Jika sedang berada di halaman endpoint switch/reset, arahkan ke dasbor
        if (preg_match('#^/admin/tahun-ajaran/(switch|kembali-aktif)/?$#', $path)) {
            return $fallback;
        }

        // Jika sedang berada di form input nilai siswa, kembalikan ke index rapor
        if (preg_match('#^/admin/rapor/input/\d+/?$#', $path)) {
            return route('admin.rapor.index');
        }

        // Jika sedang membuka absensi atau materi-tugas jadwal tertentu, kembalikan ke daftar jadwal
        if (preg_match('#^/admin/jadwal/\d+/(absensi|materi-tugas)(/.*)?$#', $path)) {
            return route('admin.jadwal');
        }

        $queryParams = [];
        if (!empty($parts['query'])) {
            parse_str($parts['query'], $queryParams);
            unset($queryParams['tahun_ajaran_id']);
        }

        $finalUrl = url($path);
        if (!empty($queryParams)) {
            $finalUrl .= '?' . http_build_query($queryParams);
        }
        if (!empty($parts['fragment'])) {
            $finalUrl .= '#' . $parts['fragment'];
        }

        return $finalUrl;
    }

    /**
     * Ganti Tahun Ajaran yang SEDANG DILIHAT Admin di seluruh halaman (via Session)
     * Tidak mengubah is_active yang digunakan portal Guru & Orang Tua/Siswa
     */
    public function switchView(Request $request)
    {
        $request->validate([
            'tahun_ajaran_id' => 'required|exists:tahun_ajaran,id',
        ], [
            'tahun_ajaran_id.required' => 'Pilih tahun ajaran terlebih dahulu.',
            'tahun_ajaran_id.exists'   => 'Tahun ajaran yang dipilih tidak ditemukan.',
        ]);

        $ta = TahunAjaran::findOrFail((int) $request->tahun_ajaran_id);
        session(['admin_ta_id' => (int) $ta->id]);

        $taAktif = $this->resolveActiveTahunAjaran();
        if ($ta->is_active) {
            $labelStatus = 'Aktif';
        } elseif ($taAktif && strcmp($this->getTaOrderKey($ta), $this->getTaOrderKey($taAktif)) > 0) {
            $labelStatus = 'Mendatang - Belum Aktif';
        } else {
            $labelStatus = 'Arsip - Baca Saja';
        }

        $redirectUrl = $this->resolveSafeRedirectAfterSwitch(
            $request->input('redirect_to') ?: url()->previous()
        );

        return redirect($redirectUrl)->with(
            'success',
            "Tampilan panel admin dialihkan ke TA {$ta->nama_tahun} ({$ta->semester} - {$labelStatus})."
        );
    }

    /**
     * Kembalikan tampilan Admin ke Tahun Ajaran aktif (is_active = true)
     */
    public function resetToAktif(Request $request)
    {
        $taAktif = $this->resolveActiveTahunAjaran();

        if ($taAktif) {
            session(['admin_ta_id' => (int) $taAktif->id]);
        } else {
            session()->forget('admin_ta_id');
        }

        $redirectUrl = $this->resolveSafeRedirectAfterSwitch(
            $request->input('redirect_to') ?: url()->previous()
        );

        $msg = $taAktif
            ? "Tampilan kembali ke tahun ajaran aktif: {$taAktif->nama_tahun} ({$taAktif->semester})."
            : 'Belum ada tahun ajaran aktif yang ditetapkan.';

        return redirect($redirectUrl)->with('success', $msg);
    }

    /**
     * Pastikan indeks unik (nama_tahun, semester) terpasang di level database
     */
    private function ensureTahunAjaranSchema(): void
    {
        if (!Schema::hasTable('tahun_ajaran')) {
            return;
        }

        $driver = DB::getDriverName();
        $indexExists = false;

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $indexes = collect(DB::select("SHOW INDEX FROM tahun_ajaran WHERE Key_name = 'unik_tahun_ajaran_semester'"));
            $indexExists = $indexes->isNotEmpty();
        } elseif ($driver === 'sqlite') {
            $indexes = collect(DB::select("PRAGMA index_list('tahun_ajaran')"));
            $indexExists = $indexes->contains(fn ($idx) => ($idx->name ?? '') === 'unik_tahun_ajaran_semester');
        } else {
            $indexExists = true;
        }

        if (!$indexExists) {
            // Bersihkan duplikat lama jika ada & arahkan referensi foreign ID ke baris yang dipertahankan
            $duplikat = DB::table('tahun_ajaran')
                ->select('nama_tahun', 'semester', DB::raw('MIN(id) as keep_id'), DB::raw('COUNT(*) as total'))
                ->groupBy('nama_tahun', 'semester')
                ->having('total', '>', 1)
                ->get();

            $refTables = [
                'riwayat_kelas',
                'jadwal',
                'nilai_rapor',
                'status_rapor',
                'nilai',
                'penilaian_k13',
                'absensi',
                'materi',
                'tugas',
                'pengumpulan_tugas',
                'pengumuman',
            ];

            foreach ($duplikat as $dup) {
                $activeRow = DB::table('tahun_ajaran')
                    ->where('nama_tahun', $dup->nama_tahun)
                    ->where('semester', $dup->semester)
                    ->where('is_active', true)
                    ->first();

                $keepId = $activeRow ? (int) $activeRow->id : (int) $dup->keep_id;

                $dupIds = DB::table('tahun_ajaran')
                    ->where('nama_tahun', $dup->nama_tahun)
                    ->where('semester', $dup->semester)
                    ->where('id', '!=', $keepId)
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                if (!empty($dupIds)) {
                    foreach ($refTables as $tbl) {
                        if (Schema::hasTable($tbl) && Schema::hasColumn($tbl, 'tahun_ajaran_id')) {
                            DB::table($tbl)->whereIn('tahun_ajaran_id', $dupIds)->update(['tahun_ajaran_id' => $keepId]);
                        }
                    }

                    DB::table('tahun_ajaran')->whereIn('id', $dupIds)->delete();
                }
            }

            Schema::table('tahun_ajaran', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->unique(['nama_tahun', 'semester'], 'unik_tahun_ajaran_semester');
            });
        }
    }

    /**
     * Pastikan tabel riwayat_kelas tersedia dengan struktur yang sama seperti AdminController
     */
    private function ensureRiwayatKelasTable(): void
    {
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
    }

    /**
     * Ambil tahun ajaran aktif dengan prioritas Ganjil terlebih dahulu jika belum ada yang aktif
     */
    private function resolveActiveTahunAjaran()
    {
        $this->ensureTahunAjaranSchema();

        $aktif = TahunAjaran::where('is_active', true)->first();
        if (!$aktif) {
            $aktif = TahunAjaran::orderBy('nama_tahun', 'asc')
                ->orderByRaw("CASE WHEN LOWER(TRIM(semester)) = 'ganjil' THEN 1 ELSE 2 END ASC")
                ->first();

            if ($aktif) {
                $aktif->update(['is_active' => true]);
                $this->backfillFirstTimeSiswaOnly($aktif);
                $this->syncUserCacheFromTahunAjaran($aktif);
            }
        }
        return $aktif;
    }

    /**
     * Hitung saran periode berikutnya secara kronologis (Ganjil -> Genap -> Tahun Baru Ganjil)
     */
    private function getNextPeriodSuggestion($tahunAjarans): array
    {
        $last = $tahunAjarans->last();
        if (!$last) {
            $year = (int) date('Y');
            return [
                'nama_tahun' => $year . '/' . ($year + 1),
                'semester'   => 'Ganjil',
            ];
        }

        if (strcasecmp(trim($last->semester), 'Ganjil') === 0) {
            return [
                'nama_tahun' => $last->nama_tahun,
                'semester'   => 'Genap',
            ];
        }

        if (preg_match('/^(\d{4})\/(\d{4})$/', trim($last->nama_tahun), $m)) {
            $nextStart = (int) $m[2];
            return [
                'nama_tahun' => $nextStart . '/' . ($nextStart + 1),
                'semester'   => 'Ganjil',
            ];
        }

        return [
            'nama_tahun' => $last->nama_tahun,
            'semester'   => 'Ganjil',
        ];
    }

    /**
     * Backfill HANYA untuk siswa yang belum pernah punya satu pun catatan di riwayat_kelas
     * (mencegah siswa lama otomatis tersalin ke tahun ajaran baru sebelum proses Naik Kelas / Lanjut Semester)
     */
    private function backfillFirstTimeSiswaOnly(TahunAjaran $taAktif): void
    {
        $this->ensureRiwayatKelasTable();

        $userTable = $this->getUserTable();
        if (!Schema::hasTable($userTable)) {
            return;
        }

        $siswas = DB::table($userTable)->where('role', 'ortu')->get();
        $hasStatusCol = Schema::hasColumn($userTable, 'status_siswa');

        $kelasMap = [];
        if (Schema::hasTable('kelas')) {
            foreach (DB::table('kelas')->get(['id', 'nama_kelas']) as $kRow) {
                $normK = $this->normalizeKelas((string) $kRow->nama_kelas);
                if ($normK !== null) {
                    $kelasMap[mb_strtolower($normK)] = $kRow->id;
                }
            }
        }

        foreach ($siswas as $siswa) {
            $pernahTercatat = DB::table('riwayat_kelas')
                ->where('user_id', $siswa->id)
                ->exists();

            if (!$pernahTercatat) {
                $namaKelas = $this->normalizeKelas($siswa->kelas) ?? '1';
                $statusAwal = ($hasStatusCol && ($siswa->status_siswa ?? null) === 'alumni')
                    ? 'lulus'
                    : 'aktif';

                DB::table('riwayat_kelas')->insert([
                    'user_id'         => $siswa->id,
                    'tahun_ajaran_id' => $taAktif->id,
                    'kelas_id'        => $kelasMap[mb_strtolower($namaKelas)] ?? null,
                    'nama_kelas'      => $namaKelas,
                    'status'          => $statusAwal,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);
            }
        }
    }

    /**
     * Sinkronkan kolom cache users.kelas & users.status_siswa (serta tabel siswa/siswas jika ada)
     * berdasarkan riwayat_kelas dari tahun ajaran yang baru diaktifkan.
     * TIDAK pernah menyalin siswa ke tahun ajaran baru.
     */
    private function syncUserCacheFromTahunAjaran(TahunAjaran $taAktif): void
    {
        if (!Schema::hasTable('riwayat_kelas')) {
            return;
        }

        $userTable = $this->getUserTable();
        if (!Schema::hasTable($userTable)) {
            return;
        }

        $hasKelasCol     = Schema::hasColumn($userTable, 'kelas');
        $hasStatusCol    = Schema::hasColumn($userTable, 'status_siswa');
        $hasUpdatedAtCol = Schema::hasColumn($userTable, 'updated_at');
        $targetKey       = $this->getTaOrderKey($taAktif);

        $semuaRiwayat = DB::table('riwayat_kelas')
            ->join('tahun_ajaran', 'riwayat_kelas.tahun_ajaran_id', '=', 'tahun_ajaran.id')
            ->select(
                'riwayat_kelas.user_id',
                'riwayat_kelas.tahun_ajaran_id',
                'riwayat_kelas.nama_kelas',
                'riwayat_kelas.status',
                'tahun_ajaran.nama_tahun',
                'tahun_ajaran.semester'
            )
            ->orderBy('tahun_ajaran.nama_tahun', 'asc')
            ->orderByRaw("CASE WHEN LOWER(TRIM(tahun_ajaran.semester)) = 'ganjil' THEN 1 ELSE 2 END ASC")
            ->get()
            ->groupBy('user_id');

        foreach ($semuaRiwayat as $userId => $rows) {
            $rkPadaTa = $rows->first(fn ($r) => (int) $r->tahun_ajaran_id === (int) $taAktif->id);

            $kelasSync  = null;
            $statusSync = null;

            if ($rkPadaTa) {
                $kelasSync  = $this->normalizeKelas($rkPadaTa->nama_kelas) ?? '1';
                $statusSync = ($rkPadaTa->status === 'lulus') ? 'alumni' : 'aktif';
            } else {
                $lulusSebelumnya = $rows->filter(function ($r) use ($targetKey) {
                    return $r->status === 'lulus' && strcmp($this->getTaOrderKey($r), $targetKey) < 0;
                })->last();

                if ($lulusSebelumnya) {
                    $kelasSync  = $this->normalizeKelas($lulusSebelumnya->nama_kelas) ?? '6';
                    $statusSync = 'alumni';
                }
            }

            if ($kelasSync === null && $statusSync === null) {
                continue;
            }

            $userRow = DB::table($userTable)->where('id', $userId)->where('role', 'ortu')->first();
            if (!$userRow) {
                continue;
            }

            $userUpdate = [];
            if ($hasKelasCol && $kelasSync !== null) {
                $userUpdate['kelas'] = $kelasSync;
            }
            if ($hasStatusCol && $statusSync !== null) {
                $userUpdate['status_siswa'] = $statusSync;
            }

            if (!empty($userUpdate)) {
                if ($hasUpdatedAtCol) {
                    $userUpdate['updated_at'] = now();
                }
                DB::table($userTable)->where('id', $userId)->update($userUpdate);
            }

            foreach (['siswa', 'siswas'] as $tblSiswa) {
                if (!Schema::hasTable($tblSiswa)) {
                    continue;
                }

                $siswaPayload = [];
                if (Schema::hasColumn($tblSiswa, 'kelas') && $kelasSync !== null) {
                    $siswaPayload['kelas'] = $kelasSync;
                }
                if (Schema::hasColumn($tblSiswa, 'status_siswa') && $statusSync !== null) {
                    $siswaPayload['status_siswa'] = $statusSync;
                }

                if (empty($siswaPayload)) {
                    continue;
                }
                if (Schema::hasColumn($tblSiswa, 'updated_at')) {
                    $siswaPayload['updated_at'] = now();
                }

                if (!empty($userRow->siswa_id)) {
                    DB::table($tblSiswa)->where('id', $userRow->siswa_id)->update($siswaPayload);
                } elseif (Schema::hasColumn($tblSiswa, 'user_id')) {
                    DB::table($tblSiswa)->where('user_id', $userId)->update($siswaPayload);
                }
            }
        }
    }

    public function index()
    {
        $taAktif = $this->resolveActiveTahunAjaran();
        if ($taAktif) {
            $this->backfillFirstTimeSiswaOnly($taAktif);
        }

        $tahunAjarans = TahunAjaran::orderBy('nama_tahun', 'asc')
            ->orderByRaw("CASE WHEN LOWER(TRIM(semester)) = 'ganjil' THEN 1 ELSE 2 END ASC")
            ->get();

        $nextSuggestion = $this->getNextPeriodSuggestion($tahunAjarans);

        $canCopyFromGanjil = false;
        $jumlahJadwalGanjil = 0;
        if ($taAktif && strcasecmp(trim($taAktif->semester), 'Genap') === 0 && Schema::hasTable('jadwal') && Schema::hasColumn('jadwal', 'tahun_ajaran_id')) {
            $jumlahJadwalGenap = DB::table('jadwal')->where('tahun_ajaran_id', $taAktif->id)->count();
            $taGanjilPasangan = TahunAjaran::where('nama_tahun', $taAktif->nama_tahun)
                ->whereRaw("LOWER(TRIM(semester)) = ?", ['ganjil'])
                ->first();

            if ($taGanjilPasangan) {
                $jumlahJadwalGanjil = DB::table('jadwal')->where('tahun_ajaran_id', $taGanjilPasangan->id)->count();
                if ($jumlahJadwalGenap === 0 && $jumlahJadwalGanjil > 0) {
                    $canCopyFromGanjil = true;
                }
            }
        }

        return view('admin.tahun-akademik', compact(
            'tahunAjarans',
            'taAktif',
            'nextSuggestion',
            'canCopyFromGanjil',
            'jumlahJadwalGanjil'
        ));
    }

    public function store(Request $request)
    {
        $this->ensureTahunAjaranSchema();
        $this->ensureRiwayatKelasTable();

        $request->merge([
            'nama_tahun' => trim((string) $request->nama_tahun),
            'semester'   => ucfirst(strtolower(trim((string) $request->semester))),
        ]);

        $request->validate([
            'nama_tahun' => [
                'required',
                'string',
                'max:20',
                'regex:/^\d{4}\/\d{4}$/',
                Rule::unique('tahun_ajaran', 'nama_tahun')
                    ->where(fn ($query) => $query->where('semester', $request->semester)),
            ],
            'semester' => ['required', 'in:Ganjil,Genap'],
        ], [
            'nama_tahun.required' => 'Tahun ajaran wajib diisi (contoh: 2026/2027).',
            'nama_tahun.regex'    => 'Format tahun ajaran harus YYYY/YYYY (contoh: 2026/2027).',
            'nama_tahun.unique'   => "Tahun Ajaran {$request->nama_tahun} Semester {$request->semester} sudah terdaftar (1 tahun ajaran & semester hanya boleh dibuat 1 kali).",
            'semester.in'         => 'Semester hanya boleh Ganjil atau Genap.',
        ]);

        // Validasi tahun kedua harus tahun pertama + 1 (misal 2026/2027)
        [$tahunMulai, $tahunSelesai] = array_map('intval', explode('/', $request->nama_tahun));
        if ($tahunSelesai !== ($tahunMulai + 1)) {
            return redirect()->back()->withInput()->withErrors([
                'nama_tahun' => 'Rentang tahun ajaran tidak valid. Tahun akhir harus 1 tahun setelah tahun awal (contoh: 2026/2027).'
            ]);
        }

        $isFirstTa = TahunAjaran::count() === 0;
        $jadikanAktif = $request->boolean('is_active') || $isFirstTa;
        $perluNaikKelas = false;

        $taBaru = DB::transaction(function () use ($request, $isFirstTa, $jadikanAktif, &$perluNaikKelas) {
            if ($jadikanAktif) {
                TahunAjaran::query()->update(['is_active' => false]);
            }

            $created = TahunAjaran::create([
                'nama_tahun' => $request->nama_tahun,
                'semester'   => $request->semester,
                'is_active'  => $jadikanAktif,
            ]);

            if ($jadikanAktif) {
                if ($isFirstTa) {
                    $this->backfillFirstTimeSiswaOnly($created);
                } else {
                    $this->syncUserCacheFromTahunAjaran($created);
                    $perluNaikKelas = DB::table('riwayat_kelas')->exists()
                        && !DB::table('riwayat_kelas')->where('tahun_ajaran_id', $created->id)->exists();
                }

                if ($request->semester === 'Genap' && $request->boolean('salin_jadwal_ganjil')) {
                    $this->copyScheduleFromGanjilToGenap($created);
                }
            }

            return $created;
        });

        $extraMsg = $perluNaikKelas
            ? ' Siswa lama tidak disalin otomatis — silakan buka menu Data Siswa lalu pilih periode sebelumnya untuk menjalankan Lanjut Semester / Kenaikan Kelas.'
            : '';

        // Jika langsung diaktifkan, arahkan session admin ke TA baru dan bersihkan query ?tahun_ajaran_id= lama
        if ($jadikanAktif) {
            session(['admin_ta_id' => (int) $taBaru->id]);
            $redirectUrl = $this->resolveSafeRedirectAfterSwitch(url()->previous());

            return redirect($redirectUrl)->with(
                'success',
                "Tahun Ajaran {$taBaru->nama_tahun} ({$taBaru->semester}) berhasil ditambahkan & diaktifkan!{$extraMsg}"
            );
        }

        return redirect()->back()->with(
            'success',
            "Tahun Ajaran {$taBaru->nama_tahun} ({$taBaru->semester}) berhasil ditambahkan!{$extraMsg}"
        );
    }

    public function activate(Request $request, $id)
    {
        $this->ensureRiwayatKelasTable();
        $ta = TahunAjaran::findOrFail($id);

        $copied = 0;
        $perluNaikKelas = false;

        DB::transaction(function () use ($ta, $request, &$copied, &$perluNaikKelas) {
            TahunAjaran::query()->update(['is_active' => false]);
            $ta->update(['is_active' => true]);

            $this->syncUserCacheFromTahunAjaran($ta);

            $perluNaikKelas = DB::table('riwayat_kelas')->exists()
                && !DB::table('riwayat_kelas')->where('tahun_ajaran_id', $ta->id)->exists();

            if (strcasecmp(trim($ta->semester), 'Genap') === 0 && $request->boolean('salin_jadwal')) {
                $copied = $this->copyScheduleFromGanjilToGenap($ta);
            }
        });

        // Sinkronkan dropdown global admin ke tahun ajaran yang baru diaktifkan
        session(['admin_ta_id' => (int) $ta->id]);

        $extraParts = [];
        if ($copied > 0) {
            $extraParts[] = "Sebanyak {$copied} jadwal pelajaran dari Semester Ganjil berhasil disalin.";
        }
        if ($perluNaikKelas) {
            $extraParts[] = "Belum ada siswa yang tercatat di periode ini. Buka menu Data Siswa lalu pilih periode sebelumnya untuk menjalankan Lanjut Semester / Kenaikan Kelas.";
        }
        $extraMsg = count($extraParts) > 0 ? ' ' . implode(' ', $extraParts) : '';

        $redirectUrl = $this->resolveSafeRedirectAfterSwitch(url()->previous());

        return redirect($redirectUrl)->with(
            'success',
            "Tahun Ajaran {$ta->nama_tahun} ({$ta->semester}) berhasil diaktifkan! Seluruh data akademik kini terkunci pada periode aktif ini.{$extraMsg}"
        );
    }

    /**
     * Salin jadwal dari Semester Ganjil ke Semester Genap di Tahun Ajaran yang sama
     */
    public function salinJadwalGenap()
    {
        $taGenap = $this->resolveActiveTahunAjaran();
        if (!$taGenap || strcasecmp(trim($taGenap->semester), 'Genap') !== 0) {
            return redirect()->back()->withErrors(['Aktifkan Semester Genap terlebih dahulu sebelum menyalin jadwal.']);
        }

        $copied = $this->copyScheduleFromGanjilToGenap($taGenap);

        if ($copied === 0) {
            return redirect()->back()->with('success', 'Tidak ada jadwal baru yang disalin (jadwal Genap sudah terisi atau jadwal Ganjil kosong).');
        }

        return redirect()->back()->with('success', "Berhasil menyalin {$copied} jadwal pelajaran dari Semester Ganjil ke Semester Genap ({$taGenap->nama_tahun})!");
    }

    private function copyScheduleFromGanjilToGenap(TahunAjaran $taGenap): int
    {
        if (!Schema::hasTable('jadwal') || !Schema::hasColumn('jadwal', 'tahun_ajaran_id')) {
            return 0;
        }

        $taGanjil = TahunAjaran::where('nama_tahun', $taGenap->nama_tahun)
            ->whereRaw("LOWER(TRIM(semester)) = ?", ['ganjil'])
            ->first();

        if (!$taGanjil) {
            return 0;
        }

        if (DB::table('jadwal')->where('tahun_ajaran_id', $taGenap->id)->exists()) {
            return 0;
        }

        $jadwalGanjil = DB::table('jadwal')->where('tahun_ajaran_id', $taGanjil->id)->get();
        $count = 0;

        foreach ($jadwalGanjil as $row) {
            $data = (array) $row;
            unset($data['id']);
            $data['tahun_ajaran_id'] = $taGenap->id;
            if (isset($data['created_at'])) {
                $data['created_at'] = now();
            }
            if (isset($data['updated_at'])) {
                $data['updated_at'] = now();
            }
            DB::table('jadwal')->insert($data);
            $count++;
        }

        return $count;
    }

    public function destroy($id)
    {
        $ta = TahunAjaran::findOrFail($id);

        if ($ta->is_active) {
            return redirect()->back()->withErrors(['Tahun Ajaran yang sedang aktif tidak dapat dihapus. Aktifkan periode lain terlebih dahulu.']);
        }

        // Kunci arsip: jangan hapus tahun ajaran yang sudah memiliki riwayat data akademik
        $hasData = false;
        $protectedTables = [
            'riwayat_kelas',
            'jadwal',
            'nilai_rapor',
            'status_rapor',
            'nilai',
            'penilaian_k13',
            'absensi',
            'materi',
            'tugas',
            'pengumpulan_tugas',
            'pengumuman',
        ];
        foreach ($protectedTables as $tbl) {
            if (Schema::hasTable($tbl) && Schema::hasColumn($tbl, 'tahun_ajaran_id')) {
                if (DB::table($tbl)->where('tahun_ajaran_id', $ta->id)->exists()) {
                    $hasData = true;
                    break;
                }
            }
        }

        if ($hasData) {
            return redirect()->back()->withErrors([
                "Tahun Ajaran {$ta->nama_tahun} ({$ta->semester}) tidak dapat dihapus karena sudah menyimpan arsip riwayat kelas/jadwal/nilai/presensi."
            ]);
        }

        $deletedId = (int) $ta->id;
        $ta->delete();

        // Jika TA yang sedang dilihat di session ikut terhapus, kembalikan ke TA aktif
        if ((int) session('admin_ta_id') === $deletedId) {
            $taAktif = TahunAjaran::aktif();
            if ($taAktif) {
                session(['admin_ta_id' => (int) $taAktif->id]);
            } else {
                session()->forget('admin_ta_id');
            }
        }

        return redirect()->back()->with('success', "Data Tahun Ajaran {$ta->nama_tahun} ({$ta->semester}) berhasil dihapus.");
    }
}