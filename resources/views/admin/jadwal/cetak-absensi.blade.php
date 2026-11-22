<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Absensi {{ ucfirst($mode) }} - Kelas {{ $jadwal->kelas->nama_kelas ?? 'Belum Diatur' }}</title>
    <style>
        @page {
            size: {{ $mode === 'mingguan' ? 'A4 landscape' : 'A4 portrait' }};
            margin: 12mm 15mm;
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 11pt;
            color: #000;
            background: #fff;
            margin: 0;
            padding: 0;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .action-bar {
            background: #1e293b;
            padding: 12px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        .action-bar span {
            color: #ffffff;
            font-family: Arial, sans-serif;
            font-size: 13px;
            font-weight: 600;
        }
        .btn-print {
            background: #2563eb;
            color: #ffffff;
            border: none;
            padding: 8px 18px;
            border-radius: 8px;
            font-family: Arial, sans-serif;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
        }

        .kop-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 3px double #000;
            padding-bottom: 8px;
            margin-bottom: 15px;
        }
        .kop-table td {
            padding: 0;
            vertical-align: middle;
        }
        .kop-logo-cell {
            width: 85px;
            text-align: left;
        }
        .kop-logo-cell img {
            width: 75px;
            height: auto;
            display: block;
        }
        .kop-text-cell {
            text-align: center;
        }
        .kop-text-cell h3 {
            margin: 0;
            font-size: 12pt;
            font-weight: normal;
            text-transform: uppercase;
        }
        .kop-text-cell h2 {
            margin: 2px 0;
            font-size: 16pt;
            font-weight: bold;
            text-transform: uppercase;
        }
        .kop-text-cell p {
            margin: 1px 0;
            font-size: 9pt;
            font-style: italic;
        }

        .judul-laporan {
            text-align: center;
            margin-bottom: 15px;
        }
        .judul-laporan h4 {
            margin: 0;
            font-size: 13pt;
            text-transform: uppercase;
            text-decoration: underline;
        }
        .judul-laporan p {
            margin: 4px 0 0 0;
            font-size: 10pt;
            font-weight: bold;
        }

        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
            font-size: 10pt;
        }
        .info-table td {
            padding: 3px 4px;
            vertical-align: top;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
            font-size: 10pt;
        }
        .data-table th, .data-table td {
            border: 1px solid #000;
            padding: 6px 8px;
        }
        .data-table th {
            background-color: #f1f5f9 !important;
            text-transform: uppercase;
            font-size: 9pt;
            font-weight: bold;
            text-align: center;
        }
        .text-center { text-align: center; }

        .ttd-wrapper {
            width: 100%;
            margin-top: 25px;
            display: table;
            page-break-inside: avoid;
        }
        .ttd-box {
            display: table-cell;
            width: 40%;
            float: right;
            text-align: center;
            font-size: 10pt;
        }

        @media print {
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body onload="window.print()">

    <div class="action-bar no-print">
        <span>📄 Dokumen Pratinjau Cetak Absensi {{ ucfirst($mode) }}</span>
        <button onclick="window.print()" class="btn-print">
            🖨️ Cetak Dokumen / Simpan PDF
        </button>
    </div>

    <!-- KOP SURAT SD GEMBALA BAIK 1 -->
    <table class="kop-table">
        <tr>
            <td class="kop-logo-cell">
                <img src="{{ asset('images/logogb1.png') }}" alt="Logo SD Gembala Baik 1" onerror="this.src='{{ asset('logogb1.png') }}'">
            </td>
            <td class="kop-text-cell">
                <h3>YAYASAN GEMBALA BAIK</h3>
                <h2>SD GEMBALA BAIK 1 PONTIANAK</h2>
                <p>Jalan Jendral Ahmad Yani No. 5, Kota Pontianak, Kalimantan Barat</p>
                <p>Email: sdgembalabaik1ptk@gmail.com | Website: sdgembalabaik1.sch.id</p>
            </td>
            <td class="kop-logo-cell" style="visibility: hidden;">
                <img src="{{ asset('images/logogb1.png') }}" style="width: 75px;">
            </td>
        </tr>
    </table>

    @php
        // Helper penerjemah nama hari manual
        $mapHariIndo = [
            'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu'
        ];
        $carbonTgl = \Carbon\Carbon::parse($tanggal)->locale('id');
        $namaHariIndo = $mapHariIndo[$carbonTgl->format('l')] ?? $carbonTgl->translatedFormat('l');

        // Pastikan $siswaList selalu terisi (Fallback pencarian data siswa)
        if (!isset($siswaList) || count($siswaList) === 0) {
            $siswaList = \App\Models\User::where('role', 'ortu')
                ->whereRaw('LOWER(kelas) = ?', [strtolower(trim($jadwal->kelas->nama_kelas ?? ''))])
                ->get();
        }
    @endphp

    @if($mode === 'harian')
        <!-- MODE HARIAN -->
        <div class="judul-laporan">
            <h4>LAPORAN ABSENSI HARIAN SISWA</h4>
            <p>Hari & Tanggal: {{ $namaHariIndo }}, {{ $carbonTgl->translatedFormat('d F Y') }}</p>
        </div>

        <table class="info-table">
            <tr>
                <td width="16%"><strong>Mata Pelajaran</strong></td>
                <td width="2%">:</td>
                <!-- PERBAIKAN: Pemanggilan relasi Mapel -->
                <td width="32%">{{ \App\Models\MataPelajaran::find($jadwal->mapel_id)->nama_mapel ?? '-' }}</td>
                <td width="16%"><strong>Kelas</strong></td>
                <td width="2%">:</td>
                <td width="32%">Kelas {{ $jadwal->kelas->nama_kelas ?? '-' }}</td>
            </tr>
            <tr>
                <td><strong>Guru Pengampu</strong></td>
                <td>:</td>
                <td>{{ $jadwal->guru->name ?? '-' }}</td>
                <td><strong>Waktu Pelajaran</strong></td>
                <td>:</td>
                <td>{{ date('H:i', strtotime($jadwal->jam_mulai)) }} - {{ date('H:i', strtotime($jadwal->jam_selesai)) }} WIB</td>
            </tr>
        </table>

        <table class="data-table">
            <thead>
                <tr>
                    <th width="5%">No</th>
                    <th width="18%">Nomor Induk / ID</th>
                    <th width="40%">Nama Siswa</th>
                    <th width="15%">Status Kehadiran</th>
                    <th width="22%">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($siswaList as $index => $siswa)
                    @php
                        // Cek data absen harian dengan fallback ke database
                        $st = $absensi[$siswa->id]->status ?? null;
                        $ket = $absensi[$siswa->id]->keterangan ?? '-';
                        
                        if (!$st) {
                            $cekAbsenHarian = \Illuminate\Support\Facades\DB::table('absensi')
                                ->where('jadwal_id', $jadwal->id)
                                ->where('user_id', $siswa->id)
                                ->whereDate('tanggal', $tanggal)
                                ->first();
                            if ($cekAbsenHarian) {
                                $st = strtolower($cekAbsenHarian->status);
                                $ket = $cekAbsenHarian->keterangan ?? '-';
                            } else {
                                $st = 'belum absen';
                            }
                        } else {
                            $st = strtolower($st);
                        }
                    @endphp
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td class="text-center">{{ $siswa->username ?? '-' }}</td>
                        <td><strong>{{ $siswa->name }}</strong></td>
                        <td class="text-center font-bold" style="text-transform: uppercase;">
                            @if($st == 'hadir') Hadir
                            @elseif($st == 'izin') Izin
                            @elseif($st == 'sakit') Sakit
                            @elseif($st == 'alpa') Alpa
                            @else Belum Absen
                            @endif
                        </td>
                        <td>{{ $ket }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center">Belum ada data siswa di kelas ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

    @else
        <!-- MODE MINGGUAN -->
        <div class="judul-laporan">
            <h4>LAPORAN REKAPITULASI ABSENSI MINGGUAN</h4>
            <p>Periode Pekan: {{ \Carbon\Carbon::parse($startOfWeek)->locale('id')->translatedFormat('d F Y') }} s/d {{ \Carbon\Carbon::parse($endOfWeek)->locale('id')->translatedFormat('d F Y') }}</p>
        </div>

        <table class="info-table">
            <tr>
                <td width="14%"><strong>Mata Pelajaran</strong></td>
                <td width="2%">:</td>
                <!-- PERBAIKAN: Pemanggilan relasi Mapel -->
                <td width="34%">{{ \App\Models\MataPelajaran::find($jadwal->mapel_id)->nama_mapel ?? '-' }}</td>
                <td width="14%"><strong>Kelas</strong></td>
                <td width="2%">:</td>
                <td width="34%">Kelas {{ $jadwal->kelas->nama_kelas ?? '-' }}</td>
            </tr>
            <tr>
                <td><strong>Guru Pengampu</strong></td>
                <td>:</td>
                <td>{{ $jadwal->guru->name ?? '-' }}</td>
                <td><strong>Tahun Ajaran</strong></td>
                <td>:</td>
                <td>2026/2027 - Semester Ganjil</td>
            </tr>
        </table>

        <table class="data-table">
            <thead>
                <tr>
                    <th width="4%">No</th>
                    <th width="14%">Nomor Induk / ID</th>
                    <th width="28%">Nama Siswa</th>
                    @foreach($daysOfWeek as $d)
                        @php
                            $hariIndo = $mapHariIndo[\Carbon\Carbon::parse($d['tanggal'])->format('l')] ?? $d['hari'];
                        @endphp
                        <th width="7%">
                            {{ $hariIndo }}<br>
                            <span style="font-weight: normal; font-size: 8pt;">{{ $d['tgl_format'] }}</span>
                        </th>
                    @endforeach
                    <th width="12%">Total (H/I/S/A)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($siswaList as $index => $siswa)
                    @php
                        $cntH = 0; $cntI = 0; $cntS = 0; $cntA = 0;
                    @endphp
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td class="text-center">{{ $siswa->username ?? '-' }}</td>
                        <td><strong>{{ $siswa->name }}</strong></td>

                        @foreach($daysOfWeek as $d)
                            @php
                                $st = null;
                                
                                // 1. Coba ambil dari array controller jika formatnya sesuai
                                if(isset($absensiMingguan[$siswa->id][$d['tanggal']])) {
                                    $st = strtolower($absensiMingguan[$siswa->id][$d['tanggal']]);
                                } else {
                                    // 2. Fallback: Cari langsung ke database absensi
                                    $cekAbsen = \Illuminate\Support\Facades\DB::table('absensi')
                                        ->where('jadwal_id', $jadwal->id)
                                        ->where('user_id', $siswa->id)
                                        ->whereDate('tanggal', $d['tanggal'])
                                        ->first();
                                    
                                    if($cekAbsen) {
                                        $st = strtolower($cekAbsen->status);
                                    }
                                }

                                // Kalkulasi Total
                                if ($st == 'hadir') $cntH++;
                                elseif ($st == 'izin') $cntI++;
                                elseif ($st == 'sakit') $cntS++;
                                elseif ($st == 'alpa') $cntA++;
                            @endphp
                            <td class="text-center font-bold">
                                @if($st == 'hadir') H
                                @elseif($st == 'izin') I
                                @elseif($st == 'sakit') S
                                @elseif($st == 'alpa') A
                                @else -
                                @endif
                            </td>
                        @endforeach

                        <td class="text-center font-bold" style="font-size: 9pt;">
                            {{ $cntH }}H / {{ $cntI }}I / {{ $cntS }}S / {{ $cntA }}A
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center">Belum ada data siswa di kelas ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div style="font-size: 9pt; margin-bottom: 15px;">
            <strong>Keterangan Simbol:</strong> H = Hadir, I = Izin, S = Sakit, A = Alpa, - = Belum Ada Data / Tidak Ada Jadwal.
        </div>
    @endif

    <!-- TANDA TANGAN -->
    <div class="ttd-wrapper">
        <div class="ttd-box">
            <p>Pontianak, {{ $carbonTgl->translatedFormat('d F Y') }}</p>
            <p>Guru Pengampu / Wali Kelas,</p>
            <br><br><br>
            <p><strong>( {{ $jadwal->guru->name ?? '................................' }} )</strong></p>
        </div>
    </div>

</body>
</html>