<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Jadwal;
use App\Models\Nilai;
use App\Models\Tugas;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OrtuController extends Controller
{
    private function getTahunAjaranAktifId(): ?int
    {
        return TahunAjaran::idAktif();
    }

    public function dasbor()
    {
        $taId = $this->getTahunAjaranAktifId();
        $kelasSiswa = auth()->user()->kelas ?? '5B';

        $qTugas = Tugas::whereHas('jadwal', function ($q) use ($kelasSiswa, $taId) {
            if ($taId !== null && Schema::hasColumn('jadwal', 'tahun_ajaran_id')) {
                $q->where('tahun_ajaran_id', $taId);
            }
            $q->whereHas('kelas', function ($qk) use ($kelasSiswa) {
                $qk->where('nama_kelas', 'like', '%' . $kelasSiswa . '%');
            });
        });
        if ($taId !== null && Schema::hasColumn('tugas', 'tahun_ajaran_id')) {
            $qTugas->where('tahun_ajaran_id', $taId);
        }
        $tugasAktifCount = $qTugas->count();

        $qNilai = Nilai::where('user_id', auth()->id());
        if ($taId !== null && Schema::hasColumn('nilai', 'tahun_ajaran_id')) {
            $qNilai->where('tahun_ajaran_id', $taId);
        }
        $rataRataNilai = $qNilai->avg('nilai_tugas');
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

    public function nilai(Request $request)
    {
        $user = auth()->user();
        $taId = $this->getTahunAjaranAktifId();

        $nilaiPengetahuan = collect();
        $nilaiKeterampilan = collect();

        if (Schema::hasTable('penilaian_k13')) {
            $qP = DB::table('penilaian_k13')
                ->where('user_id', $user->id)
                ->where('jenis', 'pengetahuan');
            if ($taId !== null && Schema::hasColumn('penilaian_k13', 'tahun_ajaran_id')) {
                $qP->where('tahun_ajaran_id', $taId);
            }
            $nilaiPengetahuan = $qP->get();

            $qK = DB::table('penilaian_k13')
                ->where('user_id', $user->id)
                ->where('jenis', 'keterampilan');
            if ($taId !== null && Schema::hasColumn('penilaian_k13', 'tahun_ajaran_id')) {
                $qK->where('tahun_ajaran_id', $taId);
            }
            $nilaiKeterampilan = $qK->get();
        }

        return view('ortu.nilai', compact('nilaiPengetahuan', 'nilaiKeterampilan'));
    }

    public function kehadiran()
    {
        return view('ortu.kehadiran');
    }
}