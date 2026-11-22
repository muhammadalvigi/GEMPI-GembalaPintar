@extends('layouts.admin')

@section('content')
<!-- Header Utama -->
<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-black text-slate-800 tracking-tight">Data Mata Pelajaran</h1>
        <p class="text-slate-500 text-sm mt-1">Kelola daftar mata pelajaran, KKM (Kriteria Ketuntasan Minimal), dan pantau ketersediaan guru pengampu.</p>
    </div>
    <button onclick="toggleModal('modalTambahMapel')" class="w-fit bg-blue-600 hover:bg-blue-700 text-white font-bold py-2.5 px-6 rounded-xl shadow-lg shadow-blue-600/20 transition-all flex items-center gap-2">
        <i class="fas fa-plus"></i> Tambah Mapel
    </button>
</div>

<!-- Alert Notifikasi -->
@if(session('success'))
    <div class="mb-6 bg-emerald-50 text-emerald-600 p-4 rounded-2xl font-bold border border-emerald-200 flex items-center gap-3 shadow-sm">
        <i class="fas fa-check-circle text-xl"></i> {{ session('success') }}
    </div>
@endif

@if($errors->any())
    <div class="mb-6 bg-rose-50 text-rose-600 p-4 rounded-2xl font-bold border border-rose-200 shadow-sm flex items-start gap-3">
        <i class="fas fa-exclamation-triangle text-xl mt-0.5"></i>
        <ul class="list-disc pl-4 text-sm space-y-1">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<!-- FITUR PENCARIAN -->
<div class="mb-8 bg-white p-5 rounded-3xl border border-slate-200/80 shadow-sm">
    <div class="flex items-center gap-4 w-full">
        <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl shadow-sm shrink-0">
            <i class="fas fa-search"></i>
        </div>
        <div class="w-full relative">
            <input type="text" id="searchInputMapel" onkeyup="searchTableMapel('searchInputMapel', 'tabelMapel')" placeholder="Cari nama mata pelajaran atau kode mapel..." class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-3 text-sm font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 shadow-sm transition-all">
            <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
        </div>
    </div>
</div>

<!-- Tabel Data Mata Pelajaran -->
<div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden mb-8">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse" id="tabelMapel">
            <thead>
                <tr class="bg-slate-50 text-slate-500 text-[11px] uppercase tracking-wider border-b border-slate-100">
                    <th class="px-6 py-4 font-extrabold text-center w-16">No</th>
                    <th class="px-6 py-4 font-extrabold w-32">Kode Mapel</th>
                    <th class="px-6 py-4 font-extrabold">Nama Mata Pelajaran</th>
                    <th class="px-6 py-4 font-extrabold text-center w-28">KKM</th>
                    <th class="px-6 py-4 font-extrabold">Guru Pengampu Terhubung</th>
                    <th class="px-6 py-4 font-extrabold text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-sm">
                @forelse($mapels as $index => $mapel)
                    @php
                        // Mengambil SEMUA guru yang ditugaskan untuk mata pelajaran ini
                        $daftarGuru = \Illuminate\Support\Facades\DB::table('user')
                                        ->where('role', 'guru')
                                        ->where('mata_pelajaran', $mapel->nama_mapel)
                                        ->get();
                    @endphp
                    <tr class="hover:bg-slate-50/50 transition-colors group">
                        <td class="px-6 py-4 text-center text-slate-400 font-bold text-xs">{{ $index + 1 }}</td>
                        <td class="px-6 py-4 mapel-kode">
                            <span class="inline-block bg-slate-100 text-slate-700 font-mono font-black px-3 py-1.5 rounded-lg border border-slate-200 shadow-sm">
                                {{ $mapel->kode_mapel }}
                            </span>
                        </td>
                        <td class="px-6 py-4 mapel-nama">
                            <p class="font-black text-slate-800 text-base group-hover:text-blue-600 transition-colors">{{ $mapel->nama_mapel }}</p>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <div class="inline-flex items-center justify-center w-12 h-12 {{ $mapel->kkm >= 75 ? 'bg-emerald-50 text-emerald-600 border-emerald-200' : 'bg-amber-50 text-amber-600 border-amber-200' }} rounded-xl border shadow-sm font-black text-lg">
                                {{ $mapel->kkm }}
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            @if($daftarGuru->count() > 0)
                                <div class="flex flex-wrap gap-2">
                                    @foreach($daftarGuru as $guru)
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-50 text-indigo-700 text-[11px] font-bold border border-indigo-100 shadow-sm cursor-help hover:bg-indigo-100 transition-colors" title="Terhubung dengan akun: {{ $guru->username }}">
                                            <i class="fas fa-chalkboard-teacher text-indigo-400"></i> {{ $guru->name }}
                                        </span>
                                    @endforeach
                                </div>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-rose-50 text-rose-600 text-xs font-bold border border-rose-100 shadow-sm">
                                    <i class="fas fa-exclamation-circle text-rose-400"></i> Belum ada pengajar
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <button type="button" onclick="toggleModal('modalEditMapel{{ $mapel->id }}')" class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 hover:bg-amber-500 hover:text-white flex items-center justify-center transition-all shadow-sm border border-amber-200/50" title="Edit Mata Pelajaran">
                                    <i class="fas fa-pen text-sm"></i>
                                </button>
                                <button type="button" onclick="toggleModal('modalHapusMapel{{ $mapel->id }}')" class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-500 hover:text-white flex items-center justify-center transition-all shadow-sm border border-rose-200/50" title="Hapus Mata Pelajaran">
                                    <i class="fas fa-trash text-sm"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr id="emptyRowMapel">
                        <td colspan="6" class="px-6 py-12 text-center text-slate-400">
                            <i class="fas fa-book-open text-5xl mb-4 opacity-20 block"></i>
                            <p class="font-black text-lg text-slate-600">Belum ada data Mata Pelajaran.</p>
                            <p class="text-sm mt-1">Silakan tambahkan data mata pelajaran terlebih dahulu.</p>
                        </td>
                    </tr>
                @endforelse
                <tr id="noResultMapel" class="hidden">
                    <td colspan="6" class="px-6 py-12 text-center text-slate-400">
                        <i class="fas fa-search text-5xl mb-4 opacity-20 block"></i>
                        <p class="font-black text-lg text-slate-600">Mata Pelajaran Tidak Ditemukan</p>
                        <p class="text-sm mt-1">Coba gunakan kata kunci pencarian yang lain.</p>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- ========================================== -->
<!-- DAFTAR MODAL -->
<!-- ========================================== -->

@foreach($mapels as $mapel)
    <!-- Modal Edit Mapel -->
    <div id="modalEditMapel{{ $mapel->id }}" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="toggleModal('modalEditMapel{{ $mapel->id }}')"></div>
        <div class="bg-white rounded-3xl shadow-2xl w-full max-w-md mx-4 relative z-10 p-6 border border-slate-100">
            <div class="flex justify-between items-center mb-5 pb-3 border-b border-slate-100">
                <h3 class="text-lg font-black text-slate-800 flex items-center gap-2">
                    <i class="fas fa-edit text-blue-600"></i> Edit Mata Pelajaran
                </h3>
                <button type="button" onclick="toggleModal('modalEditMapel{{ $mapel->id }}')" class="text-slate-400 hover:text-rose-500 transition-colors bg-slate-100 hover:bg-rose-50 rounded-full w-8 h-8 flex items-center justify-center"><i class="fas fa-times"></i></button>
            </div>
            
            <form action="{{ route('admin.mapel.update', $mapel->id) }}" method="POST" class="space-y-5">
                @csrf 
                @method('PUT')
                <input type="hidden" name="mapel_id" value="{{ $mapel->id }}">

                <div class="grid grid-cols-3 gap-4">
                    <div class="col-span-1">
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Kode</label>
                        <input type="text" name="kode_mapel" value="{{ old('kode_mapel', $mapel->kode_mapel) }}" oninput="this.value = this.value.toUpperCase()" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm font-mono font-black uppercase focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all" required>
                    </div>
                    <div class="col-span-2">
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">KKM (Target Nilai)</label>
                        <div class="relative">
                            <input type="number" name="kkm" value="{{ old('kkm', $mapel->kkm) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-4 pr-10 py-2.5 text-sm font-black focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all" required min="1" max="100">
                            <i class="fas fa-percentage absolute right-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Nama Lengkap Mata Pelajaran</label>
                    <input type="text" name="nama_mapel" value="{{ old('nama_mapel', $mapel->nama_mapel) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all" required>
                    <div class="mt-2 p-3 bg-amber-50 border border-amber-200/60 rounded-xl flex gap-2 items-start">
                        <i class="fas fa-info-circle text-amber-500 mt-0.5"></i>
                        <p class="text-[10px] text-amber-700 font-semibold leading-relaxed">Jika nama mata pelajaran diubah, pastikan Anda juga memperbarui nama mapel di menu <strong>Data Guru</strong> agar tetap terhubung.</p>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex justify-end gap-3">
                    <button type="button" onclick="toggleModal('modalEditMapel{{ $mapel->id }}')" class="px-5 py-2.5 rounded-xl font-bold text-slate-500 bg-slate-100 hover:bg-slate-200 transition-colors">Batal</button>
                    <button type="submit" class="px-6 py-2.5 rounded-xl font-bold bg-blue-600 hover:bg-blue-700 text-white shadow-lg shadow-blue-600/20 transition-all">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Hapus Mapel -->
    <div id="modalHapusMapel{{ $mapel->id }}" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="toggleModal('modalHapusMapel{{ $mapel->id }}')"></div>
        <div class="bg-white rounded-3xl shadow-2xl w-full max-w-sm mx-4 relative z-10 p-6 text-center border border-slate-100">
            <div class="w-20 h-20 rounded-full bg-rose-50 text-rose-500 flex items-center justify-center text-4xl mx-auto mb-4 border border-rose-100 shadow-sm">
                <i class="fas fa-trash-alt hover:scale-110 transition-transform"></i>
            </div>
            <h3 class="text-xl font-black text-slate-800 mb-2">Hapus Mata Pelajaran?</h3>
            <p class="text-sm text-slate-500 mb-6 font-medium">Data <strong class="text-slate-800">{{ $mapel->nama_mapel }}</strong> akan dihapus permanen. Jadwal yang menggunakan mapel ini mungkin akan kehilangan referensinya.</p>
            <div class="flex gap-3 justify-center">
                <button type="button" onclick="toggleModal('modalHapusMapel{{ $mapel->id }}')" class="px-5 py-2.5 w-full rounded-xl font-bold text-slate-500 bg-slate-100 hover:bg-slate-200 transition-colors">Batal</button>
                <form action="{{ route('admin.mapel.destroy', $mapel->id) }}" method="POST" class="w-full">
                    @csrf 
                    @method('DELETE')
                    <button type="submit" class="px-5 py-2.5 w-full rounded-xl font-bold bg-rose-500 hover:bg-rose-600 text-white shadow-lg shadow-rose-500/20 transition-all">Ya, Hapus!</button>
                </form>
            </div>
        </div>
    </div>
@endforeach

<!-- MODAL TAMBAH MAPEL -->
<div id="modalTambahMapel" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="toggleModal('modalTambahMapel')"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-md mx-4 relative z-10 p-6 border border-slate-100">
        <div class="flex justify-between items-center mb-5 pb-3 border-b border-slate-100">
            <h3 class="text-lg font-black text-slate-800 flex items-center gap-2">
                <i class="fas fa-plus-circle text-blue-600"></i> Tambah Mata Pelajaran
            </h3>
            <button type="button" onclick="toggleModal('modalTambahMapel')" class="text-slate-400 hover:text-rose-500 transition-colors bg-slate-100 hover:bg-rose-50 rounded-full w-8 h-8 flex items-center justify-center"><i class="fas fa-times"></i></button>
        </div>
        <form action="{{ route('admin.mapel.store') }}" method="POST" class="space-y-5">
            @csrf

            <div class="grid grid-cols-3 gap-4">
                <div class="col-span-1">
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Kode</label>
                    <input type="text" name="kode_mapel" value="{{ old('kode_mapel') }}" oninput="this.value = this.value.toUpperCase()" placeholder="Ex: BIND" class="w-full bg-slate-50 border @error('kode_mapel') border-rose-500 bg-rose-50/30 @else border-slate-200 @enderror rounded-xl px-4 py-2.5 text-sm font-mono font-black uppercase focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all" required>
                    @error('kode_mapel')<p class="text-[10px] text-rose-500 font-semibold mt-1">{{ $message }}</p>@enderror
                </div>
                <div class="col-span-2">
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Kriteria Ketuntasan (KKM)</label>
                    <div class="relative">
                        <input type="number" name="kkm" value="{{ old('kkm', '75') }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-4 pr-10 py-2.5 text-sm font-black focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all" required min="1" max="100">
                        <i class="fas fa-percentage absolute right-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Nama Mata Pelajaran</label>
                <input type="text" name="nama_mapel" value="{{ old('nama_mapel') }}" placeholder="Contoh: Bahasa Indonesia" class="w-full bg-slate-50 border @error('nama_mapel') border-rose-500 bg-rose-50/30 @else border-slate-200 @enderror rounded-xl px-4 py-2.5 text-sm font-bold focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all" required>
                @error('nama_mapel')<p class="text-[10px] text-rose-500 font-semibold mt-1">{{ $message }}</p>@enderror
            </div>

            <div class="pt-4 border-t border-slate-100 flex justify-end gap-3">
                <button type="button" onclick="toggleModal('modalTambahMapel')" class="px-5 py-2.5 rounded-xl font-bold text-slate-500 bg-slate-100 hover:bg-slate-200 transition-colors">Batal</button>
                <button type="submit" class="px-6 py-2.5 rounded-xl font-bold bg-blue-600 hover:bg-blue-700 text-white shadow-lg shadow-blue-600/20 transition-all">Simpan Data</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Fungsi Pencarian Data Mata Pelajaran
    function searchTableMapel(inputId, tableId) {
        let input = document.getElementById(inputId).value.toLowerCase();
        let table = document.getElementById(tableId);
        let tr = table.getElementsByTagName("tr");
        let hasResult = false;

        for (let i = 1; i < tr.length; i++) { 
            if (tr[i].id === 'emptyRowMapel' || tr[i].id === 'noResultMapel') continue;
            
            let kodeCol = tr[i].querySelector(".mapel-kode");
            let namaCol = tr[i].querySelector(".mapel-nama");
            
            if (kodeCol || namaCol) {
                let kodeTxt = kodeCol ? kodeCol.textContent.toLowerCase() : "";
                let namaTxt = namaCol ? namaCol.textContent.toLowerCase() : "";
                
                if (kodeTxt.includes(input) || namaTxt.includes(input)) {
                    tr[i].style.display = "";
                    hasResult = true;
                } else {
                    tr[i].style.display = "none";
                }
            }
        }
        
        let noResultRow = document.getElementById('noResultMapel');
        if (noResultRow) {
            if (!hasResult && input.trim() !== '') {
                noResultRow.classList.remove('hidden');
            } else {
                noResultRow.classList.add('hidden');
            }
        }
    }

    function toggleModal(modalID) {
        const modal = document.getElementById(modalID);
        if (!modal) return;
        if (modal.classList.contains('hidden')) {
            modal.classList.remove('hidden');
            setTimeout(() => modal.classList.remove('opacity-0'), 10);
        } else {
            modal.classList.add('opacity-0');
            setTimeout(() => modal.classList.add('hidden'), 200);
        }
    }

    // Otomatis membuka modal kembali jika terjadi error validasi saat submit form
    document.addEventListener("DOMContentLoaded", function() {
        @if($errors->any() && !request()->routeIs('*.update*'))
            @if(old('mapel_id'))
                toggleModal('modalEditMapel{{ old('mapel_id') }}');
            @else
                toggleModal('modalTambahMapel');
            @endif
        @endif
    });
</script>
@endpush