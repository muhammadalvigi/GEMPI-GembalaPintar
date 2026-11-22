@extends(auth()->user()->role === 'guru' ? 'layouts.guru' : 'layouts.admin')

@section('content')
<!-- Header Utama -->
<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-black text-slate-800 tracking-tight">Jadwal Pelajaran</h1>
        <p class="text-slate-500 text-sm mt-1">Atur jadwal tatap muka, guru pengampu, dan alokasi waktu per kelas.</p>
    </div>
    <button onclick="toggleModal('modalTambahJadwal')" class="w-fit bg-amber-500 hover:bg-amber-600 text-white font-bold py-2.5 px-6 rounded-xl shadow-lg shadow-amber-500/20 transition-all flex items-center gap-2">
        <i class="fas fa-plus"></i> Tambah Jadwal
    </button>
</div>

<!-- Alert Notifikasi Sukses -->
@if(session('success'))
    <div class="mb-6 bg-emerald-50 text-emerald-600 p-4 rounded-2xl font-bold border border-emerald-200 flex items-center gap-3 shadow-sm">
        <i class="fas fa-check-circle text-xl"></i> {{ session('success') }}
    </div>
@endif

<!-- FITUR FILTER KELAS -->
<div class="mb-6 bg-white p-5 rounded-3xl border border-slate-200/80 shadow-sm flex flex-col lg:flex-row lg:items-center gap-4 justify-between">
    <div class="flex items-center gap-4 w-full">
        <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl shadow-sm shrink-0">
            <i class="fas fa-filter"></i>
        </div>
        <div>
            <p class="text-[11px] font-black text-slate-400 uppercase tracking-wider mb-0.5">Filter Jadwal Berdasarkan</p>
            <p class="font-bold text-slate-800 text-sm">Pilih Ruang Kelas</p>
        </div>
    </div>
    
    <form action="{{ route('admin.jadwal') }}" method="GET" class="w-full lg:w-auto" id="formFilterJadwal">
        <select name="kelas" onchange="document.getElementById('formFilterJadwal').submit()" class="w-full lg:w-64 bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 cursor-pointer shadow-sm">
            <option value="Semua Kelas" {{ (isset($kelasAktif) && $kelasAktif == 'Semua Kelas') ? 'selected' : '' }}>-- Tampilkan Semua Kelas --</option>
            @foreach($daftar_kelas as $k)
                <option value="{{ $k->nama_kelas }}" {{ (isset($kelasAktif) && $kelasAktif == $k->nama_kelas) ? 'selected' : '' }}>
                    Kelas {{ $k->nama_kelas }}
                </option>
            @endforeach
        </select>
    </form>
</div>

<!-- Tabel Daftar Jadwal -->
<div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden mb-8">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 text-slate-500 text-[11px] uppercase tracking-wider border-b border-slate-100">
                    <th class="px-6 py-4 font-extrabold w-48">Hari & Waktu</th>
                    <th class="px-6 py-4 font-extrabold">Kelas</th>
                    <th class="px-6 py-4 font-extrabold">Mata Pelajaran</th>
                    <th class="px-6 py-4 font-extrabold">Guru Pengampu</th>
                    <th class="px-6 py-4 font-extrabold text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-sm">
                @php
                    $mappingHari = [
                        'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu',
                        'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu'
                    ];
                    $hariIni = $mappingHari[date('l')] ?? '';
                @endphp

                @forelse($jadwals as $jadwal)
                    @php 
                        $isHariIni = (strtolower(trim($jadwal->hari)) === strtolower(trim($hariIni))); 
                        $jumlahSiswa = \App\Models\User::where('role', 'ortu')
                                        ->where('kelas', $jadwal->kelas->nama_kelas ?? '')
                                        ->count();
                    @endphp
                    
                    <tr class="transition-colors group {{ $isHariIni ? 'bg-amber-50/70 hover:bg-amber-100/60 border-l-4 border-amber-500' : 'hover:bg-slate-50/50' }}">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2">
                                <span class="inline-block {{ $isHariIni ? 'bg-amber-500 text-white shadow-md shadow-amber-500/30' : 'bg-blue-50 text-blue-700 border border-blue-100' }} text-[11px] font-black px-3 py-1 rounded-lg uppercase">
                                    {{ $jadwal->hari }}
                                </span>
                                @if($isHariIni)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-800 border border-amber-300">
                                        <span class="w-1.5 h-1.5 mr-1 bg-amber-600 rounded-full animate-ping"></span> HARI INI
                                    </span>
                                @endif
                            </div>
                            <div class="font-mono text-slate-700 font-bold text-xs mt-2">
                                <i class="far fa-clock text-amber-500 mr-1"></i> {{ date('H:i', strtotime($jadwal->jam_mulai)) }} - {{ date('H:i', strtotime($jadwal->jam_selesai)) }} WIB
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <span class="font-black text-slate-800 text-base">Kelas {{ $jadwal->kelas->nama_kelas ?? '-' }}</span>
                                <button type="button" onclick="toggleModal('modalDetailKelas{{ $jadwal->id }}')" class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white flex items-center gap-1.5 transition-all text-[11px] font-bold shadow-sm border border-blue-200/50" title="Lihat Daftar Siswa">
                                    <i class="fas fa-users"></i> {{ $jumlahSiswa }} Siswa
                                </button>
                            </div>
                        </td>
                        <td class="px-6 py-4 font-black text-emerald-600">
                            {{ \App\Models\MataPelajaran::find($jadwal->mapel_id)->nama_mapel ?? '-' }}
                        </td>
                        <td class="px-6 py-4 text-slate-700 font-bold flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center text-xs font-bold shrink-0 border border-slate-200">
                                {{ strtoupper(substr($jadwal->guru->name ?? 'A', 0, 1)) }}
                            </div>
                            {{ $jadwal->guru->name ?? 'Belum Diatur' }}
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('admin.jadwal.absensi', $jadwal->id) }}" class="px-3.5 py-2 rounded-xl bg-emerald-50 text-emerald-600 hover:bg-emerald-500 hover:text-white flex items-center justify-center transition-all shadow-sm text-[11px] font-bold gap-1.5 border border-emerald-200/50" title="Rekap Absensi">
                                    <i class="fas fa-clipboard-user text-sm"></i> Absen
                                </a>
                                <a href="{{ route('admin.jadwal.materi', $jadwal->id) }}" class="px-3.5 py-2 rounded-xl bg-blue-50 text-blue-600 hover:bg-blue-500 hover:text-white flex items-center justify-center transition-all shadow-sm text-[11px] font-bold gap-1.5 border border-blue-200/50" title="Materi & Tugas">
                                    <i class="fas fa-book text-sm"></i> Materi & Tugas
                                </a>
                                <button type="button" onclick="toggleModal('modalEditJadwal{{ $jadwal->id }}')" class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 hover:bg-amber-500 hover:text-white flex items-center justify-center transition-all shadow-sm border border-amber-200/50" title="Edit Jadwal">
                                    <i class="fas fa-pen text-sm"></i>
                                </button>
                                <button type="button" onclick="toggleModal('modalHapusJadwal{{ $jadwal->id }}')" class="w-9 h-9 rounded-xl bg-red-50 text-red-500 hover:bg-red-500 hover:text-white flex items-center justify-center transition-all shadow-sm border border-red-200/50" title="Hapus Jadwal">
                                    <i class="fas fa-trash text-sm"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center text-slate-400">
                            <i class="fas fa-calendar-times text-5xl mb-4 opacity-20 block"></i>
                            @if(isset($kelasAktif) && $kelasAktif !== 'Semua Kelas')
                                <p class="font-black text-lg text-slate-600">Jadwal Kosong</p>
                                <p class="text-sm mt-1">Belum ada jadwal pelajaran yang dibuat untuk <strong>Kelas {{ $kelasAktif }}</strong>.</p>
                            @else
                                <p class="font-black text-lg text-slate-600">Tidak Ada Jadwal</p>
                                <p class="text-sm mt-1">Belum ada jadwal pelajaran yang didaftarkan ke sistem.</p>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@php
    $opsi_hari = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
@endphp


<!-- ========================================== -->
<!-- DAFTAR MODAL LOOPING (EDIT, HAPUS, DETAIL) -->
<!-- ========================================== -->
@foreach($jadwals as $jadwal)
    <!-- Modal Detail Anggota Kelas -->
    <div id="modalDetailKelas{{ $jadwal->id }}" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="toggleModal('modalDetailKelas{{ $jadwal->id }}')"></div>
        <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg mx-4 relative z-10 p-6 border border-slate-100 max-h-[85vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4 pb-3 border-b border-slate-100">
                <h3 class="font-bold text-slate-800 flex items-center gap-2">
                    <i class="fas fa-users text-blue-600"></i> Daftar Siswa Kelas {{ $jadwal->kelas->nama_kelas ?? 'Belum Diatur' }}
                </h3>
                <button type="button" onclick="toggleModal('modalDetailKelas{{ $jadwal->id }}')" class="text-slate-400 hover:text-red-500 bg-slate-100 w-8 h-8 rounded-full flex items-center justify-center"><i class="fas fa-times"></i></button>
            </div>
            
            <p class="text-xs text-slate-500 mb-4">Mata Pelajaran: <span class="font-bold text-slate-800">{{ \App\Models\MataPelajaran::find($jadwal->mapel_id)->nama_mapel ?? '-' }}</span> (Pengampu: {{ $jadwal->guru->name ?? 'Belum Diatur' }})</p>

            @php
                $namaKelas = $jadwal->kelas->nama_kelas ?? '';
                $siswaKelas = \App\Models\User::where('role', 'ortu')
                    ->whereRaw('LOWER(kelas) = ?', [strtolower(trim($namaKelas))])
                    ->get();
            @endphp

            <div class="space-y-2">
                @forelse($siswaKelas as $index => $s)
                    <div class="flex items-center justify-between p-3 bg-slate-50 rounded-2xl border border-slate-100">
                        <div class="flex items-center gap-3">
                            <span class="w-6 h-6 rounded-full bg-blue-100 text-blue-600 font-bold text-xs flex items-center justify-center">{{ $index + 1 }}</span>
                            <div>
                                <p class="font-bold text-slate-800 text-sm">{{ $s->name }}</p>
                                <p class="text-[11px] text-slate-400 font-mono">{{ $s->username }}</p>
                            </div>
                        </div>
                        <span class="text-[10px] bg-emerald-50 text-emerald-600 font-bold px-2.5 py-1 rounded-lg border border-emerald-100 uppercase tracking-wider">Aktif</span>
                    </div>
                @empty
                    <div class="text-center py-8 text-slate-400">
                        <i class="fas fa-user-slash text-3xl mb-2 opacity-40"></i>
                        <p class="text-xs font-bold">Belum ada siswa yang terdaftar di kelas ini.</p>
                    </div>
                @endforelse
            </div>

            <div class="mt-6 pt-4 border-t border-slate-100 flex justify-end">
                <button type="button" onclick="toggleModal('modalDetailKelas{{ $jadwal->id }}')" class="px-5 py-2.5 rounded-xl font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 transition-colors">Tutup</button>
            </div>
        </div>
    </div>

    <!-- Modal Edit Jadwal -->
    <div id="modalEditJadwal{{ $jadwal->id }}" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="toggleModal('modalEditJadwal{{ $jadwal->id }}')"></div>
        <div class="bg-white rounded-3xl shadow-2xl w-full max-w-2xl mx-4 relative z-10 max-h-[90vh] overflow-y-auto border border-slate-100">
            <div class="p-6 border-b border-slate-100 flex justify-between items-center sticky top-0 bg-white/95 backdrop-blur-md z-20">
                <h3 class="text-xl font-black text-slate-800 flex items-center gap-2">
                    <i class="fas fa-edit text-amber-500"></i> Edit Jadwal Pelajaran
                </h3>
                <button type="button" onclick="toggleModal('modalEditJadwal{{ $jadwal->id }}')" class="text-slate-400 hover:text-red-500 bg-slate-100 w-8 h-8 rounded-full flex items-center justify-center"><i class="fas fa-times"></i></button>
            </div>
            <form action="{{ route('admin.jadwal.update', $jadwal->id) }}" method="POST" class="p-6 space-y-5">
                @csrf 
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Hari</label>
                        <select name="hari" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-500 transition-all" required>
                            <option value="" disabled>-- Pilih Hari --</option>
                            @foreach($opsi_hari as $hari)
                                <option value="{{ $hari }}" {{ $jadwal->hari == $hari ? 'selected' : '' }}>{{ $hari }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Kelas</label>
                        <select name="kelas_id" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-500 transition-all" required>
                            <option value="" disabled>-- Pilih Kelas --</option>
                            @foreach($daftar_kelas as $itemKelas)
                                <option value="{{ $itemKelas->id }}" {{ $jadwal->kelas_id == $itemKelas->id ? 'selected' : '' }}>Kelas {{ $itemKelas->nama_kelas }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Guru Pengampu</label>
                    <select name="guru_id" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-500 transition-all" required>
                        <option value="" disabled>-- Pilih Guru Pengampu --</option>
                        @foreach($gurus as $itemGuru)
                            <option value="{{ $itemGuru->id }}" {{ $jadwal->guru_id == $itemGuru->id ? 'selected' : '' }}>
                                {{ $itemGuru->name }} ({{ $itemGuru->mata_pelajaran ?? 'Belum Diatur' }})
                            </option>
                        @endforeach
                    </select>
                    <p class="text-[10px] text-amber-600 mt-1.5 font-bold"><i class="fas fa-info-circle"></i> Mata pelajaran otomatis mengikuti data profil guru yang dipilih.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5 bg-slate-50 p-5 rounded-2xl border border-slate-100">
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Jam Mulai (WIB)</label>
                        <input type="text" name="jam_mulai" value="{{ date('H:i', strtotime($jadwal->jam_mulai)) }}" oninput="autoCorrectTime(this)" maxlength="5" placeholder="07:30" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm font-mono font-bold focus:outline-none focus:ring-2 focus:ring-amber-500 transition-all text-center" required>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Jam Selesai (WIB)</label>
                        <input type="text" name="jam_selesai" value="{{ date('H:i', strtotime($jadwal->jam_selesai)) }}" oninput="autoCorrectTime(this)" maxlength="5" placeholder="09:00" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm font-mono font-bold focus:outline-none focus:ring-2 focus:ring-amber-500 transition-all text-center" required>
                    </div>
                </div>

                <div class="pt-5 border-t border-slate-100 flex justify-end gap-3">
                    <button type="button" onclick="toggleModal('modalEditJadwal{{ $jadwal->id }}')" class="px-5 py-2.5 rounded-xl font-bold text-slate-500 bg-slate-100 hover:bg-slate-200 transition-colors">Batal</button>
                    <button type="submit" class="px-6 py-2.5 rounded-xl font-bold bg-amber-500 hover:bg-amber-600 text-white shadow-lg shadow-amber-500/20 transition-all">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Hapus Jadwal -->
    <div id="modalHapusJadwal{{ $jadwal->id }}" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="toggleModal('modalHapusJadwal{{ $jadwal->id }}')"></div>
        <div class="bg-white rounded-3xl shadow-2xl w-full max-w-sm mx-4 relative z-10 p-6 text-center border border-slate-100">
            <div class="w-20 h-20 rounded-full bg-rose-50 text-rose-500 flex items-center justify-center text-4xl mx-auto mb-4 border border-rose-100">
                <i class="fas fa-trash-alt"></i>
            </div>
            <h3 class="text-xl font-black text-slate-800 mb-2">Hapus Jadwal?</h3>
            <p class="text-sm text-slate-500 mb-6 font-medium">Jadwal <span class="font-bold text-slate-800">{{ \App\Models\MataPelajaran::find($jadwal->mapel_id)->nama_mapel ?? '-' }}</span> di Kelas {{ $jadwal->kelas->nama_kelas ?? 'Belum Diatur' }} akan dihapus permanen beserta data absensinya.</p>
            <div class="flex gap-3 justify-center">
                <button type="button" onclick="toggleModal('modalHapusJadwal{{ $jadwal->id }}')" class="px-5 py-2.5 rounded-xl w-full font-bold text-slate-500 bg-slate-100 hover:bg-slate-200 transition-colors">Batal</button>
                <form action="{{ route('admin.jadwal.destroy', $jadwal->id) }}" method="POST" class="w-full">
                    @csrf 
                    @method('DELETE')
                    <button type="submit" class="px-5 py-2.5 rounded-xl w-full font-bold bg-rose-500 hover:bg-rose-600 text-white shadow-lg shadow-rose-500/20 transition-all">Ya, Hapus!</button>
                </form>
            </div>
        </div>
    </div>
@endforeach


<!-- Modal Tambah Jadwal Baru -->
<div id="modalTambahJadwal" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="toggleModal('modalTambahJadwal')"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-2xl mx-4 relative z-10 max-h-[90vh] overflow-y-auto border border-slate-100">
        <div class="p-6 border-b border-slate-100 flex justify-between items-center sticky top-0 bg-white/95 backdrop-blur-md z-20">
            <h3 class="text-xl font-black text-slate-800 flex items-center gap-2">
                <i class="fas fa-plus-circle text-amber-500"></i> Tambah Jadwal Baru
            </h3>
            <button type="button" onclick="toggleModal('modalTambahJadwal')" class="text-slate-400 hover:text-red-500 bg-slate-100 w-8 h-8 rounded-full flex items-center justify-center"><i class="fas fa-times"></i></button>
        </div>
        <div class="p-6">
            <!-- PESAN ERROR KINI MUNCUL DI SINI, TERMASUK ERROR BENTROK JADWAL -->
            @if($errors->any() && !request()->routeIs('*.update*'))
                <div class="mb-5 bg-rose-50 text-rose-600 p-4 rounded-xl font-bold border border-rose-200 shadow-sm text-sm">
                    <p class="font-black mb-1"><i class="fas fa-exclamation-triangle"></i> TERDAPAT KESALAHAN INPUT:</p>
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach($errors->all() as $error)
                            <li>
                                @if(str_contains(strtolower($error), 'kelas id field is required'))
                                    Kolom Kelas wajib dipilih.
                                @elseif(str_contains(strtolower($error), 'guru id field is required'))
                                    Kolom Guru Pengampu wajib dipilih.
                                @elseif(str_contains(strtolower($error), 'after:jam_mulai'))
                                    Jam Selesai harus lebih lambat dari Jam Mulai.
                                @else
                                    {{ $error }}
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('admin.jadwal.store') }}" method="POST" class="space-y-5">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Hari</label>
                        <select name="hari" class="w-full bg-slate-50 border {{ $errors->has('hari') || $errors->has('bentrok') ? 'border-rose-500' : 'border-slate-200' }} rounded-xl px-4 py-3 text-sm font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-500 transition-all" required>
                            <option value="" disabled selected>-- Pilih Hari --</option>
                            @foreach($opsi_hari as $hari)
                                <option value="{{ $hari }}" {{ old('hari') == $hari ? 'selected' : '' }}>{{ $hari }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Kelas</label>
                        <select name="kelas_id" class="w-full bg-slate-50 border {{ $errors->has('kelas_id') ? 'border-rose-500' : 'border-slate-200' }} rounded-xl px-4 py-3 text-sm font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-500 transition-all" required>
                            <option value="" disabled selected>-- Pilih Kelas --</option>
                            @foreach($daftar_kelas as $itemKelas)
                                <option value="{{ $itemKelas->id }}" {{ old('kelas_id') == $itemKelas->id ? 'selected' : '' }}>Kelas {{ $itemKelas->nama_kelas }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Guru Pengampu</label>
                    <select name="guru_id" class="w-full bg-slate-50 border {{ $errors->has('guru_id') || $errors->has('bentrok') ? 'border-rose-500' : 'border-slate-200' }} rounded-xl px-4 py-3 text-sm font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-500 transition-all" required>
                        <option value="" disabled selected>-- Pilih Guru Pengampu --</option>
                        @foreach($gurus as $itemGuru)
                            <option value="{{ $itemGuru->id }}" {{ old('guru_id') == $itemGuru->id ? 'selected' : '' }}>
                                {{ $itemGuru->name }} ({{ $itemGuru->mata_pelajaran ?? 'Belum Diatur' }})
                            </option>
                        @endforeach
                    </select>
                    <p class="text-[10px] text-amber-600 mt-1.5 font-bold"><i class="fas fa-info-circle"></i> Mata pelajaran otomatis mengikuti data profil guru yang dipilih.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5 bg-slate-50 p-5 rounded-2xl border border-slate-100">
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Jam Mulai (WIB)</label>
                        <input type="text" name="jam_mulai" value="{{ old('jam_mulai') }}" oninput="autoCorrectTime(this)" maxlength="5" placeholder="07:30" class="w-full bg-white border {{ $errors->has('jam_mulai') || $errors->has('bentrok') ? 'border-rose-500 ring-1 ring-rose-500' : 'border-slate-200' }} rounded-xl px-4 py-3 text-sm font-mono font-bold focus:outline-none focus:ring-2 focus:ring-amber-500 transition-all text-center" required>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Jam Selesai (WIB)</label>
                        <input type="text" name="jam_selesai" value="{{ old('jam_selesai') }}" oninput="autoCorrectTime(this)" maxlength="5" placeholder="09:00" class="w-full bg-white border {{ $errors->has('jam_selesai') || $errors->has('bentrok') ? 'border-rose-500 ring-1 ring-rose-500' : 'border-slate-200' }} rounded-xl px-4 py-3 text-sm font-mono font-bold focus:outline-none focus:ring-2 focus:ring-amber-500 transition-all text-center" required>
                    </div>
                </div>

                <div class="pt-5 border-t border-slate-100 flex justify-end gap-3">
                    <button type="button" onclick="toggleModal('modalTambahJadwal')" class="px-5 py-2.5 rounded-xl font-bold text-slate-500 bg-slate-100 hover:bg-slate-200 transition-colors">Batal</button>
                    <button type="submit" class="px-6 py-2.5 rounded-xl font-bold bg-amber-500 hover:bg-amber-600 text-white shadow-lg shadow-amber-500/20 transition-all">Simpan Jadwal</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function autoCorrectTime(input) {
        if (input.value.includes('.')) input.value = input.value.replace(/\./g, ':');
        input.value = input.value.replace(/[^0-9:]/g, '');
        if (input.value.length === 4 && !input.value.includes(':')) {
            input.value = input.value.substring(0, 2) + ':' + input.value.substring(2);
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
        // Otomatis membuka modal Tambah Jadwal jika ada error validasi atau bentrok
        @if($errors->any() && !request()->routeIs('*.update*'))
            toggleModal('modalTambahJadwal');
        @endif
    });
</script>
@endpush