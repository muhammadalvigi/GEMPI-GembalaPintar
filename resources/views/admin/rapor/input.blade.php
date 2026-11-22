@extends('layouts.admin')

@section('content')
<div class="mb-6 flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-black text-slate-800 tracking-tight">Input Nilai Rapor</h1>
        <p class="text-slate-500 text-sm mt-1">Siswa: <strong>{{ $siswa->name }}</strong> | Kelas: <strong>{{ $siswa->kelas }}</strong></p>
    </div>
    <a href="{{ route('admin.rapor.index') }}" class="px-4 py-2 bg-slate-100 text-slate-600 hover:bg-slate-200 font-bold rounded-xl text-sm transition-colors">
        <i class="fas fa-arrow-left mr-2"></i>Kembali
    </a>
</div>

<form action="{{ route('admin.rapor.simpan', $siswa->id) }}" method="POST">
    @csrf
    <div class="bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden mb-8">
        <table class="w-full text-left">
            <thead class="bg-slate-50 border-b border-slate-100 text-xs text-slate-500 uppercase tracking-widest">
                <tr>
                    <th class="px-6 py-4 font-bold">Mata Pelajaran</th>
                    <th class="px-4 py-4 font-bold text-center w-28">Nilai Tugas</th>
                    <th class="px-4 py-4 font-bold text-center w-28">Nilai UTS</th>
                    <th class="px-4 py-4 font-bold text-center w-28">Nilai UAS</th>
                    <th class="px-6 py-4 font-bold">Deskripsi / Catatan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-sm font-bold">
                @foreach($mapels as $mapel)
                    @php $nilaiMapel = $nilai_siswa->get($mapel->nama_mapel); @endphp
                    <tr>
                        <td class="px-6 py-4 text-slate-800">{{ $mapel->nama_mapel }}</td>
                        <td class="px-4 py-4">
                            <input type="number" name="mapel[{{ $mapel->nama_mapel }}][tugas]" value="{{ $nilaiMapel->nilai_tugas ?? 0 }}" min="0" max="100" class="w-full border-slate-200 bg-slate-50 border rounded-lg px-2 py-1.5 text-center focus:ring-blue-500">
                        </td>
                        <td class="px-4 py-4">
                            <input type="number" name="mapel[{{ $mapel->nama_mapel }}][uts]" value="{{ $nilaiMapel->nilai_uts ?? 0 }}" min="0" max="100" class="w-full border-slate-200 bg-slate-50 border rounded-lg px-2 py-1.5 text-center focus:ring-blue-500">
                        </td>
                        <td class="px-4 py-4">
                            <input type="number" name="mapel[{{ $mapel->nama_mapel }}][uas]" value="{{ $nilaiMapel->nilai_uas ?? 0 }}" min="0" max="100" class="w-full border-slate-200 bg-slate-50 border rounded-lg px-2 py-1.5 text-center focus:ring-blue-500">
                        </td>
                        <td class="px-6 py-4">
                            <input type="text" name="mapel[{{ $mapel->nama_mapel }}][deskripsi]" value="{{ $nilaiMapel->deskripsi ?? '' }}" placeholder="Catatan perkembangan..." class="w-full border-slate-200 bg-slate-50 border rounded-lg px-3 py-1.5 font-medium focus:ring-blue-500">
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="p-6 bg-slate-50/50 flex justify-end">
            <button type="submit" class="px-8 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold shadow-lg shadow-blue-500/30 transition-all">Simpan Nilai Rapor</button>
        </div>
    </div>
</form>
@endsection