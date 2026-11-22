<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class AdminController extends Controller
{
    public function __construct()
    {
        if (\Illuminate\Support\Facades\Schema::hasTable('kunjungan')) {
            \App\Models\Kunjungan::firstOrCreate([
                'ip_address' => request()->ip(),
                'tanggal' => now()->toDateString()
            ]);
        }
    }

    private function getTahunAjaranAktif()
    {
        $ta = TahunAjaran::where('is_active', true)->first();
        if (!$ta) {
            $ta = TahunAjaran::create([
                'nama_tahun' => '2026/2027',
                'semester' => 'Ganjil',
                'is_active' => true
            ]);
        }
        return $ta;
    }

    public function dashboard()
    {
        $ta_aktif = $this->getTahunAjaranAktif();
        $total_guru = User::where('role', 'guru')->count();
        $total_siswa = User::where('role', 'ortu')->count();
        $total_kelas = \App\Models\Kelas::count();
        $pengumuman_terbaru = \Illuminate\Support\Facades\Schema::hasTable('pengumuman') ? \App\Models\Pengumuman::latest()->take(3)->get() : collect();
        $kunjungan = \Illuminate\Support\Facades\Schema::hasTable('kunjungan') ? \App\Models\Kunjungan::where('tanggal', now()->toDateString())->count() : 0; 
        $guru_terbaru = User::where('role', 'guru')->latest()->take(5)->get();
        $siswa_terbaru = User::where('role', 'ortu')->latest()->take(5)->get();

        return view('admin.dasbor-admin', compact('ta_aktif', 'total_guru', 'total_siswa', 'total_kelas', 'pengumuman_terbaru', 'kunjungan', 'guru_terbaru', 'siswa_terbaru'));
    }

    public function backupDatabase()
    {
        $data = [
            'user' => User::all(),
            'kelas' => \App\Models\Kelas::all(),
            'jadwal' => \App\Models\Jadwal::all(),
            'pengumuman' => \App\Models\Pengumuman::all(),
            'kunjungan_hari_ini' => \App\Models\Kunjungan::where('tanggal', now()->toDateString())->count()
        ];
        
        $fileName = 'Backup_SD_Gembala_Baik_1_' . date('Y-m-d_H-i') . '.json';
        return response(json_encode($data, JSON_PRETTY_PRINT), 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => 'attachment; filename="'.$fileName.'"',
        ]);
    }

    // ==========================================
    // DATA GURU
    // ==========================================
    public function indexGuru()
    {
        $gurus = User::where('role', 'guru')->get();
        return view('admin.data-guru', compact('gurus'));
    }

    public function storeGuru(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:50|unique:user,username',
            'email' => 'required|email|unique:user,email',
            'password' => 'required|string|min:6',
            'wali_kelas' => 'nullable|string|max:50',
            'mata_pelajaran' => 'nullable|string|max:100',
            'riwayat_pendidikan' => 'nullable|string',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $fotoPath = null;
        if ($request->hasFile('foto')) {
            $fotoPath = $request->file('foto')->store('profil_guru', 'public');
        }

        User::create([
            'name' => $request->name,
            'username' => $request->username,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'guru',
            'wali_kelas' => $request->wali_kelas,
            'mata_pelajaran' => $request->mata_pelajaran,
            'riwayat_pendidikan' => $request->riwayat_pendidikan,
            'foto' => $fotoPath,
        ]);

        return redirect()->back()->with('success', 'Data Guru beserta akun login berhasil ditambahkan!');
    }

    public function updateGuru(Request $request, $id)
    {
        $guru = User::findOrFail($id);
        $mapelLama = $guru->mata_pelajaran; 

        $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:50|unique:user,username,'.$id,
            'email' => 'required|email|unique:user,email,'.$id,
            'password' => 'nullable|string|min:6',
            'wali_kelas' => 'nullable|string|max:50',
            'mata_pelajaran' => 'nullable|string|max:100',
            'riwayat_pendidikan' => 'nullable|string',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $fotoPath = $guru->foto;
        if ($request->hasFile('foto')) {
            if ($fotoPath && Storage::disk('public')->exists($fotoPath)) {
                Storage::disk('public')->delete($fotoPath);
            }
            $fotoPath = $request->file('foto')->store('profil_guru', 'public');
        }

        $data = [
            'name' => $request->name,
            'username' => $request->username,
            'email' => $request->email,
            'wali_kelas' => $request->wali_kelas,
            'mata_pelajaran' => $request->mata_pelajaran,
            'riwayat_pendidikan' => $request->riwayat_pendidikan,
            'foto' => $fotoPath,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $guru->update($data);

        if ($request->mata_pelajaran !== $mapelLama && \Illuminate\Support\Facades\Schema::hasTable('jadwal')) {
            \App\Models\Jadwal::where('guru_id', $guru->id)->update(['mata_pelajaran' => $request->mata_pelajaran]);
        }

        return redirect()->back()->with('success', 'Profil dan akun Guru berhasil diperbarui!');
    }

    public function destroyGuru($id)
    {
        $guru = User::findOrFail($id);
        if ($guru->foto && Storage::disk('public')->exists($guru->foto)) {
            Storage::disk('public')->delete($guru->foto);
        }
        
        if (\Illuminate\Support\Facades\Schema::hasTable('jadwal')) {
            \App\Models\Jadwal::where('guru_id', $guru->id)->delete();
        }

        $guru->delete();
        return redirect()->back()->with('success', 'Data Guru dan jadwal terkait berhasil dihapus permanen!');
    }

    public function cetakGuru(Request $request)
    {
        $format = $request->query('format', 'print');
        $gurus = User::where('role', 'guru')->get();

        if ($format === 'excel') {
            $fileName = "Data_Guru_" . date('Y-m-d') . ".csv";
            $headers = [
                "Content-type"        => "text/csv",
                "Content-Disposition" => "attachment; filename=$fileName",
                "Pragma"              => "no-cache",
                "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
                "Expires"             => "0"
            ];
            $columns = ['No', 'Nama Lengkap', 'NUPTK/Username', 'Mata Pelajaran', 'Wali Kelas', 'Pendidikan'];
            $callback = function() use($gurus, $columns) {
                $file = fopen('php://output', 'w');
                fputcsv($file, $columns);
                foreach ($gurus as $index => $guru) {
                    fputcsv($file, [
                        $index + 1, $guru->name, $guru->username, 
                        $guru->mata_pelajaran ?? '-', $guru->wali_kelas ?? '-', $guru->riwayat_pendidikan ?? '-'
                    ]);
                }
                fclose($file);
            };
            return response()->stream($callback, 200, $headers);
        }
        
        return view('admin.cetak-guru', compact('gurus'));
    }

    // ==========================================
    // DATA SISWA (WALI MURID / ORTU)
    // ==========================================
    public function indexSiswa(Request $request)
    {
        $daftar_kelas = \App\Models\Kelas::orderByRaw("CAST(SUBSTRING(nama_kelas, 1, 1) AS UNSIGNED), nama_kelas")->get();
        $kelasAktif = $request->query('kelas', 'Semua Kelas');

        if ($kelasAktif !== 'Semua Kelas') {
            $siswas = User::where('role', 'ortu')->where('kelas', $kelasAktif)->get();
        } else {
            $siswas = User::where('role', 'ortu')->get();
        }
        return view('admin.data-siswa', compact('siswas', 'daftar_kelas', 'kelasAktif'));
    }

    public function storeSiswa(Request $request)
    {
        // Validasi input data Wali Murid/Siswa
        $request->validate([
            'name' => 'required|string|max:255', // Nama Wali Murid
            'anak_name' => 'nullable|string|max:255', // Ditambahkan: Nama Anak (Siswa)
            'username' => 'required|string|max:50|unique:user,username', // NISN Siswa
            'email' => 'required|email|unique:user,email',
            'password' => 'required|string|min:6',
            'kelas' => 'required|string|max:50',
        ]);

        User::create([
            'name' => $request->name, 
            'anak_name' => $request->anak_name, // Menyimpan nama siswa
            'username' => $request->username,
            'email' => $request->email,
            'password' => Hash::make($request->password), // Password disimpan dalam format Hash
            'role' => 'ortu',
            'kelas' => $request->kelas,
        ]);
        return redirect()->back()->with('success', 'Data Siswa & Wali Murid beserta akun login berhasil ditambahkan!');
    }

    public function updateSiswa(Request $request, $id)
    {
        $siswa = User::findOrFail($id);
        
        $request->validate([
            'name' => 'required|string|max:255', // Nama Wali Murid
            'anak_name' => 'nullable|string|max:255', // Ditambahkan: Nama Anak (Siswa)
            'username' => 'required|string|max:50|unique:user,username,'.$id, // NISN Siswa
            'email' => 'required|email|unique:user,email,'.$id,
            'password' => 'nullable|string|min:6',
            'kelas' => 'required|string|max:50',
        ]);

        $data = [
            'name' => $request->name,
            'anak_name' => $request->anak_name, // Mengupdate nama siswa
            'username' => $request->username,
            'email' => $request->email,
            'kelas' => $request->kelas,
        ];

        // Jika form password diisi, update password dengan Hash
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $siswa->update($data);
        return redirect()->back()->with('success', 'Perubahan Data dan Akun Siswa/Wali Murid berhasil disimpan!');
    }

    public function destroySiswa($id)
    {
        User::findOrFail($id)->delete();
        return redirect()->back()->with('success', 'Data Siswa berhasil dihapus permanen!');
    }

    public function cetakSiswa(Request $request)
    {
        $kelasAktif = $request->query('kelas', 'Semua Kelas');
        $format = $request->query('format', 'print');
        $query = User::where('role', 'ortu');
        
        if ($kelasAktif !== 'Semua Kelas') {
            $query->where('kelas', $kelasAktif);
        }
        $siswas = $query->get();

        if ($format === 'excel') {
            $fileName = "Data_Siswa_{$kelasAktif}_" . date('Y-m-d') . ".csv";
            $headers = array(
                "Content-type"        => "text/csv",
                "Content-Disposition" => "attachment; filename=$fileName",
                "Pragma"              => "no-cache",
                "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
                "Expires"             => "0"
            );
            $columns = array('No', 'Nama Siswa', 'Nama Wali', 'NISN/Username', 'Kelas', 'Email');
            $callback = function() use($siswas, $columns) {
                $file = fopen('php://output', 'w');
                fputcsv($file, $columns);
                foreach ($siswas as $index => $siswa) {
                    $row['No']  = $index + 1;
                    $row['Nama Siswa'] = $siswa->anak_name ?? '-';
                    $row['Nama Wali'] = $siswa->name;
                    $row['NISN/Username'] = $siswa->username;
                    $row['Kelas']  = $siswa->kelas ?? '-';
                    $row['Email']  = $siswa->email;
                    fputcsv($file, array($row['No'], $row['Nama Siswa'], $row['Nama Wali'], $row['NISN/Username'], $row['Kelas'], $row['Email']));
                }
                fclose($file);
            };
            return response()->stream($callback, 200, $headers);
        } 
        
        return view('admin.cetak-siswa', compact('siswas', 'kelasAktif'));
    }

    // ==========================================
    // MANAJEMEN KELAS & PENGATURAN
    // ==========================================
    public function indexKelas()
    {
        $ta_aktif = $this->getTahunAjaranAktif();
        $daftar_kelas = \App\Models\Kelas::orderByRaw("CAST(SUBSTRING(nama_kelas, 1, 1) AS UNSIGNED), nama_kelas")->get();
        $gurus = User::where('role', 'guru')->get(); 
        $siswas = User::where('role', 'ortu')->get();

        foreach ($daftar_kelas as $kelas) {
            $guruWali = $gurus->where('wali_kelas', $kelas->nama_kelas)->first();
            $kelas->wali_kelas_tersinkron = $guruWali ? $guruWali->name : null;
        }
        return view('admin.manajemen-kelas', compact('daftar_kelas', 'gurus', 'ta_aktif', 'siswas'));
    }

    public function storeKelas(Request $request)
    {
        $request->validate(['nama_kelas' => 'required|string|max:50|unique:kelas,nama_kelas', 'wali_kelas' => 'nullable|string|max:255']);
        $tingkat = substr(trim($request->nama_kelas), 0, 1);
        \App\Models\Kelas::create(['nama_kelas' => $request->nama_kelas, 'tingkat' => $tingkat, 'wali_kelas' => $request->wali_kelas]);
        if ($request->filled('wali_kelas')) {
            User::where('role', 'guru')->where('wali_kelas', $request->nama_kelas)->update(['wali_kelas' => null]);
            $guru = User::where('name', $request->wali_kelas)->where('role', 'guru')->first();
            if ($guru) $guru->update(['wali_kelas' => $request->nama_kelas]);
        }
        return redirect()->route('admin.kelas')->with('success', 'Ruang kelas berhasil ditambahkan & disinkronkan dengan Data Guru!');
    }

    public function updateKelas(Request $request, $id)
    {
        $request->validate(['nama_kelas' => 'required|string|max:50|unique:kelas,nama_kelas,'.$id, 'wali_kelas' => 'nullable|string|max:255']);
        $kelas = \App\Models\Kelas::findOrFail($id);
        $kelasLama = $kelas->nama_kelas;
        $tingkat = substr(trim($request->nama_kelas), 0, 1);
        $kelas->update(['nama_kelas' => $request->nama_kelas, 'tingkat' => $tingkat, 'wali_kelas' => $request->wali_kelas]);

        if ($kelasLama !== $request->nama_kelas) {
            User::where('role', 'guru')->where('wali_kelas', $kelasLama)->update(['wali_kelas' => null]);
        }
        if ($request->filled('wali_kelas')) {
            User::where('role', 'guru')->where('wali_kelas', $request->nama_kelas)->update(['wali_kelas' => null]);
            $guruBaru = User::where('name', $request->wali_kelas)->where('role', 'guru')->first();
            if ($guruBaru) $guruBaru->update(['wali_kelas' => $request->nama_kelas]);
        } else {
            User::where('role', 'guru')->where('wali_kelas', $request->nama_kelas)->update(['wali_kelas' => null]);
        }
        return redirect()->route('admin.kelas')->with('success', 'Data ruang kelas berhasil diperbarui & disinkronkan!');
    }

    public function destroyKelas($id)
    {
        $kelas = \App\Models\Kelas::findOrFail($id);
        User::where('role', 'guru')->where('wali_kelas', $kelas->nama_kelas)->update(['wali_kelas' => null]);
        $kelas->delete();
        return redirect()->back()->with('success', 'Ruang Kelas berhasil dihapus permanen!');
    }

    // ==========================================
    // JADWAL PELAJARAN
    // ==========================================
    public function indexJadwal(Request $request)
    {
        $kelasAktif = $request->query('kelas', 'Semua Kelas');
        $daftar_kelas = \App\Models\Kelas::orderByRaw("CAST(SUBSTRING(nama_kelas, 1, 1) AS UNSIGNED), nama_kelas")->get();
        $gurus = \App\Models\User::where('role', 'guru')->get();
        
        $mapels = \Illuminate\Support\Facades\Schema::hasTable('mata_pelajaran') 
            ? \App\Models\MataPelajaran::orderBy('nama_mapel', 'asc')->get() 
            : collect();
            
        $query = \App\Models\Jadwal::orderByRaw("FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu')")->orderBy('jam_mulai');
        if ($kelasAktif !== 'Semua Kelas') {
            $kelasObj = \App\Models\Kelas::where('nama_kelas', $kelasAktif)->first();
            if ($kelasObj) $query->where('kelas_id', $kelasObj->id);
        }
        $jadwals = $query->get();
        return view('admin.jadwal.jadwal', compact('jadwals', 'gurus', 'daftar_kelas', 'kelasAktif', 'mapels'));
    }

    public function storeJadwal(Request $request)
    {
        $request->validate([
            'hari' => 'required',
            'kelas_id' => 'required',
            'guru_id' => 'required',
            'jam_mulai' => 'required',
            'jam_selesai' => 'required|after:jam_mulai',
        ], [
            'guru_id.required' => 'Kolom Guru Pengampu wajib dipilih.',
            'jam_selesai.after' => 'Jam Selesai harus lebih lambat dari Jam Mulai.',
        ]);

        $bentrokGuru = \App\Models\Jadwal::where('guru_id', $request->guru_id)
            ->where('hari', $request->hari)
            ->where(function ($query) use ($request) {
                $query->whereBetween('jam_mulai', [$request->jam_mulai, $request->jam_selesai])
                      ->orWhereBetween('jam_selesai', [$request->jam_mulai, $request->jam_selesai])
                      ->orWhere(function ($q) use ($request) {
                          $q->where('jam_mulai', '<=', $request->jam_mulai)
                            ->where('jam_selesai', '>=', $request->jam_selesai);
                      });
            })->first();

        if ($bentrokGuru) {
            return redirect()->back()->withInput()->withErrors([
                'bentrok' => 'Sistem Menolak: Guru ini sudah memiliki jadwal mengajar di rentang waktu tersebut (di Kelas ' . ($bentrokGuru->kelas->nama_kelas ?? '-') . ').'
            ]);
        }

        // Cari mapel secara dinamis
        $guru = \App\Models\User::find($request->guru_id);
        $mapel = \App\Models\MataPelajaran::where('nama_mapel', $guru->mata_pelajaran)->first();

        // Paksa Simpan secara Manual
        $jadwal = new \App\Models\Jadwal();
        $jadwal->hari = $request->hari;
        $jadwal->jam_mulai = $request->jam_mulai;
        $jadwal->jam_selesai = $request->jam_selesai;
        $jadwal->guru_id = $request->guru_id;
        $jadwal->kelas_id = $request->kelas_id;
        $jadwal->mapel_id = $mapel ? $mapel->id : null; 
        $jadwal->save();

        return redirect()->back()->with('success', 'Jadwal pelajaran berhasil ditambahkan!');
    }

   public function updateJadwal(Request $request, $id)
    {
        $request->validate([
            'hari' => 'required',
            'kelas_id' => 'required',
            'guru_id' => 'required',
            'jam_mulai' => 'required',
            'jam_selesai' => 'required|after:jam_mulai',
        ]);

        $jadwal = \App\Models\Jadwal::findOrFail($id);
        
        $guru = \App\Models\User::find($request->guru_id);
        $mapel = \App\Models\MataPelajaran::where('nama_mapel', $guru->mata_pelajaran)->first();

        // Paksa Simpan secara Manual
        $jadwal->hari = $request->hari;
        $jadwal->jam_mulai = $request->jam_mulai;
        $jadwal->jam_selesai = $request->jam_selesai;
        $jadwal->guru_id = $request->guru_id;
        $jadwal->kelas_id = $request->kelas_id;
        $jadwal->mapel_id = $mapel ? $mapel->id : null;
        $jadwal->save();

        return redirect()->back()->with('success', 'Jadwal pelajaran berhasil diperbarui!');
    }

    public function destroyJadwal($id)
    {
        \App\Models\Jadwal::findOrFail($id)->delete();
        return redirect()->back()->with('success', 'Jadwal pelajaran berhasil dihapus!');
    }

    // ==========================================
    // PENGUMUMAN & PENGATURAN
    // ==========================================
    public function indexPengumuman()
    {
        $pengumumans = \Illuminate\Support\Facades\Schema::hasTable('pengumuman') 
            ? \App\Models\Pengumuman::orderBy('created_at', 'desc')->get() 
            : collect();
        return view('admin.pengumuman', compact('pengumumans'));
    }

    public function storePengumuman(Request $request)
    {
        $request->validate(['judul' => 'required|string|max:255', 'kategori' => 'required|string', 'isi' => 'required|string']);
        \App\Models\Pengumuman::create(['judul' => $request->judul, 'kategori' => $request->kategori, 'isi' => $request->isi, 'penulis' => 'Administrator']);
        return redirect()->back()->with('success', 'Pengumuman baru berhasil diterbitkan!');
    }

    public function updatePengumuman(Request $request, $id)
    {
        $request->validate(['judul' => 'required|string|max:255', 'kategori' => 'required|string', 'isi' => 'required|string']);
        \App\Models\Pengumuman::findOrFail($id)->update(['judul' => $request->judul, 'kategori' => $request->kategori, 'isi' => $request->isi]);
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
        if (!$admin) return redirect()->route('login.admin')->withErrors(['username' => 'Sesi Anda telah berakhir, silakan login kembali.']);
        return view('admin.pengaturan', compact('admin'));
    }

    public function updatePengaturan(Request $request)
    {
        $admin = auth()->user();
        $request->validate(['name' => 'required|string|max:255', 'username' => 'required|string|max:50|unique:user,username,'.$admin->id, 'email' => 'required|email|unique:user,email,'.$admin->id, 'password' => 'nullable|string|min:6|confirmed', 'foto' => 'nullable|image|mimes:jpeg,png,jpg|max:2048']);
        $fotoPath = $admin->foto;
        if ($request->hasFile('foto')) {
            if ($fotoPath && \Illuminate\Support\Facades\Storage::disk('public')->exists($fotoPath)) \Illuminate\Support\Facades\Storage::disk('public')->delete($fotoPath);
            $fotoPath = $request->file('foto')->store('profil_admin', 'public');
        }
        $admin->name = $request->name;
        $admin->username = $request->username;
        $admin->email = $request->email;
        $admin->foto = $fotoPath;
        if ($request->filled('password')) $admin->password = \Illuminate\Support\Facades\Hash::make($request->password);
        $admin->save();
        return redirect()->back()->with('success', 'Pengaturan profil, foto, dan akun Administrator berhasil diperbarui!');
    }

    // ==========================================
    // GLOBAL SEARCH
    // ==========================================
    public function search(Request $request)
    {
        $keyword = $request->query('q');
        
        if (empty(trim($keyword))) {
            return redirect()->route('admin.dasbor');
        }

        $gurus = User::where('role', 'guru')->where('name', 'like', "%{$keyword}%")->get();
        
        $siswas = User::where('role', 'ortu')
                    ->where(function($q) use ($keyword) {
                        $q->where('name', 'like', "%{$keyword}%")
                          ->orWhere('username', 'like', "%{$keyword}%")
                          ->orWhere('anak_name', 'like', "%{$keyword}%");
                    })->get();
                    
        $mapels = \App\Models\MataPelajaran::where('nama_mapel', 'like', "%{$keyword}%")
                    ->orWhere('kode_mapel', 'like', "%{$keyword}%")->get();
                    
        $kelas = \App\Models\Kelas::where('nama_kelas', 'like', "%{$keyword}%")
                    ->orWhere('wali_kelas', 'like', "%{$keyword}%")->get();
                    
        $jadwals = \App\Models\Jadwal::with(['kelas', 'guru'])
                    ->where('mata_pelajaran', 'like', "%{$keyword}%")
                    ->orWhere('hari', 'like', "%{$keyword}%")->get();
                    
        $pengumumans = \App\Models\Pengumuman::where('judul', 'like', "%{$keyword}%")
                    ->orWhere('isi', 'like', "%{$keyword}%")->get();
        
        return view('admin.search', compact('keyword', 'gurus', 'siswas', 'mapels', 'kelas', 'jadwals', 'pengumumans'));
    }

    // ==========================================
    // MODUL DATA NILAI & E-RAPOR
    // ==========================================
    public function indexRapor(Request $request)
    {
        $kelasAktif = $request->query('kelas', 'Semua Kelas');
        $daftar_kelas = \App\Models\Kelas::orderBy('nama_kelas')->get();
        
        $query = \App\Models\User::where('role', 'ortu');
        if ($kelasAktif !== 'Semua Kelas') {
            $query->where('kelas', $kelasAktif);
        }
        $siswas = $query->get();

        $hasStatusTable = \Illuminate\Support\Facades\Schema::hasTable('status_rapor');

        foreach($siswas as $siswa) {
            if ($hasStatusTable) {
                $status = \App\Models\StatusRapor::where('siswa_id', $siswa->id)->first();
                $siswa->is_locked = $status ? $status->is_locked : false;
            } else {
                $siswa->is_locked = false;
            }
        }

        return view('admin.rapor.index', compact('siswas', 'daftar_kelas', 'kelasAktif'));
    }

    public function inputNilai($siswa_id)
    {
        $siswa = \App\Models\User::findOrFail($siswa_id);
        
        if (\Illuminate\Support\Facades\Schema::hasTable('status_rapor')) {
            $status = \App\Models\StatusRapor::where('siswa_id', $siswa->id)->first();
            if($status && $status->is_locked) {
                return redirect()->route('admin.rapor.index')->withErrors(['Data nilai siswa ini telah dikunci dan tidak bisa diubah lagi.']);
            }
        }

        $mapels = \App\Models\MataPelajaran::orderBy('nama_mapel')->get();
        
        if (\Illuminate\Support\Facades\Schema::hasTable('nilai_rapor')) {
            $nilai_siswa = \App\Models\NilaiRapor::where('siswa_id', $siswa_id)->get()->keyBy('mata_pelajaran');
        } else {
            $nilai_siswa = collect(); 
        }

        return view('admin.rapor.input', compact('siswa', 'mapels', 'nilai_siswa'));
    }

    public function simpanNilai(Request $request, $siswa_id)
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('nilai_rapor')) {
            return redirect()->back()->withErrors(['Tabel database nilai belum siap. Silakan jalankan php artisan migrate terlebih dahulu.']);
        }

        $mapel_data = $request->input('mapel', []);
        
        foreach($mapel_data as $nama_mapel => $nilai) {
            $nilaiTugas = floatval($nilai['tugas'] ?? 0);
            $nilaiUts = floatval($nilai['uts'] ?? 0);
            $nilaiUas = floatval($nilai['uas'] ?? 0);
            
            $nilaiAkhir = ($nilaiTugas * 0.3) + ($nilaiUts * 0.3) + ($nilaiUas * 0.4);
            
            $predikat = 'D';
            if ($nilaiAkhir >= 90) $predikat = 'A';
            elseif ($nilaiAkhir >= 80) $predikat = 'B';
            elseif ($nilaiAkhir >= 70) $predikat = 'C';

            \App\Models\NilaiRapor::updateOrCreate(
                ['siswa_id' => $siswa_id, 'mata_pelajaran' => $nama_mapel],
                [
                    'nilai_tugas' => $nilaiTugas,
                    'nilai_uts' => $nilaiUts,
                    'nilai_uas' => $nilaiUas,
                    'nilai_akhir' => round($nilaiAkhir),
                    'predikat' => $predikat,
                    'deskripsi' => $nilai['deskripsi'] ?? null
                ]
            );
        }

        return redirect()->route('admin.rapor.index')->with('success', 'Data Nilai Rapor berhasil disimpan.');
    }

    public function kunciSemuaNilai()
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('status_rapor')) {
            return redirect()->back()->withErrors(['Tabel database status rapor belum siap. Jalankan php artisan migrate.']);
        }

        $siswas = \App\Models\User::where('role', 'ortu')->get();
        foreach($siswas as $siswa) {
            \App\Models\StatusRapor::updateOrCreate(
                ['siswa_id' => $siswa->id],
                ['is_locked' => true]
            );
        }
        return redirect()->back()->with('success', 'Seluruh data nilai rapor berhasil dikunci! Guru & Admin tidak bisa lagi merubah nilai.');
    }

    public function cetakRapor($siswa_id)
    {
        $siswa = \App\Models\User::findOrFail($siswa_id);
        
        $nilais = collect();
        if (\Illuminate\Support\Facades\Schema::hasTable('nilai_rapor')) {
            $nilais = \App\Models\NilaiRapor::where('siswa_id', $siswa_id)->get();
        }

        $ta_aktif = $this->getTahunAjaranAktif();
        
        return view('admin.rapor.cetak', compact('siswa', 'nilais', 'ta_aktif'));
    }
}