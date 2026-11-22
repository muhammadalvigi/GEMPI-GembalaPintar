@extends('layouts.admin')

@section('content')
<!-- Header Utama -->
<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-black text-slate-800 tracking-tight">Manajemen Kelas & Siswa</h1>
        <p class="text-slate-500 text-sm mt-1">Atur ruang kelas, penetapan wali kelas, dan daftar siswa per rombel.</p>
    </div>
    <button onclick="toggleModal('modalTambahKelas')" class="w-fit bg-purple-600 hover:bg-purple-700 text-white font-bold py-2.5 px-5 rounded-xl shadow-lg shadow-purple-600/20 transition-all flex items-center gap-2">
        <i class="fas fa-plus"></i> Tambah Ruang Kelas
    </button>
</div>


@if($errors->any())
    <div class="mb-6 bg-red-50 text-red-600 p-4 rounded-2xl font-bold border border-red-200">
        <ul class="list-disc pl-5 text-sm space-y-1">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<!-- Tabel Daftar Kelas -->
<div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden mb-8">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 text-slate-500 text-xs uppercase tracking-widest border-b border-slate-100">
                    <th class="px-6 py-4 font-bold">Nama Kelas</th>
                    <th class="px-6 py-4 font-bold">Wali Kelas</th>
                    <th class="px-6 py-4 font-bold text-center">Jumlah Siswa</th>
                    <th class="px-6 py-4 font-bold text-center">Kelola Siswa</th>
                    <th class="px-6 py-4 font-bold text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-sm">
                @forelse($daftar_kelas as $kelas)
                    @php
                        $siswa_kelas = $siswas->filter(function($s) use ($kelas) {
                            return strtolower(trim($s->kelas)) === strtolower(trim($kelas->nama_kelas));
                        });
                    @endphp
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-6 py-4 font-black text-slate-800">
                            <span class="w-9 h-9 rounded-xl bg-purple-50 text-purple-600 inline-flex items-center justify-center mr-3 border border-purple-100">
                                <i class="fas fa-school text-xs"></i>
                            </span>
                            Kelas {{ $kelas->nama_kelas }}
                        </td>
                        <td class="px-6 py-4 text-slate-700 font-medium">
                            @if($kelas->wali_kelas_tersinkron)
                                <i class="fas fa-user-tie text-purple-400 mr-1.5"></i> {{ $kelas->wali_kelas_tersinkron }}
                            @else
                                <span class="text-slate-400 italic text-xs"><i class="fas fa-exclamation-circle mr-1"></i> Belum Diatur</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-center">
                            <span class="inline-block bg-emerald-50 text-emerald-700 text-xs font-black px-3 py-1 rounded-full border border-emerald-100">
                                {{ $siswa_kelas->count() }} Siswa
                            </span>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <button type="button" onclick="toggleModal('modalKelolaSiswa{{ $kelas->id }}')" class="bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all border border-blue-100 inline-flex items-center gap-1.5 shadow-sm">
                                <i class="fas fa-users text-xs"></i> Lihat Siswa ({{ $siswa_kelas->count() }})
                            </button>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <button type="button" onclick="toggleModal('modalEditKelas{{ $kelas->id }}')" class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 hover:bg-amber-500 hover:text-white flex items-center justify-center transition-all shadow-sm">
                                    <i class="fas fa-pen text-xs"></i>
                                </button>
                                <button type="button" onclick="toggleModal('modalHapusKelas{{ $kelas->id }}')" class="w-8 h-8 rounded-lg bg-red-50 text-red-500 hover:bg-red-500 hover:text-white flex items-center justify-center transition-all shadow-sm">
                                    <i class="fas fa-trash text-xs"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center text-slate-400">
                            <i class="fas fa-school text-4xl mb-3 opacity-30 block"></i>
                            <p class="font-bold">Belum ada ruang kelas yang dibuat.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL POPUP -->
@php
    // Daftar Pilihan Kelas Standar
    $opsi_kelas = ['1A', '1B', '2A', '2B', '3A', '3B', '4A', '4B', '5A', '5B', '6A', '6B'];
@endphp

@foreach($daftar_kelas as $kelas)
    @php
        $siswa_kelas = $siswas->filter(function($s) use ($kelas) {
            return strtolower(trim($s->kelas)) === strtolower(trim($kelas->nama_kelas));
        });
    @endphp

    <!-- Modal Kelola / Lihat Siswa -->
    <div id="modalKelolaSiswa{{ $kelas->id }}" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
        <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" onclick="toggleModal('modalKelolaSiswa{{ $kelas->id }}')"></div>
        <div class="bg-white rounded-3xl shadow-2xl w-full max-w-2xl mx-4 relative z-10 max-h-[85vh] flex flex-col border border-slate-100 overflow-hidden">
            <div class="p-6 border-b border-slate-100 flex justify-between items-center bg-gradient-to-r from-blue-50/60 to-indigo-50/40 shrink-0">
                <div>
                    <div class="flex items-center gap-2.5">
                        <span class="w-9 h-9 rounded-xl bg-blue-600 text-white flex items-center justify-center text-sm font-bold shadow-md shadow-blue-600/20">
                            <i class="fas fa-users"></i>
                        </span>
                        <h3 class="text-xl font-black text-slate-800">Daftar Siswa - Kelas {{ $kelas->nama_kelas }}</h3>
                    </div>
                    <p class="text-xs text-slate-500 mt-1">Wali Kelas: <strong>{{ $kelas->wali_kelas_tersinkron ?? 'Belum Diatur' }}</strong></p>
                </div>
                <button type="button" onclick="toggleModal('modalKelolaSiswa{{ $kelas->id }}')" class="text-slate-400 hover:text-red-500 text-lg w-8 h-8 rounded-full hover:bg-slate-100 flex items-center justify-center transition-colors">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="p-6 overflow-y-auto flex-1">
                <div class="flex items-center justify-between mb-4">
                    <span class="bg-blue-50 text-blue-700 text-xs font-black px-3 py-1.5 rounded-full border border-blue-100 uppercase tracking-wider">
                        Total: {{ $siswa_kelas->count() }} Siswa
                    </span>
                    <a href="{{ route('admin.siswa') }}" class="text-xs font-bold text-emerald-600 hover:text-emerald-700 bg-emerald-50 px-3.5 py-1.5 rounded-xl transition-all border border-emerald-100 flex items-center gap-1.5">
                        <i class="fas fa-user-plus"></i> Kelola Data Siswa
                    </a>
                </div>

                <div class="rounded-2xl border border-slate-100 overflow-hidden">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-slate-500 text-[11px] uppercase tracking-wider border-b border-slate-100">
                                <th class="py-3 px-4 font-extrabold w-12 text-center">No</th>
                                <th class="py-3 px-4 font-extrabold">Nama Siswa / Ortu</th>
                                <th class="py-3 px-4 font-extrabold">NISN / Username</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs font-medium">
                            @forelse($siswa_kelas as $index => $siswa)
                                <tr class="hover:bg-blue-50/30 transition-colors">
                                    <td class="py-3 px-4 text-center font-bold text-slate-400">{{ $loop->iteration }}</td>
                                    <td class="py-3 px-4">
                                        <div class="flex items-center gap-2.5">
                                            <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-700 font-black flex items-center justify-center text-xs shrink-0 border border-emerald-200">
                                                {{ strtoupper(substr($siswa->name, 0, 1)) }}
                                            </div>
                                            <span class="font-bold text-slate-800">{{ $siswa->name }}</span>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 font-mono font-bold text-slate-700">
                                        <i class="fas fa-id-card text-emerald-500 mr-1"></i> {{ $siswa->username }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="py-10 text-center text-slate-400">
                                        <i class="fas fa-user-slash text-3xl mb-2 opacity-30 block"></i>
                                        <p class="font-bold text-xs">Belum ada siswa di Kelas {{ $kelas->nama_kelas }}.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="p-4 border-t border-slate-100 bg-slate-50/50 flex justify-end shrink-0">
                <button type="button" onclick="toggleModal('modalKelolaSiswa{{ $kelas->id }}')" class="px-5 py-2.5 rounded-xl font-bold bg-slate-200 text-slate-700 hover:bg-slate-300 transition-colors text-xs">Tutup</button>
            </div>
        </div>
    </div>

    <!-- Modal Edit Kelas -->
    <div id="modalEditKelas{{ $kelas->id }}" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
        <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" onclick="toggleModal('modalEditKelas{{ $kelas->id }}')"></div>
        <div class="bg-white rounded-3xl shadow-2xl w-full max-w-md mx-4 relative z-10 p-6 border border-slate-100">
            <div class="flex justify-between items-center mb-6 pb-3 border-b border-slate-100">
                <h3 class="text-lg font-bold text-slate-800 flex items-center gap-2">
                    <i class="fas fa-edit text-purple-600"></i> Edit Ruang Kelas
                </h3>
                <button type="button" onclick="toggleModal('modalEditKelas{{ $kelas->id }}')" class="text-slate-400 hover:text-red-500"><i class="fas fa-times"></i></button>
            </div>
            <form action="{{ route('admin.kelas.update', $kelas->id) }}" method="POST" class="space-y-4">
                @csrf 
                @method('PUT')

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Nama Kelas & Wali Kelas</label>
                    <select name="nama_kelas" onchange="document.getElementById('edit_wali_kelas_{{ $kelas->id }}').value = this.options[this.selectedIndex].getAttribute('data-wali')" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-purple-500" required>
                        <option value="" disabled data-wali="">-- Pilih Ruang Kelas --</option>
                        @foreach($opsi_kelas as $opsi)
                            @php 
                                $guruWali = $gurus->where('wali_kelas', $opsi)->first(); 
                            @endphp
                            <option value="{{ $opsi }}" data-wali="{{ $guruWali ? $guruWali->name : '' }}" {{ $kelas->nama_kelas == $opsi ? 'selected' : '' }}>
                                Kelas {{ $opsi }} {{ $guruWali ? ' - Wali Kelas: ' . $guruWali->name : '' }}
                            </option>
                        @endforeach
                    </select>
                    <!-- Menyimpan data wali kelas secara tersembunyi untuk dikirim ke controller -->
                    <input type="hidden" name="wali_kelas" id="edit_wali_kelas_{{ $kelas->id }}" value="{{ $kelas->wali_kelas }}">
                </div>

                <div class="pt-4 border-t border-slate-100 flex justify-end gap-3 mt-2">
                    <button type="button" onclick="toggleModal('modalEditKelas{{ $kelas->id }}')" class="px-5 py-2.5 rounded-xl font-bold text-slate-500 hover:bg-slate-100 transition-colors">Batal</button>
                    <button type="submit" class="px-6 py-2.5 rounded-xl font-bold bg-purple-600 hover:bg-purple-700 text-white shadow-lg shadow-purple-600/20 transition-all">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Hapus Kelas -->
    <div id="modalHapusKelas{{ $kelas->id }}" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
        <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" onclick="toggleModal('modalHapusKelas{{ $kelas->id }}')"></div>
        <div class="bg-white rounded-3xl shadow-2xl w-full max-w-sm mx-4 relative z-10 p-6 text-center border border-slate-100">
            <div class="w-16 h-16 rounded-full bg-red-100 text-red-500 flex items-center justify-center text-2xl mx-auto mb-4">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <h3 class="text-xl font-black text-slate-800 mb-2">Hapus Kelas?</h3>
            <p class="text-sm text-slate-500 mb-6">Ruang kelas <span class="font-bold text-slate-800">{{ $kelas->nama_kelas }}</span> akan dihapus permanen.</p>
            <div class="flex gap-3 justify-center">
                <button type="button" onclick="toggleModal('modalHapusKelas{{ $kelas->id }}')" class="px-4 py-2.5 rounded-xl font-bold text-slate-500 hover:bg-slate-100 transition-colors">Batal</button>
                <form action="{{ route('admin.kelas.destroy', $kelas->id) }}" method="POST">
                    @csrf 
                    @method('DELETE')
                    <button type="submit" class="px-5 py-2.5 rounded-xl font-bold bg-red-500 hover:bg-red-600 text-white shadow-lg shadow-red-500/20 transition-all">Ya, Hapus!</button>
                </form>
            </div>
        </div>
    </div>
@endforeach

<!-- MODAL TAMBAH KELAS BARU -->
<div id="modalTambahKelas" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
    <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" onclick="toggleModal('modalTambahKelas')"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-md mx-4 relative z-10 p-6 border border-slate-100">
        <div class="flex justify-between items-center mb-6 pb-3 border-b border-slate-100">
            <h3 class="text-lg font-bold text-slate-800 flex items-center gap-2">
                <i class="fas fa-plus-circle text-purple-600"></i> Tambah Ruang Kelas
            </h3>
            <button type="button" onclick="toggleModal('modalTambahKelas')" class="text-slate-400 hover:text-red-500"><i class="fas fa-times"></i></button>
        </div>
        <form action="{{ route('admin.kelas.store') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Nama Kelas & Wali Kelas</label>
                <select name="nama_kelas" onchange="document.getElementById('tambah_wali_kelas').value = this.options[this.selectedIndex].getAttribute('data-wali')" class="w-full bg-slate-50 border @error('nama_kelas') border-red-500 bg-red-50/30 @else border-slate-200 @enderror rounded-xl px-4 py-3 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-purple-500" required>
                    <option value="" disabled selected data-wali="">-- Pilih Ruang Kelas --</option>
                    @foreach($opsi_kelas as $opsi)
                        @php 
                            $guruWali = $gurus->where('wali_kelas', $opsi)->first(); 
                        @endphp
                        <option value="{{ $opsi }}" data-wali="{{ $guruWali ? $guruWali->name : '' }}" {{ old('nama_kelas') == $opsi ? 'selected' : '' }}>
                            Kelas {{ $opsi }} {{ $guruWali ? ' - Wali Kelas: ' . $guruWali->name : '' }}
                        </option>
                    @endforeach
                </select>
                <!-- Menyimpan data wali kelas secara tersembunyi untuk dikirim ke controller -->
                <input type="hidden" name="wali_kelas" id="tambah_wali_kelas" value="{{ old('wali_kelas') }}">
                
                @error('nama_kelas')
                    <p class="text-xs text-red-500 font-semibold mt-1"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p>
                @enderror
            </div>

            <div class="pt-4 border-t border-slate-100 flex justify-end gap-3 mt-2">
                <button type="button" onclick="toggleModal('modalTambahKelas')" class="px-5 py-2.5 rounded-xl font-bold text-slate-500 hover:bg-slate-100 transition-colors">Batal</button>
                <button type="submit" class="px-6 py-2.5 rounded-xl font-bold bg-purple-600 hover:bg-purple-700 text-white shadow-lg shadow-purple-600/20 transition-all">Simpan Kelas</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function toggleModal(modalID) {
        const modal = document.getElementById(modalID);
        if (!modal) return;
        
        if (modal.classList.contains('hidden')) {
            modal.classList.remove('hidden');
            setTimeout(() => {
                modal.classList.remove('opacity-0');
            }, 10);
        } else {
            modal.classList.add('opacity-0');
            setTimeout(() => {
                modal.classList.add('hidden');
            }, 200);
        }
    }

    // Otomatis membuka kembali modal tambah jika ada kesalahan validasi
    document.addEventListener("DOMContentLoaded", function() {
        @if($errors->any() && !request()->routeIs('*.update*'))
            toggleModal('modalTambahKelas');
        @endif
    });
</script>
@endpush