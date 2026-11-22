<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Kata Sandi - SD Gembala Baik 1</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: { extend: { fontFamily: { sans: ['Nunito', 'sans-serif'] }, colors: { primary: '#3B82F6', darkBlue: '#1E3A8A' } } }
        }
    </script>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center px-4 font-sans">
    
    <div class="bg-white p-8 md:p-10 rounded-3xl shadow-xl max-w-md w-full border border-gray-100">
        <div class="text-center mb-8">
            <div class="bg-blue-50 text-primary p-4 rounded-full inline-block mb-4">
                <i class="fa-solid fa-envelope-open-text text-3xl"></i>
            </div>
            <h2 class="text-2xl font-black text-darkBlue tracking-tight">Pemulihan Sandi</h2>
            <p class="text-gray-500 text-sm mt-2 font-medium">Masukkan email yang terdaftar untuk menerima tautan pemulihan.</p>
        </div>

        @if(session('status'))
            <div class="mb-6 bg-green-50 border border-green-200 text-green-700 p-4 rounded-xl text-sm font-bold flex items-start gap-3">
                <i class="fa-solid fa-circle-check mt-0.5"></i>
                <p>{{ session('status') }}</p>
            </div>
        @endif

        <form action="{{ route('password.email') }}" method="POST">
            @csrf
            
            <div class="mb-6">
                <label class="block text-sm font-bold text-gray-700 mb-2">Email Terdaftar</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <i class="fa-solid fa-at text-gray-400"></i>
                    </div>
                    <input type="email" name="email" value="{{ old('email') }}" placeholder="contoh: budi@email.com" class="w-full pl-11 pr-4 py-3.5 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-primary focus:border-primary outline-none transition-all font-medium @error('email') border-red-500 @enderror" required>
                </div>
                @error('email')
                    <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="w-full bg-primary hover:bg-blue-700 text-white font-black py-4 rounded-xl transition-all shadow-md hover:shadow-lg flex items-center justify-center gap-2">
                Kirim Tautan Pemulihan <i class="fa-solid fa-paper-plane"></i>
            </button>
        </form>
        
        <div class="mt-8 text-center">
            <a href="{{ route('home') }}" class="text-sm text-gray-500 hover:text-primary transition-colors font-bold">
                <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Beranda
            </a>
        </div>
    </div>

</body>
</html>