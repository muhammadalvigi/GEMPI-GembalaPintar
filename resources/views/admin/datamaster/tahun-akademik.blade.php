@extends('layouts.admin')

@section('title', 'Manajemen Tahun Akademik')

@push('styles')
<style>
    @keyframes fadeInUp {
        0% { opacity: 0; transform: translateY(15px); }
        100% { opacity: 1; transform: translateY(0); }
    }
    .animate-fade-in-up {
        opacity: 0;
        animation: fadeInUp 0.5s ease-out forwards;
    }
</style>
@endpush

@section('content')
@php
    $daftarTahun = $tahunAkademik ?? ($tahunList ?? collect());
    $sumberSalin = $tahunGanjilAsal ?? null;
    $labelSumberSalin = $sumberSalin
        ? 'TA ' . $sumberSalin->nama_tahun . ' Semester ' . $sumberSalin->semester
        : 'TA ' . ($taAktif->nama_tahun ?? '-') . ' Semester Ganjil';
    $labelTargetAktif = isset($taAktif) && $taAktif
        ? 'TA ' . $taAktif->nama_tahun . ' Semester ' . $taAktif->semester
        : 'periode aktif';

    $bukaModalTambahAwal = $errors->any() && old('form_source') === 'tambah_ta';
    $bukaModalEditAwal   = $errors->any() && old('form_source') === 'edit_ta' && old('editing_ta_id');

    $editInit = [
        'id'                  => $bukaModalEditAwal ? (string) old('editing_ta_id') : '',
        'nama_tahun'          => $bukaModalEditAwal ? (string) old('nama_tahun', '') : '',
        'semester'            => $bukaModalEditAwal ? (string) old('semester', 'Ganjil') : 'Ganjil',
        'is_active'           => $bukaModalEditAwal ? (old('is_active') === '1') : false,
        'is_currently_active' => $bukaModalEditAwal ? (old('is_currently_active') === '1') : false,
    ];
@endphp

<div class="max-w-7xl mx-auto space-y-6 animate-fade-in-up"
    x-data="{
        modalTambah: {{ $bukaModalTambahAwal ? 'true' : 'false' }},
        modalEdit: {{ $bukaModalEditAwal ? 'true' : 'false' }},
        modalHapus: false,
        modalCopyGanjil: false,
        editData: {{ \Illuminate\Support\Js::from($editInit) }},
        deleteAction: '',
        deleteLabel: '',
        openEdit(item) {
            const aktif = item.is_active === true || item.is_active === 1 || item.is_active === '1';
            this.editData = {
                id: item.id,
                nama_tahun: item.nama_tahun,
                semester: item.semester,
                is_active: aktif,
                is_currently_active: aktif
            };
            this.modalEdit = true;
        },
        openDelete(url, label) {
            this.deleteAction = url;
            this.deleteLabel = label;
            this.modalHapus = true;
        }
    }"
    @keydown.escape.window="modalTambah = false; modalEdit = false; modalHapus = false; modalCopyGanjil = false;">

    {{-- Alert Notifikasi --}}
    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-extrabold flex items-center justify-between gap-3 shadow-sm">
            <div class="flex items-center gap-2.5">
                <i class="fas fa-check-circle text-emerald-500 text-base"></i>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 cursor-pointer">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-extrabold flex items-center justify-between gap-3 shadow-sm">
            <div class="flex items-center gap-2.5">
                <i class="fas fa-exclamation-circle text-rose-500 text-base"></i>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700 cursor-pointer">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold shadow-sm space-y-1">
            @foreach($errors->all() as $error)
                <p><i class="fas fa-exclamation-triangle mr-1.5"></i> {{ $error }}</p>
            @endforeach
        </div>
    @endif

    {{-- Banner Header --}}
    <div class="relative bg-gradient-to-r from-blue-600 via-blue-500 to-indigo-600 rounded-[2.25rem] p-7 lg:p-9 shadow-xl shadow-blue-600/20 overflow-hidden">
        <div class="absolute top-0 right-0 -mr-12 -mt-12 w-72 h-72 bg-white/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-10 left-12 w-44 h-44 bg-indigo-300/20 rounded-full blur-2xl pointer-events-none"></div>
        <i class="fas fa-calendar-alt absolute -right-4 -bottom-6 text-9xl text-white opacity-10 transform -rotate-12 pointer-events-none"></i>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-3">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/20 text-white text-[10px] font-black uppercase tracking-widest backdrop-blur-md border border-white/25">
                        <i class="fas fa-database"></i> Data Master Akademik
                    </span>
                    @if(isset($taAktif) && $taAktif)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-400/25 text-white text-[10px] font-black uppercase tracking-widest backdrop-blur-md border border-white/25">
                            <span class="w-2 h-2 rounded-full bg-emerald-300 animate-ping"></span>
                            Aktif: TA {{ $taAktif->nama_tahun }} ({{ $taAktif->semester }})
                        </span>
                    @endif
                </div>

                <h1 class="text-2xl sm:text-3xl font-black text-white tracking-tight drop-shadow-sm">
                    Tahun Akademik &amp; Semester
                </h1>
                <p class="text-blue-50 text-xs sm:text-sm font-medium max-w-2xl opacity-95 leading-relaxed mt-2">
                    Atur tahun pelajaran dan semester aktif yang tersinkronisasi otomatis ke seluruh dasbor, jadwal mengajar, presensi, dan penilaian Portal Guru maupun Orang Tua.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3 shrink-0">
                @if(!empty($canCopyFromGanjil) && $canCopyFromGanjil)
                    <button type="button" @click="modalCopyGanjil = true"
                            class="px-5 py-3 rounded-2xl bg-amber-400 hover:bg-amber-300 text-slate-900 font-black text-xs uppercase tracking-wider shadow-lg transition-all hover:-translate-y-0.5 flex items-center gap-2 cursor-pointer">
                        <i class="fas fa-copy"></i> Salin Jadwal Sebelumnya
                    </button>
                @endif

                <button type="button" @click="modalTambah = true"
                        class="px-5 py-3 rounded-2xl bg-white hover:bg-blue-50 text-blue-700 font-black text-xs uppercase tracking-wider shadow-lg transition-all hover:-translate-y-0.5 flex items-center gap-2 cursor-pointer">
                    <i class="fas fa-plus-circle"></i> Tambah Tahun Akademik
                </button>
            </div>
        </div>
    </div>

    {{-- Banner Info Salin Data Jadwal (Jika Tersedia) --}}
    @if(!empty($canCopyFromGanjil) && $canCopyFromGanjil)
        <div class="bg-amber-50 border border-amber-200 rounded-3xl p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm">
            <div class="flex items-start gap-3.5">
                <div class="w-11 h-11 rounded-2xl bg-amber-100 text-amber-600 flex items-center justify-center text-lg shrink-0 border border-amber-200">
                    <i class="fas fa-clone"></i>
                </div>
                <div>
                    <h3 class="font-black text-amber-900 text-sm">
                        Sinkronisasi Jadwal Tersedia ({{ $labelTargetAktif }})
                    </h3>
                    <p class="text-xs text-amber-800/90 mt-0.5 leading-relaxed">
                        Jadwal pada <strong>{{ $labelTargetAktif }}</strong> saat ini masih kosong. Anda dapat menyalin seluruh struktur jadwal pelajaran dari <strong>{{ $labelSumberSalin }}</strong> secara otomatis tanpa input ulang.
                    </p>
                </div>
            </div>
            <button type="button" @click="modalCopyGanjil = true"
                    class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-black text-xs shrink-0 shadow-sm transition-colors cursor-pointer">
                <i class="fas fa-magic mr-1"></i> Proses Salin Sekarang
            </button>
        </div>
    @endif

    {{-- Tabel Daftar Tahun Akademik --}}
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/60 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-blue-600 text-white flex items-center justify-center text-xs shadow-sm">
                    <i class="fas fa-list-ol"></i>
                </div>
                <div>
                    <h2 class="text-sm font-black text-slate-800">Daftar Periode Tahun Akademik</h2>
                    <p class="text-[11px] text-slate-400 font-medium">Hanya satu periode semester yang dapat berstatus aktif pada satu waktu</p>
                </div>
            </div>
            <span class="px-3 py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-100 text-[11px] font-black">
                Total: {{ count($daftarTahun) }} Periode
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-white border-b border-slate-200/80 text-[10px] font-black uppercase tracking-wider text-slate-400">
                        <th class="px-6 py-4 text-center w-14">No</th>
                        <th class="px-6 py-4">Tahun Pelajaran</th>
                        <th class="px-6 py-4 text-center">Semester</th>
                        <th class="px-6 py-4 text-center">Status Sistem</th>
                        <th class="px-6 py-4 text-right">Aksi Manajemen</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($daftarTahun as $index => $ta)
                        @php
                            $isAktif = (bool) ($ta->is_active ?? false);
                            $updatedLabel = '-';
                            if (!empty($ta->updated_at)) {
                                try {
                                    $updatedLabel = \Carbon\Carbon::parse($ta->updated_at)->translatedFormat('d M Y H:i');
                                } catch (\Throwable $e) {
                                    $updatedLabel = '-';
                                }
                            }
                        @endphp
                        <tr class="hover:bg-blue-50/30 transition-colors {{ $isAktif ? 'bg-emerald-50/20' : '' }}">
                            <td class="px-6 py-4 text-center font-extrabold text-slate-400">
                                {{ $index + 1 }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl {{ $isAktif ? 'bg-emerald-100 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-500 border-slate-200' }} border flex items-center justify-center font-black text-xs shrink-0">
                                        <i class="fas fa-calendar-check"></i>
                                    </div>
                                    <div>
                                        <p class="font-black text-slate-800 text-sm">{{ $ta->nama_tahun }}</p>
                                        <p class="text-[10px] text-slate-400 font-medium">
                                            Terakhir diperbarui: {{ $updatedLabel }}
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-center">
                                @if(mb_strtolower(trim((string) $ta->semester)) === 'ganjil')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 text-[10px] font-black uppercase tracking-wider">
                                        <i class="fas fa-sun text-indigo-500"></i> Ganjil
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-sky-50 text-sky-700 border border-sky-200 text-[10px] font-black uppercase tracking-wider">
                                        <i class="fas fa-cloud-sun text-sky-500"></i> Genap
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center">
                                @if($isAktif)
                                    <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-emerald-500 text-white text-[10px] font-black uppercase tracking-wider shadow-sm">
                                        <i class="fas fa-check-circle"></i> Aktif Digunakan
                                    </span>
                                @else
                                    <form action="{{ route('admin.tahun-akademik.aktifkan', $ta->id) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-slate-100 hover:bg-emerald-50 text-slate-600 hover:text-emerald-700 border border-slate-200 hover:border-emerald-300 text-[10px] font-extrabold uppercase tracking-wider transition-all cursor-pointer"
                                                title="Jadikan tahun akademik & semester aktif">
                                            <i class="fas fa-power-off"></i> Aktifkan
                                        </button>
                                    </form>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <button type="button"
                                            @click="openEdit({{ \Illuminate\Support\Js::from($ta) }})"
                                            class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white flex items-center justify-center transition-colors shadow-2xs cursor-pointer"
                                            title="Edit Tahun Akademik">
                                        <i class="fas fa-edit text-xs"></i>
                                    </button>

                                    @if(!$isAktif)
                                        <button type="button"
                                                @click="openDelete({{ \Illuminate\Support\Js::from(route('admin.tahun-akademik.destroy', $ta->id)) }}, {{ \Illuminate\Support\Js::from('TA ' . $ta->nama_tahun . ' (' . $ta->semester . ')') }})"
                                                class="w-9 h-9 rounded-xl bg-rose-50 text-rose-500 hover:bg-rose-500 hover:text-white flex items-center justify-center transition-colors shadow-2xs cursor-pointer"
                                                title="Hapus Tahun Akademik">
                                            <i class="fas fa-trash-alt text-xs"></i>
                                        </button>
                                    @else
                                        <span class="w-9 h-9 rounded-xl bg-slate-50 text-slate-300 flex items-center justify-center cursor-not-allowed" title="Periode aktif tidak dapat dihapus">
                                            <i class="fas fa-lock text-xs"></i>
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-16 text-center text-slate-400">
                                <div class="w-16 h-16 rounded-2xl bg-blue-50 text-blue-500 flex items-center justify-center text-2xl mx-auto mb-3">
                                    <i class="fas fa-calendar-times"></i>
                                </div>
                                <p class="font-black text-base text-slate-700">Belum Ada Data Tahun Akademik</p>
                                <p class="text-xs text-slate-500 mt-1">Klik tombol <strong>Tambah Tahun Akademik</strong> di atas untuk membuat periode semester baru.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ========================================================= --}}
    {{-- MODAL TAMBAH TAHUN AKADEMIK                               --}}
    {{-- ========================================================= --}}
    <template x-teleport="body">
        <div x-show="modalTambah" style="display: none;" class="fixed inset-0 z-[999] flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="modalTambah = false"></div>

            <div class="bg-white rounded-3xl shadow-2xl w-full max-w-md relative z-10 overflow-hidden">
                <div class="px-6 py-4 bg-gradient-to-r from-blue-600 to-indigo-600 text-white flex items-center justify-between">
                    <h3 class="text-sm font-black flex items-center gap-2">
                        <i class="fas fa-plus-circle"></i> Tambah Tahun Akademik Baru
                    </h3>
                    <button type="button" @click="modalTambah = false" class="w-8 h-8 rounded-full bg-white/15 hover:bg-rose-500 text-white flex items-center justify-center cursor-pointer">
                        <i class="fas fa-times text-xs"></i>
                    </button>
                </div>

                <form action="{{ route('admin.tahun-akademik.store') }}" method="POST" class="p-6 space-y-4">
                    @csrf
                    <input type="hidden" name="form_source" value="tambah_ta">

                    <div>
                        <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1.5">Tahun Pelajaran <span class="text-rose-500">*</span></label>
                        <input type="text" name="nama_tahun" value="{{ old('form_source') === 'tambah_ta' ? old('nama_tahun') : '' }}" placeholder="Contoh: 2026/2027" required
                               class="w-full px-4 py-3 rounded-2xl border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 outline-none text-sm font-bold text-slate-800">
                    </div>

                    <div>
                        <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1.5">Semester <span class="text-rose-500">*</span></label>
                        <select name="semester" required
                                class="w-full px-4 py-3 rounded-2xl border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 outline-none text-sm font-bold text-slate-800">
                            <option value="Ganjil" {{ old('form_source') === 'tambah_ta' && old('semester') === 'Ganjil' ? 'selected' : '' }}>Ganjil</option>
                            <option value="Genap" {{ old('form_source') === 'tambah_ta' && old('semester') === 'Genap' ? 'selected' : '' }}>Genap</option>
                        </select>
                    </div>

                    <label class="flex items-center gap-3 p-3.5 rounded-2xl bg-slate-50 border border-slate-200 cursor-pointer">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" {{ old('form_source') === 'tambah_ta' && old('is_active') === '1' ? 'checked' : '' }} class="w-4 h-4 rounded text-blue-600 focus:ring-blue-500">
                        <div>
                            <p class="text-xs font-black text-slate-800">Langsung Aktifkan Periode Ini</p>
                            <p class="text-[10px] text-slate-500">Otomatis menonaktifkan tahun akademik sebelumnya.</p>
                        </div>
                    </label>

                    <div class="pt-3 border-t border-slate-100 flex justify-end gap-2.5">
                        <button type="button" @click="modalTambah = false" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold cursor-pointer">Batal</button>
                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-black shadow-md cursor-pointer">
                            <i class="fas fa-save mr-1"></i> Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    {{-- ========================================================= --}}
    {{-- MODAL EDIT TAHUN AKADEMIK                                 --}}
    {{-- ========================================================= --}}
    <template x-teleport="body">
        <div x-show="modalEdit" style="display: none;" class="fixed inset-0 z-[999] flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="modalEdit = false"></div>

            <div class="bg-white rounded-3xl shadow-2xl w-full max-w-md relative z-10 overflow-hidden">
                <div class="px-6 py-4 bg-slate-800 text-white flex items-center justify-between">
                    <h3 class="text-sm font-black flex items-center gap-2">
                        <i class="fas fa-edit text-amber-400"></i> Edit Tahun Akademik
                    </h3>
                    <button type="button" @click="modalEdit = false" class="w-8 h-8 rounded-full bg-white/15 hover:bg-rose-500 text-white flex items-center justify-center cursor-pointer">
                        <i class="fas fa-times text-xs"></i>
                    </button>
                </div>

                <form :action="'{{ url('admin/tahun-akademik') }}/' + editData.id" method="POST" class="p-6 space-y-4">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="form_source" value="edit_ta">
                    <input type="hidden" name="editing_ta_id" :value="editData.id">
                    <input type="hidden" name="is_currently_active" :value="editData.is_currently_active ? '1' : '0'">

                    <div>
                        <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1.5">Tahun Pelajaran <span class="text-rose-500">*</span></label>
                        <input type="text" name="nama_tahun" x-model="editData.nama_tahun" required
                               class="w-full px-4 py-3 rounded-2xl border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 outline-none text-sm font-bold text-slate-800">
                    </div>

                    <div>
                        <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1.5">Semester <span class="text-rose-500">*</span></label>
                        <select name="semester" x-model="editData.semester" required
                                class="w-full px-4 py-3 rounded-2xl border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 outline-none text-sm font-bold text-slate-800">
                            <option value="Ganjil">Ganjil</option>
                            <option value="Genap">Genap</option>
                        </select>
                    </div>

                    <label class="flex items-center gap-3 p-3.5 rounded-2xl bg-slate-50 border border-slate-200 cursor-pointer">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" x-model="editData.is_active" class="w-4 h-4 rounded text-blue-600 focus:ring-blue-500">
                        <div>
                            <p class="text-xs font-black text-slate-800">Status Aktif</p>
                            <p class="text-[10px] text-slate-500" x-text="editData.is_currently_active ? 'Periode aktif tidak dapat dinonaktifkan langsung; aktifkan periode lain terlebih dahulu.' : 'Centang untuk menjadikan periode ini aktif.'"></p>
                        </div>
                    </label>

                    <div class="pt-3 border-t border-slate-100 flex justify-end gap-2.5">
                        <button type="button" @click="modalEdit = false" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold cursor-pointer">Batal</button>
                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-black shadow-md cursor-pointer">
                            <i class="fas fa-save mr-1"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    {{-- ========================================================= --}}
    {{-- MODAL KONFIRMASI SALIN JADWAL SEBELUMNYA                  --}}
    {{-- ========================================================= --}}
    <template x-teleport="body">
        <div x-show="modalCopyGanjil" style="display: none;" class="fixed inset-0 z-[999] flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="modalCopyGanjil = false"></div>

            <div class="bg-white rounded-3xl shadow-2xl w-full max-w-md relative z-10 p-7 text-center">
                <div class="w-16 h-16 bg-amber-50 text-amber-500 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl border-4 border-amber-100">
                    <i class="fas fa-copy"></i>
                </div>
                <h3 class="text-lg font-black text-slate-800 mb-2">Salin Jadwal Pelajaran?</h3>
                <p class="text-xs text-slate-500 leading-relaxed mb-6">
                    Sistem akan menyalin seluruh jadwal pelajaran dari <strong>{{ $labelSumberSalin }}</strong> ke <strong>{{ $labelTargetAktif }}</strong> tanpa menduplikasi nilai atau absensi semester lalu.
                </p>

                <div class="flex items-center gap-3">
                    <button type="button" @click="modalCopyGanjil = false" class="flex-1 py-3 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold text-xs cursor-pointer">
                        Batal
                    </button>
                    <form action="{{ route('admin.tahun-akademik.copy-ganjil') }}" method="POST" class="flex-1">
                        @csrf
                        <button type="submit" class="w-full py-3 rounded-2xl bg-amber-500 hover:bg-amber-600 text-white font-black text-xs shadow-lg shadow-amber-500/30 cursor-pointer">
                            Ya, Salin Jadwal
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </template>

    {{-- ========================================================= --}}
    {{-- MODAL KONFIRMASI HAPUS                                    --}}
    {{-- ========================================================= --}}
    <template x-teleport="body">
        <div x-show="modalHapus" style="display: none;" class="fixed inset-0 z-[999] flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="modalHapus = false"></div>

            <div class="bg-white rounded-3xl shadow-2xl w-full max-w-sm relative z-10 p-7 text-center">
                <div class="w-16 h-16 bg-rose-50 text-rose-500 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl border-4 border-rose-100">
                    <i class="fas fa-trash-alt"></i>
                </div>
                <h3 class="text-lg font-black text-slate-800 mb-2">Hapus Tahun Akademik?</h3>
                <p class="text-xs text-slate-500 leading-relaxed mb-6">
                    Anda yakin ingin menghapus <strong x-text="deleteLabel" class="text-slate-700"></strong>? Data yang dihapus tidak dapat dikembalikan.
                </p>

                <div class="flex items-center gap-3">
                    <button type="button" @click="modalHapus = false" class="flex-1 py-3 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold text-xs cursor-pointer">
                        Batal
                    </button>
                    <form :action="deleteAction" method="POST" class="flex-1">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full py-3 rounded-2xl bg-rose-500 hover:bg-rose-600 text-white font-black text-xs shadow-lg shadow-rose-500/30 cursor-pointer">
                            Ya, Hapus
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </template>
</div>
@endsection