@extends('layouts.ortu')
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
</style>
@endpush

@section('content')
@php
    $userLogin = auth()->user();

    // Cari data pada tabel siswa / siswas jika terpisah dari tabel user
    $siswaRecord = null;
    foreach (['siswa', 'siswas'] as $tblSiswa) {
        if (\Illuminate\Support\Facades\Schema::hasTable($tblSiswa)) {
            $q = \Illuminate\Support\Facades\DB::table($tblSiswa);
            $hasCondition = false;

            if (!empty($userLogin->siswa_id)) {
                $q->orWhere('id', $userLogin->siswa_id);
                $hasCondition = true;
            }
            if (\Illuminate\Support\Facades\Schema::hasColumn($tblSiswa, 'user_id')) {
                $q->orWhere('user_id', $userLogin->id);
                $hasCondition = true;
            }
            $nisnUser = trim((string) ($userLogin->nisn ?? ($userLogin->nis ?? ($userLogin->username ?? ''))));
            if ($nisnUser !== '') {
                if (\Illuminate\Support\Facades\Schema::hasColumn($tblSiswa, 'nisn')) {
                    $q->orWhere('nisn', $nisnUser);
                    $hasCondition = true;
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn($tblSiswa, 'nis')) {
                    $q->orWhere('nis', $nisnUser);
                    $hasCondition = true;
                }
            }
            $namaUser = trim((string) ($userLogin->name ?? ''));
            if ($namaUser !== '') {
                if (\Illuminate\Support\Facades\Schema::hasColumn($tblSiswa, 'nama')) {
                    $q->orWhereRaw('LOWER(TRIM(nama)) = ?', [strtolower($namaUser)]);
                    $hasCondition = true;
                } elseif (\Illuminate\Support\Facades\Schema::hasColumn($tblSiswa, 'name')) {
                    $q->orWhereRaw('LOWER(TRIM(name)) = ?', [strtolower($namaUser)]);
                    $hasCondition = true;
                }
            }

            if ($hasCondition) {
                $siswaRecord = $q->first();
                if ($siswaRecord) break;
            }
        }
    }

    // Helper ambil nilai pertama yang tidak kosong dari $userLogin atau $siswaRecord
    $pickVal = function (array $keys, $default = '') use ($siswaRecord, $userLogin) {
        foreach ($keys as $k) {
            if ($userLogin && isset($userLogin->{$k}) && trim((string) $userLogin->{$k}) !== '') {
                return trim((string) $userLogin->{$k});
            }
            if ($siswaRecord && isset($siswaRecord->{$k}) && trim((string) $siswaRecord->{$k}) !== '') {
                return trim((string) $siswaRecord->{$k});
            }
        }
        return $default;
    };

    // Identitas Terkunci (Hanya Admin yang bisa mengubah)
    $nisnValue = $pickVal(['nisn', 'nis', 'nomor_induk', 'username'], '-');
    $usernameValue = $pickVal(['username', 'nisn', 'nis'], $nisnValue);
    $nisnUsernameDisplay = ($nisnValue !== '-' && $usernameValue !== '-' && $nisnValue !== $usernameValue)
        ? $nisnValue . ' / ' . $usernameValue
        : ($nisnValue !== '-' ? $nisnValue : $usernameValue);

    $kelasRaw = $pickVal(['kelas', 'nama_kelas'], '-');
    $kelasDisplay = $kelasRaw !== '-'
        ? 'Kelas ' . trim(preg_replace('/^kelas\s*/i', '', $kelasRaw))
        : 'Belum diatur';

    // Data Siswa & Kontak Wali (Saling terhubung dengan Data Siswa Admin)
    $namaSiswa = old('nama', $pickVal(['name', 'nama'], 'Nama Siswa'));
    $namaOrtu  = old('nama_ortu', $pickVal(['nama_ortu', 'nama_wali', 'orang_tua'], ''));
    $noHp      = old('no_hp', $pickVal(['no_hp', 'no_telp', 'telepon', 'phone', 'whatsapp'], ''));

    $emailRaw  = old('email', $pickVal(['email'], ''));
    $email     = str_ends_with(strtolower($emailRaw), '@siswa.gempi.local') ? '' : $emailRaw;

    // Foto Profil saat ini
    $fotoDb = $pickVal(['foto', 'avatar', 'profile_photo_path', 'foto_profil'], '');
    $fotoUrl = '';
    if ($fotoDb !== '') {
        if (str_starts_with($fotoDb, 'http://') || str_starts_with($fotoDb, 'https://')) {
            $fotoUrl = $fotoDb;
        } else {
            $cleanFoto = preg_replace('#^(public/|storage/)#', '', ltrim($fotoDb, '/'));
            if (\Illuminate\Support\Facades\Storage::disk('public')->exists($cleanFoto)) {
                $fotoUrl = asset('storage/' . $cleanFoto);
            } elseif (file_exists(public_path($fotoDb))) {
                $fotoUrl = asset($fotoDb);
            }
        }
    }

    $inisialSiswa = strtoupper(mb_substr(trim($namaSiswa ?: 'S'), 0, 1));
@endphp

<!-- Header Utama -->
<div class="mb-8">
    <h1 class="text-3xl font-black text-slate-800 tracking-tight flex flex-wrap items-center gap-3">
        Pengaturan Akun
        <span class="bg-amber-50 text-amber-700 text-xs font-black px-3.5 py-1.5 rounded-full border border-amber-200 uppercase tracking-wider">
            <i class="fas fa-user-graduate mr-1"></i> Portal Orang Tua &amp; Siswa
        </span>
    </h1>
    <p class="text-slate-500 text-sm mt-1">Kelola informasi siswa, nama orang tua/wali, nomor telepon/WhatsApp orang tua, foto profil, dan keamanan kata sandi Anda.</p>
</div>

<!-- Alert Notifikasi Sukses -->
@if(session('success'))
    <div class="mb-6 bg-emerald-50 text-emerald-700 p-4 rounded-2xl font-bold border border-emerald-200 shadow-sm flex items-center gap-3">
        <i class="fas fa-check-circle text-lg text-emerald-600"></i>
        <span class="text-sm">{{ session('success') }}</span>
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

<!-- Grid Utama dengan Alpine.js State -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8" x-data="{ 
    openPhoto: false, 
    hasPhoto: {{ $fotoUrl !== '' ? 'true' : 'false' }}, 
    photoUrl: @js($fotoUrl),
    hapusFoto: false
}">
    
    <!-- Kolom Kiri: Kartu Ringkasan Profil Siswa -->
    <div class="space-y-6">
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6 text-center">
            
            <!-- Foto Profil Interaktif -->
            <div class="relative inline-block mb-4 group cursor-pointer transition-transform duration-300 hover:scale-105" @click="if(hasPhoto) openPhoto = true">
                <img :src="photoUrl" x-show="hasPhoto" alt="Foto Siswa" class="w-28 h-28 rounded-full object-cover shadow-lg border-4 border-white mx-auto">
                <div x-show="!hasPhoto" class="w-28 h-28 rounded-full bg-gradient-to-tr from-amber-500 to-orange-500 text-white font-black text-4xl flex items-center justify-center shadow-lg shadow-amber-500/20 border-4 border-white mx-auto">
                    {{ $inisialSiswa }}
                </div>
                <div x-show="hasPhoto" class="absolute inset-0 bg-slate-900/40 rounded-full opacity-0 group-hover:opacity-100 flex items-center justify-center transition-opacity duration-300">
                    <i class="fas fa-search-plus text-white text-3xl drop-shadow-md"></i>
                </div>
                <span class="absolute bottom-1 right-1 w-7 h-7 bg-emerald-500 border-2 border-white rounded-full flex items-center justify-center text-white text-xs shadow-md z-10" title="Akun Aktif">
                    <i class="fas fa-check"></i>
                </span>
            </div>

            <h3 class="text-xl font-black text-slate-800">{{ $namaSiswa }}</h3>
            <p class="text-xs font-mono font-bold text-amber-600 mt-1">NISN/User: {{ $nisnUsernameDisplay }}</p>

            <div class="mt-4 pt-4 border-t border-slate-100 space-y-2 text-left text-xs font-medium text-slate-600">
                <div class="flex items-center justify-between py-1.5 px-3 rounded-xl bg-slate-50">
                    <span class="text-slate-400 font-bold">Kelas:</span>
                    <span class="font-black text-amber-700 bg-amber-100 px-2.5 py-0.5 rounded-full text-[10px]">{{ $kelasDisplay }}</span>
                </div>
                <div class="flex items-center justify-between py-1.5 px-3 rounded-xl bg-slate-50">
                    <span class="text-slate-400 font-bold">Wali Murid:</span>
                    <span class="font-bold text-slate-800 truncate max-w-[150px]">{{ $namaOrtu ?: '-' }}</span>
                </div>
                <div class="flex items-center justify-between py-1.5 px-3 rounded-xl bg-slate-50">
                    <span class="text-slate-400 font-bold">No. HP Ortu:</span>
                    <span class="font-bold text-emerald-700 truncate max-w-[150px]">{{ $noHp ?: '-' }}</span>
                </div>
                <div class="flex items-center justify-between py-1.5 px-3 rounded-xl bg-slate-50">
                    <span class="text-slate-400 font-bold">Email:</span>
                    <span class="font-bold text-slate-800 truncate max-w-[150px]">{{ $email ?: '-' }}</span>
                </div>
            </div>
        </div>

        <!-- Petunjuk -->
        <div class="bg-amber-50/80 rounded-3xl border border-amber-200/80 p-6 text-xs text-amber-950 space-y-3 shadow-sm">
            <div class="flex items-center gap-2.5 font-black text-amber-950 uppercase tracking-wider text-xs">
                <i class="fas fa-info-circle text-amber-600 text-base"></i>
                <span>Petunjuk Pengaturan</span>
            </div>
            <ul class="list-disc pl-4 space-y-1.5 font-medium leading-relaxed text-slate-700">
                <li>Klik pada foto profil untuk <strong>memperbesarnya</strong>.</li>
                <li>Foto baru yang diunggah akan langsung muncul pratinjaunya (Live Preview).</li>
                <li>Perubahan nama, wali murid, dan <strong>No. Telepon / WhatsApp Orang Tua</strong> akan otomatis tersinkron dengan data sekolah.</li>
                <li><strong>NISN / Username</strong> dan <strong>Kelas</strong> dikunci oleh sistem dan hanya dapat diubah oleh Admin.</li>
            </ul>
        </div>
    </div>

    <!-- Kolom Kanan: Form Edit Profil & Upload Foto -->
    <div class="lg:col-span-2">
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-8">
            <h3 class="text-lg font-black text-slate-800 mb-6 flex items-center gap-2.5 border-b border-slate-100 pb-4">
                <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-sm border border-amber-100">
                    <i class="fas fa-user-edit"></i>
                </span>
                Perbarui Informasi Akun
            </h3>

            <form action="{{ route('ortu.pengaturan.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                @csrf
                @method('PUT')
                <input type="hidden" name="hapus_foto" :value="hapusFoto ? '1' : '0'">

                <!-- Unggah Foto Profil -->
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider">Unggah Foto Profil Baru</label>
                        <button type="button"
                                x-show="hasPhoto"
                                @click="hasPhoto = false; photoUrl = ''; hapusFoto = true; $refs.fotoInput.value = '';"
                                class="text-[11px] font-bold text-rose-600 hover:text-rose-700 flex items-center gap-1 cursor-pointer">
                            <i class="fas fa-trash-alt"></i> Hapus Foto
                        </button>
                    </div>
                    <input type="file"
                           x-ref="fotoInput"
                           name="foto"
                           accept="image/*"
                           class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm font-medium focus:outline-none file:mr-3 file:py-1.5 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-amber-50 file:text-amber-700 hover:file:bg-amber-100 cursor-pointer transition-colors"
                           @change="
                               if ($event.target.files && $event.target.files[0]) {
                                   hapusFoto = false;
                                   let reader = new FileReader();
                                   reader.onload = (e) => {
                                       photoUrl = e.target.result;
                                       hasPhoto = true;
                                   };
                                   reader.readAsDataURL($event.target.files[0]);
                               }
                           ">
                    <p class="text-[11px] text-slate-400 mt-1">Format didukung: JPG, JPEG, PNG, WEBP (Maksimal 2MB).</p>
                </div>

                <div class="border-t border-slate-100 my-4"></div>

                <!-- Identitas Siswa & Kontak Wali (Terhubung Langsung dengan Data Siswa Admin) -->
                <div class="space-y-4">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-wider flex items-center gap-1.5">
                        <i class="fas fa-id-card text-amber-500"></i> Identitas Siswa &amp; Kontak Wali
                    </p>

                    <!-- NISN / Username & Kelas (Dikunci / Readonly) -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-2">NISN / Username</label>
                            <div class="relative">
                                <input type="text"
                                       value="{{ $nisnUsernameDisplay }}"
                                       class="w-full bg-slate-100 border border-slate-200 rounded-xl pl-4 pr-10 py-3 text-sm font-mono font-bold text-slate-500 cursor-not-allowed outline-none"
                                       readonly
                                       disabled>
                                <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400" title="Dikunci oleh Admin">
                                    <i class="fas fa-lock text-xs"></i>
                                </span>
                            </div>
                            <p class="text-[10px] text-slate-400 mt-1 font-semibold">* NISN / Username tidak dapat diubah</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-2">Kelas</label>
                            <div class="relative">
                                <input type="text"
                                       value="{{ $kelasDisplay }}"
                                       class="w-full bg-slate-100 border border-slate-200 rounded-xl pl-4 pr-10 py-3 text-sm font-bold text-slate-500 cursor-not-allowed outline-none"
                                       readonly
                                       disabled>
                                <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400" title="Dikunci oleh Admin">
                                    <i class="fas fa-lock text-xs"></i>
                                </span>
                            </div>
                            <p class="text-[10px] text-slate-400 mt-1 font-semibold">* Penempatan kelas diatur oleh Admin</p>
                        </div>
                    </div>

                    <!-- Nama Siswa / Akun & Nama Orang Tua / Wali -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-2">Nama Lengkap Siswa / Akun</label>
                            <input type="text"
                                   name="nama"
                                   value="{{ $namaSiswa }}"
                                   class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:bg-white transition-all"
                                   required>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-2">Nama Orang Tua / Wali</label>
                            <input type="text"
                                   name="nama_ortu"
                                   value="{{ $namaOrtu }}"
                                   placeholder="Nama ayah / ibu / wali"
                                   class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:bg-white transition-all">
                        </div>
                    </div>

                    <!-- Nomor Telepon / WhatsApp Orang Tua & Email -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-2">No. Telepon / WhatsApp Orang Tua</label>
                            <input type="text"
                                   name="no_hp"
                                   value="{{ $noHp }}"
                                   placeholder="Contoh: 081234567890"
                                   class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:bg-white transition-all"
                                   required>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-2">Alamat Email (Opsional)</label>
                            <input type="email"
                                   name="email"
                                   value="{{ $email }}"
                                   placeholder="nama@email.com"
                                   class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:bg-white transition-all">
                        </div>
                    </div>
                </div>

                <div class="border-t border-slate-100 my-6"></div>

                <!-- Keamanan Password -->
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-black text-slate-400 uppercase tracking-wider flex items-center gap-1.5">
                            <i class="fas fa-lock text-amber-500"></i> Ubah Kata Sandi
                        </p>
                        <span class="text-[11px] font-bold text-amber-600 bg-amber-50 px-2.5 py-0.5 rounded-full border border-amber-100">Opsional</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-2">Kata Sandi Baru</label>
                            <div class="relative" x-data="{ showPass: false }">
                                <input type="password" autocomplete="current-password" :type="showPass ? 'text' : 'password'" name="password" placeholder="Minimal 6 karakter" class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-4 pr-10 py-3 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-amber-500 focus:bg-white transition-all">
                                <button type="button" @click="showPass = !showPass" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-amber-600 transition-colors text-sm cursor-pointer">
                                    <i :class="showPass ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
                                </button>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-2">Konfirmasi Kata Sandi Baru</label>
                            <div class="relative" x-data="{ showPassConf: false }">
                                <input type="password" autocomplete="current-password" :type="showPassConf ? 'text' : 'password'" name="password_confirmation" placeholder="Ulangi kata sandi baru" class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-4 pr-10 py-3 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-amber-500 focus:bg-white transition-all">
                                <button type="button" @click="showPassConf = !showPassConf" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-amber-600 transition-colors text-sm cursor-pointer">
                                    <i :class="showPassConf ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pt-6 border-t border-slate-100 flex justify-end gap-3 mt-8">
                    <button type="button" onclick="window.location.href='{{ route('ortu.dasbor') }}'" class="px-5 py-2.5 rounded-xl font-bold text-slate-500 hover:bg-slate-100 transition-colors text-xs cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-6 py-3 rounded-xl font-bold bg-amber-500 hover:bg-amber-600 text-white shadow-lg shadow-amber-500/20 transition-all transform hover:-translate-y-0.5 text-xs flex items-center gap-2 cursor-pointer">
                        <i class="fas fa-save"></i> Simpan Pengaturan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL PERBESAR FOTO (LIGHTBOX) -->
    <template x-if="true">
        <div x-show="openPhoto" x-cloak class="fixed inset-0 z-[100] flex items-center justify-center">
            <div class="absolute inset-0 bg-slate-900/70 backdrop-blur-sm transition-opacity" @click="openPhoto = false" x-transition.opacity></div>
            <div class="relative z-10 p-4 w-full max-w-sm flex flex-col items-center" x-show="openPhoto" x-transition.scale.origin.center>
                <button type="button" @click="openPhoto = false" class="absolute -top-12 right-0 md:-right-8 text-white hover:text-rose-400 text-3xl transition-colors focus:outline-none cursor-pointer">
                    <i class="fas fa-times"></i>
                </button>
                <img :src="photoUrl" class="w-full h-auto rounded-[2rem] shadow-2xl border-4 border-white/20 object-cover">
            </div>
        </div>
    </template>
</div>
@endsection