@extends('layouts.guru')

@section('title', 'Materi & Tugas Kelas')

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
    input[type=number]::-webkit-inner-spin-button, 
    input[type=number]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
    input[type=number] { -moz-appearance: textfield; }
</style>
@endpush

@section('content')
<div class="max-w-7xl mx-auto space-y-6 animate-fade-in-up relative z-10">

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
    
    <!-- ========================================================= -->
    <!-- KONDISI 1: JIKA BELUM MEMILIH KELAS -->
    <!-- ========================================================= -->
    @if(!isset($jadwalPilih))
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-6 gap-4">
            <div>
                <h1 class="text-3xl font-black text-slate-800 tracking-tight">Materi & Penugasan</h1>
                <p class="text-slate-500 text-sm mt-1">Pilih kelas dan jadwal mengajar Anda untuk mengelola modul ajar serta tugas siswa.</p>
            </div>
        </div>

        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden mb-8">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 text-[11px] uppercase tracking-wider border-b border-slate-100">
                            <th class="px-6 py-5 font-extrabold w-48">Hari & Waktu</th>
                            <th class="px-6 py-5 font-extrabold">Kelas</th>
                            <th class="px-6 py-5 font-extrabold">Mata Pelajaran</th>
                            <th class="px-6 py-5 font-extrabold text-right">Aksi Modul</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @php
                            $mappingHari = ['Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu'];
                            $hariIni = $mappingHari[date('l')] ?? '';
                            $jadwalHariIni = collect($jadwals)->filter(function($j) use ($hariIni) { return strtolower(trim($j->hari)) === strtolower(trim($hariIni)); });
                            $jadwalLainnya = collect($jadwals)->filter(function($j) use ($hariIni) { return strtolower(trim($j->hari)) !== strtolower(trim($hariIni)); });
                            $sortedJadwals = $jadwalHariIni->concat($jadwalLainnya);
                        @endphp

                        @forelse($sortedJadwals as $jadwal)
                            @php 
                                $isHariIni = (strtolower(trim($jadwal->hari)) === strtolower(trim($hariIni))); 
                                $namaKelas = $jadwal->kelas->nama_kelas ?? '';
                                $jumlahSiswa = \App\Models\User::where('role', 'ortu')->whereRaw('LOWER(kelas) = ?', [strtolower(trim($namaKelas))])->count();
                                $namaMapel = \App\Models\MataPelajaran::find($jadwal->mapel_id)->nama_mapel ?? 'Belum Diatur';
                            @endphp
                            
                            <tr class="transition-colors group hover:bg-slate-50/50 {{ $isHariIni ? 'bg-amber-50/20' : '' }}">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        <span class="inline-block {{ $isHariIni ? 'bg-amber-500 text-white shadow-md shadow-amber-500/30' : 'bg-blue-50 text-blue-700 border border-blue-100' }} text-[11px] font-black px-3 py-1 rounded-lg uppercase tracking-wider">
                                            {{ $jadwal->hari }}
                                        </span>
                                        @if($isHariIni)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-800 border border-amber-300">
                                                <span class="w-1.5 h-1.5 mr-1 bg-amber-600 rounded-full animate-ping"></span> HARI INI
                                            </span>
                                        @endif
                                    </div>
                                    <div class="font-mono text-slate-700 font-bold text-xs mt-2.5">
                                        <i class="far fa-clock text-amber-500 mr-1"></i> {{ date('H:i', strtotime($jadwal->jam_mulai)) }} - {{ date('H:i', strtotime($jadwal->jam_selesai)) }} WIB
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <span class="font-black text-slate-800 text-base">Kelas {{ $namaKelas ?: '-' }}</span>
                                        <div class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-600 text-[11px] font-bold shadow-sm border border-blue-200/50">
                                            <i class="fas fa-users"></i> {{ $jumlahSiswa }} Siswa
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 font-black text-emerald-600">
                                    {{ $namaMapel }}
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <a href="{{ url('/guru/materi-tugas?jadwal_id=' . $jadwal->id) }}" class="inline-flex px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white items-center justify-center transition-all shadow-md shadow-blue-600/20 text-xs font-bold gap-2">
                                        <i class="fas fa-folder-open"></i> Kelola Materi & Tugas
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-12 text-center text-slate-400">
                                    <i class="fas fa-book-open text-5xl mb-4 opacity-20 block"></i>
                                    <p class="font-black text-lg text-slate-600">Tidak Ada Jadwal</p>
                                    <p class="text-sm mt-1">Anda belum memiliki jadwal mengajar untuk mengelola materi.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    
    <!-- ========================================================= -->
    <!-- KONDISI 2: JIKA SUDAH MEMILIH KELAS -->
    <!-- ========================================================= -->
    @else
        <!-- Header Info Modul -->
        <div class="bg-white rounded-3xl p-6 lg:p-8 shadow-sm border border-slate-100 flex flex-col xl:flex-row xl:items-center justify-between gap-6 relative overflow-hidden">
            <div class="absolute -right-10 -bottom-10 opacity-5 pointer-events-none">
                <i class="fas fa-book-open text-9xl"></i>
            </div>
            
            <div class="flex items-center gap-5 relative z-10">
                <a href="{{ url('/guru/jadwal') }}" class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center hover:bg-blue-600 hover:text-white transition-colors shadow-sm shrink-0">
                    <i class="fas fa-arrow-left"></i>
                </a>
                <div>
                    <h1 class="text-2xl font-black text-slate-800 tracking-tight mb-2">Materi & Tugas Kelas {{ $jadwalPilih->kelas->nama_kelas ?? '-' }}</h1>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-3 py-1.5 rounded-lg bg-blue-50 text-blue-700 text-[10px] font-black uppercase border border-blue-100 flex items-center gap-1.5"><i class="fas fa-book"></i> {{ \App\Models\MataPelajaran::find($jadwalPilih->mapel_id)->nama_mapel ?? '-' }}</span>
                        <span class="px-3 py-1.5 rounded-lg bg-amber-50 text-amber-700 text-[10px] font-black uppercase border border-amber-100 flex items-center gap-1.5"><i class="far fa-calendar-alt"></i> {{ $jadwalPilih->hari }}</span>
                        <span class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-700 text-[10px] font-black uppercase border border-rose-100 flex items-center gap-1.5"><i class="far fa-clock"></i> {{ date('H:i', strtotime($jadwalPilih->jam_mulai)) }} - {{ date('H:i', strtotime($jadwalPilih->jam_selesai)) }} WIB</span>
                        <span class="px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 text-[10px] font-black uppercase border border-emerald-100 flex items-center gap-1.5"><i class="far fa-user"></i> {{ $guru->name }}</span>
                    </div>
                </div>
            </div>
            
            <div class="flex items-center gap-3 relative z-10 w-full xl:w-auto mt-4 xl:mt-0">
                <button type="button" onclick="toggleModal('modalMateri')" class="flex-1 xl:flex-none px-6 py-3 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-black text-xs uppercase tracking-wider shadow-lg shadow-emerald-500/30 transition-transform hover:-translate-y-0.5 flex items-center justify-center gap-2">
                    <i class="fas fa-file-upload"></i> Unggah Materi
                </button>
                <button type="button" onclick="toggleModal('modalTugas')" class="flex-1 xl:flex-none px-6 py-3 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-black text-xs uppercase tracking-wider shadow-lg shadow-amber-500/30 transition-transform hover:-translate-y-0.5 flex items-center justify-center gap-2">
                    <i class="fas fa-tasks"></i> Buat Tugas Baru
                </button>
            </div>
        </div>

        <!-- GRID UTAMA: MATERI & PENUGASAN -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            
            <!-- PANEL MATERI PEMBELAJARAN -->
            <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6 flex flex-col justify-between">
                <div>
                    <div class="flex justify-between items-center mb-6 pb-3 border-b border-slate-100">
                        <h3 class="font-black text-slate-800 flex items-center gap-2 text-sm"><i class="fas fa-book text-emerald-500"></i> Materi Pembelajaran</h3>
                        <span class="bg-emerald-50 text-emerald-600 text-[10px] font-bold px-2.5 py-1 rounded-md border border-emerald-100">{{ $materiList->count() }} File</span>
                    </div>
                    
                    @if($materiList->count() > 0)
                        <div class="space-y-3">
                            @foreach($materiList as $materi)
                                @php
                                    $ekstensiMateri = $materi->file_path ? pathinfo($materi->file_path, PATHINFO_EXTENSION) : '';
                                    $namaFileMateri = $materi->file_path ? (\Illuminate\Support\Str::slug($materi->judul) . '.' . $ekstensiMateri) : '';
                                @endphp
                                <div class="p-4 rounded-2xl border border-slate-100 hover:border-emerald-200 transition-all flex items-center justify-between gap-4 bg-slate-50/50">
                                    <div class="min-w-0 flex-1">
                                        <h4 class="text-xs font-bold text-slate-800 truncate" title="{{ $materi->judul }}">{{ $materi->judul }}</h4>
                                        <p class="text-[11px] text-slate-500 mt-0.5 truncate">{{ $materi->deskripsi ?: 'Tidak ada deskripsi' }}</p>
                                        <p class="text-[10px] text-slate-400 mt-1"><i class="far fa-clock mr-1"></i> {{ $materi->created_at->translatedFormat('d/m/Y H:i') }} WIB</p>
                                    </div>
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        @if($materi->file_path)
                                            <button type="button" onclick="openPreviewModal('{{ Storage::url($materi->file_path) }}', '{{ addslashes($materi->judul) }}')" class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 hover:bg-amber-500 hover:text-white flex items-center justify-center transition-colors shadow-sm cursor-pointer" title="Lihat Materi">
                                                <i class="fas fa-eye text-xs"></i>
                                            </button>
                                            <a href="{{ Storage::url($materi->file_path) }}" download="{{ $namaFileMateri }}" class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 hover:bg-emerald-500 hover:text-white flex items-center justify-center transition-colors shadow-sm" title="Unduh Materi">
                                                <i class="fas fa-download text-xs"></i>
                                            </a>
                                        @endif
                                        <button type="button"
                                                data-id="{{ $materi->id }}"
                                                data-judul="{{ $materi->judul }}"
                                                data-deskripsi="{{ $materi->deskripsi }}"
                                                onclick="openEditMateriFromBtn(this)"
                                                class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 hover:bg-blue-500 hover:text-white flex items-center justify-center transition-colors shadow-sm cursor-pointer" title="Edit Materi">
                                            <i class="fas fa-edit text-xs"></i>
                                        </button>
                                        <button type="button" onclick="openDeleteModal('{{ route('guru.materi.destroy', $materi->id) }}', 'materi')" class="w-9 h-9 rounded-xl bg-rose-50 text-rose-500 hover:bg-rose-500 hover:text-white flex items-center justify-center transition-colors shadow-sm cursor-pointer" title="Hapus Materi">
                                            <i class="fas fa-trash-alt text-xs"></i>
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-10">
                            <i class="fas fa-folder-open text-3xl text-slate-200 mb-2 block"></i>
                            <p class="text-xs font-bold text-slate-400">Belum ada materi pembelajaran.</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- PANEL PENUGASAN SEKOLAH -->
            <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6 flex flex-col justify-between">
                <div>
                    <div class="flex justify-between items-center mb-6 pb-3 border-b border-slate-100">
                        <h3 class="font-black text-slate-800 flex items-center gap-2 text-sm"><i class="fas fa-clipboard-list text-amber-500"></i> Penugasan Sekolah</h3>
                        <span class="bg-amber-50 text-amber-600 text-[10px] font-bold px-2.5 py-1 rounded-md border border-amber-100">{{ $tugasList->count() }} Tugas</span>
                    </div>
                    
                    @if($tugasList->count() > 0)
                        <div class="space-y-3">
                            @foreach($tugasList as $tugas)
                                @php
                                    $ekstensiTugas = $tugas->file_tugas ? pathinfo($tugas->file_tugas, PATHINFO_EXTENSION) : '';
                                    $namaFileTugas = $tugas->file_tugas ? (\Illuminate\Support\Str::slug($tugas->judul) . '.' . $ekstensiTugas) : '';
                                    $urlFileTugas = $tugas->file_tugas ? Storage::url($tugas->file_tugas) : '';
                                @endphp
                                <div class="p-4 rounded-2xl border border-slate-100 hover:border-amber-200 transition-all flex flex-col gap-2 bg-slate-50/50">
                                    <div class="flex items-start justify-between gap-4">
                                        <div class="min-w-0 flex-1">
                                            <h4 class="text-xs font-bold text-slate-800 truncate" title="{{ $tugas->judul }}">{{ $tugas->judul }}</h4>
                                            <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-1">{{ $tugas->deskripsi }}</p>
                                        </div>
                                        <div class="flex items-center gap-1.5 shrink-0">
                                            <button type="button"
                                                    data-judul="{{ $tugas->judul }}"
                                                    data-deskripsi="{{ $tugas->deskripsi }}"
                                                    data-mulai="{{ date('d/m/Y H:i', strtotime($tugas->waktu_mulai)) }} WIB"
                                                    data-tenggat="{{ date('d/m/Y H:i', strtotime($tugas->tenggat_waktu)) }} WIB"
                                                    data-file-url="{{ $urlFileTugas }}"
                                                    data-file-name="{{ $namaFileTugas }}"
                                                    onclick="openViewTugas(this)"
                                                    class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 hover:bg-amber-500 hover:text-white flex items-center justify-center transition-colors shadow-sm cursor-pointer"
                                                    title="Lihat Detail & Lampiran Tugas">
                                                <i class="fas fa-eye text-xs"></i>
                                            </button>
                                            @if($tugas->file_tugas)
                                                <a href="{{ $urlFileTugas }}" download="{{ $namaFileTugas }}" class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 hover:bg-emerald-500 hover:text-white flex items-center justify-center transition-colors shadow-sm" title="Unduh Lampiran Tugas">
                                                    <i class="fas fa-download text-xs"></i>
                                                </a>
                                            @endif
                                            <button type="button"
                                                    data-id="{{ $tugas->id }}"
                                                    data-judul="{{ $tugas->judul }}"
                                                    data-deskripsi="{{ $tugas->deskripsi }}"
                                                    data-mulai="{{ $tugas->waktu_mulai }}"
                                                    data-tenggat="{{ $tugas->tenggat_waktu }}"
                                                    onclick="openEditTugasFromBtn(this)"
                                                    class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 hover:bg-blue-500 hover:text-white flex items-center justify-center transition-colors shadow-sm cursor-pointer"
                                                    title="Edit Tugas">
                                                <i class="fas fa-edit text-xs"></i>
                                            </button>
                                            <button type="button" onclick="openDeleteModal('{{ route('guru.tugas.destroy', $tugas->id) }}', 'tugas')" class="w-9 h-9 rounded-xl bg-rose-50 text-rose-500 hover:bg-rose-500 hover:text-white flex items-center justify-center transition-colors shadow-sm cursor-pointer" title="Hapus Tugas">
                                                <i class="fas fa-trash-alt text-xs"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-200/60 text-[10px] font-bold text-slate-400">
                                        <span class="text-blue-600"><i class="fas fa-play-circle mr-1"></i> Mulai: {{ date('d/m/Y H:i', strtotime($tugas->waktu_mulai)) }} WIB</span>
                                        <span class="text-rose-500"><i class="far fa-clock mr-1"></i> Deadline: {{ date('d/m/Y H:i', strtotime($tugas->tenggat_waktu)) }} WIB</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-10">
                            <i class="fas fa-tasks text-3xl text-slate-200 mb-2 block"></i>
                            <p class="text-xs font-bold text-slate-400">Belum ada tugas untuk kelas ini.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- ========================================================= -->
        <!-- TABEL EVALUASI & PENILAIAN TUGAS SISWA (NP & NK)          -->
        <!-- ========================================================= -->
        @php
            $namaKelas = $jadwalPilih->kelas->nama_kelas ?? '';
            $mapelObjEval = \App\Models\MataPelajaran::find($jadwalPilih->mapel_id);
            $namaMapelEval = $mapelObjEval->nama_mapel ?? ($jadwalPilih->mata_pelajaran ?? '-');
            $kkmMapelEval = (float) ($mapelObjEval->kkm ?? 75);

            // Kumpulkan seluruh jadwal dengan mapel & kelas yang sama (lintas hari, misal Rabu & Jumat)
            $jadwalTerkaitQuery = \App\Models\Jadwal::with('kelas');

            if (trim($namaKelas) !== '' && \Illuminate\Support\Facades\Schema::hasTable('kelas')) {
                $jadwalTerkaitQuery->whereHas('kelas', function ($q) use ($namaKelas) {
                    $q->whereRaw('LOWER(TRIM(nama_kelas)) = ?', [strtolower(trim($namaKelas))]);
                });
            } else {
                $jadwalTerkaitQuery->where('kelas_id', $jadwalPilih->kelas_id);
            }

            if (!empty($jadwalPilih->guru_id)) {
                $jadwalTerkaitQuery->where('guru_id', $jadwalPilih->guru_id);
            }

            if (!empty($jadwalPilih->mapel_id)) {
                $jadwalTerkaitQuery->where(function ($q) use ($jadwalPilih, $namaMapelEval) {
                    $q->where('mapel_id', $jadwalPilih->mapel_id);
                    if ($namaMapelEval !== '-' && \Illuminate\Support\Facades\Schema::hasColumn('jadwal', 'mata_pelajaran')) {
                        $q->orWhereRaw('LOWER(TRIM(mata_pelajaran)) = ?', [strtolower(trim($namaMapelEval))]);
                    }
                });
            } elseif (\Illuminate\Support\Facades\Schema::hasColumn('jadwal', 'mata_pelajaran') && !empty($jadwalPilih->mata_pelajaran)) {
                $jadwalTerkaitQuery->whereRaw('LOWER(TRIM(mata_pelajaran)) = ?', [strtolower(trim($jadwalPilih->mata_pelajaran))]);
            } else {
                $jadwalTerkaitQuery->where('id', $jadwalPilih->id);
            }

            $jadwalTerkaitList = $jadwalTerkaitQuery
                ->orderByRaw("CASE hari WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 WHEN 'Sabtu' THEN 6 WHEN 'Minggu' THEN 7 ELSE 8 END")
                ->orderBy('jam_mulai')
                ->get();

            $relatedJadwalIds = $jadwalTerkaitList->pluck('id')->map(fn ($id) => (int) $id)->unique()->values()->all();
            if (!in_array((int) $jadwalPilih->id, $relatedJadwalIds, true)) {
                $relatedJadwalIds[] = (int) $jadwalPilih->id;
            }
            $jadwalHariMap = $jadwalTerkaitList->pluck('hari', 'id')->all();

            $siswaList = \App\Models\User::where('role', 'ortu')
                             ->whereRaw('LOWER(kelas) = ?', [strtolower(trim($namaKelas))])
                             ->orderBy('name', 'asc')
                             ->get();

            // Pastikan kolom terpisah NP, NK & slot penilaian tersedia pada tabel pengumpulan_tugas
            if (\Illuminate\Support\Facades\Schema::hasTable('pengumpulan_tugas')) {
                if (!\Illuminate\Support\Facades\Schema::hasColumn('pengumpulan_tugas', 'nilai_pengetahuan')) {
                    \Illuminate\Support\Facades\Schema::table('pengumpulan_tugas', function (\Illuminate\Database\Schema\Blueprint $table) {
                        $table->decimal('nilai_pengetahuan', 5, 2)->nullable()->after('nilai');
                        $table->decimal('nilai_keterampilan', 5, 2)->nullable()->after('nilai_pengetahuan');
                        $table->text('catatan_pengetahuan')->nullable()->after('catatan_guru');
                        $table->text('catatan_keterampilan')->nullable()->after('catatan_pengetahuan');
                        $table->string('kd_pengetahuan', 10)->nullable()->after('catatan_keterampilan');
                        $table->string('kd_keterampilan', 10)->nullable()->after('kd_pengetahuan');
                    });

                    \Illuminate\Support\Facades\DB::table('pengumpulan_tugas')
                        ->whereNotNull('nilai')
                        ->whereNull('nilai_pengetahuan')
                        ->update([
                            'nilai_pengetahuan'   => \Illuminate\Support\Facades\DB::raw('nilai'),
                            'catatan_pengetahuan' => \Illuminate\Support\Facades\DB::raw('catatan_guru'),
                            'kd_pengetahuan'      => '1',
                        ]);
                }

                if (!\Illuminate\Support\Facades\Schema::hasColumn('pengumpulan_tugas', 'slot_pengetahuan')) {
                    \Illuminate\Support\Facades\Schema::table('pengumpulan_tugas', function (\Illuminate\Database\Schema\Blueprint $table) {
                        $table->string('slot_pengetahuan', 10)->nullable()->after('kd_pengetahuan');
                        $table->string('aspek_keterampilan', 20)->nullable()->after('kd_keterampilan');
                        $table->string('slot_keterampilan', 10)->nullable()->after('aspek_keterampilan');
                    });
                }
            }

            $kirimanTugasList = \Illuminate\Support\Facades\Schema::hasTable('pengumpulan_tugas')
                ? \App\Models\PengumpulanTugas::whereIn('jadwal_id', $relatedJadwalIds)->latest()->get()
                : collect();

            $k13PengetahuanList = \Illuminate\Support\Facades\Schema::hasTable('penilaian_k13')
                ? \Illuminate\Support\Facades\DB::table('penilaian_k13')
                    ->whereIn('jadwal_id', $relatedJadwalIds)
                    ->where('jenis', 'pengetahuan')
                    ->orderByDesc('updated_at')
                    ->orderByDesc('id')
                    ->get()
                : collect();

            $k13KeterampilanList = \Illuminate\Support\Facades\Schema::hasTable('penilaian_k13')
                ? \Illuminate\Support\Facades\DB::table('penilaian_k13')
                    ->whereIn('jadwal_id', $relatedJadwalIds)
                    ->where('jenis', 'keterampilan')
                    ->orderByDesc('updated_at')
                    ->orderByDesc('id')
                    ->get()
                : collect();

            // Sinkronkan baris penilaian terbaru ke jadwal yang sedang dibuka agar seluruh sesi jadwal selalu identik
            if (\Illuminate\Support\Facades\Schema::hasTable('penilaian_k13') && count($relatedJadwalIds) > 1) {
                foreach (['pengetahuan' => $k13PengetahuanList, 'keterampilan' => $k13KeterampilanList] as $jenisK13 => $rowsK13) {
                    $groupedByUser = $rowsK13->groupBy(fn ($r) => $r->user_id ?: ('nama_' . strtolower(trim((string) $r->nama_siswa))));
                    foreach ($groupedByUser as $userRows) {
                        $latestRow = $userRows->sortByDesc(function ($r) {
                            $hasScore = ($r->nilai_akhir !== null && $r->nilai_akhir !== '') ? 1 : 0;
                            return sprintf('%s_%d_%010d', (string) ($r->updated_at ?? ''), $hasScore, (int) $r->id);
                        })->first();

                        $currentRow = $userRows->firstWhere('jadwal_id', (int) $jadwalPilih->id);
                        if ($latestRow && (!$currentRow || (string) $currentRow->rincian_kd !== (string) $latestRow->rincian_kd || (string) $currentRow->nilai_akhir !== (string) $latestRow->nilai_akhir)) {
                            \Illuminate\Support\Facades\DB::table('penilaian_k13')->updateOrInsert(
                                [
                                    'jadwal_id' => (int) $jadwalPilih->id,
                                    'user_id'   => $latestRow->user_id,
                                    'jenis'     => $jenisK13,
                                ],
                                [
                                    'siswa_id'    => $latestRow->siswa_id,
                                    'nama_siswa'  => $latestRow->nama_siswa,
                                    'nilai_akhir' => $latestRow->nilai_akhir,
                                    'rincian_kd'  => $latestRow->rincian_kd,
                                    'deskripsi'   => $latestRow->deskripsi,
                                    'updated_at'  => $latestRow->updated_at ?? now(),
                                    'created_at'  => $latestRow->created_at ?? now(),
                                ]
                            );
                        }
                    }
                }
            }

            $tabAktifAwal = request('tab') === 'keterampilan' ? 'keterampilan' : 'pengetahuan';
        @endphp

        <form id="formSimpanPenilaian" action="{{ route('guru.materi-tugas.simpan', $jadwalPilih->id ?? 0) }}" method="POST"
              x-data="{ tabNilai: '{{ $tabAktifAwal }}', detailKdIndex: null }"
              class="bg-white rounded-3xl border border-slate-100 shadow-sm overflow-hidden flex flex-col mt-6">
            @csrf
            <input type="hidden" name="active_tab" :value="tabNilai">

            <div class="p-6 border-b border-slate-100 bg-slate-50/50 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-lg font-black text-slate-800 tracking-tight flex items-center gap-2">
                            <i class="fas fa-user-edit text-blue-500"></i> Evaluasi & Penilaian Tugas Siswa
                        </h2>
                        @if($jadwalTerkaitList->count() > 1)
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-200 text-[10px] font-black uppercase tracking-wider"
                                  title="Seluruh nilai pada mapel {{ $namaMapelEval }} Kelas {{ $namaKelas }} saling terhubung otomatis">
                                <i class="fas fa-link"></i>
                                Terhubung: {{ $jadwalTerkaitList->pluck('hari')->implode(' & ') }}
                            </span>
                        @endif
                    </div>
                    <p class="text-xs font-medium text-slate-500 mt-1">Pilih kategori <strong>NP (Nilai Pengetahuan)</strong> atau <strong>NK (Nilai Keterampilan)</strong>, nilai tugas lewat tombol <strong>Nilai / Edit</strong> atau lengkapi <strong>Rincian KD</strong>, lalu klik <strong>Simpan Penilaian</strong>.</p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <div class="inline-flex p-1 rounded-xl bg-slate-200/70 border border-slate-200">
                        <button type="button"
                            @click="tabNilai = 'pengetahuan'"
                            :class="tabNilai === 'pengetahuan' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:text-indigo-700'"
                            class="px-3.5 py-2 rounded-lg text-xs font-extrabold transition-all flex items-center gap-1.5 cursor-pointer"
                            title="Nilai Pengetahuan">
                            <i class="fas fa-brain"></i> NP (Pengetahuan)
                        </button>
                        <button type="button"
                            @click="tabNilai = 'keterampilan'"
                            :class="tabNilai === 'keterampilan' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:text-emerald-700'"
                            class="px-3.5 py-2 rounded-lg text-xs font-extrabold transition-all flex items-center gap-1.5 cursor-pointer"
                            title="Nilai Keterampilan">
                            <i class="fas fa-tools"></i> NK (Keterampilan)
                        </button>
                    </div>

                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md flex items-center justify-center gap-2 transition-colors shrink-0 cursor-pointer">
                        <i class="fas fa-save"></i> Simpan Penilaian
                    </button>
                </div>
            </div>

            <div x-show="tabNilai === 'pengetahuan'" class="px-6 py-2.5 bg-indigo-50/70 border-b border-indigo-100 flex items-center justify-between text-[11px] font-extrabold text-indigo-800">
                <span><i class="fas fa-brain mr-1.5"></i> Mode NP (Nilai Pengetahuan): Menampilkan nilai &amp; penilaian tugas khusus Pengetahuan</span>
                <span class="hidden sm:inline text-indigo-600">KKM Mapel: {{ rtrim(rtrim(number_format($kkmMapelEval, 2), '0'), '.') }} • Terhubung ke E-Rapor Siswa</span>
            </div>
            <div x-show="tabNilai === 'keterampilan'" style="display: none;" class="px-6 py-2.5 bg-emerald-50/70 border-b border-emerald-100 flex items-center justify-between text-[11px] font-extrabold text-emerald-800">
                <span><i class="fas fa-tools mr-1.5"></i> Mode NK (Nilai Keterampilan): Menampilkan nilai &amp; penilaian tugas khusus Keterampilan</span>
                <span class="hidden sm:inline text-emerald-600">KKM Mapel: {{ rtrim(rtrim(number_format($kkmMapelEval, 2), '0'), '.') }} • Terhubung ke E-Rapor Siswa</span>
            </div>

            @if($siswaList->count() > 0)
                <div class="overflow-x-auto flex-1">
                    <table class="w-full text-left border-collapse" x-data="{
                        kkm: {{ $kkmMapelEval }},
                        getPredikat(nilai) {
                            if(nilai === null || nilai === undefined || nilai === '') return '-';
                            let n = parseFloat(nilai);
                            if(isNaN(n)) return '-';
                            if(n >= 90) return 'A';
                            if(n >= 80) return 'B';
                            if(n >= 70) return 'C';
                            return 'D';
                        },
                        getColor(predikat) {
                            if(predikat === 'A') return 'text-emerald-600 bg-emerald-50 border-emerald-200';
                            if(predikat === 'B') return 'text-blue-600 bg-blue-50 border-blue-200';
                            if(predikat === 'C') return 'text-amber-600 bg-amber-50 border-amber-200';
                            if(predikat === 'D') return 'text-rose-600 bg-rose-50 border-rose-200';
                            return 'text-slate-400 bg-slate-50 border-slate-200';
                        },
                        isTuntas(nilai) {
                            if(nilai === null || nilai === undefined || nilai === '') return null;
                            let n = parseFloat(nilai);
                            if(isNaN(n)) return null;
                            return n >= this.kkm;
                        }
                    }">
                        <thead>
                            <tr class="bg-white border-b-2 border-slate-100 text-[10px] uppercase tracking-wider text-slate-400">
                                <th class="py-4 px-6 font-black w-16 text-center">No</th>
                                <th class="py-4 px-6 font-black min-w-[190px]">Nama Siswa</th>
                                <th class="py-4 px-6 font-black text-center min-w-[310px]">Status &amp; Tugas Siswa</th>
                                <th class="py-4 px-4 font-black text-center min-w-[230px]">
                                    <span x-show="tabNilai === 'pengetahuan'" class="text-indigo-600" title="Capaian Nilai Pengetahuan">
                                        <i class="fas fa-chart-line mr-1"></i> Capaian NP &amp; Predikat
                                    </span>
                                    <span x-show="tabNilai === 'keterampilan'" style="display: none;" class="text-emerald-600" title="Capaian Nilai Keterampilan">
                                        <i class="fas fa-chart-line mr-1"></i> Capaian NK &amp; Predikat
                                    </span>
                                </th>
                                <th class="py-4 px-6 font-black text-center w-48">Rincian KD</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($siswaList as $index => $siswa)
                                @php
                                    $tugasSiswaIni = $kirimanTugasList->filter(function ($k) use ($siswa) {
                                        return ($k->user_id && $k->user_id == $siswa->id)
                                            || ($siswa->siswa_id && $k->siswa_id && $k->siswa_id == $siswa->siswa_id)
                                            || strtolower(trim((string) $k->nama_siswa)) === strtolower(trim((string) $siswa->name));
                                    })->values();

                                    $isSubmitted = $tugasSiswaIni->count() > 0;

                                    $savedP = $k13PengetahuanList->filter(function ($r) use ($siswa) {
                                        return ($r->user_id && $r->user_id == $siswa->id)
                                            || ($siswa->siswa_id && $r->siswa_id && $r->siswa_id == $siswa->siswa_id)
                                            || strtolower(trim((string) $r->nama_siswa)) === strtolower(trim((string) $siswa->name));
                                    })->sortByDesc(function ($r) {
                                        $hasScore = ($r->nilai_akhir !== null && $r->nilai_akhir !== '') ? 1 : 0;
                                        return sprintf('%s_%d_%010d', (string) ($r->updated_at ?? ''), $hasScore, (int) $r->id);
                                    })->first();
                                    $jsonP = ($savedP && !empty($savedP->rincian_kd)) ? json_decode($savedP->rincian_kd, true) : [];

                                    $nilaiLamaP = $savedP && $savedP->nilai_akhir !== null
                                        ? rtrim(rtrim(number_format((float) $savedP->nilai_akhir, 2), '0'), '.')
                                        : '';

                                    $jumlahKdDinilaiP = 0;
                                    if (!empty($jsonP['kd']) && is_array($jsonP['kd'])) {
                                        foreach ($jsonP['kd'] as $kdItemP) {
                                            if (isset($kdItemP['nilai_kd']) && $kdItemP['nilai_kd'] !== '' && is_numeric($kdItemP['nilai_kd'])) {
                                                $jumlahKdDinilaiP++;
                                            }
                                        }
                                    }

                                    $savedK = $k13KeterampilanList->filter(function ($r) use ($siswa) {
                                        return ($r->user_id && $r->user_id == $siswa->id)
                                            || ($siswa->siswa_id && $r->siswa_id && $r->siswa_id == $siswa->siswa_id)
                                            || strtolower(trim((string) $r->nama_siswa)) === strtolower(trim((string) $siswa->name));
                                    })->sortByDesc(function ($r) {
                                        $hasScore = ($r->nilai_akhir !== null && $r->nilai_akhir !== '') ? 1 : 0;
                                        return sprintf('%s_%d_%010d', (string) ($r->updated_at ?? ''), $hasScore, (int) $r->id);
                                    })->first();
                                    $jsonK = ($savedK && !empty($savedK->rincian_kd)) ? json_decode($savedK->rincian_kd, true) : [];

                                    $nilaiLamaK = $savedK && $savedK->nilai_akhir !== null
                                        ? rtrim(rtrim(number_format((float) $savedK->nilai_akhir, 2), '0'), '.')
                                        : '';

                                    $jumlahKdDinilaiK = 0;
                                    if (!empty($jsonK['kd']) && is_array($jsonK['kd'])) {
                                        foreach ($jsonK['kd'] as $kdItemK) {
                                            if (isset($kdItemK['nilai_kd']) && $kdItemK['nilai_kd'] !== '' && is_numeric($kdItemK['nilai_kd'])) {
                                                $jumlahKdDinilaiK++;
                                            }
                                        }
                                    }
                                @endphp
                                
                                <tr class="hover:bg-blue-50/20 transition-colors group"
                                    x-data="{
                                        nilaiP: '{{ $nilaiLamaP }}',
                                        nilaiK: '{{ $nilaiLamaK }}',
                                        kdCountP: {{ $jumlahKdDinilaiP }},
                                        kdCountK: {{ $jumlahKdDinilaiK }}
                                    }"
                                    @sync-nilai-k13.window="if ($event.detail.idx === {{ $index }}) {
                                        nilaiP = $event.detail.nasP;
                                        nilaiK = $event.detail.raporK;
                                        if ($event.detail.kdCountP !== undefined) kdCountP = $event.detail.kdCountP;
                                        if ($event.detail.kdCountK !== undefined) kdCountK = $event.detail.kdCountK;
                                    }">

                                    <input type="hidden" name="penilaian[{{ $index }}][siswa_id]" value="{{ $siswa->siswa_id ?? '' }}">
                                    <input type="hidden" name="penilaian[{{ $index }}][user_id]" value="{{ $siswa->id }}">
                                    <input type="hidden" name="penilaian[{{ $index }}][nama_siswa]" value="{{ $siswa->name }}">
                                    
                                    <!-- Hidden Input yang tetap menyinkronkan kedua nilai akhir (NP dan NK) saat Simpan Penilaian -->
                                    <input type="hidden" id="p_nas_{{ $index }}" name="penilaian[{{ $index }}][pengetahuan][nas]" x-model="nilaiP">
                                    <input type="hidden" id="k_rapor_{{ $index }}" name="penilaian[{{ $index }}][keterampilan][nilai_rapor]" x-model="nilaiK">

                                    <td class="py-4 px-6 text-center text-sm font-bold text-slate-400">{{ $index + 1 }}</td>
                                    <td class="py-4 px-6">
                                        <p class="font-black text-slate-800 text-sm group-hover:text-blue-600 transition-colors">{{ $siswa->name }}</p>
                                        <p class="text-[10px] text-slate-400 font-mono mt-0.5">{{ $siswa->username }}</p>
                                    </td>
                                    
                                    <!-- STATUS & TUGAS SISWA DENGAN NILAI TERAKHIR NP vs NK -->
                                    <td class="py-4 px-6 text-center">
                                        @if($isSubmitted)
                                            <div class="flex flex-col items-center gap-1.5">
                                                <div class="inline-flex items-center gap-1.5 bg-emerald-50 text-emerald-600 border border-emerald-200 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider shadow-sm">
                                                    <i class="fas fa-check-circle"></i> Selesai ({{ $tugasSiswaIni->count() }})
                                                </div>
                                                @foreach($tugasSiswaIni as $tugasLoopIdx => $kiriman)
                                                    @php
                                                        $isTugas = !empty($kiriman->tugas_id) || stripos($kiriman->judul_tugas, 'tugas') !== false;
                                                        $fileUrl = route('guru.pengumpulan-tugas.file', $kiriman->id);
                                                        $hariKiriman = $jadwalHariMap[(int) $kiriman->jadwal_id] ?? null;

                                                        // Pemetaan NP
                                                        $mapP = $jsonP['tugas_map'][(string) $kiriman->id] ?? null;
                                                        $kdP = (string) ($mapP['kd'] ?? ($kiriman->kd_pengetahuan ?: '1'));

                                                        if ($mapP && isset($mapP['slot'])) {
                                                            $slotP = (string) $mapP['slot'];
                                                        } elseif (!empty($kiriman->slot_pengetahuan)) {
                                                            $slotP = (string) $kiriman->slot_pengetahuan;
                                                        } else {
                                                            $usedPbSlots = array_keys(array_filter($jsonP['kd'][$kdP]['pb'] ?? [], fn($v) => $v !== '' && $v !== null));
                                                            $slotP = '1';
                                                            for ($s = 1; $s <= 10; $s++) {
                                                                if (!in_array((string) $s, array_map('strval', $usedPbSlots), true)) {
                                                                    $slotP = (string) $s;
                                                                    break;
                                                                }
                                                            }
                                                        }

                                                        $hasGradedP = ($mapP !== null) || ($kiriman->nilai_pengetahuan !== null && $kiriman->nilai_pengetahuan !== '');
                                                        $gridValP = $hasGradedP ? ($jsonP['kd'][$kdP]['pb'][$slotP] ?? null) : null;
                                                        $rawNilaiP = ($gridValP !== null && $gridValP !== '')
                                                            ? $gridValP
                                                            : ($kiriman->nilai_pengetahuan ?? null);

                                                        // Pemetaan NK
                                                        $mapK = $jsonK['tugas_map'][(string) $kiriman->id] ?? null;
                                                        $kdK = (string) ($mapK['kd'] ?? ($kiriman->kd_keterampilan ?: '1'));
                                                        $aspekK = (string) ($mapK['aspek'] ?? ($kiriman->aspek_keterampilan ?: 'produk'));

                                                        if ($mapK && isset($mapK['slot'])) {
                                                            $slotK = (string) $mapK['slot'];
                                                        } elseif (!empty($kiriman->slot_keterampilan)) {
                                                            $slotK = (string) $kiriman->slot_keterampilan;
                                                        } else {
                                                            $usedKSlots = array_keys(array_filter($jsonK['kd'][$kdK][$aspekK] ?? [], fn($v) => $v !== '' && $v !== null));
                                                            $slotK = '1';
                                                            for ($s = 1; $s <= 5; $s++) {
                                                                if (!in_array((string) $s, array_map('strval', $usedKSlots), true)) {
                                                                    $slotK = (string) $s;
                                                                    break;
                                                                }
                                                            }
                                                        }

                                                        $hasGradedK = ($mapK !== null) || ($kiriman->nilai_keterampilan !== null && $kiriman->nilai_keterampilan !== '');
                                                        $gridValK = $hasGradedK ? ($jsonK['kd'][$kdK][$aspekK][$slotK] ?? null) : null;
                                                        $rawNilaiK = ($gridValK !== null && $gridValK !== '')
                                                            ? $gridValK
                                                            : ($kiriman->nilai_keterampilan ?? null);

                                                        $nilaiKirimanP = ($rawNilaiP !== null && $rawNilaiP !== '')
                                                            ? rtrim(rtrim(number_format((float) $rawNilaiP, 2), '0'), '.')
                                                            : '';
                                                        $nilaiKirimanK = ($rawNilaiK !== null && $rawNilaiK !== '')
                                                            ? rtrim(rtrim(number_format((float) $rawNilaiK, 2), '0'), '.')
                                                            : '';

                                                        $catatanP = $kiriman->catatan_pengetahuan ?? '';
                                                        $catatanK = $kiriman->catatan_keterampilan ?? '';
                                                    @endphp
                                                    <div class="flex items-center gap-1 w-full max-w-[330px]">
                                                        <button type="button"
                                                                onclick="openPreviewModal('{{ $fileUrl }}', '{{ addslashes($kiriman->judul_tugas) }}')"
                                                                class="flex-1 inline-flex items-center justify-between gap-2 px-3 py-1.5 rounded-xl {{ $isTugas ? 'bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-900 border border-emerald-200' }} text-[10px] font-extrabold transition-colors cursor-pointer min-w-0"
                                                                title="Pratinjau file tugas{{ $hariKiriman ? ' (Jadwal Hari ' . $hariKiriman . ')' : '' }}">
                                                            <div class="flex items-center gap-1.5 min-w-0">
                                                                <i class="{{ $isTugas ? 'fas fa-tasks text-amber-600' : 'fas fa-book text-emerald-600' }} shrink-0"></i>
                                                                <span class="truncate">{{ $kiriman->judul_tugas }}</span>
                                                            </div>

                                                            <!-- Badge Skor NP Terakhir saat tab Pengetahuan aktif -->
                                                            <span x-show="tabNilai === 'pengetahuan'">
                                                                @if($nilaiKirimanP !== '')
                                                                    <span class="px-1.5 py-0.5 rounded bg-indigo-600 text-white text-[9px] font-black shrink-0" title="Nilai Pengetahuan (PB {{ $slotP }} • KD {{ $kdP }})">
                                                                        NP: {{ $nilaiKirimanP }}
                                                                    </span>
                                                                @else
                                                                    <i class="fas fa-eye text-slate-400 ml-1 shrink-0"></i>
                                                                @endif
                                                            </span>

                                                            <!-- Badge Skor NK Terakhir saat tab Keterampilan aktif -->
                                                            <span x-show="tabNilai === 'keterampilan'" style="display: none;">
                                                                @if($nilaiKirimanK !== '')
                                                                    <span class="px-1.5 py-0.5 rounded bg-emerald-600 text-white text-[9px] font-black shrink-0" title="Nilai Keterampilan ({{ ucfirst($aspekK) }} P{{ $slotK }} • KD {{ $kdK }})">
                                                                        NK: {{ $nilaiKirimanK }}
                                                                    </span>
                                                                @else
                                                                    <i class="fas fa-eye text-slate-400 ml-1 shrink-0"></i>
                                                                @endif
                                                            </span>
                                                        </button>

                                                        <!-- Tombol Nilai / Edit Khusus NP (saat tab Pengetahuan aktif) -->
                                                        <button x-show="tabNilai === 'pengetahuan'"
                                                                type="button"
                                                                data-action="{{ route('guru.pengumpulan-tugas.nilai', $kiriman->id) }}"
                                                                data-siswa="{{ $siswa->name }}"
                                                                data-judul="{{ $kiriman->judul_tugas }}"
                                                                data-file-url="{{ $fileUrl }}"
                                                                data-catatan-siswa="{{ $kiriman->catatan_siswa ?? '' }}"
                                                                data-mode="pengetahuan"
                                                                data-nilai-p="{{ $nilaiKirimanP }}"
                                                                data-nilai-k="{{ $nilaiKirimanK }}"
                                                                data-catatan-p="{{ $catatanP }}"
                                                                data-catatan-k="{{ $catatanK }}"
                                                                data-kd-p="{{ $kdP }}"
                                                                data-kd-k="{{ $kdK }}"
                                                                data-slot-p="{{ $slotP }}"
                                                                data-aspek-k="{{ $aspekK }}"
                                                                data-slot-k="{{ $slotK }}"
                                                                onclick="openNilaiTugasModal(this)"
                                                                class="px-2.5 h-7 rounded-lg {{ $nilaiKirimanP !== '' ? 'bg-indigo-600 hover:bg-indigo-700' : 'bg-indigo-500 hover:bg-indigo-600' }} text-white text-[10px] font-black inline-flex items-center justify-center gap-1 transition-colors shadow-sm shrink-0 cursor-pointer"
                                                                title="Beri / Edit Nilai Pengetahuan (NP)">
                                                            <i class="fas fa-star text-[9px]"></i>
                                                            <span>{{ $nilaiKirimanP !== '' ? 'Edit NP' : 'Nilai NP' }}</span>
                                                        </button>

                                                        <!-- Tombol Nilai / Edit Khusus NK (saat tab Keterampilan aktif) -->
                                                        <button x-show="tabNilai === 'keterampilan'"
                                                                style="display: none;"
                                                                type="button"
                                                                data-action="{{ route('guru.pengumpulan-tugas.nilai', $kiriman->id) }}"
                                                                data-siswa="{{ $siswa->name }}"
                                                                data-judul="{{ $kiriman->judul_tugas }}"
                                                                data-file-url="{{ $fileUrl }}"
                                                                data-catatan-siswa="{{ $kiriman->catatan_siswa ?? '' }}"
                                                                data-mode="keterampilan"
                                                                data-nilai-p="{{ $nilaiKirimanP }}"
                                                                data-nilai-k="{{ $nilaiKirimanK }}"
                                                                data-catatan-p="{{ $catatanP }}"
                                                                data-catatan-k="{{ $catatanK }}"
                                                                data-kd-p="{{ $kdP }}"
                                                                data-kd-k="{{ $kdK }}"
                                                                data-slot-p="{{ $slotP }}"
                                                                data-aspek-k="{{ $aspekK }}"
                                                                data-slot-k="{{ $slotK }}"
                                                                onclick="openNilaiTugasModal(this)"
                                                                class="px-2.5 h-7 rounded-lg {{ $nilaiKirimanK !== '' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-emerald-500 hover:bg-emerald-600' }} text-white text-[10px] font-black inline-flex items-center justify-center gap-1 transition-colors shadow-sm shrink-0 cursor-pointer"
                                                                title="Beri / Edit Nilai Keterampilan (NK)">
                                                            <i class="fas fa-star text-[9px]"></i>
                                                            <span>{{ $nilaiKirimanK !== '' ? 'Edit NK' : 'Nilai NK' }}</span>
                                                        </button>

                                                        <button type="button"
                                                                onclick="openDeleteModal('{{ route('guru.pengumpulan-tugas.hapus', $kiriman->id) }}', 'kiriman tugas siswa')"
                                                                class="w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-500 text-rose-500 hover:text-white flex items-center justify-center transition-colors shadow-sm shrink-0 cursor-pointer"
                                                                title="Hapus kiriman siswa & reset nilainya">
                                                            <i class="fas fa-trash-alt text-[10px]"></i>
                                                        </button>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <div class="inline-flex items-center gap-1.5 bg-rose-50 text-rose-600 border border-rose-200 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider shadow-sm">
                                                <i class="fas fa-times-circle"></i> Belum Mengumpulkan
                                            </div>
                                        @endif
                                    </td>

                                    <!-- RINGKASAN CAPAIAN NP / NK, PREDIKAT & KETERHUBUNGAN E-RAPOR -->
                                    <td class="py-4 px-4 text-center">
                                        <!-- TAB 1: RINGKASAN CAPAIAN NP -->
                                        <div x-show="tabNilai === 'pengetahuan'" class="flex flex-col items-center justify-center gap-1.5">
                                            <template x-if="nilaiP !== ''">
                                                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-indigo-50/80 border border-indigo-200/80">
                                                    <div class="text-left">
                                                        <span class="block text-[9px] font-black uppercase tracking-wider text-indigo-400 leading-none">Nilai Akhir NP</span>
                                                        <span class="text-base font-black text-indigo-700 leading-tight" x-text="nilaiP"></span>
                                                    </div>
                                                    <span class="w-8 h-8 rounded-lg text-xs font-black border flex items-center justify-center shrink-0"
                                                          :class="getColor(getPredikat(nilaiP))"
                                                          x-text="getPredikat(nilaiP)">-</span>
                                                    <span class="px-2 py-1 rounded-lg text-[9px] font-black uppercase tracking-wide border"
                                                          :class="isTuntas(nilaiP) ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200'"
                                                          x-text="isTuntas(nilaiP) ? 'Tuntas' : 'Belum Tuntas'"></span>
                                                </div>
                                            </template>
                                            <template x-if="nilaiP === ''">
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200/80 text-[11px] font-bold text-slate-400">
                                                    <i class="fas fa-minus-circle text-[10px]"></i> Belum Ada Nilai NP
                                                </span>
                                            </template>
                                            <div class="flex items-center justify-center gap-2 text-[10px] font-bold text-slate-400">
                                                <span><i class="fas fa-layer-group text-indigo-400 mr-0.5"></i> <span x-text="kdCountP"></span>/5 KD</span>
                                                <span>•</span>
                                                <span class="text-emerald-600">NK: <strong x-text="nilaiK !== '' ? nilaiK : '-'"></strong></span>
                                            </div>
                                        </div>

                                        <!-- TAB 2: RINGKASAN CAPAIAN NK -->
                                        <div x-show="tabNilai === 'keterampilan'" style="display: none;" class="flex flex-col items-center justify-center gap-1.5">
                                            <template x-if="nilaiK !== ''">
                                                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-emerald-50/80 border border-emerald-200/80">
                                                    <div class="text-left">
                                                        <span class="block text-[9px] font-black uppercase tracking-wider text-emerald-500 leading-none">Nilai Akhir NK</span>
                                                        <span class="text-base font-black text-emerald-700 leading-tight" x-text="nilaiK"></span>
                                                    </div>
                                                    <span class="w-8 h-8 rounded-lg text-xs font-black border flex items-center justify-center shrink-0"
                                                          :class="getColor(getPredikat(nilaiK))"
                                                          x-text="getPredikat(nilaiK)">-</span>
                                                    <span class="px-2 py-1 rounded-lg text-[9px] font-black uppercase tracking-wide border"
                                                          :class="isTuntas(nilaiK) ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200'"
                                                          x-text="isTuntas(nilaiK) ? 'Tuntas' : 'Belum Tuntas'"></span>
                                                </div>
                                            </template>
                                            <template x-if="nilaiK === ''">
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200/80 text-[11px] font-bold text-slate-400">
                                                    <i class="fas fa-minus-circle text-[10px]"></i> Belum Ada Nilai NK
                                                </span>
                                            </template>
                                            <div class="flex items-center justify-center gap-2 text-[10px] font-bold text-slate-400">
                                                <span><i class="fas fa-layer-group text-emerald-500 mr-0.5"></i> <span x-text="kdCountK"></span>/5 KD</span>
                                                <span>•</span>
                                                <span class="text-indigo-600">NP: <strong x-text="nilaiP !== '' ? nilaiP : '-'"></strong></span>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- TOMBOL RINCIAN KD SESUAI TAB -->
                                    <td class="py-4 px-6 text-center">
                                        <button x-show="tabNilai === 'pengetahuan'" type="button" @click="detailKdIndex = {{ $index }}"
                                                class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black shadow-md shadow-indigo-600/20 transition-all inline-flex items-center gap-2 cursor-pointer">
                                            <i class="fas fa-edit text-amber-300"></i>
                                            <span>Rincian KD (NP)</span>
                                        </button>
                                        <button x-show="tabNilai === 'keterampilan'" style="display: none;" type="button" @click="detailKdIndex = {{ $index }}"
                                                class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black shadow-md shadow-emerald-600/20 transition-all inline-flex items-center gap-2 cursor-pointer">
                                            <i class="fas fa-edit text-amber-200"></i>
                                            <span>Rincian KD (NK)</span>
                                        </button>
                                    </td>
                                </tr>

                                <!-- =============================================================== -->
                                <!-- MODAL RINCIAN KD (SEMUA INPUT TERHUBUNG KE formSimpanPenilaian) -->
                                <!-- =============================================================== -->
                                <template x-teleport="body">
                                    <div x-show="detailKdIndex === {{ $index }}" style="display: none;"
                                         class="fixed inset-0 z-[120] flex items-center justify-center p-4">
                                        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" @click="detailKdIndex = null"></div>

                                        <div class="bg-white rounded-3xl shadow-2xl w-full max-w-7xl relative z-10 overflow-hidden flex flex-col max-h-[92vh]"
                                             x-data="{ modalNasP: '{{ $nilaiLamaP }}', modalRaporK: '{{ $nilaiLamaK }}' }"
                                             @sync-nilai-k13.window="if ($event.detail.idx === {{ $index }}) { modalNasP = $event.detail.nasP; modalRaporK = $event.detail.raporK; }">
                                            <div class="px-6 py-4 bg-slate-800 text-white flex items-center justify-between gap-4 shrink-0">
                                                <div>
                                                    <span class="px-2.5 py-0.5 rounded bg-amber-400 text-slate-950 text-[10px] font-black uppercase">
                                                        SD SWASTA GEMBALA BAIK I PONTIANAK
                                                    </span>
                                                    <h3 class="text-sm sm:text-base font-black mt-1">
                                                        <span x-text="tabNilai === 'pengetahuan' ? 'INPUT &amp; RINCIAN NP (NILAI PENGETAHUAN)' : 'INPUT &amp; RINCIAN NK (NILAI KETERAMPILAN)'"></span>
                                                        — {{ $siswa->name }} ({{ $namaMapelEval }} • Kelas {{ $namaKelas }})
                                                    </h3>
                                                </div>
                                                <button type="button" @click="detailKdIndex = null"
                                                        class="w-9 h-9 rounded-xl bg-white/10 hover:bg-rose-500 text-white flex items-center justify-center cursor-pointer">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </div>

                                            <div class="p-6 overflow-y-auto space-y-4 bg-slate-50/70">
                                                <!-- TABEL KD NP (KD 1 s.d. 5) -->
                                                <div x-show="tabNilai === 'pengetahuan'" class="space-y-4">
                                                    <div class="overflow-x-auto bg-white rounded-2xl border border-slate-200 shadow-sm p-3">
                                                        <table class="w-full text-xs border-collapse" x-data="{}">
                                                            <thead>
                                                                <tr class="bg-amber-400 text-slate-950 font-black uppercase text-center">
                                                                    <th rowspan="2" class="border border-amber-500 px-4 py-3 w-20">KD</th>
                                                                    <th colspan="10" class="border border-amber-500 px-3 py-2 text-sm">PENILAIAN HARIAN (PB 1 s.d. 10)</th>
                                                                    <th rowspan="2" class="border border-amber-500 px-3 py-2 bg-amber-300 w-20">NPH</th>
                                                                    <th rowspan="2" class="border border-amber-500 px-3 py-2 w-20">NPTS</th>
                                                                    <th rowspan="2" class="border border-amber-500 px-3 py-2 w-20">NPAS</th>
                                                                    <th rowspan="2" class="border border-amber-500 px-4 py-2 bg-amber-300 w-24">NILAI KD</th>
                                                                    <th rowspan="2" class="border border-amber-500 px-4 py-2 bg-amber-400 w-24">PREDIKAT</th>
                                                                </tr>
                                                                <tr class="bg-amber-300 text-slate-950 font-extrabold text-center">
                                                                    @for($pb = 1; $pb <= 10; $pb++)
                                                                        <th class="border border-amber-500 px-2 py-1.5 text-xs">PB {{ $pb }}</th>
                                                                    @endfor
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @foreach(['1', '2', '3', '4', '5'] as $kdIdx => $kdKode)
                                                                    @php $kdSaved = $jsonP['kd'][$kdKode] ?? []; @endphp
                                                                    <tr class="text-center hover:bg-slate-50">
                                                                        <td class="border border-slate-200 px-3 py-3 font-black bg-slate-100 text-slate-800 text-sm">KD {{ $kdKode }}</td>
                                                                        @for($pb = 1; $pb <= 10; $pb++)
                                                                            <td class="border border-slate-200 p-1.5">
                                                                                <input type="number" min="0" max="100" step="0.01"
                                                                                       form="formSimpanPenilaian"
                                                                                       name="penilaian[{{ $index }}][pengetahuan][kd][{{ $kdKode }}][pb][{{ $pb }}]"
                                                                                       value="{{ $kdSaved['pb'][$pb] ?? '' }}"
                                                                                       oninput="hitungGridPengetahuan({{ $index }})"
                                                                                       class="w-12 py-1.5 text-center font-bold text-slate-800 rounded bg-slate-50 border border-slate-200 focus:bg-indigo-50 focus:border-indigo-500 focus:outline-none p-grid-pb-{{ $index }}-{{ $kdIdx }}">
                                                                            </td>
                                                                        @endfor
                                                                        <td class="border border-slate-200 p-1 bg-slate-50">
                                                                            <input type="number" readonly id="p_grid_nph_{{ $index }}_{{ $kdIdx }}"
                                                                                   form="formSimpanPenilaian"
                                                                                   name="penilaian[{{ $index }}][pengetahuan][kd][{{ $kdKode }}][nph]"
                                                                                   value="{{ $kdSaved['nph'] ?? '' }}"
                                                                                   class="w-14 py-1.5 text-center font-black text-indigo-700 bg-transparent focus:outline-none">
                                                                        </td>
                                                                        <td class="border border-slate-200 p-1">
                                                                            <input type="number" min="0" max="100" step="0.01" id="p_grid_npts_{{ $index }}_{{ $kdIdx }}"
                                                                                   form="formSimpanPenilaian"
                                                                                   name="penilaian[{{ $index }}][pengetahuan][kd][{{ $kdKode }}][npts]"
                                                                                   value="{{ $kdSaved['npts'] ?? '' }}"
                                                                                   oninput="hitungGridPengetahuan({{ $index }})"
                                                                                   class="w-14 py-1.5 text-center font-bold text-slate-800 rounded border border-slate-200 focus:border-indigo-500 focus:outline-none">
                                                                        </td>
                                                                        <td class="border border-slate-200 p-1">
                                                                            <input type="number" min="0" max="100" step="0.01" id="p_grid_npas_{{ $index }}_{{ $kdIdx }}"
                                                                                   form="formSimpanPenilaian"
                                                                                   name="penilaian[{{ $index }}][pengetahuan][kd][{{ $kdKode }}][npas]"
                                                                                   value="{{ $kdSaved['npas'] ?? '' }}"
                                                                                   oninput="hitungGridPengetahuan({{ $index }})"
                                                                                   class="w-14 py-1.5 text-center font-bold text-slate-800 rounded border border-slate-200 focus:border-indigo-500 focus:outline-none">
                                                                        </td>
                                                                        <td class="border border-slate-200 p-1 bg-indigo-50/70">
                                                                            <input type="number" readonly id="p_grid_nkd_{{ $index }}_{{ $kdIdx }}"
                                                                                   form="formSimpanPenilaian"
                                                                                   name="penilaian[{{ $index }}][pengetahuan][kd][{{ $kdKode }}][nilai_kd]"
                                                                                   value="{{ $kdSaved['nilai_kd'] ?? '' }}"
                                                                                   class="w-16 py-1.5 text-center font-black text-indigo-900 bg-transparent focus:outline-none">
                                                                        </td>
                                                                        <td class="border border-slate-200 p-2 bg-slate-50 text-center">
                                                                            @php
                                                                                $nkdSavedP = $kdSaved['nilai_kd'] ?? null;
                                                                                $predSavedP = ($nkdSavedP !== null && $nkdSavedP !== '')
                                                                                    ? ($nkdSavedP >= 90 ? 'A' : ($nkdSavedP >= 80 ? 'B' : ($nkdSavedP >= 70 ? 'C' : 'D')))
                                                                                    : '-';
                                                                            @endphp
                                                                            <span id="p_grid_pred_{{ $index }}_{{ $kdIdx }}" 
                                                                                  class="px-2.5 py-1 rounded-lg text-xs font-black border inline-block min-w-[36px]"
                                                                                  :class="getColor('{{ $predSavedP }}')">
                                                                                {{ $predSavedP }}
                                                                            </span>
                                                                        </td>
                                                                    </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-extrabold text-slate-700 mb-1">Deskripsi Capaian NP (Rapor)</label>
                                                        <textarea form="formSimpanPenilaian" name="penilaian[{{ $index }}][pengetahuan][deskripsi]" rows="2"
                                                                  placeholder="Tuliskan deskripsi capaian NP siswa..."
                                                                  class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-medium text-slate-700 focus:outline-none focus:border-indigo-500">{{ $savedP->deskripsi ?? '' }}</textarea>
                                                    </div>
                                                </div>

                                                <!-- TABEL KD NK (KD 1 s.d. 5) -->
                                                <div x-show="tabNilai === 'keterampilan'" class="space-y-4">
                                                    <div class="overflow-x-auto bg-white rounded-2xl border border-slate-200 shadow-sm p-3">
                                                        <table class="w-full text-xs border-collapse">
                                                            <thead>
                                                                <tr class="bg-amber-400 text-slate-950 font-black uppercase text-center">
                                                                    <th rowspan="2" class="border border-amber-500 px-4 py-3 w-20">KD</th>
                                                                    <th colspan="5" class="border border-amber-500 px-2 py-2">Produk (1)</th>
                                                                    <th colspan="5" class="border border-amber-500 px-2 py-2">Praktik (2)</th>
                                                                    <th colspan="5" class="border border-amber-500 px-2 py-2">Proyek (3)</th>
                                                                    <th colspan="3" class="border border-amber-500 px-2 py-2 bg-amber-300">Optimum</th>
                                                                    <th rowspan="2" class="border border-amber-500 px-3 py-2 bg-amber-300 w-24">Nilai KD</th>
                                                                    <th rowspan="2" class="border border-amber-500 px-4 py-2 bg-amber-400 w-24">PREDIKAT</th>
                                                                </tr>
                                                                <tr class="bg-amber-300 text-slate-950 font-extrabold text-center">
                                                                    @for($i = 1; $i <= 5; $i++) <th class="border border-amber-500 px-1 py-1">P{{$i}}</th> @endfor
                                                                    @for($i = 1; $i <= 5; $i++) <th class="border border-amber-500 px-1 py-1">P{{$i}}</th> @endfor
                                                                    @for($i = 1; $i <= 5; $i++) <th class="border border-amber-500 px-1 py-1">P{{$i}}</th> @endfor
                                                                    <th class="border border-amber-500 px-1 py-1">Opt 1</th>
                                                                    <th class="border border-amber-500 px-1 py-1">Opt 2</th>
                                                                    <th class="border border-amber-500 px-1 py-1">Opt 3</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @foreach(['1', '2', '3', '4', '5'] as $kdIdx => $kdKode)
                                                                    @php $kdSavedK = $jsonK['kd'][$kdKode] ?? []; @endphp
                                                                    <tr class="text-center hover:bg-slate-50">
                                                                        <td class="border border-slate-200 px-3 py-3 font-black bg-slate-100 text-slate-800 text-sm">KD {{ $kdKode }}</td>
                                                                        @for($pb = 1; $pb <= 5; $pb++)
                                                                            <td class="border border-slate-200 p-1">
                                                                                <input type="number" min="0" max="100" step="0.01" form="formSimpanPenilaian" name="penilaian[{{ $index }}][keterampilan][kd][{{ $kdKode }}][produk][{{ $pb }}]" value="{{ $kdSavedK['produk'][$pb] ?? '' }}" oninput="hitungGridKeterampilan({{ $index }})" class="w-10 py-1 text-center font-bold border border-slate-200 rounded k-prod-{{ $index }}-{{ $kdIdx }}">
                                                                            </td>
                                                                        @endfor
                                                                        @for($pb = 1; $pb <= 5; $pb++)
                                                                            <td class="border border-slate-200 p-1">
                                                                                <input type="number" min="0" max="100" step="0.01" form="formSimpanPenilaian" name="penilaian[{{ $index }}][keterampilan][kd][{{ $kdKode }}][praktik][{{ $pb }}]" value="{{ $kdSavedK['praktik'][$pb] ?? '' }}" oninput="hitungGridKeterampilan({{ $index }})" class="w-10 py-1 text-center font-bold border border-slate-200 rounded k-prak-{{ $index }}-{{ $kdIdx }}">
                                                                            </td>
                                                                        @endfor
                                                                        @for($pb = 1; $pb <= 5; $pb++)
                                                                            <td class="border border-slate-200 p-1">
                                                                                <input type="number" min="0" max="100" step="0.01" form="formSimpanPenilaian" name="penilaian[{{ $index }}][keterampilan][kd][{{ $kdKode }}][proyek][{{ $pb }}]" value="{{ $kdSavedK['proyek'][$pb] ?? '' }}" oninput="hitungGridKeterampilan({{ $index }})" class="w-10 py-1 text-center font-bold border border-slate-200 rounded k-proy-{{ $index }}-{{ $kdIdx }}">
                                                                            </td>
                                                                        @endfor
                                                                        <td class="border border-slate-200 p-1 bg-slate-50"><input type="number" readonly form="formSimpanPenilaian" id="k_grid_opt1_{{ $index }}_{{ $kdIdx }}" name="penilaian[{{ $index }}][keterampilan][kd][{{ $kdKode }}][opt1]" value="{{ $kdSavedK['opt1'] ?? '' }}" class="w-11 py-1 text-center font-black text-emerald-700 bg-transparent"></td>
                                                                        <td class="border border-slate-200 p-1 bg-slate-50"><input type="number" readonly form="formSimpanPenilaian" id="k_grid_opt2_{{ $index }}_{{ $kdIdx }}" name="penilaian[{{ $index }}][keterampilan][kd][{{ $kdKode }}][opt2]" value="{{ $kdSavedK['opt2'] ?? '' }}" class="w-11 py-1 text-center font-black text-emerald-700 bg-transparent"></td>
                                                                        <td class="border border-slate-200 p-1 bg-slate-50"><input type="number" readonly form="formSimpanPenilaian" id="k_grid_opt3_{{ $index }}_{{ $kdIdx }}" name="penilaian[{{ $index }}][keterampilan][kd][{{ $kdKode }}][opt3]" value="{{ $kdSavedK['opt3'] ?? '' }}" class="w-11 py-1 text-center font-black text-emerald-700 bg-transparent"></td>
                                                                        <td class="border border-slate-200 p-1 bg-emerald-50/70"><input type="number" readonly form="formSimpanPenilaian" id="k_grid_nkd_{{ $index }}_{{ $kdIdx }}" name="penilaian[{{ $index }}][keterampilan][kd][{{ $kdKode }}][nilai_kd]" value="{{ $kdSavedK['nilai_kd'] ?? '' }}" class="w-14 py-1 text-center font-black text-emerald-900 bg-transparent"></td>
                                                                        <td class="border border-slate-200 p-2 bg-slate-50 text-center">
                                                                            @php
                                                                                $nkdSavedK = $kdSavedK['nilai_kd'] ?? null;
                                                                                $predSavedK = ($nkdSavedK !== null && $nkdSavedK !== '')
                                                                                    ? ($nkdSavedK >= 90 ? 'A' : ($nkdSavedK >= 80 ? 'B' : ($nkdSavedK >= 70 ? 'C' : 'D')))
                                                                                    : '-';
                                                                            @endphp
                                                                            <span id="k_grid_pred_{{ $index }}_{{ $kdIdx }}" 
                                                                                  class="px-2.5 py-1 rounded-lg text-xs font-black border inline-block min-w-[36px]"
                                                                                  :class="getColor('{{ $predSavedK }}')">
                                                                                {{ $predSavedK }}
                                                                            </span>
                                                                        </td>
                                                                    </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-extrabold text-slate-700 mb-1">Deskripsi Capaian NK (Rapor)</label>
                                                        <textarea form="formSimpanPenilaian" name="penilaian[{{ $index }}][keterampilan][deskripsi]" rows="2"
                                                                  placeholder="Tuliskan deskripsi capaian NK siswa..."
                                                                  class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-medium text-slate-700 focus:outline-none focus:border-emerald-500">{{ $savedK->deskripsi ?? '' }}</textarea>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="px-6 py-4 bg-white border-t border-slate-100 flex flex-wrap items-center justify-between gap-3 shrink-0">
                                                <div class="flex items-center gap-2 text-xs font-extrabold">
                                                    <span class="text-slate-500">Nilai Akhir Otomatis:</span>
                                                    <span x-show="tabNilai === 'pengetahuan'" class="px-3 py-1 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                        NP: <strong x-text="modalNasP !== '' ? modalNasP : '-'"></strong>
                                                    </span>
                                                    <span x-show="tabNilai === 'keterampilan'" class="px-3 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                        NK: <strong x-text="modalRaporK !== '' ? modalRaporK : '-'"></strong>
                                                    </span>
                                                </div>

                                                <div class="flex items-center gap-2.5">
                                                    <button type="button" @click="detailKdIndex = null"
                                                            class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-extrabold cursor-pointer">
                                                        Tutup Modal
                                                    </button>
                                                    <button type="submit" form="formSimpanPenilaian"
                                                            class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-extrabold shadow-md flex items-center gap-2 cursor-pointer">
                                                        <i class="fas fa-save"></i> Simpan Penilaian
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="py-16 flex flex-col items-center justify-center text-center bg-white flex-1">
                    <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center border-2 border-slate-100 mb-4">
                        <i class="fas fa-users-slash text-3xl text-slate-300"></i>
                    </div>
                    <h3 class="font-black text-slate-700 text-lg mb-1">Kelas Masih Kosong</h3>
                    <p class="text-slate-500 text-sm">Belum ada siswa yang terdaftar di kelas ini.</p>
                </div>
            @endif
        </form>

    @endif
</div>

<!-- ========================================================= -->
<!-- MODAL PENILAIAN FILE TUGAS SISWA (NP / NK + TARGET SLOT)  -->
<!-- ========================================================= -->
<div id="nilaiTugasModal" class="fixed inset-0 z-[135] flex items-center justify-center hidden opacity-0 transition-opacity duration-300">
    <div class="absolute inset-0 bg-slate-900/70 backdrop-blur-sm" onclick="closeNilaiTugasModal()"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg mx-4 relative z-20 overflow-hidden flex flex-col max-h-[92vh] transform scale-95 transition-all duration-300" id="nilaiTugasModalContent">
        <div id="nilaiTugasModalHeader" class="px-6 py-4 bg-gradient-to-r from-indigo-600 to-blue-600 text-white flex items-center justify-between gap-4 shrink-0 transition-colors">
            <div>
                <p id="nilaiTugasModalSubHeader" class="text-[10px] font-black uppercase tracking-wider text-indigo-100">Evaluasi Kiriman Tugas — NP (Pengetahuan)</p>
                <h3 id="nilaiTugasModalJudul" class="text-sm sm:text-base font-black mt-0.5">Penilaian Tugas</h3>
            </div>
            <button type="button" onclick="closeNilaiTugasModal()" class="w-9 h-9 rounded-xl bg-white/15 hover:bg-rose-500 text-white flex items-center justify-center cursor-pointer transition-colors">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <form id="formNilaiTugas" method="POST" action="" class="p-6 overflow-y-auto space-y-4">
            @csrf
            <input type="hidden" name="active_tab" id="nilaiTugasActiveTab" value="pengetahuan">

            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[10px] font-black uppercase text-slate-400">Nama Siswa</p>
                    <p id="nilaiTugasModalSiswa" class="text-sm font-black text-slate-800 truncate">-</p>
                    <p id="nilaiTugasModalCatatanSiswa" class="text-[11px] text-slate-500 mt-1 hidden"></p>
                </div>
                <button type="button" id="nilaiTugasModalPreviewBtn"
                        class="px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-extrabold inline-flex items-center gap-1.5 shadow-sm shrink-0 cursor-pointer">
                    <i class="fas fa-eye"></i> Lihat File
                </button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label id="nilaiTugasModalLabelInput" class="block text-xs font-extrabold text-slate-700 mb-1.5">Nilai Pengetahuan / NP (0 - 100) <span class="text-rose-500">*</span></label>
                    <input type="number" name="nilai" id="nilaiTugasModalInput" min="0" max="100" step="0.5" required
                           placeholder="Contoh: 85"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 text-sm font-black text-slate-800 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-extrabold text-slate-700 mb-1.5">Kategori Penilaian Rapor</label>
                    <select name="sinkron_ke" id="nilaiTugasModalSinkron" onchange="switchModalKategoriNilai(this.value)"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-indigo-500 text-xs font-bold text-slate-700 outline-none">
                        <option value="pengetahuan">NP (Nilai Pengetahuan)</option>
                        <option value="keterampilan">NK (Nilai Keterampilan)</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-extrabold text-slate-700 mb-1.5">Target Kompetensi Dasar (KD)</label>
                    <select name="kd_target" id="nilaiTugasModalKdTarget" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-indigo-500 text-xs font-bold text-slate-700 outline-none">
                        <option value="1">Kompetensi Dasar 1 (KD 1)</option>
                        <option value="2">Kompetensi Dasar 2 (KD 2)</option>
                        <option value="3">Kompetensi Dasar 3 (KD 3)</option>
                        <option value="4">Kompetensi Dasar 4 (KD 4)</option>
                        <option value="5">Kompetensi Dasar 5 (KD 5)</option>
                    </select>
                </div>

                <div>
                    <label id="nilaiTugasModalLabelSlot" class="block text-xs font-extrabold text-slate-700 mb-1.5">Target Kolom PB (Tabel KD)</label>
                    <select name="slot_target" id="nilaiTugasModalSlotTarget" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-indigo-500 text-xs font-bold text-slate-700 outline-none">
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-extrabold text-slate-700 mb-1.5">Catatan / Feedback Guru (Tampil di Portal Siswa)</label>
                <textarea name="catatan_guru" id="nilaiTugasModalCatatanGuru" rows="2"
                          placeholder="Contoh: Bagus sekali, jawaban sudah lengkap dan rapi!"
                          class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:border-indigo-500 text-xs font-medium text-slate-700 outline-none"></textarea>
            </div>

            <div class="pt-3 flex items-center justify-end gap-2.5 border-t border-slate-100">
                <button type="button" onclick="closeNilaiTugasModal()"
                        class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-extrabold cursor-pointer">
                    Batal
                </button>
                <button type="submit" id="nilaiTugasModalSubmitBtn"
                        class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold shadow-md inline-flex items-center gap-1.5 cursor-pointer">
                    <i class="fas fa-check-circle"></i> Simpan Nilai NP
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL LIHAT DETAIL & PRATINJAU PENUGASAN SEKOLAH          -->
<!-- ========================================================= -->
<div id="viewTugasModal" class="fixed inset-0 z-[145] flex items-center justify-center hidden opacity-0 transition-opacity duration-300">
    <div class="absolute inset-0 bg-slate-900/70 backdrop-blur-sm" onclick="closeViewTugasModal()"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-4xl mx-4 relative z-20 overflow-hidden flex flex-col max-h-[92vh] transform scale-95 transition-all duration-300" id="viewTugasModalContent">
        <div class="px-6 py-4 bg-slate-800 text-white flex items-center justify-between gap-4 shrink-0">
            <h3 class="text-sm sm:text-base font-black flex items-center gap-2">
                <i class="fas fa-clipboard-list text-amber-400"></i> Detail Penugasan: <span id="viewTugasJudul" class="text-amber-300"></span>
            </h3>
            <div class="flex items-center gap-2">
                <a id="viewTugasNewTabBtn" href="" target="_blank" class="hidden px-3.5 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold inline-flex items-center gap-1.5 transition-colors shadow-sm" title="Buka lampiran di tab baru">
                    <i class="fas fa-external-link-alt text-[10px]"></i> Buka di Tab Baru
                </a>
                <button type="button" onclick="closeViewTugasModal()" class="w-9 h-9 rounded-xl bg-white/10 hover:bg-rose-500 text-white flex items-center justify-center cursor-pointer transition-colors">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>

        <div class="p-6 overflow-y-auto space-y-4 bg-slate-50/70 flex-1">
            <div class="flex flex-wrap items-center gap-3 text-xs font-bold">
                <span class="px-3 py-1.5 rounded-xl bg-blue-50 text-blue-700 border border-blue-200">
                    <i class="fas fa-play-circle mr-1"></i> Mulai: <span id="viewTugasMulai"></span>
                </span>
                <span class="px-3 py-1.5 rounded-xl bg-rose-50 text-rose-700 border border-rose-200">
                    <i class="far fa-clock mr-1"></i> Deadline: <span id="viewTugasTenggat"></span>
                </span>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
                <p class="text-[11px] font-black text-slate-400 uppercase tracking-wider mb-1.5">Instruksi Penugasan</p>
                <p id="viewTugasDeskripsi" class="text-sm text-slate-700 whitespace-pre-line leading-relaxed"></p>
            </div>

            <div id="viewTugasFileWrapper" class="hidden space-y-2">
                <p class="text-[11px] font-black text-slate-500 uppercase tracking-wider">Pratinjau Lampiran Tugas</p>
                <iframe id="viewTugasIframe" src="" class="w-full h-[55vh] rounded-2xl border border-slate-300 bg-white shadow-inner"></iframe>
            </div>

            <div id="viewTugasNoFile" class="hidden p-4 rounded-2xl bg-amber-50/70 border border-amber-200 text-amber-800 text-xs font-bold flex items-center gap-2">
                <i class="fas fa-info-circle text-amber-500"></i>
                <span>Tugas ini tidak memiliki lampiran file (hanya instruksi teks).</span>
            </div>
        </div>

        <div class="px-6 py-4 bg-white border-t border-slate-100 flex justify-between items-center shrink-0">
            <a id="viewTugasDownloadBtn" href="" download class="hidden px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black inline-flex items-center gap-2 shadow-sm">
                <i class="fas fa-download"></i> Unduh Lampiran
            </a>
            <button type="button" onclick="closeViewTugasModal()" class="ml-auto px-6 py-2.5 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-black cursor-pointer">
                Tutup
            </button>
        </div>
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL PRATINJAU TUGAS SISWA (z-[150] DI ATAS MODAL NILAI) -->
<!-- ========================================================= -->
<div id="previewModal" class="fixed inset-0 z-[150] flex items-center justify-center hidden opacity-0 transition-opacity duration-300">
    <div class="absolute inset-0 bg-slate-900/75 backdrop-blur-sm" onclick="closePreviewModal()"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-6xl mx-4 relative z-20 overflow-hidden flex flex-col max-h-[92vh] transform scale-95 transition-all duration-300" id="previewModalContent">
        <div class="px-6 py-4 bg-slate-800 text-white flex items-center justify-between gap-4 shrink-0">
            <h3 class="text-sm sm:text-base font-black flex items-center gap-2">
                <i class="fas fa-eye text-amber-400"></i> Pratinjau Tugas Siswa: <span id="previewTitle" class="text-amber-300"></span>
            </h3>
            <div class="flex items-center gap-2">
                <a id="previewNewTabBtn" href="" target="_blank" class="px-3.5 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold inline-flex items-center gap-1.5 transition-colors shadow-sm" title="Buka file di tab baru">
                    <i class="fas fa-external-link-alt text-[10px]"></i> Buka di Tab Baru
                </a>
                <button type="button" onclick="closePreviewModal()" class="w-9 h-9 rounded-xl bg-white/10 hover:bg-rose-500 text-white flex items-center justify-center cursor-pointer transition-colors">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
        <div class="p-4 bg-slate-100 flex-1 overflow-auto flex items-center justify-center min-h-[550px]">
            <iframe id="previewIframe" src="" class="w-full h-[70vh] rounded-2xl border border-slate-300 bg-white shadow-inner"></iframe>
        </div>
        <div class="px-6 py-4 bg-white border-t border-slate-100 flex justify-between items-center shrink-0">
            <a id="previewDownloadBtn" href="" download class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black inline-flex items-center gap-2 shadow-sm">
                <i class="fas fa-download"></i> Unduh File Asli
            </a>
            <button type="button" onclick="closePreviewModal()" class="px-6 py-2.5 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-black cursor-pointer">
                Tutup Pratinjau
            </button>
        </div>
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL TAMBAH & EDIT MATERI -->
<!-- ========================================================= -->
<div id="modalMateri" class="fixed inset-0 z-[100] flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="toggleModal('modalMateri')"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg mx-4 relative z-10 overflow-hidden transform scale-95 transition-transform duration-200" id="modalMateriContent">
        <div class="flex justify-between items-center p-6 border-b border-slate-100">
            <h3 id="modalMateriTitle" class="text-lg font-bold text-slate-800 flex items-center gap-2">
                <i class="fas fa-file-upload text-emerald-500"></i> Unggah Materi Pembelajaran
            </h3>
            <button onclick="toggleModal('modalMateri')" class="w-8 h-8 rounded-full bg-slate-100 text-slate-400 hover:text-rose-500 hover:bg-rose-50 flex items-center justify-center transition-colors">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <form id="formMateri" action="{{ isset($jadwalPilih) ? route('guru.materi.store') : '#' }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
            @csrf
            <div id="materiMethod"></div>
            @if(isset($jadwalPilih)) <input type="hidden" name="jadwal_ids[]" value="{{ $jadwalPilih->id }}"> @endif
            
            <div>
                <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-2">Judul Materi</label>
                <input type="text" id="materiJudul" name="judul" placeholder="Contoh: Modul Bahasa Indonesia Bab 1" class="w-full px-4 py-3 rounded-2xl border border-slate-200 focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10 outline-none text-sm font-semibold transition-all" required>
            </div>
            <div>
                <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-2">Deskripsi Singkat (Opsional)</label>
                <textarea id="materiDeskripsi" name="deskripsi" rows="3" placeholder="Tuliskan keterangan singkat mengenai materi..." class="w-full px-4 py-3 rounded-2xl border border-slate-200 focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10 outline-none text-sm font-semibold transition-all"></textarea>
            </div>
            <div>
                <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-2">Pilih File (PDF, DOCX, PPT)</label>
                <input type="file" name="file_materi" class="w-full px-4 py-3 rounded-2xl border border-slate-200 bg-slate-50 text-sm text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 cursor-pointer">
            </div>

            <div class="flex justify-end gap-3 mt-8 pt-4 border-t border-slate-100">
                <button type="button" onclick="toggleModal('modalMateri')" class="px-5 py-3 rounded-2xl text-slate-500 font-bold hover:bg-slate-100 transition-colors text-sm">Batal</button>
                <button type="submit" id="materiSubmitBtn" class="px-6 py-3 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-black shadow-lg shadow-emerald-600/25 transition-all text-sm">Unggah File</button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL TAMBAH & EDIT TUGAS -->
<!-- ========================================================= -->
<div id="modalTugas" class="fixed inset-0 z-[100] flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="toggleModal('modalTugas')"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg mx-4 relative z-10 overflow-hidden transform scale-95 transition-transform duration-200" id="modalTugasContent">
        <div class="flex justify-between items-center p-6 border-b border-slate-100">
            <h3 id="modalTugasTitle" class="text-lg font-bold text-slate-800 flex items-center gap-2">
                <i class="fas fa-tasks text-amber-500"></i> Buat Penugasan Baru
            </h3>
            <button onclick="toggleModal('modalTugas')" class="w-8 h-8 rounded-full bg-slate-100 text-slate-400 hover:text-rose-500 hover:bg-rose-50 flex items-center justify-center transition-colors">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <form id="formTugas" action="{{ isset($jadwalPilih) ? route('guru.tugas.store') : '#' }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
            @csrf
            <div id="tugasMethod"></div>
            @if(isset($jadwalPilih)) <input type="hidden" name="jadwal_ids[]" value="{{ $jadwalPilih->id }}"> @endif
            
            <div>
                <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-2">Judul Tugas</label>
                <input type="text" id="tugasJudul" name="judul" placeholder="Contoh: Latihan Soal Matematika" class="w-full px-4 py-3 rounded-2xl border border-slate-200 focus:border-amber-500 focus:ring-4 focus:ring-amber-500/10 outline-none text-sm font-semibold transition-all" required>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-2">Waktu Mulai</label>
                    <input type="date" id="tugasMulai" name="waktu_mulai" value="{{ date('Y-m-d') }}" class="w-full px-4 py-3 rounded-2xl border border-slate-200 focus:border-amber-500 focus:ring-4 focus:ring-amber-500/10 outline-none text-sm font-semibold transition-all" required>
                </div>
                <div>
                    <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-2">Tenggat Waktu</label>
                    <input type="date" id="tugasTenggat" name="tenggat_waktu" class="w-full px-4 py-3 rounded-2xl border border-slate-200 focus:border-amber-500 focus:ring-4 focus:ring-amber-500/10 outline-none text-sm font-semibold transition-all" required>
                </div>
            </div>
            <div>
                <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-2">Instruksi Tugas</label>
                <textarea id="tugasDeskripsi" name="deskripsi" rows="3" placeholder="Tuliskan instruksi pengerjaan tugas secara rinci..." class="w-full px-4 py-3 rounded-2xl border border-slate-200 focus:border-amber-500 focus:ring-4 focus:ring-amber-500/10 outline-none text-sm font-semibold transition-all" required></textarea>
            </div>
            <div>
                <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-2">Lampiran File (Opsional)</label>
                <input type="file" name="file_tugas" class="w-full px-4 py-3 rounded-2xl border border-slate-200 bg-slate-50 text-sm text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-amber-50 file:text-amber-700 hover:file:bg-amber-100 cursor-pointer">
            </div>

            <div class="flex justify-end gap-3 mt-8 pt-4 border-t border-slate-100">
                <button type="button" onclick="toggleModal('modalTugas')" class="px-5 py-3 rounded-2xl text-slate-500 font-bold hover:bg-slate-100 transition-colors text-sm">Batal</button>
                <button type="submit" id="tugasSubmitBtn" class="px-6 py-3 rounded-2xl bg-amber-600 hover:bg-amber-700 text-white font-black shadow-lg shadow-amber-600/25 transition-all text-sm">Terbitkan Tugas</button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL KONFIRMASI HAPUS -->
<!-- ========================================================= -->
<div id="deleteModal" class="fixed inset-0 z-[110] flex items-center justify-center hidden opacity-0 transition-opacity duration-300">
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="closeDeleteModal()"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-sm mx-4 relative z-20 p-8 text-center transform scale-95 transition-all duration-300" id="deleteModalContent">
        <div class="w-20 h-20 bg-rose-50 text-rose-500 rounded-full flex items-center justify-center mx-auto mb-5 text-3xl shadow-inner border-4 border-rose-100">
            <i class="fas fa-exclamation-triangle"></i>
        </div>
        <h3 class="text-xl font-black text-slate-800 mb-2">Konfirmasi Hapus</h3>
        <p id="deleteModalText" class="text-sm text-slate-500 mb-8 leading-relaxed">Apakah Anda yakin ingin menghapus item ini? Tindakan ini tidak dapat dibatalkan.</p>
        
        <div class="flex items-center gap-3 w-full">
            <button type="button" onclick="closeDeleteModal()" class="flex-1 py-3.5 rounded-2xl bg-slate-100 text-slate-600 font-bold text-sm hover:bg-slate-200 transition-colors">Batal</button>
            <form id="deleteForm" method="POST" class="flex-1">
                @csrf @method('DELETE')
                <button type="submit" class="w-full py-3.5 rounded-2xl bg-rose-500 text-white font-bold text-sm hover:bg-rose-600 shadow-lg shadow-rose-500/30 transition-all transform hover:-translate-y-0.5">Ya, Hapus</button>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    let currentModalTugasData = null;

    function populateSlotSelect(mode, selectedValue) {
        const slotSelect = document.getElementById('nilaiTugasModalSlotTarget');
        const labelSlot = document.getElementById('nilaiTugasModalLabelSlot');
        slotSelect.innerHTML = '';

        if (mode === 'keterampilan') {
            labelSlot.innerText = 'Target Aspek & Pertemuan (NK)';
            const aspekList = [
                { key: 'produk', label: 'Produk' },
                { key: 'praktik', label: 'Praktik' },
                { key: 'proyek', label: 'Proyek' }
            ];
            aspekList.forEach(asp => {
                for (let p = 1; p <= 5; p++) {
                    const opt = document.createElement('option');
                    opt.value = asp.key + ':' + p;
                    opt.text = asp.label + ' — P' + p;
                    slotSelect.appendChild(opt);
                }
            });
            slotSelect.value = selectedValue || 'produk:1';
        } else {
            labelSlot.innerText = 'Target Kolom PB (Tabel KD)';
            for (let pb = 1; pb <= 10; pb++) {
                const opt = document.createElement('option');
                opt.value = String(pb);
                opt.text = 'Penilaian Harian ' + pb + ' (PB ' + pb + ')';
                slotSelect.appendChild(opt);
            }
            slotSelect.value = selectedValue || '1';
        }
    }

    function switchModalKategoriNilai(mode) {
        if (!currentModalTugasData) return;
        const header = document.getElementById('nilaiTugasModalHeader');
        const subHeader = document.getElementById('nilaiTugasModalSubHeader');
        const labelInput = document.getElementById('nilaiTugasModalLabelInput');
        const submitBtn = document.getElementById('nilaiTugasModalSubmitBtn');
        const inputNilai = document.getElementById('nilaiTugasModalInput');
        const inputKd = document.getElementById('nilaiTugasModalKdTarget');
        const inputCatatan = document.getElementById('nilaiTugasModalCatatanGuru');
        const activeTabInput = document.getElementById('nilaiTugasActiveTab');

        activeTabInput.value = mode;

        if (mode === 'keterampilan') {
            header.className = 'px-6 py-4 bg-gradient-to-r from-emerald-600 to-teal-600 text-white flex items-center justify-between gap-4 shrink-0 transition-colors';
            subHeader.className = 'text-[10px] font-black uppercase tracking-wider text-emerald-100';
            subHeader.innerText = 'Evaluasi Kiriman Tugas — NK (Keterampilan)';
            labelInput.innerHTML = 'Nilai Keterampilan / NK (0 - 100) <span class="text-rose-500">*</span>';
            submitBtn.className = 'px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-md inline-flex items-center gap-1.5 cursor-pointer';
            submitBtn.innerHTML = '<i class="fas fa-check-circle"></i> Simpan Nilai NK';

            inputNilai.value = currentModalTugasData.nilaiK || '';
            inputKd.value = currentModalTugasData.kdK || '1';
            inputCatatan.value = currentModalTugasData.catatanK || '';

            const defaultK = (currentModalTugasData.aspekK || 'produk') + ':' + (currentModalTugasData.slotK || '1');
            populateSlotSelect('keterampilan', defaultK);
        } else {
            header.className = 'px-6 py-4 bg-gradient-to-r from-indigo-600 to-blue-600 text-white flex items-center justify-between gap-4 shrink-0 transition-colors';
            subHeader.className = 'text-[10px] font-black uppercase tracking-wider text-indigo-100';
            subHeader.innerText = 'Evaluasi Kiriman Tugas — NP (Pengetahuan)';
            labelInput.innerHTML = 'Nilai Pengetahuan / NP (0 - 100) <span class="text-rose-500">*</span>';
            submitBtn.className = 'px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold shadow-md inline-flex items-center gap-1.5 cursor-pointer';
            submitBtn.innerHTML = '<i class="fas fa-check-circle"></i> Simpan Nilai NP';

            inputNilai.value = currentModalTugasData.nilaiP || '';
            inputKd.value = currentModalTugasData.kdP || '1';
            inputCatatan.value = currentModalTugasData.catatanP || '';

            populateSlotSelect('pengetahuan', currentModalTugasData.slotP || '1');
        }
    }

    function openNilaiTugasModal(btn) {
        currentModalTugasData = { ...btn.dataset };
        const { action, siswa, judul, fileUrl, catatanSiswa, mode } = currentModalTugasData;
        const modal = document.getElementById('nilaiTugasModal');
        const form = document.getElementById('formNilaiTugas');
        const catatanSiswaEl = document.getElementById('nilaiTugasModalCatatanSiswa');
        const previewBtn = document.getElementById('nilaiTugasModalPreviewBtn');
        const sinkronSelect = document.getElementById('nilaiTugasModalSinkron');

        form.action = action;
        document.getElementById('nilaiTugasModalJudul').innerText = judul || 'Penilaian Tugas';
        document.getElementById('nilaiTugasModalSiswa').innerText = siswa || '-';

        const initialMode = mode === 'keterampilan' ? 'keterampilan' : 'pengetahuan';
        sinkronSelect.value = initialMode;
        switchModalKategoriNilai(initialMode);

        if (catatanSiswa && catatanSiswa.trim() !== '') {
            catatanSiswaEl.innerText = 'Catatan Siswa: "' + catatanSiswa + '"';
            catatanSiswaEl.classList.remove('hidden');
        } else {
            catatanSiswaEl.innerText = '';
            catatanSiswaEl.classList.add('hidden');
        }

        previewBtn.onclick = function () {
            openPreviewModal(fileUrl, judul || 'Tugas Siswa');
        };

        modal.classList.remove('hidden');
        setTimeout(() => {
            modal.classList.remove('opacity-0');
            document.getElementById('nilaiTugasModalContent').classList.remove('scale-95');
        }, 10);
    }

    function closeNilaiTugasModal() {
        const modal = document.getElementById('nilaiTugasModal');
        modal.classList.add('opacity-0');
        document.getElementById('nilaiTugasModalContent').classList.add('scale-95');
        setTimeout(() => {
            modal.classList.add('hidden');
        }, 250);
    }

    function toggleModal(modalID) {
        const modal = document.getElementById(modalID);
        if (!modal) return;
        
        if (modal.classList.contains('hidden')) {
            if(modalID === 'modalMateri') {
                document.getElementById('modalMateriTitle').innerHTML = '<i class="fas fa-file-upload text-emerald-500 mr-2"></i> Unggah Materi Pembelajaran';
                @if(isset($jadwalPilih)) document.getElementById('formMateri').action = "{{ route('guru.materi.store') }}"; @endif
                document.getElementById('materiMethod').innerHTML = '';
                document.getElementById('materiJudul').value = '';
                document.getElementById('materiDeskripsi').value = '';
                document.getElementById('materiSubmitBtn').innerText = 'Unggah File';
            }
            if(modalID === 'modalTugas') {
                document.getElementById('modalTugasTitle').innerHTML = '<i class="fas fa-tasks text-amber-500 mr-2"></i> Buat Penugasan Baru';
                @if(isset($jadwalPilih)) document.getElementById('formTugas').action = "{{ route('guru.tugas.store') }}"; @endif
                document.getElementById('tugasMethod').innerHTML = '';
                document.getElementById('tugasJudul').value = '';
                document.getElementById('tugasDeskripsi').value = '';
                document.getElementById('tugasTenggat').value = '';
                document.getElementById('tugasSubmitBtn').innerText = 'Terbitkan Tugas';
            }

            modal.classList.remove('hidden');
            setTimeout(() => { 
                modal.classList.remove('opacity-0'); 
                modal.querySelector('div[id$="Content"]')?.classList.remove('scale-95');
            }, 10);
        } else {
            modal.classList.add('opacity-0');
            modal.querySelector('div[id$="Content"]')?.classList.add('scale-95');
            setTimeout(() => { modal.classList.add('hidden'); }, 200);
        }
    }

    function openViewTugas(btn) {
        const { judul, deskripsi, mulai, tenggat, fileUrl, fileName } = btn.dataset;
        const modal = document.getElementById('viewTugasModal');
        const fileWrapper = document.getElementById('viewTugasFileWrapper');
        const noFileBox = document.getElementById('viewTugasNoFile');
        const iframe = document.getElementById('viewTugasIframe');
        const newTabBtn = document.getElementById('viewTugasNewTabBtn');
        const downloadBtn = document.getElementById('viewTugasDownloadBtn');

        document.getElementById('viewTugasJudul').innerText = judul || '-';
        document.getElementById('viewTugasMulai').innerText = mulai || '-';
        document.getElementById('viewTugasTenggat').innerText = tenggat || '-';
        document.getElementById('viewTugasDeskripsi').innerText = deskripsi || 'Tidak ada instruksi tambahan.';

        if (fileUrl) {
            iframe.src = fileUrl;
            newTabBtn.href = fileUrl;
            downloadBtn.href = fileUrl;
            if (fileName) downloadBtn.setAttribute('download', fileName);

            fileWrapper.classList.remove('hidden');
            newTabBtn.classList.remove('hidden');
            downloadBtn.classList.remove('hidden');
            noFileBox.classList.add('hidden');
        } else {
            iframe.src = '';
            fileWrapper.classList.add('hidden');
            newTabBtn.classList.add('hidden');
            downloadBtn.classList.add('hidden');
            noFileBox.classList.remove('hidden');
        }

        modal.classList.remove('hidden');
        setTimeout(() => {
            modal.classList.remove('opacity-0');
            document.getElementById('viewTugasModalContent').classList.remove('scale-95');
        }, 10);
    }

    function closeViewTugasModal() {
        const modal = document.getElementById('viewTugasModal');
        const iframe = document.getElementById('viewTugasIframe');
        modal.classList.add('opacity-0');
        document.getElementById('viewTugasModalContent').classList.add('scale-95');
        setTimeout(() => {
            modal.classList.add('hidden');
            iframe.src = '';
        }, 300);
    }

    function openPreviewModal(fileUrl, title) {
        const modal = document.getElementById('previewModal');
        const iframe = document.getElementById('previewIframe');
        const titleSpan = document.getElementById('previewTitle');
        const downloadBtn = document.getElementById('previewDownloadBtn');
        const newTabBtn = document.getElementById('previewNewTabBtn');

        iframe.src = fileUrl;
        titleSpan.innerText = title;
        downloadBtn.href = fileUrl;
        newTabBtn.href = fileUrl;

        modal.classList.remove('hidden');
        setTimeout(() => {
            modal.classList.remove('opacity-0');
            document.getElementById('previewModalContent').classList.remove('scale-95');
        }, 10);
    }

    function closePreviewModal() {
        const modal = document.getElementById('previewModal');
        const iframe = document.getElementById('previewIframe');
        modal.classList.add('opacity-0');
        document.getElementById('previewModalContent').classList.add('scale-95');
        setTimeout(() => {
            modal.classList.add('hidden');
            iframe.src = '';
        }, 300);
    }

    function openEditMateriFromBtn(btn) {
        const { id, judul, deskripsi } = btn.dataset;
        openEditMateri(id, judul || '', deskripsi || '');
    }

    function openEditMateri(id, judul, deskripsi) {
        document.getElementById('modalMateriTitle').innerHTML = '<i class="fas fa-edit text-blue-500 mr-2"></i> Edit Materi Pembelajaran';
        document.getElementById('formMateri').action = "{{ url('guru/materi') }}/" + id;
        document.getElementById('materiMethod').innerHTML = '<input type="hidden" name="_method" value="PUT">';
        document.getElementById('materiJudul').value = judul;
        document.getElementById('materiDeskripsi').value = deskripsi;
        document.getElementById('materiSubmitBtn').innerText = 'Simpan Perubahan';
        
        const modal = document.getElementById('modalMateri');
        modal.classList.remove('hidden');
        setTimeout(() => { 
            modal.classList.remove('opacity-0'); 
            document.getElementById('modalMateriContent').classList.remove('scale-95');
        }, 10);
    }

    function openEditTugasFromBtn(btn) {
        const { id, judul, deskripsi, mulai, tenggat } = btn.dataset;
        openEditTugas(id, judul || '', deskripsi || '', mulai || '', tenggat || '');
    }

    function openEditTugas(id, judul, deskripsi, mulai, tenggat) {
        document.getElementById('modalTugasTitle').innerHTML = '<i class="fas fa-edit text-blue-500 mr-2"></i> Edit Penugasan';
        document.getElementById('formTugas').action = "{{ url('guru/tugas') }}/" + id;
        document.getElementById('tugasMethod').innerHTML = '<input type="hidden" name="_method" value="PUT">';
        document.getElementById('tugasJudul').value = judul;
        document.getElementById('tugasDeskripsi').value = deskripsi;
        document.getElementById('tugasMulai').value = mulai ? mulai.split(' ')[0] : '';
        document.getElementById('tugasTenggat').value = tenggat ? tenggat.split(' ')[0] : '';
        document.getElementById('tugasSubmitBtn').innerText = 'Simpan Perubahan';
        
        const modal = document.getElementById('modalTugas');
        modal.classList.remove('hidden');
        setTimeout(() => { 
            modal.classList.remove('opacity-0'); 
            document.getElementById('modalTugasContent').classList.remove('scale-95');
        }, 10);
    }

    function openDeleteModal(actionUrl, type) {
        const modal = document.getElementById('deleteModal');
        const form = document.getElementById('deleteForm');
        const text = document.getElementById('deleteModalText');
        
        form.action = actionUrl;
        if (type === 'kiriman tugas siswa') {
            text.innerText = 'Apakah Anda yakin ingin menghapus kiriman tugas siswa ini? Nilai yang sebelumnya diberikan pada tugas ini juga akan otomatis teriset.';
        } else {
            text.innerText = `Apakah Anda yakin ingin menghapus ${type} ini? Tindakan ini tidak dapat dibatalkan.`;
        }
        
        modal.classList.remove('hidden');
        setTimeout(() => { 
            modal.classList.remove('opacity-0'); 
            document.getElementById('deleteModalContent').classList.remove('scale-95');
        }, 10);
    }

    function closeDeleteModal() {
        const modal = document.getElementById('deleteModal');
        modal.classList.add('opacity-0');
        document.getElementById('deleteModalContent').classList.add('scale-95');
        setTimeout(() => { modal.classList.add('hidden'); }, 300);
    }

    function getPredikatJS(nilai) {
        if(nilai === null || nilai === undefined || nilai === '') return '-';
        let n = parseFloat(nilai);
        if(isNaN(n)) return '-';
        if(n >= 90) return 'A';
        if(n >= 80) return 'B';
        if(n >= 70) return 'C';
        return 'D';
    }

    function updatePredikatKd(inputId, predId) {
        const inputVal = document.getElementById(inputId)?.value;
        const predSpan = document.getElementById(predId);
        if (!predSpan) return;
        const pred = getPredikatJS(inputVal);
        predSpan.innerText = pred;
        predSpan.className = "px-2.5 py-1 rounded-lg text-xs font-black border inline-block min-w-[36px] " + getPredikatColorClass(pred);
    }

    function getPredikatColorClass(predikat) {
        if(predikat === 'A') return 'text-emerald-600 bg-emerald-50 border-emerald-200';
        if(predikat === 'B') return 'text-blue-600 bg-blue-50 border-blue-200';
        if(predikat === 'C') return 'text-amber-600 bg-amber-50 border-amber-200';
        if(predikat === 'D') return 'text-rose-600 bg-rose-50 border-rose-200';
        return 'text-slate-400 bg-slate-50 border-slate-100';
    }

    function sinkronAlpineNilai(idx, kdCountP, kdCountK) {
        const nasP = document.getElementById(`p_nas_${idx}`)?.value ?? '';
        const raporK = document.getElementById(`k_rapor_${idx}`)?.value ?? '';
        window.dispatchEvent(new CustomEvent('sync-nilai-k13', {
            detail: { idx: idx, nasP: nasP, raporK: raporK, kdCountP: kdCountP, kdCountK: kdCountK }
        }));
    }

    function hitungGridPengetahuan(idx) {
        let listNilaiKd = [];

        for (let kd = 0; kd < 5; kd++) {
            const pbVals = Array.from(document.querySelectorAll(`.p-grid-pb-${idx}-${kd}`))
                .map(el => el.value)
                .filter(v => v !== '' && !isNaN(v))
                .map(Number);

            const nphEl = document.getElementById(`p_grid_nph_${idx}_${kd}`);
            let nphVal = null;
            if (pbVals.length > 0) {
                nphVal = Math.round(pbVals.reduce((a, b) => a + b, 0) / pbVals.length);
                if (nphEl) nphEl.value = nphVal;
            } else if (nphEl) {
                nphEl.value = '';
            }

            const nptsRaw = document.getElementById(`p_grid_npts_${idx}_${kd}`)?.value;
            const npasRaw = document.getElementById(`p_grid_npas_${idx}_${kd}`)?.value;
            const nptsVal = (nptsRaw !== '' && nptsRaw !== undefined && !isNaN(nptsRaw)) ? Number(nptsRaw) : null;
            const npasVal = (npasRaw !== '' && npasRaw !== undefined && !isNaN(npasRaw)) ? Number(npasRaw) : null;

            const komponenKd = [nphVal, nptsVal, npasVal].filter(v => v !== null);
            const nkdEl = document.getElementById(`p_grid_nkd_${idx}_${kd}`);
            if (komponenKd.length > 0) {
                const nkd = Math.round(komponenKd.reduce((a, b) => a + b, 0) / komponenKd.length);
                if (nkdEl) nkdEl.value = nkd;
                updatePredikatKd(`p_grid_nkd_${idx}_${kd}`, `p_grid_pred_${idx}_${kd}`);
                listNilaiKd.push(nkd);
            } else if (nkdEl) {
                nkdEl.value = '';
                updatePredikatKd(`p_grid_nkd_${idx}_${kd}`, `p_grid_pred_${idx}_${kd}`);
            }
        }

        const nasInput = document.getElementById(`p_nas_${idx}`);
        if (nasInput) {
            nasInput.value = listNilaiKd.length > 0
                ? Math.round(listNilaiKd.reduce((a, b) => a + b, 0) / listNilaiKd.length)
                : '';
        }
        sinkronAlpineNilai(idx, listNilaiKd.length, undefined);
    }

    function hitungGridKeterampilan(idx) {
        let listNilaiKd = [];

        for (let kd = 0; kd < 5; kd++) {
            const getMax = (cls) => {
                const vals = Array.from(document.querySelectorAll(cls))
                    .map(el => el.value)
                    .filter(v => v !== '' && !isNaN(v))
                    .map(Number);
                return vals.length > 0 ? Math.max(...vals) : null;
            };

            const opt1 = getMax(`.k-prod-${idx}-${kd}`);
            const opt2 = getMax(`.k-prak-${idx}-${kd}`);
            const opt3 = getMax(`.k-proy-${idx}-${kd}`);

            document.getElementById(`k_grid_opt1_${idx}_${kd}`).value = opt1 !== null ? opt1 : '';
            document.getElementById(`k_grid_opt2_${idx}_${kd}`).value = opt2 !== null ? opt2 : '';
            document.getElementById(`k_grid_opt3_${idx}_${kd}`).value = opt3 !== null ? opt3 : '';

            const opts = [opt1, opt2, opt3].filter(v => v !== null);
            const nkdEl = document.getElementById(`k_grid_nkd_${idx}_${kd}`);
            if (opts.length > 0) {
                const nkd = Math.round(opts.reduce((a, b) => a + b, 0) / opts.length);
                if (nkdEl) nkdEl.value = nkd;
                updatePredikatKd(`k_grid_nkd_${idx}_${kd}`, `k_grid_pred_${idx}_${kd}`);
                listNilaiKd.push(nkd);
            } else if (nkdEl) {
                nkdEl.value = '';
                updatePredikatKd(`k_grid_nkd_${idx}_${kd}`, `k_grid_pred_${idx}_${kd}`);
            }
        }

        const raporInput = document.getElementById(`k_rapor_${idx}`);
        if (raporInput) {
            raporInput.value = listNilaiKd.length > 0
                ? Math.round(listNilaiKd.reduce((a, b) => a + b, 0) / listNilaiKd.length)
                : '';
        }
        sinkronAlpineNilai(idx, undefined, listNilaiKd.length);
    }
</script>
@endpush
@endsection