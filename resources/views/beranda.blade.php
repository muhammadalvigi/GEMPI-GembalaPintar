<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GEMPI Gembala Pintar | Sistem E-Learning SD Gembala Baik 1</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- AOS CSS untuk animasi scroll -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <!-- Typed.js untuk efek mengetik -->
    <script src="https://unpkg.com/typed.js@2.1.0/dist/typed.umd.js"></script>
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Nunito', 'sans-serif'],
                    },
                    colors: {
                        primary: '#3B82F6',   // Biru cerah
                        secondary: '#FBBF24', // Kuning cerah
                        tertiary: '#10B981',  // Hijau
                        softBlue: '#EFF6FF',  // Latar belakang biru sangat muda
                        darkBlue: '#1E3A8A',  // Teks biru tua
                        brownLogo: '#4A3219', // Warna coklat dari logo
                    },
                    animation: {
                        'float': 'float 6s ease-in-out infinite',
                        'float-delayed': 'float 6s ease-in-out 3s infinite',
                        'wiggle': 'wiggle 3s ease-in-out infinite',
                        'bounce-slow': 'bounce 3s infinite',
                    },
                    keyframes: {
                        float: {
                            '0%, 100%': { transform: 'translateY(0)' },
                            '50%': { transform: 'translateY(-20px)' },
                        },
                        wiggle: {
                            '0%, 100%': { transform: 'rotate(-3deg)' },
                            '50%': { transform: 'rotate(3deg)' },
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body {
            background-color: #FAFAFA;
            background-image: radial-gradient(#E5E7EB 1px, transparent 1px);
            background-size: 20px 20px;
        }
        .blob-shape {
            border-radius: 40% 60% 70% 30% / 40% 50% 60% 50%;
            transition: all 1s ease-in-out;
        }
        .blob-shape:hover {
            border-radius: 60% 40% 30% 70% / 60% 30% 70% 40%;
        }
        .nav-scrolled {
            background-color: rgba(255, 255, 255, 0.95);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body class="text-gray-700 antialiased overflow-x-hidden selection:bg-secondary selection:text-white">

    <nav id="navbar" class="fixed w-full top-0 z-50 transition-all duration-300 py-3 bg-white/80 backdrop-blur-md border-b border-gray-100">
        <div class="w-full px-6 lg:px-16 mx-auto">
            <div class="flex justify-between items-center h-16">
                
                <div class="flex items-center gap-4" data-aos="fade-down" data-aos-duration="1000">
                    <div class="w-16 h-16 flex items-center justify-center p-1 bg-white rounded-full shadow-sm hover:scale-110 transition-transform cursor-pointer">
                        <img src="{{ url('/logogb1.png', [], false) }}" alt="Logo SD Gembala Baik 1" class="w-full h-full object-contain" onerror="this.src='https://placehold.co/100x100/3B82F6/white?text=GB'">
                    </div>
                    <div>
                        <h1 class="font-black text-xl md:text-2xl text-darkBlue tracking-tight">SD Gembala Baik I</h1>
                        <p class="text-xs font-bold text-secondary uppercase tracking-wider">Portal E-Learning</p>
                    </div>
                </div>

                <div class="hidden md:flex items-center space-x-8">
                    <a href="#" data-aos="fade-down" data-aos-delay="100" class="font-bold text-gray-600 hover:text-primary transition-colors">Beranda</a>
                    <a href="https://sdgembalabaik1ptk.sch.id/" data-aos="fade-down" data-aos-delay="200" target="_blank" class="font-bold text-gray-600 hover:text-primary transition-colors">Web Sekolah</a>
                    <a href="#portal" data-aos="fade-down" data-aos-delay="300" class="bg-secondary hover:bg-yellow-500 text-white px-6 py-2.5 rounded-full font-bold shadow-md hover:-translate-y-1 hover:shadow-lg transition-all">
                        Masuk Portal <i class="fa-solid fa-arrow-right ml-1"></i>
                    </a>
                </div>

                <div class="md:hidden" data-aos="fade-down" data-aos-delay="100">
                    <button class="text-darkBlue hover:text-primary p-2">
                        <i class="fa-solid fa-bars text-2xl"></i>
                    </button>
                </div>
            </div>
        </div>
    </nav>

    <section class="relative pt-32 pb-24 lg:pt-40 lg:pb-32 overflow-hidden min-h-screen flex items-center justify-center">
        
        <div class="absolute top-20 left-10 w-40 h-40 bg-softBlue rounded-full filter blur-xl opacity-80 animate-float pointer-events-none"></div>
        <div class="absolute top-40 right-20 w-64 h-64 bg-yellow-50 rounded-full filter blur-xl opacity-80 animate-float-delayed pointer-events-none"></div>
        <div class="absolute -bottom-10 left-1/2 w-80 h-80 bg-blue-50 rounded-full filter blur-xl opacity-80 animate-float pointer-events-none"></div>

        <!-- Ilustrasi Kiri Atas -->
        <div class="absolute top-36 left-4 sm:top-40 sm:left-10 z-0 flex justify-center opacity-70 pointer-events-none" data-aos="zoom-out-right" data-aos-duration="1500" data-aos-easing="ease-out-back">
            <div class="w-[120px] h-[120px] sm:w-[150px] sm:h-[150px] bg-gradient-to-tr from-softBlue to-white blob-shape flex items-center justify-center shadow-inner relative border-[3px] border-white">
                <div class="text-center animate-float">
                    <i class="fa-solid fa-graduation-cap text-3xl sm:text-[40px] text-primary mb-1"></i>
                    <i class="fa-solid fa-laptop-code text-2xl sm:text-[35px] text-secondary ml-2"></i>
                </div>
                <div class="absolute -top-2 -left-2 bg-white p-2 rounded-xl shadow-md animate-bounce-slow rotate-12 border border-gray-50">
                    <i class="fa-solid fa-book-open text-sm sm:text-lg text-tertiary"></i>
                </div>
                <div class="absolute top-1/2 -right-3 bg-white p-2 rounded-xl shadow-md animate-float-delayed -rotate-6 border border-gray-50">
                    <i class="fa-solid fa-palette text-sm sm:text-lg text-pink-500"></i>
                </div>
                <div class="absolute -bottom-3 left-4 bg-white p-2 rounded-xl shadow-md animate-float rotate-6 border border-gray-50">
                    <i class="fa-regular fa-lightbulb text-sm sm:text-lg text-secondary"></i>
                </div>
            </div>
        </div>

        <!-- Ilustrasi Kanan Bawah (Duplikat) -->
        <div class="absolute bottom-20 right-4 sm:bottom-28 sm:right-10 z-0 flex justify-center opacity-70 pointer-events-none" data-aos="zoom-out-left" data-aos-duration="1500" data-aos-easing="ease-out-back" data-aos-delay="200">
            <div class="w-[120px] h-[120px] sm:w-[150px] sm:h-[150px] bg-gradient-to-tl from-softBlue to-white blob-shape flex items-center justify-center shadow-inner relative border-[3px] border-white">
                <div class="text-center animate-float-delayed">
                    <i class="fa-solid fa-graduation-cap text-3xl sm:text-[40px] text-primary mb-1"></i>
                    <i class="fa-solid fa-laptop-code text-2xl sm:text-[35px] text-secondary ml-2"></i>
                </div>
                <div class="absolute -top-2 right-0 bg-white p-2 rounded-xl shadow-md animate-bounce-slow -rotate-12 border border-gray-50">
                    <i class="fa-solid fa-book-open text-sm sm:text-lg text-tertiary"></i>
                </div>
                <div class="absolute top-1/2 -left-3 bg-white p-2 rounded-xl shadow-md animate-float rotate-6 border border-gray-50">
                    <i class="fa-solid fa-palette text-sm sm:text-lg text-pink-500"></i>
                </div>
                <div class="absolute -bottom-3 right-4 bg-white p-2 rounded-xl shadow-md animate-float-delayed -rotate-6 border border-gray-50">
                    <i class="fa-regular fa-lightbulb text-sm sm:text-lg text-secondary"></i>
                </div>
            </div>
        </div>

        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 w-full flex flex-col items-center">
            <div class="text-center flex flex-col items-center">
                <div data-aos="fade-down" data-aos-delay="200" data-aos-easing="ease-out-back" class="inline-block px-4 py-2 rounded-full bg-blue-50 border border-blue-100 text-primary font-bold text-sm mb-6 animate-wiggle shadow-sm backdrop-blur-sm">
                Selamat Datang di Gembala Pintar!
                </div>
                
                <div class="min-h-[140px] sm:min-h-[120px] lg:min-h-[180px] mb-6 flex items-center justify-center" data-aos="zoom-out-up" data-aos-delay="300" data-aos-duration="1200">
                    <h2 class="text-4xl sm:text-5xl lg:text-7xl font-black text-darkBlue leading-tight">
                        <span id="typed-text"></span>
                    </h2>
                </div>

                <p data-aos="fade-up" data-aos-delay="500" data-aos-duration="1000" class="text-lg sm:text-xl text-gray-700 mb-10 max-w-3xl mx-auto font-semibold drop-shadow-sm">
                    Platform e-learning interaktif SD Gembala Baik 1 Pontianak. Menghubungkan guru, murid, dan orang tua dalam satu ruang belajar maya yang ceria.
                </p>
                
                <div data-aos="fade-up" data-aos-delay="700" data-aos-easing="ease-out-back" class="flex flex-col sm:flex-row gap-4 justify-center w-full sm:w-auto">
                    <a href="#portal" class="bg-primary hover:bg-blue-600 text-white px-8 py-4 rounded-full font-bold text-lg shadow-lg hover:shadow-xl hover:-translate-y-1 transition-all flex items-center justify-center gap-2">
                        Mulai Belajar <i class="fa-solid fa-rocket"></i>
                    </a>
                    <a href="#fitur" class="bg-white/90 backdrop-blur-md border-2 border-gray-200 text-gray-700 hover:border-secondary hover:text-secondary px-8 py-4 rounded-full font-bold text-lg transition-colors flex items-center justify-center gap-2 shadow-sm">
                        Lihat Fitur <i class="fa-solid fa-compass"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section id="portal" class="py-24 bg-softBlue relative overflow-hidden">
        <div class="absolute top-0 right-0 w-64 h-64 bg-white rounded-bl-full opacity-50"></div>
        <div class="absolute bottom-0 left-0 w-40 h-40 bg-white rounded-tr-full opacity-50"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="text-center mb-16" data-aos="fade-down" data-aos-duration="1000">
                <h3 class="text-3xl md:text-4xl font-black text-darkBlue mb-4">Pilih Portal Masuk</h3>
                <div class="w-24 h-1.5 bg-secondary mx-auto rounded-full mb-6"></div>
                <p class="text-gray-500 font-medium max-w-2xl mx-auto">Silakan pilih akses masuk sesuai dengan peran Anda di SD Gembala Baik 1 Pontianak.</p>
            </div>

            <!-- Mengubah grid dari 3 kolom menjadi 2 kolom agar seimbang setelah admin dihapus -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 max-w-4xl mx-auto">
                <!-- Card Guru -->
                <div data-aos="fade-up" data-aos-delay="100" data-aos-easing="ease-out-back" class="bg-white rounded-[2.5rem] p-8 md:p-10 text-center shadow-[0_8px_30px_rgb(0,0,0,0.04)] hover:-translate-y-2 transition-transform duration-300 relative overflow-hidden group">
                    <div class="absolute -top-16 -right-16 w-40 h-40 bg-blue-50/80 rounded-full transition-transform duration-500 group-hover:scale-110"></div>
                    <div class="w-20 h-20 bg-[#E8F0FE] rounded-2xl mx-auto flex items-center justify-center mb-6 relative z-10 transition-transform duration-300 group-hover:-translate-y-1">
                        <i class="fa-solid fa-chalkboard-user text-3xl text-primary"></i>
                    </div>
                    <h4 class="text-xl font-bold text-darkBlue mb-3 relative z-10">Portal Guru</h4>
                    <p class="text-[15px] text-gray-500 leading-relaxed mb-8 relative z-10 px-2">Akses untuk mengelola kelas, mengunggah materi, dan memberikan nilai.</p>
                    <a href="{{ route('login.guru', [], false) }}" class="block w-full bg-white border-2 border-primary text-primary hover:bg-primary hover:text-white font-bold py-3.5 rounded-xl transition-colors duration-300 relative z-10">
                        Masuk sebagai Guru
                    </a>
                </div>

                <!-- Card Orang Tua / Siswa -->
                <div data-aos="fade-up" data-aos-delay="300" data-aos-easing="ease-out-back" class="bg-white rounded-[2.5rem] p-8 md:p-10 text-center shadow-[0_8px_30px_rgb(0,0,0,0.04)] hover:-translate-y-2 transition-transform duration-300 relative overflow-hidden group">
                    <div class="absolute -top-16 -right-16 w-40 h-40 bg-yellow-50/80 rounded-full transition-transform duration-500 group-hover:scale-110"></div>
                    <div class="w-20 h-20 bg-[#FEF6E5] rounded-2xl mx-auto flex items-center justify-center mb-6 relative z-10 transition-transform duration-300 group-hover:-translate-y-1">
                        <i class="fa-solid fa-children text-3xl text-secondary"></i>
                    </div>
                    <h4 class="text-xl font-bold text-darkBlue mb-3 relative z-10">Siswa & Ortu</h4>
                    <p class="text-[15px] text-gray-500 leading-relaxed mb-8 relative z-10 px-2">Akses untuk mengikuti pelajaran, mengerjakan tugas, dan pantau nilai.</p>
                    <a href="{{ route('login.ortu', [], false) }}" class="block w-full bg-white border-2 border-secondary text-secondary hover:bg-secondary hover:text-white font-bold py-3.5 rounded-xl transition-colors duration-300 relative z-10">
                        Masuk Portal Siswa
                    </a>
                </div>
            </div>
        </div>
    </section>
    
    <section id="fitur" class="py-20 bg-white overflow-hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16" data-aos="zoom-in-down" data-aos-duration="1000">
                <h3 class="text-3xl font-black text-darkBlue mb-4">Fitur E-Learning</h3>
                <div class="w-24 h-1.5 bg-primary mx-auto rounded-full"></div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
                <div class="text-center" data-aos="flip-left" data-aos-delay="100" data-aos-duration="1000">
                    <div class="w-20 h-20 mx-auto bg-blue-50 rounded-full flex items-center justify-center mb-4 text-primary text-3xl transition-transform hover:rotate-12 hover:scale-110">
                        <i class="fa-solid fa-book-bookmark"></i>
                    </div>
                    <h5 class="font-bold text-lg mb-2">Materi Lengkap</h5>
                    <p class="text-gray-500 text-sm">Akses materi belajar interaktif kapan saja.</p>
                </div>
                <div class="text-center" data-aos="flip-left" data-aos-delay="300" data-aos-duration="1000">
                    <div class="w-20 h-20 mx-auto bg-yellow-50 rounded-full flex items-center justify-center mb-4 text-secondary text-3xl transition-transform hover:-rotate-12 hover:scale-110">
                        <i class="fa-solid fa-tasks"></i>
                    </div>
                    <h5 class="font-bold text-lg mb-2">Tugas Online</h5>
                    <p class="text-gray-500 text-sm">Pengumpulan tugas yang mudah dan terstruktur.</p>
                </div>
                <div class="text-center" data-aos="flip-left" data-aos-delay="500" data-aos-duration="1000">
                    <div class="w-20 h-20 mx-auto bg-green-50 rounded-full flex items-center justify-center mb-4 text-tertiary text-3xl transition-transform hover:rotate-12 hover:scale-110">
                        <i class="fa-solid fa-chart-line"></i>
                    </div>
                    <h5 class="font-bold text-lg mb-2">Pantau Nilai</h5>
                    <p class="text-gray-500 text-sm">Orang tua dapat memantau perkembangan anak.</p>
                </div>
                <div class="text-center" data-aos="flip-left" data-aos-delay="700" data-aos-duration="1000">
                    <div class="w-20 h-20 mx-auto bg-purple-50 rounded-full flex items-center justify-center mb-4 text-purple-500 text-3xl transition-transform hover:-rotate-12 hover:scale-110">
                        <i class="fa-solid fa-mobile-screen"></i>
                    </div>
                    <h5 class="font-bold text-lg mb-2">Ramah Mobile</h5>
                    <p class="text-gray-500 text-sm">Akses lancar dari Smartphone atau Tablet.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="py-20 bg-gray-50 border-t border-gray-100 overflow-hidden">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white rounded-[2rem] shadow-[0_8px_30px_rgb(0,0,0,0.04)] border border-gray-100 p-8 md:p-12 flex flex-col md:flex-row items-center gap-10" data-aos="zoom-in-up" data-aos-duration="1200">
                <div class="flex items-center justify-center gap-8 shrink-0">
                    <img src="{{ url('/logo-universitas-bina-sarana-informatika-ubsi.png', [], false) }}" alt="Logo UBSI" class="w-20 md:w-24 h-auto object-contain" onerror="this.src='https://placehold.co/100x100/1E3A8A/white?text=UBSI'">
                    <div class="w-px h-16 bg-gray-200 hidden md:block"></div>
                    <img src="{{ url('/logogb1.png', [], false) }}" alt="Logo SD Gembala Baik" class="w-20 md:w-24 h-auto object-contain" onerror="this.src='https://placehold.co/100x100/4A3219/white?text=GB'">
                </div>
                <div class="text-center md:text-left">
                    <div class="inline-block px-4 py-1.5 bg-blue-50 text-primary font-bold text-xs rounded-full uppercase tracking-wider mb-4">
                        Program Kemitraan & Hibah
                    </div>
                    <h3 class="text-2xl font-bold text-darkBlue mb-3">Kolaborasi Pengembangan Sistem</h3>
                    <p class="text-gray-500 leading-relaxed text-sm md:text-base">
                        Sistem ini dikembangkan melalui program hibah pengabdian masyarakat antara 
                        <strong class="text-gray-700">Universitas Bina Sarana Informatika Pontianak</strong> dan 
                        <strong class="text-gray-700">SD Gembala Baik</strong> untuk 
                        membangun budaya literasi digital sekolah.
                    </p>
                </div>
            </div>

            <div class="mt-12 text-center text-gray-400 text-sm font-medium" data-aos="fade-in" data-aos-delay="500">
                &copy; {{ date('Y') }} E-Learning SD Gembala Baik 1. All rights reserved.
            </div>
        </div>
    </section>

    <!-- Script AOS Animation & Typed -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        // 1. Matikan pengingat scroll bawaan browser agar selalu mulai dari atas
        if ('scrollRestoration' in history) {
            history.scrollRestoration = 'manual';
        }

        // 2. Jika user menekan tombol 'Back', paksa reload agar memori terhapus
        window.addEventListener('pageshow', (event) => {
            if (event.persisted) {
                window.location.reload();
            }
        });

        // 3. Pastikan halaman ditarik ke paling atas saat baru dimuat
        window.scrollTo(0, 0);

        if (window.AOS) { AOS.init({ once: false, mirror: true, offset: 80, duration: 1000, easing: 'ease-out-back', anchorPlacement: 'top-bottom' }); }
        // Cadangan: bila AOS gagal dimuat, tampilkan semua elemen agar halaman tidak kosong putih.
        setTimeout(function () { document.querySelectorAll('[data-aos]:not(.aos-animate)').forEach(function (el) { el.classList.add('aos-animate'); el.style.opacity = '1'; el.style.transform = 'none'; }); }, 1500);

        const navbar = document.getElementById('navbar');
        window.addEventListener('scroll', () => {
            if (window.scrollY > 20) {
                navbar.classList.add('nav-scrolled');
                navbar.classList.remove('py-3');
                navbar.classList.add('py-2');
            } else {
                navbar.classList.remove('nav-scrolled');
                navbar.classList.remove('py-2');
                navbar.classList.add('py-3');
            }
        });

        new Typed('#typed-text', {
            strings: [
                'Belajar Jadi <span class="text-primary">Lebih Seru</span> <br class="hidden sm:block"> &amp; <span class="text-secondary">Menyenangkan!</span>',
                'Belajar Jadi <span class="text-primary">Lebih Seru</span> <br class="hidden sm:block"> &amp; <span class="text-secondary">Inovatif!</span>',
                'Belajar Jadi <span class="text-primary">Lebih Seru</span> <br class="hidden sm:block"> &amp; <span class="text-secondary">Kreatif!</span>',
                'Belajar Jadi <span class="text-primary">Lebih Seru</span> <br class="hidden sm:block"> &amp; <span class="text-secondary">Aktif!</span>'
            ],
            typeSpeed: 60, 
            backSpeed: 40,
            backDelay: 2000, 
            showCursor: true,
            cursorChar: '|',
            loop: true 
        });
    </script>
</body>
</html>