@extends('layouts.admin')

@section('title', 'Data Guru & Karyawan')

@section('content')
@php
    $totalPersonel = $gurus->count();
    $countKepsekWali = $gurus->filter(function ($g) {
        $j = mb_strtolower((string) ($g->jabatan ?? ''));
        return str_contains($j, 'kepala sekolah') || str_contains($j, 'wali kelas') || !empty($g->wali_kelas);
    })->count();
    $countGuruMapel = $gurus->filter(function ($g) {
        $j = mb_strtolower((string) ($g->jabatan ?? ''));
        $isNon = str_contains($j, 'tata usaha') || str_contains($j, 'kebersihan') || str_contains($j, 'keamanan') || str_contains($j, 'satpam') || str_contains($j, 'penjaga') || str_contains($j, 'operator') || str_contains($j, 'staf') || str_contains($j, 'staff') || str_contains($j, 'karyawan');
        $isKW = str_contains($j, 'kepala sekolah') || str_contains($j, 'wali kelas') || !empty($g->wali_kelas);
        return !$isNon && !$isKW;
    })->count();
    $countKaryawan = $gurus->filter(function ($g) {
        $j = mb_strtolower((string) ($g->jabatan ?? ''));
        return str_contains($j, 'tata usaha') || str_contains($j, 'kebersihan') || str_contains($j, 'keamanan') || str_contains($j, 'satpam') || str_contains($j, 'penjaga') || str_contains($j, 'operator') || str_contains($j, 'staf') || str_contains($j, 'staff') || str_contains($j, 'karyawan');
    })->count();

    // Siapkan peta data aman untuk modal JavaScript (menghindari error tanda petik pada atribut onclick)
    $guruDataMap = [];
    foreach ($gurus as $gItem) {
        $hasFotoValid = !empty($gItem->foto) && \Illuminate\Support\Facades\Storage::disk('public')->exists($gItem->foto);
        $guruDataMap[(int) $gItem->id] = [
            'id'                 => (int) $gItem->id,
            'name'               => (string) ($gItem->name ?? ''),
            'username'           => (string) ($gItem->username ?? ''),
            'email'              => (string) ($gItem->email ?? ''),
            'jabatan'            => (string) ($gItem->jabatan ?? ''),
            'wali_kelas'         => (string) ($gItem->wali_kelas ?? ''),
            'mata_pelajaran'     => (string) ($gItem->mata_pelajaran ?? ''),
            'riwayat_pendidikan' => (string) ($gItem->riwayat_pendidikan ?? ''),
            'golongan'           => (string) ($gItem->golongan ?? ''),
            'npwp'               => (string) ($gItem->npwp ?? ''),
            'ttl'                => (string) ($gItem->ttl ?? ''),
            'tmt_kerja'          => (string) ($gItem->tmt_kerja ?? ''),
            'masa_kerja'         => (string) ($gItem->masa_kerja ?? ''),
            'alamat'             => (string) ($gItem->alamat ?? ''),
            'foto_url'           => $hasFotoValid ? asset('storage/' . $gItem->foto) . '?v=' . time() : null,
        ];
    }
@endphp

<div class="space-y-6 pb-10">

    {{-- Top Gradient Header Banner --}}
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-blue-700 via-blue-600 to-indigo-600 p-6 sm:p-8 text-white shadow-lg shadow-blue-600/15">
        <div class="absolute -right-10 -top-10 w-56 h-56 rounded-full bg-white/10 blur-2xl pointer-events-none"></div>
        <div class="absolute right-24 -bottom-12 w-44 h-44 rounded-full bg-indigo-400/20 blur-xl pointer-events-none"></div>

        <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
            <div>
                <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-white/15 backdrop-blur-xs text-blue-50 text-xs font-semibold mb-3 border border-white/20">
                    <i class="fa-solid fa-chalkboard-user"></i>
                    <span>Manajemen Pendidik & Tenaga Kependidikan</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Data Guru & Karyawan</h1>
                <p class="text-sm text-blue-100 mt-1.5 max-w-2xl">
                    Klik pada nama atau tombol <strong>Detail</strong> untuk melihat profil lengkap guru, atau klik <strong>Atur Mapel</strong> untuk menghubungkan mata pelajaran pengampu ke menu Mata Pelajaran & Jadwal.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <button type="button" onclick="openModal('modalImportGuru')"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-white text-sm font-bold shadow-md shadow-emerald-950/20 transition cursor-pointer">
                    <i class="fa-solid fa-file-excel"></i>
                    <span>Impor Excel</span>
                </button>

                <a href="{{ route('admin.guru.cetak', ['format' => 'excel']) }}"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 backdrop-blur-xs text-white border border-white/25 text-sm font-semibold transition">
                    <i class="fa-solid fa-file-csv"></i>
                    <span>Ekspor CSV</span>
                </a>

                <a href="{{ route('admin.guru.cetak') }}" target="_blank"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 backdrop-blur-xs text-white border border-white/25 text-sm font-semibold transition">
                    <i class="fa-solid fa-print"></i>
                    <span>Cetak</span>
                </a>

                <button type="button" onclick="openModal('modalTambahGuru')"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white text-blue-700 hover:bg-blue-50 text-sm font-bold shadow-md transition cursor-pointer">
                    <i class="fa-solid fa-plus"></i>
                    <span>Tambah Data</span>
                </button>
            </div>
        </div>
    </div>

    {{-- 4 KPI Summary Cards (Klik untuk Filter Cepat) --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <button type="button" onclick="setQuickFilter('all')"
            class="text-left bg-white hover:border-blue-400 rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-xs transition group cursor-pointer">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400 group-hover:text-blue-600">Total Personel</span>
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                    <i class="fa-solid fa-users text-base"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ $totalPersonel }}</span>
                <span class="text-xs text-slate-500 font-medium">Orang</span>
            </div>
        </button>

        <button type="button" onclick="setQuickFilter('kepsek_wali')"
            class="text-left bg-white hover:border-indigo-400 rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-xs transition group cursor-pointer">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400 group-hover:text-indigo-600">Kepsek & Wali Kelas</span>
                <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <i class="fa-solid fa-user-tie text-base"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ $countKepsekWali }}</span>
                <span class="text-xs text-slate-500 font-medium">Pendidik</span>
            </div>
        </button>

        <button type="button" onclick="setQuickFilter('guru')"
            class="text-left bg-white hover:border-emerald-400 rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-xs transition group cursor-pointer">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400 group-hover:text-emerald-600">Guru Mapel</span>
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i class="fa-solid fa-book-open-reader text-base"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ $countGuruMapel }}</span>
                <span class="text-xs text-slate-500 font-medium">Pengampu</span>
            </div>
        </button>

        <button type="button" onclick="setQuickFilter('karyawan')"
            class="text-left bg-white hover:border-amber-400 rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-xs transition group cursor-pointer">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400 group-hover:text-amber-600">Staf & Karyawan</span>
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i class="fa-solid fa-id-badge text-base"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ $countKaryawan }}</span>
                <span class="text-xs text-slate-500 font-medium">Tenaga Kependidikan</span>
            </div>
        </button>
    </div>

    {{-- Success & Error Validation Banners --}}
    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold flex items-center gap-2.5 shadow-xs">
            <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-sm shadow-xs">
            <div class="font-bold flex items-center gap-2 mb-1">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span>Perhatian:</span>
            </div>
            <ul class="list-disc list-inside space-y-0.5 text-xs">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Search & Filter Bar --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="relative flex-1 max-w-lg">
            <i class="fa-solid fa-magnifying-glass text-slate-400 text-sm absolute left-4 top-1/2 -translate-y-1/2"></i>
            <input type="text" id="searchGuruInput" onkeyup="filterGuruTable()"
                placeholder="Cari nama guru, NUPTK/username, jabatan, mata pelajaran, atau pendidikan..."
                class="w-full pl-11 pr-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('admin.mapel') }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-bold transition">
                <i class="fa-solid fa-link"></i>
                <span>Lihat Keterhubungan di Menu Mapel</span>
            </a>

            <select id="filterJabatanSelect" onchange="filterGuruTable()"
                class="px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl text-slate-700 font-semibold focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                <option value="all">Semua Jabatan ({{ $totalPersonel }})</option>
                <option value="kepala sekolah">Kepala Sekolah</option>
                <option value="wali kelas">Wali Kelas</option>
                <option value="kepsek_wali">Kepala Sekolah & Wali Kelas</option>
                <option value="guru">Guru Mata Pelajaran</option>
                <option value="karyawan">Staf & Karyawan (TU/Kebersihan/Keamanan)</option>
            </select>
        </div>
    </div>

    {{-- Desktop Table View --}}
    <div class="hidden md:block bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse" id="guruTable">
                <thead>
                    <tr class="bg-slate-50/90 border-b border-slate-200/80 text-[11px] font-extrabold uppercase tracking-wider text-slate-500">
                        <th class="py-4 px-4 w-14 text-center">No</th>
                        <th class="py-4 px-4">Pendidik / Karyawan</th>
                        <th class="py-4 px-4">NUPTK / Username</th>
                        <th class="py-4 px-4">Jabatan</th>
                        <th class="py-4 px-4">Mata Pelajaran Pengampu</th>
                        <th class="py-4 px-4">Pendidikan</th>
                        <th class="py-4 px-4 text-center w-36">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($gurus as $index => $guru)
                        @php
                            $jabatanTampil = trim((string) ($guru->jabatan ?? ''));
                            if ($jabatanTampil === '') {
                                $jabatanTampil = !empty($guru->wali_kelas) ? 'Wali Kelas ' . $guru->wali_kelas : 'Guru Mata Pelajaran';
                            }
                            $jabLower = mb_strtolower($jabatanTampil);

                            $isKepsek = str_contains($jabLower, 'kepala sekolah');
                            $isWali = str_contains($jabLower, 'wali kelas') || !empty($guru->wali_kelas);
                            $isKaryawan = str_contains($jabLower, 'tata usaha')
                                || str_contains($jabLower, 'kebersihan')
                                || str_contains($jabLower, 'keamanan')
                                || str_contains($jabLower, 'satpam')
                                || str_contains($jabLower, 'penjaga')
                                || str_contains($jabLower, 'operator')
                                || str_contains($jabLower, 'staf')
                                || str_contains($jabLower, 'staff')
                                || str_contains($jabLower, 'karyawan');

                            $kategoriFilter = $isKepsek ? 'kepala sekolah' : ($isWali ? 'wali kelas' : ($isKaryawan ? 'karyawan' : 'guru'));

                            if ($isKepsek) {
                                $badgeClass = 'bg-amber-50 text-amber-700 border-amber-200';
                                $dotClass = 'bg-amber-500';
                                $avatarGrad = 'from-amber-500 to-orange-600';
                            } elseif ($isWali) {
                                $badgeClass = 'bg-indigo-50 text-indigo-700 border-indigo-200';
                                $dotClass = 'bg-indigo-500';
                                $avatarGrad = 'from-blue-600 to-indigo-600';
                            } elseif ($isKaryawan) {
                                $badgeClass = 'bg-slate-100 text-slate-700 border-slate-200';
                                $dotClass = 'bg-slate-500';
                                $avatarGrad = 'from-slate-600 to-slate-700';
                            } else {
                                $badgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                                $dotClass = 'bg-emerald-500';
                                $avatarGrad = 'from-emerald-600 to-teal-600';
                            }

                            $mapelArray = array_values(array_filter(array_map('trim', explode(',', (string) ($guru->mata_pelajaran ?? '')))));
                            $initials = collect(explode(' ', preg_replace('/[^a-zA-Z\s]/', '', $guru->name)))
                                ->filter()
                                ->take(2)
                                ->map(fn($w) => strtoupper(substr($w, 0, 1)))
                                ->implode('') ?: 'GR';

                            $fotoUrlRow = $guruDataMap[(int) $guru->id]['foto_url'] ?? null;
                        @endphp
                        <tr class="hover:bg-blue-50/35 transition guru-row group"
                            data-search="{{ mb_strtolower($guru->name . ' ' . $guru->username . ' ' . $guru->email . ' ' . $jabatanTampil . ' ' . ($guru->mata_pelajaran ?? '') . ' ' . ($guru->riwayat_pendidikan ?? '')) }}"
                            data-category="{{ $kategoriFilter }}">
                            <td class="py-4 px-4 text-center">
                                <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-slate-100 text-slate-600 font-bold text-xs">
                                    {{ $index + 1 }}
                                </span>
                            </td>

                            {{-- Klik Nama / Foto untuk melihat Detail Lengkap --}}
                            <td class="py-4 px-4">
                                <div class="flex items-center gap-3.5">
                                    @if($fotoUrlRow)
                                        <button type="button" onclick="openLightboxFoto({{ (int) $guru->id }})"
                                            title="Klik untuk memperbesar foto"
                                            class="shrink-0 rounded-full focus:outline-none cursor-zoom-in">
                                            <img src="{{ $fotoUrlRow }}" alt="{{ $guru->name }}"
                                                class="w-11 h-11 rounded-full object-cover border-2 border-white shadow-sm group-hover:scale-105 transition">
                                        </button>
                                    @else
                                        <div onclick="openDetailGuruModal({{ (int) $guru->id }})"
                                            class="w-11 h-11 rounded-full bg-gradient-to-br {{ $avatarGrad }} text-white font-bold text-xs flex items-center justify-center shadow-sm shrink-0 group-hover:scale-105 transition cursor-pointer">
                                            {{ $initials }}
                                        </div>
                                    @endif
                                    <div onclick="openDetailGuruModal({{ (int) $guru->id }})" class="min-w-0 cursor-pointer">
                                        <div class="font-bold text-slate-800 group-hover:text-blue-600 transition truncate flex items-center gap-1.5">
                                            <span>{{ $guru->name }}</span>
                                            <i class="fa-solid fa-up-right-from-square text-[10px] text-slate-300 group-hover:text-blue-500"></i>
                                        </div>
                                        <div class="text-xs text-slate-400 truncate flex items-center gap-1.5 mt-0.5">
                                            <i class="fa-regular fa-envelope text-[10px]"></i>
                                            <span>{{ $guru->email }}</span>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="py-4 px-4">
                                <button type="button" data-copy="{{ $guru->username }}" onclick="copyText(this.dataset.copy, this)"
                                    title="Salin username"
                                    class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200/80 text-slate-700 font-mono text-xs font-semibold transition cursor-pointer">
                                    <span>{{ $guru->username }}</span>
                                    <i class="fa-regular fa-copy text-slate-400"></i>
                                </button>
                            </td>

                            <td class="py-4 px-4">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full border text-xs font-bold {{ $badgeClass }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $dotClass }}"></span>
                                    <span>{{ $jabatanTampil }}</span>
                                </span>
                            </td>

                            {{-- Mata Pelajaran Terhubung ke Menu Mata Pelajaran --}}
                            <td class="py-4 px-4">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if($isKaryawan)
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-slate-100 text-slate-500 text-xs font-medium">
                                            Non-Mengajar
                                        </span>
                                    @elseif($isWali && count($mapelArray) > 2)
                                        <div class="flex flex-col items-start gap-1">
                                            <button type="button" onclick="openDetailGuruModal({{ (int) $guru->id }})"
                                                class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-[11px] font-extrabold transition cursor-pointer">
                                                <span>SEMUA MAPEL KELAS {{ $guru->wali_kelas }} ({{ count($mapelArray) }})</span>
                                            </button>
                                            <div class="flex flex-wrap items-center gap-1">
                                                @foreach(array_slice($mapelArray, 0, 2) as $mPreview)
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md border border-blue-200 bg-blue-50/60 text-blue-700 text-[11px] font-semibold">
                                                        {{ $mPreview }}
                                                    </span>
                                                @endforeach
                                                @if(count($mapelArray) > 2)
                                                    <span class="text-[11px] font-semibold text-slate-400">+{{ count($mapelArray) - 2 }} lainnya</span>
                                                @endif
                                            </div>
                                        </div>
                                    @elseif(count($mapelArray) > 0)
                                        @foreach($mapelArray as $mItem)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-blue-200 bg-blue-50/70 text-blue-700 text-xs font-bold">
                                                <i class="fa-solid fa-book text-[10px] text-blue-500"></i>
                                                <span>{{ $mItem }}</span>
                                            </span>
                                        @endforeach
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 text-amber-700 text-xs font-semibold">
                                            Belum Diatur
                                        </span>
                                    @endif

                                    @if(!$isKaryawan)
                                        <button type="button" onclick="openAturMapelModal({{ (int) $guru->id }})"
                                            title="Hubungkan / Atur Mata Pelajaran"
                                            class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-slate-100 hover:bg-blue-600 text-slate-600 hover:text-white text-[11px] font-bold transition cursor-pointer">
                                            <i class="fa-solid fa-sliders text-[10px]"></i>
                                            <span>Atur</span>
                                        </button>
                                    @endif
                                </div>
                            </td>

                            <td class="py-4 px-4">
                                @if(!empty($guru->riwayat_pendidikan))
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-slate-50 border border-slate-200 text-slate-700 text-xs font-semibold">
                                        <i class="fa-solid fa-graduation-cap text-slate-400"></i>
                                        <span>{{ $guru->riwayat_pendidikan }}</span>
                                    </span>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>

                            <td class="py-4 px-4 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                        onclick="openDetailGuruModal({{ (int) $guru->id }})"
                                        title="Lihat Detail Lengkap"
                                        class="w-8 h-8 rounded-xl bg-blue-50 hover:bg-blue-600 text-blue-600 hover:text-white flex items-center justify-center transition cursor-pointer">
                                        <i class="fa-solid fa-eye text-xs"></i>
                                    </button>
                                    <button type="button"
                                        onclick="openEditGuruModal({{ (int) $guru->id }})"
                                        title="Edit Data & Mapel"
                                        class="w-8 h-8 rounded-xl bg-amber-50 hover:bg-amber-500 text-amber-600 hover:text-white flex items-center justify-center transition cursor-pointer">
                                        <i class="fa-solid fa-pen-to-square text-xs"></i>
                                    </button>
                                    <form action="{{ route('admin.guru.destroy', $guru->id) }}" method="POST"
                                        onsubmit="return confirm('Hapus permanen data {{ addslashes($guru->name) }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Hapus Data"
                                            class="w-8 h-8 rounded-xl bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white flex items-center justify-center transition cursor-pointer">
                                            <i class="fa-solid fa-trash-can text-xs"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400">
                                <i class="fa-solid fa-users-slash text-3xl mb-2 block"></i>
                                <p class="text-sm font-medium">Belum ada data guru atau karyawan.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Mobile Card View --}}
    <div class="grid grid-cols-1 gap-3.5 md:hidden" id="guruMobileList">
        @foreach($gurus as $guru)
            @php
                $jabatanTampil = trim((string) ($guru->jabatan ?? ''));
                if ($jabatanTampil === '') {
                    $jabatanTampil = !empty($guru->wali_kelas) ? 'Wali Kelas ' . $guru->wali_kelas : 'Guru Mata Pelajaran';
                }
                $jabLower = mb_strtolower($jabatanTampil);
                $isKepsek = str_contains($jabLower, 'kepala sekolah');
                $isWali = str_contains($jabLower, 'wali kelas') || !empty($guru->wali_kelas);
                $isKaryawan = str_contains($jabLower, 'tata usaha')
                    || str_contains($jabLower, 'kebersihan')
                    || str_contains($jabLower, 'keamanan')
                    || str_contains($jabLower, 'satpam')
                    || str_contains($jabLower, 'penjaga')
                    || str_contains($jabLower, 'operator')
                    || str_contains($jabLower, 'staf')
                    || str_contains($jabLower, 'staff')
                    || str_contains($jabLower, 'karyawan');
                $kategoriFilter = $isKepsek ? 'kepala sekolah' : ($isWali ? 'wali kelas' : ($isKaryawan ? 'karyawan' : 'guru'));
                $fotoUrlMobile = $guruDataMap[(int) $guru->id]['foto_url'] ?? null;
            @endphp
            <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-xs guru-card"
                data-search="{{ mb_strtolower($guru->name . ' ' . $guru->username . ' ' . $guru->email . ' ' . $jabatanTampil . ' ' . ($guru->mata_pelajaran ?? '') . ' ' . ($guru->riwayat_pendidikan ?? '')) }}"
                data-category="{{ $kategoriFilter }}">
                <div class="flex items-start justify-between gap-3">
                    <div onclick="openDetailGuruModal({{ (int) $guru->id }})" class="flex items-center gap-3 min-w-0 cursor-pointer">
                        @if($fotoUrlMobile)
                            <img src="{{ $fotoUrlMobile }}" alt="{{ $guru->name }}"
                                class="w-11 h-11 rounded-full object-cover border border-slate-200 shrink-0">
                        @else
                            <div class="w-11 h-11 rounded-full bg-gradient-to-br from-blue-600 to-indigo-600 text-white font-bold text-xs flex items-center justify-center shrink-0">
                                {{ strtoupper(substr($guru->name, 0, 2)) }}
                            </div>
                        @endif
                        <div class="min-w-0">
                            <h3 class="font-bold text-slate-900 text-sm truncate">{{ $guru->name }}</h3>
                            <p class="text-xs text-slate-500 font-mono">{{ $guru->username }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button" onclick="openDetailGuruModal({{ (int) $guru->id }})"
                            class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                            <i class="fa-solid fa-eye text-xs"></i>
                        </button>
                        <button type="button" onclick="openEditGuruModal({{ (int) $guru->id }})"
                            class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                            <i class="fa-solid fa-pen text-xs"></i>
                        </button>
                        <form action="{{ route('admin.guru.destroy', $guru->id) }}" method="POST"
                            onsubmit="return confirm('Hapus permanen data {{ addslashes($guru->name) }}?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center">
                                <i class="fa-solid fa-trash text-xs"></i>
                            </button>
                        </form>
                    </div>
                </div>

                <div class="mt-3 pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2 text-xs">
                    <span class="px-2.5 py-1 rounded-full font-bold {{ $isKepsek ? 'bg-amber-50 text-amber-700' : ($isWali ? 'bg-indigo-50 text-indigo-700' : ($isKaryawan ? 'bg-slate-100 text-slate-700' : 'bg-emerald-50 text-emerald-700')) }}">
                        {{ $jabatanTampil }}
                    </span>
                    <span class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 font-semibold">
                        {{ $isKaryawan ? 'Non-Mengajar' : ($guru->mata_pelajaran ?: 'Belum Diatur') }}
                    </span>
                    @if(!$isKaryawan)
                        <button type="button" onclick="openAturMapelModal({{ (int) $guru->id }})"
                            class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 font-bold">
                            + Atur Mapel
                        </button>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>

{{-- LIGHTBOX PRATINJAU FOTO PROFIL --}}
<div id="modalLightboxFotoGuru" class="fixed inset-0 z-[70] hidden items-center justify-center bg-slate-950/85 backdrop-blur-sm p-4">
    <div class="relative max-w-lg w-full flex flex-col items-center">
        <button type="button" onclick="closeModal('modalLightboxFotoGuru')"
            class="self-end mb-3 w-10 h-10 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition cursor-pointer">
            <i class="fa-solid fa-xmark text-lg"></i>
        </button>
        <img id="lightboxFotoGuruImg" src="" alt="Foto Profil"
            class="max-h-[75vh] w-auto rounded-3xl shadow-2xl border-4 border-white/20 object-contain bg-slate-900">
        <p id="lightboxFotoGuruCaption" class="mt-3 text-white font-bold text-sm text-center"></p>
    </div>
</div>

{{-- MODAL DETAIL LENGKAP GURU & KARYAWAN --}}
<div id="modalDetailGuru" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
    <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-2xl max-h-[92vh] overflow-y-auto">
        <div class="relative bg-gradient-to-r from-blue-700 via-blue-600 to-indigo-600 p-6 text-white">
            <button type="button" onclick="closeModal('modalDetailGuru')"
                class="absolute right-5 top-5 w-9 h-9 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>

            <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                <div id="detailGuruAvatar"
                    class="w-16 h-16 rounded-2xl bg-white/20 border-2 border-white/40 flex items-center justify-center text-xl font-extrabold shadow-md shrink-0 overflow-hidden">
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2 mb-1">
                        <span id="detailGuruJabatanBadge"
                            class="px-3 py-0.5 rounded-full bg-white/20 border border-white/30 text-xs font-bold">
                        </span>
                        <span id="detailGuruGolonganBadge"
                            class="px-2.5 py-0.5 rounded-full bg-amber-400/25 border border-amber-200/40 text-amber-100 text-xs font-bold hidden">
                        </span>
                    </div>
                    <h3 id="detailGuruName" class="text-xl font-extrabold tracking-tight truncate"></h3>
                    <p id="detailGuruEmail" class="text-xs text-blue-100 mt-0.5"></p>
                </div>
            </div>
        </div>

        <div class="p-6 space-y-5">
            <div class="p-4 rounded-2xl bg-blue-50/70 border border-blue-100">
                <div class="flex items-center justify-between gap-2 mb-2.5">
                    <span class="text-xs font-extrabold uppercase tracking-wider text-blue-800 flex items-center gap-1.5">
                        <i class="fa-solid fa-book-open"></i>
                        <span>Mata Pelajaran yang Diampu (Terhubung ke Menu Mapel)</span>
                    </span>
                    <button type="button" id="detailBtnAturMapel"
                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition cursor-pointer">
                        <i class="fa-solid fa-sliders"></i>
                        <span>Atur Mapel</span>
                    </button>
                </div>
                <div id="detailGuruMapelList" class="flex flex-wrap gap-1.5"></div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 text-sm">
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/70">
                    <div class="text-[11px] font-bold uppercase text-slate-400">NUPTK / Username Login</div>
                    <div id="detailGuruUsername" class="font-mono font-bold text-slate-800 mt-0.5"></div>
                </div>

                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/70">
                    <div class="text-[11px] font-bold uppercase text-slate-400">Status Wali Kelas</div>
                    <div id="detailGuruWaliKelas" class="font-bold text-slate-800 mt-0.5"></div>
                </div>

                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/70">
                    <div class="text-[11px] font-bold uppercase text-slate-400">Pendidikan Terakhir</div>
                    <div id="detailGuruPendidikan" class="font-bold text-slate-800 mt-0.5"></div>
                </div>

                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/70">
                    <div class="text-[11px] font-bold uppercase text-slate-400">NPWP</div>
                    <div id="detailGuruNpwp" class="font-mono font-semibold text-slate-800 mt-0.5"></div>
                </div>

                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/70">
                    <div class="text-[11px] font-bold uppercase text-slate-400">Tempat, Tanggal Lahir</div>
                    <div id="detailGuruTtl" class="font-semibold text-slate-800 mt-0.5"></div>
                </div>

                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/70">
                    <div class="text-[11px] font-bold uppercase text-slate-400">TMT & Masa Kerja</div>
                    <div id="detailGuruMasaKerja" class="font-semibold text-slate-800 mt-0.5"></div>
                </div>

                <div class="sm:col-span-2 p-3.5 rounded-xl bg-slate-50 border border-slate-200/70">
                    <div class="text-[11px] font-bold uppercase text-slate-400">Alamat Domisili</div>
                    <div id="detailGuruAlamat" class="font-semibold text-slate-800 mt-0.5"></div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-slate-100">
                <button type="button" id="detailBtnEditFull"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-sm font-bold transition cursor-pointer">
                    <i class="fa-solid fa-pen-to-square"></i>
                    <span>Edit Biodata Lengkap</span>
                </button>
                <button type="button" onclick="closeModal('modalDetailGuru')"
                    class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-bold transition cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

{{-- MODAL CEPAT ATUR / HUBUNGKAN MATA PELAJARAN GURU --}}
<div id="modalAturMapel" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
    <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-xl overflow-hidden">
        <div class="flex items-center justify-between px-6 py-4 bg-gradient-to-r from-blue-600 to-indigo-600 text-white">
            <div>
                <h3 class="text-base font-extrabold">Hubungkan Mata Pelajaran Guru</h3>
                <p id="aturMapelSubtitle" class="text-xs text-blue-100 mt-0.5"></p>
            </div>
            <button type="button" onclick="closeModal('modalAturMapel')" class="text-white/80 hover:text-white cursor-pointer">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form id="formAturMapel" method="POST" class="p-6 space-y-4">
            @csrf
            @method('PUT')
            <input type="hidden" name="mapel_form_submitted" value="1">
            <input type="hidden" name="name" id="aturMapelName">
            <input type="hidden" name="username" id="aturMapelUsername">
            <input type="hidden" name="email" id="aturMapelEmail">
            <input type="hidden" name="jabatan" id="aturMapelJabatan">
            <input type="hidden" name="wali_kelas" id="aturMapelWaliKelas">
            <input type="hidden" name="riwayat_pendidikan" id="aturMapelPendidikan">

            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-xs font-bold text-slate-600">Pilih dari Master Mata Pelajaran:</span>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="pilihMapelWaliKelas()"
                        class="px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-bold transition cursor-pointer">
                        Pilih Mapel Wali Kelas
                    </button>
                    <button type="button" onclick="clearAturMapelCheckboxes()"
                        class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold transition cursor-pointer">
                        Kosongkan
                    </button>
                </div>
            </div>

            @if($mapels->isEmpty())
                <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs">
                    Belum ada data di menu <strong>Mata Pelajaran</strong>. Silakan tambahkan mata pelajaran terlebih dahulu di menu <a href="{{ route('admin.mapel') }}" class="underline font-bold">Mata Pelajaran</a>.
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 max-h-64 overflow-y-auto p-3.5 border border-slate-200 rounded-2xl bg-slate-50/70">
                    @foreach($mapels as $mapel)
                        <label class="flex items-center gap-2.5 p-2 rounded-xl bg-white border border-slate-200/80 hover:border-blue-400 text-xs font-semibold text-slate-700 cursor-pointer transition">
                            <input type="checkbox" name="mata_pelajaran[]" value="{{ $mapel->nama_mapel }}"
                                class="atur-mapel-checkbox rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                            <div class="min-w-0">
                                <div class="truncate font-bold text-slate-800">{{ $mapel->nama_mapel }}</div>
                                <div class="text-[10px] text-slate-400 font-mono">{{ $mapel->kode_mapel }}</div>
                            </div>
                        </label>
                    @endforeach
                </div>
            @endif

            <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-slate-100">
                <button type="button" onclick="closeModal('modalAturMapel')"
                    class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow-sm cursor-pointer">
                    Simpan & Hubungkan
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL TAMBAH GURU / KARYAWAN --}}
<div id="modalTambahGuru" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
    <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-2xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 sticky top-0 bg-white z-10">
            <h3 class="text-lg font-extrabold text-slate-900">Tambah Guru / Karyawan Baru</h3>
            <button type="button" onclick="closeModal('modalTambahGuru')" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form action="{{ route('admin.guru.store') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Nama Lengkap & Gelar <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Winarno, S.Pd"
                        class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:border-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">NUPTK / Username Login <span class="text-rose-500">*</span></label>
                    <input type="text" name="username" value="{{ old('username') }}" required placeholder="Contoh: 1843751654220002"
                        class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:border-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Email <span class="text-rose-500">*</span></label>
                    <input type="email" name="email" value="{{ old('email') }}" required placeholder="nama@guru.gempi.local"
                        class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:border-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Password Login <span class="text-rose-500">*</span></label>
                    <input type="password" name="password" required minlength="6" placeholder="Minimal 6 karakter"
                        class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:border-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Jabatan <span class="text-rose-500">*</span></label>
                    <input type="text" name="jabatan" value="{{ old('jabatan') }}" list="jabatanSuggestions" required placeholder="Pilih atau ketik jabatan..."
                        class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:border-blue-500">
                    <datalist id="jabatanSuggestions">
                        <option value="Kepala Sekolah">
                        <option value="Wali Kelas 1">
                        <option value="Wali Kelas 2">
                        <option value="Wali Kelas 3">
                        <option value="Wali Kelas 4">
                        <option value="Wali Kelas 5">
                        <option value="Wali Kelas 6">
                        <option value="Guru Agama">
                        <option value="Guru B. Mandarin">
                        <option value="Guru TIK">
                        <option value="Guru B. Inggris">
                        <option value="Guru PJOK">
                        <option value="Tata Usaha">
                        <option value="Kebersihan">
                        <option value="Keamanan">
                    </datalist>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Wali Kelas (Opsional)</label>
                    <select name="wali_kelas" class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:border-blue-500">
                        <option value="">-- Bukan Wali Kelas --</option>
                        @foreach($daftar_kelas as $kls)
                            <option value="{{ $kls->nama_kelas }}" {{ old('wali_kelas') === $kls->nama_kelas ? 'selected' : '' }}>Kelas {{ $kls->nama_kelas }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Riwayat Pendidikan</label>
                    <input type="text" name="riwayat_pendidikan" value="{{ old('riwayat_pendidikan') }}" placeholder="Contoh: S1 PGSD / S1 PJOK / SMA"
                        class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:border-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Golongan / Pangkat</label>
                    <input type="text" name="golongan" value="{{ old('golongan') }}" placeholder="Contoh: III/c"
                        class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:border-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">NPWP</label>
                    <input type="text" name="npwp" value="{{ old('npwp') }}" placeholder="Opsional"
                        class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:border-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Tempat, Tanggal Lahir</label>
                    <input type="text" name="ttl" value="{{ old('ttl') }}" placeholder="Contoh: Pontianak, 12 Juli 1999"
                        class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:border-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">TMT Mulai Kerja</label>
                    <input type="text" name="tmt_kerja" value="{{ old('tmt_kerja') }}" placeholder="Contoh: 1 Juli 2008"
                        class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:border-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Foto Profil (Opsional)</label>
                    <div class="flex items-center gap-3">
                        <img id="previewFotoTambah" src="" alt="Preview" class="hidden w-11 h-11 rounded-full object-cover border border-slate-200 shrink-0">
                        <input type="file" name="foto" accept="image/jpeg,image/png,image/jpg,image/webp"
                            onchange="previewInputFoto(this, 'previewFotoTambah')"
                            class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl bg-slate-50">
                    </div>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Alamat Lengkap</label>
                    <input type="text" name="alamat" value="{{ old('alamat') }}" placeholder="Masukkan alamat domisili..."
                        class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:border-blue-500">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">
                    Mata Pelajaran Pengampu <span class="text-slate-400 font-normal normal-case">(Terhubung otomatis ke menu Mata Pelajaran)</span>
                </label>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 max-h-40 overflow-y-auto p-3 border border-slate-200 rounded-xl bg-slate-50/70">
                    @foreach($mapels as $mapel)
                        <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                            <input type="checkbox" name="mata_pelajaran[]" value="{{ $mapel->nama_mapel }}"
                                {{ in_array($mapel->nama_mapel, (array) old('mata_pelajaran', []), true) ? 'checked' : '' }}
                                class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                            <span class="truncate">{{ $mapel->nama_mapel }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-slate-100">
                <button type="button" onclick="closeModal('modalTambahGuru')"
                    class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow-sm cursor-pointer">
                    Simpan Data
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL EDIT GURU / KARYAWAN --}}
<div id="modalEditGuru" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
    <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-2xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 sticky top-0 bg-white z-10">
            <h3 class="text-lg font-extrabold text-slate-900">Edit Data Guru / Karyawan</h3>
            <button type="button" onclick="closeModal('modalEditGuru')" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form id="formEditGuru" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
            @csrf
            @method('PUT')
            <input type="hidden" name="mapel_form_submitted" value="1">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Nama Lengkap & Gelar <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" id="editGuruName" required
                        class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:border-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">NUPTK / Username Login <span class="text-rose-500">*</span></label>
                    <input type="text" name="username" id="editGuruUsername" required
                        class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:border-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Email <span class="text-rose-500">*</span></label>
                    <input type="email" name="email" id="editGuruEmail" required
                        class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:border-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Password Baru (Opsional)</label>
                    <input type="password" name="password" minlength="6" placeholder="Kosongkan jika tidak diubah"
                        class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:border-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Jabatan <span class="text-rose-500">*</span></label>
                    <input type="text" name="jabatan" id="editGuruJabatan" list="jabatanSuggestions" required
                        class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:border-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Wali Kelas (Opsional)</label>
                    <select name="wali_kelas" id="editGuruWaliKelas"
                        class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:border-blue-500">
                        <option value="">-- Bukan Wali Kelas --</option>
                        @foreach($daftar_kelas as $kls)
                            <option value="{{ $kls->nama_kelas }}">Kelas {{ $kls->nama_kelas }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Riwayat Pendidikan</label>
                    <input type="text" name="riwayat_pendidikan" id="editGuruPendidikan"
                        class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:border-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Golongan / Pangkat</label>
                    <input type="text" name="golongan" id="editGuruGolongan"
                        class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:border-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">NPWP</label>
                    <input type="text" name="npwp" id="editGuruNpwp"
                        class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:border-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Tempat, Tanggal Lahir</label>
                    <input type="text" name="ttl" id="editGuruTtl"
                        class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:border-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">TMT Mulai Kerja</label>
                    <input type="text" name="tmt_kerja" id="editGuruTmt"
                        class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:border-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Ganti Foto Profil (Opsional)</label>
                    <div class="flex items-center gap-3">
                        <img id="previewFotoEdit" src="" alt="Preview" class="hidden w-11 h-11 rounded-full object-cover border border-slate-200 shrink-0">
                        <input type="file" name="foto" accept="image/jpeg,image/png,image/jpg,image/webp"
                            onchange="previewInputFoto(this, 'previewFotoEdit')"
                            class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl bg-slate-50">
                    </div>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Alamat Lengkap</label>
                    <input type="text" name="alamat" id="editGuruAlamat"
                        class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:border-blue-500">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Mata Pelajaran Pengampu</label>
                <div id="editMapelCheckboxContainer" class="grid grid-cols-2 sm:grid-cols-3 gap-2 max-h-40 overflow-y-auto p-3 border border-slate-200 rounded-xl bg-slate-50/70">
                    @foreach($mapels as $mapel)
                        <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                            <input type="checkbox" name="mata_pelajaran[]" value="{{ $mapel->nama_mapel }}"
                                class="edit-mapel-checkbox rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                            <span class="truncate">{{ $mapel->nama_mapel }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-slate-100">
                <button type="button" onclick="closeModal('modalEditGuru')"
                    class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow-sm cursor-pointer">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL IMPOR EXCEL GURU & KARYAWAN --}}
<div id="modalImportGuru" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
    <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-lg overflow-hidden">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
            <h3 class="text-lg font-extrabold text-slate-900">Impor Data Guru & Karyawan</h3>
            <button type="button" onclick="closeModal('modalImportGuru')" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form action="{{ route('admin.guru.import') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
            @csrf
            <div class="p-4 rounded-2xl bg-blue-50 border border-blue-100 text-xs text-blue-800 space-y-1.5">
                <p class="font-bold">Mendukung Langsung File Laporan Sekolah (.xlsx / .csv):</p>
                <p>Seluruh personel pada file <strong>Profil Data Guru dan Karyawan</strong> (termasuk Kepala Sekolah dengan mapel PJOK, Wali Kelas 1–6, Guru Mapel, Tata Usaha, Kebersihan, & Keamanan beserta biodata lengkap) akan diimpor otomatis.</p>
                <div class="pt-1">
                    <a href="{{ route('admin.guru.template') }}" class="inline-flex items-center gap-1.5 font-bold text-blue-700 underline hover:text-blue-900">
                        <i class="fa-solid fa-download"></i>
                        <span>Unduh Template CSV Standar</span>
                    </a>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Pilih File Excel (.xlsx, .xls, .csv)</label>
                <input type="file" name="file_excel" required accept=".xlsx,.xls,.csv"
                    class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl bg-slate-50">
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeModal('modalImportGuru')"
                    class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm cursor-pointer">
                    Mulai Impor Data
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const GURU_DATA_MAP = @json($guruDataMap);
    const guruModals = ['modalDetailGuru', 'modalAturMapel', 'modalTambahGuru', 'modalEditGuru', 'modalImportGuru', 'modalLightboxFotoGuru'];

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function openModal(id) {
        const el = document.getElementById(id);
        if (el) {
            el.classList.remove('hidden');
            el.classList.add('flex');
        }
    }

    function closeModal(id) {
        const el = document.getElementById(id);
        if (el) {
            el.classList.add('hidden');
            el.classList.remove('flex');
        }
    }

    function previewInputFoto(input, previewId) {
        const img = document.getElementById(previewId);
        if (!img) return;
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function (e) {
                img.src = e.target.result;
                img.classList.remove('hidden');
            };
            reader.readAsDataURL(input.files[0]);
        }
    }

    function openLightboxFoto(guruId) {
        const guru = GURU_DATA_MAP[guruId];
        if (!guru || !guru.foto_url) return;
        document.getElementById('lightboxFotoGuruImg').src = guru.foto_url;
        document.getElementById('lightboxFotoGuruCaption').textContent = guru.name || '';
        openModal('modalLightboxFotoGuru');
    }

    function openDetailGuruModal(guruId) {
        const guru = GURU_DATA_MAP[guruId];
        if (!guru) return;

        const avatarEl = document.getElementById('detailGuruAvatar');
        if (guru.foto_url) {
            avatarEl.innerHTML = `<img src="${escapeHtml(guru.foto_url)}" alt="${escapeHtml(guru.name)}" onclick="openLightboxFoto(${guru.id})" title="Klik untuk memperbesar foto" class="w-full h-full object-cover cursor-zoom-in">`;
        } else {
            const initials = (guru.name || 'GR')
                .replace(/[^a-zA-Z\s]/g, '')
                .split(/\s+/)
                .filter(Boolean)
                .slice(0, 2)
                .map(w => w[0].toUpperCase())
                .join('') || 'GR';
            avatarEl.textContent = initials;
        }

        const jabatan = guru.jabatan || (guru.wali_kelas ? 'Wali Kelas ' + guru.wali_kelas : 'Guru Mata Pelajaran');
        document.getElementById('detailGuruJabatanBadge').textContent = jabatan;

        const golBadge = document.getElementById('detailGuruGolonganBadge');
        if (guru.golongan && guru.golongan !== '-') {
            golBadge.textContent = 'Gol. ' + guru.golongan;
            golBadge.classList.remove('hidden');
        } else {
            golBadge.classList.add('hidden');
        }

        document.getElementById('detailGuruName').textContent = guru.name || '-';
        document.getElementById('detailGuruEmail').textContent = guru.email || '-';
        document.getElementById('detailGuruUsername').textContent = guru.username || '-';
        document.getElementById('detailGuruWaliKelas').textContent = guru.wali_kelas ? 'Wali Kelas ' + guru.wali_kelas : 'Bukan Wali Kelas';
        document.getElementById('detailGuruPendidikan').textContent = guru.riwayat_pendidikan || '-';
        document.getElementById('detailGuruNpwp').textContent = guru.npwp || '-';
        document.getElementById('detailGuruTtl').textContent = guru.ttl || '-';

        const tmtText = [guru.tmt_kerja, guru.masa_kerja].filter(Boolean).join(' • ');
        document.getElementById('detailGuruMasaKerja').textContent = tmtText || '-';
        document.getElementById('detailGuruAlamat').textContent = guru.alamat || '-';

        const mapelListEl = document.getElementById('detailGuruMapelList');
        const mapelArr = (guru.mata_pelajaran || '')
            .split(',')
            .map(s => s.trim())
            .filter(Boolean);

        const jabLower = jabatan.toLowerCase();
        const isKaryawan = ['tata usaha', 'kebersihan', 'keamanan', 'satpam', 'penjaga', 'operator', 'staf', 'staff', 'karyawan'].some(k => jabLower.includes(k));

        if (isKaryawan) {
            mapelListEl.innerHTML = `<span class="px-3 py-1 rounded-lg bg-slate-200/70 text-slate-600 text-xs font-semibold">Staf / Tenaga Kependidikan (Non-Mengajar)</span>`;
        } else if (mapelArr.length > 0) {
            mapelListEl.innerHTML = mapelArr.map(m =>
                `<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-white border border-blue-200 text-blue-700 text-xs font-bold shadow-2xs">
                    <i class="fa-solid fa-check-circle text-emerald-500 text-[11px]"></i>
                    <span>${escapeHtml(m)}</span>
                </span>`
            ).join('');
        } else {
            mapelListEl.innerHTML = `<span class="text-xs text-amber-700 font-semibold">Belum ada mata pelajaran terhubung. Klik tombol "Atur Mapel" untuk menghubungkan.</span>`;
        }

        const btnAtur = document.getElementById('detailBtnAturMapel');
        btnAtur.style.display = isKaryawan ? 'none' : 'inline-flex';
        btnAtur.onclick = () => {
            closeModal('modalDetailGuru');
            openAturMapelModal(guru.id);
        };

        document.getElementById('detailBtnEditFull').onclick = () => {
            closeModal('modalDetailGuru');
            openEditGuruModal(guru.id);
        };

        openModal('modalDetailGuru');
    }

    function openAturMapelModal(guruId) {
        const guru = GURU_DATA_MAP[guruId];
        if (!guru) return;

        const form = document.getElementById('formAturMapel');
        form.action = "{{ url('admin/data-guru') }}/" + guru.id;

        document.getElementById('aturMapelSubtitle').textContent = (guru.name || '') + ' — ' + (guru.jabatan || 'Pendidik');
        document.getElementById('aturMapelName').value = guru.name || '';
        document.getElementById('aturMapelUsername').value = guru.username || '';
        document.getElementById('aturMapelEmail').value = guru.email || '';
        document.getElementById('aturMapelJabatan').value = guru.jabatan || (guru.wali_kelas ? 'Wali Kelas ' + guru.wali_kelas : 'Guru Mata Pelajaran');
        document.getElementById('aturMapelWaliKelas').value = guru.wali_kelas || '';
        document.getElementById('aturMapelPendidikan').value = guru.riwayat_pendidikan || '';

        const mapelList = (guru.mata_pelajaran || '')
            .split(',')
            .map(item => item.trim().toLowerCase())
            .filter(Boolean);

        document.querySelectorAll('.atur-mapel-checkbox').forEach(cb => {
            cb.checked = mapelList.includes(cb.value.trim().toLowerCase());
        });

        openModal('modalAturMapel');
    }

    function pilihMapelWaliKelas() {
        const excluded = ['agama', 'mandarin', 'inggris', 'tik', 'pjok'];
        document.querySelectorAll('.atur-mapel-checkbox').forEach(cb => {
            const val = cb.value.toLowerCase();
            cb.checked = !excluded.some(kw => val.includes(kw));
        });
    }

    function clearAturMapelCheckboxes() {
        document.querySelectorAll('.atur-mapel-checkbox').forEach(cb => {
            cb.checked = false;
        });
    }

    function openEditGuruModal(guruId) {
        const guru = GURU_DATA_MAP[guruId];
        if (!guru) return;

        const form = document.getElementById('formEditGuru');
        form.action = "{{ url('admin/data-guru') }}/" + guru.id;

        document.getElementById('editGuruName').value = guru.name || '';
        document.getElementById('editGuruUsername').value = guru.username || '';
        document.getElementById('editGuruEmail').value = guru.email || '';
        document.getElementById('editGuruJabatan').value = guru.jabatan || (guru.wali_kelas ? 'Wali Kelas ' + guru.wali_kelas : 'Guru Mata Pelajaran');
        document.getElementById('editGuruWaliKelas').value = guru.wali_kelas || '';
        document.getElementById('editGuruPendidikan').value = guru.riwayat_pendidikan || '';
        document.getElementById('editGuruGolongan').value = guru.golongan || '';
        document.getElementById('editGuruNpwp').value = guru.npwp || '';
        document.getElementById('editGuruTtl').value = guru.ttl || '';
        document.getElementById('editGuruTmt').value = guru.tmt_kerja || '';
        document.getElementById('editGuruAlamat').value = guru.alamat || '';

        const previewImg = document.getElementById('previewFotoEdit');
        if (previewImg) {
            if (guru.foto_url) {
                previewImg.src = guru.foto_url;
                previewImg.classList.remove('hidden');
            } else {
                previewImg.src = '';
                previewImg.classList.add('hidden');
            }
        }

        const mapelList = (guru.mata_pelajaran || '')
            .split(',')
            .map(item => item.trim().toLowerCase())
            .filter(Boolean);

        document.querySelectorAll('.edit-mapel-checkbox').forEach(cb => {
            cb.checked = mapelList.includes(cb.value.trim().toLowerCase());
        });

        openModal('modalEditGuru');
    }

    function setQuickFilter(cat) {
        const select = document.getElementById('filterJabatanSelect');
        if (select) {
            select.value = cat;
            filterGuruTable();
        }
    }

    function filterGuruTable() {
        const keyword = (document.getElementById('searchGuruInput').value || '').toLowerCase().trim();
        const category = (document.getElementById('filterJabatanSelect').value || 'all').toLowerCase();

        document.querySelectorAll('.guru-row, .guru-card').forEach(row => {
            const text = row.getAttribute('data-search') || '';
            const rowCat = row.getAttribute('data-category') || '';
            const matchText = keyword === '' || text.includes(keyword);
            let matchCat = category === 'all' || rowCat === category;
            if (category === 'kepsek_wali') {
                matchCat = (rowCat === 'kepala sekolah' || rowCat === 'wali kelas');
            }
            row.style.display = (matchText && matchCat) ? '' : 'none';
        });
    }

    function copyText(text, btn) {
        navigator.clipboard.writeText(text).then(() => {
            const icon = btn.querySelector('i');
            if (icon) {
                icon.className = 'fa-solid fa-check text-emerald-600';
                setTimeout(() => {
                    icon.className = 'fa-regular fa-copy text-slate-400';
                }, 1500);
            }
        });
    }

    guruModals.forEach(id => {
        const modal = document.getElementById(id);
        if (modal) {
            modal.addEventListener('click', function (e) {
                if (e.target === this) {
                    closeModal(id);
                }
            });
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            guruModals.forEach(id => closeModal(id));
        }
    });

    @if($errors->any() && old('name'))
        document.addEventListener('DOMContentLoaded', function () {
            openModal('modalTambahGuru');
        });
    @endif
</script>
@endsection