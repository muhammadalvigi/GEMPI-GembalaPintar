@extends('layouts.ortu')

@section('title', 'Pengaturan Akun')

@section('content')
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-gray-800">Pengaturan Akun</h1>
        <p class="text-sm text-gray-500 font-medium mt-1">Kelola informasi kontak dan preferensi notifikasi Anda.</p>
    </div>

    <div class="flex flex-col md:flex-row gap-8">
        
        <div class="w-full md:w-64 shrink-0">
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-3">
                <nav class="space-y-1">
                    <a href="#" class="flex items-center gap-3 px-4 py-3 bg-secondaryLight text-amber-600 font-semibold rounded-xl transition-colors">
                        <i class="fa-regular fa-user w-5 text-center"></i> Profil & Kontak
                    </a>
                    <a href="#" class="flex items-center gap-3 px-4 py-3 text-gray-600 font-medium hover:bg-gray-50 hover:text-amber-600 rounded-xl transition-colors">
                        <i class="fa-solid fa-shield-halved w-5 text-center"></i> Keamanan & Sandi
                    </a>
                    <a href="#" class="flex items-center gap-3 px-4 py-3 text-gray-600 font-medium hover:bg-gray-50 hover:text-amber-600 rounded-xl transition-colors">
                        <i class="fa-regular fa-bell w-5 text-center"></i> Notifikasi
                    </a>
                </nav>
            </div>
        </div>

        <div class="flex-1 space-y-6">
            
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 lg:p-8">
                <h3 class="font-bold text-lg text-gray-800 mb-6">Foto Profil Wali</h3>
                <div class="flex items-center gap-6">
                    <div class="relative group">
                        <img src="https://placehold.co/100x100/f59e0b/white?text=OT" alt="Foto Profil Wali" class="w-24 h-24 rounded-full border-4 border-white shadow-md object-cover">
                        <button class="absolute bottom-0 right-0 w-8 h-8 bg-gray-900 text-white rounded-full flex items-center justify-center border-2 border-white hover:bg-amber-500 transition-colors cursor-pointer shadow-sm">
                            <i class="fa-solid fa-camera text-xs"></i>
                        </button>
                    </div>
                    <div>
                        <div class="flex gap-3 mb-2">
                            <button class="bg-secondary hover:bg-yellow-500 text-white text-sm font-bold py-2 px-4 rounded-xl transition-colors shadow-sm">Unggah Baru</button>
                            <button class="bg-gray-50 hover:bg-gray-100 text-gray-600 border border-gray-200 text-sm font-bold py-2 px-4 rounded-xl transition-colors">Hapus</button>
                        </div>
                        <p class="text-xs text-gray-400 font-medium mt-2">Format JPG, GIF atau PNG. Ukuran maksimal 2MB.</p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 lg:p-8">
                <h3 class="font-bold text-lg text-gray-800 mb-6">Informasi Kontak & Data Anak</h3>
                <form class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Nama Wali Murid</label>
                            <input type="text" value="Bapak/Ibu Saputra" class="w-full bg-gray-50 border border-gray-200 text-gray-800 rounded-xl px-4 py-3 font-medium focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 focus:bg-white transition-all">
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Nomor Telepon / WhatsApp</label>
                            <input type="text" value="0812-3456-7890" class="w-full bg-gray-50 border border-gray-200 text-gray-800 rounded-xl px-4 py-3 font-medium focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 focus:bg-white transition-all">
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Email Aktif</label>
                            <input type="email" value="ortu.andi@email.com" class="w-full bg-gray-50 border border-gray-200 text-gray-800 rounded-xl px-4 py-3 font-medium focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 focus:bg-white transition-all">
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Nama Siswa Terhubung (NIS)</label>
                            <div class="relative">
                                <!-- Data siswa dikunci (readonly) agar tidak bisa diubah sembarangan -->
                                <input type="text" value="Andi Saputra (23241001)" class="w-full bg-gray-100 border border-gray-200 text-gray-500 rounded-xl px-4 py-3 font-medium outline-none cursor-not-allowed" readonly>
                                <div class="absolute inset-y-0 right-0 flex items-center pr-4 pointer-events-none">
                                    <i class="fa-solid fa-lock text-gray-400"></i>
                                </div>
                            </div>
                            <p class="text-[10px] text-gray-400 mt-1.5 font-bold uppercase tracking-wide">* Data siswa hanya bisa diubah oleh Admin</p>
                        </div>
                    </div>
                    
                    <div class="pt-6 border-t border-gray-100 flex justify-end">
                        <button type="button" class="bg-secondary hover:bg-yellow-500 text-white font-bold py-3 px-8 rounded-xl transition-colors shadow-md shadow-yellow-200 flex items-center">
                            <i class="fa-solid fa-floppy-disk mr-2"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection