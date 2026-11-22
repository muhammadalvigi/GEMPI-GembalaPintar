@extends('layouts.admin')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <!-- Header Halaman -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-6 rounded-3xl border border-slate-100 shadow-sm">
        <div>
            <h1 class="text-xl font-black text-slate-800 tracking-tight">Data Tahun Ajaran</h1>
            <p class="text-xs font-medium text-slate-500 mt-0.5">Kelola tahun ajaran dan semester aktif untuk seluruh aktivitas sistem.</p>
        </div>
        <button onclick="toggleModal('modalTambahTA')" class="px-5 py-2.5 rounded-2xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-600/20 transition-all flex items-center gap-2">
            <i class="fas fa-plus"></i> Tambah Tahun Ajaran
        </button>
    </div>

    <!-- Alert Notifikasi -->
    @if(session('success'))
        <div class="bg-emerald-50 text-emerald-600 p-4 rounded-2xl font-bold text-xs border border-emerald-200 flex items-center gap-2 shadow-sm">
            <i class="fas fa-check-circle text-base"></i> {{ session('success') }}
        </div>
    @endif
    @if($errors->any())
        <div class="bg-rose-50 text-rose-600 p-4 rounded-2xl font-bold text-xs border border-rose-200 flex items-center gap-2 shadow-sm">
            <i class="fas fa-exclamation-triangle text-base"></i> {{ $errors->first() }}
        </div>
    @endif

    <!-- Tabel Data -->
    <div class="bg-white rounded-3xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-slate-500 text-[11px] uppercase tracking-wider border-b border-slate-100">
                        <th class="py-4 px-6 font-extrabold w-16 text-center">No</th>
                        <th class="py-4 px-6 font-extrabold">Tahun Ajaran</th>
                        <th class="py-4 px-6 font-extrabold">Semester</th>
                        <th class="py-4 px-6 font-extrabold text-center">Status</th>
                        <th class="py-4 px-6 font-extrabold text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($tahunList as $index => $ta)
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="py-4 px-6 text-center text-slate-400 font-medium text-xs">{{ $index + 1 }}</td>
                            <td class="py-4 px-6 font-black text-slate-800">{{ $ta->nama_tahun }}</td>
                            <td class="py-4 px-6 font-bold text-slate-600">{{ $ta->semester }}</td>
                            <td class="py-4 px-6 text-center">
                                @if($ta->is_active)
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-600 border border-emerald-200 text-[10px] font-black uppercase tracking-wider">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-100 text-slate-500 border border-slate-200 text-[10px] font-black uppercase tracking-wider">
                                        Tidak Aktif
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-6">
                                <div class="flex items-center justify-center gap-2">
                                    @if(!$ta->is_active)
                                        <form action="{{ route('admin.tahun-akademik.aktifkan', $ta->id) }}" method="POST" class="inline">
                                            @csrf
                                            @method('PUT')
                                            <button type="submit" class="px-3 py-1.5 rounded-xl bg-emerald-100 hover:bg-emerald-200 text-emerald-700 text-[11px] font-bold transition-all" title="Jadikan Aktif">
                                                Aktifkan
                                            </button>
                                        </form>
                                        
                                        <button onclick="openDeleteModal('{{ route('admin.tahun-akademik.destroy', $ta->id) }}', 'Tahun {{ $ta->nama_tahun }} Semester {{ $ta->semester }}')" class="w-8 h-8 rounded-full bg-rose-100 hover:bg-rose-200 text-rose-600 flex items-center justify-center transition-all" title="Hapus">
                                            <i class="fas fa-trash-alt text-xs"></i>
                                        </button>
                                    @else
                                        <span class="text-[10px] text-slate-400 italic">Sedang digunakan</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-slate-400 text-xs">
                                <i class="fas fa-calendar-times text-3xl mb-3 opacity-30 block"></i>
                                Belum ada data Tahun Ajaran.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ================= MODAL TAMBAH ================= -->
<div id="modalTambahTA" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
    <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" onclick="toggleModal('modalTambahTA')"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-md mx-4 relative z-10 p-6 border border-slate-100">
        <div class="flex justify-between items-center mb-5 pb-3 border-b border-slate-100">
            <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                <i class="fas fa-plus-circle text-blue-600"></i> Tambah Tahun Ajaran
            </h3>
            <button type="button" onclick="toggleModal('modalTambahTA')" class="text-slate-400 hover:text-rose-500"><i class="fas fa-times"></i></button>
        </div>
        <form action="{{ route('admin.tahun-akademik') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Tahun Ajaran</label>
                <input type="text" name="nama_tahun" placeholder="Contoh: 2026/2027" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 focus:outline-none focus:border-blue-500" required>
                <p class="text-[10px] text-slate-400 mt-1">Gunakan format YYYY/YYYY</p>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Semester</label>
                <select name="semester" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 focus:outline-none focus:border-blue-500" required>
                    <option value="Ganjil">Ganjil</option>
                    <option value="Genap">Genap</option>
                </select>
            </div>
            <div class="pt-4 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="toggleModal('modalTambahTA')" class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-100 text-slate-600">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold bg-blue-600 hover:bg-blue-700 text-white shadow-md">Simpan Data</button>
            </div>
        </form>
    </div>
</div>

<!-- ================= MODAL KONFIRMASI HAPUS ================= -->
<div id="modalHapus" class="fixed inset-0 z-[60] flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="closeDeleteModal()"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-sm mx-4 relative z-10 p-6 text-center transform scale-95 transition-transform duration-200" id="modalHapusContent">
        <div class="w-16 h-16 rounded-full bg-rose-100 text-rose-500 flex items-center justify-center mx-auto mb-4">
            <i class="fas fa-exclamation-triangle text-3xl"></i>
        </div>
        <h3 class="font-black text-slate-800 text-lg mb-2">Konfirmasi Hapus</h3>
        <p class="text-xs text-slate-500 mb-6">Apakah Anda yakin ingin menghapus <strong id="deleteItemName" class="text-slate-700">item ini</strong>? Tindakan ini tidak dapat dibatalkan.</p>
        
        <form id="formHapus" method="POST" class="flex items-center justify-center gap-3">
            @csrf
            @method('DELETE')
            <button type="button" onclick="closeDeleteModal()" class="px-5 py-2.5 rounded-xl text-xs font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 transition-colors w-full">Batal</button>
            <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-bold bg-rose-500 hover:bg-rose-600 text-white shadow-md shadow-rose-500/30 transition-all w-full">Ya, Hapus</button>
        </form>
    </div>
</div>

@push('scripts')
<script>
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

    function openDeleteModal(actionUrl, itemName) {
        document.getElementById('formHapus').action = actionUrl;
        document.getElementById('deleteItemName').innerText = itemName;
        const modal = document.getElementById('modalHapus');
        const content = document.getElementById('modalHapusContent');
        modal.classList.remove('hidden');
        setTimeout(() => {
            modal.classList.remove('opacity-0');
            content.classList.remove('scale-95');
            content.classList.add('scale-100');
        }, 10);
    }

    function closeDeleteModal() {
        const modal = document.getElementById('modalHapus');
        const content = document.getElementById('modalHapusContent');
        modal.classList.add('opacity-0');
        content.classList.remove('scale-100');
        content.classList.add('scale-95');
        setTimeout(() => modal.classList.add('hidden'), 200);
    }
</script>
@endpush
@endsection