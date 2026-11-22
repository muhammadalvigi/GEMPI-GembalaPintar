<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Data Siswa - Kelas {{ $kelasAktif }}</title>
    <style>
        @page { size: A4 portrait; margin: 12mm 15mm; }
        body { font-family: 'Times New Roman', Times, serif; font-size: 11pt; color: #000; background: #f8fafc; margin: 0; padding: 20px; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .document-container { max-width: 800px; margin: 0 auto; background: #fff; padding: 30px 40px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); }
        .action-bar { background: #1e293b; padding: 12px 20px; border-radius: 12px; margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; max-width: 800px; margin: 0 auto 25px auto; }
        .action-bar span { color: #ffffff; font-family: Arial, sans-serif; font-size: 13px; font-weight: 600; }
        .btn-print { background: #2563eb; color: #ffffff; border: none; padding: 8px 18px; border-radius: 8px; font-family: Arial, sans-serif; font-size: 13px; font-weight: 700; cursor: pointer; transition: background 0.3s; }
        .btn-print:hover { background: #1d4ed8; }
        .kop-table { width: 100%; border-collapse: collapse; border-bottom: 3px double #000; padding-bottom: 12px; margin-bottom: 20px; }
        .kop-logo-cell { width: 90px; text-align: left; }
        .kop-logo-cell img { width: 80px; height: auto; display: block; }
        .kop-text-cell { text-align: center; }
        .kop-text-cell h3 { margin: 0 0 3px 0; font-size: 13pt; font-weight: normal; text-transform: uppercase; }
        .kop-text-cell h2 { margin: 0 0 5px 0; font-size: 17pt; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; }
        .kop-text-cell p { margin: 2px 0; font-size: 9.5pt; font-style: italic; }
        .judul-laporan { text-align: center; margin-bottom: 20px; }
        .judul-laporan h4 { margin: 0; font-size: 14pt; text-transform: uppercase; text-decoration: underline; letter-spacing: 0.5px; }
        .info-bar { background-color: #f1f5f9; padding: 10px 15px; border-radius: 6px; border: 1px solid #cbd5e1; margin-bottom: 20px; font-size: 10.5pt; }
        .data-table { width: 100%; border-collapse: collapse; margin-bottom: 25px; font-size: 10.5pt; }
        .data-table th, .data-table td { border: 1px solid #000; padding: 8px 10px; }
        .data-table th { background-color: #e2e8f0 !important; text-transform: uppercase; font-size: 10pt; font-weight: bold; text-align: center; }
        .text-center { text-align: center; }
        .ttd-wrapper { width: 100%; margin-top: 40px; display: table; page-break-inside: avoid; }
        .ttd-box { display: table-cell; width: 40%; float: right; text-align: center; font-size: 11pt; }
        @media print { body { background: #fff; padding: 0; } .document-container { box-shadow: none; padding: 0; } .no-print { display: none !important; } }
    </style>
</head>
<body onload="window.print()">

    <!-- Bar Aksi -->
    <div class="action-bar no-print">
        <span>📄 Dokumen Pratinjau Cetak Data Siswa</span>
        <button onclick="window.print()" class="btn-print">🖨️ Cetak / Simpan PDF</button>
    </div>

    <div class="document-container">
        <!-- KOP SURAT SD GEMBALA BAIK 1 -->
        <table class="kop-table">
            <tr>
                <td class="kop-logo-cell">
                    <img src="{{ asset('images/logogb1.png') }}" onerror="this.src='{{ asset('logogb1.png') }}'">
                </td>
                <td class="kop-text-cell">
                    <h3>YAYASAN GEMBALA BAIK</h3>
                    <h2>SD GEMBALA BAIK 1 PONTIANAK</h2>
                    <p>Jalan Jendral Ahmad Yani No. 5, Kota Pontianak, Kalimantan Barat</p>
                    <p>Email: sdgembalabaik1ptk@gmail.com | Website: sdgembalabaik1.sch.id</p>
                </td>
                <td class="kop-logo-cell" style="visibility: hidden;">
                    <img src="{{ asset('images/logogb1.png') }}" style="width: 80px;">
                </td>
            </tr>
        </table>

        <!-- Judul Laporan -->
        <div class="judul-laporan">
            <h4>LAPORAN REKAPITULASI DATA SISWA</h4>
        </div>

        <!-- Info Kelas & Tahun Ajaran -->
        <div class="info-bar">
            <table width="100%" border="0" style="border-collapse: collapse;">
                <tr>
                    <td width="15%"><strong>Ruang Kelas</strong></td>
                    <td width="2%">:</td>
                    <td width="33%">{{ $kelasAktif === 'Semua Kelas' ? 'Keseluruhan Kelas' : 'Kelas ' . $kelasAktif }}</td>
                    
                    <td width="15%"><strong>Tahun Ajaran</strong></td>
                    <td width="2%">:</td>
                    <td width="33%">2026/2027 (Semester Ganjil)</td>
                </tr>
                <tr>
                    <td><strong>Total Siswa</strong></td>
                    <td>:</td>
                    <td>{{ $siswas->count() }} Orang</td>
                    
                    <td><strong>Tanggal Cetak</strong></td>
                    <td>:</td>
                    <td>{{ \Carbon\Carbon::now()->locale('id')->translatedFormat('d F Y') }}</td>
                </tr>
            </table>
        </div>

        <!-- Tabel Data Utama -->
        <table class="data-table">
            <thead>
                <tr>
                    <th width="5%">No</th>
                    <th width="35%">Nama Lengkap Siswa</th>
                    <th width="20%">NISN / Username</th>
                    <th width="12%">Kelas</th>
                    <th width="28%">Email Kontak</th>
                </tr>
            </thead>
            <tbody>
                @forelse($siswas as $index => $siswa)
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td><strong>{{ $siswa->name }}</strong></td>
                        <td class="text-center">{{ $siswa->username }}</td>
                        <td class="text-center font-bold">{{ $siswa->kelas ?? '-' }}</td>
                        <td>{{ $siswa->email }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-4">Belum ada data siswa di kelas ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <!-- Tanda Tangan -->
        <div class="ttd-wrapper">
            <div class="ttd-box">
                <p>Pontianak, {{ \Carbon\Carbon::now()->locale('id')->translatedFormat('d F Y') }}</p>
                <p>Administrator Sistem,</p>
                <br><br><br><br>
                <p style="text-decoration: underline; margin-bottom: 2px;"><strong>{{ auth()->user()->name ?? 'Administrator' }}</strong></p>
            </div>
        </div>
    </div>

</body>
</html>