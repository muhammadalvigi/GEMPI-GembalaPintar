@extends('layouts.ortu')

@section('title', 'Jadwal Pelajaran')

@section('content')
<style>
    @keyframes fadeInUp {
        0% { opacity: 0; transform: translateY(18px); }
        100% { opacity: 1; transform: translateY(0); }
    }
    .animate-fade-in-up {
        opacity: 0;
        animation: fadeInUp 0.55s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    .card-hover-timbul {
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    .card-hover-timbul:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 30px -8px rgba(15, 23, 42, 0.12);
    }

    .hide-scrollbar::-webkit-scrollbar { display: none; }
    .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

    /* Styling Tampilan Pratinjau Dokumen Word (.docx) */
    .docx-preview-content h1 { font-size: 1.5rem; font-weight: 800; margin-bottom: 0.75rem; color: #0f172a; }
    .docx-preview-content h2 { font-size: 1.25rem; font-weight: 700; margin-top: 1.25rem; margin-bottom: 0.5rem; color: #1e293b; }
    .docx-preview-content h3 { font-size: 1.1rem; font-weight: 700; margin-top: 1rem; margin-bottom: 0.4rem; color: #334155; }
    .docx-preview-content p { margin-bottom: 0.75rem; line-height: 1.75; font-size: 0.95rem; color: #1e293b; }
    .docx-preview-content ul { list-style-type: disc; padding-left: 1.5rem; margin-bottom: 0.75rem; }
    .docx-preview-content ol { list-style-type: decimal; padding-left: 1.5rem; margin-bottom: 0.75rem; }
    .docx-preview-content li { margin-bottom: 0.35rem; font-size: 0.95rem; }
    .docx-preview-content table { width: 100%; border-collapse: collapse; margin: 1rem 0; font-size: 0.85rem; }
    .docx-preview-content th, .docx-preview-content td { border: 1px solid #cbd5e1; padding: 0.5rem 0.75rem; text-align: left; }
    .docx-preview-content th { background-color: #f8fafc; font-weight: 700; }
    .docx-preview-content img { max-width: 100%; height: auto; border-radius: 0.5rem; margin: 0.75rem 0; }

    /* Styling Tampilan Pratinjau Excel (.xlsx/.csv) */
    .excel-preview-table table { width: 100%; border-collapse: collapse; font-size: 0.8rem; }
    .excel-preview-table td, .excel-preview-table th { border: 1px solid #e2e8f0; padding: 0.45rem 0.7rem; white-space: nowrap; }
    .excel-preview-table tr:first-child td { background-color: #f8fafc; font-weight: 800; color: #1e293b; }
</style>

    @php
        $user = auth()->user();
        $namaSiswa = $user->name ?? 'Siswa';
        $kelasSiswa = $user->kelas ?? '6A';

        \Carbon\Carbon::setLocale('id');
        $mappingHari = [
            'Monday'    => 'Senin',
            'Tuesday'   => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday'  => 'Kamis',
            'Friday'    => 'Jumat',
            'Saturday'  => 'Sabtu',
            'Sunday'    => 'Minggu'
        ];
        $hariIni = $mappingHari[date('l')] ?? 'Senin';
        $jamSekarang = date('H:i:s');

        if (!isset($jadwals)) {
            $jadwals = \App\Models\Jadwal::with(['kelas', 'guru'])
                ->whereHas('kelas', function ($q) use ($kelasSiswa) {
                    $q->where('nama_kelas', 'like', '%' . trim($kelasSiswa) . '%');
                })
                ->orderByRaw("CASE hari WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 WHEN 'Sabtu' THEN 6 WHEN 'Minggu' THEN 7 ELSE 8 END")
                ->orderBy('jam_mulai', 'asc')
                ->get();
        }

        $waliKelasUser = \App\Models\User::where('role', 'guru')
            ->where('wali_kelas', 'like', '%' . trim($kelasSiswa) . '%')
            ->first();
        $namaWaliKelas = $waliKelasUser->name 
            ?? ($jadwals->first()->guru->name ?? 'Tim Pengajar SD Gembala Baik 1');

        $riwayatPengumpulan = collect();
        if (class_exists(\App\Models\PengumpulanTugas::class) && \Illuminate\Support\Facades\Schema::hasTable('pengumpulan_tugas')) {
            $riwayatPengumpulan = \App\Models\PengumpulanTugas::where('user_id', $user->id)
                ->latest()
                ->get();
        }

        $daftarHari = ['Semua', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $hariTersediaJson = $jadwals->pluck('hari')
            ->map(fn($h) => strtolower(trim($h)))
            ->values()
            ->toJson();

        $warnaKartu = [
            'from-blue-600 to-indigo-700',
            'from-emerald-600 to-teal-700',
            'from-amber-500 to-orange-600',
            'from-purple-600 to-pink-600',
        ];
    @endphp

<div class="max-w-7xl mx-auto space-y-6" x-data='{"selectedHari": "Semua", "daftarHariAda": {!! $hariTersediaJson !!}, "activeModalJadwal": null}'>

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-5 py-4 rounded-2xl shadow-sm flex items-center justify-between gap-3 animate-fade-in-up">
            <div class="flex items-center gap-3 text-xs font-extrabold">
                <span class="w-8 h-8 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0">
                    <i class="fas fa-check"></i>
                </span>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    @if($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-5 py-4 rounded-2xl shadow-sm text-xs font-bold space-y-1">
            @foreach($errors->all() as $err)
                <p><i class="fas fa-exclamation-circle mr-1.5"></i> {{ $err }}</p>
            @endforeach
        </div>
    @endif

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 animate-fade-in-up" style="animation-delay: 50ms;">
        <div>
            <h1 class="text-2xl lg:text-3xl font-black text-slate-800 tracking-tight">Jadwal Pelajaran Anak</h1>
            <p class="text-sm text-slate-500 font-medium mt-1">
                Jadwal Kelas <strong class="text-amber-600">{{ $kelasSiswa }}</strong> untuk <strong class="text-slate-700">{{ $namaSiswa }}</strong>. Klik kartu jadwal untuk membaca materi & mengumpulkan tugas.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <div class="bg-white border border-slate-200/80 px-4 py-2.5 rounded-2xl shadow-sm flex items-center gap-2.5 text-xs">
                <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                    <i class="fas fa-chalkboard-teacher"></i>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Wali Kelas {{ $kelasSiswa }}</p>
                    <p class="font-extrabold text-slate-700">{{ $namaWaliKelas }}</p>
                </div>
            </div>

            <div class="bg-amber-50 border border-amber-200 px-4 py-2.5 rounded-2xl shadow-sm flex items-center gap-2 text-xs font-extrabold text-amber-700">
                <i class="fas fa-calendar-day text-amber-500"></i>
                <span>{{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}</span>
            </div>
        </div>
    </div>

    <div class="bg-white p-2 rounded-2xl border border-slate-100 shadow-sm flex items-center gap-1.5 overflow-x-auto animate-fade-in-up" style="animation-delay: 120ms;">
        @foreach($daftarHari as $hari)
            @php
                $jumlahPerHari = $hari === 'Semua' 
                    ? $jadwals->count() 
                    : $jadwals->filter(fn($item) => stripos($item->hari, $hari) !== false)->count();
            @endphp
            <button type="button"
                @click="selectedHari = '{{ $hari }}'"
                :class="selectedHari === '{{ $hari }}' 
                    ? 'bg-amber-500 text-white shadow-md shadow-amber-500/25' 
                    : 'text-slate-600 hover:bg-amber-50 hover:text-amber-600'"
                class="px-5 py-2.5 rounded-xl font-extrabold text-xs transition-all duration-200 whitespace-nowrap flex items-center gap-2 shrink-0 cursor-pointer">
                <span>{{ $hari }}</span>
                <span :class="selectedHari === '{{ $hari }}' ? 'bg-white/25 text-white' : 'bg-slate-100 text-slate-500'"
                      class="px-2 py-0.5 rounded-full text-[10px] font-black">
                    {{ $jumlahPerHari }}
                </span>
            </button>
        @endforeach
    </div>

    @if($jadwals->count() > 0)
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 animate-fade-in-up" style="animation-delay: 180ms;">
            @foreach($jadwals as $index => $j)
                @php
                    $gradasi = $warnaKartu[$index % count($warnaKartu)];
                    $namaMapel = isset($j->mata_pelajaran) && $j->mata_pelajaran 
                        ? $j->mata_pelajaran 
                        : (\App\Models\MataPelajaran::find($j->mapel_id)->nama_mapel ?? 'Mata Pelajaran');
                    $namaGuru = $j->guru->name ?? 'Belum Ditentukan';
                    $namaKelasCard = $j->kelas->nama_kelas ?? $kelasSiswa;

                    $materiJadwal = class_exists(\App\Models\Materi::class) 
                        ? \App\Models\Materi::where('jadwal_id', $j->id)->latest()->get() 
                        : collect();
                    $tugasJadwal = class_exists(\App\Models\Tugas::class) 
                        ? \App\Models\Tugas::where('jadwal_id', $j->id)->latest()->get() 
                        : collect();

                    $isHariIni = stripos($j->hari, $hariIni) !== false;
                    $isBerlangsung = $isHariIni && ($jamSekarang >= $j->jam_mulai && $jamSekarang <= $j->jam_selesai);
                @endphp

                <div x-show="selectedHari === 'Semua' || '{{ strtolower(trim($j->hari)) }}'.includes(selectedHari.toLowerCase())"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 translate-y-2"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="rounded-3xl shadow-md overflow-hidden border border-slate-100 bg-white flex flex-col justify-between card-hover-timbul">
                    
                    <div class="bg-gradient-to-r {{ $gradasi }} p-5 text-white flex justify-between items-start gap-3 relative overflow-hidden">
                        <i class="fas fa-book-open absolute -right-2 -bottom-3 text-6xl text-white/10 pointer-events-none"></i>
                        <div class="relative z-10">
                            <h3 class="font-black text-base tracking-wide uppercase leading-snug">{{ $namaMapel }}</h3>
                            <p class="text-[11px] text-white/80 font-semibold mt-0.5">Ruang Kelas {{ $namaKelasCard }}</p>
                        </div>
                        <span class="relative z-10 bg-white/20 backdrop-blur-sm text-white text-[10px] font-black px-3 py-1 rounded-lg uppercase tracking-wider shrink-0 border border-white/20">
                            {{ $j->hari }}
                        </span>
                    </div>

                    <div class="p-5 space-y-3 text-xs bg-white flex-1 flex flex-col justify-between">
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between text-slate-600">
                                <span class="font-bold text-slate-400 flex items-center gap-1.5">
                                    <i class="far fa-clock text-amber-500 w-4 text-center"></i> Jam:
                                </span>
                                <span class="font-mono font-extrabold text-slate-800">
                                    {{ date('H:i', strtotime($j->jam_mulai)) }} - {{ date('H:i', strtotime($j->jam_selesai)) }} WIB
                                </span>
                            </div>

                            <div class="flex items-center justify-between text-slate-600 gap-2">
                                <span class="font-bold text-slate-400 flex items-center gap-1.5 shrink-0">
                                    <i class="far fa-user text-blue-500 w-4 text-center"></i> Pengajar:
                                </span>
                                <span class="font-extrabold text-slate-800 text-right truncate" title="{{ $namaGuru }}">
                                    {{ $namaGuru }}
                                </span>
                            </div>

                            <div class="flex items-center justify-between pt-1">
                                <span class="font-bold text-slate-400 flex items-center gap-1.5">
                                    <i class="fas fa-folder-open text-emerald-500 w-4 text-center"></i> Modul Guru:
                                </span>
                                <div class="flex items-center gap-1.5">
                                    <span class="px-2.5 py-0.5 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200/70 text-[10px] font-black">
                                        {{ $materiJadwal->count() }} Materi
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-lg bg-amber-50 text-amber-700 border border-amber-200/70 text-[10px] font-black">
                                        {{ $tugasJadwal->count() }} Tugas
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="pt-3 mt-2 border-t border-slate-100 space-y-3">
                            <div class="flex justify-between items-center">
                                <span class="text-[11px] font-bold text-slate-400">
                                    Kelas: <strong class="text-slate-700">{{ $namaKelasCard }}</strong>
                                </span>

                                @if($isBerlangsung)
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-100 text-amber-700 text-[10px] font-black uppercase tracking-wider animate-pulse">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Sedang Berlangsung
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-emerald-50 text-emerald-600 text-[10px] font-black uppercase tracking-wider">
                                        Aktif
                                    </span>
                                @endif
                            </div>

                            <button type="button"
                                @click="activeModalJadwal = {{ $j->id }}"
                                class="w-full py-2.5 px-4 rounded-xl bg-amber-50 hover:bg-amber-500 text-amber-700 hover:text-white border border-amber-200 hover:border-amber-500 font-extrabold text-xs transition-all duration-200 flex items-center justify-center gap-2 shadow-sm cursor-pointer">
                                <i class="fas fa-book-reader"></i>
                                <span>Akses Materi & Tugas</span>
                                @if(($materiJadwal->count() + $tugasJadwal->count()) > 0)
                                    <span class="px-1.5 py-0.2 rounded-full bg-amber-500 text-white text-[10px] font-black">
                                        {{ $materiJadwal->count() + $tugasJadwal->count() }}
                                    </span>
                                @endif
                            </button>
                        </div>
                    </div>

                    <!-- ===================================================== -->
                    <!-- MODAL DETAIL MATERI & TUGAS PER JADWAL                -->
                    <!-- ===================================================== -->
                    <template x-teleport="body">
                        <div x-show="activeModalJadwal === {{ $j->id }}" 
                             style="display: none;" 
                             class="fixed inset-0 z-[999] flex items-center justify-center p-4 text-left">
                            
                            <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" 
                                 @click="activeModalJadwal = null"
                                 x-transition.opacity></div>

                            <div class="bg-white rounded-3xl shadow-2xl w-full max-w-3xl relative z-10 overflow-hidden flex flex-col max-h-[90vh]"
                                 x-transition.scale.origin.center>
                                
                                <div class="bg-gradient-to-r {{ $gradasi }} p-6 text-white flex items-start justify-between gap-4 shrink-0 relative overflow-hidden">
                                    <i class="fas fa-graduation-cap absolute -right-4 -bottom-6 text-8xl text-white/10 pointer-events-none"></i>
                                    <div class="relative z-10">
                                        <div class="flex flex-wrap items-center gap-2 mb-2">
                                            <span class="px-2.5 py-0.5 rounded-lg bg-white/20 text-[10px] font-black uppercase tracking-wider border border-white/20">
                                                {{ $j->hari }} • {{ date('H:i', strtotime($j->jam_mulai)) }} - {{ date('H:i', strtotime($j->jam_selesai)) }} WIB
                                            </span>
                                            <span class="px-2.5 py-0.5 rounded-lg bg-white/20 text-[10px] font-black uppercase tracking-wider border border-white/20">
                                                Kelas {{ $namaKelasCard }}
                                            </span>
                                        </div>
                                        <h3 class="text-xl font-black uppercase tracking-tight">{{ $namaMapel }}</h3>
                                        <p class="text-xs text-white/90 font-semibold mt-1 flex items-center gap-1.5">
                                            <i class="fas fa-chalkboard-teacher"></i> Pengajar: {{ $namaGuru }}
                                        </p>
                                    </div>

                                    <button type="button" @click="activeModalJadwal = null" class="relative z-10 w-9 h-9 rounded-full bg-white/20 hover:bg-white/30 text-white flex items-center justify-center transition-colors shrink-0 cursor-pointer">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>

                                <div class="p-6 overflow-y-auto hide-scrollbar space-y-6 flex-1 bg-slate-50/50">
                                    
                                    <!-- BAGIAN 1: MATERI PEMBELAJARAN -->
                                    <div class="bg-white rounded-2xl border border-slate-100 p-5 shadow-sm space-y-4">
                                        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                                            <h4 class="font-black text-slate-800 text-sm flex items-center gap-2">
                                                <span class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                                                    <i class="fas fa-book"></i>
                                                </span>
                                                Materi Pembelajaran
                                            </h4>
                                            <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-100 text-[11px] font-black">
                                                {{ $materiJadwal->count() }} File Materi
                                            </span>
                                        </div>

                                        @if($materiJadwal->count() > 0)
                                            <div class="space-y-3">
                                                @foreach($materiJadwal as $materi)
                                                    @php
                                                        $ekstensiMateri = $materi->file_path ? strtolower(pathinfo($materi->file_path, PATHINFO_EXTENSION)) : '';
                                                        $judulTugasMateri = 'Tugas Materi - ' . $materi->judul;
                                                        $submisiMateri = $riwayatPengumpulan
                                                            ->where('jadwal_id', $j->id)
                                                            ->whereNull('tugas_id')
                                                            ->first(function ($item) use ($judulTugasMateri, $materi) {
                                                                return $item->judul_tugas === $judulTugasMateri
                                                                    || $item->judul_tugas === 'Tugas - ' . $materi->judul;
                                                            });
                                                    @endphp
                                                    <div class="p-4 rounded-2xl border border-slate-100 hover:border-emerald-200 bg-slate-50/70 space-y-3 transition-all">
                                                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                                            <div class="min-w-0 flex-1">
                                                                <div class="flex items-center gap-2 flex-wrap">
                                                                    <h5 class="font-extrabold text-slate-800 text-sm">{{ $materi->judul }}</h5>
                                                                    @if($ekstensiMateri)
                                                                        <span class="px-2 py-0.5 rounded-md bg-slate-200/80 text-slate-600 text-[9px] font-black uppercase">
                                                                            .{{ $ekstensiMateri }}
                                                                        </span>
                                                                    @endif
                                                                    @if($submisiMateri)
                                                                        <span class="px-2 py-0.5 rounded-md bg-blue-100 text-blue-700 text-[9px] font-black uppercase">
                                                                            <i class="fas fa-check-circle mr-0.5"></i> Sudah Dikumpulkan
                                                                        </span>
                                                                    @endif
                                                                </div>
                                                                <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                                                                    {{ $materi->deskripsi ?: 'Tidak ada catatan deskripsi tambahan.' }}
                                                                </p>
                                                                <p class="text-[10px] text-slate-400 font-bold mt-2">
                                                                    <i class="far fa-clock text-emerald-500 mr-1"></i> Diunggah: {{ $materi->created_at ? $materi->created_at->translatedFormat('d M Y, H:i') . ' WIB' : '-' }}
                                                                </p>
                                                            </div>

                                                            <!-- Susunan Tombol Dua Baris: Buka & Unduh di atas, Kumpulkan Tugas di bawah -->
                                                            <div class="flex flex-col items-stretch sm:items-end gap-2 shrink-0">
                                                                @if($materi->file_path)
                                                                    <div class="flex items-center gap-2">
                                                                        <button type="button"
                                                                            data-jenis="materi"
                                                                            data-id="{{ $materi->id }}"
                                                                            data-judul="{{ $materi->judul }}"
                                                                            data-ext="{{ $ekstensiMateri }}"
                                                                            onclick="openPreviewFromBtn(this)"
                                                                            class="px-3.5 py-2 rounded-xl bg-white hover:bg-blue-50 text-slate-700 hover:text-blue-700 border border-slate-200 hover:border-blue-200 text-xs font-extrabold transition-colors flex items-center justify-center gap-1.5 shadow-sm cursor-pointer">
                                                                            <i class="fas fa-eye text-blue-500"></i> Buka
                                                                        </button>
                                                                        <a href="{{ route('ortu.file.unduh', ['jenis' => 'materi', 'id' => $materi->id]) }}"
                                                                           class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold transition-colors flex items-center justify-center gap-1.5 shadow-sm">
                                                                            <i class="fas fa-download"></i> Unduh
                                                                        </a>
                                                                    </div>
                                                                @endif

                                                                <button type="button"
                                                                    data-jadwal-id="{{ $j->id }}"
                                                                    data-tugas-id=""
                                                                    data-mapel="{{ $namaMapel }}"
                                                                    data-judul="{{ $judulTugasMateri }}"
                                                                    onclick="openKumpulTugasModal(this)"
                                                                    class="w-full px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-extrabold transition-colors flex items-center justify-center gap-1.5 shadow-sm cursor-pointer">
                                                                    <i class="fas fa-camera"></i>
                                                                    <span>{{ $submisiMateri ? 'Kirim Ulang Tugas' : 'Kumpulkan Tugas' }}</span>
                                                                </button>
                                                            </div>
                                                        </div>

                                                        <!-- Status Pengumpulan & Nilai jika Siswa Sudah Mengumpulkan dari Materi -->
                                                        @if($submisiMateri)
                                                            <div class="p-3.5 rounded-xl bg-blue-50/70 border border-blue-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                                                <div class="space-y-1 text-xs">
                                                                    <p class="font-extrabold text-blue-900 flex items-center gap-1.5">
                                                                        <i class="fas fa-paperclip text-blue-600"></i>
                                                                        <span>File Terkirim: {{ $submisiMateri->nama_file_asli ?: 'Lampiran Tugas' }}</span>
                                                                    </p>
                                                                    @if($submisiMateri->catatan_siswa)
                                                                        <p class="text-[11px] text-slate-600">Catatan: "{{ $submisiMateri->catatan_siswa }}"</p>
                                                                    @endif
                                                                    <p class="text-[10px] text-slate-400 font-bold">
                                                                        Dikirim pada {{ $submisiMateri->updated_at ? $submisiMateri->updated_at->translatedFormat('d M Y, H:i') . ' WIB' : '-' }}
                                                                    </p>
                                                                </div>

                                                                <div class="flex items-center gap-2 shrink-0">
                                                                    <a href="{{ route('ortu.tugas.jawaban', $submisiMateri->id) }}" target="_blank"
                                                                       class="px-3 py-1.5 rounded-lg bg-white hover:bg-blue-100 text-blue-700 border border-blue-200 text-[11px] font-extrabold transition-colors">
                                                                        <i class="fas fa-image mr-1"></i> Lihat Kiriman
                                                                    </a>

                                                                    @if($submisiMateri->nilai !== null)
                                                                        <span class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-black shadow-sm">
                                                                            Nilai: {{ rtrim(rtrim(number_format($submisiMateri->nilai, 2), '0'), '.') }}
                                                                        </span>
                                                                    @else
                                                                        <span class="px-3 py-1.5 rounded-lg bg-amber-100 text-amber-800 text-[11px] font-extrabold">
                                                                            Menunggu Dinilai
                                                                        </span>
                                                                    @endif
                                                                </div>
                                                            </div>
                                                            @if($submisiMateri->catatan_guru)
                                                                <div class="px-3.5 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-[11px] text-emerald-800 font-semibold">
                                                                    <strong>Catatan Guru:</strong> {{ $submisiMateri->catatan_guru }}
                                                                </div>
                                                            @endif
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <div class="text-center py-8 text-slate-400 bg-slate-50 rounded-2xl border border-dashed border-slate-200">
                                                <i class="fas fa-folder-open text-2xl mb-1.5 text-slate-300 block"></i>
                                                <p class="text-xs font-bold text-slate-500">Belum ada materi yang diunggah oleh {{ $namaGuru }} pada jadwal ini.</p>
                                            </div>
                                        @endif
                                    </div>

                                    <!-- BAGIAN 2: PENUGASAN / PR DARI GURU -->
                                    <div class="bg-white rounded-2xl border border-slate-100 p-5 shadow-sm space-y-4">
                                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                                            <h4 class="font-black text-slate-800 text-sm flex items-center gap-2">
                                                <span class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                                                    <i class="fas fa-tasks"></i>
                                                </span>
                                                Tugas & PR Mata Pelajaran
                                            </h4>
                                            <span class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-700 border border-amber-100 text-[11px] font-black">
                                                {{ $tugasJadwal->count() }} Tugas
                                            </span>
                                        </div>

                                        @if($tugasJadwal->count() > 0)
                                            <div class="space-y-3">
                                                @foreach($tugasJadwal as $tugas)
                                                    @php
                                                        $ekstensiTugas = $tugas->file_tugas ? strtolower(pathinfo($tugas->file_tugas, PATHINFO_EXTENSION)) : '';
                                                        $judulTugasPR = 'Tugas PR - ' . $tugas->judul;
                                                        $lewatDeadline = $tugas->tenggat_waktu && now()->gt(\Carbon\Carbon::parse($tugas->tenggat_waktu)->endOfDay());
                                                        $submisi = $riwayatPengumpulan->firstWhere('tugas_id', $tugas->id);
                                                    @endphp
                                                    <div class="p-4 rounded-2xl border border-slate-100 hover:border-amber-200 bg-slate-50/70 space-y-3 transition-all">
                                                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                                            <div class="min-w-0 flex-1">
                                                                <div class="flex items-center gap-2 flex-wrap">
                                                                    <h5 class="font-extrabold text-slate-800 text-sm">{{ $tugas->judul }}</h5>
                                                                    @if($ekstensiTugas)
                                                                        <span class="px-2 py-0.5 rounded-md bg-slate-200/80 text-slate-600 text-[9px] font-black uppercase">
                                                                            .{{ $ekstensiTugas }}
                                                                        </span>
                                                                    @endif
                                                                    @if($lewatDeadline)
                                                                        <span class="px-2 py-0.5 rounded-md bg-rose-100 text-rose-700 text-[9px] font-black uppercase">Tenggat Lewat</span>
                                                                    @else
                                                                        <span class="px-2 py-0.5 rounded-md bg-emerald-100 text-emerald-700 text-[9px] font-black uppercase">Aktif</span>
                                                                    @endif

                                                                    @if($submisi)
                                                                        <span class="px-2 py-0.5 rounded-md bg-blue-100 text-blue-700 text-[9px] font-black uppercase">
                                                                            <i class="fas fa-check-circle mr-0.5"></i> Sudah Dikumpulkan
                                                                        </span>
                                                                    @endif
                                                                </div>
                                                                <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">
                                                                    {{ $tugas->deskripsi }}
                                                                </p>
                                                            </div>

                                                            <div class="flex flex-col items-stretch sm:items-end gap-2 shrink-0">
                                                                @if($tugas->file_tugas)
                                                                    <div class="flex items-center gap-2">
                                                                        <button type="button"
                                                                            data-jenis="tugas"
                                                                            data-id="{{ $tugas->id }}"
                                                                            data-judul="{{ $tugas->judul }}"
                                                                            data-ext="{{ $ekstensiTugas }}"
                                                                            onclick="openPreviewFromBtn(this)"
                                                                            class="px-3.5 py-2 rounded-xl bg-white hover:bg-blue-50 text-slate-700 hover:text-blue-700 border border-slate-200 hover:border-blue-200 text-xs font-extrabold transition-colors flex items-center justify-center gap-1.5 shadow-sm cursor-pointer">
                                                                            <i class="fas fa-eye text-blue-500"></i> Buka
                                                                        </button>
                                                                        <a href="{{ route('ortu.file.unduh', ['jenis' => 'tugas', 'id' => $tugas->id]) }}"
                                                                           class="px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-extrabold transition-colors flex items-center justify-center gap-1.5 shadow-sm">
                                                                            <i class="fas fa-download"></i> Unduh
                                                                        </a>
                                                                    </div>
                                                                @endif

                                                                <button type="button"
                                                                    data-jadwal-id="{{ $j->id }}"
                                                                    data-tugas-id="{{ $tugas->id }}"
                                                                    data-mapel="{{ $namaMapel }}"
                                                                    data-judul="{{ $judulTugasPR }}"
                                                                    onclick="openKumpulTugasModal(this)"
                                                                    class="w-full px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-extrabold transition-colors flex items-center justify-center gap-1.5 shadow-sm cursor-pointer">
                                                                    <i class="fas fa-camera"></i>
                                                                    <span>{{ $submisi ? 'Kirim Ulang Tugas' : 'Kumpulkan Tugas' }}</span>
                                                                </button>
                                                            </div>
                                                        </div>

                                                        @if($submisi)
                                                            <div class="p-3.5 rounded-xl bg-blue-50/70 border border-blue-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                                                <div class="space-y-1 text-xs">
                                                                    <p class="font-extrabold text-blue-900 flex items-center gap-1.5">
                                                                        <i class="fas fa-paperclip text-blue-600"></i>
                                                                        <span>File Terkirim: {{ $submisi->nama_file_asli ?: 'Lampiran Tugas' }}</span>
                                                                    </p>
                                                                    @if($submisi->catatan_siswa)
                                                                        <p class="text-[11px] text-slate-600">Catatan: "{{ $submisi->catatan_siswa }}"</p>
                                                                    @endif
                                                                    <p class="text-[10px] text-slate-400 font-bold">
                                                                        Dikirim pada {{ $submisi->updated_at ? $submisi->updated_at->translatedFormat('d M Y, H:i') . ' WIB' : '-' }}
                                                                    </p>
                                                                </div>

                                                                <div class="flex items-center gap-2 shrink-0">
                                                                    <a href="{{ route('ortu.tugas.jawaban', $submisi->id) }}" target="_blank"
                                                                       class="px-3 py-1.5 rounded-lg bg-white hover:bg-blue-100 text-blue-700 border border-blue-200 text-[11px] font-extrabold transition-colors">
                                                                        <i class="fas fa-image mr-1"></i> Lihat Kiriman
                                                                    </a>

                                                                    @if($submisi->nilai !== null)
                                                                        <span class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-black shadow-sm">
                                                                            Nilai: {{ rtrim(rtrim(number_format($submisi->nilai, 2), '0'), '.') }}
                                                                        </span>
                                                                    @else
                                                                        <span class="px-3 py-1.5 rounded-lg bg-amber-100 text-amber-800 text-[11px] font-extrabold">
                                                                            Menunggu Dinilai
                                                                        </span>
                                                                    @endif
                                                                </div>
                                                            </div>
                                                            @if($submisi->catatan_guru)
                                                                <div class="px-3.5 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-[11px] text-emerald-800 font-semibold">
                                                                    <strong>Catatan Guru:</strong> {{ $submisi->catatan_guru }}
                                                                </div>
                                                            @endif
                                                        @endif

                                                        <div class="flex flex-wrap items-center justify-between gap-2 pt-2.5 border-t border-slate-200/70 text-[11px] font-bold">
                                                            <span class="text-blue-600">
                                                                <i class="fas fa-play-circle mr-1"></i> Mulai: {{ $tugas->waktu_mulai ? \Carbon\Carbon::parse($tugas->waktu_mulai)->translatedFormat('d M Y') : '-' }}
                                                            </span>
                                                            <span class="text-rose-600">
                                                                <i class="far fa-clock mr-1"></i> Batas Waktu: {{ $tugas->tenggat_waktu ? \Carbon\Carbon::parse($tugas->tenggat_waktu)->translatedFormat('d M Y') : '-' }}
                                                            </span>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <div class="text-center py-8 text-slate-400 bg-slate-50 rounded-2xl border border-dashed border-slate-200">
                                                <i class="fas fa-clipboard-check text-2xl mb-1.5 text-slate-300 block"></i>
                                                <p class="text-xs font-bold text-slate-500">Belum ada tugas yang diberikan pada mata pelajaran ini.</p>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <div class="p-4 bg-white border-t border-slate-100 flex items-center justify-end gap-3 shrink-0">
                                    <button type="button" @click="activeModalJadwal = null" class="px-6 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs transition-colors shadow-sm cursor-pointer">
                                        Tutup
                                    </button>
                                </div>

                            </div>
                        </div>
                    </template>

                </div>
            @endforeach
        </div>
    @endif

    <!-- MODAL UPLOAD TUGAS -->
    <template x-teleport="body">
        <div id="modalKumpulTugas" class="fixed inset-0 z-[1150] hidden flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-900/70 backdrop-blur-sm" onclick="closeKumpulTugasModal()"></div>

            <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg relative z-10 overflow-hidden flex flex-col max-h-[92vh]">
                <div class="px-6 py-5 bg-gradient-to-r from-blue-600 to-indigo-700 text-white flex items-center justify-between gap-4 shrink-0">
                    <div>
                        <span id="kumpulMapelBadge" class="px-2.5 py-0.5 rounded-md bg-white/20 text-[10px] font-black uppercase tracking-wider">
                            MATA PELAJARAN
                        </span>
                        <h3 class="text-lg font-black mt-1">Kumpulkan Tugas Anak</h3>
                        <p class="text-xs text-white/85">Unggah foto hasil pekerjaan atau file dokumen tugas</p>
                    </div>
                    <button type="button" onclick="closeKumpulTugasModal()"
                            class="w-9 h-9 rounded-full bg-white/20 hover:bg-white/30 text-white flex items-center justify-center transition-colors cursor-pointer">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <form action="{{ route('ortu.tugas.kumpul') }}" method="POST" enctype="multipart/form-data" class="p-6 overflow-y-auto space-y-4">
                    @csrf
                    <input type="hidden" name="jadwal_id" id="inputKumpulJadwalId">
                    <input type="hidden" name="tugas_id" id="inputKumpulTugasId">

                    <div>
                        <label class="block text-xs font-extrabold text-slate-700 mb-1.5">Judul Tugas</label>
                        <input type="text" name="judul_tugas" id="inputKumpulJudulTugas" required
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-800 focus:outline-none focus:border-blue-500">
                    </div>

                    <div>
                        <label class="block text-xs font-extrabold text-slate-700 mb-1.5">
                            Foto Hasil Tugas / File Dokumen <span class="text-rose-500">*</span>
                        </label>
                        <label for="inputFileJawaban"
                               class="flex flex-col items-center justify-center p-5 rounded-2xl border-2 border-dashed border-blue-200 hover:border-blue-500 bg-blue-50/40 hover:bg-blue-50 transition-all cursor-pointer text-center">
                            <div class="w-12 h-12 rounded-2xl bg-blue-100 text-blue-600 flex items-center justify-center text-xl mb-2">
                                <i class="fas fa-camera"></i>
                            </div>
                            <p class="text-xs font-extrabold text-slate-700">Klik untuk ambil foto atau pilih file</p>
                            <p class="text-[11px] text-slate-400 mt-0.5">Mendukung JPG, PNG, PDF, Word (.docx), Excel (.xlsx) • Maks. 10 MB</p>
                            <input type="file" name="file_jawaban" id="inputFileJawaban" required
                                   accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.txt"
                                   onchange="previewFileJawaban(this)"
                                   class="hidden">
                        </label>

                        <div id="previewJawabanBox" class="hidden mt-3 p-3 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between text-xs">
                                <span id="previewJawabanNama" class="font-extrabold text-slate-700 truncate"></span>
                                <span id="previewJawabanUkuran" class="text-[11px] font-bold text-slate-400 shrink-0 ml-2"></span>
                            </div>
                            <img id="previewJawabanImg" src="" alt="Pratinjau Foto" class="hidden max-h-48 mx-auto rounded-xl border border-slate-200 object-contain">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-extrabold text-slate-700 mb-1.5">Catatan untuk Guru (Opsional)</label>
                        <textarea name="catatan_siswa" rows="2" placeholder="Contoh: Tugas sudah dikerjakan di buku tulis halaman 15..."
                                  class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-medium text-slate-700 focus:outline-none focus:border-blue-500"></textarea>
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-100">
                        <button type="button" onclick="closeKumpulTugasModal()"
                                class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-extrabold transition-colors cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                                class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-extrabold shadow-md shadow-blue-600/20 transition-colors flex items-center gap-2 cursor-pointer">
                            <i class="fas fa-paper-plane"></i>
                            <span>Kirim Tugas ke Guru</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    <!-- MODAL PRATINJAU DOKUMEN -->
    <template x-teleport="body">
        <div id="modalPreviewDokumen" class="fixed inset-0 z-[1100] hidden flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-900/75 backdrop-blur-sm" onclick="closePreviewFile()"></div>

            <div class="bg-white rounded-3xl shadow-2xl w-full max-w-5xl relative z-10 overflow-hidden flex flex-col max-h-[92vh]">
                <div class="px-6 py-4 bg-slate-800 text-white flex items-center justify-between gap-4 shrink-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-xl bg-amber-500/20 text-amber-400 flex items-center justify-center shrink-0">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <h3 id="previewFileTitle" class="font-extrabold text-sm sm:text-base truncate">Nama File</h3>
                                <span id="previewFileBadge" class="px-2 py-0.5 rounded bg-white/15 text-[10px] font-black uppercase tracking-wider shrink-0">DOCX</span>
                            </div>
                            <p class="text-[11px] text-slate-300">Pratinjau dokumen langsung dari portal pembelajaran</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <a id="previewNewTabBtn" href="#" target="_blank"
                           class="inline-flex px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold transition-colors items-center gap-1.5">
                            <i class="fas fa-external-link-alt"></i> <span>Tab Baru</span>
                        </a>
                        <a id="previewDownloadBtn" href="#"
                           class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-extrabold transition-colors flex items-center gap-1.5 shadow-sm">
                            <i class="fas fa-download"></i> <span>Unduh</span>
                        </a>
                        <button type="button" onclick="closePreviewFile()"
                                class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-rose-500 text-white text-xs font-bold transition-colors flex items-center gap-1.5 cursor-pointer">
                            <i class="fas fa-times"></i> <span>Tutup</span>
                        </button>
                    </div>
                </div>

                <div id="previewModalBody" class="p-5 overflow-y-auto flex-1 bg-slate-100/80"></div>
            </div>
        </div>
    </template>

</div>

<script src="https://cdn.jsdelivr.net/npm/mammoth@1.8.0/mammoth.browser.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>

<script>
    function openKumpulTugasModal(btn) {
        const jadwalId = btn.getAttribute('data-jadwal-id') || '';
        const tugasId = btn.getAttribute('data-tugas-id') || '';
        const mapel = btn.getAttribute('data-mapel') || 'Mata Pelajaran';
        const judul = btn.getAttribute('data-judul') || 'Tugas Mata Pelajaran';

        document.getElementById('inputKumpulJadwalId').value = jadwalId;
        document.getElementById('inputKumpulTugasId').value = tugasId;
        document.getElementById('kumpulMapelBadge').textContent = mapel.toUpperCase();
        document.getElementById('inputKumpulJudulTugas').value = judul;

        document.getElementById('inputFileJawaban').value = '';
        document.getElementById('previewJawabanBox').classList.add('hidden');
        document.getElementById('previewJawabanImg').classList.add('hidden');

        document.getElementById('modalKumpulTugas').classList.remove('hidden');
    }

    function closeKumpulTugasModal() {
        document.getElementById('modalKumpulTugas').classList.add('hidden');
    }

    function previewFileJawaban(input) {
        const box = document.getElementById('previewJawabanBox');
        const namaEl = document.getElementById('previewJawabanNama');
        const ukuranEl = document.getElementById('previewJawabanUkuran');
        const imgEl = document.getElementById('previewJawabanImg');

        if (!input.files || !input.files[0]) {
            box.classList.add('hidden');
            return;
        }

        const file = input.files[0];
        namaEl.textContent = file.name;
        ukuranEl.textContent = (file.size / 1024 / 1024).toFixed(2) + ' MB';
        box.classList.remove('hidden');

        if (file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = function (e) {
                imgEl.src = e.target.result;
                imgEl.classList.remove('hidden');
            };
            reader.readAsDataURL(file);
        } else {
            imgEl.classList.add('hidden');
            imgEl.src = '';
        }
    }

    function openPreviewFromBtn(btn) {
        const jenis = btn.getAttribute('data-jenis');
        const id = btn.getAttribute('data-id');
        const judul = btn.getAttribute('data-judul') || 'Dokumen';
        const ekstensi = btn.getAttribute('data-ext') || '';
        openPreviewFile(jenis, id, judul, ekstensi);
    }

    async function openPreviewFile(jenis, id, judul, ekstensi) {
        const ext = (ekstensi || '').toLowerCase().trim();
        const viewUrl = `{{ url('/ortu/file/lihat') }}/${jenis}/${id}`;
        const tabUrl = `{{ url('/ortu/file/tab') }}/${jenis}/${id}`;
        const downloadUrl = `{{ url('/ortu/file/unduh') }}/${jenis}/${id}`;
        const namaLengkap = ext ? `${judul}.${ext}` : judul;

        const modal = document.getElementById('modalPreviewDokumen');
        const titleEl = document.getElementById('previewFileTitle');
        const badgeEl = document.getElementById('previewFileBadge');
        const dlBtn = document.getElementById('previewDownloadBtn');
        const openNewTabBtn = document.getElementById('previewNewTabBtn');
        const bodyEl = document.getElementById('previewModalBody');

        if (!modal || !bodyEl) return;

        titleEl.textContent = namaLengkap;
        badgeEl.textContent = ext ? ext.toUpperCase() : 'FILE';
        dlBtn.href = downloadUrl;
        openNewTabBtn.href = tabUrl;
        openNewTabBtn.classList.remove('hidden');
        openNewTabBtn.classList.add('inline-flex');

        bodyEl.innerHTML = `
            <div class="flex flex-col items-center justify-center py-20 text-slate-400">
                <i class="fas fa-circle-notch fa-spin text-4xl text-amber-500 mb-3"></i>
                <p class="text-sm font-bold text-slate-600">Membuka ${namaLengkap}...</p>
            </div>
        `;

        modal.classList.remove('hidden');

        try {
            if (['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp'].includes(ext)) {
                bodyEl.innerHTML = `
                    <div class="flex items-center justify-center p-4 bg-white rounded-2xl border border-slate-200 min-h-[60vh]">
                        <img src="${viewUrl}" alt="${namaLengkap}" class="max-w-full max-h-[74vh] rounded-xl shadow-sm object-contain">
                    </div>
                `;
            } else if (ext === 'pdf') {
                bodyEl.innerHTML = `
                    <iframe src="${viewUrl}#toolbar=1" class="w-full h-[75vh] rounded-2xl border border-slate-200 bg-white" title="${namaLengkap}"></iframe>
                `;
            } else if (ext === 'docx') {
                if (typeof mammoth === 'undefined') throw new Error('Library pembaca Word belum termuat.');
                const response = await fetch(viewUrl, { credentials: 'same-origin' });
                if (!response.ok) throw new Error('File tidak ditemukan atau gagal dimuat.');
                const arrayBuffer = await response.arrayBuffer();
                const result = await mammoth.convertToHtml({ arrayBuffer: arrayBuffer });
                bodyEl.innerHTML = `
                    <div class="bg-white border border-slate-200 shadow-sm rounded-2xl p-6 sm:p-10 max-w-4xl mx-auto min-h-[65vh] docx-preview-content">
                        ${result.value || '<p class="text-slate-400 italic text-center py-10">Dokumen ini tidak memiliki teks yang dapat ditampilkan.</p>'}
                    </div>
                `;
            } else if (['xlsx', 'xls', 'csv'].includes(ext)) {
                if (typeof XLSX === 'undefined') throw new Error('Library pembaca Excel belum termuat.');
                const response = await fetch(viewUrl, { credentials: 'same-origin' });
                if (!response.ok) throw new Error('File spreadsheet gagal dimuat.');
                const arrayBuffer = await response.arrayBuffer();
                const workbook = XLSX.read(arrayBuffer, { type: 'array' });
                let htmlTables = '';
                workbook.SheetNames.forEach(sheetName => {
                    const sheet = workbook.Sheets[sheetName];
                    const tableHtml = XLSX.utils.sheet_to_html(sheet);
                    htmlTables += `
                        <div class="mb-6">
                            <span class="inline-block px-3 py-1 rounded-lg bg-emerald-50 text-emerald-700 font-black text-xs mb-2">Sheet: ${sheetName}</span>
                            <div class="overflow-x-auto border border-slate-200 rounded-xl bg-white p-3 excel-preview-table">
                                ${tableHtml}
                            </div>
                        </div>
                    `;
                });
                bodyEl.innerHTML = htmlTables;
            } else {
                bodyEl.innerHTML = `
                    <div class="flex flex-col items-center justify-center py-16 px-6 text-center bg-white rounded-2xl border border-dashed border-slate-200">
                        <div class="w-16 h-16 rounded-2xl bg-amber-50 text-amber-500 flex items-center justify-center text-3xl mb-4">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <h4 class="text-base font-black text-slate-800">Format .${ext.toUpperCase()}</h4>
                        <p class="text-xs text-slate-500 max-w-md mt-1.5 mb-5">Klik tombol di bawah untuk mengunduh file <strong>${namaLengkap}</strong>.</p>
                        <a href="${downloadUrl}" class="px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs shadow-md transition-colors inline-flex items-center gap-2">
                            <i class="fas fa-download"></i> Unduh ${namaLengkap}
                        </a>
                    </div>
                `;
            }
        } catch (err) {
            bodyEl.innerHTML = `
                <div class="flex flex-col items-center justify-center py-16 px-6 text-center bg-white rounded-2xl border border-rose-100">
                    <h4 class="text-base font-black text-slate-800">Gagal Menampilkan Pratinjau</h4>
                    <p class="text-xs text-slate-500 max-w-md mt-1.5 mb-5">${err.message || 'Silakan unduh file untuk membukanya.'}</p>
                    <a href="${downloadUrl}" class="px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs shadow-md transition-colors inline-flex items-center gap-2">
                        <i class="fas fa-download"></i> Unduh ${namaLengkap}
                    </a>
                </div>
            `;
        }
    }

    function closePreviewFile() {
        const modal = document.getElementById('modalPreviewDokumen');
        if (modal) {
            modal.classList.add('hidden');
            const bodyEl = document.getElementById('previewModalBody');
            if (bodyEl) bodyEl.innerHTML = '';
        }
    }
</script>
@endsection