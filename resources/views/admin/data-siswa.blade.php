@extends(auth()->user()->role === 'guru' ? 'layouts.guru' : 'layouts.admin')

@section('content')
<!-- Header Utama -->
<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-black text-slate-800 tracking-tight">Data Siswa & Wali Murid</h1>
        <p class="text-slate-500 text-sm mt-1">Kelola data akun siswa, NISN/username, password login, dan alokasi kelas.</p>
    </div>
    <button onclick="toggleModal('modalTambahSiswa')" class="w-fit bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 px-6 rounded-xl shadow-lg shadow-emerald-600/20 transition-all flex items-center gap-2">
        <i class="fas fa-plus"></i> Tambah Siswa
    </button>
</div>

<!-- Alert Notifikasi -->
@if(session('success'))
    <div class="mb-6 bg-emerald-50 text-emerald-600 p-4 rounded-2xl font-bold border border-emerald-200 flex items-center gap-3">
        <i class="fas fa-check-circle text-xl"></i> {{ session('success') }}
    </div>
@endif
@if($errors->has('format'))
    <div class="mb-6 bg-rose-50 text-rose-600 p-4 rounded-2xl font-bold border border-rose-200 flex items-center gap-3">
        <i class="fas fa-exclamation-triangle text-xl"></i> {{ $errors->first('format') }}
    </div>
@endif

<!-- FITUR PENCARIAN, FILTER KELAS & EKSPOR -->
<div class="mb-8 bg-white p-5 rounded-3xl border border-slate-200/80 shadow-sm space-y-4">
    <!-- Baris Atas: Pencarian -->
    <div class="flex items-center gap-4 w-full">
        <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl shadow-sm shrink-0">
            <i class="fas fa-search"></i>
        </div>
        <div class="w-full relative">
            <input type="text" id="searchInputSiswa" onkeyup="searchTableSiswa('searchInputSiswa', 'tabelSiswa')" placeholder="Cari nama siswa atau NISN..." class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-2.5 text-sm font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 shadow-sm">
            <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
        </div>
    </div>
    
    <div class="border-t border-slate-100"></div>

    <!-- Baris Bawah: Filter Kelas & Export -->
    <div class="flex flex-col lg:flex-row lg:items-center gap-6 justify-between pt-2">
        <div class="flex items-center gap-3">
            <p class="text-[11px] font-black text-slate-400 uppercase tracking-wider mb-0.5">
                Menampilkan Data Kelas:
            </p>
            <!-- Form Filter Dropdown -->
            <form action="{{ route('admin.siswa') }}" method="GET" id="formFilterKelas">
                <select name="kelas" onchange="document.getElementById('formFilterKelas').submit()" class="bg-blue-50 border border-blue-200 text-blue-700 rounded-xl px-3 py-1.5 text-xs font-black uppercase tracking-wider focus:outline-none cursor-pointer shadow-sm">
                    <option value="Semua Kelas" {{ $kelasAktif == 'Semua Kelas' ? 'selected' : '' }}>-- Semua Kelas --</option>
                    @foreach($daftar_kelas as $k)
                        <option value="{{ $k->nama_kelas }}" {{ $kelasAktif == $k->nama_kelas ? 'selected' : '' }}>
                            Kelas {{ $k->nama_kelas }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>
        
        <div class="flex items-center gap-2.5 w-full sm:w-auto justify-end">
            <a href="{{ route('admin.siswa.cetak', ['kelas' => $kelasAktif, 'format' => 'print']) }}" target="_blank" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold transition-all flex items-center justify-center gap-2 shadow-sm w-full sm:w-auto">
                <i class="fas fa-print"></i> <span class="hidden sm:inline">Cetak</span>
            </a>
            <a href="{{ route('admin.siswa.cetak', ['kelas' => $kelasAktif, 'format' => 'print']) }}" target="_blank" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition-all flex items-center justify-center gap-2 shadow-sm w-full sm:w-auto">
                <i class="fas fa-file-pdf"></i> <span class="hidden sm:inline">PDF</span>
            </a>
            <a href="{{ route('admin.siswa.cetak', ['kelas' => $kelasAktif, 'format' => 'excel']) }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition-all flex items-center justify-center gap-2 shadow-sm w-full sm:w-auto">
                <i class="fas fa-file-excel"></i> <span class="hidden sm:inline">Excel</span>
            </a>
        </div>
    </div>
</div>

<!-- Tabel Data Siswa -->
<div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden mb-8">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse" id="tabelSiswa">
            <thead>
                <tr class="bg-slate-50 text-slate-500 text-[11px] uppercase tracking-wider border-b border-slate-100">
                    <th class="px-6 py-4 font-extrabold text-center w-16">No</th>
                    <th class="px-6 py-4 font-extrabold">Nama Siswa / Ortu</th>
                    <th class="px-6 py-4 font-extrabold">NISN / Username</th>
                    <th class="px-6 py-4 font-extrabold text-center">Kelas</th>
                    <th class="px-6 py-4 font-extrabold text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-sm">
                @forelse($siswas as $index => $siswa)
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-6 py-4 text-center text-slate-400 font-bold text-xs">{{ $index + 1 }}</td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-4">
                                <div class="w-10 h-10 rounded-full bg-emerald-100 text-emerald-600 font-black flex items-center justify-center text-sm border border-emerald-200 shadow-sm shrink-0">
                                    {{ strtoupper(substr($siswa->name, 0, 1)) }}
                                </div>
                                <div>
                                    <p class="font-bold text-slate-800 text-sm mb-0.5 siswa-name">{{ $siswa->name }}</p>
                                    <p class="text-[11px] text-slate-400 font-medium"><i class="fas fa-envelope mr-1"></i> {{ $siswa->email }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 font-mono font-bold text-slate-700 text-xs siswa-nisn">
                            <i class="fas fa-id-card text-emerald-500 mr-1.5"></i>{{ $siswa->username }}
                        </td>
                        <td class="px-6 py-4 text-center">
                            @if($siswa->kelas)
                                <span class="inline-block bg-blue-50 text-blue-700 text-[10px] font-black px-3 py-1 rounded-full border border-blue-200 uppercase tracking-wider shadow-sm">
                                    Kelas {{ $siswa->kelas }}
                                </span>
                            @else
                                <span class="text-xs font-bold text-slate-300">-</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <button type="button" onclick="toggleModal('modalEditSiswa{{ $siswa->id }}')" class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 hover:bg-amber-500 hover:text-white flex items-center justify-center transition-all shadow-sm" title="Ubah Data & Password">
                                    <i class="fas fa-pen text-xs"></i>
                                </button>
                                <button type="button" onclick="toggleModal('modalHapusSiswa{{ $siswa->id }}')" class="w-8 h-8 rounded-lg bg-red-50 text-red-500 hover:bg-red-500 hover:text-white flex items-center justify-center transition-all shadow-sm" title="Hapus Data">
                                    <i class="fas fa-trash text-xs"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr id="emptyRowSiswa">
                        <td colspan="5" class="px-6 py-12 text-center text-slate-400">
                            <i class="fas fa-users-slash text-4xl mb-3 opacity-30 block"></i>
                            @if($kelasAktif !== 'Semua Kelas')
                                <p class="font-bold text-base text-slate-600">Siswa Tidak Ditemukan</p>
                                <p class="text-xs mt-1">Belum ada siswa yang didaftarkan ke <strong>Kelas {{ $kelasAktif }}</strong>.</p>
                            @else
                                <p class="font-bold text-base text-slate-600">Data Kosong</p>
                                <p class="text-xs mt-1">Belum ada data siswa/ortu yang terdaftar dalam sistem.</p>
                            @endif
                        </td>
                    </tr>
                @endforelse
                <tr id="noResultSiswa" class="hidden">
                    <td colspan="5" class="px-6 py-12 text-center text-slate-400">
                        <i class="fas fa-search text-4xl mb-3 opacity-30 block"></i>
                        <p class="font-bold">Siswa tidak ditemukan.</p>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- DAFTAR MODAL -->
@foreach($siswas as $siswa)
    <!-- Modal Edit Data & Password Siswa -->
    <div id="modalEditSiswa{{ $siswa->id }}" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
        <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" onclick="toggleModal('modalEditSiswa{{ $siswa->id }}')"></div>
        <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg mx-4 relative z-10 p-6 border border-slate-100">
            <div class="flex justify-between items-center mb-5 pb-3 border-b border-slate-100">
                <h3 class="text-lg font-bold text-slate-800 flex items-center gap-2">
                    <i class="fas fa-user-edit text-emerald-600"></i> Ubah Data & Akun Siswa
                </h3>
                <button type="button" onclick="toggleModal('modalEditSiswa{{ $siswa->id }}')" class="text-slate-400 hover:text-red-500"><i class="fas fa-times"></i></button>
            </div>
            
            <form action="{{ route('admin.siswa.update', $siswa->id) }}" method="POST" class="space-y-4">
                @csrf 
                @method('PUT')
                <input type="hidden" name="siswa_id" value="{{ $siswa->id }}">
                
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Nama Lengkap Siswa / Ortu</label>
                    <input type="text" name="name" value="{{ old('name', $siswa->name) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500" required>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">NISN / Username</label>
                        <input type="text" name="username" value="{{ old('username', $siswa->username) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500" required>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Pilih Kelas</label>
                        <select name="kelas" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500" required>
                            <option value="" disabled>-- Pilih Ruang Kelas --</option>
                            @foreach($daftar_kelas as $k)
                                <option value="{{ $k->nama_kelas }}" {{ strtolower(trim(old('kelas', $siswa->kelas))) == strtolower(trim($k->nama_kelas)) ? 'selected' : '' }}>
                                    Kelas {{ $k->nama_kelas }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Email</label>
                        <input type="email" name="email" value="{{ old('email', $siswa->email) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500" required>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Password Baru</label>
                        <div class="relative" x-data="{ showPass: false }">
                            <input :type="showPass ? 'text' : 'password'" name="password" minlength="6" placeholder="Kosongkan jika tidak diubah" class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-4 pr-10 py-2.5 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500">
                            <button type="button" @click="showPass = !showPass" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-emerald-600 transition-colors text-sm">
                                <i :class="showPass ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="bg-emerald-50/80 border border-emerald-200/80 rounded-2xl p-3 text-xs text-emerald-900 flex items-start gap-3 shadow-sm">
                    <i class="fas fa-shield-alt text-emerald-600 text-lg shrink-0 mt-0.5"></i>
                    <div class="space-y-1 leading-relaxed">
                        <p class="font-black text-emerald-950 uppercase tracking-wider text-[11px]">Pemberitahuan Kata Sandi:</p>
                        <ul class="list-disc pl-4 space-y-1 font-medium text-slate-700">
                            <li>Jika <strong>tidak ingin mengubah password</strong>, biarkan kolom <em>Password Baru</em> tetap kosong.</li>
                            <li>Jika ingin <strong>mengganti password</strong>, isi password baru (minimal 6 karakter).</li>
                        </ul>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex justify-end gap-3">
                    <button type="button" onclick="toggleModal('modalEditSiswa{{ $siswa->id }}')" class="px-5 py-2.5 rounded-xl font-bold text-slate-500 hover:bg-slate-100 transition-colors">Batal</button>
                    <button type="submit" class="px-6 py-2.5 rounded-xl font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-lg shadow-emerald-600/20 transition-all">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Hapus Siswa -->
    <div id="modalHapusSiswa{{ $siswa->id }}" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
        <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" onclick="toggleModal('modalHapusSiswa{{ $siswa->id }}')"></div>
        <div class="bg-white rounded-3xl shadow-2xl w-full max-w-sm mx-4 relative z-10 p-6 text-center border border-slate-100">
            <div class="w-16 h-16 rounded-full bg-red-100 text-red-500 flex items-center justify-center text-2xl mx-auto mb-4">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <h3 class="text-xl font-black text-slate-800 mb-2">Hapus Siswa?</h3>
            <p class="text-sm text-slate-500 mb-6">Data <span class="font-bold text-slate-800">{{ $siswa->name }}</span> akan dihapus secara permanen dari sistem.</p>
            <div class="flex gap-3 justify-center">
                <button type="button" onclick="toggleModal('modalHapusSiswa{{ $siswa->id }}')" class="px-4 py-2.5 rounded-xl font-bold text-slate-500 hover:bg-slate-100 transition-colors">Batal</button>
                <form action="{{ route('admin.siswa.destroy', $siswa->id) }}" method="POST">
                    @csrf 
                    @method('DELETE')
                    <button type="submit" class="px-5 py-2.5 rounded-xl font-bold bg-red-500 hover:bg-red-600 text-white shadow-lg shadow-red-500/20 transition-all">Ya, Hapus!</button>
                </form>
            </div>
        </div>
    </div>
@endforeach

<!-- MODAL TAMBAH SISWA -->
<div id="modalTambahSiswa" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
    <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" onclick="toggleModal('modalTambahSiswa')"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg mx-4 relative z-10 p-6 border border-slate-100">
        <div class="flex justify-between items-center mb-5 pb-3 border-b border-slate-100">
            <h3 class="text-lg font-bold text-slate-800 flex items-center gap-2">
                <i class="fas fa-user-plus text-emerald-600"></i> Tambah Siswa Baru
            </h3>
            <button type="button" onclick="toggleModal('modalTambahSiswa')" class="text-slate-400 hover:text-red-500"><i class="fas fa-times"></i></button>
        </div>
        <form action="{{ route('admin.siswa.store') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Nama Lengkap Siswa / Ortu</label>
                <input type="text" name="name" value="{{ old('name') }}" placeholder="Contoh: Budi Santoso" class="w-full bg-slate-50 border @error('name') border-red-500 bg-red-50/30 @else border-slate-200 @enderror rounded-xl px-4 py-2.5 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500" required>
                @error('name')
                    <p class="text-xs text-red-500 font-semibold mt-1"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">NISN / Username</label>
                    <input type="text" name="username" value="{{ old('username') }}" placeholder="Contoh: 0012345678" class="w-full bg-slate-50 border @error('username') border-red-500 bg-red-50/30 @else border-slate-200 @enderror rounded-xl px-4 py-2.5 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500" required>
                    @error('username')
                        <p class="text-xs text-red-500 font-semibold mt-1"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Pilih Kelas</label>
                    <select name="kelas" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500" required>
                        <option value="" disabled selected>-- Pilih Ruang Kelas --</option>
                        @foreach($daftar_kelas as $k)
                            <option value="{{ $k->nama_kelas }}" {{ old('kelas') == $k->nama_kelas ? 'selected' : '' }}>Kelas {{ $k->nama_kelas }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" placeholder="Contoh: budi@gmail.com" class="w-full bg-slate-50 border @error('email') border-red-500 bg-red-50/30 @else border-slate-200 @enderror rounded-xl px-4 py-2.5 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500" required>
                    @error('email')
                        <p class="text-xs text-red-500 font-semibold mt-1"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Kata Sandi</label>
                    <div class="relative" x-data="{ showPass: false }">
                        <input :type="showPass ? 'text' : 'password'" name="password" minlength="6" placeholder="Minimal 6 karakter" class="w-full bg-slate-50 border @error('password') border-red-500 bg-red-50/30 @else border-slate-200 @enderror rounded-xl pl-4 pr-10 py-2.5 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500" required>
                        <button type="button" @click="showPass = !showPass" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-emerald-600 text-sm">
                            <i :class="showPass ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
                        </button>
                    </div>
                    @error('password')
                        <p class="text-xs text-red-500 font-semibold mt-1"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex justify-end gap-3">
                <button type="button" onclick="toggleModal('modalTambahSiswa')" class="px-5 py-2.5 rounded-xl font-bold text-slate-500 hover:bg-slate-100 transition-colors">Batal</button>
                <button type="submit" class="px-6 py-2.5 rounded-xl font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-lg shadow-emerald-600/20 transition-all">Simpan Siswa</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function searchTableSiswa(inputId, tableId) {
        let input = document.getElementById(inputId).value.toLowerCase();
        let table = document.getElementById(tableId);
        let tr = table.getElementsByTagName("tr");
        let hasResult = false;

        for (let i = 1; i < tr.length; i++) { 
            if (tr[i].id === 'noResultSiswa' || tr[i].id === 'emptyRowSiswa') continue;
            let nameCol = tr[i].querySelector(".siswa-name");
            let nisnCol = tr[i].querySelector(".siswa-nisn");
            
            if (nameCol || nisnCol) {
                let nameTxt = nameCol ? nameCol.textContent.toLowerCase() : "";
                let nisnTxt = nisnCol ? nisnCol.textContent.toLowerCase() : "";
                if (nameTxt.includes(input) || nisnTxt.includes(input)) {
                    tr[i].style.display = "";
                    hasResult = true;
                } else {
                    tr[i].style.display = "none";
                }
            }
        }
        let noResultRow = document.getElementById('noResultSiswa');
        if (noResultRow) {
            !hasResult && input.trim() !== '' ? noResultRow.classList.remove('hidden') : noResultRow.classList.add('hidden');
        }
    }

    function toggleModal(modalID) {
        const modal = document.getElementById(modalID);
        if (!modal) return;
        if (modal.classList.contains('hidden')) {
            modal.classList.remove('hidden');
            setTimeout(() => modal.classList.remove('opacity-0'), 10);
        } else {
            modal.classList.add('opacity-0');
            setTimeout(() => modal.classList.add('hidden'), 200);
        }
    }

    document.addEventListener("DOMContentLoaded", function() {
        @if($errors->any() && !request()->routeIs('*.update*') && !$errors->has('format'))
            @if(old('siswa_id'))
                toggleModal('modalEditSiswa{{ old('siswa_id') }}');
            @else
                toggleModal('modalTambahSiswa');
            @endif
        @endif
    });
</script>
@endpush