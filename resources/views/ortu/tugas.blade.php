@extends('layouts.ortu')

@section('title', 'Tugas & PR')

@section('content')
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-gray-800">Tugas & Pekerjaan Rumah</h1>
        <p class="text-sm text-gray-500 font-medium mt-1">Daftar tugas yang harus dikerjakan Andi.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <!-- Kartu Tugas Belum Selesai -->
        <div class="bg-white rounded-2xl shadow-sm border border-red-100 overflow-hidden hover:shadow-md transition-shadow relative">
            <div class="absolute top-4 right-4 bg-red-100 text-red-600 text-[10px] font-bold px-2.5 py-1 rounded-full uppercase tracking-wider">Belum Dikerjakan</div>
            
            <div class="p-6 pb-4">
                <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-xl flex items-center justify-center text-xl mb-4">
                    <i class="fa-solid fa-pen-to-square"></i>
                </div>
                <h3 class="font-bold text-gray-800 text-lg mb-1 line-clamp-1">Latihan Pecahan Dasar</h3>
                <p class="text-sm font-medium text-gray-500 mb-6">Matematika</p>

                <div class="flex items-center text-xs font-bold text-red-500 bg-red-50 p-2 rounded-lg inline-flex">
                    <i class="fa-regular fa-clock mr-1.5"></i> Tenggat: Besok, 23:59
                </div>
            </div>
        </div>

        <!-- Kartu Tugas Selesai -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition-shadow relative opacity-75">
            <div class="absolute top-4 right-4 bg-green-100 text-green-700 text-[10px] font-bold px-2.5 py-1 rounded-full uppercase tracking-wider">Selesai Dinilai</div>
            
            <div class="p-6 pb-4">
                <div class="w-12 h-12 bg-amber-50 text-amber-600 rounded-xl flex items-center justify-center text-xl mb-4">
                    <i class="fa-solid fa-book-open"></i>
                </div>
                <h3 class="font-bold text-gray-800 text-lg mb-1 line-clamp-1">Tugas Ekosistem</h3>
                <p class="text-sm font-medium text-gray-500 mb-4">Ilmu Pengetahuan Alam</p>

                <div class="flex items-center justify-between border-t border-gray-100 pt-4 mt-2">
                    <span class="text-xs font-bold text-gray-500">Nilai Didapat:</span>
                    <span class="text-lg font-black text-green-600">95 / 100</span>
                </div>
            </div>
        </div>
    </div>
@endsection