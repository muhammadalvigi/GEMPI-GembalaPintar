<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TahunAjaran; 
use App\Models\MataPelajaran;
use Illuminate\Http\Request;

class DataMasterController extends Controller
{
    // =================================================================
    // KELOLA TAHUN AJARAN
    // =================================================================
    
    public function indexTahunAkademik()
    {
        $tahunList = TahunAjaran::orderBy('created_at', 'desc')->get();
        return view('admin.datamaster.tahun-akademik', compact('tahunList'));
    }

    public function storeTahunAkademik(Request $request)
    {
        $request->validate([
            'nama_tahun' => 'required|string|max:20', 
            'semester'   => 'required|in:Ganjil,Genap',
        ]);

        $isFirst = TahunAjaran::count() === 0;

        TahunAjaran::create([
            'nama_tahun' => $request->nama_tahun, 
            'semester'   => $request->semester,
            'is_active'  => $isFirst ? true : false, 
        ]);

        return redirect()->back()->with('success', 'Tahun Ajaran baru berhasil ditambahkan!');
    }

    public function aktifkanTahunAkademik($id)
    {
        TahunAjaran::query()->update(['is_active' => false]); 

        $ta = TahunAjaran::findOrFail($id);
        $ta->update(['is_active' => true]); 

        return redirect()->back()->with('success', 'Tahun Ajaran ' . $ta->nama_tahun . ' (' . $ta->semester . ') berhasil diaktifkan!');
    }

    public function destroyTahunAkademik($id)
    {
        $ta = TahunAjaran::findOrFail($id);
        
        if ($ta->is_active) { 
            return redirect()->back()->withErrors(['Tidak dapat menghapus Tahun Ajaran yang sedang aktif. Silakan aktifkan tahun lain terlebih dahulu.']);
        }

        $ta->delete();
        return redirect()->back()->with('success', 'Tahun Ajaran berhasil dihapus!');
    }

    // =================================================================
    // KELOLA MATA PELAJARAN
    // =================================================================
    
  public function indexMapel()
    {
        // FAIL-SAFE: Mengecek apakah tabel 'mata_pelajaran' sudah ada
        if (\Illuminate\Support\Facades\Schema::hasTable('mata_pelajaran')) {
            $mapels = \App\Models\MataPelajaran::orderBy('nama_mapel', 'asc')->get();
        } else {
            $mapels = collect();
        }

        // PERBAIKAN: Tambahkan 'datamaster.' di tengahnya
        return view('admin.datamaster.mapel', compact('mapels')); 
    }

    public function storeMapel(Request $request)
    {
        $request->validate([
            'kode_mapel' => 'required|string|unique:mata_pelajaran,kode_mapel',
            'nama_mapel' => 'required|string|max:255',
            'kkm'        => 'required|numeric|min:0|max:100',
        ]);

        MataPelajaran::create($request->all());
        return redirect()->back()->with('success', 'Mata Pelajaran berhasil ditambahkan!');
    }

  public function updateMapel(Request $request, $id)
    {
        $mapel = \App\Models\MataPelajaran::findOrFail($id);
        $namaMapelLama = $mapel->nama_mapel;

        // 1. Update data inti mata pelajaran
        $mapel->update([
            'kode_mapel' => $request->kode_mapel,
            'nama_mapel' => $request->nama_mapel,
            'kkm' => $request->kkm,
        ]);

        // 2. Update nama mapel di akun guru agar tetap terhubung
        // (Tabel user memang menggunakan kolom string 'mata_pelajaran')
        \Illuminate\Support\Facades\DB::table('user')
            ->where('role', 'guru')
            ->where('mata_pelajaran', $namaMapelLama)
            ->update(['mata_pelajaran' => $request->nama_mapel]);

        // Tabel jadwal tidak perlu di-update karena relasinya menggunakan mapel_id

        return redirect()->back()->with('success', 'Data Mata Pelajaran berhasil diperbarui.');
    }

    public function destroyMapel($id)
    {
        $mapel = \App\Models\MataPelajaran::findOrFail($id);
        
        // PERBAIKAN: Gunakan 'mapel_id' untuk mencocokkan jadwal, bukan 'mata_pelajaran'
        if (\Illuminate\Support\Facades\Schema::hasTable('jadwal')) {
            \Illuminate\Support\Facades\DB::table('jadwal')->where('mapel_id', $id)->delete();
        }

        // Hapus juga referensi nama mapel di akun guru agar tidak error (opsional)
        \Illuminate\Support\Facades\DB::table('user')
            ->where('mata_pelajaran', $mapel->nama_mapel)
            ->update(['mata_pelajaran' => null]);

        // Hapus data mata pelajaran utama
        $mapel->delete();

        return redirect()->back()->with('success', 'Mata Pelajaran berhasil dihapus beserta jadwal yang terkait.');
    }
}