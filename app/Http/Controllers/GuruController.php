<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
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
    private function getTahunAjaranAktif()
    {
        return TahunAjaran::where('is_active', true)->first();
    }

    // ==========================================
    // 1. DASBOR GURU
    // ==========================================
    public function dashboard()
    {
        $guru = auth()->user(); 
        $ta_aktif = $this->getTahunAjaranAktif(); 
        
        Carbon::setLocale('id'); 
        $hariIni = Carbon::now()->translatedFormat('l'); 
        
        $jadwalHariIni = Jadwal::with('kelas') 
            ->where('guru_id', $guru->id)
            ->where('hari', $hariIni)
            ->orderBy('jam_mulai', 'asc')
            ->get();

        $totalJadwal = Jadwal::where('guru_id', $guru->id)->count(); 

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
        $guru = auth()->user();
        $ta_aktif = $this->getTahunAjaranAktif();

        $jadwals = Jadwal::with('kelas')
            ->where('guru_id', $guru->id)
            ->orderByRaw("FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu')")
            ->orderBy('jam_mulai', 'asc')
            ->get();

        return view('guru.jadwal', compact('guru', 'jadwals', 'ta_aktif'));
    }

    // ==========================================
    // 3. MENU ABSENSI SISWA OLEH GURU
    // ==========================================
    public function absensi(Request $request)
    {
        $guru_id = auth()->user()->id;
        
        $jadwals = Jadwal::where('guru_id', $guru_id)
            ->with(['kelas']) 
            ->orderByRaw("FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu')")
            ->orderBy('jam_mulai')
            ->get();
            
        $tanggal = $request->query('tanggal', date('Y-m-d'));

        if ($request->has('jadwal_id') && $request->jadwal_id != null) {
            return redirect('guru/jadwal/' . $request->jadwal_id . '/absensi?mode=harian&tanggal=' . $tanggal);
        }

        return view('guru.absensi', compact('jadwals', 'tanggal'));
    }

    public function storeAbsensi(Request $request, $jadwal_id)
    {
        $request->validate([
            'tanggal' => 'required|date',
            'status' => 'required|array',
        ]);

        foreach ($request->status as $user_id => $statusValue) {
            $keterangan = $request->keterangan[$user_id] ?? null;

            Absensi::updateOrCreate(
                [
                    'jadwal_id' => $jadwal_id,
                    'user_id'   => $user_id,
                    'tanggal'   => $request->tanggal,
                ],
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
        $guru = auth()->user();
        $ta_aktif = $this->getTahunAjaranAktif();
        
        $jadwals = Jadwal::with('kelas')
            ->where('guru_id', $guru->id)
            ->orderByRaw("FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu')")
            ->orderBy('jam_mulai')
            ->get();
        
        $jadwal_id = $request->query('jadwal_id');
        $jadwalPilih = null;
        $materiList = collect();
        $tugasList = collect();
        $nilais = [];
        $k13PengetahuanList = collect();
        $k13KeterampilanList = collect();

        if ($jadwal_id) {
            $jadwalPilih = Jadwal::with('kelas')->where('guru_id', $guru->id)->findOrFail($jadwal_id);
            
            if (Schema::hasTable('materi')) {
                $materiList = Materi::where('jadwal_id', $jadwal_id)->latest()->get();
            }
            if (Schema::hasTable('tugas')) {
                $tugasList = Tugas::where('jadwal_id', $jadwal_id)->latest()->get();
            }

            $namaKelas = $jadwalPilih->kelas ? $jadwalPilih->kelas->nama_kelas : '';
            $siswaList = User::where('role', 'ortu')
                             ->whereRaw('LOWER(kelas) = ?', [strtolower(trim($namaKelas))])
                             ->get();

            if (Schema::hasTable('nilai')) {
                $nilais = DB::table('nilai')
                    ->whereIn('user_id', $siswaList->pluck('id'))
                    ->get()
                    ->keyBy('user_id');
            }

            // TAMBAHAN: Ambil data nilai K13 agar tersinkronisasi saat halaman dimuat ulang
            if (Schema::hasTable('penilaian_k13')) {
                $k13PengetahuanList = DB::table('penilaian_k13')
                    ->where('jadwal_id', $jadwal_id)
                    ->where('jenis', 'pengetahuan')
                    ->get();

                $k13KeterampilanList = DB::table('penilaian_k13')
                    ->where('jadwal_id', $jadwal_id)
                    ->where('jenis', 'keterampilan')
                    ->get();
            }
        }

        return view('guru.materi-tugas', compact('guru', 'ta_aktif', 'jadwals', 'jadwalPilih', 'materiList', 'tugasList', 'nilais', 'k13PengetahuanList', 'k13KeterampilanList'));
    }

    public function storeMateriMulti(Request $request)
    {
        $request->validate([
            'jadwal_ids'  => 'required|array',
            'judul'       => 'required|string|max:255',
            'file_materi' => 'nullable|file|max:10240',
        ]);

        $filePath = null;
        if ($request->hasFile('file_materi')) {
            $filePath = $request->file('file_materi')->store('materi', 'public');
        }

        foreach ($request->jadwal_ids as $jid) {
            Materi::create([
                'jadwal_id' => $jid,
                'judul'     => $request->judul,
                'deskripsi' => $request->deskripsi,
                'file_path' => $filePath,
            ]);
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
            'file_tugas'    => 'nullable|file|max:10240',
        ]);

        $filePath = null;
        if ($request->hasFile('file_tugas')) {
            $filePath = $request->file('file_tugas')->store('tugas', 'public');
        }

        foreach ($request->jadwal_ids as $jid) {
            Tugas::create([
                'jadwal_id'     => $jid,
                'judul'         => $request->judul,
                'deskripsi'     => $request->deskripsi,
                'waktu_mulai'   => $request->waktu_mulai,
                'tenggat_waktu' => $request->tenggat_waktu,
                'file_tugas'    => $filePath,
            ]);
        }
        return redirect()->back()->with('success', 'Tugas berhasil didistribusikan ke kelas yang dipilih!');
    }

    // ==========================================
    // 5. MENU BUKU NILAI (E-RAPOR)
    // ==========================================
    public function bukuNilai(Request $request)
    {
        $guru = auth()->user();
        $ta_aktif = $this->getTahunAjaranAktif();
        
        $jadwals = Jadwal::with('kelas')
            ->where('guru_id', $guru->id)
            ->orderByRaw("FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu')")
            ->get();
        
        $jadwal_id = $request->query('jadwal_id');
        $jadwalPilih = null;
        $siswaList = collect();
        
        if ($jadwal_id) {
            $jadwalPilih = Jadwal::with('kelas')->findOrFail($jadwal_id);
            $namaKelas = $jadwalPilih->kelas ? $jadwalPilih->kelas->nama_kelas : '';
            
            $siswaList = User::where('role', 'ortu')
                             ->whereRaw('LOWER(kelas) = ?', [strtolower(trim($namaKelas))])
                             ->orderBy('name', 'asc')
                             ->get();
        }

        return view('guru.buku-nilai', compact('guru', 'ta_aktif', 'jadwals', 'jadwalPilih', 'siswaList'));
    }

    // ==========================================
    // 6. MENU DATA SISWA DIAJAR
    // ==========================================
    public function siswa(Request $request)
    {
        $guru = auth()->user();
        $ta_aktif = $this->getTahunAjaranAktif();
        
        $kelasDiajar = Jadwal::where('guru_id', $guru->id)
            ->with('kelas')
            ->get()
            ->pluck('kelas.nama_kelas')
            ->unique()
            ->filter();

        $query = User::where('role', 'ortu')->whereIn('kelas', $kelasDiajar);

        if ($request->has('kelas') && $request->kelas != '') {
            $query->where('kelas', $request->kelas);
        }

        $siswas = $query->orderBy('kelas')->orderBy('name')->get();

        $nilais = [];
        if (Schema::hasTable('nilai')) {
            $nilais = DB::table('nilai')->whereIn('user_id', $siswas->pluck('id'))->get()->keyBy('user_id');
        }

        return view('guru.siswa', compact('guru', 'ta_aktif', 'siswas', 'kelasDiajar', 'nilais'));
    }

    // ==========================================
    // SIMPAN DATA NILAI & CATATAN PERILAKU
    // ==========================================
    public function simpanNilai(Request $request, $jadwalId)
    {
        $penilaianData = $request->input('penilaian', []);

        foreach ($penilaianData as $data) {
            $userId = $data['user_id'] ?? null;
            $siswaId = $data['siswa_id'] ?? null;
            $namaSiswa = $data['nama_siswa'] ?? null;

            if (!$userId && !$siswaId) continue;

            // 1. Simpan Penilaian Pengetahuan (KI-3)
            if (isset($data['pengetahuan'])) {
                $p = $data['pengetahuan'];
                $nas = $p['nas'] ?? null;
                $deskripsiP = $p['deskripsi'] ?? null;
                
                $rincianKdP = [
                    'nph' => $p['nph'] ?? null,
                    'npts' => $p['npts'] ?? null,
                    'npas' => $p['npas'] ?? null,
                    'kd' => $p['kd'] ?? []
                ];

                DB::table('penilaian_k13')->updateOrInsert(
                    [
                        'jadwal_id' => $jadwalId,
                        'user_id' => $userId,
                        'jenis' => 'pengetahuan',
                    ],
                    [
                        'siswa_id' => $siswaId,
                        'nama_siswa' => $namaSiswa,
                        'nilai_akhir' => ($nas !== '' && $nas !== null) ? $nas : null,
                        'rincian_kd' => json_encode($rincianKdP),
                        'deskripsi' => $deskripsiP,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }

            // 2. Simpan Penilaian Keterampilan (KI-4)
            if (isset($data['keterampilan'])) {
                $k = $data['keterampilan'];
                $nilaiRaporK = $k['nilai_rapor'] ?? null;
                $deskripsiK = $k['deskripsi'] ?? null;

                $rincianKdK = [
                    'opt1' => $k['opt1'] ?? null,
                    'opt2' => $k['opt2'] ?? null,
                    'opt3' => $k['opt3'] ?? null,
                    'kd' => $k['kd'] ?? []
                ];

                DB::table('penilaian_k13')->updateOrInsert(
                    [
                        'jadwal_id' => $jadwalId,
                        'user_id' => $userId,
                        'jenis' => 'keterampilan',
                    ],
                    [
                        'siswa_id' => $siswaId,
                        'nama_siswa' => $namaSiswa,
                        'nilai_akhir' => ($nilaiRaporK !== '' && $nilaiRaporK !== null) ? $nilaiRaporK : null,
                        'rincian_kd' => json_encode($rincianKdK),
                        'deskripsi' => $deskripsiK,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        }

        return redirect()->back()->with('success', 'Penilaian siswa berhasil disimpan dan terhubung ke portal orang tua serta admin.');
    }

    public function simpanNilaiMulti(Request $request)
    {
        $nilaiData = $request->nilai ?? [];
        $catatanData = $request->catatan ?? [];

        if (!Schema::hasTable('nilai')) {
            return back()->withErrors(['pesan' => 'Gagal menyimpan: Tabel "nilai" belum ada di database.']);
        }

        foreach ($nilaiData as $user_id => $nilai_tugas) {
            $catatan = $catatanData[$user_id] ?? null;

            if ($nilai_tugas === null && $catatan === null) {
                continue; 
            }

            DB::table('nilai')->updateOrInsert(
                ['user_id' => $user_id],
                [
                    'nilai_tugas'      => $nilai_tugas,
                    'catatan_perilaku' => $catatan,
                    'updated_at'       => now(),
                ]
            );
        }

        return back()->with('success', 'Data Nilai & Catatan Perilaku berhasil disimpan!');
    }

    // ==========================================
    // 7. PENGATURAN AKUN GURU
    // ==========================================
    public function pengaturanAkun()
    {
        $guru = auth()->user();
        return view('guru.pengaturan', compact('guru'));
    }

    public function updateAkun(Request $request)
    {
        $guru = auth()->user();
        
        $request->validate([
            'name'               => 'required|string|max:255',
            'username'           => 'required|string|max:255',
            'email'              => 'nullable|email|max:255',
            'foto'               => 'nullable|image|mimes:jpeg,png,jpg|max:2048', 
            'password'           => 'nullable|string|min:6|confirmed', 
            'riwayat_pendidikan' => 'nullable|string|max:255',
        ]);

        if ($request->hasFile('foto')) {
            if ($guru->foto && Storage::disk('public')->exists($guru->foto)) {
                Storage::disk('public')->delete($guru->foto);
            }
            $guru->foto = $request->file('foto')->store('profil', 'public');
        }

        if ($request->filled('password')) {
            $guru->password = Hash::make($request->password);
        }

        $guru->name = $request->name;
        $guru->username = $request->username;
        $guru->email = $request->email;
        $guru->riwayat_pendidikan = $request->riwayat_pendidikan;
        
        $guru->save();

        return back()->with('success', 'Pengaturan akun guru berhasil diperbarui!');
    }

    // ==========================================
    // 8. EKSPOR DATA SISWA (EXCEL/CSV)
    // ==========================================
    public function exportSiswa(Request $request)
    {
        $guru = auth()->user();
        
        $kelasDiajar = Jadwal::where('guru_id', $guru->id)
            ->with('kelas')
            ->get()
            ->pluck('kelas.nama_kelas')
            ->unique()
            ->filter();

        $query = User::where('role', 'ortu')->whereIn('kelas', $kelasDiajar);
        
        if ($request->has('kelas') && $request->kelas != '') {
            $query->where('kelas', $request->kelas);
        }

        $siswas = $query->orderBy('kelas')->orderBy('name')->get();

        $fileName = 'Data_Siswa_' . ($request->kelas ?? 'Semua_Kelas') . '_' . date('Y-m-d') . '.csv';

        $headers = array(
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$fileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        );

        $columns = ['No', 'Nomor Induk / Username', 'Nama Siswa', 'Kelas', 'Status Kehadiran'];

        $callback = function() use($siswas, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($siswas as $index => $siswa) {
                $row['No'] = $index + 1;
                $row['Nomor Induk / Username'] = $siswa->username;
                $row['Nama Siswa'] = strtoupper($siswa->name);
                $row['Kelas'] = 'Kelas ' . ($siswa->kelas ?? '-');
                $row['Status Kehadiran'] = 'AKTIF';

                fputcsv($file, array($row['No'], $row['Nomor Induk / Username'], $row['Nama Siswa'], $row['Kelas'], $row['Status Kehadiran']));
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
            'file_materi' => 'nullable|file|max:10240',
        ]);

        $materi = Materi::findOrFail($id);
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
        $materi = Materi::findOrFail($id);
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
            'file_tugas'    => 'nullable|file|max:10240',
        ]);

        $tugas = Tugas::findOrFail($id);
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
        $tugas = Tugas::findOrFail($id);
        if ($tugas->file_tugas && Storage::disk('public')->exists($tugas->file_tugas)) {
            Storage::disk('public')->delete($tugas->file_tugas);
        }
        $tugas->delete();
        return redirect()->back()->with('success', 'Tugas berhasil dihapus!');
    }
}