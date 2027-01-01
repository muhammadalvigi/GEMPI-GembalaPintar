<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Jadwal;
use App\Models\TahunAjaran;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class AbsensiController extends Controller
{
    private function normalizeKelas(?string $kelas): string
    {
        return trim(preg_replace('/^kelas\s*/i', '', trim((string) $kelas)));
    }

    private function getSiswaByKelas(string $namaKelas)
    {
        $kelasClean = $this->normalizeKelas($namaKelas);

        $query = User::where('role', 'ortu');
        if (Schema::hasColumn('user', 'status_siswa')) {
            $query->where(function ($q) {
                $q->whereNull('status_siswa')
                  ->orWhere('status_siswa', '!=', 'alumni');
            });
        }

        if ($kelasClean !== '') {
            $query->where(function ($q) use ($kelasClean) {
                $q->where('kelas', $kelasClean)
                  ->orWhere('kelas', 'Kelas ' . $kelasClean);
            });
        } else {
            $query->whereRaw('1 = 0');
        }

        return $query->orderBy('name', 'asc')->get();
    }

    private function resolveTahunAjaranId(Jadwal $jadwal): ?int
    {
        if (!empty($jadwal->tahun_ajaran_id)) {
            return (int) $jadwal->tahun_ajaran_id;
        }
        return TahunAjaran::idAktif();
    }

    // Menampilkan halaman rekap & input absensi (Harian & Mingguan)
    public function index($jadwal_id, Request $request)
    {
        Carbon::setLocale('id');

        $jadwal = Jadwal::with('kelas')->findOrFail($jadwal_id);
        $taId = $this->resolveTahunAjaranId($jadwal);
        $taJadwal = $taId ? (TahunAjaran::find($taId) ?? TahunAjaran::aktif()) : TahunAjaran::aktif();

        $mode = $request->get('mode', 'harian');
        $tanggal = $request->get('tanggal', date('Y-m-d'));

        $nama_kelas = $jadwal->kelas ? $jadwal->kelas->nama_kelas : '';
        $siswaList = $this->getSiswaByKelas($nama_kelas);

        $hasAbsensiTaCol = Schema::hasTable('absensi') && Schema::hasColumn('absensi', 'tahun_ajaran_id');

        // MODE REKAP MINGGUAN (Tampil 4 Minggu Berurutan)
        if ($mode === 'mingguan') {
            $carbonDate = Carbon::parse($tanggal)->locale('id');
            $startOfFirstWeek = $carbonDate->copy()->startOfWeek(Carbon::MONDAY);

            $weeks = [];
            for ($w = 0; $w < 4; $w++) {
                $startOfWeek = $startOfFirstWeek->copy()->addWeeks($w);
                $endOfWeek = $startOfWeek->copy()->addDays(5); // Senin - Sabtu

                $daysOfWeek = [];
                for ($i = 0; $i < 6; $i++) {
                    $date = $startOfWeek->copy()->addDays($i)->locale('id');
                    $daysOfWeek[] = [
                        'tanggal'    => $date->format('Y-m-d'),
                        'hari'       => $date->translatedFormat('l'),
                        'tgl_format' => $date->format('d/m'),
                    ];
                }

                $weeks[] = [
                    'start_indo' => $startOfWeek->translatedFormat('d M Y'),
                    'end_indo'   => $endOfWeek->translatedFormat('d M Y'),
                    'days'       => $daysOfWeek,
                ];
            }

            $firstDate = $weeks[0]['days'][0]['tanggal'];
            $lastDate = $weeks[3]['days'][5]['tanggal'];

            $qAbsensi = Absensi::where('jadwal_id', $jadwal_id)
                ->whereBetween('tanggal', [$firstDate, $lastDate]);

            if ($hasAbsensiTaCol && $taId !== null) {
                $qAbsensi->where(function ($q) use ($taId) {
                    $q->where('tahun_ajaran_id', $taId)
                      ->orWhereNull('tahun_ajaran_id');
                });
            }

            $absensiData = $qAbsensi->get();

            $absensiMingguan = [];
            foreach ($absensiData as $item) {
                $absensiMingguan[$item->user_id][$item->tanggal] = $item->status;
            }

            return view('admin.jadwal.rekap', compact(
                'jadwal',
                'siswaList',
                'tanggal',
                'mode',
                'weeks',
                'absensiMingguan',
                'taJadwal'
            ));
        }

        // MODE REKAP HARIAN (DEFAULT)
        $qAbsensi = Absensi::where('jadwal_id', $jadwal_id)
            ->where('tanggal', $tanggal);

        if ($hasAbsensiTaCol && $taId !== null) {
            $qAbsensi->where(function ($q) use ($taId) {
                $q->where('tahun_ajaran_id', $taId)
                  ->orWhereNull('tahun_ajaran_id');
            });
        }

        $absensi = $qAbsensi->get()->keyBy('user_id');

        $statHadir = $absensi->where('status', 'Hadir')->count();
        $statIzinSakit = $absensi->whereIn('status', ['Izin', 'Sakit'])->count();
        $statAlpa = $absensi->where('status', 'Alpa')->count();
        $totalSiswa = $siswaList->count();

        return view('admin.jadwal.rekap', compact(
            'jadwal',
            'siswaList',
            'absensi',
            'tanggal',
            'mode',
            'statHadir',
            'statIzinSakit',
            'statAlpa',
            'totalSiswa',
            'taJadwal'
        ));
    }

    // Menyimpan atau memperbarui data absensi harian
    public function store(Request $request, $jadwal_id)
    {
        $request->validate([
            'tanggal' => 'required|date',
            'absensi' => 'required|array',
        ]);

        $jadwal = Jadwal::findOrFail($jadwal_id);
        $taId = $this->resolveTahunAjaranId($jadwal);
        $hasAbsensiTaCol = Schema::hasTable('absensi') && Schema::hasColumn('absensi', 'tahun_ajaran_id');

        $tanggal = $request->tanggal;

        if ($request->has('absensi')) {
            foreach ($request->absensi as $user_id => $data) {
                $keys = [
                    'jadwal_id' => $jadwal_id,
                    'user_id'   => $user_id,
                    'tanggal'   => $tanggal,
                ];
                if ($hasAbsensiTaCol && $taId !== null) {
                    $keys['tahun_ajaran_id'] = $taId;
                }

                $values = [
                    'status'     => $data['status'],
                    'keterangan' => $data['keterangan'] ?? null,
                ];
                if ($hasAbsensiTaCol && $taId !== null) {
                    $values['tahun_ajaran_id'] = $taId;
                }

                Absensi::updateOrCreate($keys, $values);
            }
        }

        return redirect()->back()->with('success', 'Data absensi tanggal ' . date('d/m/Y', strtotime($tanggal)) . ' berhasil disimpan!');
    }

    // Menampilkan cetakan lembar absensi
    public function cetak($jadwal_id, Request $request)
    {
        Carbon::setLocale('id');

        $jadwal = Jadwal::with('kelas')->findOrFail($jadwal_id);
        $taId = $this->resolveTahunAjaranId($jadwal);
        $taJadwal = $taId ? (TahunAjaran::find($taId) ?? TahunAjaran::aktif()) : TahunAjaran::aktif();

        $mode = $request->get('mode', 'harian');
        $tanggal = $request->get('tanggal', date('Y-m-d'));

        $nama_kelas = $jadwal->kelas ? $jadwal->kelas->nama_kelas : '';
        $siswaList = $this->getSiswaByKelas($nama_kelas);
        $hasAbsensiTaCol = Schema::hasTable('absensi') && Schema::hasColumn('absensi', 'tahun_ajaran_id');

        if ($mode === 'mingguan') {
            $carbonDate = Carbon::parse($tanggal)->locale('id');
            $startOfWeek = $carbonDate->copy()->startOfWeek(Carbon::MONDAY);
            $endOfWeek = $carbonDate->copy()->startOfWeek(Carbon::MONDAY)->addDays(5);

            $daysOfWeek = [];
            for ($i = 0; $i < 6; $i++) {
                $date = $startOfWeek->copy()->addDays($i)->locale('id');
                $daysOfWeek[] = [
                    'tanggal'    => $date->format('Y-m-d'),
                    'hari'       => $date->translatedFormat('l'),
                    'tgl_format' => $date->format('d/m'),
                ];
            }

            $qAbsensi = Absensi::where('jadwal_id', $jadwal_id)
                ->whereBetween('tanggal', [$startOfWeek->format('Y-m-d'), $endOfWeek->format('Y-m-d')]);

            if ($hasAbsensiTaCol && $taId !== null) {
                $qAbsensi->where(function ($q) use ($taId) {
                    $q->where('tahun_ajaran_id', $taId)
                      ->orWhereNull('tahun_ajaran_id');
                });
            }

            $absensiData = $qAbsensi->get();

            $absensiMingguan = [];
            foreach ($absensiData as $item) {
                $absensiMingguan[$item->user_id][$item->tanggal] = $item->status;
            }

            return view('admin.jadwal.cetak-absensi', compact(
                'jadwal',
                'siswaList',
                'tanggal',
                'mode',
                'startOfWeek',
                'endOfWeek',
                'daysOfWeek',
                'absensiMingguan',
                'taJadwal'
            ));
        }

        $qAbsensi = Absensi::where('jadwal_id', $jadwal_id)
            ->where('tanggal', $tanggal);

        if ($hasAbsensiTaCol && $taId !== null) {
            $qAbsensi->where(function ($q) use ($taId) {
                $q->where('tahun_ajaran_id', $taId)
                  ->orWhereNull('tahun_ajaran_id');
            });
        }

        $absensi = $qAbsensi->get()->keyBy('user_id');

        return view('admin.jadwal.cetak-absensi', compact('jadwal', 'siswaList', 'absensi', 'tanggal', 'mode', 'taJadwal'));
    }

    public function exportExcelAbsensi($jadwal_id, Request $request)
    {
        Carbon::setLocale('id');

        $jadwal = Jadwal::with('kelas')->findOrFail($jadwal_id);
        $taId = $this->resolveTahunAjaranId($jadwal);
        $taJadwal = $taId ? (TahunAjaran::find($taId) ?? TahunAjaran::aktif()) : TahunAjaran::aktif();

        $mode = $request->query('mode', 'harian');
        $tanggal = $request->query('tanggal', date('Y-m-d'));

        $namaKelas = $jadwal->kelas->nama_kelas ?? 'Tanpa_Kelas';
        $mapelObj = !empty($jadwal->mapel_id) ? \App\Models\MataPelajaran::find($jadwal->mapel_id) : null;
        $namaMapel = $mapelObj->nama_mapel ?? ($jadwal->mata_pelajaran ?? 'Mapel');

        $fileName = 'Absensi_' . $mode . '_Kelas_' . preg_replace('/\s+/', '_', $namaKelas) . '_' . preg_replace('/\s+/', '_', $namaMapel) . '_' . $tanggal . '.xls';
        $siswaList = $this->getSiswaByKelas($namaKelas);
        $hasAbsensiTaCol = Schema::hasTable('absensi') && Schema::hasColumn('absensi', 'tahun_ajaran_id');

        if ($mode === 'mingguan') {
            $carbonDate = Carbon::parse($tanggal)->locale('id');
            $startOfWeek = $carbonDate->copy()->startOfWeek(Carbon::MONDAY);
            $endOfWeek = $carbonDate->copy()->startOfWeek(Carbon::MONDAY)->addDays(5);

            $daysOfWeek = [];
            for ($i = 0; $i < 6; $i++) {
                $date = $startOfWeek->copy()->addDays($i)->locale('id');
                $daysOfWeek[] = [
                    'tanggal'    => $date->format('Y-m-d'),
                    'hari'       => $date->translatedFormat('l'),
                    'tgl_format' => $date->format('d/m'),
                ];
            }

            $qAbsensi = Absensi::where('jadwal_id', $jadwal_id)
                ->whereBetween('tanggal', [$startOfWeek->format('Y-m-d'), $endOfWeek->format('Y-m-d')]);

            if ($hasAbsensiTaCol && $taId !== null) {
                $qAbsensi->where(function ($q) use ($taId) {
                    $q->where('tahun_ajaran_id', $taId)
                      ->orWhereNull('tahun_ajaran_id');
                });
            }

            $absensiMingguan = [];
            foreach ($qAbsensi->get() as $item) {
                $absensiMingguan[$item->user_id][$item->tanggal] = $item->status;
            }

            return response()
                ->view('admin.jadwal.cetak-absensi', compact(
                    'jadwal',
                    'siswaList',
                    'tanggal',
                    'mode',
                    'startOfWeek',
                    'endOfWeek',
                    'daysOfWeek',
                    'absensiMingguan',
                    'taJadwal'
                ))
                ->header('Content-Type', 'application/vnd.ms-excel; charset=utf-8')
                ->header('Content-Disposition', 'attachment; filename="' . $fileName . '"');
        }

        $qAbsensi = Absensi::where('jadwal_id', $jadwal_id)
            ->where('tanggal', $tanggal);

        if ($hasAbsensiTaCol && $taId !== null) {
            $qAbsensi->where(function ($q) use ($taId) {
                $q->where('tahun_ajaran_id', $taId)
                  ->orWhereNull('tahun_ajaran_id');
            });
        }

        $absensi = $qAbsensi->get()->keyBy('user_id');

        return response()
            ->view('admin.jadwal.cetak-absensi', compact('jadwal', 'siswaList', 'absensi', 'tanggal', 'mode', 'taJadwal'))
            ->header('Content-Type', 'application/vnd.ms-excel; charset=utf-8')
            ->header('Content-Disposition', 'attachment; filename="' . $fileName . '"');
    }
}