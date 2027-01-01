@extends('layouts.guru')
@section('title', 'Pengaturan Akun')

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
    [x-cloak] { display: none !important; }
</style>
@endpush

@section('content')
@php
    $cleanFotoPath = !empty($guru->foto) ? ltrim(preg_replace('#^storage/#', '', (string) $guru->foto), '/') : '';
    $hasValidPhoto = $cleanFotoPath !== '' && \Illuminate\Support\Facades\Storage::disk('public')->exists($cleanFotoPath);
    $initialPhotoUrl = $hasValidPhoto ? asset('storage/' . $cleanFotoPath) . '?v=' . time() : '';
@endphp

<!-- Header Utama -->
<div class="mb-8">
    <h1 class="text-3xl font-black text-slate-800 tracking-tight flex items-center gap-3">
        Pengaturan Akun
        <span class="bg-blue-50 text-blue-700 text-xs font-black px-3.5 py-1.5 rounded-full border border-blue-200 uppercase tracking-wider">
            <i class="fas fa-chalkboard-teacher mr-1"></i> Portal Guru
        </span>
    </h1>
    <p class="text-slate-500 text-sm mt-1">Kelola informasi profil, foto, identitas, dan keamanan kata sandi Anda.</p>
</div>

<!-- Alert Notifikasi Sukses -->
@if(session('success'))
    <div class="mb-6 bg-emerald-50 text-emerald-700 p-4 rounded-2xl font-bold border border-emerald-200 shadow-sm flex items-center gap-3 text-sm">
        <i class="fas fa-check-circle text-emerald-600 text-lg"></i>
        <span>{{ session('success') }}</span>
    </div>
@endif

<!-- Alert Notifikasi Error -->
@if($errors->any())
    <div class="mb-6 bg-rose-50 text-rose-600 p-4 rounded-2xl font-bold border border-rose-200 shadow-sm flex items-start gap-3">
        <i class="fas fa-exclamation-triangle mt-1 text-lg"></i>
        <ul class="list-disc pl-5 text-sm space-y-1">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<!-- Membungkus seluruh grid dengan Alpine.js state -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8" x-data="{ 
    openPhoto: false, 
    hasPhoto: {{ $hasValidPhoto ? 'true' : 'false' }}, 
    photoUrl: '{{ $initialPhotoUrl }}',
    removePhoto: false
}">
    
    <!-- Kolom Kiri: Kartu Ringkasan Profil Guru -->
    <div class="space-y-6">
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6 text-center">
            
            <!-- Foto Profil Interaktif (Hover Zoom & Live Preview) -->
            <div class="relative inline-block mb-4 group cursor-pointer transition-transform duration-300 hover:scale-105" @click="if(hasPhoto) openPhoto = true">
                
                <!-- Gambar (Muncul jika punya foto/baru dipilih) -->
                <img :src="photoUrl" x-show="hasPhoto" alt="Foto Guru" class="w-28 h-28 rounded-full object-cover shadow-lg border-4 border-white mx-auto">
                
                <!-- Inisial (Muncul jika tidak ada foto / setelah dihapus) -->
                <div x-show="!hasPhoto" class="w-28 h-28 rounded-full bg-gradient-to-tr from-blue-600 to-indigo-600 text-white font-black text-4xl flex items-center justify-center shadow-lg shadow-blue-500/20 border-4 border-white mx-auto">
                    {{ strtoupper(substr($guru->name ?? 'G', 0, 1)) }}
                </div>

                <!-- Overlay Kaca Pembesar (Hover) -->
                <div x-show="hasPhoto" class="absolute inset-0 bg-slate-900/40 rounded-full opacity-0 group-hover:opacity-100 flex items-center justify-center transition-opacity duration-300">
                    <i class="fas fa-search-plus text-white text-3xl drop-shadow-md"></i>
                </div>

                <!-- Lencana Aktif -->
                <span class="absolute bottom-1 right-1 w-7 h-7 bg-emerald-500 border-2 border-white rounded-full flex items-center justify-center text-white text-xs shadow-md z-10" title="Akun Aktif">
                    <i class="fas fa-check"></i>
                </span>
            </div>

            <h3 class="text-xl font-black text-slate-800">{{ $guru->name ?? 'Nama Guru' }}</h3>
            <p class="text-xs font-mono font-bold text-blue-600 mt-1">NIP/User: {{ $guru->username ?? '-' }}</p>

            <div class="mt-4 pt-4 border-t border-slate-100 space-y-2 text-left text-xs font-medium text-slate-600">
                <div class="flex items-center justify-between py-1.5 px-3 rounded-xl bg-slate-50">
                    <span class="text-slate-400 font-bold">Wali Kelas:</span>
                    <span class="font-black text-blue-700 bg-blue-100 px-2.5 py-0.5 rounded-full text-[10px]">{{ $guru->wali_kelas ?? 'Bukan Wali' }}</span>
                </div>
                <div class="flex items-center justify-between py-1.5 px-3 rounded-xl bg-slate-50">
                    <span class="text-slate-400 font-bold">Email:</span>
                    <span class="font-bold text-slate-800 truncate max-w-[150px]">{{ $guru->email ?? '-' }}</span>
                </div>
            </div>
        </div>

        <!-- Petunjuk -->
        <div class="bg-blue-50/80 rounded-3xl border border-blue-200/80 p-6 text-xs text-blue-900 space-y-3 shadow-sm">
            <div class="flex items-center gap-2.5 font-black text-blue-950 uppercase tracking-wider text-xs">
                <i class="fas fa-info-circle text-blue-600 text-base"></i>
                <span>Petunjuk Pengaturan</span>
            </div>
            <ul class="list-disc pl-4 space-y-1.5 font-medium leading-relaxed text-slate-700">
                <li>Klik pada foto profil untuk <strong>memperbesarnya</strong>.</li>
                <li>Foto baru yang diunggah akan langsung muncul pratinjaunya (Live Preview).</li>
                <li>Klik <strong>Hapus Foto</strong> lalu tekan <strong>Simpan Pengaturan</strong> untuk kembali ke avatar inisial.</li>
                <li>Username digunakan untuk login ke portal guru.</li>
                <li>Kosongkan kolom password baru jika tidak ingin mengganti password.</li>
            </ul>
        </div>
    </div>

    <!-- Kolom Kanan: Form Edit Profil & Upload Foto -->
    <div class="lg:col-span-2">
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-8">
            <h3 class="text-lg font-black text-slate-800 mb-6 flex items-center gap-2.5 border-b border-slate-100 pb-4">
                <span class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-sm border border-blue-100">
                    <i class="fas fa-user-edit"></i>
                </span>
                Perbarui Informasi Akun
            </h3>

            <form action="{{ route('guru.pengaturan.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                @csrf
                @method('PUT')
                <input type="hidden" name="hapus_foto" :value="removePhoto ? '1' : '0'">

                <!-- Unggah Foto Profil + Tombol Hapus Foto (Sama seperti Pengaturan Ortu) -->
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider">Unggah Foto Profil Baru</label>
                        <button type="button"
                                x-show="hasPhoto"
                                x-cloak
                                @click="
                                    hasPhoto = false;
                                    photoUrl = '';
                                    removePhoto = true;
                                    if ($refs.fotoInput) $refs.fotoInput.value = '';
                                "
                                class="inline-flex items-center gap-1.5 text-xs font-extrabold text-rose-600 hover:text-rose-700 transition-colors cursor-pointer">
                            <i class="fas fa-trash-alt"></i>
                            <span>Hapus Foto</span>
                        </button>
                    </div>

                    <input type="file" x-ref="fotoInput" name="foto" accept="image/jpeg,image/png,image/jpg,image/webp" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm font-medium focus:outline-none file:mr-3 file:py-1.5 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer transition-colors"
                    @change="
                        if ($event.target.files && $event.target.files[0]) {
                            let reader = new FileReader();
                            reader.onload = (e) => {
                                photoUrl = e.target.result;
                                hasPhoto = true;
                                removePhoto = false;
                            };
                            reader.readAsDataURL($event.target.files[0]);
                        }
                    ">
                    <p class="text-[11px] text-slate-400 mt-1">Format didukung: JPG, JPEG, PNG, WEBP (Maksimal 2MB).</p>
                    <p x-show="removePhoto" x-cloak class="text-[11px] font-bold text-rose-600 mt-1.5 flex items-center gap-1.5">
                        <i class="fas fa-info-circle"></i>
                        <span>Foto profil ditandai untuk dihapus. Klik <strong>Simpan Pengaturan</strong> untuk menyimpan perubahan.</span>
                    </p>
                </div>

                <div class="border-t border-slate-100 my-4"></div>

                <!-- Identitas Pengguna -->
                <div class="space-y-4">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-wider flex items-center gap-1.5"><i class="fas fa-id-card"></i> Identitas Guru</p>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-2">Nama Lengkap</label>
                        <input type="text" name="name" value="{{ old('name', $guru->name ?? '') }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all" required>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-2">NIP / Username</label>
                            <input type="text" name="username" value="{{ old('username', $guru->username ?? '') }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-mono font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all" required>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-2">Alamat Email (Opsional)</label>
                            <input type="email" name="email" value="{{ old('email', $guru->email ?? '') }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all">
                        </div>
                    </div>

                    <!-- Input Riwayat Pendidikan -->
                    <div>
                        <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-2">Riwayat Pendidikan</label>
                        <input type="text" name="riwayat_pendidikan" value="{{ old('riwayat_pendidikan', $guru->riwayat_pendidikan ?? '') }}" placeholder="Contoh: S1 Pendidikan" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all">
                    </div>
                </div>

                <div class="border-t border-slate-100 my-6"></div>

                <!-- Keamanan Password -->
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-black text-slate-400 uppercase tracking-wider flex items-center gap-1.5"><i class="fas fa-lock text-amber-500"></i> Ubah Kata Sandi</p>
                        <span class="text-[11px] font-bold text-amber-600 bg-amber-50 px-2.5 py-0.5 rounded-full border border-amber-100">Opsional</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-2">Kata Sandi Baru</label>
                            <div class="relative" x-data="{ showPass: false }">
                                <input type="password" autocomplete="current-password" :type="showPass ? 'text' : 'password'" name="password" placeholder="Minimal 6 karakter" class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-4 pr-10 py-3 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-amber-500 focus:bg-white transition-all">
                                <button type="button" @click="showPass = !showPass" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-amber-600 transition-colors text-sm">
                                    <i :class="showPass ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
                                </button>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-2">Konfirmasi Kata Sandi Baru</label>
                            <div class="relative" x-data="{ showPassConf: false }">
                                <input type="password" autocomplete="current-password" :type="showPassConf ? 'text' : 'password'" name="password_confirmation" placeholder="Ulangi kata sandi baru" class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-4 pr-10 py-3 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-amber-500 focus:bg-white transition-all">
                                <button type="button" @click="showPassConf = !showPassConf" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-amber-600 transition-colors text-sm">
                                    <i :class="showPassConf ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pt-6 border-t border-slate-100 flex justify-end gap-3 mt-8">
                    <button type="button" onclick="window.location.href='{{ route('guru.dasbor') }}'" class="px-5 py-2.5 rounded-xl font-bold text-slate-500 hover:bg-slate-100 transition-colors text-xs">
                        Batal
                    </button>
                    <button type="submit" class="px-6 py-3 rounded-xl font-bold bg-blue-600 hover:bg-blue-700 text-white shadow-lg shadow-blue-600/20 transition-all transform hover:-translate-y-0.5 text-xs flex items-center gap-2">
                        <i class="fas fa-save"></i> Simpan Pengaturan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL PERBESAR FOTO (LIGHTBOX) -->
    <template x-if="true">
        <div x-show="openPhoto" x-cloak class="fixed inset-0 z-[100] flex items-center justify-center">
            <!-- Background Backdrop -->
            <div class="absolute inset-0 bg-slate-900/70 backdrop-blur-sm transition-opacity" @click="openPhoto = false" x-transition.opacity></div>
            
            <!-- Foto Besar -->
            <div class="relative z-10 p-4 w-full max-w-sm flex flex-col items-center" x-show="openPhoto" x-transition.scale.origin.center>
                <!-- Tombol Tutup (X) -->
                <button type="button" @click="openPhoto = false" class="absolute -top-12 right-0 md:-right-8 text-white hover:text-rose-400 text-3xl transition-colors focus:outline-none">
                    <i class="fas fa-times"></i>
                </button>
                
                <img :src="photoUrl" class="w-full h-auto rounded-[2rem] shadow-2xl border-4 border-white/20 object-cover">
            </div>
        </div>
    </template>
</div>
@endsection