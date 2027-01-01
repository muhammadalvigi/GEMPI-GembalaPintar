@extends('layouts.admin')

@section('title', 'Master Mata Pelajaran')

@section('content')
@php
    $normalizeList = static function ($value): array {
        if (is_array($value)) {
            return array_values(array_filter(array_map('trim', array_map('strval', $value)), static fn ($v) => $v !== ''));
        }
        if ($value instanceof \Illuminate\Support\Collection) {
            return array_values(array_filter(array_map('trim', array_map('strval', $value->all())), static fn ($v) => $v !== ''));
        }
        if (is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed === '') {
                return [];
            }
            $decoded = json_decode($trimmed, true);
            if (is_array($decoded)) {
                return array_values(array_filter(array_map('trim', array_map('strval', $decoded)), static fn ($v) => $v !== ''));
            }
            return array_values(array_filter(array_map('trim', explode(',', $trimmed)), static fn ($v) => $v !== ''));
        }
        return [];
    };

    // Fallback read-only sementara jika AdminController belum mengirim $mapels / $allGurus.
    // Panggilan tulis syncFromGurus() sengaja dihapus dari view (pindahkan ke controller saat simpan/ubah guru).
    $mapels = isset($mapels)
        ? collect($mapels)
        : \App\Models\MataPelajaran::orderBy('nama_mapel', 'asc')->get();

    $allGurus = isset($allGurus)
        ? collect($allGurus)
        : \App\Models\User::where('role', 'guru')->get()->reject(static function ($g) use ($normalizeList) {
            $jabatan = (string) ($g->jabatan ?? '');
            $isNonGuru = (bool) preg_match('/\b(tata\s+usaha|kebersihan|keamanan|satpam|penjaga|operator|staf|staff|karyawan)\b/i', $jabatan);
            $hasTeachingRole = (bool) preg_match('/\b(guru|wali|kepala\s+sekolah|kepsek|pengajar|pendidik)\b/i', $jabatan)
                || trim((string) ($g->wali_kelas ?? '')) !== ''
                || !empty($normalizeList($g->kelas_diajar ?? []))
                || !empty($normalizeList($g->mata_pelajaran ?? ($g->mapel ?? [])));

            return $isNonGuru && !$hasTeachingRole;
        })->values();

    // Simpan relasi guru di array terpisah agar tidak menempelkan atribut User ke objek Eloquent $mapel
    $connectedGurusByMapel = [];
    foreach ($mapels as $m) {
        $connected = ($m->relationLoaded('connected_gurus') || isset($m->connected_gurus))
            ? collect($m->connected_gurus)
            : (method_exists($m, 'getConnectedGurus') ? collect($m->getConnectedGurus($allGurus)) : collect());

        $connectedGurusByMapel[$m->id] = $connected;
    }

    $totalMapel = $mapels->count();
    $mapelTerhubung = collect($connectedGurusByMapel)->filter(static fn ($c) => $c->isNotEmpty())->count();
    $mapelBelumTerhubung = $totalMapel - $mapelTerhubung;
    $rataKkm = $totalMapel > 0 ? round((float) $mapels->avg('kkm'), 1) : 0;

    $hasNamedUpdateRoute = \Illuminate\Support\Facades\Route::has('admin.mapel.update');
    $errorFormMode = old('_form_mode');
    $hasModalValidationError = $errors->any() && in_array($errorFormMode, ['create', 'edit'], true);
@endphp

<div class="space-y-6 pb-10">

    {{-- Header Banner --}}
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-blue-700 via-blue-600 to-indigo-600 p-6 sm:p-8 text-white shadow-lg shadow-blue-600/15">
        <div class="absolute -right-10 -top-10 w-56 h-56 rounded-full bg-white/10 blur-2xl pointer-events-none"></div>
        <div class="absolute right-24 -bottom-12 w-44 h-44 rounded-full bg-indigo-400/20 blur-xl pointer-events-none"></div>

        <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
            <div>
                <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-white/15 backdrop-blur-xs text-blue-50 text-xs font-semibold mb-3 border border-white/20">
                    <i class="fa-solid fa-book-open"></i>
                    <span>Kurikulum &amp; Relasi Guru Pengampu</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Data Mata Pelajaran</h1>
                <p class="text-sm text-blue-100 mt-1.5 max-w-2xl">
                    Kelola daftar mata pelajaran, nilai KKM, dan pantau guru pengampu (termasuk Kepala Sekolah &amp; Wali Kelas) yang terhubung dari menu <strong>Data Guru</strong>.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="{{ route('admin.guru') }}"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 backdrop-blur-xs text-white border border-white/25 text-sm font-semibold transition">
                    <i class="fa-solid fa-chalkboard-user"></i>
                    <span>Atur di Data Guru</span>
                </a>

                <button type="button" onclick="openMapelModal('modalTambahMapel')"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white text-blue-700 hover:bg-blue-50 text-sm font-bold shadow-md transition cursor-pointer">
                    <i class="fa-solid fa-plus"></i>
                    <span>Tambah Mapel</span>
                </button>
            </div>
        </div>
    </div>

    {{-- 4 KPI Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Total Mapel</span>
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                    <i class="fa-solid fa-book text-base"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ $totalMapel }}</span>
                <span class="text-xs text-slate-500 font-medium">Mata Pelajaran</span>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Sudah Terhubung</span>
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i class="fa-solid fa-link text-base"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ $mapelTerhubung }}</span>
                <span class="text-xs text-slate-500 font-medium">Mapel Aktif</span>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Belum Ada Guru</span>
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i class="fa-solid fa-user-clock text-base"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ $mapelBelumTerhubung }}</span>
                <span class="text-xs text-slate-500 font-medium">Mapel</span>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Rata-Rata KKM</span>
                <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <i class="fa-solid fa-award text-base"></i>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ $rataKkm }}</span>
                <span class="text-xs text-slate-500 font-medium">Poin</span>
            </div>
        </div>
    </div>

    {{-- Alerts --}}
    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold flex items-center gap-2.5 shadow-xs">
            <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-sm font-semibold flex items-center gap-2.5 shadow-xs">
            <i class="fa-solid fa-circle-exclamation text-rose-600 text-base"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if($errors->any() && !$hasModalValidationError)
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-sm shadow-xs">
            <div class="font-bold flex items-center gap-2 mb-1">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span>Terjadi kesalahan:</span>
            </div>
            <ul class="list-disc list-inside space-y-0.5 text-xs">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Info KKM Master --}}
    <div class="p-3.5 rounded-2xl bg-blue-50/70 border border-blue-200/70 text-blue-800 text-xs flex items-center gap-2.5">
        <i class="fa-solid fa-circle-info text-blue-600 shrink-0"></i>
        <span>Nilai KKM pada halaman ini bersifat master global lintas periode. Perubahan KKM dapat memengaruhi tampilan status Tuntas/Remedial pada arsip rapor lama hingga skema KKM per tahun ajaran diterapkan.</span>
    </div>

    {{-- Search Bar --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="relative flex-1 max-w-lg">
            <i class="fa-solid fa-magnifying-glass text-slate-400 text-sm absolute left-4 top-1/2 -translate-y-1/2"></i>
            <input type="text" id="searchMapelInput" oninput="filterMapelTable()"
                placeholder="Cari kode mapel, nama mata pelajaran, atau nama guru pengampu..."
                class="w-full pl-11 pr-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
        </div>
        <div class="flex flex-col sm:items-end gap-0.5">
            <span id="mapelSearchCount" class="text-xs font-bold text-slate-600">
                Menampilkan {{ $totalMapel }} dari {{ $totalMapel }} mapel
            </span>
            <span class="text-[11px] text-slate-400">
                Relasi guru disinkronkan dari perubahan di <strong>Data Guru</strong>.
            </span>
        </div>
    </div>

    {{-- Tabel Mata Pelajaran --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse" id="mapelTable">
                <thead>
                    <tr class="bg-slate-50/90 border-b border-slate-200/80 text-[11px] font-extrabold uppercase tracking-wider text-slate-500">
                        <th class="py-4 px-4 w-14 text-center">No</th>
                        <th class="py-4 px-4 w-32">Kode</th>
                        <th class="py-4 px-4">Mata Pelajaran</th>
                        <th class="py-4 px-4 w-28 text-center">KKM</th>
                        <th class="py-4 px-4">Guru Pengampu Terhubung</th>
                        <th class="py-4 px-4 text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($mapels as $index => $mapel)
                        @php
                            $connectedGurus = $connectedGurusByMapel[$mapel->id] ?? collect();
                            $guruNamesSearch = $connectedGurus->pluck('name')->filter()->implode(' ');
                            $updateUrl = $hasNamedUpdateRoute
                                ? route('admin.mapel.update', $mapel->id)
                                : url('admin/mata-pelajaran/' . $mapel->id);
                        @endphp
                        <tr class="hover:bg-blue-50/35 transition mapel-row"
                            data-search="{{ mb_strtolower(($mapel->kode_mapel ?? '') . ' ' . $mapel->nama_mapel . ' ' . $guruNamesSearch) }}">
                            <td class="py-4 px-4 text-center">
                                <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-slate-100 text-slate-600 font-bold text-xs">
                                    {{ $index + 1 }}
                                </span>
                            </td>

                            <td class="py-4 px-4">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 font-mono text-xs font-bold">
                                    {{ $mapel->kode_mapel ?? '-' }}
                                </span>
                            </td>

                            <td class="py-4 px-4 font-bold text-slate-800">
                                {{ $mapel->nama_mapel }}
                            </td>

                            <td class="py-4 px-4 text-center">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-indigo-50 border border-indigo-200 text-indigo-700 text-xs font-extrabold">
                                    {{ $mapel->kkm }}
                                </span>
                            </td>

                            <td class="py-4 px-4">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @forelse($connectedGurus as $gPengampu)
                                        @php
                                            $kelasDiajar = $normalizeList($gPengampu->kelas_diajar ?? []);
                                        @endphp
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-blue-50 border border-blue-200 text-blue-700 text-xs font-semibold">
                                            <i class="fa-solid fa-user-check text-[10px] text-blue-500"></i>
                                            <span>{{ $gPengampu->name }}</span>
                                            @if(!empty($gPengampu->wali_kelas))
                                                <span class="px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-700 text-[10px] font-bold">
                                                    WK {{ $gPengampu->wali_kelas }}
                                                </span>
                                            @elseif(str_contains(mb_strtolower((string) ($gPengampu->jabatan ?? '')), 'kepala sekolah'))
                                                <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">
                                                    Kepsek
                                                </span>
                                            @endif
                                            @if(!empty($kelasDiajar))
                                                <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 text-[10px] font-bold">
                                                    Kls {{ implode(', ', $kelasDiajar) }}
                                                </span>
                                            @endif
                                        </span>
                                    @empty
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl bg-amber-50 border border-amber-200 text-amber-700 text-xs font-semibold">
                                            <i class="fa-solid fa-circle-info text-[10px]"></i>
                                            <span>Belum ada guru terhubung</span>
                                        </span>
                                    @endforelse
                                </div>
                            </td>

                            <td class="py-4 px-4 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                        class="btn-edit-mapel w-8 h-8 rounded-xl bg-amber-50 hover:bg-amber-500 text-amber-600 hover:text-white flex items-center justify-center transition cursor-pointer"
                                        title="Edit Mata Pelajaran &amp; KKM"
                                        data-id="{{ $mapel->id }}"
                                        data-kode="{{ $mapel->kode_mapel ?? '' }}"
                                        data-nama="{{ $mapel->nama_mapel }}"
                                        data-kkm="{{ $mapel->kkm ?? 75 }}"
                                        data-action="{{ $updateUrl }}">
                                        <i class="fa-solid fa-pen-to-square text-xs"></i>
                                    </button>

                                    <form action="{{ route('admin.mapel.destroy', $mapel->id) }}" method="POST"
                                        class="form-delete-mapel"
                                        data-confirm-delete="{{ $mapel->nama_mapel }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Hapus Mata Pelajaran"
                                            class="w-8 h-8 rounded-xl bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white flex items-center justify-center transition cursor-pointer">
                                            <i class="fa-solid fa-trash-can text-xs"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                <i class="fa-solid fa-book-open text-3xl mb-2 block"></i>
                                <p class="text-sm font-medium">Belum ada data mata pelajaran. Klik <strong>Tambah Mapel</strong> untuk memulai.</p>
                            </td>
                        </tr>
                    @endforelse

                    @if($totalMapel > 0)
                        <tr id="mapelEmptySearchRow" class="hidden">
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                <i class="fa-solid fa-magnifying-glass text-2xl mb-2 block"></i>
                                <p class="text-sm font-medium">Tidak ada mata pelajaran yang cocok dengan kata kunci pencarian.</p>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- MODAL TAMBAH MATA PELAJARAN --}}
<div id="modalTambahMapel" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
    <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
            <h3 class="text-lg font-extrabold text-slate-900">Tambah Mata Pelajaran</h3>
            <button type="button" onclick="closeMapelModal('modalTambahMapel')" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form action="{{ route('admin.mapel.store') }}" method="POST" class="p-6 space-y-4 form-mapel-submit">
            @csrf
            <input type="hidden" name="_form_mode" value="create">

            @if($errors->any() && $errorFormMode === 'create')
                <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs">
                    <ul class="list-disc list-inside space-y-0.5 font-semibold">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Kode Mapel <span class="text-rose-500">*</span></label>
                <input type="text" name="kode_mapel" required maxlength="30"
                    value="{{ $errorFormMode === 'create' ? old('kode_mapel') : '' }}"
                    placeholder="Contoh: PJOK / MTK / BIN"
                    class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl uppercase input-kode-mapel focus:outline-none focus:border-blue-500">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Nama Mata Pelajaran <span class="text-rose-500">*</span></label>
                <input type="text" name="nama_mapel" required maxlength="150"
                    value="{{ $errorFormMode === 'create' ? old('nama_mapel') : '' }}"
                    placeholder="Contoh: Bahasa Daerah"
                    class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:border-blue-500">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Nilai KKM <span class="text-rose-500">*</span></label>
                <input type="number" name="kkm" required min="1" max="100"
                    value="{{ $errorFormMode === 'create' ? old('kkm', 75) : 75 }}"
                    class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:border-blue-500">
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-slate-100">
                <button type="button" onclick="closeMapelModal('modalTambahMapel')"
                    class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold cursor-pointer">
                    Batal
                </button>
                <button type="submit" data-loading-text="Menyimpan..."
                    class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow-sm cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                    Simpan Mapel
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL EDIT MATA PELAJARAN --}}
<div id="modalEditMapel" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
    <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
            <h3 class="text-lg font-extrabold text-slate-900">Edit Mata Pelajaran &amp; KKM</h3>
            <button type="button" onclick="closeMapelModal('modalEditMapel')" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form id="formEditMapel"
              action="{{ $errorFormMode === 'edit' ? old('_edit_action', '') : '' }}"
              method="POST"
              class="p-6 space-y-4 form-mapel-submit">
            @csrf
            @method('PUT')
            <input type="hidden" name="_form_mode" value="edit">
            <input type="hidden" name="_edit_id" id="editIdMapel" value="{{ $errorFormMode === 'edit' ? old('_edit_id') : '' }}">
            <input type="hidden" name="_edit_action" id="editActionMapel" value="{{ $errorFormMode === 'edit' ? old('_edit_action') : '' }}">

            @if($errors->any() && $errorFormMode === 'edit')
                <div id="editModalErrors" class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs">
                    <ul class="list-disc list-inside space-y-0.5 font-semibold">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Kode Mapel <span class="text-rose-500">*</span></label>
                <input type="text" name="kode_mapel" id="editKodeMapel" required maxlength="30"
                    value="{{ $errorFormMode === 'edit' ? old('kode_mapel') : '' }}"
                    class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl uppercase input-kode-mapel focus:outline-none focus:border-blue-500">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Nama Mata Pelajaran <span class="text-rose-500">*</span></label>
                <input type="text" name="nama_mapel" id="editNamaMapel" required maxlength="150"
                    value="{{ $errorFormMode === 'edit' ? old('nama_mapel') : '' }}"
                    class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:border-blue-500">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Nilai KKM <span class="text-rose-500">*</span></label>
                <input type="number" name="kkm" id="editKkmMapel" required min="1" max="100"
                    value="{{ $errorFormMode === 'edit' ? old('kkm', 75) : 75 }}"
                    class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:border-blue-500">
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-slate-100">
                <button type="button" onclick="closeMapelModal('modalEditMapel')"
                    class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold cursor-pointer">
                    Batal
                </button>
                <button type="submit" data-loading-text="Menyimpan..."
                    class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow-sm cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const mapelModals = ['modalTambahMapel', 'modalEditMapel'];
    const totalMapelRows = {{ $totalMapel }};

    function openMapelModal(id) {
        const el = document.getElementById(id);
        if (el) {
            el.classList.remove('hidden');
            el.classList.add('flex');
        }
    }

    function closeMapelModal(id) {
        const el = document.getElementById(id);
        if (el) {
            el.classList.add('hidden');
            el.classList.remove('flex');
        }
    }

    function filterMapelTable() {
        const input = document.getElementById('searchMapelInput');
        const keyword = (input ? input.value : '').toLowerCase().trim();
        let visibleCount = 0;

        document.querySelectorAll('.mapel-row').forEach(row => {
            const text = (row.getAttribute('data-search') || '').toLowerCase();
            const match = keyword === '' || text.includes(keyword);
            row.style.display = match ? '' : 'none';
            if (match) visibleCount++;
        });

        const emptyRow = document.getElementById('mapelEmptySearchRow');
        if (emptyRow) {
            emptyRow.classList.toggle('hidden', visibleCount > 0);
        }

        const countLabel = document.getElementById('mapelSearchCount');
        if (countLabel) {
            countLabel.textContent = `Menampilkan ${visibleCount} dari ${totalMapelRows} mapel`;
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        // Buka modal edit dari atribut data-* (tanpa mengirim objek User ke JSON inline)
        document.querySelectorAll('.btn-edit-mapel').forEach(btn => {
            btn.addEventListener('click', function () {
                const action = this.dataset.action || '';
                document.getElementById('formEditMapel').action = action;
                document.getElementById('editIdMapel').value = this.dataset.id || '';
                document.getElementById('editActionMapel').value = action;
                document.getElementById('editKodeMapel').value = (this.dataset.kode || '').toUpperCase();
                document.getElementById('editNamaMapel').value = this.dataset.nama || '';
                document.getElementById('editKkmMapel').value = this.dataset.kkm || 75;

                const oldErr = document.getElementById('editModalErrors');
                if (oldErr) oldErr.remove();

                openMapelModal('modalEditMapel');
            });
        });

        // Paksa kapital pada nilai input kode_mapel (bukan hanya CSS)
        document.querySelectorAll('.input-kode-mapel').forEach(input => {
            input.addEventListener('input', function () {
                const pos = this.selectionStart;
                this.value = this.value.toUpperCase();
                if (typeof pos === 'number') {
                    this.setSelectionRange(pos, pos);
                }
            });
        });

        // Konfirmasi hapus aman + cegah double-submit
        document.querySelectorAll('.form-delete-mapel').forEach(form => {
            form.addEventListener('submit', function (e) {
                const nama = this.dataset.confirmDelete || 'mata pelajaran ini';
                if (!confirm(`Hapus mata pelajaran "${nama}"?`)) {
                    e.preventDefault();
                    return;
                }
                const btn = this.querySelector('button[type="submit"]');
                if (btn) btn.disabled = true;
            });
        });

        // Trim kode_mapel + cegah double-submit untuk modal Tambah & Edit
        document.querySelectorAll('.form-mapel-submit').forEach(form => {
            form.addEventListener('submit', function (e) {
                const kodeInput = this.querySelector('.input-kode-mapel');
                if (kodeInput) {
                    kodeInput.value = kodeInput.value.trim().toUpperCase();
                }
                if (this.dataset.submitting === '1') {
                    e.preventDefault();
                    return;
                }
                this.dataset.submitting = '1';
                const btn = this.querySelector('button[type="submit"]');
                if (btn) {
                    btn.disabled = true;
                    if (btn.dataset.loadingText) {
                        btn.textContent = btn.dataset.loadingText;
                    }
                }
            });
        });

        // Buka kembali modal secara otomatis bila validasi gagal
        @if($hasModalValidationError && $errorFormMode === 'create')
            openMapelModal('modalTambahMapel');
        @elseif($hasModalValidationError && $errorFormMode === 'edit' && old('_edit_action'))
            openMapelModal('modalEditMapel');
        @endif
    });

    mapelModals.forEach(id => {
        const modal = document.getElementById(id);
        if (modal) {
            modal.addEventListener('click', function (e) {
                if (e.target === this) {
                    closeMapelModal(id);
                }
            });
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            mapelModals.forEach(id => closeMapelModal(id));
        }
    });
</script>
@endsection