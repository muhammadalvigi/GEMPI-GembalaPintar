<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Sandi Baru - SD Gembala Baik 1</title>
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
            <div class="bg-green-50 text-green-600 p-4 rounded-full inline-block mb-4">
                <i class="fa-solid fa-key text-3xl"></i>
            </div>
            <h2 class="text-2xl font-black text-darkBlue tracking-tight">Buat Sandi Baru</h2>
            <p class="text-gray-500 text-sm mt-2 font-medium">Pastikan sandi baru Anda kuat dan mudah diingat.</p>
        </div>

        <form action="{{ route('password.update') }}" method="POST">
            @csrf
            
            <!-- Token ini didapat dari URL Email, disembunyikan -->
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="mb-5">
                <label class="block text-sm font-bold text-gray-700 mb-2">Email Anda</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <i class="fa-solid fa-at text-gray-400"></i>
                    </div>
                    <input type="email" name="email" value="{{ $email ?? old('email') }}" class="w-full pl-11 pr-4 py-3 bg-gray-100 border border-gray-200 text-gray-500 rounded-xl outline-none font-medium" readonly required>
                </div>
                @error('email') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
            </div>
            
            <div class="mb-5">
                <label class="block text-sm font-bold text-gray-700 mb-2">Kata Sandi Baru</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <i class="fa-solid fa-lock text-gray-400"></i>
                    </div>
                    <input type="password" name="password" placeholder="Minimal 8 karakter" class="w-full pl-11 pr-4 py-3.5 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-primary focus:border-primary outline-none transition-all font-medium @error('password') border-red-500 @enderror" required>
                </div>
                @error('password') <p class="text-red-500 text-xs mt-1.5 font-bold">{{ $message }}</p> @enderror
            </div>

            <div class="mb-8">
                <label class="block text-sm font-bold text-gray-700 mb-2">Ulangi Kata Sandi Baru</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <i class="fa-solid fa-lock text-gray-400"></i>
                    </div>
                    <!-- Namanya harus persis 'password_confirmation' agar dikenali Laravel -->
                    <input type="password" name="password_confirmation" placeholder="Ketik ulang kata sandi" class="w-full pl-11 pr-4 py-3.5 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-primary focus:border-primary outline-none transition-all font-medium" required>
                </div>
            </div>

            <button type="submit" class="w-full bg-green-600 hover:bg-green-700 text-white font-black py-4 rounded-xl transition-all shadow-md flex items-center justify-center gap-2">
                Simpan & Login <i class="fa-solid fa-check"></i>
            </button>
        </form>
    </div>

</body>
</html>