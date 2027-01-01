<?php

namespace App\Http\Controllers;

use App\Models\Jadwal;
use App\Models\Materi;
use App\Models\TahunAjaran;
use App\Models\Tugas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class MateriTugasController extends Controller
{
    private function resolveTahunAjaranId(Jadwal $jadwal): ?int
    {
        if (!empty($jadwal->tahun_ajaran_id)) {
            return (int) $jadwal->tahun_ajaran_id;
        }
        return TahunAjaran::idAktif();
    }

    // ==========================================
    // MENAMPILKAN HALAMAN MATERI & TUGAS (SHARED)
    // ==========================================
    public function index($jadwal_id)
    {
        $jadwal = Jadwal::with(['kelas', 'guru'])->findOrFail($jadwal_id);
        $taId = $this->resolveTahunAjaranId($jadwal);
        $taJadwal = $taId ? (TahunAjaran::find($taId) ?? TahunAjaran::aktif()) : TahunAjaran::aktif();

        $qMateri = Materi::where('jadwal_id', $jadwal_id)->latest();
        if ($taId !== null && Schema::hasTable('materi') && Schema::hasColumn('materi', 'tahun_ajaran_id')) {
            $qMateri->where(function ($q) use ($taId) {
                $q->where('tahun_ajaran_id', $taId)
                  ->orWhereNull('tahun_ajaran_id');
            });
        }
        $materiList = $qMateri->get();

        $qTugas = Tugas::where('jadwal_id', $jadwal_id)->latest();
        if ($taId !== null && Schema::hasTable('tugas') && Schema::hasColumn('tugas', 'tahun_ajaran_id')) {
            $qTugas->where(function ($q) use ($taId) {
                $q->where('tahun_ajaran_id', $taId)
                  ->orWhereNull('tahun_ajaran_id');
            });
        }
        $tugasList = $qTugas->get();

        return view('detail-materi', compact('jadwal', 'materiList', 'tugasList', 'taJadwal'));
    }

    // ==========================================
    // MANAJEMEN MATERI PEMBELAJARAN
    // ==========================================
    public function storeMateri(Request $request, $jadwal_id)
    {
        $request->validate([
            'judul'       => 'required|string|max:255',
            'file_materi' => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,pdf,doc,docx,xls,xlsx,ppt,pptx,zip,txt|max:10240', // Maks 10MB
        ]);

        $jadwal = Jadwal::findOrFail($jadwal_id);
        $taId = $this->resolveTahunAjaranId($jadwal);

        $filePath = null;
        if ($request->hasFile('file_materi')) {
            $filePath = $request->file('file_materi')->store('materi', 'public');
        }

        $payload = [
            'jadwal_id' => $jadwal_id,
            'judul'     => $request->judul,
            'deskripsi' => $request->deskripsi,
            'file_path' => $filePath,
        ];

        if ($taId !== null && Schema::hasTable('materi') && Schema::hasColumn('materi', 'tahun_ajaran_id')) {
            $payload['tahun_ajaran_id'] = $taId;
        }

        Materi::create($payload);

        return redirect()->back()->with('success', 'Materi pembelajaran berhasil ditambahkan!');
    }

    public function updateMateri(Request $request, $id)
    {
        $materi = Materi::findOrFail($id);

        $request->validate([
            'judul'       => 'required|string|max:255',
            'file_materi' => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,pdf,doc,docx,xls,xlsx,ppt,pptx,zip,txt|max:10240',
        ]);

        if ($request->hasFile('file_materi')) {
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

        if ($materi->file_path && Storage::disk('public')->exists($materi->file_path)) {
            Storage::disk('public')->delete($materi->file_path);
        }

        $materi->delete();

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
            'file_tugas'    => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,pdf,doc,docx,xls,xlsx,ppt,pptx,zip,txt|max:10240',
        ]);

        $jadwal = Jadwal::findOrFail($jadwal_id);
        $taId = $this->resolveTahunAjaranId($jadwal);

        $filePath = null;
        if ($request->hasFile('file_tugas')) {
            $filePath = $request->file('file_tugas')->store('tugas', 'public');
        }

        $payload = [
            'jadwal_id'     => $jadwal_id,
            'judul'         => $request->judul,
            'deskripsi'     => $request->deskripsi,
            'waktu_mulai'   => $request->waktu_mulai,
            'tenggat_waktu' => $request->tenggat_waktu,
            'file_tugas'    => $filePath,
        ];

        if ($taId !== null && Schema::hasTable('tugas') && Schema::hasColumn('tugas', 'tahun_ajaran_id')) {
            $payload['tahun_ajaran_id'] = $taId;
        }

        Tugas::create($payload);

        return redirect()->back()->with('success', 'Tugas baru berhasil dibuat!');
    }

    public function updateTugas(Request $request, $id)
    {
        $tugas = Tugas::findOrFail($id);

        $request->validate([
            'judul'         => 'required|string|max:255',
            'waktu_mulai'   => 'required|date',
            'tenggat_waktu' => 'required|date|after:waktu_mulai',
            'file_tugas'    => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,pdf,doc,docx,xls,xlsx,ppt,pptx,zip,txt|max:10240',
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

        return redirect()->back()->with('success', 'Tugas berhasil dihapus permanen!');
    }
}