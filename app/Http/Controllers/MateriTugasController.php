<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Materi;
use App\Models\Tugas;
use App\Models\Jadwal;
use Illuminate\Support\Facades\Storage;

class MateriTugasController extends Controller
{
   // ==========================================
    // MENAMPILKAN HALAMAN MATERI & TUGAS (SHARED)
    // ==========================================
   public function index($jadwal_id)
    {
        $jadwal = Jadwal::with(['kelas', 'guru'])->findOrFail($jadwal_id);
        $materiList = Materi::where('jadwal_id', $jadwal_id)->latest()->get();
        $tugasList = Tugas::where('jadwal_id', $jadwal_id)->latest()->get();

        // INI BAGIAN PALING PENTING
        return view('detail-materi', compact('jadwal', 'materiList', 'tugasList')); 
    }

    // ==========================================
    // MANAJEMEN MATERI PEMBELAJARAN
    // ==========================================
    public function storeMateri(Request $request, $jadwal_id)
    {
        $request->validate([
            'judul' => 'required|string|max:255',
            'file_materi' => 'nullable|file|max:10240', // Maks 10MB
        ]);

        $filePath = null;
        if ($request->hasFile('file_materi')) {
            $filePath = $request->file('file_materi')->store('materi', 'public');
        }

        Materi::create([
            'jadwal_id' => $jadwal_id,
            'judul'     => $request->judul,
            'deskripsi' => $request->deskripsi,
            'file_path' => $filePath,
        ]);

        return redirect()->back()->with('success', 'Materi pembelajaran berhasil ditambahkan!');
    }

    public function updateMateri(Request $request, $id)
    {
        $materi = Materi::findOrFail($id);
        
        $request->validate([
            'judul' => 'required|string|max:255',
            'file_materi' => 'nullable|file|max:10240',
        ]);

        // Jika ada file baru yang diunggah
        if ($request->hasFile('file_materi')) {
            // Hapus file lama jika ada
            if ($materi->file_path && Storage::disk('public')->exists($materi->file_path)) {
                Storage::disk('public')->delete($materi->file_path);
            }
            $materi->file_path = $request->file('file_materi')->store('materi', 'public');
        }

        $materi->judul = $request->judul;
        $materi->deskripsi = $request->deskripsi;
        $materi->save();

        return redirect()->back()->with('success', 'Perubahan materi berhasil disimpan!');
    }

    public function destroyMateri($id)
    {
        $materi = Materi::findOrFail($id);
        
        // Hapus file fisik dari penyimpanan (storage)
        if ($materi->file_path && Storage::disk('public')->exists($materi->file_path)) {
            Storage::disk('public')->delete($materi->file_path);
        }
        
        // Hapus data dari database
        $materi->delete();

        // PERBAIKAN: Menambahkan Redirect Back agar tidak blank page
        return redirect()->back()->with('success', 'Materi berhasil dihapus permanen!');
    }


    // ==========================================
    // MANAJEMEN PENUGASAN SEKOLAH
    // ==========================================
    public function storeTugas(Request $request, $jadwal_id)
    {
        $request->validate([
            'judul'         => 'required|string|max:255',
            'waktu_mulai'   => 'required|date',
            'tenggat_waktu' => 'required|date|after:waktu_mulai',
            'file_tugas'    => 'nullable|file|max:10240',
        ]);

        $filePath = null;
        if ($request->hasFile('file_tugas')) {
            $filePath = $request->file('file_tugas')->store('tugas', 'public');
        }

        Tugas::create([
            'jadwal_id'     => $jadwal_id,
            'judul'         => $request->judul,
            'deskripsi'     => $request->deskripsi,
            'waktu_mulai'   => $request->waktu_mulai,
            'tenggat_waktu' => $request->tenggat_waktu,
            'file_tugas'    => $filePath,
        ]);

        return redirect()->back()->with('success', 'Tugas baru berhasil dibuat!');
    }

    public function updateTugas(Request $request, $id)
    {
        $tugas = Tugas::findOrFail($id);
        
        $request->validate([
            'judul'         => 'required|string|max:255',
            'waktu_mulai'   => 'required|date',
            'tenggat_waktu' => 'required|date|after:waktu_mulai',
            'file_tugas'    => 'nullable|file|max:10240',
        ]);

        if ($request->hasFile('file_tugas')) {
            if ($tugas->file_tugas && Storage::disk('public')->exists($tugas->file_tugas)) {
                Storage::disk('public')->delete($tugas->file_tugas);
            }
            $tugas->file_tugas = $request->file('file_tugas')->store('tugas', 'public');
        }

        $tugas->judul = $request->judul;
        $tugas->deskripsi = $request->deskripsi;
        $tugas->waktu_mulai = $request->waktu_mulai;
        $tugas->tenggat_waktu = $request->tenggat_waktu;
        $tugas->save();

        return redirect()->back()->with('success', 'Perubahan tugas berhasil disimpan!');
    }

    public function destroyTugas($id)
    {
        $tugas = Tugas::findOrFail($id);
        
        if ($tugas->file_tugas && Storage::disk('public')->exists($tugas->file_tugas)) {
            Storage::disk('public')->delete($tugas->file_tugas);
        }
        
        $tugas->delete();

        // PERBAIKAN: Menambahkan Redirect Back agar tidak blank page
        return redirect()->back()->with('success', 'Tugas berhasil dihapus permanen!');
    }
}