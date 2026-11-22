<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Data Guru - SD Gembala Baik 1</title>
    <style>
        @page { size: A4 portrait; margin: 12mm 15mm; }
        body { font-family: 'Times New Roman', Times, serif; font-size: 11pt; color: #000; background: #f8fafc; margin: 0; padding: 20px; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .document-container { max-width: 800px; margin: 0 auto; background: #fff; padding: 30px 40px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); }
        .action-bar { background: #1e293b; padding: 12px 20px; border-radius: 12px; margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; max-width: 800px; margin: 0 auto 25px auto;}
        .action-bar span { color: #ffffff; font-family: Arial, sans-serif; font-size: 13px; font-weight: 600; }
        .btn-print { background: #2563eb; color: #ffffff; border: none; padding: 8px 18px; border-radius: 8px; font-family: Arial, sans-serif; font-size: 13px; font-weight: 700; cursor: pointer; transition: background 0.3s;}
        .btn-print:hover { background: #1d4ed8; }
        .kop-table { width: 100%; border-collapse: collapse; border-bottom: 3px double #000; padding-bottom: 12px; margin-bottom: 20px; }
        .kop-logo-cell { width: 90px; text-align: left; }
        .kop-logo-cell img { width: 80px; height: auto; }
        .kop-text-cell { text-align: center; }
        .kop-text-cell h3 { margin: 0 0 3px 0; font-size: 13pt; font-weight: normal; text-transform: uppercase;}
        .kop-text-cell h2 { margin: 0 0 5px 0; font-size: 17pt; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;}
        .kop-text-cell p { margin: 2px 0; font-size: 9.5pt; font-style: italic; }
        .judul-laporan { text-align: center; margin-bottom: 25px; font-size: 14pt; font-weight: bold; text-decoration: underline; letter-spacing: 0.5px;}
        .data-table { width: 100%; border-collapse: collapse; margin-bottom: 25px; font-size: 10.5pt; }
        .data-table th, .data-table td { border: 1px solid #000; padding: 8px 10px; }
        .data-table th { background-color: #e2e8f0 !important; font-weight: bold; text-align: center; text-transform: uppercase; font-size: 10pt;}
        .ttd-wrapper { width: 100%; margin-top: 40px; display: table; page-break-inside: avoid; }
        .ttd-box { display: table-cell; width: 40%; float: right; text-align: center; font-size: 11pt; }
        @media print { body { background: #fff; padding: 0; } .document-container { box-shadow: none; padding: 0; } .no-print { display: none !important; } }
    </style>
</head>
<body onload="window.print()">

    <div class="action-bar no-print">
        <span>📄 Dokumen Pratinjau Cetak Data Guru</span>
        <button onclick="window.print()" class="btn-print">🖨️ Cetak / Simpan PDF</button>
    </div>

    <div class="document-container">
        <table class="kop-table">
            <tr>
                <td class="kop-logo-cell"><img src="{{ asset('images/logogb1.png') }}" onerror="this.src='{{ asset('logogb1.png') }}'"></td>
                <td class="kop-text-cell">
                    <h3>YAYASAN GEMBALA BAIK</h3>
                    <h2>SD GEMBALA BAIK 1 PONTIANAK</h2>
                    <p>Jalan Jendral Ahmad Yani No. 5, Kota Pontianak, Kalimantan Barat</p>
                    <p>Email: sdgembalabaik1ptk@gmail.com | Website: sdgembalabaik1.sch.id</p>
                </td>
                <td class="kop-logo-cell" style="visibility: hidden;"><img src="{{ asset('images/logogb1.png') }}" style="width: 80px;"></td>
            </tr>
        </table>

        <div class="judul-laporan">LAPORAN DATA TENAGA PENDIDIK</div>

        <table class="data-table">
            <thead>
                <tr>
                    <th width="5%">No</th>
                    <th width="35%">Nama Lengkap & NUPTK</th>
                    <th width="20%">Mata Pelajaran</th>
                    <th width="15%">Wali Kelas</th>
                    <th width="25%">Riwayat Pendidikan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($gurus as $index => $guru)
                    <tr>
                        <td style="text-align: center;">{{ $index + 1 }}</td>
                        <td>
                            <strong>{{ $guru->name }}</strong><br>
                            <span style="font-size: 9pt;">NUPTK: {{ $guru->username }}</span>
                        </td>
                        <td style="text-align: center;">{{ $guru->mata_pelajaran ?? '-' }}</td>
                        <td style="text-align: center;">{{ $guru->wali_kelas ? 'Kelas ' . $guru->wali_kelas : '-' }}</td>
                        <td>{{ $guru->riwayat_pendidikan ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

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