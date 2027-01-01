<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\Jadwal;
use App\Models\User;
use App\Models\Absensi;
use App\Models\Materi;
use App\Models\Tugas;
use App\Models\TahunAjaran;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class GuruController extends Controller
{
    private function getUserTable(): string
    {
        return Schema::hasTable('user') ? 'user' : 'users';
    }

    private function normalizeKelas(?string $kelas): string
    {
        if ($kelas === null) {
            return '';
        }
        return trim(preg_replace('/^kelas\s*/i', '', trim($kelas)));
    }

    private function getAuthGuru(): User
    {
        return User::findOrFail(auth()->id());
    }

    private function getTahunAjaranAktif()
    {
        $ta = TahunAjaran::aktif();
        if (!$ta && Schema::hasTable('tahun_ajaran')) {
            $ta = TahunAjaran::orderByDesc('is_active')->orderByDesc('id')->first();
        }
        return $ta;
    }

    private function getTahunAjaranAktifId(): ?int
    {
        $ta = $this->getTahunAjaranAktif();
        return $ta ? (int) $ta->id : null;
    }

    private function applyTahunAjaranFilter($query, string $table, ?int $taId = null)
    {
        $taId = $taId ?? $this->getTahunAjaranAktifId();
        if ($taId !== null && Schema::hasColumn($table, 'tahun_ajaran_id')) {
            $query->where('tahun_ajaran_id', $taId);
        }
        return $query;
    }

    /**
     * Mengecualikan akun siswa yang sudah berstatus alumni
     */
    private function applySiswaAktifFilter($query)
    {
        $userTable = $this->getUserTable();
        if (Schema::hasTable($userTable) && Schema::hasColumn($userTable, 'status_siswa')) {
            $query->where(function ($q) {
                $q->whereNull('status_siswa')
                  ->orWhereRaw("LOWER(TRIM(status_siswa)) != 'alumni'");
            });
        }
        return $query;
    }

    /**
     * Mengambil daftar siswa pada kelas tertentu dengan prioritas tabel riwayat_kelas pada tahun ajaran terpilih
     */
    private function getSiswaByKelas(string|array $kelasNames, ?int $taId = null)
    {
        $taId = $taId ?? $this->getTahunAjaranAktifId();
        $listRaw = is_array($kelasNames) ? $kelasNames : [$kelasNames];
        $normalizedTargets = array_values(array_unique(array_filter(array_map(
            fn ($k) => mb_strtolower($this->normalizeKelas((string) $k)),
            $listRaw
        ))));

        if (empty($normalizedTargets)) {
            return collect();
        }

        if ($taId !== null && Schema::hasTable('riwayat_kelas')) {
            $userIdsFromRiwayat = DB::table('riwayat_kelas')
                ->where('tahun_ajaran_id', $taId)
                ->get()
                ->filter(fn ($r) => in_array(mb_strtolower($this->normalizeKelas((string) $r->nama_kelas)), $normalizedTargets, true))
                ->pluck('user_id')
                ->unique()
                ->values()
                ->all();

            if (!empty($userIdsFromRiwayat)) {
                $qRiwayat = User::where('role', 'ortu')->whereIn('id', $userIdsFromRiwayat);
                return $this->applySiswaAktifFilter($qRiwayat)
                    ->orderByRaw("CAST(kelas AS UNSIGNED), kelas, name ASC")
                    ->get();
            }
        }

        $qFallback = User::where('role', 'ortu');
        $this->applySiswaAktifFilter($qFallback);

        return $qFallback->orderByRaw("CAST(kelas AS UNSIGNED), kelas, name ASC")
            ->get()
            ->filter(function ($s) use ($normalizedTargets) {
                $k = mb_strtolower($this->normalizeKelas((string) ($s->kelas ?? '')));
                return $k !== '' && in_array($k, $normalizedTargets, true);
            })
            ->values();
    }

    /**
     * Memastikan jadwal benar-benar dimiliki oleh guru yang sedang login
     */
    private function authorizeJadwalOwnership(int $jadwalId, int $guruId): Jadwal
    {
        return Jadwal::where('id', $jadwalId)
            ->where('guru_id', $guruId)
            ->firstOrFail();
    }

    /**
     * Mengambil semua ID jadwal dengan kelas & mata pelajaran yang sama
     * DI DALAM SEMESTER / TAHUN AJARAN YANG SAMA
     */
    private function getRelatedJadwalIds(Jadwal $jadwal): array
    {
        $taId = !empty($jadwal->tahun_ajaran_id)
            ? (int) $jadwal->tahun_ajaran_id
            : $this->getTahunAjaranAktifId();

        $namaKelas = $jadwal->kelas ? strtolower(trim($jadwal->kelas->nama_kelas)) : '';

        $query = Jadwal::with('kelas');
        $this->applyTahunAjaranFilter($query, 'jadwal', $taId);

        if ($namaKelas !== '' && Schema::hasTable('kelas')) {
            $query->whereHas('kelas', function ($q) use ($namaKelas) {
                $q->whereRaw('LOWER(TRIM(nama_kelas)) = ?', [$namaKelas]);
            });
        } else {
            $query->where('kelas_id', $jadwal->kelas_id);
        }

        if (!empty($jadwal->guru_id)) {
            $query->where('guru_id', $jadwal->guru_id);
        }

        if (!empty($jadwal->mapel_id)) {
            $namaMapel = Schema::hasTable('mata_pelajaran')
                ? DB::table('mata_pelajaran')->where('id', $jadwal->mapel_id)->value('nama_mapel')
                : null;

            $query->where(function ($q) use ($jadwal, $namaMapel) {
                $q->where('mapel_id', $jadwal->mapel_id);
                if ($namaMapel && Schema::hasColumn('jadwal', 'mata_pelajaran')) {
                    $q->orWhereRaw('LOWER(TRIM(mata_pelajaran)) = ?', [strtolower(trim($namaMapel))]);
                }
            });
        } elseif (Schema::hasColumn('jadwal', 'mata_pelajaran') && !empty($jadwal->mata_pelajaran)) {
            $query->whereRaw('LOWER(TRIM(mata_pelajaran)) = ?', [strtolower(trim($jadwal->mata_pelajaran))]);
        } else {
            return [(int) $jadwal->id];
        }

        $ids = $query->pluck('id')->map(fn ($id) => (int) $id)->unique()->values()->all();

        if (!in_array((int) $jadwal->id, $ids, true)) {
            $ids[] = (int) $jadwal->id;
        }

        return $ids;
    }

    // ==========================================
    // 1. DASBOR GURU
    // ==========================================
    public function dashboard()
    {
        $guru = $this->getAuthGuru();
        $ta_aktif = $this->getTahunAjaranAktif();
        $taId = $ta_aktif ? (int) $ta_aktif->id : null;

        Carbon::setLocale('id');
        $hariIni = Carbon::now()->translatedFormat('l');

        $qHariIni = Jadwal::with('kelas')
            ->where('guru_id', $guru->id)
            ->where('hari', $hariIni)
            ->orderBy('jam_mulai', 'asc');
        $jadwalHariIni = $this->applyTahunAjaranFilter($qHariIni, 'jadwal', $taId)->get();

        $qTotal = Jadwal::where('guru_id', $guru->id);
        $totalJadwal = $this->applyTahunAjaranFilter($qTotal, 'jadwal', $taId)->count();

        $pengumuman = Schema::hasTable('pengumuman')
            ? \App\Models\Pengumuman::latest()->take(3)->get()
            : collect();

        return view('guru.dasbor-guru', compact('guru', 'ta_aktif', 'jadwalHariIni', 'hariIni', 'totalJadwal', 'pengumuman'));
    }

    // ==========================================
    // 2. JADWAL MENGAJAR GURU
    // ==========================================
    public function jadwal()
    {
        $guru = $this->getAuthGuru();
        $ta_aktif = $this->getTahunAjaranAktif();
        $taId = $ta_aktif ? (int) $ta_aktif->id : null;

        $qJadwals = Jadwal::with('kelas')
            ->where('guru_id', $guru->id)
            ->orderByRaw("CASE hari WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 WHEN 'Sabtu' THEN 6 ELSE 7 END")
            ->orderBy('jam_mulai', 'asc');
        $jadwals = $this->applyTahunAjaranFilter($qJadwals, 'jadwal', $taId)->get();

        return view('guru.jadwal', compact('guru', 'jadwals', 'ta_aktif'));
    }

    // ==========================================
    // 3. MENU ABSENSI SISWA OLEH GURU
    // ==========================================
    public function absensi(Request $request)
    {
        $guru_id = auth()->id();
        $ta_aktif = $this->getTahunAjaranAktif();
        $taId = $ta_aktif ? (int) $ta_aktif->id : null;

        $qJadwals = Jadwal::where('guru_id', $guru_id)
            ->with(['kelas'])
            ->orderByRaw("CASE hari WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 WHEN 'Sabtu' THEN 6 ELSE 7 END")
            ->orderBy('jam_mulai');
        $jadwals = $this->applyTahunAjaranFilter($qJadwals, 'jadwal', $taId)->get();

        $tanggal = $request->query('tanggal', date('Y-m-d'));

        if ($request->has('jadwal_id') && $request->jadwal_id != null) {
            return redirect('guru/jadwal/' . $request->jadwal_id . '/absensi?mode=harian&tanggal=' . $tanggal);
        }

        return view('guru.absensi', compact('jadwals', 'tanggal', 'ta_aktif'));
    }

    public function storeAbsensi(Request $request, $jadwal_id)
    {
        $request->validate([
            'tanggal' => 'required|date',
            'status'  => 'required|array',
        ]);

        $guru = $this->getAuthGuru();
        $jadwalObj = $this->authorizeJadwalOwnership((int) $jadwal_id, (int) $guru->id);
        $taId = !empty($jadwalObj->tahun_ajaran_id)
            ? (int) $jadwalObj->tahun_ajaran_id
            : $this->getTahunAjaranAktifId();
        $hasTaCol = Schema::hasTable('absensi') && Schema::hasColumn('absensi', 'tahun_ajaran_id');

        foreach ($request->status as $user_id => $statusValue) {
            $keterangan = $request->keterangan[$user_id] ?? null;

            $keys = [
                'jadwal_id' => $jadwalObj->id,
                'user_id'   => $user_id,
                'tanggal'   => $request->tanggal,
            ];
            if ($hasTaCol && $taId !== null) {
                $keys['tahun_ajaran_id'] = $taId;
            }

            Absensi::updateOrCreate(
                $keys,
                [
                    'status'     => $statusValue,
                    'keterangan' => $keterangan,
                ]
            );
        }

        return redirect()->back()->with('success', 'Data absensi kelas berhasil disimpan!');
    }

    // ==========================================
    // 4. MENU MATERI & TUGAS & PENILAIAN
    // ==========================================
    public function materiTugas(Request $request)
    {
        $guru = $this->getAuthGuru();
        $ta_aktif = $this->getTahunAjaranAktif();
        $taId = $ta_aktif ? (int) $ta_aktif->id : null;

        $qJadwals = Jadwal::with('kelas')
            ->where('guru_id', $guru->id)
            ->orderByRaw("CASE hari WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 WHEN 'Sabtu' THEN 6 ELSE 7 END")
            ->orderBy('jam_mulai');
        $jadwals = $this->applyTahunAjaranFilter($qJadwals, 'jadwal', $taId)->get();

        $jadwal_id = $request->query('jadwal_id');
        $jadwalPilih = null;
        $relatedJadwalIds = [];
        $materiList = collect();
        $tugasList = collect();
        $nilais = [];
        $k13PengetahuanList = collect();
        $k13KeterampilanList = collect();

        if ($jadwal_id) {
            $jadwalPilih = Jadwal::with('kelas')->where('guru_id', $guru->id)->findOrFail($jadwal_id);
            $taJadwalId = !empty($jadwalPilih->tahun_ajaran_id) ? (int) $jadwalPilih->tahun_ajaran_id : $taId;
            $relatedJadwalIds = $this->getRelatedJadwalIds($jadwalPilih);

            if (Schema::hasTable('materi')) {
                $qMateri = Materi::where('jadwal_id', $jadwal_id)->latest();
                $materiList = $this->applyTahunAjaranFilter($qMateri, 'materi', $taJadwalId)->get();
            }
            if (Schema::hasTable('tugas')) {
                $qTugas = Tugas::where('jadwal_id', $jadwal_id)->latest();
                $tugasList = $this->applyTahunAjaranFilter($qTugas, 'tugas', $taJadwalId)->get();
            }

            $namaKelas = $jadwalPilih->kelas ? $jadwalPilih->kelas->nama_kelas : '';
            $siswaList = $this->getSiswaByKelas($namaKelas, $taJadwalId);

            if (Schema::hasTable('nilai')) {
                $qNilai = DB::table('nilai')->whereIn('user_id', $siswaList->pluck('id'));
                $nilais = $this->applyTahunAjaranFilter($qNilai, 'nilai', $taJadwalId)->get()->keyBy('user_id');
            }

            if (Schema::hasTable('penilaian_k13')) {
                $qK13P = DB::table('penilaian_k13')
                    ->whereIn('jadwal_id', $relatedJadwalIds)
                    ->where('jenis', 'pengetahuan')
                    ->orderByDesc('updated_at')
                    ->orderByDesc('id');
                $k13PengetahuanList = $this->applyTahunAjaranFilter($qK13P, 'penilaian_k13', $taJadwalId)->get();

                $qK13K = DB::table('penilaian_k13')
                    ->whereIn('jadwal_id', $relatedJadwalIds)
                    ->where('jenis', 'keterampilan')
                    ->orderByDesc('updated_at')
                    ->orderByDesc('id');
                $k13KeterampilanList = $this->applyTahunAjaranFilter($qK13K, 'penilaian_k13', $taJadwalId)->get();
            }
        }

        return view('guru.materi-tugas', compact('guru', 'ta_aktif', 'jadwals', 'jadwalPilih', 'relatedJadwalIds', 'materiList', 'tugasList', 'nilais', 'k13PengetahuanList', 'k13KeterampilanList'));
    }

    public function storeMateriMulti(Request $request)
    {
        $request->validate([
            'jadwal_ids'  => 'required|array',
            'judul'       => 'required|string|max:255',
            'file_materi' => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,pdf,doc,docx,xls,xlsx,ppt,pptx,zip,txt|max:10240',
        ]);

        $guru = $this->getAuthGuru();
        $validJadwals = Jadwal::where('guru_id', $guru->id)
            ->whereIn('id', $request->jadwal_ids)
            ->get()
            ->keyBy('id');

        if ($validJadwals->isEmpty()) {
            abort(403, 'Anda tidak memiliki akses ke jadwal kelas yang dipilih.');
        }

        $filePath = null;
        if ($request->hasFile('file_materi')) {
            $filePath = $request->file('file_materi')->store('materi', 'public');
        }

        $hasTaCol = Schema::hasTable('materi') && Schema::hasColumn('materi', 'tahun_ajaran_id');
        $defaultTaId = $this->getTahunAjaranAktifId();

        foreach ($validJadwals as $jid => $jadwalObj) {
            $payload = [
                'jadwal_id' => $jid,
                'judul'     => $request->judul,
                'deskripsi' => $request->deskripsi,
                'file_path' => $filePath,
            ];

            if ($hasTaCol) {
                $payload['tahun_ajaran_id'] = !empty($jadwalObj->tahun_ajaran_id)
                    ? (int) $jadwalObj->tahun_ajaran_id
                    : $defaultTaId;
            }

            Materi::create($payload);
        }

        return redirect()->back()->with('success', 'Materi berhasil dibagikan ke kelas yang dipilih!');
    }

    public function storeTugasMulti(Request $request)
    {
        $request->validate([
            'jadwal_ids'    => 'required|array',
            'judul'         => 'required|string|max:255',
            'waktu_mulai'   => 'required|date',
            'tenggat_waktu' => 'required|date|after:waktu_mulai',
            'file_tugas'    => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,pdf,doc,docx,xls,xlsx,ppt,pptx,zip,txt|max:10240',
        ]);

        $guru = $this->getAuthGuru();
        $validJadwals = Jadwal::where('guru_id', $guru->id)
            ->whereIn('id', $request->jadwal_ids)
            ->get()
            ->keyBy('id');

        if ($validJadwals->isEmpty()) {
            abort(403, 'Anda tidak memiliki akses ke jadwal kelas yang dipilih.');
        }

        $filePath = null;
        if ($request->hasFile('file_tugas')) {
            $filePath = $request->file('file_tugas')->store('tugas', 'public');
        }

        $hasTaCol = Schema::hasTable('tugas') && Schema::hasColumn('tugas', 'tahun_ajaran_id');
        $defaultTaId = $this->getTahunAjaranAktifId();

        foreach ($validJadwals as $jid => $jadwalObj) {
            $payload = [
                'jadwal_id'     => $jid,
                'judul'         => $request->judul,
                'deskripsi'     => $request->deskripsi,
                'waktu_mulai'   => $request->waktu_mulai,
                'tenggat_waktu' => $request->tenggat_waktu,
                'file_tugas'    => $filePath,
            ];

            if ($hasTaCol) {
                $payload['tahun_ajaran_id'] = !empty($jadwalObj->tahun_ajaran_id)
                    ? (int) $jadwalObj->tahun_ajaran_id
                    : $defaultTaId;
            }

            Tugas::create($payload);
        }

        return redirect()->back()->with('success', 'Tugas berhasil didistribusikan ke kelas yang dipilih!');
    }

    // ==========================================
    // 5. MENU BUKU NILAI (E-RAPOR)
    // ==========================================
    public function bukuNilai(Request $request)
    {
        $guru = $this->getAuthGuru();
        $ta_aktif = $this->getTahunAjaranAktif();
        $taId = $ta_aktif ? (int) $ta_aktif->id : null;

        $qJadwals = Jadwal::with('kelas')
            ->where('guru_id', $guru->id)
            ->orderByRaw("CASE hari WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 WHEN 'Sabtu' THEN 6 ELSE 7 END");
        $jadwals = $this->applyTahunAjaranFilter($qJadwals, 'jadwal', $taId)->get();

        $jadwal_id = $request->query('jadwal_id');
        $jadwalPilih = null;
        $siswaList = collect();

        if ($jadwal_id) {
            $jadwalPilih = Jadwal::with('kelas')->where('guru_id', $guru->id)->findOrFail($jadwal_id);
            $taJadwalId = !empty($jadwalPilih->tahun_ajaran_id) ? (int) $jadwalPilih->tahun_ajaran_id : $taId;
            $namaKelas = $jadwalPilih->kelas ? $jadwalPilih->kelas->nama_kelas : '';

            $siswaList = $this->getSiswaByKelas($namaKelas, $taJadwalId)
                ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
                ->values();
        }

        return view('guru.buku-nilai', compact('guru', 'ta_aktif', 'jadwals', 'jadwalPilih', 'siswaList'));
    }

    // ==========================================
    // 6. MENU DATA SISWA DIAJAR
    // ==========================================
    public function siswa(Request $request)
    {
        $guru = $this->getAuthGuru();
        $ta_aktif = $this->getTahunAjaranAktif();
        $taId = $ta_aktif ? (int) $ta_aktif->id : null;

        $qKelas = Jadwal::where('guru_id', $guru->id)->with('kelas');
        $kelasDiajar = $this->applyTahunAjaranFilter($qKelas, 'jadwal', $taId)
            ->get()
            ->pluck('kelas.nama_kelas')
            ->map(fn ($k) => $this->normalizeKelas((string) $k))
            ->unique()
            ->filter()
            ->values();

        $targetKelasList = $kelasDiajar->all();
        if ($request->filled('kelas')) {
            $filterKelas = $this->normalizeKelas((string) $request->kelas);
            $targetKelasList = in_array($filterKelas, $targetKelasList, true) ? [$filterKelas] : [];
        }

        $siswas = $this->getSiswaByKelas($targetKelasList, $taId);

        $nilais = [];
        if (Schema::hasTable('nilai')) {
            $qNilai = DB::table('nilai')->whereIn('user_id', $siswas->pluck('id'));
            $nilais = $this->applyTahunAjaranFilter($qNilai, 'nilai', $taId)->get()->keyBy('user_id');
        }

        return view('guru.siswa', compact('guru', 'ta_aktif', 'siswas', 'kelasDiajar', 'nilais'));
    }

    // ==========================================
    // SIMPAN DATA NILAI & CATATAN PERILAKU
    // ==========================================
    public function simpanNilai(Request $request)
    {
        $nilaiInput   = $request->input('nilai', []);
        $catatanInput = $request->input('catatan', []);
        $defaultIds   = array_unique(array_merge(array_keys($catatanInput), array_keys($nilaiInput)));
        $submittedIds = $request->has('catatan_submitted')
            ? array_keys($request->input('catatan_submitted', []))
            : $defaultIds;
        $taId         = $this->getTahunAjaranAktifId();

        $tableNilai = Schema::hasTable('nilais') ? 'nilais' : 'nilai';
        if (!Schema::hasTable($tableNilai)) {
            return back()->with('error', 'Tabel nilai tidak ditemukan.');
        }

        $hasTaCol       = Schema::hasColumn($tableNilai, 'tahun_ajaran_id');
        $hasUserIdCol   = Schema::hasColumn($tableNilai, 'user_id');
        $hasSiswaIdCol  = Schema::hasColumn($tableNilai, 'siswa_id');
        $hasTugasCol    = Schema::hasColumn($tableNilai, 'nilai_tugas');
        $hasUpdatedCol  = Schema::hasColumn($tableNilai, 'updated_at');
        $hasCreatedCol  = Schema::hasColumn($tableNilai, 'created_at');

        $catatanCols = array_values(array_filter(
            ['catatan_perilaku', 'catatan', 'catatan_guru'],
            fn ($col) => Schema::hasColumn($tableNilai, $col)
        ));

        $userTable = $this->getUserTable();

        foreach ($submittedIds as $userId) {
            $uid = (int) $userId;
            if ($uid <= 0) {
                continue;
            }

            $siswaUser = DB::table($userTable)->where('id', $uid)->first();
            $siswaRefId = (int) ($siswaUser->siswa_id ?? 0);

            $rawCatatan = $catatanInput[$userId] ?? null;
            $cleanLines = [];
            if ($rawCatatan !== null && trim((string) $rawCatatan) !== '') {
                foreach (preg_split('/\r\n|\r|\n/', (string) $rawCatatan) as $line) {
                    $t = trim($line);
                    if ($t !== '') {
                        $cleanLines[] = $t;
                    }
                }
            }
            $finalCatatan = !empty($cleanLines) ? implode("\n", array_values(array_unique($cleanLines))) : null;

            $findQuery = DB::table($tableNilai)->where(function ($q) use ($uid, $siswaRefId, $hasUserIdCol, $hasSiswaIdCol) {
                if ($hasUserIdCol) {
                    $q->orWhere('user_id', $uid);
                }
                if ($hasSiswaIdCol) {
                    $q->orWhere('siswa_id', $uid);
                    if ($siswaRefId > 0) {
                        $q->orWhere('siswa_id', $siswaRefId);
                    }
                }
            });

            if ($hasTaCol && $taId !== null) {
                $findQuery->where('tahun_ajaran_id', $taId);
            }

            $existingRows = $findQuery->orderByDesc('id')->get();

            if ($existingRows->isNotEmpty()) {
                if (!empty($catatanCols)) {
                    $clearPayload = [];
                    foreach ($catatanCols as $cCol) {
                        $clearPayload[$cCol] = null;
                    }
                    if ($hasUpdatedCol) {
                        $clearPayload['updated_at'] = now();
                    }

                    DB::table($tableNilai)
                        ->whereIn('id', $existingRows->pluck('id'))
                        ->update($clearPayload);
                }

                $latestId = $existingRows->first()->id;
                $updatePayload = [];
                foreach ($catatanCols as $cCol) {
                    $updatePayload[$cCol] = $finalCatatan;
                }
                if ($hasTugasCol && array_key_exists($userId, $nilaiInput) && $nilaiInput[$userId] !== null && $nilaiInput[$userId] !== '') {
                    $updatePayload['nilai_tugas'] = $nilaiInput[$userId];
                }
                if ($hasUpdatedCol) {
                    $updatePayload['updated_at'] = now();
                }

                if (!empty($updatePayload)) {
                    DB::table($tableNilai)
                        ->where('id', $latestId)
                        ->update($updatePayload);
                }
            } else {
                $insertPayload = [];
                if ($hasTaCol && $taId !== null) {
                    $insertPayload['tahun_ajaran_id'] = $taId;
                }
                if ($hasUserIdCol) {
                    $insertPayload['user_id'] = $uid;
                }
                if ($hasSiswaIdCol) {
                    $insertPayload['siswa_id'] = $siswaRefId > 0 ? $siswaRefId : $uid;
                }
                foreach ($catatanCols as $cCol) {
                    $insertPayload[$cCol] = $finalCatatan;
                }
                if ($hasTugasCol && array_key_exists($userId, $nilaiInput) && $nilaiInput[$userId] !== null && $nilaiInput[$userId] !== '') {
                    $insertPayload['nilai_tugas'] = $nilaiInput[$userId];
                }
                if ($hasCreatedCol) {
                    $insertPayload['created_at'] = now();
                }
                if ($hasUpdatedCol) {
                    $insertPayload['updated_at'] = now();
                }

                DB::table($tableNilai)->insert($insertPayload);
            }
        }

        return back()->with('success', 'Data Nilai & Catatan Perilaku berhasil disimpan!');
    }

    public function simpanNilaiMulti(Request $request)
    {
        return $this->simpanNilai($request);
    }

    // ==========================================
    // 7. PENGATURAN AKUN GURU
    // ==========================================
    public function pengaturanAkun()
    {
        $guru = $this->getAuthGuru();
        return view('guru.pengaturan', compact('guru'));
    }

    public function updateAkun(Request $request)
    {
        $guru = $this->getAuthGuru();
        $userTable = $this->getUserTable();
        $namaLama = trim((string) $guru->name);

        $request->validate([
            'name'               => 'required|string|max:255',
            'username'           => ['required', 'string', 'max:255', Rule::unique($userTable, 'username')->ignore($guru->id)],
            'email'              => ['nullable', 'email', 'max:255', Rule::unique($userTable, 'email')->ignore($guru->id)],
            'foto'               => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'password'           => 'nullable|string|min:6|confirmed',
            'riwayat_pendidikan' => 'nullable|string|max:255',
        ], [
            'name.required'      => 'Nama lengkap wajib diisi.',
            'username.required'  => 'NIP / Username wajib diisi.',
            'username.unique'    => 'NIP / Username sudah digunakan akun lain.',
            'email.email'        => 'Format alamat email tidak valid.',
            'email.unique'       => 'Alamat email sudah digunakan akun lain.',
            'foto.image'         => 'File yang diunggah harus berupa gambar.',
            'foto.mimes'         => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'foto.max'           => 'Ukuran foto profil maksimal 2MB.',
            'password.min'       => 'Kata sandi baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        if ($request->hasFile('foto')) {
            if (!empty($guru->foto)) {
                $oldPath = ltrim(preg_replace('#^storage/#', '', (string) $guru->foto), '/');
                if ($oldPath !== '' && Storage::disk('public')->exists($oldPath)) {
                    Storage::disk('public')->delete($oldPath);
                }
            }
            $guru->foto = $request->file('foto')->store('profil_guru', 'public');
        } elseif ($request->boolean('hapus_foto')) {
            if (!empty($guru->foto)) {
                $oldPath = ltrim(preg_replace('#^storage/#', '', (string) $guru->foto), '/');
                if ($oldPath !== '' && Storage::disk('public')->exists($oldPath)) {
                    Storage::disk('public')->delete($oldPath);
                }
            }
            $guru->foto = null;
        }

        if ($request->filled('password')) {
            $guru->password = Hash::make($request->password);
        }

        $guru->name = trim((string) $request->name);
        $guru->username = trim((string) $request->username);
        $guru->email = $request->filled('email') ? trim((string) $request->email) : $guru->email;
        $guru->riwayat_pendidikan = $request->riwayat_pendidikan;
        $guru->save();

        // Sinkronkan nama wali kelas pada tabel kelas jika nama guru berubah
        if ($namaLama !== '' && $namaLama !== $guru->name && Schema::hasTable('kelas') && Schema::hasColumn('kelas', 'wali_kelas')) {
            DB::table('kelas')
                ->where('wali_kelas', $namaLama)
                ->update(['wali_kelas' => $guru->name]);
        }

        // Sinkronkan profil & foto ke tabel master gurus / guru apabila tersedia
        foreach (['gurus', 'guru'] as $tblGuru) {
            if (!Schema::hasTable($tblGuru)) {
                continue;
            }

            $qMaster = DB::table($tblGuru)->where(function ($q) use ($guru, $tblGuru) {
                if (Schema::hasColumn($tblGuru, 'user_id')) {
                    $q->orWhere('user_id', $guru->id);
                }
                if (Schema::hasColumn($tblGuru, 'username') && !empty($guru->username)) {
                    $q->orWhere('username', $guru->username);
                }
                if (Schema::hasColumn($tblGuru, 'nip') && !empty($guru->username)) {
                    $q->orWhere('nip', $guru->username);
                }
                if (Schema::hasColumn($tblGuru, 'nuptk') && !empty($guru->username)) {
                    $q->orWhere('nuptk', $guru->username);
                }
            });

            if (Schema::hasColumn($tblGuru, 'foto')) {
                foreach ((clone $qMaster)->get() as $row) {
                    if (!empty($row->foto) && $row->foto !== $guru->foto) {
                        $oldRowPath = ltrim(preg_replace('#^storage/#', '', (string) $row->foto), '/');
                        if ($oldRowPath !== '' && Storage::disk('public')->exists($oldRowPath)) {
                            Storage::disk('public')->delete($oldRowPath);
                        }
                    }
                }
            }

            $syncPayload = [];
            if (Schema::hasColumn($tblGuru, 'nama'))               $syncPayload['nama'] = $guru->name;
            if (Schema::hasColumn($tblGuru, 'name'))               $syncPayload['name'] = $guru->name;
            if (Schema::hasColumn($tblGuru, 'nama_guru'))          $syncPayload['nama_guru'] = $guru->name;
            if (Schema::hasColumn($tblGuru, 'username'))           $syncPayload['username'] = $guru->username;
            if (Schema::hasColumn($tblGuru, 'nip'))                $syncPayload['nip'] = $guru->username;
            if (Schema::hasColumn($tblGuru, 'nuptk'))              $syncPayload['nuptk'] = $guru->username;
            if (Schema::hasColumn($tblGuru, 'email'))              $syncPayload['email'] = $guru->email;
            if (Schema::hasColumn($tblGuru, 'riwayat_pendidikan')) $syncPayload['riwayat_pendidikan'] = $guru->riwayat_pendidikan;
            if (Schema::hasColumn($tblGuru, 'pendidikan'))         $syncPayload['pendidikan'] = $guru->riwayat_pendidikan;
            if (Schema::hasColumn($tblGuru, 'foto'))               $syncPayload['foto'] = $guru->foto;
            if (Schema::hasColumn($tblGuru, 'updated_at'))         $syncPayload['updated_at'] = now();

            if (!empty($syncPayload)) {
                $qMaster->update($syncPayload);
            }
        }

        return back()->with('success', 'Pengaturan akun guru berhasil diperbarui & disinkronkan!');
    }

    // ==========================================
    // 8. EKSPOR DATA SISWA (EXCEL/CSV)
    // ==========================================
    public function exportSiswa(Request $request)
    {
        $guru = $this->getAuthGuru();
        $taId = $this->getTahunAjaranAktifId();

        $qKelas = Jadwal::where('guru_id', $guru->id)->with('kelas');
        $kelasDiajar = $this->applyTahunAjaranFilter($qKelas, 'jadwal', $taId)
            ->get()
            ->pluck('kelas.nama_kelas')
            ->map(fn ($k) => $this->normalizeKelas((string) $k))
            ->unique()
            ->filter()
            ->values();

        $targetKelasList = $kelasDiajar->all();
        if ($request->filled('kelas')) {
            $filterKelas = $this->normalizeKelas((string) $request->kelas);
            $targetKelasList = in_array($filterKelas, $targetKelasList, true) ? [$filterKelas] : [];
        }

        $siswas = $this->getSiswaByKelas($targetKelasList, $taId);

        $fileName = 'Data_Siswa_' . ($request->kelas ? $this->normalizeKelas((string) $request->kelas) : 'Semua_Kelas') . '_' . date('Y-m-d') . '.csv';

        $headers = [
            "Content-type"        => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename=$fileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0",
        ];

        $columns = ['No', 'Nomor Induk / Username', 'Nama Siswa', 'Kelas', 'Status'];

        $callback = function () use ($siswas, $columns) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($file, $columns);

            foreach ($siswas as $index => $siswa) {
                fputcsv($file, [
                    $index + 1,
                    $siswa->username,
                    strtoupper((string) $siswa->name),
                    'Kelas ' . ($siswa->kelas ?? '-'),
                    'AKTIF',
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    // ==========================================
    // 9. UPDATE & DELETE MATERI / TUGAS
    // ==========================================
    public function updateMateri(Request $request, $id)
    {
        $request->validate([
            'judul'       => 'required|string|max:255',
            'deskripsi'   => 'nullable|string',
            'file_materi' => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,pdf,doc,docx,xls,xlsx,ppt,pptx,zip,txt|max:10240',
        ]);

        $guru = $this->getAuthGuru();
        $materi = Materi::findOrFail($id);
        $this->authorizeJadwalOwnership((int) $materi->jadwal_id, (int) $guru->id);

        $materi->judul = $request->judul;
        $materi->deskripsi = $request->deskripsi;

        if ($request->hasFile('file_materi')) {
            if ($materi->file_path && Storage::disk('public')->exists($materi->file_path)) {
                Storage::disk('public')->delete($materi->file_path);
            }
            $materi->file_path = $request->file('file_materi')->store('materi', 'public');
        }

        $materi->save();
        return redirect()->back()->with('success', 'Materi berhasil diperbarui!');
    }

    public function destroyMateri($id)
    {
        $guru = $this->getAuthGuru();
        $materi = Materi::findOrFail($id);
        $this->authorizeJadwalOwnership((int) $materi->jadwal_id, (int) $guru->id);

        if ($materi->file_path && Storage::disk('public')->exists($materi->file_path)) {
            Storage::disk('public')->delete($materi->file_path);
        }
        $materi->delete();
        return redirect()->back()->with('success', 'Materi berhasil dihapus!');
    }

    public function updateTugas(Request $request, $id)
    {
        $request->validate([
            'judul'         => 'required|string|max:255',
            'deskripsi'     => 'required|string',
            'waktu_mulai'   => 'required|date',
            'tenggat_waktu' => 'required|date|after:waktu_mulai',
            'file_tugas'    => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,pdf,doc,docx,xls,xlsx,ppt,pptx,zip,txt|max:10240',
        ]);

        $guru = $this->getAuthGuru();
        $tugas = Tugas::findOrFail($id);
        $this->authorizeJadwalOwnership((int) $tugas->jadwal_id, (int) $guru->id);

        $tugas->judul = $request->judul;
        $tugas->deskripsi = $request->deskripsi;
        $tugas->waktu_mulai = $request->waktu_mulai;
        $tugas->tenggat_waktu = $request->tenggat_waktu;

        if ($request->hasFile('file_tugas')) {
            if ($tugas->file_tugas && Storage::disk('public')->exists($tugas->file_tugas)) {
                Storage::disk('public')->delete($tugas->file_tugas);
            }
            $tugas->file_tugas = $request->file('file_tugas')->store('tugas', 'public');
        }

        $tugas->save();
        return redirect()->back()->with('success', 'Tugas berhasil diperbarui!');
    }

    public function destroyTugas($id)
    {
        $guru = $this->getAuthGuru();
        $tugas = Tugas::findOrFail($id);
        $this->authorizeJadwalOwnership((int) $tugas->jadwal_id, (int) $guru->id);

        if ($tugas->file_tugas && Storage::disk('public')->exists($tugas->file_tugas)) {
            Storage::disk('public')->delete($tugas->file_tugas);
        }
        $tugas->delete();
        return redirect()->back()->with('success', 'Tugas berhasil dihapus!');
    }
}