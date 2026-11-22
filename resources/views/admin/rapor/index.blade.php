@extends('layouts.admin')

@section('content')
<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-black text-slate-800 tracking-tight">Data Nilai & e-Rapor</h1>
        <p class="text-slate-500 text-sm mt-1">Kelola rekapitulasi nilai akhir semester, kunci nilai, dan cetak Rapor Resmi.</p>
    </div>
    <form action="{{ route('admin.rapor.kunci-semua') }}" method="POST" onsubmit="return confirm('Yakin ingin mengunci seluruh nilai siswa? Setelah dikunci, data nilai tidak bisa diubah lagi!');">
        @csrf
        <button type="submit" class="w-fit bg-rose-600 hover:bg-rose-700 text-white font-bold py-2.5 px-6 rounded-xl shadow-lg shadow-rose-600/20 transition-all flex items-center gap-2">
            <i class="fas fa-lock"></i> Kunci Semua Nilai
        </button>
    </form>
</div>

<!-- Alert Notifikasi -->
@if(session('success'))
    <div class="mb-6 bg-emerald-50 text-emerald-600 p-4 rounded-2xl font-bold border border-emerald-200 flex items-center gap-3">
        <i class="fas fa-check-circle text-xl"></i> {{ session('success') }}
    </div>
@endif
@if($errors->any())
    <div class="mb-6 bg-rose-50 text-rose-600 p-4 rounded-2xl font-bold border border-rose-200">
        <ul class="list-disc pl-5 text-sm space-y-1">
            @foreach($errors->all() as $error) <li>{{ $error }}</li> @endforeach
        </ul>
    </div>
@endif

<div class="mb-6 bg-white p-5 rounded-3xl border border-slate-200/80 shadow-sm flex flex-col lg:flex-row lg:items-center gap-4 justify-between">
    <div class="flex items-center gap-4 w-full">
        <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl shadow-sm shrink-0"><i class="fas fa-filter"></i></div>
        <div>
            <p class="text-[11px] font-black text-slate-400 uppercase tracking-wider mb-0.5">Filter Data Siswa</p>
            <p class="font-bold text-slate-800 text-sm">Pilih Ruang Kelas</p>
        </div>
    </div>
    
    <form action="{{ route('admin.rapor.index') }}" method="GET" class="w-full lg:w-auto" id="formFilterRapor">
        <select name="kelas" onchange="document.getElementById('formFilterRapor').submit()" class="w-full lg:w-64 bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 cursor-pointer shadow-sm">
            <option value="Semua Kelas" {{ $kelasAktif == 'Semua Kelas' ? 'selected' : '' }}>-- Tampilkan Semua Kelas --</option>
            @foreach($daftar_kelas as $k)
                <option value="{{ $k->nama_kelas }}" {{ $kelasAktif == $k->nama_kelas ? 'selected' : '' }}>Kelas {{ $k->nama_kelas }}</option>
            @endforeach
        </select>
    </form>
</div>

<div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden mb-8">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 text-slate-500 text-[11px] uppercase tracking-wider border-b border-slate-100">
                    <th class="px-6 py-4 font-extrabold text-center w-16">No</th>
                    <th class="px-6 py-4 font-extrabold">Data Siswa</th>
                    <th class="px-6 py-4 font-extrabold text-center">Kelas</th>
                    <th class="px-6 py-4 font-extrabold text-center">Status Nilai</th>
                    <th class="px-6 py-4 font-extrabold text-right">Aksi & Rekap</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-sm">
                @forelse($siswas as $index => $siswa)
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-6 py-4 text-center text-slate-400 font-bold text-xs">{{ $index + 1 }}</td>
                        <td class="px-6 py-4">
                            <p class="font-bold text-slate-800 text-base mb-0.5">{{ $siswa->name }}</p>
                            <p class="text-[11px] text-slate-500 font-mono">NISN: {{ $siswa->username }}</p>
                        </td>
                        <td class="px-6 py-4 text-center font-bold text-slate-700">{{ $siswa->kelas ?? '-' }}</td>
                        <td class="px-6 py-4 text-center">
                            @if($siswa->is_locked)
                                <span class="inline-block bg-rose-50 text-rose-600 text-[10px] font-black px-3 py-1 rounded-full border border-rose-200"><i class="fas fa-lock mr-1"></i> TERKUNCI</span>
                            @else
                                <span class="inline-block bg-amber-50 text-amber-600 text-[10px] font-black px-3 py-1 rounded-full border border-amber-200">TERBUKA</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                @if(!$siswa->is_locked)
                                    <a href="{{ route('admin.rapor.input', $siswa->id) }}" class="px-3.5 py-2 rounded-xl bg-blue-50 text-blue-600 hover:bg-blue-500 hover:text-white flex items-center gap-1.5 transition-all shadow-sm text-[11px] font-bold border border-blue-200/50">
                                        <i class="fas fa-edit"></i> Input Nilai
                                    </a>
                                @endif
                                <a href="{{ route('admin.rapor.cetak', $siswa->id) }}" target="_blank" class="px-3.5 py-2 rounded-xl bg-slate-800 text-white hover:bg-slate-900 flex items-center gap-1.5 transition-all shadow-sm text-[11px] font-bold">
                                    <i class="fas fa-print"></i> Cetak Rapor
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center text-slate-400">
                            <i class="fas fa-file-signature text-5xl mb-4 opacity-20 block"></i>
                            <p class="font-black text-lg text-slate-600">Siswa Tidak Ditemukan</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection