@extends(auth()->user()->role === 'guru' ? 'layouts.guru' : 'layouts.admin')

@section('content')
<div class="max-w-7xl mx-auto space-y-5">
    <!-- Header Halaman -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-5 rounded-3xl border border-slate-100 shadow-sm">
        <div class="flex items-center gap-3">
            <!-- Tombol Kembali Dinamis -->
            <a href="{{ auth()->user()->role === 'guru' ? url('guru/jadwal') : route('admin.jadwal') }}" class="px-4 py-2.5 rounded-2xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white text-xs font-extrabold shadow-lg shadow-indigo-600/20 transition-all flex items-center gap-2 shrink-0">
                <i class="fas fa-arrow-left"></i> Kembali ke Jadwal
            </a>
            <div>
                <h1 class="text-xl font-black text-slate-800 tracking-tight">Absensi Kelas {{ $jadwal->kelas->nama_kelas ?? 'Belum Diatur' }}</h1>
                <p class="text-xs font-medium text-slate-500 mt-0.5">Mata Pelajaran: <strong>{{ \App\Models\MataPelajaran::find($jadwal->mapel_id)->nama_mapel ?? '-' }}</strong> | Pengajar: <strong>{{ $jadwal->guru->name ?? '-' }}</strong></p>
            </div>
        </div>

        <!-- Informasi Pelengkap Header -->
        <div class="flex items-center gap-2 self-start md:self-auto">
            <div class="px-3.5 py-2 rounded-2xl bg-slate-50 border border-slate-100 text-right">
                <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Jadwal Hari</span>
                <span class="text-xs font-black text-slate-700"><i class="far fa-calendar-alt text-amber-500 mr-1"></i> {{ $jadwal->hari }}</span>
            </div>
            <div class="px-3.5 py-2 rounded-2xl bg-blue-50 border border-blue-100 text-right">
                <span class="block text-[10px] font-bold text-blue-400 uppercase tracking-wider">Waktu Sesi</span>
                <span class="text-xs font-black text-blue-700"><i class="far fa-clock text-blue-500 mr-1"></i> {{ date('H:i', strtotime($jadwal->jam_mulai)) }} - {{ date('H:i', strtotime($jadwal->jam_selesai)) }} WIB</span>
            </div>
        </div>
    </div>

    <!-- Tab Navigasi Rekap -->
    <div class="flex border-b border-slate-200 gap-1">
        <a href="?mode=harian&tanggal={{ $tanggal }}" class="px-5 py-2.5 font-extrabold text-xs rounded-t-2xl border-b-2 transition-all flex items-center gap-2 {{ $mode == 'harian' ? 'border-blue-600 text-blue-600 bg-white shadow-sm' : 'border-transparent text-slate-400 hover:text-slate-600' }}">
            <i class="fas fa-calendar-day"></i> Rekap Harian (Input)
        </a>
        <a href="?mode=mingguan&tanggal={{ $tanggal }}" class="px-5 py-2.5 font-extrabold text-xs rounded-t-2xl border-b-2 transition-all flex items-center gap-2 {{ $mode == 'mingguan' ? 'border-blue-600 text-blue-600 bg-white shadow-sm' : 'border-transparent text-slate-400 hover:text-slate-600' }}">
            <i class="fas fa-calendar-week"></i> Rekap Mingguan
        </a>
    </div>

    <!-- Pemberitahuan Berhasil -->
    @if(session('success'))
        <div class="bg-emerald-50 text-emerald-600 p-4 rounded-2xl font-bold text-xs border border-emerald-200 flex items-center gap-2">
            <i class="fas fa-check-circle text-base"></i> {{ session('success') }}
        </div>
    @endif

    @if($mode === 'harian')
        <!-- Kartu Ringkasan Statistik -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <div class="bg-white p-4 rounded-3xl border border-slate-100 shadow-sm flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-emerald-100 text-emerald-600 flex items-center justify-center font-bold text-base"><i class="fas fa-user-check"></i></div>
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Hadir</p>
                    <h3 class="text-base font-black text-slate-800">{{ $statHadir }}</h3>
                </div>
            </div>
            <div class="bg-white p-4 rounded-3xl border border-slate-100 shadow-sm flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-amber-100 text-amber-600 flex items-center justify-center font-bold text-base"><i class="fas fa-user-clock"></i></div>
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Izin / Sakit</p>
                    <h3 class="text-base font-black text-slate-800">{{ $statIzinSakit }}</h3>
                </div>
            </div>
            <div class="bg-white p-4 rounded-3xl border border-slate-100 shadow-sm flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center font-bold text-base"><i class="fas fa-user-times"></i></div>
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Alpa</p>
                    <h3 class="text-base font-black text-slate-800">{{ $statAlpa }}</h3>
                </div>
            </div>
            <div class="bg-white p-4 rounded-3xl border border-slate-100 shadow-sm flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-blue-100 text-blue-600 flex items-center justify-center font-bold text-base"><i class="fas fa-users"></i></div>
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Total Siswa</p>
                    <h3 class="text-base font-black text-slate-800">{{ $totalSiswa }}</h3>
                </div>
            </div>
        </div>

        <!-- Formulir Kehadiran Harian -->
        <form action="{{ auth()->user()->role === 'guru' ? url('guru/jadwal/'.$jadwal->id.'/absensi') : route('admin.jadwal.absensi.store', $jadwal->id) }}" method="POST" class="space-y-5">
            @csrf
            <div class="bg-white rounded-3xl border border-slate-100 shadow-sm overflow-hidden">
                <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row justify-between items-center gap-3">
                    <h3 class="font-extrabold text-slate-800 text-sm">Daftar Kehadiran Siswa (Harian)</h3>
                    <div class="flex items-center gap-2">
                        <label class="text-xs font-bold text-slate-500 mr-1">Tanggal:</label>
                        <input type="date" name="tanggal" value="{{ $tanggal }}" onchange="window.location.href='?mode=harian&tanggal='+this.value" class="px-3.5 py-1.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 focus:outline-none focus:border-blue-500">
                        
                        <a href="{{ auth()->user()->role === 'guru' ? url('guru/jadwal/'.$jadwal->id.'/absensi/cetak?mode=harian&tanggal='.$tanggal) : route('admin.jadwal.absensi.cetak', ['jadwal_id' => $jadwal->id, 'mode' => 'harian', 'tanggal' => $tanggal]) }}" target="_blank" class="px-3.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold transition-all flex items-center gap-1.5" title="Cetak Dokumen / PDF">
                            <i class="fas fa-print"></i> PDF/Print
                        </a>
                        <button type="button" onclick="exportTableToExcel('tableHarian', 'Absensi_Harian')" class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition-all flex items-center gap-1.5" title="Ekspor ke Excel">
                            <i class="fas fa-file-excel"></i> Excel
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table id="tableHarian" class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50/70 border-b border-slate-100 text-[11px] font-black text-slate-400 uppercase tracking-wider">
                                <th class="py-3.5 px-5">No</th>
                                <th class="py-3.5 px-5">Nama Siswa</th>
                                <th class="py-3.5 px-5 text-center">Status Kehadiran</th>
                                <th class="py-3.5 px-5">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs font-bold text-slate-700">
                            @forelse($siswaList as $index => $siswa)
                                @php
                                    $statusKehadiran = strtolower($absensi[$siswa->id]->status ?? 'hadir');
                                    $ket = $absensi[$siswa->id]->keterangan ?? '';
                                @endphp
                                <tr>
                                    <td class="py-3.5 px-5 text-slate-400">{{ $index + 1 }}</td>
                                    <td class="py-3.5 px-5">
                                        <div class="font-bold text-slate-800">{{ $siswa->name }}</div>
                                        <div class="text-[10px] text-slate-400 font-medium">NIM / Username: {{ $siswa->username ?? '-' }}</div>
                                    </td>
                                    <td class="py-3.5 px-5">
                                        <div class="flex items-center justify-center gap-2">
                                            <label class="px-3 py-1.5 rounded-xl text-xs font-bold cursor-pointer transition-all border flex items-center gap-1.5 has-[:checked]:bg-emerald-500 has-[:checked]:text-white has-[:checked]:border-emerald-500 border-slate-200 text-slate-600 hover:bg-slate-50">
                                                <input type="radio" name="absensi[{{ $siswa->id }}][status]" value="Hadir" {{ $statusKehadiran == 'hadir' ? 'checked' : '' }} class="sr-only">
                                                <span>Hadir</span>
                                            </label>
                                            <label class="px-3 py-1.5 rounded-xl text-xs font-bold cursor-pointer transition-all border flex items-center gap-1.5 has-[:checked]:bg-amber-500 has-[:checked]:text-white has-[:checked]:border-amber-500 border-slate-200 text-slate-600 hover:bg-slate-50">
                                                <input type="radio" name="absensi[{{ $siswa->id }}][status]" value="Izin" {{ $statusKehadiran == 'izin' ? 'checked' : '' }} class="sr-only">
                                                <span>Izin</span>
                                            </label>
                                            <label class="px-3 py-1.5 rounded-xl text-xs font-bold cursor-pointer transition-all border flex items-center gap-1.5 has-[:checked]:bg-blue-500 has-[:checked]:text-white has-[:checked]:border-blue-500 border-slate-200 text-slate-600 hover:bg-slate-50">
                                                <input type="radio" name="absensi[{{ $siswa->id }}][status]" value="Sakit" {{ $statusKehadiran == 'sakit' ? 'checked' : '' }} class="sr-only">
                                                <span>Sakit</span>
                                            </label>
                                            <label class="px-3 py-1.5 rounded-xl text-xs font-bold cursor-pointer transition-all border flex items-center gap-1.5 has-[:checked]:bg-rose-500 has-[:checked]:text-white has-[:checked]:border-rose-500 border-slate-200 text-slate-600 hover:bg-slate-50">
                                                <input type="radio" name="absensi[{{ $siswa->id }}][status]" value="Alpa" {{ $statusKehadiran == 'alpa' ? 'checked' : '' }} class="sr-only">
                                                <span>Alpa</span>
                                            </label>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-5">
                                        <input type="text" name="absensi[{{ $siswa->id }}][keterangan]" value="{{ $ket }}" placeholder="Catatan..." class="w-full px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-normal focus:outline-none focus:border-blue-500">
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-8 text-center text-slate-400 font-medium">Belum ada data siswa di kelas ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($siswaList->count() > 0)
                    <div class="p-5 border-t border-slate-100 bg-slate-50/50 flex justify-end">
                        <button type="submit" class="px-6 py-2.5 rounded-2xl bg-gradient-to-r from-blue-600 to-indigo-600 text-white font-extrabold text-xs shadow-lg shadow-blue-600/20 transition-all flex items-center gap-2">
                            <i class="fas fa-save"></i> Simpan Data Absensi
                        </button>
                    </div>
                @endif
            </div>
        </form>

    @else
        <!-- Filter Tanggal & Tombol Cetak -->
        <div class="flex flex-col sm:flex-row items-center gap-3 mb-4 justify-end">
            <label class="text-xs font-bold text-slate-500">Mulai Pekan Pertama:</label>
            <input type="date" value="{{ $tanggal }}" onchange="window.location.href='?mode=mingguan&tanggal='+this.value" class="px-3.5 py-1.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 focus:outline-none focus:border-blue-500">
            <a href="{{ auth()->user()->role === 'guru' ? url('guru/jadwal/'.$jadwal->id.'/absensi/cetak?mode=mingguan&tanggal='.$tanggal) : route('admin.jadwal.absensi.cetak', ['jadwal_id' => $jadwal->id, 'mode' => 'mingguan', 'tanggal' => $tanggal]) }}" target="_blank" class="px-3.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold transition-all flex items-center gap-2">
                <i class="fas fa-print"></i> Cetak Pekan Ini
            </a>
            <button type="button" onclick="exportTableToExcel('tableMingguan', 'Absensi_Mingguan')" class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition-all flex items-center gap-1.5">
                <i class="fas fa-file-excel"></i> Excel
            </button>
        </div>

        <div id="tableMingguan">
        <!-- Looping 4 Pekan Berurutan -->
        @foreach($weeks as $weekIndex => $week)
        <div class="bg-white rounded-3xl border border-slate-100 shadow-sm overflow-hidden mb-6">
            <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row justify-between items-center gap-3">
                <div>
                    <h3 class="font-extrabold text-slate-800 text-sm">Matriks Kehadiran - Pekan Ke-{{ $weekIndex + 1 }}</h3>
                    <p class="text-xs text-slate-400 mt-0.5">
                        Periode Pekan: <strong>{{ $week['start_indo'] }}</strong> s/d <strong>{{ $week['end_indo'] }}</strong>
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/70 border-b border-slate-100 text-[11px] font-black text-slate-400 uppercase tracking-wider">
                            <th class="py-3.5 px-5">No</th>
                            <th class="py-3.5 px-5">Nama Siswa</th>
                            @foreach($week['days'] as $d)
                                <th class="py-3.5 px-2 text-center">
                                    <div>{{ $d['hari'] }}</div>
                                    <div class="text-[9px] text-slate-400 font-normal">{{ $d['tgl_format'] }}</div>
                                </th>
                            @endforeach
                            <th class="py-3.5 px-5 text-center">Total (H/I/S/A)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs font-bold text-slate-700">
                        @forelse($siswaList as $index => $siswa)
                            @php
                                $cntH = 0; $cntI = 0; $cntS = 0; $cntA = 0;
                            @endphp
                            <tr>
                                <td class="py-3.5 px-5 text-slate-400">{{ $index + 1 }}</td>
                                <td class="py-3.5 px-5">
                                    <div class="font-bold text-slate-800">{{ $siswa->name }}</div>
                                    <div class="text-[10px] text-slate-400 font-medium">{{ $siswa->username ?? '-' }}</div>
                                </td>

                                @foreach($week['days'] as $d)
                                    @php
                                        $st = strtolower($absensiMingguan[$siswa->id][$d['tanggal']] ?? '');
                                        if ($st == 'hadir') $cntH++;
                                        elseif ($st == 'izin') $cntI++;
                                        elseif ($st == 'sakit') $cntS++;
                                        elseif ($st == 'alpa') $cntA++;
                                    @endphp
                                    <td class="py-3.5 px-2 text-center">
                                        @if($st == 'hadir')
                                            <span class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-700 font-black flex items-center justify-center mx-auto text-[10px]" title="Hadir">H</span>
                                        @elseif($st == 'izin')
                                            <span class="w-6 h-6 rounded-lg bg-amber-100 text-amber-700 font-black flex items-center justify-center mx-auto text-[10px]" title="Izin">I</span>
                                        @elseif($st == 'sakit')
                                            <span class="w-6 h-6 rounded-lg bg-blue-100 text-blue-700 font-black flex items-center justify-center mx-auto text-[10px]" title="Sakit">S</span>
                                        @elseif($st == 'alpa')
                                            <span class="w-6 h-6 rounded-lg bg-rose-100 text-rose-700 font-black flex items-center justify-center mx-auto text-[10px]" title="Alpa">A</span>
                                        @else
                                            <span class="text-slate-300 font-normal">-</span>
                                        @endif
                                    </td>
                                @endforeach

                                <td class="py-3.5 px-5 text-center">
                                    <div class="flex items-center justify-center gap-1 font-mono text-[11px]">
                                        <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200">{{ $cntH }}H</span>
                                        <span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200">{{ $cntI }}I</span>
                                        <span class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200">{{ $cntS }}S</span>
                                        <span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200">{{ $cntA }}A</span>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-8 text-center text-slate-400 font-medium">Belum ada data siswa di kelas ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endforeach
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
function exportTableToExcel(tableID, filename = ''){
    var downloadLink;
    var dataType = 'application/vnd.ms-excel';
    var tableSelect = document.getElementById(tableID);
    var tableHTML = tableSelect.outerHTML.replace(/ /g, '%20');
    filename = filename?filename+'.xls':'excel_data.xls';
    downloadLink = document.createElement("a");
    document.body.appendChild(downloadLink);
    if(navigator.msSaveOrOpenBlob){
        var blob = new Blob(['\ufeff', tableHTML], { type: dataType });
        navigator.msSaveOrOpenBlob( blob, filename);
    }else{
        downloadLink.href = 'data:' + dataType + ', ' + tableHTML;
        downloadLink.download = filename;
        downloadLink.click();
    }
}
</script>
@endpush