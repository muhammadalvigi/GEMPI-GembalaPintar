<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Administrator - SD Gembala Baik 1</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <!-- AOS CSS -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Nunito', 'sans-serif'] },
                    colors: {
                        tertiary: '#10B981', // Hijau Admin
                        darkBlue: '#1E3A8A',
                    }
                }
            }
        }
    </script>
    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center px-4 relative overflow-hidden font-sans">
    
    <!-- Latar Belakang Dekoratif Khusus Admin -->
    <div class="absolute top-0 w-full h-1/2 bg-tertiary/20 rounded-b-[100px] -z-10" data-aos="fade-down" data-aos-duration="1500"></div>

    <div class="bg-white p-8 md:p-10 rounded-3xl shadow-xl max-w-md w-full border border-gray-100 my-8" data-aos="zoom-in-up" data-aos-duration="1200">
        
        <!-- Header & Logo Sekolah -->
        <div class="text-center mb-8">
            <div class="inline-block mb-3" data-aos="flip-left" data-aos-delay="300">
                <img src="{{ url('/logogb1.png', [], false) }}" alt="Logo SD Gembala Baik 1" class="w-16 h-16 mx-auto object-contain drop-shadow-md">
            </div>
            <h2 class="text-2xl font-black text-darkBlue tracking-tight" data-aos="fade-up" data-aos-delay="400">Portal Administrator</h2>
            <p class="text-gray-500 text-sm mt-1 font-medium" data-aos="fade-up" data-aos-delay="500">Kelola sistem, pengguna, dan data master</p>
        </div>

        <!-- ================= KOTAK PESAN ERROR ================= -->
        @if($errors->any() || session('error'))
            <div class="bg-red-50 border border-red-200 text-red-600 p-4 rounded-2xl mb-6 text-sm font-bold shadow-sm" data-aos="fade-up" data-aos-delay="550">
                <div class="flex items-center gap-2 mb-1">
                    <i class="fa-solid fa-triangle-exclamation text-red-500"></i> Gagal Masuk!
                </div>
                <ul class="list-disc list-inside font-medium ml-1 text-xs">
                    @if(session('error'))
                        <li>{{ session('error') }}</li>
                    @endif
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <!-- ====================================================== -->

        <!-- Perbaikan Action URL ke /login/admin -->
        <form action="{{ route('login.admin.submit', [], false) }}" method="POST">
            @csrf
            
            <!-- Input Username / Email -->
            <div class="mb-5" data-aos="fade-up" data-aos-delay="600">
                <label class="block text-sm font-bold text-gray-700 mb-2">Username / Email</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <i class="fa-solid fa-user-gear text-gray-400"></i>
                    </div>
                    <input type="text" name="username" value="{{ old('username') }}" placeholder="Masukkan username atau email admin" class="w-full pl-11 pr-4 py-3.5 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-tertiary focus:border-tertiary focus:bg-white outline-none transition-all font-medium text-sm" required>
                </div>
            </div>
            
            <!-- Input Kata Sandi Rahasia -->
            <div class="mb-4" data-aos="fade-up" data-aos-delay="700" x-data="{ showPass: false }">
                <label class="block text-sm font-bold text-gray-700 mb-2">Kata Sandi Rahasia</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <i class="fa-solid fa-key text-gray-400"></i>
                    </div>
                    <input type="password" autocomplete="current-password" :type="showPass ? 'text' : 'password'" name="password" placeholder="Masukkan kata sandi" class="w-full pl-11 pr-11 py-3.5 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-tertiary focus:border-tertiary focus:bg-white outline-none transition-all font-medium text-sm" required>
                    <button type="button" @click="showPass = !showPass" class="absolute inset-y-0 right-0 pr-4 flex items-center text-gray-400 hover:text-tertiary transition-colors">
                        <i :class="showPass ? 'fa-solid fa-eye-slash' : 'fa-solid fa-eye'"></i>
                    </button>
                </div>
            </div>

            <!-- Opsi Ingat Saya & Lupa Password -->
            <div class="flex items-center justify-between mb-6" data-aos="fade-up" data-aos-delay="750">
                <div class="flex items-center">
                    <input type="checkbox" id="remember" name="remember" class="w-4 h-4 text-tertiary border-gray-300 rounded focus:ring-tertiary cursor-pointer">
                    <label for="remember" class="ml-2 text-sm text-gray-600 font-medium cursor-pointer">Ingat Saya</label>
                </div>
                <a href="{{ route('password.request', [], false) }}" class="text-sm font-bold text-tertiary hover:underline transition-colors">
                    Lupa Password?
                </a>
            </div>

            <!-- Tombol Submit -->
            <button type="submit" data-aos="fade-up" data-aos-delay="800" class="w-full bg-tertiary hover:bg-green-600 text-white font-black py-4 rounded-xl transition-all shadow-md hover:shadow-lg hover:-translate-y-0.5 flex items-center justify-center gap-2 tracking-wide cursor-pointer">
                Masuk Sistem <i class="fa-solid fa-arrow-right"></i>
            </button>
        </form>
        
        <!-- Kembalikan ke Beranda -->
        <div class="mt-8 text-center border-t border-gray-100 pt-6" data-aos="fade-in" data-aos-delay="900">
            <a href="{{ route('home', [], false) }}" class="inline-flex items-center justify-center gap-2 text-sm text-gray-500 hover:text-tertiary transition-colors font-bold">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Beranda
            </a>
        </div>
    </div>

    <!-- Script AOS Animation -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        if (window.AOS) { AOS.init({ once: true, easing: 'ease-out-back' }); }
        // Cadangan: bila AOS gagal dimuat, tampilkan semua elemen agar halaman tidak kosong putih.
        setTimeout(function () { document.querySelectorAll('[data-aos]:not(.aos-animate)').forEach(function (el) { el.classList.add('aos-animate'); el.style.opacity = '1'; el.style.transform = 'none'; }); }, 1500);
    </script>
</body>
</html>