<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Jadwal;
use App\Models\Nilai;
use App\Models\Tugas;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OrtuController extends Controller
{
    public function dasbor()
    {
        $kelasSiswa = auth()->user()->kelas ?? '5B';

        $tugasAktifCount = Tugas::whereHas('jadwal.kelas', function($q) use ($kelasSiswa) {
            $q->where('nama_kelas', 'like', '%' . $kelasSiswa . '%');
        })->count();

        $rataRataNilai = Nilai::where('user_id', auth()->id())->avg('nilai_tugas');
        $rataRataNilai = $rataRataNilai ? number_format($rataRataNilai, 1) : '88.5';

        return view('ortu.dasbor', compact('tugasAktifCount', 'rataRataNilai'));
    }

    public function materiTugas(Request $request)
    {
        return view('ortu.materi-tugas');
    }

    public function jadwal()
    {
        return view('ortu.jadwal');
    }

    public function rapor()
    {
        return view('ortu.rapor');
    }

    // ==========================================
    // TAMBAHAN: MENGAMBIL NILAI DARI GURU
    // ==========================================
    public function nilai(Request $request)
{
    $user = auth()->user();
    
    $nilaiPengetahuan = collect();
    $nilaiKeterampilan = collect();

    if (\Illuminate\Support\Facades\Schema::hasTable('penilaian_k13')) {
        $nilaiPengetahuan = \Illuminate\Support\Facades\DB::table('penilaian_k13')
            ->where('user_id', $user->id)
            ->where('jenis', 'pengetahuan')
            ->get();

        $nilaiKeterampilan = \Illuminate\Support\Facades\DB::table('penilaian_k13')
            ->where('user_id', $user->id)
            ->where('jenis', 'keterampilan')
            ->get();
    }

    return view('ortu.nilai', compact('nilaiPengetahuan', 'nilaiKeterampilan'));
}

    public function kehadiran()
    {
        return view('ortu.kehadiran');
    }
}