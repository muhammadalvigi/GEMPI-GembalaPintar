@extends('layouts.admin')

@section('content')
<!-- Header Utama -->
<div class="mb-8">
    <h1 class="text-3xl font-black text-slate-800 tracking-tight flex items-center gap-3">
        Pengaturan Akun
        <span class="bg-blue-50 text-blue-700 text-xs font-black px-3.5 py-1.5 rounded-full border border-blue-200 uppercase tracking-wider">
            <i class="fas fa-user-shield mr-1"></i> Administrator
        </span>
    </h1>
    <p class="text-slate-500 text-sm mt-1">Kelola informasi profil, foto avatar, email, username, dan kata sandi akses sistem kendali utama.</p>
</div>

<!-- Alert Notifikasi -->
@if(session('success'))
    <div class="mb-6 bg-emerald-50 text-emerald-600 p-4 rounded-2xl font-bold border border-emerald-200 flex items-center gap-3 shadow-sm">
        <i class="fas fa-check-circle text-xl"></i> {{ session('success') }}
    </div>
@endif

@if($errors->any())
    <div class="mb-6 bg-red-50 text-red-600 p-4 rounded-2xl font-bold border border-red-200 shadow-sm">
        <ul class="list-disc pl-5 text-sm space-y-1">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    
    <!-- Kolom Kiri: Kartu Ringkasan Profil Admin -->
    <div class="space-y-6">
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6 text-center">
            <div class="relative inline-block mb-4">
                @if($admin && $admin->foto)
                    <img src="{{ asset('storage/' . $admin->foto) }}" alt="Foto Admin" class="w-28 h-28 rounded-full object-cover shadow-lg border-4 border-white mx-auto">
                @else
                    <div class="w-28 h-28 rounded-full bg-gradient-to-tr from-blue-600 to-indigo-600 text-white font-black text-4xl flex items-center justify-center shadow-lg shadow-blue-500/20 border-4 border-white mx-auto">
                        {{ strtoupper(substr($admin->name ?? 'A', 0, 1)) }}
                    </div>
                @endif
                <span class="absolute bottom-1 right-1 w-7 h-7 bg-emerald-500 border-2 border-white rounded-full flex items-center justify-center text-white text-xs shadow-md" title="Akun Aktif">
                    <i class="fas fa-check"></i>
                </span>
            </div>

            <h3 class="text-xl font-black text-slate-800">{{ $admin->name ?? 'Administrator' }}</h3>
            <p class="text-xs font-mono font-bold text-blue-600 mt-1">@ {{ $admin->username ?? 'admin' }}</p>

            <div class="mt-4 pt-4 border-t border-slate-100 space-y-2 text-left text-xs font-medium text-slate-600">
                <div class="flex items-center justify-between py-1.5 px-3 rounded-xl bg-slate-50">
                    <span class="text-slate-400 font-bold">Peran (Role):</span>
                    <span class="font-black text-purple-700 bg-purple-100 px-2.5 py-0.5 rounded-full uppercase text-[10px]">Administrator</span>
                </div>
                <div class="flex items-center justify-between py-1.5 px-3 rounded-xl bg-slate-50">
                    <span class="text-slate-400 font-bold">Alamat Email:</span>
                    <span class="font-bold text-slate-800 truncate max-w-[150px]">{{ $admin->email ?? '-' }}</span>
                </div>
                <div class="flex items-center justify-between py-1.5 px-3 rounded-xl bg-slate-50">
                    <span class="text-slate-400 font-bold">Status Sistem:</span>
                    <span class="font-bold text-emerald-600 flex items-center gap-1">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span> Online
                    </span>
                </div>
            </div>
        </div>

        <!-- Petunjuk -->
        <div class="bg-blue-50/80 rounded-3xl border border-blue-200/80 p-6 text-xs text-blue-900 space-y-3">
            <div class="flex items-center gap-2.5 font-black text-blue-950 uppercase tracking-wider text-xs">
                <i class="fas fa-shield-alt text-blue-600 text-base"></i>
                <span>Petunjuk Keamanan Akun</span>
            </div>
            <ul class="list-disc pl-4 space-y-1.5 font-medium leading-relaxed text-slate-700">
                <li>Anda bisa login menggunakan <strong>Username</strong>, <strong>Email</strong>, maupun <strong>Nama Lengkap</strong>.</li>
                <li>Gunakan foto berformat JPG/PNG dengan ukuran maksimal 2 MB.</li>
                <li>Jika tidak ingin mengubah password, biarkan bidang password kosong.</li>
            </ul>
        </div>
    </div>

    <!-- Kolom Kanan: Form Edit Profil & Upload Foto -->
    <div class="lg:col-span-2">
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-8">
            <h3 class="text-lg font-black text-slate-800 mb-6 flex items-center gap-2.5 border-b border-slate-100 pb-4">
                <span class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-sm border border-blue-100">
                    <i class="fas fa-user-cog"></i>
                </span>
                Perbarui Informasi & Foto Profil
            </h3>

            <form action="{{ route('admin.pengaturan.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                @csrf
                @method('PUT')

                <!-- Unggah Foto Profil -->
                <div>
                    <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-2">Unggah Foto Profil Admin</label>
                    <input type="file" name="foto" accept="image/*" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm font-medium focus:outline-none file:mr-3 file:py-1.5 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer">
                    <p class="text-[11px] text-slate-400 mt-1">Format: JPG, JPEG, PNG (Maksimal 2MB).</p>
                </div>

                <div class="border-t border-slate-100 my-4"></div>

                <!-- Identitas Pengguna -->
                <div class="space-y-4">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-wider">Identitas Pengguna</p>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-2">Nama Lengkap Administrator</label>
                        <input type="text" name="name" value="{{ old('name', $admin->name ?? '') }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all" required>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-2">Username Admin</label>
                            <input type="text" name="username" value="{{ old('username', $admin->username ?? '') }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-mono font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all" required>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-2">Alamat Email</label>
                            <input type="email" name="email" value="{{ old('email', $admin->email ?? '') }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all" required>
                        </div>
                    </div>
                </div>

                <div class="border-t border-slate-100 my-6"></div>

                <!-- Keamanan Password -->
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-black text-slate-400 uppercase tracking-wider">Ubah Kata Sandi (Opsional)</p>
                        <span class="text-[11px] font-bold text-amber-600 bg-amber-50 px-2.5 py-0.5 rounded-full border border-amber-100">Kosongkan jika tidak diganti</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-2">Kata Sandi Baru</label>
                            <div class="relative" x-data="{ showPass: false }">
                                <input type="password" autocomplete="current-password" :type="showPass ? 'text' : 'password'" name="password" placeholder="Minimal 6 karakter" class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-4 pr-10 py-3 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all">
                                <button type="button" @click="showPass = !showPass" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-blue-600 transition-colors text-sm">
                                    <i :class="showPass ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
                                </button>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-2">Konfirmasi Kata Sandi Baru</label>
                            <div class="relative" x-data="{ showPassConf: false }">
                                <input type="password" autocomplete="current-password" :type="showPassConf ? 'text' : 'password'" name="password_confirmation" placeholder="Ulangi kata sandi baru" class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-4 pr-10 py-3 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all">
                                <button type="button" @click="showPassConf = !showPassConf" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-blue-600 transition-colors text-sm">
                                    <i :class="showPassConf ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

               <div class="pt-6 border-t border-slate-100 flex justify-end gap-3">
                    <button type="button" onclick="window.location.href='{{ route('admin.dasbor') }}'" class="px-5 py-2.5 rounded-xl font-bold text-slate-500 hover:bg-slate-100 transition-colors text-xs">
                        Batal
                    </button>
                    <button type="submit" class="px-6 py-3 rounded-xl font-bold bg-blue-600 hover:bg-blue-700 text-white shadow-lg shadow-blue-600/20 transition-all text-xs flex items-center gap-2">
                        <i class="fas fa-save"></i> Simpan Perubahan Akun
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection