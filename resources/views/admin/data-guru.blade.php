@extends('layouts.admin')

@section('content')
<!-- Header Utama -->
<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-black text-slate-800 tracking-tight">Data Tenaga Pendidik</h1>
        <p class="text-slate-500 text-sm mt-1">Kelola profil, mata pelajaran, serta kredensial akun login guru.</p>
    </div>
    <button onclick="toggleModal('modalTambahGuru')" class="w-fit bg-blue-600 hover:bg-blue-700 text-white font-bold py-2.5 px-6 rounded-xl shadow-lg shadow-blue-600/20 transition-all flex items-center gap-2">
        <i class="fas fa-plus"></i> Tambah Guru
    </button>
</div>

<!-- Alert Notifikasi Sukses -->
@if(session('success'))
    <div class="mb-6 bg-emerald-50 text-emerald-600 p-4 rounded-2xl font-bold border border-emerald-200 flex items-center gap-3">
        <i class="fas fa-check-circle text-xl"></i> {{ session('success') }}
    </div>
@endif

<!-- FITUR PENCARIAN & TOMBOL EKSPOR -->
<div class="mb-8 bg-white p-5 rounded-3xl border border-slate-200/80 shadow-sm flex flex-col lg:flex-row lg:items-center gap-6 justify-between">
    <div class="flex items-center gap-4 w-full lg:w-1/2">
        <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl shadow-sm shrink-0">
            <i class="fas fa-search"></i>
        </div>
        <div class="w-full relative">
            <input type="text" id="searchInputGuru" onkeyup="searchTable('searchInputGuru', 'tabelGuru')" placeholder="Cari nama guru atau mata pelajaran..." class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-2.5 text-sm font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 shadow-sm">
            <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
        </div>
    </div>
    
    <div class="flex flex-col sm:flex-row items-center gap-4 w-full lg:w-auto">
        <div class="h-10 w-px bg-slate-200 hidden sm:block"></div>
        <!-- Tombol Aksi Ekspor -->
        <div class="flex items-center gap-2.5 w-full sm:w-auto justify-end">
            <a href="{{ route('admin.guru.cetak', ['format' => 'print']) }}" target="_blank" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold transition-all flex items-center justify-center gap-2 shadow-sm w-full sm:w-auto">
                <i class="fas fa-print"></i> <span class="hidden sm:inline">Cetak</span>
            </a>
            <a href="{{ route('admin.guru.cetak', ['format' => 'print']) }}" target="_blank" class="px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition-all flex items-center justify-center gap-2 shadow-sm w-full sm:w-auto">
                <i class="fas fa-file-pdf"></i> <span class="hidden sm:inline">PDF</span>
            </a>
            <a href="{{ route('admin.guru.cetak', ['format' => 'excel']) }}" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition-all flex items-center justify-center gap-2 shadow-sm w-full sm:w-auto">
                <i class="fas fa-file-excel"></i> <span class="hidden sm:inline">Excel</span>
            </a>
        </div>
    </div>
</div>

<!-- Tabel Data Guru -->
<div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden mb-8">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse" id="tabelGuru">
            <thead>
                <tr class="bg-slate-50 text-slate-500 text-[11px] uppercase tracking-wider border-b border-slate-100">
                    <th class="px-6 py-4 font-extrabold">Profil Guru</th>
                    <th class="px-6 py-4 font-extrabold">Tugas & Mapel</th>
                    <th class="px-6 py-4 font-extrabold text-center">Riwayat</th>
                    <th class="px-6 py-4 font-extrabold text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-sm">
                @forelse($gurus as $guru)
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-6 py-4">
                            <div onclick="toggleModal('modalDetailGuru{{ $guru->id }}')" class="flex items-center gap-4 cursor-pointer group w-fit">
                                <div class="relative shrink-0">
                                    @if($guru->foto)
                                        <img src="{{ asset('storage/' . $guru->foto) }}" alt="Foto" class="w-12 h-12 rounded-full object-cover shadow-sm border border-slate-200 group-hover:scale-105 group-hover:ring-4 group-hover:ring-blue-100 transition-all">
                                    @else
                                        <div class="w-12 h-12 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center font-bold text-lg shadow-sm border border-blue-200 group-hover:scale-105 group-hover:ring-4 group-hover:ring-blue-100 transition-all">
                                            {{ strtoupper(substr($guru->name, 0, 1)) }}
                                        </div>
                                    @endif
                                </div>
                                <div>
                                    <p class="font-bold text-slate-800 group-hover:text-blue-600 transition-colors mb-0.5 guru-name">{{ $guru->name }}</p>
                                    <p class="text-[11px] text-slate-500 font-mono font-medium"><i class="fas fa-user-lock text-slate-400 mr-1"></i>{{ $guru->username }}</p>
                                    <p class="text-[11px] text-blue-600 font-medium mt-0.5"><i class="fas fa-envelope mr-1"></i>{{ $guru->email }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 guru-mapel">
                            @if($guru->wali_kelas)
                                <span class="inline-block bg-purple-50 text-purple-700 text-[10px] font-black px-2.5 py-1 rounded-full border border-purple-200 mb-1.5 uppercase tracking-wider shadow-sm">
                                    Wali Kelas: {{ $guru->wali_kelas }}
                                </span>
                                <br>
                            @endif
                            <span class="font-bold text-slate-700 text-xs"><i class="fas fa-book-open text-blue-400 mr-1.5"></i>{{ $guru->mata_pelajaran ?? 'Belum ditentukan' }}</span>
                        </td>
                        <td class="px-6 py-4 text-center">
                            @if($guru->riwayat_pendidikan)
                                <button type="button" onclick="toggleModal('modalRiwayat{{ $guru->id }}')" class="text-emerald-700 bg-emerald-50 hover:bg-emerald-600 hover:text-white border border-emerald-200 px-3.5 py-1.5 rounded-xl text-[11px] font-black transition-all inline-flex items-center gap-1.5 shadow-sm uppercase tracking-wider">
                                    <i class="fas fa-graduation-cap"></i> Lihat
                                </button>
                            @else
                                <span class="text-[11px] font-bold text-slate-300 italic">-</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <button type="button" onclick="toggleModal('modalEditGuru{{ $guru->id }}')" class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 hover:bg-amber-500 hover:text-white flex items-center justify-center transition-all shadow-sm border border-amber-200/50" title="Edit Profil">
                                    <i class="fas fa-pen text-xs"></i>
                                </button>
                                <button type="button" onclick="toggleModal('modalHapusGuru{{ $guru->id }}')" class="w-8 h-8 rounded-lg bg-red-50 text-red-500 hover:bg-red-500 hover:text-white flex items-center justify-center transition-all shadow-sm border border-red-200/50" title="Hapus Akun">
                                    <i class="fas fa-trash text-xs"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr id="emptyRowGuru">
                        <td colspan="4" class="px-6 py-12 text-center text-slate-400">
                            <i class="fas fa-chalkboard-teacher text-4xl mb-3 opacity-30 block"></i>
                            <p class="font-bold">Belum ada data tenaga pendidik.</p>
                        </td>
                    </tr>
                @endforelse
                    <tr id="noResultGuru" class="hidden">
                        <td colspan="4" class="px-6 py-12 text-center text-slate-400">
                            <i class="fas fa-search text-4xl mb-3 opacity-30 block"></i>
                            <p class="font-bold">Guru tidak ditemukan.</p>
                        </td>
                    </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- DATA DROPDOWN MASTER -->
@php
    $kelasRecords = \Illuminate\Support\Facades\DB::table('kelas')->get();
    // Mengecek apakah tabel sudah ada sebelum mengambil data
   // Variabel disesuaikan menjadi $mapelRecords
    $mapelRecords = \Illuminate\Support\Facades\Schema::hasTable('mata_pelajaran') 
                ? \Illuminate\Support\Facades\DB::table('mata_pelajaran')->get() 
                : collect();
    
    // Mengambil semua mapel yang sudah ditugaskan ke guru
    $assignedMapels = \Illuminate\Support\Facades\DB::table('user')
                        ->whereNotNull('mata_pelajaran')
                        ->pluck('mata_pelajaran')
                        ->toArray();
                        
    // Mengambil kelas yang sudah ada wali kelasnya di tabel user (untuk cross-check)
    $assignedWaliKelas = \Illuminate\Support\Facades\DB::table('user')
                        ->whereNotNull('wali_kelas')
                        ->where('wali_kelas', '!=', '')
                        ->pluck('name', 'wali_kelas')
                        ->toArray();
@endphp

<!-- DAFTAR MODAL -->
@foreach($gurus as $guru)
    <!-- Modal Detail Profil Guru -->
    <div id="modalDetailGuru{{ $guru->id }}" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-md" onclick="toggleModal('modalDetailGuru{{ $guru->id }}')"></div>
        <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg mx-4 relative z-10 overflow-hidden border border-slate-100">
            <div class="bg-gradient-to-r from-blue-600 to-indigo-700 h-28 relative flex justify-end p-4">
                <button type="button" onclick="toggleModal('modalDetailGuru{{ $guru->id }}')" class="text-white/80 hover:text-white text-lg w-8 h-8 rounded-full bg-black/20 flex items-center justify-center backdrop-blur-sm">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="px-6 pb-6 text-center -mt-14 relative">
                <div class="inline-block p-1 bg-white rounded-full shadow-xl mb-3">
                    @if($guru->foto)
                        <img src="{{ asset('storage/' . $guru->foto) }}" alt="Foto" class="w-28 h-28 rounded-full object-cover border-2 border-slate-100">
                    @else
                        <div class="w-28 h-28 rounded-full bg-blue-100 text-blue-600 font-black text-4xl flex items-center justify-center border-2 border-blue-200 shadow-inner">
                            {{ strtoupper(substr($guru->name, 0, 1)) }}
                        </div>
                    @endif
                </div>

                <h3 class="text-xl font-black text-slate-800">{{ $guru->name }}</h3>
                <p class="text-xs font-mono text-slate-500 mt-1"><i class="fas fa-id-badge text-blue-500 mr-1"></i> Username: {{ $guru->username }}</p>
                <p class="text-xs font-semibold text-blue-600 mt-0.5"><i class="fas fa-envelope mr-1"></i> {{ $guru->email }}</p>

                <div class="flex items-center justify-center gap-2 mt-4">
                    <span class="bg-blue-50 text-blue-700 text-xs font-bold px-3 py-1 rounded-full border border-blue-100">
                        <i class="fas fa-book-open mr-1"></i> {{ $guru->mata_pelajaran ?? 'Mapel Belum Diatur' }}
                    </span>
                    @if($guru->wali_kelas)
                        <span class="bg-purple-50 text-purple-700 text-xs font-bold px-3 py-1 rounded-full border border-purple-100">
                            <i class="fas fa-user-tie mr-1"></i> Wali Kelas {{ $guru->wali_kelas }}
                        </span>
                    @endif
                </div>

                <div class="mt-6 text-left bg-slate-50 p-4 rounded-2xl border border-slate-100">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Riwayat Pendidikan</p>
                    <p class="text-xs text-slate-700 font-medium whitespace-pre-wrap">{{ $guru->riwayat_pendidikan ?? 'Belum ada riwayat pendidikan yang dicatat.' }}</p>
                </div>

                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" onclick="toggleModal('modalDetailGuru{{ $guru->id }}')" class="w-full py-2.5 rounded-xl font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 transition-colors text-xs">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Riwayat Pendidikan -->
    @if($guru->riwayat_pendidikan)
        <div id="modalRiwayat{{ $guru->id }}" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
            <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" onclick="toggleModal('modalRiwayat{{ $guru->id }}')"></div>
            <div class="bg-white rounded-3xl shadow-2xl w-full max-w-md mx-4 relative z-10 p-6 border border-slate-100">
                <div class="flex justify-between items-center mb-4 pb-3 border-b border-slate-100">
                    <h3 class="font-bold text-slate-800 flex items-center gap-2">
                        <i class="fas fa-graduation-cap text-emerald-500"></i> Riwayat Pendidikan
                    </h3>
                    <button type="button" onclick="toggleModal('modalRiwayat{{ $guru->id }}')" class="text-slate-400 hover:text-red-500"><i class="fas fa-times"></i></button>
                </div>
                <p class="text-xs font-bold text-slate-400 mb-2 uppercase tracking-wider">{{ $guru->name }}</p>
                <div class="bg-slate-50 p-4 rounded-2xl text-sm text-slate-700 whitespace-pre-wrap border border-slate-100 font-medium leading-relaxed">
                    {{ $guru->riwayat_pendidikan }}
                </div>
            </div>
        </div>
    @endif

    <!-- Modal Edit Guru -->
    <div id="modalEditGuru{{ $guru->id }}" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
        <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" onclick="toggleModal('modalEditGuru{{ $guru->id }}')"></div>
        <div class="bg-white rounded-3xl shadow-2xl w-full max-w-2xl mx-4 relative z-10 max-h-[90vh] overflow-y-auto border border-slate-100">
            <div class="p-6 border-b border-slate-100 flex justify-between items-center sticky top-0 bg-white/95 backdrop-blur-md z-20">
                <h3 class="text-xl font-bold text-slate-800">Edit Profil & Akun Guru</h3>
                <button type="button" onclick="toggleModal('modalEditGuru{{ $guru->id }}')" class="text-slate-400 hover:text-red-500 text-lg"><i class="fas fa-times"></i></button>
            </div>
            <form action="{{ route('admin.guru.update', $guru->id) }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                @csrf 
                @method('PUT')
                
                <input type="hidden" name="guru_id" value="{{ $guru->id }}">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Nama Lengkap</label>
                        <input type="text" name="name" value="{{ old('name', $guru->name) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm font-medium focus:bg-white focus:ring-2 focus:ring-blue-500 focus:outline-none transition-all" required>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Username / NUPTK</label>
                        <input type="text" name="username" value="{{ old('username', $guru->username) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm font-medium focus:bg-white focus:ring-2 focus:ring-blue-500 focus:outline-none transition-all" required>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Email</label>
                        <input type="email" name="email" value="{{ old('email', $guru->email) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm font-medium focus:bg-white focus:ring-2 focus:ring-blue-500 focus:outline-none transition-all" required>
                    </div>
                    <div x-data="{ showPass: false }">
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Reset Password (Opsional)</label>
                        <div class="relative">
                            <input :type="showPass ? 'text' : 'password'" name="password" minlength="8" placeholder="Ketik sandi baru jika lupa" class="w-full bg-slate-50 border @error('password') border-red-500 bg-red-50/30 @else border-slate-200 @enderror rounded-xl px-4 py-2.5 pr-10 text-sm font-medium focus:bg-white focus:ring-2 focus:ring-blue-500 focus:outline-none transition-all">
                            <button type="button" @click="showPass = !showPass" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-blue-600 transition-colors">
                                <i :class="showPass ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
                            </button>
                        </div>
                        @error('password')
                            <p class="text-xs text-red-500 font-semibold mt-1"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p>
                        @enderror
                        <p class="text-[10px] text-amber-600 mt-1 font-medium">*Kosongkan jika tidak diubah. Minimal 8 karakter jika diisi baru.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Mata Pelajaran</label>
                        <select name="mata_pelajaran" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm font-medium focus:bg-white focus:ring-2 focus:ring-blue-500 focus:outline-none transition-all" required>
                            <option value="" disabled>-- Pilih Mata Pelajaran --</option>
                            @foreach($mapelRecords as $mapel)
                                @php
                                    $isMapelAssigned = in_array($mapel->nama_mapel, $assignedMapels);
                                    $isMyMapel = $guru->mata_pelajaran === $mapel->nama_mapel;
                                @endphp
                                <option value="{{ $mapel->nama_mapel }}" 
                                    {{ old('mata_pelajaran', $guru->mata_pelajaran) == $mapel->nama_mapel ? 'selected' : '' }}
                                    {{ $isMapelAssigned && !$isMyMapel ? 'disabled' : '' }}>
                                    {{ $mapel->nama_mapel }} {{ $isMapelAssigned && !$isMyMapel ? '(Sudah Dipilih Guru Lain)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Wali Kelas (Opsional)</label>
                        <select name="wali_kelas" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm font-medium focus:bg-white focus:ring-2 focus:ring-blue-500 focus:outline-none transition-all">
                            <option value="">-- Bukan Wali Kelas --</option>
                            @foreach($kelasRecords as $kelas)
                                @php
                                    $isOccupiedBySomeoneElse = false;
                                    $occupantName = '';
                                    
                                    if (array_key_exists($kelas->nama_kelas, $assignedWaliKelas)) {
                                        if ($assignedWaliKelas[$kelas->nama_kelas] !== $guru->name) {
                                            $isOccupiedBySomeoneElse = true;
                                            $occupantName = $assignedWaliKelas[$kelas->nama_kelas];
                                        }
                                    } elseif (!empty($kelas->wali_kelas) && $kelas->wali_kelas !== $guru->name) {
                                        $isOccupiedBySomeoneElse = true;
                                        $occupantName = $kelas->wali_kelas;
                                    }
                                @endphp
                                <option value="{{ $kelas->nama_kelas }}" 
                                    {{ old('wali_kelas', $guru->wali_kelas) == $kelas->nama_kelas ? 'selected' : '' }}
                                    {{ $isOccupiedBySomeoneElse ? 'disabled' : '' }}>
                                    Kelas {{ $kelas->nama_kelas }} {{ $isOccupiedBySomeoneElse ? '(Terisi: ' . $occupantName . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Foto Profil (Opsional)</label>
                    <input type="file" name="foto" accept="image/*" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm font-medium focus:outline-none file:mr-3 file:py-1.5 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Riwayat Pendidikan</label>
                    <textarea name="riwayat_pendidikan" rows="2" placeholder="Contoh: S1 Sistem Informasi" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm font-medium focus:bg-white focus:ring-2 focus:ring-blue-500 focus:outline-none transition-all">{{ old('riwayat_pendidikan', $guru->riwayat_pendidikan) }}</textarea>
                </div>

                <div class="pt-3 border-t border-slate-100 flex justify-end gap-3">
                    <button type="button" onclick="toggleModal('modalEditGuru{{ $guru->id }}')" class="px-5 py-2.5 rounded-xl font-bold text-slate-500 hover:bg-slate-100 transition-colors">Batal</button>
                    <button type="submit" class="px-6 py-2.5 rounded-xl font-bold bg-blue-600 hover:bg-blue-700 text-white shadow-lg shadow-blue-600/20 transition-all">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Hapus Guru -->
    <div id="modalHapusGuru{{ $guru->id }}" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
        <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" onclick="toggleModal('modalHapusGuru{{ $guru->id }}')"></div>
        <div class="bg-white rounded-3xl shadow-2xl w-full max-w-sm mx-4 relative z-10 p-6 text-center border border-slate-100">
            <div class="w-16 h-16 rounded-full bg-red-100 text-red-500 flex items-center justify-center text-2xl mx-auto mb-4">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <h3 class="text-xl font-black text-slate-800 mb-2">Hapus Guru?</h3>
            <p class="text-sm text-slate-500 mb-6">Data <span class="font-bold text-slate-800">{{ $guru->name }}</span> beserta seluruh riwayatnya akan dihapus permanen.</p>
            <div class="flex gap-3 justify-center">
                <button type="button" onclick="toggleModal('modalHapusGuru{{ $guru->id }}')" class="px-4 py-2.5 rounded-xl font-bold text-slate-500 hover:bg-slate-100 transition-colors">Batal</button>
                <form action="{{ route('admin.guru.destroy', $guru->id) }}" method="POST">
                    @csrf 
                    @method('DELETE')
                    <button type="submit" class="px-5 py-2.5 rounded-xl font-bold bg-red-500 hover:bg-red-600 text-white shadow-lg shadow-red-500/20 transition-all">Ya, Hapus!</button>
                </form>
            </div>
        </div>
    </div>
@endforeach

<!-- MODAL TAMBAH GURU -->
<div id="modalTambahGuru" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
    <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" onclick="toggleModal('modalTambahGuru')"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-2xl mx-4 relative z-10 max-h-[90vh] overflow-y-auto border border-slate-100">
        <div class="p-6 border-b border-slate-100 flex justify-between items-center sticky top-0 bg-white/95 backdrop-blur-md z-20">
            <h3 class="text-xl font-bold text-slate-800">Tambah Guru & Akun Baru</h3>
            <button type="button" onclick="toggleModal('modalTambahGuru')" class="text-slate-400 hover:text-red-500 text-lg"><i class="fas fa-times"></i></button>
        </div>
        <form action="{{ route('admin.guru.store') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
            @csrf
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Nama Lengkap</label>
                    <input type="text" name="name" value="{{ old('name') }}" class="w-full bg-slate-50 border @error('name') border-red-500 bg-red-50/30 @else border-slate-200 @enderror rounded-xl px-4 py-2.5 text-sm font-medium focus:bg-white focus:ring-2 focus:ring-blue-500" required>
                    @error('name')
                        <p class="text-xs text-red-500 font-semibold mt-1"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Username / NUPTK</label>
                    <input type="text" name="username" value="{{ old('username') }}" class="w-full bg-slate-50 border @error('username') border-red-500 bg-red-50/30 @else border-slate-200 @enderror rounded-xl px-4 py-2.5 text-sm font-medium focus:bg-white focus:ring-2 focus:ring-blue-500" required>
                    @error('username')
                        <p class="text-xs text-red-500 font-semibold mt-1"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" class="w-full bg-slate-50 border @error('email') border-red-500 bg-red-50/30 @else border-slate-200 @enderror rounded-xl px-4 py-2.5 text-sm font-medium focus:bg-white focus:ring-2 focus:ring-blue-500" required>
                    @error('email')
                        <p class="text-xs text-red-500 font-semibold mt-1"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p>
                    @enderror
                </div>
                <div x-data="{ showPass: false }">
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Kata Sandi (Password)</label>
                    <div class="relative">
                        <input :type="showPass ? 'text' : 'password'" name="password" minlength="8" class="w-full bg-slate-50 border @error('password') border-red-500 bg-red-50/30 @else border-slate-200 @enderror rounded-xl px-4 py-2.5 pr-10 text-sm font-medium focus:bg-white focus:ring-2 focus:ring-blue-500" required>
                        <button type="button" @click="showPass = !showPass" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-blue-600 transition-colors">
                            <i :class="showPass ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
                        </button>
                    </div>
                    @error('password')
                        <p class="text-xs text-red-500 font-semibold mt-1"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p>
                    @enderror
                    <p class="text-[10px] text-slate-500 mt-1 font-medium">*Sandi harus minimal berisi 8 karakter.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Mata Pelajaran</label>
                    <select name="mata_pelajaran" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm font-medium focus:bg-white focus:ring-2 focus:ring-blue-500" required>
                        <option value="" disabled selected>-- Pilih Mata Pelajaran --</option>
                        @foreach($mapelRecords as $mapel)
                            @php
                                $isMapelAssigned = in_array($mapel->nama_mapel, $assignedMapels);
                            @endphp
                            <option value="{{ $mapel->nama_mapel }}" 
                                {{ old('mata_pelajaran') == $mapel->nama_mapel ? 'selected' : '' }}
                                {{ $isMapelAssigned ? 'disabled' : '' }}>
                                {{ $mapel->nama_mapel }} {{ $isMapelAssigned ? '(Sudah Dipilih Guru Lain)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Wali Kelas (Opsional)</label>
                    <select name="wali_kelas" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm font-medium focus:bg-white focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Bukan Wali Kelas --</option>
                        @foreach($kelasRecords as $kelas)
                            @php
                                $isOccupied = false;
                                $occupantName = '';
                                
                                if (array_key_exists($kelas->nama_kelas, $assignedWaliKelas)) {
                                    $isOccupied = true;
                                    $occupantName = $assignedWaliKelas[$kelas->nama_kelas];
                                } elseif (!empty($kelas->wali_kelas)) {
                                    $isOccupied = true;
                                    $occupantName = $kelas->wali_kelas;
                                }
                            @endphp
                            <option value="{{ $kelas->nama_kelas }}" 
                                {{ old('wali_kelas') == $kelas->nama_kelas ? 'selected' : '' }}
                                {{ $isOccupied ? 'disabled' : '' }}>
                                Kelas {{ $kelas->nama_kelas }} {{ $isOccupied ? '(Terisi: ' . $occupantName . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            
            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Upload Foto Profil (Opsional)</label>
                <input type="file" name="foto" accept="image/*" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm font-medium">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Riwayat Pendidikan</label>
                <textarea name="riwayat_pendidikan" rows="2" placeholder="Contoh: S1 Pendidikan" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm font-medium">{{ old('riwayat_pendidikan') }}</textarea>
            </div>

            <div class="pt-3 border-t border-slate-100 flex justify-end gap-3">
                <button type="button" onclick="toggleModal('modalTambahGuru')" class="px-5 py-2.5 rounded-xl font-bold text-slate-500 hover:bg-slate-100 transition-colors">Batal</button>
                <button type="submit" class="px-6 py-2.5 rounded-xl font-bold bg-blue-600 hover:bg-blue-700 text-white shadow-lg shadow-blue-600/20 transition-all">Simpan Guru</button>
            </div>
        </form>
    </div>
</div>

@endsection

@push('scripts')
<script>
    function searchTable(inputId, tableId) {
        let input = document.getElementById(inputId).value.toLowerCase();
        let table = document.getElementById(tableId);
        let tr = table.getElementsByTagName("tr");
        let hasResult = false;

        for (let i = 1; i < tr.length; i++) { 
            if (tr[i].id === 'emptyRowGuru' || tr[i].id === 'noResultGuru') continue;
            
            let nameCol = tr[i].querySelector(".guru-name");
            let mapelCol = tr[i].querySelector(".guru-mapel");
            
            if (nameCol || mapelCol) {
                let nameTxt = nameCol ? nameCol.textContent.toLowerCase() : "";
                let mapelTxt = mapelCol ? mapelCol.textContent.toLowerCase() : "";
                
                if (nameTxt.includes(input) || mapelTxt.includes(input)) {
                    tr[i].style.display = "";
                    hasResult = true;
                } else {
                    tr[i].style.display = "none";
                }
            }
        }
        
        let noResultRow = document.getElementById('noResultGuru');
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

    document.addEventListener("DOMContentLoaded", function() {
        @if($errors->any() && !request()->routeIs('*.update*'))
            toggleModal('modalTambahGuru');
        @endif
    });
</script>
@endpush