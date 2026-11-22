<!DOCTYPE html>
<html lang="id">
<head>
    <title>Cetak Rapor - {{ $siswa->name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            body { background: white; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .no-print { display: none; }
        }
    </style>
</head>
<body class="bg-slate-100 p-8 text-black" onload="window.print()">

    <!-- Tombol Cetak & Kembali -->
    <div class="max-w-4xl mx-auto mb-6 flex justify-between no-print">
        <button onclick="window.close()" class="px-4 py-2 bg-slate-300 text-slate-700 font-bold rounded">Tutup</button>
        <button onclick="window.print()" class="px-4 py-2 bg-blue-600 text-white font-bold rounded shadow">Print (Ctrl+P)</button>
    </div>

    <!-- Kertas Rapor (A4) -->
    <div class="max-w-4xl mx-auto bg-white p-12 border border-slate-300 shadow-xl">
        
        <!-- Header (Kop Surat) -->
        <div class="text-center border-b-2 border-black pb-4 mb-8">
            <h1 class="text-2xl font-black uppercase tracking-widest">Sekolah Dasar Gembala Baik 1</h1>
            <p class="text-sm font-semibold">Laporan Penilaian Hasil Belajar Peserta Didik (e-Rapor)</p>
            <p class="text-sm mt-1">Tahun Ajaran: {{ $ta_aktif->nama_tahun ?? '-' }} / Semester: {{ $ta_aktif->semester ?? '-' }}</p>
        </div>

        <!-- Identitas Siswa -->
        <table class="w-full text-sm font-bold mb-8">
            <tr>
                <td class="w-32 py-1">Nama Siswa</td><td class="w-4">:</td><td>{{ $siswa->name }}</td>
                <td class="w-32 py-1 text-right">Ruang Kelas</td><td class="w-4 text-center">:</td><td class="text-right">{{ $siswa->kelas ?? '-' }}</td>
            </tr>
            <tr>
                <td class="py-1">NISN</td><td>:</td><td>{{ $siswa->username }}</td>
                <td class="py-1 text-right">Dicetak Tanggal</td><td class="text-center">:</td><td class="text-right">{{ date('d M Y') }}</td>
            </tr>
        </table>

        <!-- Tabel Nilai -->
        <table class="w-full border-collapse border border-black text-sm text-center">
            <thead>
                <tr class="bg-gray-100">
                    <th class="border border-black py-2 w-12">No</th>
                    <th class="border border-black py-2 text-left px-4">Mata Pelajaran</th>
                    <th class="border border-black py-2 w-24">Nilai Akhir</th>
                    <th class="border border-black py-2 w-24">Predikat</th>
                    <th class="border border-black py-2 text-left px-4 w-1/3">Deskripsi Kemajuan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($nilais as $index => $nilai)
                    <tr>
                        <td class="border border-black py-2">{{ $index + 1 }}</td>
                        <td class="border border-black py-2 text-left px-4 font-bold">{{ $nilai->mata_pelajaran }}</td>
                        <td class="border border-black py-2 font-black">{{ $nilai->nilai_akhir }}</td>
                        <td class="border border-black py-2 font-black">{{ $nilai->predikat }}</td>
                        <td class="border border-black py-2 text-left px-4 text-xs italic">{{ $nilai->deskripsi ?? 'Telah mengikuti pembelajaran dengan baik.' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="border border-black py-6 text-gray-500">Nilai belum diinput oleh pihak sekolah.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <!-- Tanda Tangan -->
        <div class="flex justify-between mt-20 text-center font-bold text-sm">
            <div>
                <p>Orang Tua / Wali Siswa</p>
                <br><br><br><br>
                <p class="border-b border-black w-48 inline-block"></p>
            </div>
            <div>
                <p>Wali Kelas</p>
                <br><br><br><br>
                <p class="border-b border-black w-48 inline-block"></p>
            </div>
        </div>

    </div>
</body>
</html>