@extends('layouts.guru')

@section('title', 'Catatan Perilaku')

@section('content')
    <div class="flex flex-col md:flex-row md:items-end justify-between mb-8 gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 mb-4">Jurnal & Catatan Perilaku</h1>
            <div class="flex flex-wrap gap-3">
                <select class="bg-white border border-gray-200 text-gray-700 text-sm font-semibold rounded-xl px-4 py-2 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary shadow-sm cursor-pointer">
                    <option>Kelas 4A</option>
                    <option>Kelas 4B</option>
                </select>
                <select class="bg-white border border-gray-200 text-gray-700 text-sm font-semibold rounded-xl px-4 py-2 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary shadow-sm cursor-pointer">
                    <option>Semua Kategori</option>
                    <option>Perilaku Positif</option>
                    <option>Peringatan/Teguran</option>
                </select>
            </div>
        </div>
        
        <div class="flex items-center gap-3">
            <button class="bg-primary text-white px-6 py-2.5 rounded-xl text-sm font-bold hover:bg-blue-700 transition shadow-md shadow-blue-200/50 flex items-center">
                <i class="fa-solid fa-pen-nib mr-2"></i> Buat Catatan Baru
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Kolom Kiri: Linimasa -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Catatan Positif -->
            <div class="bg-white rounded-2xl shadow-sm border border-green-100 overflow-hidden relative">
                <div class="absolute top-0 left-0 w-2 h-full bg-green-500"></div>
                <div class="p-6 pl-8">
                    <div class="flex items-start justify-between mb-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full bg-gray-100 flex items-center justify-center font-bold text-gray-500">AS</div>
                            <div>
                                <h4 class="font-bold text-gray-800">Andi Saputra</h4>
                                <p class="text-[11px] text-gray-500 font-medium">Kelas 4A • NIS: 23241001</p>
                            </div>
                        </div>
                        <span class="bg-green-50 text-green-600 text-[10px] font-bold px-2.5 py-1 rounded-full border border-green-200">Perilaku Positif</span>
                    </div>
                    <div class="bg-gray-50 rounded-xl p-4 border border-gray-100 mb-3">
                        <p class="text-sm text-gray-700 leading-relaxed font-medium">
                            Andi sangat aktif membantu menjelaskan materi pecahan kepada temannya yang kesulitan saat jam pelajaran matematika.
                        </p>
                    </div>
                    <div class="flex items-center justify-between">
                        <p class="text-xs text-gray-400 font-bold"><i class="fa-regular fa-clock mr-1"></i> Hari ini, 09:15 WIB</p>
                        <button class="text-xs text-primary font-bold hover:underline">Edit Catatan</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Panduan -->
        <div class="space-y-6">
            <div class="bg-blue-50 rounded-2xl p-6 border border-blue-100">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 bg-white rounded-full flex items-center justify-center text-primary shadow-sm text-lg">
                        <i class="fa-solid fa-lightbulb"></i>
                    </div>
                    <h3 class="font-bold text-blue-900">Tips Mencatat</h3>
                </div>
                <p class="text-sm text-blue-800 leading-relaxed mb-4 font-medium">
                    Catatan perilaku akan otomatis muncul di Dasbor Orang Tua. Gunakan bahasa yang membangun dan deskriptif.
                </p>
            </div>
        </div>
    </div>
@endsection