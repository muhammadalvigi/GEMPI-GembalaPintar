@extends('layouts.admin')

@section('title', 'Data Siswa & Wali Murid')

@section('content')
@php
    $normKelasFn = function ($k): string {
        return trim((string) preg_replace('/^kelas\s*/i', '', trim((string) $k)));
    };

    $getTaOrderKey = function ($ta): string {
        $namaTahun = trim((string) ($ta->nama_tahun ?? '0000/0000'));
        $semOrder  = mb_strtolower(trim((string) ($ta->semester ?? 'ganjil'))) === 'genap' ? '2' : '1';
        return $namaTahun . '-' . $semOrder;
    };

    $taTerpilihKey = $getTaOrderKey($ta_terpilih);
    $taTujuanList = $daftar_ta
        ->filter(fn ($t) => strcmp($getTaOrderKey($t), $taTerpilihKey) > 0)
        ->values();

    $kelasOptions = $daftar_kelas->isNotEmpty()
        ? $daftar_kelas->map(fn ($k) => $normKelasFn($k->nama_kelas))->filter()->unique()->values()
        : collect(['1', '2', '3', '4', '5', '6']);

    $kelasAngkaList = $kelasOptions
        ->map(fn ($k) => (int) preg_replace('/\D/', '', (string) $k))
        ->filter(fn ($n) => $n > 0)
        ->sort()
        ->values();

    $kelasTertinggi = $kelasAngkaList->isNotEmpty() ? (int) $kelasAngkaList->last() : 6;

    $tingkatLabel = $kelasAngkaList->isNotEmpty()
        ? 'Kelas ' . $kelasAngkaList->first() . ($kelasAngkaList->count() > 1 ? ' – ' . $kelasAngkaList->last() : '')
        : 'Kelas 1 – 6';

    $cetakQuery = [
        'tahun_ajaran_id' => $ta_terpilih->id,
        'kelas'           => $kelasAktif,
        'status'          => $statusAktif,
    ];

    $avatarColors = [
        'bg-emerald-50 text-emerald-700 border-emerald-100',
        'bg-blue-50 text-blue-700 border-blue-100',
        'bg-indigo-50 text-indigo-700 border-indigo-100',
        'bg-amber-50 text-amber-700 border-amber-100',
        'bg-rose-50 text-rose-700 border-rose-100',
        'bg-cyan-50 text-cyan-700 border-cyan-100',
    ];

    $formSource    = old('form_source');
    $isTambahError = $is_periode_aktif && $errors->any() && $formSource === 'tambah_siswa';
    $isImportError = $is_periode_aktif && $errors->any() && $formSource === 'import_siswa';
    $isEditError   = $is_periode_aktif && $errors->any() && $formSource === 'edit_siswa' && old('editing_siswa_id');

    $editErrorUrl = null;
    if ($isEditError) {
        $editedSiswa = $siswas->firstWhere('id', (int) old('editing_siswa_id'));
        if ($editedSiswa) {
            $editErrorUrl = route('admin.siswa.update', $editedSiswa->id);
        }
    }
@endphp

<div class="max-w-7xl mx-auto space-y-5 pb-12">

    {{-- ================= HEADER CARD ================= --}}
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6 sm:p-7">
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-5">
            <div class="space-y-2 max-w-2xl">
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-2xl sm:text-[26px] font-black text-slate-900 tracking-tight">
                        Data Siswa &amp; Wali Murid
                    </h1>
                    @if($is_periode_aktif)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-100 text-[11px] font-extrabold">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-600"></span>
                            TA. {{ $ta_terpilih->nama_tahun }} ({{ $ta_terpilih->semester }}) • Aktif
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-[11px] font-extrabold">
                            <i class="fas fa-lock text-[10px]"></i>
                            TA. {{ $ta_terpilih->nama_tahun }} ({{ $ta_terpilih->semester }}) • Mode Arsip
                        </span>
                    @endif
                </div>
                <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">
                    Kelola biodata siswa, akun wali murid, kenaikan atau lanjut semester terikat tahun ajaran, serta impor dan ekspor data Excel secara terintegrasi.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <button type="button" onclick="openKenaikanFromSelected()"
                    class="px-4 py-2.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 font-extrabold text-xs transition-all flex items-center gap-2 cursor-pointer">
                    <i class="fas fa-arrow-right-arrow-left text-[11px]"></i>
                    <span>Pindah / Naik Kelas</span>
                    <span id="badgeSelectedCount" class="hidden px-1.5 py-0.5 rounded-full bg-amber-600 text-white text-[10px] leading-none">0</span>
                </button>

                @if($is_periode_aktif)
                    <button type="button" onclick="toggleModal('modalImportSiswa')"
                        class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-xs shadow-sm shadow-blue-600/20 transition-all flex items-center gap-2 cursor-pointer">
                        <i class="fas fa-upload text-[11px]"></i>
                        <span>Impor Excel</span>
                    </button>
                @endif

                <a href="{{ route('admin.siswa.cetak', array_merge($cetakQuery, ['format' => 'excel'])) }}"
                    class="px-4 py-2.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 font-extrabold text-xs transition-all flex items-center gap-2">
                    <i class="fas fa-download text-[11px]"></i>
                    <span>Ekspor Excel</span>
                </a>

                @if($is_periode_aktif)
                    <button type="button" onclick="openModalTambahSiswa()"
                        class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs shadow-sm shadow-emerald-600/20 transition-all flex items-center gap-2 cursor-pointer">
                        <i class="fas fa-plus text-[11px]"></i>
                        <span>Tambah Siswa</span>
                    </button>

                    @if($jumlahSemua > 0)
                        <button type="button" onclick="openModalHapusSemua()"
                            class="px-4 py-2.5 rounded-xl bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white border border-rose-200 hover:border-rose-600 font-extrabold text-xs transition-all flex items-center gap-2 cursor-pointer">
                            <i class="fas fa-trash-alt text-[11px]"></i>
                            <span>Hapus Semua Siswa</span>
                        </button>
                    @endif
                @endif
            </div>
        </div>

        @if(!$is_periode_aktif)
            <div class="mt-4 pt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-start gap-2.5 text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-2xl px-4 py-3 w-full">
                    <i class="fas fa-shield-halved text-amber-600 mt-0.5"></i>
                    <div>
                        <strong>Mode Arsip Aktif:</strong> Fitur tambah, edit, impor, hapus satuan, dan hapus semua siswa dikunci agar data historis <strong>TA {{ $ta_terpilih->nama_tahun }} ({{ $ta_terpilih->semester }})</strong> tidak berubah. Siswa yang berstatus masih <strong>Aktif</strong> tetap dapat dicentang untuk diproses <strong>Lanjut Semester / Naik Kelas</strong> ke periode yang lebih baru.
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- ================= ALERT NOTIFIKASI ================= --}}
    @if(session('success'))
        <div class="bg-emerald-50 text-emerald-700 p-4 rounded-2xl font-bold text-xs sm:text-sm border border-emerald-200 flex items-center justify-between gap-3 shadow-xs">
            <div class="flex items-center gap-2.5">
                <i class="fas fa-check-circle text-base text-emerald-600 shrink-0"></i>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 cursor-pointer"><i class="fas fa-times"></i></button>
        </div>
    @endif
    @if(session('error'))
        <div class="bg-rose-50 text-rose-700 p-4 rounded-2xl font-bold text-xs sm:text-sm border border-rose-200 flex items-center justify-between gap-3 shadow-xs">
            <div class="flex items-center gap-2.5">
                <i class="fas fa-exclamation-triangle text-base text-rose-600 shrink-0"></i>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700 cursor-pointer"><i class="fas fa-times"></i></button>
        </div>
    @endif
    @if($errors->any())
        <div class="bg-rose-50 text-rose-700 p-4 rounded-2xl font-bold text-xs sm:text-sm border border-rose-200 shadow-xs space-y-1">
            @foreach($errors->all() as $err)
                <div class="flex items-center gap-2.5">
                    <i class="fas fa-exclamation-circle text-rose-600 shrink-0"></i>
                    <span>{{ $err }}</span>
                </div>
            @endforeach
        </div>
    @endif

    {{-- ================= 4 KPI CARDS ================= --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                <i class="fas fa-users text-lg"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Siswa Pada Periode</p>
                <p class="text-2xl font-black text-slate-900 leading-tight mt-0.5">{{ $jumlahSemua }}</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                <i class="fas fa-filter text-lg"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                    {{ $kelasAktif === 'Semua Kelas' ? 'Semua Rombel' : 'Rombel Kelas ' . $kelasAktif }}
                </p>
                <p class="text-2xl font-black text-slate-900 leading-tight mt-0.5">
                    {{ $siswas->count() }} <span class="text-xs font-semibold text-slate-400">siswa</span>
                </p>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <i class="fas fa-user-graduate text-lg"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Alumni Periode Ini</p>
                <p class="text-2xl font-black text-slate-900 leading-tight mt-0.5">{{ $jumlahAlumni }}</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <i class="fas fa-school text-lg"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Tingkat Kelas</p>
                <p class="text-xl sm:text-2xl font-black text-slate-900 leading-tight mt-0.5">{{ $tingkatLabel }}</p>
            </div>
        </div>
    </div>

    {{-- ================= FILTER & TOOLBAR ================= --}}
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-5 space-y-3">
        <div class="flex flex-col lg:flex-row lg:items-center gap-3">
            {{-- Input Pencarian Cepat --}}
            <div class="relative flex-1 min-w-[220px]">
                <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                <input type="text" id="searchSiswaInput" oninput="filterSiswaTable()"
                    placeholder="Cari nama siswa, orang tua, no. HP, atau NISN..."
                    class="w-full pl-9 pr-4 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-700 placeholder:text-slate-400 focus:outline-none focus:bg-white focus:border-blue-500 transition-colors">
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                {{-- Filter Tahun Ajaran --}}
                <form action="{{ route('admin.siswa') }}" method="GET" class="inline">
                    <input type="hidden" name="kelas" value="{{ $kelasAktif }}">
                    <input type="hidden" name="status" value="{{ $statusAktif }}">
                    <select name="tahun_ajaran_id" onchange="this.form.submit()"
                        class="px-3.5 py-2.5 rounded-xl border border-blue-200 bg-blue-50/50 text-blue-700 text-xs font-extrabold focus:outline-none focus:border-blue-500 cursor-pointer">
                        @foreach($daftar_ta as $taItem)
                            <option value="{{ $taItem->id }}" {{ (int) $ta_terpilih->id === (int) $taItem->id ? 'selected' : '' }}>
                                TA {{ $taItem->nama_tahun }} ({{ $taItem->semester }}) {{ $taItem->is_active ? '• Aktif' : '• Arsip' }}
                            </option>
                        @endforeach
                    </select>
                </form>

                {{-- Tab Status --}}
                <div class="inline-flex items-center p-1 rounded-xl bg-slate-100 border border-slate-200/80">
                    <a href="{{ route('admin.siswa', ['tahun_ajaran_id' => $ta_terpilih->id, 'kelas' => $kelasAktif, 'status' => 'aktif']) }}"
                        class="px-3 py-1.5 rounded-lg text-[11px] font-extrabold transition-all {{ $statusAktif === 'aktif' ? 'bg-white text-emerald-700 shadow-xs' : 'text-slate-500 hover:text-slate-800' }}">
                        Aktif ({{ $jumlahAktif }})
                    </a>
                    <a href="{{ route('admin.siswa', ['tahun_ajaran_id' => $ta_terpilih->id, 'kelas' => $kelasAktif, 'status' => 'alumni']) }}"
                        class="px-3 py-1.5 rounded-lg text-[11px] font-extrabold transition-all {{ $statusAktif === 'alumni' ? 'bg-white text-indigo-700 shadow-xs' : 'text-slate-500 hover:text-slate-800' }}">
                        Alumni ({{ $jumlahAlumni }})
                    </a>
                    <a href="{{ route('admin.siswa', ['tahun_ajaran_id' => $ta_terpilih->id, 'kelas' => $kelasAktif, 'status' => 'semua']) }}"
                        class="px-3 py-1.5 rounded-lg text-[11px] font-extrabold transition-all {{ $statusAktif === 'semua' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-800' }}">
                        Semua ({{ $jumlahSemua }})
                    </a>
                </div>

                {{-- Filter Kelas --}}
                <form action="{{ route('admin.siswa') }}" method="GET" class="inline">
                    <input type="hidden" name="tahun_ajaran_id" value="{{ $ta_terpilih->id }}">
                    <input type="hidden" name="status" value="{{ $statusAktif }}">
                    <select name="kelas" onchange="this.form.submit()"
                        class="px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-slate-700 text-xs font-bold focus:outline-none focus:border-blue-500 cursor-pointer">
                        <option value="Semua Kelas" {{ $kelasAktif === 'Semua Kelas' ? 'selected' : '' }}>Semua Kelas</option>
                        @foreach($kelasOptions as $kOpt)
                            <option value="{{ $kOpt }}" {{ $normKelasFn($kelasAktif) === $kOpt ? 'selected' : '' }}>Kelas {{ $kOpt }}</option>
                        @endforeach
                    </select>
                </form>

                {{-- Tombol Cetak --}}
                <a href="{{ route('admin.siswa.cetak', $cetakQuery) }}" target="_blank"
                    class="px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-extrabold transition-all flex items-center gap-2 shadow-xs">
                    <i class="fas fa-print text-[11px]"></i>
                    <span>Cetak</span>
                </a>
            </div>
        </div>

        <p class="text-[11px] text-slate-400 font-medium">
            Klik foto profil siswa untuk memperbesar ukuran penuh, atau klik nama siswa untuk melihat biodata &amp; lini masa riwayat kelas.
        </p>
    </div>

    {{-- ================= TABEL DATA SISWA ================= --}}
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse" id="tabelDataSiswa">
                <thead>
                    <tr class="bg-slate-50/90 text-slate-400 text-[11px] uppercase tracking-wider border-b border-slate-100">
                        <th class="py-4 px-5 w-12 text-center">
                            <input type="checkbox" id="selectAllSiswa" onchange="toggleSelectAllSiswa(this)"
                                class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer"
                                title="Pilih semua siswa yang dapat diproses">
                        </th>
                        <th class="py-4 px-3 font-extrabold w-12">NO</th>
                        <th class="py-4 px-4 font-extrabold">SISWA &amp; ORANG TUA</th>
                        <th class="py-4 px-4 font-extrabold">NISN / USERNAME</th>
                        <th class="py-4 px-4 font-extrabold">KELAS &amp; STATUS</th>
                        <th class="py-4 px-5 font-extrabold text-right">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm" id="tbodyDataSiswa">
                    @forelse($siswas as $siswa)
                        @php
                            $kelasClean   = $normKelasFn($siswa->kelas) ?: '-';
                            $statusTa     = $siswa->status_pada_ta ?? 'aktif';
                            $isLockedInTa = in_array($statusTa, ['naik_kelas', 'tinggal_kelas', 'lulus'], true);
                            $inisial      = mb_strtoupper(mb_substr(trim((string) $siswa->name), 0, 1)) ?: 'S';
                            $avatarClass  = $avatarColors[$loop->index % count($avatarColors)];
                            $fotoUrl      = !empty($siswa->foto) ? asset('storage/' . ltrim((string) $siswa->foto, '/')) : '';
                            $noHpText     = trim((string) ($siswa->no_hp ?? ''));
                            $ortuText     = trim((string) ($siswa->nama_ortu ?? ''));

                            $riwayatArr = collect($siswa->riwayat_kelas_list ?? [])->map(function ($rk) use ($normKelasFn) {
                                return [
                                    'tahun'    => (string) ($rk->nama_tahun ?? '-'),
                                    'semester' => (string) ($rk->semester ?? '-'),
                                    'kelas'    => $normKelasFn($rk->nama_kelas ?? '') ?: '-',
                                    'status'   => (string) ($rk->status ?? 'aktif'),
                                    'catatan'  => (string) ($rk->catatan ?? ''),
                                ];
                            })->values()->all();

                            $riwayatJsonAttr = json_encode($riwayatArr, JSON_UNESCAPED_UNICODE);

                            $searchHaystack = mb_strtolower(implode(' ', array_filter([
                                $siswa->name,
                                $ortuText,
                                $noHpText,
                                $siswa->username,
                                $siswa->email,
                                'kelas ' . $kelasClean,
                                $statusTa,
                            ])));
                        @endphp
                        <tr class="siswa-row hover:bg-slate-50/70 transition-colors" data-search="{{ $searchHaystack }}">
                            <td class="py-3.5 px-5 text-center">
                                @if(!$isLockedInTa)
                                    <input type="checkbox"
                                        class="siswa-checkbox w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer"
                                        value="{{ $siswa->id }}"
                                        data-name="{{ $siswa->name }}"
                                        data-kelas="{{ $kelasClean }}"
                                        onchange="updateSelectedBadge()">
                                @else
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-slate-100 text-slate-400"
                                        title="Terkunci ({{ strtoupper(str_replace('_', ' ', $statusTa)) }})">
                                        <i class="fas fa-lock text-[10px]"></i>
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-3 text-slate-400 font-bold text-xs row-number">{{ $loop->iteration }}</td>
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-3.5">
                                    @if($fotoUrl !== '')
                                        <button type="button"
                                            data-foto="{{ $fotoUrl }}"
                                            data-name="{{ $siswa->name }}"
                                            onclick="openFotoModal(this)"
                                            class="relative w-10 h-10 rounded-full overflow-hidden border border-slate-200 bg-slate-100 shrink-0 hover:ring-2 hover:ring-blue-500 transition-all cursor-pointer"
                                            title="Klik untuk memperbesar foto">
                                            <img src="{{ $fotoUrl }}" alt="{{ $siswa->name }}"
                                                class="w-full h-full object-cover"
                                                onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');">
                                            <span class="hidden w-full h-full flex items-center justify-center font-black text-xs {{ $avatarClass }}">
                                                {{ $inisial }}
                                            </span>
                                        </button>
                                    @else
                                        <div class="w-10 h-10 rounded-full border flex items-center justify-center font-black text-sm shrink-0 {{ $avatarClass }}">
                                            {{ $inisial }}
                                        </div>
                                    @endif

                                    <div class="min-w-0">
                                        <button type="button"
                                            data-name="{{ $siswa->name }}"
                                            data-ortu="{{ $ortuText !== '' ? $ortuText : '-' }}"
                                            data-username="{{ $siswa->username }}"
                                            data-kelas="{{ $kelasClean }}"
                                            data-status="{{ $statusTa }}"
                                            data-lulus-label="{{ $siswa->ta_lulus_label ?? '' }}"
                                            data-nohp="{{ $noHpText !== '' ? $noHpText : '-' }}"
                                            data-email="{{ $siswa->email ?? '-' }}"
                                            data-foto="{{ $fotoUrl }}"
                                            data-catatan="{{ $siswa->catatan_pada_ta ?? '' }}"
                                            data-riwayat="{{ $riwayatJsonAttr }}"
                                            onclick="openDetailModal(this)"
                                            class="font-extrabold text-slate-900 hover:text-blue-600 text-left transition-colors truncate block cursor-pointer">
                                            {{ $siswa->name }}
                                        </button>
                                        <div class="flex items-center gap-1.5 text-[11px] text-slate-400 font-medium mt-0.5 truncate">
                                            <i class="far fa-user text-[10px]"></i>
                                            <span class="truncate">{{ $ortuText !== '' ? $ortuText : '-' }}</span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <button type="button"
                                    data-copy="{{ $siswa->username }}"
                                    onclick="copyText(this)"
                                    class="inline-flex items-center gap-2 px-3 py-1 rounded-lg bg-slate-50 hover:bg-slate-100 border border-slate-200/80 font-mono text-xs font-bold text-slate-700 transition-colors cursor-pointer"
                                    title="Salin NISN / Username">
                                    <span>{{ $siswa->username }}</span>
                                    <i class="far fa-copy text-slate-400 text-[11px]"></i>
                                </button>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if($statusTa === 'lulus')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 text-[11px] font-extrabold">
                                            <i class="fas fa-user-graduate text-[9px]"></i> Alumni • Kelas {{ $kelasClean }}
                                        </span>
                                        @if(!empty($siswa->ta_lulus_label))
                                            <span class="text-[10px] font-semibold text-slate-400">({{ $siswa->ta_lulus_label }})</span>
                                        @endif
                                    @elseif($statusTa === 'naik_kelas')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-200 text-[11px] font-extrabold">
                                            Kelas {{ $kelasClean }}
                                        </span>
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-bold">
                                            <i class="fas fa-lock text-[8px]"></i> Naik Kelas
                                        </span>
                                    @elseif($statusTa === 'tinggal_kelas')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-[11px] font-extrabold">
                                            Kelas {{ $kelasClean }}
                                        </span>
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-100 text-amber-700 text-[10px] font-bold">
                                            <i class="fas fa-lock text-[8px]"></i> Tinggal Kelas
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/80 text-[11px] font-extrabold">
                                            Kelas {{ $kelasClean }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3.5 px-5">
                                <div class="flex items-center justify-end gap-1.5">
                                    {{-- Lihat Detail --}}
                                    <button type="button"
                                        data-name="{{ $siswa->name }}"
                                        data-ortu="{{ $ortuText !== '' ? $ortuText : '-' }}"
                                        data-username="{{ $siswa->username }}"
                                        data-kelas="{{ $kelasClean }}"
                                        data-status="{{ $statusTa }}"
                                        data-lulus-label="{{ $siswa->ta_lulus_label ?? '' }}"
                                        data-nohp="{{ $noHpText !== '' ? $noHpText : '-' }}"
                                        data-email="{{ $siswa->email ?? '-' }}"
                                        data-foto="{{ $fotoUrl }}"
                                        data-catatan="{{ $siswa->catatan_pada_ta ?? '' }}"
                                        data-riwayat="{{ $riwayatJsonAttr }}"
                                        onclick="openDetailModal(this)"
                                        class="w-8 h-8 rounded-xl bg-indigo-50 hover:bg-indigo-600 text-indigo-600 hover:text-white flex items-center justify-center transition-all cursor-pointer"
                                        title="Biodata & Riwayat Kelas">
                                        <i class="far fa-eye text-xs"></i>
                                    </button>

                                    {{-- Pindah / Naik Kelas Satuan --}}
                                    @if(!$isLockedInTa)
                                        <button type="button"
                                            data-id="{{ $siswa->id }}"
                                            data-name="{{ $siswa->name }}"
                                            data-kelas="{{ $kelasClean }}"
                                            onclick="openKenaikanSingle(this)"
                                            class="w-8 h-8 rounded-xl bg-blue-50 hover:bg-blue-600 text-blue-600 hover:text-white flex items-center justify-center transition-all cursor-pointer"
                                            title="Pindah / Naik Kelas Siswa Ini">
                                            <i class="fas fa-arrows-up-down text-xs"></i>
                                        </button>
                                    @else
                                        <span class="w-8 h-8 rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center"
                                            title="Sudah diproses pada periode ini">
                                            <i class="fas fa-lock text-[10px]"></i>
                                        </span>
                                    @endif

                                    {{-- Edit & Hapus (Khusus Periode Aktif) --}}
                                    @if($is_periode_aktif)
                                        <button type="button"
                                            data-id="{{ $siswa->id }}"
                                            data-url="{{ route('admin.siswa.update', $siswa->id) }}"
                                            data-name="{{ $siswa->name }}"
                                            data-ortu="{{ $ortuText }}"
                                            data-username="{{ $siswa->username }}"
                                            data-kelas="{{ $kelasClean }}"
                                            data-status-siswa="{{ $statusTa === 'lulus' ? 'alumni' : 'aktif' }}"
                                            data-nohp="{{ $noHpText }}"
                                            data-email="{{ $siswa->email ?? '' }}"
                                            onclick="openEditModal(this)"
                                            class="w-8 h-8 rounded-xl bg-amber-50 hover:bg-amber-500 text-amber-600 hover:text-white flex items-center justify-center transition-all cursor-pointer"
                                            title="Edit Siswa">
                                            <i class="fas fa-pen text-xs"></i>
                                        </button>

                                        <button type="button"
                                            data-url="{{ route('admin.siswa.destroy', $siswa->id) }}"
                                            data-name="{{ $siswa->name }}"
                                            onclick="openDeleteModal(this.dataset.url, this.dataset.name)"
                                            class="w-8 h-8 rounded-xl bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white flex items-center justify-center transition-all cursor-pointer"
                                            title="Hapus Siswa">
                                            <i class="fas fa-trash-alt text-xs"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-14 text-center text-slate-400">
                                <i class="fas fa-user-slash text-3xl mb-3 opacity-30 block"></i>
                                <p class="text-xs font-bold text-slate-500">Belum ada data siswa pada filter periode/kelas ini.</p>
                                @if($is_periode_aktif)
                                    <p class="text-[11px] text-slate-400 mt-1">Klik <strong>Tambah Siswa</strong>, <strong>Impor Excel</strong>, atau proses <strong>Pindah / Naik Kelas</strong> dari periode sebelumnya.</p>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                    <tr id="rowSearchEmpty" class="hidden">
                        <td colspan="6" class="py-12 text-center text-slate-400 text-xs font-bold">
                            <i class="fas fa-search text-2xl mb-2 opacity-30 block"></i>
                            Tidak ada siswa yang cocok dengan kata kunci pencarian.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- ================= MODAL TAMBAH SISWA ================= --}}
@if($is_periode_aktif)
<div id="modalTambahSiswa" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
    <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" onclick="toggleModal('modalTambahSiswa')"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-xl mx-4 relative z-10 p-6 border border-slate-100 max-h-[90vh] overflow-y-auto">
        <div class="flex justify-between items-center mb-5 pb-3 border-b border-slate-100">
            <div>
                <h3 class="font-black text-slate-800 text-base flex items-center gap-2">
                    <i class="fas fa-user-plus text-emerald-600"></i> Tambah Siswa Baru
                </h3>
                <p class="text-[11px] text-slate-400 mt-0.5">Otomatis tercatat di TA {{ $ta_terpilih->nama_tahun }} ({{ $ta_terpilih->semester }})</p>
            </div>
            <button type="button" onclick="toggleModal('modalTambahSiswa')" class="text-slate-400 hover:text-rose-500 cursor-pointer"><i class="fas fa-times"></i></button>
        </div>

        <form action="{{ route('admin.siswa.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <input type="hidden" name="form_source" value="tambah_siswa">
            <input type="hidden" name="tahun_ajaran_id" value="{{ $ta_terpilih->id }}">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Nama Lengkap Siswa *</label>
                    <input type="text" name="name" value="{{ $isTambahError ? old('name') : '' }}" required placeholder="Contoh: Agrina Grissela Matris"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 focus:outline-none focus:border-emerald-500">
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">NISN / Username *</label>
                    <input type="text" name="username" value="{{ $isTambahError ? old('username') : '' }}" required placeholder="Contoh: 3208614943"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 focus:outline-none focus:border-emerald-500">
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Kelas *</label>
                    @php $kelasTambahSelected = $isTambahError ? $normKelasFn(old('kelas')) : $normKelasFn($kelasAktif); @endphp
                    <select name="kelas" required
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 focus:outline-none focus:border-emerald-500">
                        @foreach($kelasOptions as $kOpt)
                            <option value="{{ $kOpt }}" {{ $kelasTambahSelected === $kOpt ? 'selected' : '' }}>Kelas {{ $kOpt }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Nama Orang Tua / Wali</label>
                    <input type="text" name="nama_ortu" value="{{ $isTambahError ? old('nama_ortu') : '' }}" placeholder="Contoh: Agripinus Jui Matris"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 focus:outline-none focus:border-emerald-500">
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">No. HP / WhatsApp Ortu *</label>
                    <input type="text" name="no_hp" value="{{ $isTambahError ? old('no_hp') : '' }}" required placeholder="Contoh: 081234567890"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 focus:outline-none focus:border-emerald-500">
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Email (Opsional)</label>
                    <input type="email" name="email" value="{{ $isTambahError ? old('email') : '' }}" placeholder="Kosongkan untuk auto-generate"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 focus:outline-none focus:border-emerald-500">
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Kata Sandi Akun *</label>
                    <input type="password" name="password" required minlength="6" placeholder="Minimal 6 karakter"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 focus:outline-none focus:border-emerald-500">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Foto Profil Siswa (Opsional)</label>
                    <input type="file" name="foto" accept="image/jpeg,image/png,image/webp"
                        class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-blue-50 file:text-blue-700 file:font-bold file:text-[11px] hover:file:bg-blue-100">
                    <p class="text-[10px] text-slate-400 mt-1">Format JPG, PNG, atau WEBP. Maksimal 2 MB.</p>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="toggleModal('modalTambahSiswa')" class="px-4 py-2.5 rounded-xl text-xs font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-md shadow-emerald-600/20 cursor-pointer">Simpan Siswa</button>
            </div>
        </form>
    </div>
</div>

{{-- ================= MODAL EDIT SISWA ================= --}}
<div id="modalEditSiswa" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
    <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" onclick="toggleModal('modalEditSiswa')"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-xl mx-4 relative z-10 p-6 border border-slate-100 max-h-[90vh] overflow-y-auto">
        <div class="flex justify-between items-center mb-5 pb-3 border-b border-slate-100">
            <h3 class="font-black text-slate-800 text-base flex items-center gap-2">
                <i class="fas fa-pen text-amber-500"></i> Edit Biodata Siswa
            </h3>
            <button type="button" onclick="toggleModal('modalEditSiswa')" class="text-slate-400 hover:text-rose-500 cursor-pointer"><i class="fas fa-times"></i></button>
        </div>

        <form id="formEditSiswa" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @method('PUT')
            <input type="hidden" name="form_source" value="edit_siswa">
            <input type="hidden" name="editing_siswa_id" id="editSiswaId" value="">
            <input type="hidden" name="tahun_ajaran_id" value="{{ $ta_terpilih->id }}">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Nama Lengkap Siswa *</label>
                    <input type="text" name="name" id="editSiswaName" required
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 focus:outline-none focus:border-amber-500">
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">NISN / Username *</label>
                    <input type="text" name="username" id="editSiswaUsername" required
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 focus:outline-none focus:border-amber-500">
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Kelas *</label>
                    <select name="kelas" id="editSiswaKelas" required
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 focus:outline-none focus:border-amber-500">
                        @foreach($kelasOptions as $kOpt)
                            <option value="{{ $kOpt }}">Kelas {{ $kOpt }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Nama Orang Tua / Wali</label>
                    <input type="text" name="nama_ortu" id="editSiswaOrtu"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 focus:outline-none focus:border-amber-500">
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">No. HP / WhatsApp Ortu *</label>
                    <input type="text" name="no_hp" id="editSiswaNoHp" required
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 focus:outline-none focus:border-amber-500">
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Status Siswa</label>
                    <select name="status_siswa" id="editSiswaStatus"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 focus:outline-none focus:border-amber-500">
                        <option value="aktif">Aktif</option>
                        <option value="alumni">Alumni / Lulus</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Email</label>
                    <input type="email" name="email" id="editSiswaEmail"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 focus:outline-none focus:border-amber-500">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Kata Sandi Baru (Kosongkan jika tidak diganti)</label>
                    <input type="password" name="password" minlength="6" placeholder="Minimal 6 karakter"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 focus:outline-none focus:border-amber-500">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Ganti Foto Profil (Opsional)</label>
                    <input type="file" name="foto" accept="image/jpeg,image/png,image/webp"
                        class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-amber-50 file:text-amber-700 file:font-bold file:text-[11px] hover:file:bg-amber-100">
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="toggleModal('modalEditSiswa')" class="px-4 py-2.5 rounded-xl text-xs font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-bold bg-amber-500 hover:bg-amber-600 text-white shadow-md cursor-pointer">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

{{-- ================= MODAL IMPOR EXCEL ================= --}}
<div id="modalImportSiswa" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
    <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" onclick="toggleModal('modalImportSiswa')"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-md mx-4 relative z-10 p-6 border border-slate-100">
        <div class="flex justify-between items-center mb-4 pb-3 border-b border-slate-100">
            <h3 class="font-black text-slate-800 text-base flex items-center gap-2">
                <i class="fas fa-file-excel text-blue-600"></i> Impor Data Siswa (Excel / CSV)
            </h3>
            <button type="button" onclick="toggleModal('modalImportSiswa')" class="text-slate-400 hover:text-rose-500 cursor-pointer"><i class="fas fa-times"></i></button>
        </div>

        <div class="bg-blue-50 border border-blue-200 rounded-2xl p-4 text-[11px] text-blue-800 mb-4 space-y-2">
            <p class="font-bold">Urutan kolom yang didukung: <code>nama_siswa</code>, <code>nama_ortu</code>, <code>nisn</code>, <code>kelas</code>, <code>no_hp</code>, <code>password</code>.</p>
            <a href="{{ route('admin.siswa.template') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-blue-200 text-blue-700 font-extrabold hover:bg-blue-100 transition-colors">
                <i class="fas fa-download"></i> Unduh Template CSV
            </a>
        </div>

        <form action="{{ route('admin.siswa.import') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <input type="hidden" name="form_source" value="import_siswa">
            <input type="hidden" name="tahun_ajaran_id" value="{{ $ta_terpilih->id }}">
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Pilih File Excel (.xlsx / .xls / .csv)</label>
                <input type="file" name="file_excel" required accept=".xlsx,.xls,.csv,.txt"
                    class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-blue-600 file:text-white file:font-bold file:text-[11px] hover:file:bg-blue-700">
                <p class="text-[10px] text-slate-400 mt-1">Data dengan NISN yang sama akan otomatis diperbarui. Maksimal 5 MB.</p>
            </div>
            <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="toggleModal('modalImportSiswa')" class="px-4 py-2.5 rounded-xl text-xs font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-bold bg-blue-600 hover:bg-blue-700 text-white shadow-md cursor-pointer flex items-center gap-1.5">
                    <i class="fas fa-upload"></i> Mulai Impor
                </button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- ================= MODAL PINDAH / NAIK KELAS ================= --}}
<div id="modalKenaikanKelas" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="toggleModal('modalKenaikanKelas')"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-2xl mx-4 relative z-10 p-6 border border-slate-100 max-h-[90vh] overflow-y-auto">
        <div class="flex justify-between items-center mb-4 pb-3 border-b border-slate-100">
            <div>
                <h3 class="font-black text-slate-800 text-base flex items-center gap-2">
                    <i class="fas fa-arrow-right-arrow-left text-amber-500"></i> Pindah / Naik Kelas &amp; Lanjut Semester
                </h3>
                <p class="text-[11px] text-slate-500 mt-0.5">
                    Periode Asal: <strong>TA {{ $ta_terpilih->nama_tahun }} ({{ $ta_terpilih->semester }})</strong>
                </p>
            </div>
            <button type="button" onclick="toggleModal('modalKenaikanKelas')" class="text-slate-400 hover:text-rose-500 cursor-pointer"><i class="fas fa-times"></i></button>
        </div>

        @if($taTujuanList->isEmpty())
            <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 text-xs text-amber-800 space-y-2 mb-4">
                <p class="font-bold"><i class="fas fa-info-circle mr-1"></i> Belum ada Tahun Ajaran / Semester tujuan yang lebih baru.</p>
                <p class="text-[11px]">Buat periode tujuan terlebih dahulu di halaman <strong>Tahun Akademik</strong> (misal Semester Genap atau Tahun Ajaran berikutnya), lalu kembali ke halaman ini untuk memproses siswa.</p>
                <a href="{{ route('admin.tahun-akademik') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-[11px] font-extrabold">
                    <i class="fas fa-calendar-plus"></i> Buka Tahun Akademik
                </a>
            </div>
            <div class="flex justify-end">
                <button type="button" onclick="toggleModal('modalKenaikanKelas')" class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-100 text-slate-600 cursor-pointer">Tutup</button>
            </div>
        @else
            <form action="{{ route('admin.siswa.kenaikan-kelas') }}" method="POST" id="formKenaikanKelas" class="space-y-4">
                @csrf
                <input type="hidden" name="tahun_ajaran_asal_id" value="{{ $ta_terpilih->id }}">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Tahun Ajaran Tujuan *</label>
                        <select name="tahun_ajaran_tujuan_id" id="selectTaTujuan" onchange="syncModeKenaikanOtomatis()" required
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 focus:outline-none focus:border-amber-500">
                            @foreach($taTujuanList as $tujuanTa)
                                <option value="{{ $tujuanTa->id }}"
                                    data-tahun="{{ $tujuanTa->nama_tahun }}"
                                    data-semester="{{ $tujuanTa->semester }}">
                                    TA {{ $tujuanTa->nama_tahun }} ({{ $tujuanTa->semester }}){{ $tujuanTa->is_active ? ' • Aktif' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Tindakan Default *</label>
                        <select name="tujuan" id="selectTujuanKenaikan" onchange="applyDefaultKeputusanKeSemua()"
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 focus:outline-none focus:border-amber-500">
                            <option value="lanjut_semester">Lanjut Semester (Kelas Tetap)</option>
                            <option value="naik_kelas">Naik Kelas Otomatis (+1 Tingkat)</option>
                            <option value="tinggal_kelas">Tinggal Kelas (Tetap di Kelas Asal)</option>
                            <option value="alumni">Luluskan sebagai Alumni</option>
                            <optgroup label="Tetapkan ke Kelas Tertentu">
                                @foreach($kelasOptions as $kOpt)
                                    <option value="{{ $kOpt }}">Pindah ke Kelas {{ $kOpt }}</option>
                                @endforeach
                            </optgroup>
                        </select>
                    </div>
                </div>

                <div id="infoModeKenaikan" class="px-4 py-2.5 rounded-xl bg-blue-50 border border-blue-100 text-[11px] font-semibold text-blue-700"></div>

                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                            Daftar Siswa Terpilih (<span id="jumlahSiswaKenaikan">0</span> siswa)
                        </label>
                        <span class="text-[10px] text-slate-400">Bisa override status per siswa di samping namanya</span>
                    </div>
                    <div id="listSiswaKenaikan" class="max-h-60 overflow-y-auto border border-slate-200 rounded-2xl divide-y divide-slate-100 bg-slate-50/50"></div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                    <button type="button" onclick="toggleModal('modalKenaikanKelas')" class="px-4 py-2.5 rounded-xl text-xs font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 cursor-pointer">Batal</button>
                    <button type="submit" id="btnSubmitKenaikan" class="px-5 py-2.5 rounded-xl text-xs font-bold bg-amber-500 hover:bg-amber-600 text-white shadow-md cursor-pointer flex items-center gap-1.5">
                        <i class="fas fa-check"></i> Proses Sekarang
                    </button>
                </div>
            </form>
        @endif
    </div>
</div>

{{-- ================= MODAL DETAIL & LINI MASA RIWAYAT KELAS ================= --}}
<div id="modalDetailSiswa" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
    <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" onclick="toggleModal('modalDetailSiswa')"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg mx-4 relative z-10 p-6 border border-slate-100 max-h-[90vh] overflow-y-auto">
        <div class="flex justify-between items-start gap-3 mb-5 pb-3 border-b border-slate-100">
            <div class="flex items-center gap-3.5">
                <div id="detailAvatarWrap" class="w-14 h-14 rounded-2xl bg-blue-50 text-blue-700 border border-blue-100 flex items-center justify-center font-black text-xl overflow-hidden shrink-0"></div>
                <div>
                    <h3 id="detailNama" class="font-black text-slate-900 text-base leading-tight"></h3>
                    <p id="detailSub" class="text-[11px] font-bold text-slate-400 mt-0.5"></p>
                    <span id="detailBadgeStatus" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-extrabold mt-1.5"></span>
                </div>
            </div>
            <button type="button" onclick="toggleModal('modalDetailSiswa')" class="text-slate-400 hover:text-rose-500 cursor-pointer"><i class="fas fa-times"></i></button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs mb-5">
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                <span class="text-[10px] font-bold uppercase text-slate-400 block">Orang Tua / Wali</span>
                <span id="detailOrtu" class="font-extrabold text-slate-800"></span>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                <span class="text-[10px] font-bold uppercase text-slate-400 block">No. HP / WhatsApp</span>
                <span id="detailNoHp" class="font-extrabold text-slate-800"></span>
            </div>
            <div class="sm:col-span-2 p-3 rounded-xl bg-slate-50 border border-slate-100">
                <span class="text-[10px] font-bold uppercase text-slate-400 block">Email Akun</span>
                <span id="detailEmail" class="font-bold text-slate-700 break-all"></span>
            </div>
            <div id="detailCatatanWrap" class="hidden sm:col-span-2 p-3 rounded-xl bg-amber-50 border border-amber-100">
                <span class="text-[10px] font-bold uppercase text-amber-600 block">Catatan Periode</span>
                <span id="detailCatatan" class="font-semibold text-amber-800"></span>
            </div>
        </div>

        <div>
            <h4 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400 mb-3 flex items-center gap-1.5">
                <i class="fas fa-clock-rotate-left"></i> Lini Masa Riwayat Kelas
            </h4>
            <div id="detailTimeline" class="space-y-2.5 border-l-2 border-blue-100 pl-4 ml-1.5"></div>
        </div>

        <div class="mt-5 pt-3 border-t border-slate-100 flex justify-end">
            <button type="button" onclick="toggleModal('modalDetailSiswa')" class="px-5 py-2 rounded-xl text-xs font-bold bg-slate-100 text-slate-700 hover:bg-slate-200 cursor-pointer">Tutup</button>
        </div>
    </div>
</div>

{{-- ================= MODAL ZOOM FOTO ================= --}}
<div id="modalFotoSiswa" class="fixed inset-0 z-[60] flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
    <div class="absolute inset-0 bg-slate-900/75 backdrop-blur-sm" onclick="toggleModal('modalFotoSiswa')"></div>
    <div class="relative z-10 max-w-md w-full mx-4 bg-white rounded-3xl overflow-hidden shadow-2xl">
        <div class="px-5 py-3.5 bg-slate-900 text-white flex items-center justify-between">
            <span id="fotoModalTitle" class="font-bold text-xs truncate"></span>
            <button type="button" onclick="toggleModal('modalFotoSiswa')" class="text-slate-300 hover:text-white cursor-pointer"><i class="fas fa-times"></i></button>
        </div>
        <div class="p-4 bg-slate-100 flex items-center justify-center min-h-[200px]">
            <img id="fotoModalImg" src="" alt="" class="max-h-[70vh] w-auto rounded-2xl object-contain shadow-sm">
            <p id="fotoModalFallback" class="hidden text-xs font-bold text-slate-400">Foto tidak dapat dimuat.</p>
        </div>
    </div>
</div>

{{-- ================= MODAL KONFIRMASI HAPUS SATUAN ================= --}}
@if($is_periode_aktif)
<div id="modalHapusSiswa" class="fixed inset-0 z-[60] flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="closeDeleteModal()"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-sm mx-4 relative z-10 p-6 text-center transform scale-95 transition-transform duration-200" id="modalHapusContent">
        <div class="w-16 h-16 rounded-full bg-rose-100 text-rose-500 flex items-center justify-center mx-auto mb-4">
            <i class="fas fa-exclamation-triangle text-3xl"></i>
        </div>
        <h3 class="font-black text-slate-800 text-lg mb-2">Konfirmasi Hapus</h3>
        <p class="text-xs text-slate-500 mb-6">
            Apakah Anda yakin ingin menghapus data siswa <strong id="deleteItemName" class="text-slate-700">ini</strong>? Tindakan ini bersifat permanen dan tidak dapat dibatalkan.
        </p>

        <form id="formHapusSiswa" method="POST" class="flex items-center justify-center gap-3">
            @csrf
            @method('DELETE')
            <input type="hidden" name="tahun_ajaran_id" value="{{ $ta_terpilih->id }}">
            <button type="button" onclick="closeDeleteModal()" class="px-5 py-2.5 rounded-xl text-xs font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 transition-colors w-full cursor-pointer">Batal</button>
            <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-bold bg-rose-500 hover:bg-rose-600 text-white shadow-md shadow-rose-500/30 transition-all w-full cursor-pointer">Ya, Hapus</button>
        </form>
    </div>
</div>

{{-- ================= MODAL HAPUS SEMUA SISWA ================= --}}
@if($jumlahSemua > 0)
<div id="modalHapusSemuaSiswa" class="fixed inset-0 z-[70] flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="closeModalHapusSemua()"></div>
    <div id="modalHapusSemuaContent" class="bg-white rounded-3xl shadow-2xl w-full max-w-md mx-4 relative z-10 p-6 border border-slate-100 transform scale-95 transition-transform duration-200">
        <div class="flex items-start justify-between gap-3 mb-4">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                    <i class="fas fa-exclamation-triangle text-xl"></i>
                </div>
                <div>
                    <h3 class="font-black text-slate-800 text-base">Hapus Semua Siswa</h3>
                    <p class="text-[11px] text-slate-500">Periode Aktif: <strong>{{ $ta_terpilih->nama_tahun }} ({{ $ta_terpilih->semester }})</strong></p>
                </div>
            </div>
            <button type="button" onclick="closeModalHapusSemua()" class="text-slate-400 hover:text-rose-500 cursor-pointer">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div class="bg-rose-50 border border-rose-200 rounded-2xl p-3.5 text-[11px] text-rose-700 leading-relaxed mb-4">
            Tindakan ini <strong>permanen dan tidak dapat dibatalkan</strong>. Akun <strong>Admin</strong> dan <strong>Guru</strong> tidak akan terhapus. Disarankan untuk melakukan
            <a href="{{ route('admin.backup') }}" class="underline font-extrabold hover:text-rose-900">Backup Database</a> terlebih dahulu.
        </div>

        <form action="{{ route('admin.siswa.destroy-all') }}" method="POST" id="formHapusSemuaSiswa" onsubmit="handleSubmitHapusSemua()" class="space-y-4">
            @csrf
            @method('DELETE')
            <input type="hidden" name="tahun_ajaran_id" value="{{ $ta_terpilih->id }}">
            <input type="hidden" name="kelas" value="{{ $kelasAktif }}">
            <input type="hidden" name="status" value="{{ $statusAktif }}">

            <div class="space-y-2">
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider">Pilih Cakupan Penghapusan</label>

                <label class="flex items-start gap-2.5 p-3 rounded-xl border border-slate-200 hover:border-rose-300 cursor-pointer transition-colors">
                    <input type="radio" name="scope" value="semua" checked class="mt-0.5 text-rose-600 focus:ring-rose-500">
                    <span class="text-xs text-slate-700">
                        <strong class="block text-slate-800">Semua Data Siswa ({{ $jumlahSemua }} siswa)</strong>
                        <span class="text-[11px] text-slate-500">Menghapus seluruh akun siswa/wali murid dari semua kelas &amp; status.</span>
                    </span>
                </label>

                @if($kelasAktif !== 'Semua Kelas' || $statusAktif !== 'semua')
                    <label class="flex items-start gap-2.5 p-3 rounded-xl border border-slate-200 hover:border-rose-300 cursor-pointer transition-colors">
                        <input type="radio" name="scope" value="filter" class="mt-0.5 text-rose-600 focus:ring-rose-500">
                        <span class="text-xs text-slate-700">
                            <strong class="block text-slate-800">Hanya yang Sedang Ditampilkan ({{ $siswas->count() }} siswa)</strong>
                            <span class="text-[11px] text-slate-500">
                                Filter: {{ $kelasAktif === 'Semua Kelas' ? 'Semua Kelas' : 'Kelas ' . $kelasAktif }} • Status: {{ ucfirst(str_replace('_', ' ', $statusAktif)) }}
                            </span>
                        </span>
                    </label>
                @endif
            </div>

            <div>
                <label for="inputKonfirmasiHapusSemua" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">
                    Ketik <span class="text-rose-600 font-black">HAPUS SEMUA</span> untuk konfirmasi
                </label>
                <input type="text" id="inputKonfirmasiHapusSemua" name="konfirmasi" autocomplete="off"
                    placeholder="HAPUS SEMUA"
                    oninput="cekKonfirmasiHapusSemua()"
                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 focus:outline-none focus:border-rose-500">
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                <button type="button" onclick="closeModalHapusSemua()" class="px-4 py-2.5 rounded-xl text-xs font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 cursor-pointer">
                    Batal
                </button>
                <button type="submit" id="btnSubmitHapusSemua" disabled
                    class="px-5 py-2.5 rounded-xl text-xs font-bold bg-rose-600 text-white shadow-md shadow-rose-500/20 disabled:opacity-40 disabled:cursor-not-allowed hover:bg-rose-700 transition-all cursor-pointer flex items-center gap-1.5">
                    <i class="fas fa-trash-alt"></i> Hapus Permanen
                </button>
            </div>
        </form>
    </div>
</div>
@endif
@endif

{{-- ================= TOAST SALIN ================= --}}
<div id="toastCopy" class="fixed bottom-6 right-6 z-[80] hidden px-4 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-bold shadow-lg flex items-center gap-2">
    <i class="fas fa-check text-emerald-400"></i>
    <span id="toastCopyText">Disalin!</span>
</div>

<script>
    const TA_ASAL_TAHUN = @json($ta_terpilih->nama_tahun);
    const KELAS_OPTIONS = @json($kelasOptions->map(fn ($k) => (string) $k)->values()->all());
    const KELAS_TERTINGGI = @json((string) $kelasTertinggi);

    function escHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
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

    function openModalTambahSiswa() {
        toggleModal('modalTambahSiswa');
    }

    function copyText(btn) {
        const text = btn.dataset.copy || '';
        if (!text) return;
        const done = () => {
            const toast = document.getElementById('toastCopy');
            const label = document.getElementById('toastCopyText');
            if (!toast || !label) return;
            label.textContent = 'NISN/Username "' + text + '" disalin!';
            toast.classList.remove('hidden');
            clearTimeout(window.__copyTimer);
            window.__copyTimer = setTimeout(() => toast.classList.add('hidden'), 1800);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(done).catch(() => fallbackCopy(text, done));
        } else {
            fallbackCopy(text, done);
        }
    }

    function fallbackCopy(text, cb) {
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); } catch (e) {}
        document.body.removeChild(ta);
        cb();
    }

    function filterSiswaTable() {
        const input = document.getElementById('searchSiswaInput');
        const keyword = (input ? input.value : '').trim().toLowerCase();
        const rows = document.querySelectorAll('#tbodyDataSiswa .siswa-row');
        let visibleCount = 0;

        rows.forEach((row) => {
            const hay = (row.dataset.search || '').toLowerCase();
            const match = keyword === '' || hay.includes(keyword);
            row.classList.toggle('hidden', !match);
            if (match) {
                visibleCount++;
                const noCell = row.querySelector('.row-number');
                if (noCell) noCell.textContent = String(visibleCount);
            }
        });

        const emptyRow = document.getElementById('rowSearchEmpty');
        if (emptyRow) {
            emptyRow.classList.toggle('hidden', !(rows.length > 0 && visibleCount === 0));
        }
        syncMasterCheckboxState();
    }

    function toggleSelectAllSiswa(master) {
        const rows = document.querySelectorAll('#tbodyDataSiswa .siswa-row:not(.hidden)');
        rows.forEach((row) => {
            const cb = row.querySelector('.siswa-checkbox');
            if (cb) cb.checked = master.checked;
        });
        updateSelectedBadge();
    }

    function syncMasterCheckboxState() {
        const master = document.getElementById('selectAllSiswa');
        if (!master) return;
        const visibleCbs = Array.from(document.querySelectorAll('#tbodyDataSiswa .siswa-row:not(.hidden) .siswa-checkbox'));
        if (visibleCbs.length === 0) {
            master.checked = false;
            master.indeterminate = false;
            return;
        }
        const checkedCount = visibleCbs.filter((cb) => cb.checked).length;
        master.checked = checkedCount === visibleCbs.length;
        master.indeterminate = checkedCount > 0 && checkedCount < visibleCbs.length;
    }

    function updateSelectedBadge() {
        const count = document.querySelectorAll('.siswa-checkbox:checked').length;
        const badge = document.getElementById('badgeSelectedCount');
        if (badge) {
            badge.textContent = String(count);
            badge.classList.toggle('hidden', count === 0);
        }
        syncMasterCheckboxState();
    }

    function openKenaikanFromSelected() {
        const checked = Array.from(document.querySelectorAll('.siswa-checkbox:checked')).map((cb) => ({
            id: cb.value,
            name: cb.dataset.name || 'Siswa',
            kelas: cb.dataset.kelas || '-',
        }));

        if (checked.length === 0) {
            const allAvailable = Array.from(document.querySelectorAll('#tbodyDataSiswa .siswa-row:not(.hidden) .siswa-checkbox')).map((cb) => ({
                id: cb.value,
                name: cb.dataset.name || 'Siswa',
                kelas: cb.dataset.kelas || '-',
            }));

            if (allAvailable.length === 0) {
                alert('Tidak ada siswa berstatus aktif yang dapat diproses pada tampilan ini.');
                return;
            }
            if (!confirm('Belum ada siswa yang dicentang. Proses semua ' + allAvailable.length + ' siswa aktif yang tampil sekarang?')) {
                return;
            }
            openKenaikanModal(allAvailable);
            return;
        }

        openKenaikanModal(checked);
    }

    function openKenaikanSingle(btn) {
        openKenaikanModal([{
            id: btn.dataset.id,
            name: btn.dataset.name || 'Siswa',
            kelas: btn.dataset.kelas || '-',
        }]);
    }

    function openKenaikanModal(students) {
        const listEl = document.getElementById('listSiswaKenaikan');
        const countEl = document.getElementById('jumlahSiswaKenaikan');

        if (!listEl || !countEl) {
            toggleModal('modalKenaikanKelas');
            return;
        }

        countEl.textContent = String(students.length);

        let html = '';
        students.forEach((s) => {
            const angkaKelas = String(s.kelas).replace(/\D/g, '');
            const isTingkatAkhir = angkaKelas !== '' && angkaKelas === KELAS_TERTINGGI;
            html += '<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 px-4 py-2.5 bg-white">';
            html += '  <input type="hidden" name="siswa_ids[]" value="' + escHtml(s.id) + '">';
            html += '  <div class="min-w-0">';
            html += '    <div class="text-xs font-extrabold text-slate-800 truncate">' + escHtml(s.name) + '</div>';
            html += '    <div class="text-[10px] font-semibold text-slate-400">Kelas asal: Kelas ' + escHtml(s.kelas) + (isTingkatAkhir ? ' • <span class="text-indigo-600 font-bold">Tingkat akhir (pertimbangkan Lulus)</span>' : '') + '</div>';
            html += '  </div>';
            html += '  <select name="keputusan[' + escHtml(s.id) + ']" class="keputusan-siswa-select px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-[11px] font-bold text-slate-700 focus:outline-none focus:border-amber-500 shrink-0">';
            html += '    <option value="lanjut_semester">Lanjut Semester</option>';
            html += '    <option value="naik_kelas">Naik Kelas (+1)</option>';
            html += '    <option value="tinggal_kelas">Tinggal Kelas</option>';
            html += '    <option value="lulus">Lulus / Alumni</option>';
            html += '  </select>';
            html += '</div>';
        });

        listEl.innerHTML = html;
        syncModeKenaikanOtomatis();
        toggleModal('modalKenaikanKelas');
    }

    function syncModeKenaikanOtomatis() {
        const taSelect = document.getElementById('selectTaTujuan');
        const tujuanSelect = document.getElementById('selectTujuanKenaikan');
        const infoEl = document.getElementById('infoModeKenaikan');
        if (!taSelect || !tujuanSelect) return;

        const opt = taSelect.options[taSelect.selectedIndex];
        const tahunTujuan = opt ? (opt.dataset.tahun || '') : '';
        const isGantiSemester = tahunTujuan !== '' && tahunTujuan === TA_ASAL_TAHUN;

        tujuanSelect.value = isGantiSemester ? 'lanjut_semester' : 'naik_kelas';
        if (infoEl) {
            infoEl.textContent = isGantiSemester
                ? 'Tahun ajaran sama terdeteksi: mode otomatis diatur ke Lanjut Semester (kelas siswa tetap).'
                : 'Tahun ajaran baru terdeteksi: mode otomatis diatur ke Naik Kelas Otomatis (+1 tingkat). Override siswa tinggal kelas / lulus langsung di daftar.';
        }
        applyDefaultKeputusanKeSemua();
    }

    function applyDefaultKeputusanKeSemua() {
        const tujuanSelect = document.getElementById('selectTujuanKenaikan');
        if (!tujuanSelect) return;
        const val = String(tujuanSelect.value);
        const isFixedClass = KELAS_OPTIONS.includes(val);
        const mapped = val === 'alumni' ? 'lulus' : val;

        document.querySelectorAll('.keputusan-siswa-select').forEach((sel) => {
            if (isFixedClass) {
                sel.disabled = true;
                sel.classList.add('opacity-50');
            } else {
                sel.disabled = false;
                sel.classList.remove('opacity-50');
                sel.value = mapped;
            }
        });
    }

    function openDetailModal(btn) {
        const name = btn.dataset.name || '-';
        const ortu = btn.dataset.ortu || '-';
        const username = btn.dataset.username || '-';
        const kelas = btn.dataset.kelas || '-';
        const status = btn.dataset.status || 'aktif';
        const lulusLabel = btn.dataset.lulusLabel || '';
        const noHp = btn.dataset.nohp || '-';
        const email = btn.dataset.email || '-';
        const foto = btn.dataset.foto || '';
        const catatan = btn.dataset.catatan || '';
        let riwayat = [];
        try { riwayat = JSON.parse(btn.dataset.riwayat || '[]'); } catch (e) { riwayat = []; }

        const avatarWrap = document.getElementById('detailAvatarWrap');
        const initialChar = (Array.from(name.trim())[0] || 'S').toUpperCase();
        avatarWrap.textContent = '';
        if (foto) {
            const img = document.createElement('img');
            img.src = foto;
            img.alt = name;
            img.className = 'w-full h-full object-cover';
            img.addEventListener('error', function () {
                avatarWrap.textContent = initialChar;
            }, { once: true });
            avatarWrap.appendChild(img);
        } else {
            avatarWrap.textContent = initialChar;
        }

        document.getElementById('detailNama').textContent = name;
        document.getElementById('detailSub').textContent = 'NISN/Username: ' + username + ' • Kelas ' + kelas;
        document.getElementById('detailOrtu').textContent = ortu;
        document.getElementById('detailNoHp').textContent = noHp;
        document.getElementById('detailEmail').textContent = email;

        const badge = document.getElementById('detailBadgeStatus');
        const statusMap = {
            aktif: ['Aktif', 'bg-emerald-50 text-emerald-700 border border-emerald-200'],
            naik_kelas: ['Naik Kelas (Arsip)', 'bg-blue-50 text-blue-700 border border-blue-200'],
            tinggal_kelas: ['Tinggal Kelas (Arsip)', 'bg-amber-50 text-amber-700 border border-amber-200'],
            lulus: ['Alumni' + (lulusLabel ? ' • ' + lulusLabel : ''), 'bg-indigo-50 text-indigo-700 border border-indigo-200'],
        };
        const st = statusMap[status] || statusMap.aktif;
        badge.textContent = st[0];
        badge.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-extrabold mt-1.5 ' + st[1];

        const catatanWrap = document.getElementById('detailCatatanWrap');
        if (catatan.trim() !== '') {
            document.getElementById('detailCatatan').textContent = catatan;
            catatanWrap.classList.remove('hidden');
        } else {
            catatanWrap.classList.add('hidden');
        }

        const timelineEl = document.getElementById('detailTimeline');
        if (!Array.isArray(riwayat) || !riwayat.length) {
            timelineEl.innerHTML = '<p class="text-xs text-slate-400 italic">Belum ada riwayat kelas tercatat.</p>';
        } else {
            timelineEl.innerHTML = riwayat.map((item) => {
                const labelStatus = String(item.status || 'aktif').replace(/_/g, ' ').toUpperCase();
                return '<div class="relative bg-slate-50 border border-slate-100 rounded-xl p-3">'
                    + '<span class="absolute -left-[22px] top-4 w-2.5 h-2.5 rounded-full bg-blue-500 ring-4 ring-white"></span>'
                    + '<div class="flex flex-wrap items-center justify-between gap-2">'
                    + '  <span class="text-xs font-extrabold text-slate-800">Kelas ' + escHtml(item.kelas) + ' • TA ' + escHtml(item.tahun) + ' (' + escHtml(item.semester) + ')</span>'
                    + '  <span class="px-2 py-0.5 rounded bg-white border border-slate-200 text-[9px] font-black text-slate-600">' + escHtml(labelStatus) + '</span>'
                    + '</div>'
                    + (item.catatan ? '<p class="text-[11px] text-slate-500 mt-1">' + escHtml(item.catatan) + '</p>' : '')
                    + '</div>';
            }).join('');
        }

        toggleModal('modalDetailSiswa');
    }

    function openFotoModal(btn) {
        const img = document.getElementById('fotoModalImg');
        const fallback = document.getElementById('fotoModalFallback');
        const title = document.getElementById('fotoModalTitle');
        if (!img || !title) return;
        if (fallback) fallback.classList.add('hidden');
        img.classList.remove('hidden');
        img.onerror = function () {
            img.classList.add('hidden');
            if (fallback) fallback.classList.remove('hidden');
        };
        img.src = btn.dataset.foto || '';
        img.alt = btn.dataset.name || 'Foto Siswa';
        title.textContent = btn.dataset.name || 'Foto Profil Siswa';
        toggleModal('modalFotoSiswa');
    }

    function openEditModal(btn) {
        const form = document.getElementById('formEditSiswa');
        if (!form) return;
        form.action = btn.dataset.url || '';
        const idInput = document.getElementById('editSiswaId');
        if (idInput) idInput.value = btn.dataset.id || '';
        document.getElementById('editSiswaName').value = btn.dataset.name || '';
        document.getElementById('editSiswaOrtu').value = btn.dataset.ortu || '';
        document.getElementById('editSiswaUsername').value = btn.dataset.username || '';

        const kelasSelect = document.getElementById('editSiswaKelas');
        const kelasTarget = String(btn.dataset.kelas || '');
        const hasOption = Array.from(kelasSelect.options).some((opt) => opt.value === kelasTarget);
        kelasSelect.value = hasOption ? kelasTarget : (KELAS_OPTIONS[0] || '1');

        document.getElementById('editSiswaStatus').value = btn.dataset.statusSiswa || 'aktif';
        document.getElementById('editSiswaNoHp').value = btn.dataset.nohp || '';
        document.getElementById('editSiswaEmail').value = btn.dataset.email || '';
        toggleModal('modalEditSiswa');
    }

    function openDeleteModal(actionUrl, itemName) {
        const form = document.getElementById('formHapusSiswa');
        const nameEl = document.getElementById('deleteItemName');
        const modal = document.getElementById('modalHapusSiswa');
        const content = document.getElementById('modalHapusContent');
        if (!form || !modal) return;
        form.action = actionUrl;
        if (nameEl) nameEl.textContent = itemName;
        modal.classList.remove('hidden');
        setTimeout(() => {
            modal.classList.remove('opacity-0');
            if (content) {
                content.classList.remove('scale-95');
                content.classList.add('scale-100');
            }
        }, 10);
    }

    function closeDeleteModal() {
        const modal = document.getElementById('modalHapusSiswa');
        const content = document.getElementById('modalHapusContent');
        if (!modal) return;
        modal.classList.add('opacity-0');
        if (content) {
            content.classList.remove('scale-100');
            content.classList.add('scale-95');
        }
        setTimeout(() => modal.classList.add('hidden'), 200);
    }

    function openModalHapusSemua() {
        const modal = document.getElementById('modalHapusSemuaSiswa');
        const content = document.getElementById('modalHapusSemuaContent');
        const input = document.getElementById('inputKonfirmasiHapusSemua');
        const btn = document.getElementById('btnSubmitHapusSemua');
        if (!modal) return;

        if (input) input.value = '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-trash-alt"></i> Hapus Permanen';
        }

        modal.classList.remove('hidden');
        setTimeout(() => {
            modal.classList.remove('opacity-0');
            if (content) {
                content.classList.remove('scale-95');
                content.classList.add('scale-100');
            }
            if (input) input.focus();
        }, 10);
    }

    function closeModalHapusSemua() {
        const modal = document.getElementById('modalHapusSemuaSiswa');
        const content = document.getElementById('modalHapusSemuaContent');
        if (!modal) return;
        modal.classList.add('opacity-0');
        if (content) {
            content.classList.remove('scale-100');
            content.classList.add('scale-95');
        }
        setTimeout(() => modal.classList.add('hidden'), 200);
    }

    function cekKonfirmasiHapusSemua() {
        const input = document.getElementById('inputKonfirmasiHapusSemua');
        const btn = document.getElementById('btnSubmitHapusSemua');
        if (!input || !btn) return;
        btn.disabled = input.value.trim().toUpperCase() !== 'HAPUS SEMUA';
    }

    function handleSubmitHapusSemua() {
        const btn = document.getElementById('btnSubmitHapusSemua');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Menghapus...';
        }
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            ['modalTambahSiswa', 'modalEditSiswa', 'modalImportSiswa', 'modalKenaikanKelas', 'modalDetailSiswa', 'modalFotoSiswa'].forEach((id) => {
                const el = document.getElementById(id);
                if (el && !el.classList.contains('hidden')) {
                    toggleModal(id);
                }
            });
            closeDeleteModal();
            closeModalHapusSemua();
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        @if($isTambahError)
            toggleModal('modalTambahSiswa');
        @elseif($isImportError)
            toggleModal('modalImportSiswa');
        @elseif($isEditError && $editErrorUrl)
            const editForm = document.getElementById('formEditSiswa');
            if (editForm) {
                editForm.action = @json($editErrorUrl);
                const idInput = document.getElementById('editSiswaId');
                if (idInput) idInput.value = @json((string) old('editing_siswa_id', ''));
                document.getElementById('editSiswaName').value = @json((string) old('name', ''));
                document.getElementById('editSiswaOrtu').value = @json((string) old('nama_ortu', ''));
                document.getElementById('editSiswaUsername').value = @json((string) old('username', ''));
                const kelasSelect = document.getElementById('editSiswaKelas');
                const oldKelas = @json($normKelasFn(old('kelas', '')));
                const hasOpt = Array.from(kelasSelect.options).some((opt) => opt.value === oldKelas);
                kelasSelect.value = hasOpt ? oldKelas : (KELAS_OPTIONS[0] || '1');
                document.getElementById('editSiswaStatus').value = @json((string) old('status_siswa', 'aktif'));
                document.getElementById('editSiswaNoHp').value = @json((string) old('no_hp', ''));
                document.getElementById('editSiswaEmail').value = @json((string) old('email', ''));
                toggleModal('modalEditSiswa');
            }
        @endif
    });
</script>
@endsection