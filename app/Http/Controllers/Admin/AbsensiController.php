<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Jadwal;
use App\Models\User;
use Illuminate\Http\Request;
use Carbon\Carbon;

class AbsensiController extends Controller
{
    // Menampilkan halaman rekap & input absensi (Harian & Mingguan)
    public function index($jadwal_id, Request $request)
    {
        Carbon::setLocale('id');
        
        $jadwal = Jadwal::with('kelas')->findOrFail($jadwal_id);
        $mode = $request->get('mode', 'harian');
        $tanggal = $request->get('tanggal', date('Y-m-d'));

        // Ambil nama_kelas dari relasi jadwal
        $nama_kelas = $jadwal->kelas ? $jadwal->kelas->nama_kelas : '';
        $siswaList = User::where('role', 'ortu')
            ->where('kelas', $nama_kelas)
            ->get();

        // MODE REKAP MINGGUAN (Tampil 4 Minggu Berurutan)
        if ($mode === 'mingguan') {
            $carbonDate = Carbon::parse($tanggal)->locale('id');
            $startOfFirstWeek = $carbonDate->copy()->startOfWeek(Carbon::MONDAY);
            
            $weeks = [];
            // Generate 4 pekan mulai dari minggu yang dipilih
            for ($w = 0; $w < 4; $w++) {
                $startOfWeek = $startOfFirstWeek->copy()->addWeeks($w);
                $endOfWeek = $startOfWeek->copy()->addDays(5); // Senin - Sabtu
                
                $daysOfWeek = [];
                for ($i = 0; $i < 6; $i++) {
                    $date = $startOfWeek->copy()->addDays($i)->locale('id');
                    $daysOfWeek[] = [
                        'tanggal' => $date->format('Y-m-d'),
                        'hari' => $date->translatedFormat('l'),
                        'tgl_format' => $date->format('d/m')
                    ];
                }
                
                $weeks[] = [
                    'start_indo' => $startOfWeek->translatedFormat('d M Y'),
                    'end_indo' => $endOfWeek->translatedFormat('d M Y'),
                    'days' => $daysOfWeek
                ];
            }

            // Ambil data absensi untuk rentang 4 minggu tersebut
            $firstDate = $weeks[0]['days'][0]['tanggal'];
            $lastDate = $weeks[3]['days'][5]['tanggal'];

            $absensiData = Absensi::where('jadwal_id', $jadwal_id)
                ->whereBetween('tanggal', [$firstDate, $lastDate])
                ->get();

            $absensiMingguan = [];
            foreach ($absensiData as $item) {
                // Gunakan user_id
                $absensiMingguan[$item->user_id][$item->tanggal] = $item->status;
            }

            return view('admin.jadwal.rekap', compact(
                'jadwal', 'siswaList', 'tanggal', 'mode', 
                'weeks', 'absensiMingguan'
            ));
        }

        // MODE REKAP HARIAN (DEFAULT)
        $absensi = Absensi::where('jadwal_id', $jadwal_id)
            ->where('tanggal', $tanggal)
            ->get()
            ->keyBy('user_id'); 

        $statHadir = $absensi->where('status', 'Hadir')->count(); 
        $statIzinSakit = $absensi->whereIn('status', ['Izin', 'Sakit'])->count();
        $statAlpa = $absensi->where('status', 'Alpa')->count();
        $totalSiswa = $siswaList->count();

        return view('admin.jadwal.rekap', compact(
            'jadwal', 'siswaList', 'absensi', 'tanggal', 'mode',
            'statHadir', 'statIzinSakit', 'statAlpa', 'totalSiswa'
        ));
    }

    // Menyimpan atau memperbarui data absensi harian
    public function store(Request $request, $jadwal_id)
    {
        $request->validate([
            'tanggal' => 'required|date',
            'absensi' => 'required|array',
        ]);

        $tanggal = $request->tanggal;

        if ($request->has('absensi')) {
            foreach ($request->absensi as $user_id => $data) {
                Absensi::updateOrCreate(
                    [
                        'jadwal_id' => $jadwal_id,
                        'user_id'   => $user_id,
                        'tanggal'   => $tanggal,
                    ],
                    [
                        'status'     => $data['status'],
                        'keterangan' => $data['keterangan'] ?? null,
                    ]
                );
            }
        }

        return redirect()->back()->with('success', 'Data absensi tanggal ' . date('d/m/Y', strtotime($tanggal)) . ' berhasil disimpan!');
    }

    // Menampilkan cetakan lembar absensi
    public function cetak($jadwal_id, Request $request)
    {
        Carbon::setLocale('id');

        $jadwal = Jadwal::with('kelas')->findOrFail($jadwal_id);
        $mode = $request->get('mode', 'harian');
        $tanggal = $request->get('tanggal', date('Y-m-d'));

        $nama_kelas = $jadwal->kelas ? $jadwal->kelas->nama_kelas : '';
        $siswaList = User::where('role', 'ortu')
            ->where('kelas', $nama_kelas)
            ->get();

        if ($mode === 'mingguan') {
            $carbonDate = Carbon::parse($tanggal)->locale('id');
            $startOfWeek = $carbonDate->copy()->startOfWeek(Carbon::MONDAY);
            $endOfWeek = $carbonDate->copy()->startOfWeek(Carbon::MONDAY)->addDays(5);

            $daysOfWeek = [];
            for ($i = 0; $i < 6; $i++) {
                $date = $startOfWeek->copy()->addDays($i)->locale('id');
                $daysOfWeek[] = [
                    'tanggal' => $date->format('Y-m-d'),
                    'hari' => $date->translatedFormat('l'),
                    'tgl_format' => $date->format('d/m')
                ];
            }

            $absensiData = Absensi::where('jadwal_id', $jadwal_id)
                ->whereBetween('tanggal', [$startOfWeek->format('Y-m-d'), $endOfWeek->format('Y-m-d')])
                ->get();

            $absensiMingguan = [];
            foreach ($absensiData as $item) {
                $absensiMingguan[$item->user_id][$item->tanggal] = $item->status;
            }

            return view('admin.jadwal.cetak-absensi', compact(
                'jadwal', 'siswaList', 'tanggal', 'mode',
                'startOfWeek', 'endOfWeek', 'daysOfWeek', 'absensiMingguan'
            ));
        }

        $absensi = Absensi::where('jadwal_id', $jadwal_id)
            ->where('tanggal', $tanggal)
            ->get()
            ->keyBy('user_id');

        return view('admin.jadwal.cetak-absensi', compact('jadwal', 'siswaList', 'absensi', 'tanggal', 'mode'));
    }

    public function exportExcelAbsensi($jadwal_id, Request $request)
    {
        $jadwal = \App\Models\Jadwal::findOrFail($jadwal_id);
        $mode = $request->query('mode', 'harian');
        $tanggal = $request->query('tanggal', date('Y-m-d'));
        
        $namaKelas = $jadwal->kelas->nama_kelas ?? 'Tanpa_Kelas';
        $namaMapel = \App\Models\MataPelajaran::find($jadwal->mapel_id)->nama_mapel ?? 'Mapel';
        
        // Anda bisa membuat class Export terpisah, tapi untuk solusi cepat 
        // kita bisa mendownload view cetak-absensi sebagai file xls (Excel 2003/XML)
        
        $fileName = "Absensi_{$mode}_{$namaKelas}_{$namaMapel}_{$tanggal}.xls";
        
        header("Content-type: application/vnd-ms-excel");
        header("Content-Disposition: attachment; filename=$fileName");
        
        // Ambil semua data yang sama dengan fungsi cetak
        $siswaList = \App\Models\User::where('role', 'ortu')
                ->whereRaw('LOWER(kelas) = ?', [strtolower(trim($namaKelas))])
                ->get();
                
        // (Sisa data absensi menyesuaikan dengan yang ada di fungsi cetak Anda)
        // Jika Anda ingin ekspor Excel yang rapi secara native, sangat disarankan membuat
        // php artisan make:export AbsensiExport --model=Absensi
    }
}