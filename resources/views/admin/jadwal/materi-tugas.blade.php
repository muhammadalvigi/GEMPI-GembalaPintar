@extends(auth()->user()->role === 'guru' ? 'layouts.guru' : 'layouts.admin')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <!-- Header Halaman -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-6 rounded-3xl border border-slate-100 shadow-sm">
        <div class="flex items-center gap-4">
            
            <!-- PERBAIKAN: Logika Cerdas Tombol Kembali Berdasarkan Role -->
            @if(auth()->user()->role === 'guru')
                <a href="{{ url('guru/materi-tugas') }}" class="px-4 py-2.5 rounded-2xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white text-xs font-extrabold shadow-lg shadow-indigo-600/25 transition-all flex items-center gap-2 shrink-0">
                    <i class="fas fa-arrow-left"></i> Kembali ke Jadwal Guru
                </a>
            @else
                <a href="{{ route('admin.jadwal') }}" class="px-4 py-2.5 rounded-2xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white text-xs font-extrabold shadow-lg shadow-indigo-600/25 transition-all flex items-center gap-2 shrink-0">
                    <i class="fas fa-arrow-left"></i> Kembali ke Jadwal Admin
                </a>
            @endif

            <div>
               <h1 class="text-xl font-black text-slate-800 tracking-tight">Materi & Tugas Kelas {{ $jadwal->kelas->nama_kelas ?? 'Belum Diatur' }}</h1>
               <!-- PERBAIKAN: Menampilkan nama Mapel berdasarkan ID Relasi -->
                <p class="text-xs font-medium text-slate-500 mt-0.5">Mata Pelajaran: <strong>{{ \App\Models\MataPelajaran::find($jadwal->mapel_id)->nama_mapel ?? '-' }}</strong> | Pengajar: <strong>{{ $jadwal->guru->name ?? '-' }}</strong></p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <button onclick="toggleModal('modalTambahMateri')" class="px-4 py-2.5 rounded-2xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-xs shadow-md transition-all flex items-center gap-2">
                <i class="fas fa-file-upload"></i> Unggah Materi
            </button>
            <button onclick="toggleModal('modalTambahTugas')" class="px-4 py-2.5 rounded-2xl bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs shadow-md transition-all flex items-center gap-2">
                <i class="fas fa-tasks"></i> Buat Tugas
            </button>
        </div>
    </div>

    <!-- Alert Notifikasi Berhasil (Alert Error global telah dihapus dan dipindah ke dalam Modal) -->
    @if(session('success'))
        <div class="bg-emerald-50 text-emerald-600 p-4 rounded-2xl font-bold text-xs border border-emerald-200 flex items-center gap-2 shadow-sm">
            <i class="fas fa-check-circle text-base"></i> {{ session('success') }}
        </div>
    @endif

    <!-- Grid Konten: Materi & Tugas -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        
        <!-- KOLOM MATERI PEMBELAJARAN -->
        <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="font-black text-slate-800 text-sm flex items-center gap-2">
                    <i class="fas fa-book-open text-emerald-500"></i> Materi Pembelajaran
                </h3>
                <span class="px-2.5 py-1 rounded-xl bg-emerald-50 text-emerald-700 text-xs font-bold">{{ $materiList->count() }} File</span>
            </div>

            <div class="space-y-3">
                @forelse($materiList as $materi)
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 flex items-start justify-between gap-4">
                        <div class="space-y-1">
                            <h4 class="font-bold text-slate-800 text-sm">{{ $materi->judul }}</h4>
                            <p class="text-xs text-slate-500">{{ $materi->deskripsi ?? 'Tidak ada deskripsi.' }}</p>
                            <span class="text-[10px] text-slate-400 block mt-1"><i class="far fa-clock mr-1"></i> {{ date('d/m/Y H:i', strtotime($materi->created_at)) }} WIB</span>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            @if($materi->file_path)
                                <a href="{{ asset('storage/' . $materi->file_path) }}" target="_blank" class="w-8 h-8 rounded-full bg-emerald-100 hover:bg-emerald-200 text-emerald-600 flex items-center justify-center transition-all" title="Unduh">
                                    <i class="fas fa-download text-xs"></i>
                                </a>
                            @endif
                            <button onclick="openEditMateri({{ $materi->id }}, '{{ addslashes($materi->judul) }}', '{{ addslashes($materi->deskripsi) }}')" class="w-8 h-8 rounded-full bg-blue-100 hover:bg-blue-200 text-blue-600 flex items-center justify-center transition-all" title="Edit">
                                <i class="fas fa-edit text-xs"></i>
                            </button>
                            <button onclick="openDeleteModal('{{ route('admin.jadwal.materi.destroy', $materi->id) }}', 'materi ini')" class="w-8 h-8 rounded-full bg-rose-100 hover:bg-rose-200 text-rose-600 flex items-center justify-center transition-all" title="Hapus">
                                <i class="fas fa-trash-alt text-xs"></i>
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-12 text-slate-400">
                        <i class="fas fa-folder-open text-3xl mb-2 opacity-30 block"></i>
                        <p class="text-xs font-bold">Belum ada materi pembelajaran yang diunggah.</p>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- KOLOM TUGAS SEKOLAH -->
        <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="font-black text-slate-800 text-sm flex items-center gap-2">
                    <i class="fas fa-clipboard-list text-amber-500"></i> Penugasan Sekolah
                </h3>
                <span class="px-2.5 py-1 rounded-xl bg-amber-50 text-amber-700 text-xs font-bold">{{ $tugasList->count() }} Tugas</span>
            </div>

            <div class="space-y-3">
                @forelse($tugasList as $tugas)
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-3">
                        <div class="flex items-start justify-between gap-4">
                            <div class="space-y-1">
                                <h4 class="font-bold text-slate-800 text-sm">{{ $tugas->judul }}</h4>
                                <p class="text-xs text-slate-500">{{ $tugas->deskripsi ?? 'Tidak ada deskripsi.' }}</p>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                @if($tugas->file_tugas)
                                    <a href="{{ asset('storage/' . $tugas->file_tugas) }}" target="_blank" class="w-8 h-8 rounded-full bg-amber-100 hover:bg-amber-200 text-amber-600 flex items-center justify-center transition-all" title="Unduh File Tugas">
                                        <i class="fas fa-download text-xs"></i>
                                    </a>
                                @endif
                                <button onclick="openEditTugas({{ $tugas->id }}, '{{ addslashes($tugas->judul) }}', '{{ addslashes($tugas->deskripsi) }}', '{{ $tugas->waktu_mulai ? date('Y-m-d H:i', strtotime($tugas->waktu_mulai)) : '' }}', '{{ date('Y-m-d H:i', strtotime($tugas->tenggat_waktu)) }}')" class="w-8 h-8 rounded-full bg-blue-100 hover:bg-blue-200 text-blue-600 flex items-center justify-center transition-all" title="Edit">
                                    <i class="fas fa-edit text-xs"></i>
                                </button>
                                <button onclick="openDeleteModal('{{ route('admin.jadwal.tugas.destroy', $tugas->id) }}', 'tugas ini')" class="w-8 h-8 rounded-full bg-rose-100 hover:bg-rose-200 text-rose-600 flex items-center justify-center transition-all" title="Hapus">
                                    <i class="fas fa-trash-alt text-xs"></i>
                                </button>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2 pt-2 border-t border-slate-200/60 text-[11px]">
                            <span class="text-blue-600 font-bold"><i class="far fa-play-circle mr-1"></i> Mulai: {{ $tugas->waktu_mulai ? date('d/m/Y H:i', strtotime($tugas->waktu_mulai)) : '-' }} WIB</span>
                            <span class="text-rose-600 font-bold text-right"><i class="far fa-clock mr-1"></i> Deadline: {{ date('d/m/Y H:i', strtotime($tugas->tenggat_waktu)) }} WIB</span>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-12 text-slate-400">
                        <i class="fas fa-tasks text-3xl mb-2 opacity-30 block"></i>
                        <p class="text-xs font-bold">Belum ada tugas yang dibuat untuk kelas ini.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- ================= SEKSI EVALUASI & PENILAIAN TUGAS SISWA ================= -->
    <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6 space-y-6 mt-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-slate-100">
            <div>
                <h3 class="font-black text-slate-800 text-base flex items-center gap-2">
                    <i class="fas fa-user-graduate text-blue-600"></i> Evaluasi & Penilaian Tugas Siswa
                </h3>
                <p class="text-xs font-medium text-slate-500 mt-1">Masukkan nilai tugas siswa, lalu klik tombol Simpan Penilaian di kanan atas.</p>
            </div>
            <button class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-600/20 transition-all flex items-center gap-2 shrink-0">
                <i class="fas fa-save"></i> Simpan Penilaian
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="text-slate-400 text-[10px] uppercase tracking-widest border-b border-slate-100">
                        <th class="py-3 px-4 font-black w-16 text-center">NO</th>
                        <th class="py-3 px-4 font-black">NAMA SISWA</th>
                        <th class="py-3 px-4 font-black text-center">STATUS</th>
                        <th class="py-3 px-4 font-black text-center w-32">NILAI TUGAS</th>
                        <th class="py-3 px-4 font-black text-center w-24">PREDIKAT</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    <!-- Contoh Baris 1 (Sesuaikan loop datanya dengan backend Anda nanti) -->
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="py-4 px-4 text-center text-slate-400 font-bold text-xs">1</td>
                        <td class="py-4 px-4">
                            <div class="font-bold text-slate-800">budi</div>
                            <div class="text-[10px] text-slate-400">19260530</div>
                        </td>
                        <td class="py-4 px-4 text-center">
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-rose-50 text-rose-600 border border-rose-100 text-[9px] font-black uppercase tracking-wider">
                                <i class="fas fa-times-circle"></i> BELUM
                            </span>
                        </td>
                        <td class="py-4 px-4">
                            <div class="flex items-center justify-center gap-1">
                                <input type="number" value="100" class="w-14 px-2 py-1.5 text-center text-xs font-black text-slate-700 bg-white border border-slate-200 rounded-lg focus:outline-none focus:border-blue-500 shadow-inner">
                                <span class="text-[10px] text-slate-400 font-bold">/100</span>
                            </div>
                        </td>
                        <td class="py-4 px-4 text-center">
                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 font-black text-xs border border-emerald-100">A</span>
                        </td>
                    </tr>
                    
                    <!-- Contoh Baris 2 -->
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="py-4 px-4 text-center text-slate-400 font-bold text-xs">2</td>
                        <td class="py-4 px-4">
                            <div class="font-bold text-slate-800">nong4you</div>
                            <div class="text-[10px] text-slate-400">19260539</div>
                        </td>
                        <td class="py-4 px-4 text-center">
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-rose-50 text-rose-600 border border-rose-100 text-[9px] font-black uppercase tracking-wider">
                                <i class="fas fa-times-circle"></i> BELUM
                            </span>
                        </td>
                        <td class="py-4 px-4">
                            <div class="flex items-center justify-center gap-1">
                                <input type="number" value="80" class="w-14 px-2 py-1.5 text-center text-xs font-black text-slate-700 bg-white border border-slate-200 rounded-lg focus:outline-none focus:border-blue-500 shadow-inner">
                                <span class="text-[10px] text-slate-400 font-bold">/100</span>
                            </div>
                        </td>
                        <td class="py-4 px-4 text-center">
                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-blue-50 text-blue-600 font-black text-xs border border-blue-100">B</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    
<!-- ================= MODAL TAMBAH / EDIT MATERI ================= -->
<div id="modalTambahMateri" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
    <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" onclick="toggleModal('modalTambahMateri')"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg mx-4 relative z-10 p-6 border border-slate-100">
        <div class="flex justify-between items-center mb-4 pb-3 border-b border-slate-100">
            <h3 id="modalMateriTitle" class="font-bold text-slate-800 text-sm flex items-center gap-2">
                <i class="fas fa-file-upload text-emerald-500"></i> Unggah Materi Pembelajaran
            </h3>
            <button type="button" onclick="toggleModal('modalTambahMateri')" class="text-slate-400 hover:text-rose-500"><i class="fas fa-times"></i></button>
        </div>
        
        <!-- TEMPAT ERROR MATERI MUNCUL -->
        @if($errors->any() && (old('tenggat_waktu') === null && !$errors->has('file_tugas')))
            <div class="mb-4 bg-rose-50 text-rose-600 p-3 rounded-xl font-bold border border-rose-200 shadow-sm text-xs">
                <p class="font-black mb-1"><i class="fas fa-exclamation-triangle"></i> Terdapat Kesalahan:</p>
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form id="formMateri" action="{{ route('admin.jadwal.materi.store', $jadwal->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div id="materiMethodContainer"></div>
            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Judul Materi</label>
                <input type="text" id="materi_judul" name="judul" value="{{ old('judul') }}" placeholder="Contoh: Bab 1 - Pengenalan Komputer" class="w-full px-4 py-2.5 rounded-xl border {{ $errors->has('judul') ? 'border-rose-500 ring-1 ring-rose-500' : 'border-slate-200' }} text-xs font-bold text-slate-700 focus:outline-none focus:border-emerald-500" required>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Deskripsi / Catatan</label>
                <textarea id="materi_deskripsi" name="deskripsi" rows="3" placeholder="Keterangan singkat materi..." class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-normal text-slate-700 focus:outline-none focus:border-emerald-500">{{ old('deskripsi') }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">File Lampiran (PDF, Word, PPT, Gambar - Maks 10MB)</label>
                <input type="file" name="file_materi" class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100">
                @error('file_materi') <span class="text-[10px] text-rose-500 font-bold mt-1 block">{{ $message }}</span> @enderror
            </div>
            <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="toggleModal('modalTambahMateri')" class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-100 text-slate-600 hover:bg-slate-200">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold bg-emerald-500 hover:bg-emerald-600 text-white shadow-md">Simpan Materi</button>
            </div>
        </form>
    </div>
</div>

<!-- ================= MODAL TAMBAH / EDIT TUGAS ================= -->
<div id="modalTambahTugas" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
    <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" onclick="toggleModal('modalTambahTugas')"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg mx-4 relative z-10 p-6 border border-slate-100">
        <div class="flex justify-between items-center mb-4 pb-3 border-b border-slate-100">
            <h3 id="modalTugasTitle" class="font-bold text-slate-800 text-sm flex items-center gap-2">
                <i class="fas fa-tasks text-amber-500"></i> Buat Penugasan Baru
            </h3>
            <button type="button" onclick="toggleModal('modalTambahTugas')" class="text-slate-400 hover:text-rose-500"><i class="fas fa-times"></i></button>
        </div>

        <!-- TEMPAT ERROR TUGAS MUNCUL -->
        @if($errors->any() && (old('tenggat_waktu') !== null || $errors->has('file_tugas') || $errors->has('tenggat_waktu')))
            <div class="mb-4 bg-rose-50 text-rose-600 p-3 rounded-xl font-bold border border-rose-200 shadow-sm text-xs">
                <p class="font-black mb-1"><i class="fas fa-exclamation-triangle"></i> Terdapat Kesalahan:</p>
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form id="formTugas" action="{{ route('admin.jadwal.tugas.store', $jadwal->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div id="tugasMethodContainer"></div>
            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Judul Tugas</label>
                <input type="text" id="tugas_judul" name="judul" value="{{ old('judul') }}" placeholder="Contoh: Latihan Soal Praktik 1" class="w-full px-4 py-2.5 rounded-xl border {{ $errors->has('judul') ? 'border-rose-500 ring-1 ring-rose-500' : 'border-slate-200' }} text-xs font-bold text-slate-700 focus:outline-none focus:border-amber-500" required>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Instruksi / Deskripsi Tugas</label>
                <textarea id="tugas_deskripsi" name="deskripsi" rows="3" placeholder="Petunjuk pengerjaan tugas..." class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-normal text-slate-700 focus:outline-none focus:border-amber-500">{{ old('deskripsi') }}</textarea>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <!-- MENGGUNAKAN FLATPICKR UNTUK INPUT WAKTU 24 JAM -->
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Waktu Mulai (WIB)</label>
                    <div class="relative">
                        <input type="text" id="waktu_mulai" name="waktu_mulai" value="{{ old('waktu_mulai') }}" placeholder="Pilih tanggal & waktu..." class="w-full pl-10 pr-4 py-2 rounded-xl border {{ $errors->has('waktu_mulai') ? 'border-rose-500' : 'border-slate-200' }} text-xs font-bold text-slate-700 focus:outline-none focus:border-amber-500 flatpickr-input" required readonly="readonly">
                        <i class="far fa-calendar-alt absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Deadline (WIB)</label>
                    <div class="relative">
                        <input type="text" id="tenggat_waktu" name="tenggat_waktu" value="{{ old('tenggat_waktu') }}" placeholder="Pilih tanggal & waktu..." class="w-full pl-10 pr-4 py-2 rounded-xl border {{ $errors->has('tenggat_waktu') ? 'border-rose-500' : 'border-slate-200' }} text-xs font-bold text-slate-700 focus:outline-none focus:border-amber-500 flatpickr-input" required readonly="readonly">
                        <i class="far fa-calendar-check absolute left-4 top-1/2 -translate-y-1/2 text-rose-400"></i>
                    </div>
                </div>
            </div>
            
            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">File Soal / Lampiran (Opsional)</label>
                <input type="file" name="file_tugas" class="w-full text-xs text-slate-500 file:mr-2 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-[11px] file:font-bold file:bg-amber-50 file:text-amber-700 hover:file:bg-amber-100">
                @error('file_tugas') <span class="text-[10px] text-rose-500 font-bold mt-1 block">{{ $message }}</span> @enderror
            </div>
            <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="toggleModal('modalTambahTugas')" class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-100 text-slate-600 hover:bg-slate-200">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold bg-amber-500 hover:bg-amber-600 text-white shadow-md">Simpan Tugas</button>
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

@push('styles')
<!-- Tambahkan CSS Flatpickr untuk kalender -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<style>
    /* Kustomisasi gaya Flatpickr agar senada dengan Tailwind */
    .flatpickr-calendar { font-family: inherit; box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1); border: 1px solid #f1f5f9; border-radius: 16px; padding: 10px; }
    .flatpickr-day.selected, .flatpickr-day.startRange, .flatpickr-day.endRange, .flatpickr-day.selected.inRange, .flatpickr-day.startRange.inRange, .flatpickr-day.endRange.inRange, .flatpickr-day.selected:focus, .flatpickr-day.startRange:focus, .flatpickr-day.endRange:focus, .flatpickr-day.selected:hover, .flatpickr-day.startRange:hover, .flatpickr-day.endRange:hover, .flatpickr-day.selected.prevMonthDay, .flatpickr-day.startRange.prevMonthDay, .flatpickr-day.endRange.prevMonthDay, .flatpickr-day.selected.nextMonthDay, .flatpickr-day.startRange.nextMonthDay, .flatpickr-day.endRange.nextMonthDay { background: #f59e0b; border-color: #f59e0b; }
    .flatpickr-time input:hover, .flatpickr-time .flatpickr-am-pm:hover, .flatpickr-time input:focus, .flatpickr-time .flatpickr-am-pm:focus { background: #fef3c7; }
</style>
@endpush

@push('scripts')
<!-- Tambahkan JS Flatpickr dan Bahasa Indonesia -->
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://npmcdn.com/flatpickr/dist/l10n/id.js"></script>

<script>
    // Inisialisasi Flatpickr dengan Format 24 Jam (Tanpa AM/PM)
    const fpConfig = {
        enableTime: true,
        dateFormat: "Y-m-d H:i",
        time_24hr: true,
        locale: "id",
        allowInput: true
    };

    let fpMulai = flatpickr("#waktu_mulai", fpConfig);
    let fpTenggat = flatpickr("#tenggat_waktu", fpConfig);

    // Fungsi Modal Umum
    function toggleModal(modalID) {
        const modal = document.getElementById(modalID);
        if (!modal) return;
        if (modal.classList.contains('hidden')) {
            if(modalID === 'modalTambahMateri') resetFormMateri();
            if(modalID === 'modalTambahTugas') resetFormTugas();
            modal.classList.remove('hidden');
            setTimeout(() => modal.classList.remove('opacity-0'), 10);
        } else {
            modal.classList.add('opacity-0');
            setTimeout(() => modal.classList.add('hidden'), 200);
        }
    }

    // Modal Konfirmasi Hapus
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

    // Form Reset & Populate
    function resetFormMateri() {
        document.getElementById('modalMateriTitle').innerHTML = '<i class="fas fa-file-upload text-emerald-500"></i> Unggah Materi Pembelajaran';
        document.getElementById('formMateri').action = "{{ route('admin.jadwal.materi.store', $jadwal->id) }}";
        document.getElementById('materiMethodContainer').innerHTML = '';
        document.getElementById('materi_judul').value = '';
        document.getElementById('materi_deskripsi').value = '';
    }

    function openEditMateri(id, judul, deskripsi) {
        document.getElementById('modalMateriTitle').innerHTML = '<i class="fas fa-edit text-emerald-500"></i> Edit Materi Pembelajaran';
        document.getElementById('formMateri').action = "{{ url('admin/materi') }}/" + id;
        document.getElementById('materiMethodContainer').innerHTML = '<input type="hidden" name="_method" value="PUT">';
        document.getElementById('materi_judul').value = judul;
        document.getElementById('materi_deskripsi').value = deskripsi;
        
        const modal = document.getElementById('modalTambahMateri');
        modal.classList.remove('hidden');
        setTimeout(() => modal.classList.remove('opacity-0'), 10);
    }

    function resetFormTugas() {
        document.getElementById('modalTugasTitle').innerHTML = '<i class="fas fa-tasks text-amber-500"></i> Buat Penugasan Baru';
        document.getElementById('formTugas').action = "{{ route('admin.jadwal.tugas.store', $jadwal->id) }}";
        document.getElementById('tugasMethodContainer').innerHTML = '';
        document.getElementById('tugas_judul').value = '';
        document.getElementById('tugas_deskripsi').value = '';
        fpMulai.clear();
        fpTenggat.clear();
    }

    function openEditTugas(id, judul, deskripsi, waktuMulai, tenggatWaktu) {
        document.getElementById('modalTugasTitle').innerHTML = '<i class="fas fa-edit text-amber-500"></i> Edit Penugasan';
        document.getElementById('formTugas').action = "{{ url('admin/tugas') }}/" + id;
        document.getElementById('tugasMethodContainer').innerHTML = '<input type="hidden" name="_method" value="PUT">';
        document.getElementById('tugas_judul').value = judul;
        document.getElementById('tugas_deskripsi').value = deskripsi;
        
        // Mengisi nilai tanggal ke kalender Flatpickr
        fpMulai.setDate(waktuMulai);
        fpTenggat.setDate(tenggatWaktu);

        const modal = document.getElementById('modalTambahTugas');
        modal.classList.remove('hidden');
        setTimeout(() => modal.classList.remove('opacity-0'), 10);
    }

    // SCRIPT AUTO-OPEN MODAL SAAT ERROR VALIDASI
    document.addEventListener("DOMContentLoaded", function() {
        @if($errors->any())
            // Jika error terkait tugas (ada input tenggat_waktu / error file_tugas), buka modal tugas. Jika tidak, buka materi.
            @if(old('tenggat_waktu') !== null || $errors->has('file_tugas') || $errors->has('tenggat_waktu'))
                toggleModal('modalTambahTugas');
            @else
                toggleModal('modalTambahMateri');
            @endif
        @endif
    });
</script>
@endpush
@endsection