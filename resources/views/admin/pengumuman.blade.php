@extends('layouts.admin')

@section('content')
<div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8 gap-4 relative">
    <div>
        <h1 class="text-2xl font-black text-slate-800">Pengumuman & Kalender Akademik</h1>
        <p class="text-slate-500 text-sm mt-1">Kelola pengumuman sekolah dan pantau agenda akademik SD Gembala Baik 1.</p>
    </div>
    
    <button onclick="toggleModal('modalTambahPengumuman')" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-xl font-bold shadow-lg shadow-blue-600/20 transition-all text-sm shrink-0 flex items-center gap-2">
        <i class="fas fa-bullhorn"></i> Buat Pengumuman Baru
    </button>
</div>

<!-- ================= DAFTAR PENGUMUMAN AKTIF ================= -->
<div class="space-y-6 mb-10">
    <div class="flex items-center justify-between">
        <h2 class="text-lg font-bold text-slate-800 flex items-center gap-2">
            <i class="fas fa-newspaper text-blue-500"></i> Pengumuman Sekolah Terbaru
        </h2>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        @forelse($pengumumans as $p)
            @php
                // Logika Warna Berdasarkan Kategori
                $warna = [
                    'Informasi Umum' => ['bg' => 'bg-blue-500', 'badgeBg' => 'bg-blue-50', 'badgeText' => 'text-blue-600', 'hover' => 'group-hover:text-blue-600'],
                    'Penting' => ['bg' => 'bg-amber-500', 'badgeBg' => 'bg-amber-50', 'badgeText' => 'text-amber-600', 'hover' => 'group-hover:text-amber-600'],
                    'Kegiatan' => ['bg' => 'bg-emerald-500', 'badgeBg' => 'bg-emerald-50', 'badgeText' => 'text-emerald-600', 'hover' => 'group-hover:text-emerald-600'],
                ][$p->kategori] ?? ['bg' => 'bg-slate-500', 'badgeBg' => 'bg-slate-50', 'badgeText' => 'text-slate-600', 'hover' => 'group-hover:text-slate-600'];
            @endphp
            
            <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6 hover:shadow-md transition-all relative overflow-hidden flex flex-col justify-between group">
                <div class="absolute top-0 left-0 w-2 h-full {{ $warna['bg'] }}"></div>
                <div>
                    <div class="flex justify-between items-start mb-3 pl-2">
                        <span class="{{ $warna['badgeBg'] }} {{ $warna['badgeText'] }} px-3 py-1 rounded-md text-xs font-bold uppercase tracking-wider">{{ $p->kategori }}</span>
                        <!-- Menggunakan Carbon translatedFormat untuk Jam dan Tanggal Lengkap -->
                        <span class="text-xs font-medium text-slate-400"><i class="far fa-clock mr-1"></i> {{ $p->created_at->translatedFormat('H:i, d F Y') }}</span>
                    </div>
                    <h3 class="text-lg font-bold text-slate-800 mb-2 pl-2 {{ $warna['hover'] }} transition-colors">{{ $p->judul }}</h3>
                    <p class="text-slate-500 text-sm leading-relaxed pl-2 whitespace-pre-line">{{ $p->isi }}</p>
                </div>
                <div class="flex items-center justify-between border-t border-slate-100 pt-4 mt-6 pl-2">
                    <span class="text-xs font-bold text-slate-400">Oleh: {{ $p->penulis }}</span>
                    <div class="flex gap-2">
                        <!-- Tombol Edit -->
                        <button onclick="toggleModal('modalEditPengumuman{{ $p->id }}')" class="w-8 h-8 rounded-lg bg-slate-50 text-slate-400 hover:text-blue-500 hover:bg-blue-50 flex items-center justify-center transition-colors"><i class="fas fa-edit text-xs"></i></button>
                        
                        <!-- Tombol Hapus (Sekarang memicu Modal Kustom) -->
                        <button type="button" onclick="toggleModal('modalHapusPengumuman{{ $p->id }}')" class="w-8 h-8 rounded-lg bg-slate-50 text-slate-400 hover:text-red-500 hover:bg-red-50 flex items-center justify-center transition-colors"><i class="fas fa-trash-alt text-xs"></i></button>
                    </div>
                </div>
            </div>

            <!-- MODAL EDIT PENGUMUMAN -->
            <div id="modalEditPengumuman{{ $p->id }}" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
                <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" onclick="toggleModal('modalEditPengumuman{{ $p->id }}')"></div>
                <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg mx-4 relative z-10">
                    <div class="flex justify-between items-center p-6 border-b border-slate-100">
                        <h3 class="text-lg font-bold text-slate-800"><i class="fas fa-edit text-blue-500 mr-2"></i> Edit Pengumuman</h3>
                        <button onclick="toggleModal('modalEditPengumuman{{ $p->id }}')" class="text-slate-400 hover:text-red-500 transition-colors"><i class="fas fa-times text-xl"></i></button>
                    </div>
                    
                    <form action="{{ route('admin.pengumuman.update', $p->id) }}" method="POST" class="p-6">
                        @csrf @method('PUT')
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-bold text-slate-700 mb-1">Judul Pengumuman</label>
                                <input type="text" name="judul" value="{{ $p->judul }}" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none text-sm transition-all" required>
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-slate-700 mb-1">Kategori / Keterangan</label>
                                <select name="kategori" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none text-sm transition-all" required>
                                    <option value="Informasi Umum" {{ $p->kategori == 'Informasi Umum' ? 'selected' : '' }}>Informasi Umum</option>
                                    <option value="Penting" {{ $p->kategori == 'Penting' ? 'selected' : '' }}>Penting / Urgent</option>
                                    <option value="Kegiatan" {{ $p->kategori == 'Kegiatan' ? 'selected' : '' }}>Kegiatan Sekolah</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-slate-700 mb-1">Isi Pengumuman</label>
                                <textarea name="isi" rows="4" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none text-sm transition-all" required>{{ $p->isi }}</textarea>
                            </div>
                        </div>
                        <div class="flex justify-end gap-3 mt-8 pt-4 border-t border-slate-100">
                            <button type="button" onclick="toggleModal('modalEditPengumuman{{ $p->id }}')" class="px-5 py-2.5 rounded-xl text-slate-500 font-bold hover:bg-slate-100 transition-colors text-sm">Batal</button>
                            <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold shadow-lg shadow-blue-600/20 transition-all text-sm">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- MODAL HAPUS PENGUMUMAN (Kustom) -->
            <div id="modalHapusPengumuman{{ $p->id }}" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
                <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" onclick="toggleModal('modalHapusPengumuman{{ $p->id }}')"></div>
                <div class="bg-white rounded-3xl shadow-2xl w-full max-w-sm mx-4 relative z-10 p-6 text-center border border-slate-100">
                    <div class="w-16 h-16 rounded-full bg-red-100 text-red-500 flex items-center justify-center text-2xl mx-auto mb-4">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <h3 class="text-xl font-black text-slate-800 mb-2">Hapus Pengumuman?</h3>
                    <p class="text-sm text-slate-500 mb-6">Pengumuman <span class="font-bold text-slate-800">"{{ \Illuminate\Support\Str::limit($p->judul, 25) }}"</span> akan dihapus permanen.</p>
                    <div class="flex gap-3 justify-center">
                        <button type="button" onclick="toggleModal('modalHapusPengumuman{{ $p->id }}')" class="px-4 py-2.5 rounded-xl font-bold text-slate-500 hover:bg-slate-100 transition-colors">Batal</button>
                        <form action="{{ route('admin.pengumuman.destroy', $p->id) }}" method="POST">
                            @csrf 
                            @method('DELETE')
                            <button type="submit" class="px-5 py-2.5 rounded-xl font-bold bg-red-500 hover:bg-red-600 text-white shadow-lg shadow-red-500/20 transition-all">Ya, Hapus!</button>
                        </form>
                    </div>
                </div>
            </div>

        @empty
            <div class="col-span-full py-12 text-center text-slate-400 bg-white rounded-3xl border border-slate-100 border-dashed">
                <i class="fas fa-bullhorn text-5xl mb-4 opacity-50 block"></i>
                <p class="font-bold">Belum ada pengumuman yang diterbitkan saat ini.</p>
            </div>
        @endforelse
    </div>
</div>

<!-- ================= KALENDER AKADEMIK DENGAN TEMA ADMIN ================= -->
@include('partials.kalender-sekolah', ['theme' => 'admin'])

<!-- ================= MODAL TAMBAH PENGUMUMAN ================= -->
<div id="modalTambahPengumuman" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
    <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" onclick="toggleModal('modalTambahPengumuman')"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg mx-4 relative z-10">
        <div class="flex justify-between items-center p-6 border-b border-slate-100">
            <h3 class="text-lg font-bold text-slate-800"><i class="fas fa-bullhorn text-blue-500 mr-2"></i> Buat Pengumuman Baru</h3>
            <button onclick="toggleModal('modalTambahPengumuman')" class="text-slate-400 hover:text-red-500 transition-colors"><i class="fas fa-times text-xl"></i></button>
        </div>
        
        <form action="{{ route('admin.pengumuman.store') }}" method="POST" class="p-6">
            @csrf
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1">Judul Pengumuman</label>
                    <input type="text" name="judul" placeholder="Cth: Penyesuaian Jam Belajar" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none text-sm transition-all" required>
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1">Kategori / Keterangan</label>
                    <select name="kategori" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none text-sm transition-all" required>
                        <option value="Informasi Umum">Informasi Umum</option>
                        <option value="Penting">Penting / Urgent</option>
                        <option value="Kegiatan">Kegiatan Sekolah</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1">Isi Pengumuman</label>
                    <textarea name="isi" rows="4" placeholder="Tuliskan detail pengumuman secara rinci..." class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none text-sm transition-all" required></textarea>
                </div>
            </div>
            <div class="flex justify-end gap-3 mt-8 pt-4 border-t border-slate-100">
                <button type="button" onclick="toggleModal('modalTambahPengumuman')" class="px-5 py-2.5 rounded-xl text-slate-500 font-bold hover:bg-slate-100 transition-colors text-sm">Batal</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold shadow-lg shadow-blue-600/20 transition-all text-sm">Terbitkan Pengumuman</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Fungsi Toggle Modal yang diseragamkan dengan halaman lainnya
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
</script>
@endpush