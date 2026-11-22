@extends('layouts.guru')
@section('title', 'Buku Nilai Elektronik')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-800">Buku Nilai Elektronik (e-Rapor)</h1>
        <p class="text-sm text-gray-500 font-medium">Formulasi Kuantitatif: Tugas (30%) + UTS (30%) + UAS (40%) = Nilai Akhir & Predikat Kualitatif.</p>
    </div>

    <!-- Filter Jadwal -->
    <div class="bg-white p-6 rounded-3xl border border-gray-100 shadow-sm mb-6">
        <form action="{{ route('guru.buku-nilai') }}" method="GET" class="flex flex-col md:flex-row gap-4 items-end">
            <div class="w-full md:w-3/4">
                <label class="block text-xs font-bold text-gray-500 uppercase mb-2">Pilih Kelas / Jadwal</label>
                <select name="jadwal_id" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-3 text-sm font-bold text-gray-700 focus:ring-2 focus:ring-primary outline-none" required>
                    <option value="" disabled {{ !$jadwalPilih ? 'selected' : '' }}>-- Silakan Pilih Jadwal --</option>
                    @foreach($jadwals as $j)
                        @php
                            $namaMapel = \App\Models\MataPelajaran::find($j->mapel_id)->nama_mapel ?? 'Belum Diatur';
                        @endphp
                        <option value="{{ $j->id }}" {{ ($jadwalPilih && $jadwalPilih->id == $j->id) ? 'selected' : '' }}>
                            Kelas {{ $j->kelas->nama_kelas ?? '-' }} - {{ $namaMapel }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="w-full md:w-1/4">
                <button type="submit" class="w-full bg-primary hover:bg-blue-700 text-white font-bold py-3 rounded-xl transition-all shadow-md">
                    <i class="fa-solid fa-search mr-1"></i> Buka Buku Nilai
                </button>
            </div>
        </form>
    </div>

    @if($jadwalPilih)
    @php
        $namaMapelPilih = \App\Models\MataPelajaran::find($jadwalPilih->mapel_id)->nama_mapel ?? 'Belum Diatur';
    @endphp
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-4 border-b border-gray-100 bg-blue-50/50 flex justify-between items-center">
            <div>
                <h3 class="font-black text-gray-800 text-sm">Lembar Penilaian: Kelas {{ $jadwalPilih->kelas->nama_kelas ?? '-' }} - {{ $namaMapelPilih }}</h3>
                <p class="text-[11px] font-bold text-primary mt-1"><i class="fa-solid fa-circle-info"></i> Masukkan nilai 0-100. Nilai Akhir akan dihitung otomatis.</p>
            </div>
            <button class="bg-primary hover:bg-blue-700 text-white px-5 py-2.5 rounded-xl text-sm font-bold transition shadow-md flex items-center">
                <i class="fa-solid fa-floppy-disk mr-2"></i> Simpan Permanen
            </button>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[900px]">
                <thead>
                    <tr class="text-gray-500 text-[11px] uppercase tracking-wider bg-white border-b border-gray-200">
                        <th class="py-4 px-4 font-bold w-12 text-center border-r border-gray-100">No</th>
                        <th class="py-4 px-4 font-bold min-w-[200px] border-r border-gray-100">Nama Siswa</th>
                        <th class="py-4 px-3 font-bold text-center border-r border-gray-100" title="Rata-Rata Tugas/Ulangan Harian">Rata-Rata Tugas<br><span class="text-[9px] text-gray-400">(Bobot 30%)</span></th>
                        <th class="py-4 px-3 font-bold text-center border-r border-gray-100 bg-blue-50/30">Nilai UTS<br><span class="text-[9px] text-gray-400">(Bobot 30%)</span></th>
                        <th class="py-4 px-3 font-bold text-center border-r border-gray-100 bg-blue-50/30">Nilai UAS<br><span class="text-[9px] text-gray-400">(Bobot 40%)</span></th>
                        <th class="py-4 px-4 font-black text-center text-primary bg-gray-50 border-r border-gray-100">Nilai Akhir<br><span class="text-[9px] text-gray-400">(Kuantitatif)</span></th>
                        <th class="py-4 px-4 font-bold text-center">Predikat<br><span class="text-[9px] text-gray-400">(Kualitatif)</span></th>
                    </tr>
                </thead>
                <tbody class="text-sm">
                    @forelse($siswaList as $index => $siswa)
                        <tr class="border-b border-gray-50 hover:bg-gray-50 transition-colors">
                            <td class="py-3 px-4 font-bold text-gray-400 text-center border-r border-gray-50">{{ $index + 1 }}</td>
                            <td class="py-3 px-4 border-r border-gray-50">
                                <p class="font-bold text-gray-800 text-sm">{{ $siswa->name }}</p>
                                <p class="text-[10px] text-gray-400 font-medium">NIS: {{ $siswa->username }}</p>
                            </td>
                            <td class="py-3 px-2 border-r border-gray-50 text-center">
                                <input type="number" id="tugas_{{ $siswa->id }}" oninput="hitungNilai('{{ $siswa->id }}')" class="w-16 text-center bg-white border border-gray-200 rounded-lg py-1.5 focus:border-primary focus:ring-1 focus:ring-primary outline-none font-bold text-gray-700 text-xs" min="0" max="100">
                            </td>
                            <td class="py-3 px-2 border-r border-gray-50 text-center bg-blue-50/10">
                                <input type="number" id="uts_{{ $siswa->id }}" oninput="hitungNilai('{{ $siswa->id }}')" class="w-16 text-center bg-white border border-blue-200 rounded-lg py-1.5 focus:border-primary outline-none font-bold text-gray-700 text-xs" min="0" max="100">
                            </td>
                            <td class="py-3 px-2 border-r border-gray-50 text-center bg-blue-50/10">
                                <input type="number" id="uas_{{ $siswa->id }}" oninput="hitungNilai('{{ $siswa->id }}')" class="w-16 text-center bg-white border border-blue-200 rounded-lg py-1.5 focus:border-primary outline-none font-bold text-gray-700 text-xs" min="0" max="100">
                            </td>
                            <td class="py-3 px-4 text-center border-r border-gray-50 bg-gray-50/80">
                                <span id="akhir_{{ $siswa->id }}" class="font-black text-gray-800 text-base">0.0</span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span id="predikat_{{ $siswa->id }}" class="bg-gray-100 text-gray-500 text-[10px] font-bold px-3 py-1.5 rounded-full whitespace-nowrap">-</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-gray-400 text-xs font-bold">Belum ada siswa terdaftar di kelas ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Script Perhitungan Otomatis -->
    <script>
        function hitungNilai(id) {
            let tugas = parseFloat(document.getElementById('tugas_' + id).value) || 0;
            let uts = parseFloat(document.getElementById('uts_' + id).value) || 0;
            let uas = parseFloat(document.getElementById('uas_' + id).value) || 0;
            
            let nilaiAkhir = (tugas * 0.30) + (uts * 0.30) + (uas * 0.40);
            document.getElementById('akhir_' + id).innerText = nilaiAkhir.toFixed(1);
            
            let predikatEl = document.getElementById('predikat_' + id);
            if (nilaiAkhir >= 90) {
                predikatEl.innerText = "A (Sangat Baik)";
                predikatEl.className = "bg-green-100 text-green-700 text-[10px] font-bold px-3 py-1.5 rounded-full whitespace-nowrap";
            } else if (nilaiAkhir >= 80) {
                predikatEl.innerText = "B (Baik)";
                predikatEl.className = "bg-blue-100 text-blue-700 text-[10px] font-bold px-3 py-1.5 rounded-full whitespace-nowrap";
            } else if (nilaiAkhir >= 70) {
                predikatEl.innerText = "C (Cukup)";
                predikatEl.className = "bg-yellow-100 text-yellow-700 text-[10px] font-bold px-3 py-1.5 rounded-full whitespace-nowrap";
            } else if (nilaiAkhir > 0) {
                predikatEl.innerText = "D (Kurang)";
                predikatEl.className = "bg-red-100 text-red-700 text-[10px] font-bold px-3 py-1.5 rounded-full whitespace-nowrap";
            } else {
                predikatEl.innerText = "-";
                predikatEl.className = "bg-gray-100 text-gray-500 text-[10px] font-bold px-3 py-1.5 rounded-full whitespace-nowrap";
            }
        }
    </script>
    @endif
</div>
@endsection