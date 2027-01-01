<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak e-Rapor - {{ $siswa->name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @page {
            size: A4 portrait;
            margin: 11mm 14mm;
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            color: #000000;
        }
        .font-sans-ui {
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        @media print {
            html, body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .no-print {
                display: none !important;
            }
            .rapor-sheet {
                width: 100% !important;
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                border: none !important;
                box-shadow: none !important;
            }
            tr, .avoid-break {
                break-inside: avoid;
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body class="bg-slate-200/80 py-6 px-4">

    @php
        \Carbon\Carbon::setLocale('id');

        $hitungPredikatCetak = function ($n) {
            if ($n === null || $n === '' || !is_numeric($n)) return '-';
            $num = (float) $n;
            if ($num >= 90) return 'A';
            if ($num >= 80) return 'B';
            if ($num >= 70) return 'C';
            return 'D';
        };

        $keteranganPredikatCetak = function ($pred) {
            return match ($pred) {
                'A' => 'Sangat Baik',
                'B' => 'Baik',
                'C' => 'Cukup',
                'D' => 'Perlu Bimbingan',
                default => '-',
            };
        };

        // Cari Wali Kelas siswa otomatis
        $waliKelasObj = \App\Models\User::where('role', 'guru')
            ->where('wali_kelas', 'like', '%' . trim((string) ($siswa->kelas ?? '')) . '%')
            ->first();
        $namaWaliKelas = $wali_kelas->name ?? ($waliKelasObj->name ?? '');
        $nipWaliKelas  = $wali_kelas->nip ?? ($waliKelasObj->nip ?? ($waliKelasObj->username ?? ''));

        $mapelLookup = (class_exists(\App\Models\MataPelajaran::class) && \Illuminate\Support\Facades\Schema::hasTable('mata_pelajarans'))
            ? \App\Models\MataPelajaran::all()->keyBy('id')
            : collect();

        $mapelByNameCetak = $mapelLookup->keyBy(fn($m) => strtolower(trim((string) $m->nama_mapel)));

        $jadwalLookup = (class_exists(\App\Models\Jadwal::class) && \Illuminate\Support\Facades\Schema::hasTable('jadwals'))
            ? \App\Models\Jadwal::all()->keyBy('id')
            : collect();

        // Deteksi otomatis tabel penilaian guru
        $candidateGuruTables = ['penilaian_k13', 'penilaians', 'nilai_k13', 'nilai_gurus', 'nilai_siswas', 'nilai_mapels'];
        try {
            $dbName = \Illuminate\Support\Facades\DB::getDatabaseName();
            $foundTables = \Illuminate\Support\Facades\DB::table('information_schema.tables')
                ->where('table_schema', $dbName)
                ->where(function ($q) {
                    $q->where('table_name', 'like', '%penilaian%')
                      ->orWhere('table_name', 'like', '%nilai%');
                })
                ->pluck('table_name')
                ->toArray();
            foreach ($foundTables as $ft) {
                if (!in_array($ft, ['nilais', 'nilai_rapors', 'rapors']) && !in_array($ft, $candidateGuruTables)) {
                    $candidateGuruTables[] = $ft;
                }
            }
        } catch (\Throwable $e) {}

        $guruSiswaRecords = collect();
        foreach ($candidateGuruTables as $tblGuru) {
            if (\Illuminate\Support\Facades\Schema::hasTable($tblGuru)) {
                $rowsTbl = \Illuminate\Support\Facades\DB::table($tblGuru)->orderByDesc('id')->get();
                foreach ($rowsTbl as $r) {
                    $matchSiswa = (isset($r->siswa_id) && $r->siswa_id !== '' && (int) $r->siswa_id === (int) $siswa->id)
                        || (isset($r->user_id) && $r->user_id !== '' && (int) $r->user_id === (int) $siswa->id)
                        || (isset($r->murid_id) && $r->murid_id !== '' && (int) $r->murid_id === (int) $siswa->id)
                        || (!empty($siswa->siswa_id) && isset($r->siswa_id) && (int) $r->siswa_id === (int) $siswa->siswa_id)
                        || (!empty($siswa->username) && isset($r->nisn) && trim((string) $r->nisn) === trim((string) $siswa->username))
                        || (!empty($siswa->name) && isset($r->nama_siswa) && strtolower(trim((string) $r->nama_siswa)) === strtolower(trim((string) $siswa->name)));
                    if ($matchSiswa) {
                        $guruSiswaRecords->push($r);
                    }
                }
            }
        }

        $extractNilaiCetak = function ($rec, $preferredCols = []) {
            $cols = array_merge($preferredCols, ['nilai_akhir', 'na', 'nilai', 'rata_rata', 'nilai_rapor', 'skor', 'nilai_kd']);
            foreach ($cols as $col) {
                if (isset($rec->$col) && $rec->$col !== '' && is_numeric($rec->$col)) {
                    return round((float) $rec->$col, 2);
                }
            }
            $komponen = [];
            foreach (['nph', 'npts', 'npas', 'nilai_harian', 'nilai_uts', 'nilai_uas'] as $kc) {
                if (isset($rec->$kc) && $rec->$kc !== '' && is_numeric($rec->$kc)) {
                    $komponen[] = (float) $rec->$kc;
                }
            }
            return count($komponen) > 0 ? round(array_sum($komponen) / count($komponen), 2) : null;
        };

        // Petakan data nilai guru per mata pelajaran
        $guruByMapel = [];
        foreach ($guruSiswaRecords as $rec) {
            $jdw = !empty($rec->jadwal_id) ? $jadwalLookup->get((int) $rec->jadwal_id) : null;
            $mId = $rec->mapel_id ?? ($rec->mata_pelajaran_id ?? ($jdw->mapel_id ?? null));
            $mpl = $mId ? $mapelLookup->get((int) $mId) : null;
            $namaMpl = $mpl->nama_mapel ?? ($rec->mata_pelajaran ?? ($rec->nama_mapel ?? ($jdw->mata_pelajaran ?? null)));
            if (!$namaMpl) continue;

            if (!$mpl) $mpl = $mapelByNameCetak->get(strtolower(trim((string) $namaMpl)));

            $k = strtolower(trim((string) $namaMpl));
            if (!isset($guruByMapel[$k])) {
                $guruByMapel[$k] = [
                    'nama_mapel' => $namaMpl,
                    'kkm'        => $mpl->kkm ?? 75,
                    'np'         => null,
                    'nk'         => null,
                    'desk_np'    => '',
                    'desk_nk'    => '',
                ];
            }

            if (isset($rec->np) || isset($rec->nilai_pengetahuan) || isset($rec->nk) || isset($rec->nilai_keterampilan)) {
                $npD = $extractNilaiCetak($rec, ['np', 'nilai_pengetahuan', 'nilai_p']);
                $nkD = $extractNilaiCetak($rec, ['nk', 'nilai_keterampilan', 'nilai_k']);
                if ($npD !== null && $guruByMapel[$k]['np'] === null) $guruByMapel[$k]['np'] = $npD;
                if ($nkD !== null && $guruByMapel[$k]['nk'] === null) $guruByMapel[$k]['nk'] = $nkD;
                if (!empty($rec->deskripsi_np)) $guruByMapel[$k]['desk_np'] = trim((string) $rec->deskripsi_np);
                if (!empty($rec->deskripsi_nk)) $guruByMapel[$k]['desk_nk'] = trim((string) $rec->deskripsi_nk);
                continue;
            }

            $jenisRaw = strtolower(trim((string) ($rec->jenis ?? ($rec->aspek ?? ($rec->kategori ?? '')))));
            $val = $extractNilaiCetak($rec);
            $desk = trim((string) ($rec->deskripsi ?? ($rec->catatan ?? ($rec->keterangan ?? ''))));

            $isP = str_contains($jenisRaw, 'pengetahuan') || $jenisRaw === 'np' || str_contains($jenisRaw, 'ki3') || str_starts_with(trim((string) ($rec->kode_kd ?? '')), '3');
            $isK = str_contains($jenisRaw, 'keterampilan') || $jenisRaw === 'nk' || str_contains($jenisRaw, 'ki4') || str_starts_with(trim((string) ($rec->kode_kd ?? '')), '4');

            if ($isP) {
                if ($val !== null && $guruByMapel[$k]['np'] === null) $guruByMapel[$k]['np'] = $val;
                if ($desk !== '' && $guruByMapel[$k]['desk_np'] === '') $guruByMapel[$k]['desk_np'] = $desk;
            } elseif ($isK) {
                if ($val !== null && $guruByMapel[$k]['nk'] === null) $guruByMapel[$k]['nk'] = $val;
                if ($desk !== '' && $guruByMapel[$k]['desk_nk'] === '') $guruByMapel[$k]['desk_nk'] = $desk;
            } elseif ($val !== null && $guruByMapel[$k]['np'] === null) {
                $guruByMapel[$k]['np'] = $val;
                if ($desk !== '') $guruByMapel[$k]['desk_np'] = $desk;
            }
        }

        // Susun baris akhir yang akan dicetak (gabungan data admin $nilais + data guru)
        $barisCetak = collect();
        $sudahAdaMapel = [];

        foreach ($nilais as $n) {
            $namaMpl = $n->mata_pelajaran ?? '-';
            $keyMpl = strtolower(trim((string) $namaMpl));
            $sudahAdaMapel[$keyMpl] = true;
            $fromGuru = $guruByMapel[$keyMpl] ?? null;

            $npAdm = $n->np ?? $n->nilai_pengetahuan ?? (($n->nilai_tugas ?? 0) > 0 ? $n->nilai_tugas : null);
            $nkAdm = $n->nk ?? $n->nilai_keterampilan ?? (($n->nilai_uts ?? 0) > 0 ? $n->nilai_uts : null);

            $np = ($npAdm !== null && is_numeric($npAdm) && (float) $npAdm > 0) ? (float) $npAdm : ($fromGuru['np'] ?? null);
            $nk = ($nkAdm !== null && is_numeric($nkAdm) && (float) $nkAdm > 0) ? (float) $nkAdm : ($fromGuru['nk'] ?? null);

            if ($np === null && $nk === null && ($n->nilai_akhir ?? 0) <= 0) {
                continue;
            }

            $na = ($np !== null && $nk !== null)
                ? round(($np + $nk) / 2, 1)
                : ($np ?? ($nk ?? ($n->nilai_akhir ?? null)));

            $deskNp = trim((string) ($n->deskripsi_np ?? ($fromGuru['desk_np'] ?? '')));
            $deskNk = trim((string) ($n->deskripsi_nk ?? ($fromGuru['desk_nk'] ?? '')));
            $deskUmum = trim((string) ($n->deskripsi ?? ''));

            $barisCetak->push((object) [
                'mata_pelajaran' => $namaMpl,
                'kkm'            => $n->kkm ?? ($fromGuru['kkm'] ?? 75),
                'np'             => $np,
                'pred_np'        => $hitungPredikatCetak($np),
                'nk'             => $nk,
                'pred_nk'        => $hitungPredikatCetak($nk),
                'na'             => $na,
                'pred_na'        => $hitungPredikatCetak($na),
                'desk_np'        => $deskNp,
                'desk_nk'        => $deskNk,
                'deskripsi'      => $deskUmum,
            ]);
        }

        // Tambahkan seluruh mata pelajaran yang sudah dinilai guru
        foreach ($guruByMapel as $keyMpl => $g) {
            if (isset($sudahAdaMapel[$keyMpl])) continue;
            $np = $g['np'];
            $nk = $g['nk'];
            if ($np === null && $nk === null) continue;

            $na = ($np !== null && $nk !== null) ? round(($np + $nk) / 2, 1) : ($np ?? $nk);

            $barisCetak->push((object) [
                'mata_pelajaran' => $g['nama_mapel'],
                'kkm'            => $g['kkm'],
                'np'             => $np,
                'pred_np'        => $hitungPredikatCetak($np),
                'nk'             => $nk,
                'pred_nk'        => $hitungPredikatCetak($nk),
                'na'             => $na,
                'pred_na'        => $hitungPredikatCetak($na),
                'desk_np'        => $g['desk_np'],
                'desk_nk'        => $g['desk_nk'],
                'deskripsi'      => '',
            ]);
        }

        $jumlahNpCetak = $barisCetak->whereNotNull('np')->count() > 0 ? round($barisCetak->whereNotNull('np')->sum('np'), 1) : '-';
        $jumlahNkCetak = $barisCetak->whereNotNull('nk')->count() > 0 ? round($barisCetak->whereNotNull('nk')->sum('nk'), 1) : '-';
        $jumlahNaCetak = $barisCetak->whereNotNull('na')->count() > 0 ? round($barisCetak->whereNotNull('na')->sum('na'), 1) : '-';

        $avgNpCetak = $barisCetak->whereNotNull('np')->count() > 0 ? round($barisCetak->whereNotNull('np')->avg('np'), 1) : '-';
        $avgNkCetak = $barisCetak->whereNotNull('nk')->count() > 0 ? round($barisCetak->whereNotNull('nk')->avg('nk'), 1) : '-';
        $avgNaCetak = $barisCetak->whereNotNull('na')->count() > 0 ? round($barisCetak->whereNotNull('na')->avg('na'), 1) : '-';

        $tanggalCetakIndo = \Carbon\Carbon::now()->translatedFormat('d F Y');
    @endphp

    <!-- TOOLBAR PRATINJAU CETAK -->
    <div class="font-sans-ui max-w-[210mm] mx-auto mb-5 bg-white p-4 rounded-2xl border border-slate-300 shadow-sm space-y-3 no-print">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 text-xs text-slate-600">
                <span class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 border border-blue-200 font-black">A4 PORTRAIT</span>
                <span class="font-semibold">Pratinjau e-Rapor — <strong class="text-slate-900">{{ $siswa->name }}</strong> ({{ $siswa->kelas ?? '-' }})</span>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" onclick="window.close()"
                        class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl cursor-pointer transition-colors">
                    Tutup
                </button>
                <button type="button" onclick="window.print()"
                        class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-extrabold rounded-xl shadow-sm cursor-pointer transition-colors">
                    Cetak Rapor (Ctrl+P)
                </button>
            </div>
        </div>

        <div class="pt-2.5 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center gap-2 text-xs">
            <label for="inputCatatanWali" class="font-bold text-slate-600 shrink-0">Catatan Wali Kelas:</label>
            <input type="text" id="inputCatatanWali"
                   oninput="document.getElementById('teksCatatanWali').innerText = this.value || 'Terus pertahankan semangat belajar dan kedisiplinan di sekolah.'"
                   value="Terus pertahankan semangat belajar, kedisiplinan, dan keaktifan dalam mengikuti setiap kegiatan pembelajaran di kelas."
                   class="w-full px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-slate-700 font-medium focus:bg-white focus:border-blue-500 outline-none">
        </div>
    </div>

    <!-- LEMBAR KERTAS RAPOR A4 -->
    <div class="rapor-sheet max-w-[210mm] mx-auto bg-white px-9 py-8 border border-slate-300 shadow-xl">

        <!-- KOP SURAT RESMI SEKOLAH -->
        <div class="flex items-center gap-4 border-b-4 border-double border-black pb-3 mb-4">
            <div class="w-15 h-15 shrink-0 flex items-center justify-center">
                @if(file_exists(public_path('images/logo.png')))
                    <img src="{{ asset('images/logo.png') }}" alt="Logo SD Gembala Baik 1" class="w-15 h-15 object-contain">
                @elseif(file_exists(public_path('logo.png')))
                    <img src="{{ asset('logo.png') }}" alt="Logo SD Gembala Baik 1" class="w-15 h-15 object-contain">
                @else
                    <div class="w-14 h-14 rounded-full border-2 border-black flex items-center justify-center font-black text-sm tracking-tighter">
                        GB 1
                    </div>
                @endif
            </div>

            <div class="flex-1 text-center pr-6">
                <p class="text-[10.5px] font-bold uppercase tracking-widest">Yayasan Pendidikan Gembala Baik Pontianak</p>
                <h1 class="text-lg font-black uppercase tracking-wider leading-tight mt-0.5">Sekolah Dasar Swasta Gembala Baik 1</h1>
                <p class="text-[10.5px] leading-snug mt-0.5">Jl. Jenderal Ahmad Yani, Pontianak • Kalimantan Barat • Terakreditasi A</p>
            </div>
        </div>

        <!-- JUDUL DOKUMEN -->
        <div class="text-center mb-4">
            <h2 class="text-[13px] font-black uppercase tracking-wider underline">Laporan Capaian Hasil Belajar Peserta Didik (e-Rapor)</h2>
        </div>

        <!-- IDENTITAS PESERTA DIDIK -->
        <div class="grid grid-cols-2 gap-x-8 text-[11.5px] mb-4">
            <table class="w-full">
                <tr>
                    <td class="w-32 py-0.5 font-semibold">Nama Peserta Didik</td>
                    <td class="w-3 py-0.5">:</td>
                    <td class="py-0.5 font-bold uppercase">{{ $siswa->name }}</td>
                </tr>
                <tr>
                    <td class="py-0.5 font-semibold">NIS / NISN</td>
                    <td class="py-0.5">:</td>
                    <td class="py-0.5 font-bold">{{ $siswa->username }}</td>
                </tr>
                <tr>
                    <td class="py-0.5 font-semibold">Kelas</td>
                    <td class="py-0.5">:</td>
                    <td class="py-0.5 font-bold">{{ $siswa->kelas ?? '-' }}</td>
                </tr>
            </table>

            <table class="w-full">
                <tr>
                    <td class="w-32 py-0.5 font-semibold">Tahun Pelajaran</td>
                    <td class="w-3 py-0.5">:</td>
                    <td class="py-0.5 font-bold">{{ $ta_aktif->nama_tahun ?? ($ta_aktif->tahun_akademik ?? date('Y') . '/' . (date('Y') + 1)) }}</td>
                </tr>
                <tr>
                    <td class="py-0.5 font-semibold">Semester</td>
                    <td class="py-0.5">:</td>
                    <td class="py-0.5 font-bold">{{ $ta_aktif->semester ?? 'Ganjil' }}</td>
                </tr>
                <tr>
                    <td class="py-0.5 font-semibold">Tanggal Cetak</td>
                    <td class="py-0.5">:</td>
                    <td class="py-0.5 font-bold">{{ $tanggalCetakIndo }}</td>
                </tr>
            </table>
        </div>

        <!-- TABEL CAPAIAN NP, NK & NA -->
        <div class="mb-3.5">
            <p class="text-[11px] font-bold uppercase mb-1">A. Capaian Pengetahuan (NP) dan Keterampilan (NK)</p>
            <table class="w-full border-collapse border border-black text-[10.5px]">
                <thead>
                    <tr class="bg-gray-100 font-bold text-center uppercase">
                        <th rowspan="2" class="border border-black py-1.5 px-1 w-7">No</th>
                        <th rowspan="2" class="border border-black py-1.5 px-2 text-left">Mata Pelajaran</th>
                        <th rowspan="2" class="border border-black py-1.5 px-1 w-10">KKM</th>
                        <th colspan="2" class="border border-black py-1 px-1">NP</th>
                        <th colspan="2" class="border border-black py-1 px-1">NK</th>
                        <th colspan="2" class="border border-black py-1 px-1">NA</th>
                        <th rowspan="2" class="border border-black py-1.5 px-2 text-left w-[36%]">Deskripsi Capaian Kompetensi</th>
                    </tr>
                    <tr class="bg-gray-100 font-bold text-center text-[9.5px]">
                        <th class="border border-black py-0.5 px-1 w-10">Nilai</th>
                        <th class="border border-black py-0.5 px-1 w-9">Pred</th>
                        <th class="border border-black py-0.5 px-1 w-10">Nilai</th>
                        <th class="border border-black py-0.5 px-1 w-9">Pred</th>
                        <th class="border border-black py-0.5 px-1 w-10">Nilai</th>
                        <th class="border border-black py-0.5 px-1 w-9">Pred</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($barisCetak as $index => $nilai)
                        @php
                            $deskAuto = $nilai->pred_na !== '-'
                                ? 'Menunjukkan capaian ' . strtolower($keteranganPredikatCetak($nilai->pred_na)) . ' pada mata pelajaran ' . $nilai->mata_pelajaran . '.'
                                : 'Telah mengikuti kegiatan pembelajaran dengan baik.';
                        @endphp
                        <tr>
                            <td class="border border-black py-1.5 px-1 text-center">{{ $index + 1 }}</td>
                            <td class="border border-black py-1.5 px-2 font-bold">{{ $nilai->mata_pelajaran }}</td>
                            <td class="border border-black py-1.5 px-1 text-center">{{ $nilai->kkm }}</td>

                            <td class="border border-black py-1.5 px-1 text-center font-semibold">{{ $nilai->np !== null ? $nilai->np : '-' }}</td>
                            <td class="border border-black py-1.5 px-1 text-center font-semibold">{{ $nilai->pred_np }}</td>

                            <td class="border border-black py-1.5 px-1 text-center font-semibold">{{ $nilai->nk !== null ? $nilai->nk : '-' }}</td>
                            <td class="border border-black py-1.5 px-1 text-center font-semibold">{{ $nilai->pred_nk }}</td>

                            <td class="border border-black py-1.5 px-1 text-center font-bold bg-gray-50">{{ $nilai->na !== null ? $nilai->na : '-' }}</td>
                            <td class="border border-black py-1.5 px-1 text-center font-bold bg-gray-50">{{ $nilai->pred_na }}</td>

                            <td class="border border-black py-1.5 px-2 text-[10px] leading-snug">
                                @if($nilai->desk_np !== '' || $nilai->desk_nk !== '')
                                    @if($nilai->desk_np !== '')
                                        <p><strong>NP:</strong> {{ $nilai->desk_np }}</p>
                                    @endif
                                    @if($nilai->desk_nk !== '')
                                        <p class="{{ $nilai->desk_np !== '' ? 'mt-0.5' : '' }}"><strong>NK:</strong> {{ $nilai->desk_nk }}</p>
                                    @endif
                                @else
                                    <span>{{ $nilai->deskripsi ?: $deskAuto }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="border border-black py-5 text-center text-gray-500 italic">
                                Data nilai belum diinput oleh guru maupun pihak sekolah.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($barisCetak->count() > 0)
                    <tfoot>
                        <tr class="bg-gray-50 font-bold text-center">
                            <td colspan="3" class="border border-black py-1 px-2 text-right uppercase text-[9.5px]">Jumlah Nilai</td>
                            <td colspan="2" class="border border-black py-1 px-1">{{ $jumlahNpCetak }}</td>
                            <td colspan="2" class="border border-black py-1 px-1">{{ $jumlahNkCetak }}</td>
                            <td colspan="2" class="border border-black py-1 px-1">{{ $jumlahNaCetak }}</td>
                            <td rowspan="2" class="border border-black py-1 px-2 text-left text-[9.5px] font-normal leading-snug">
                                <strong>Keterangan Singkatan:</strong><br>
                                <strong>NP</strong> = Nilai Pengetahuan • <strong>NK</strong> = Nilai Keterampilan<br>
                                <strong>NA</strong> = Nilai Akhir • <strong>KKM</strong> = Kriteria Ketuntasan Minimal
                            </td>
                        </tr>
                        <tr class="bg-gray-100 font-bold text-center">
                            <td colspan="3" class="border border-black py-1 px-2 text-right uppercase text-[9.5px]">Rata-Rata Nilai</td>
                            <td colspan="2" class="border border-black py-1 px-1">{{ $avgNpCetak }}</td>
                            <td colspan="2" class="border border-black py-1 px-1">{{ $avgNkCetak }}</td>
                            <td colspan="2" class="border border-black py-1 px-1">{{ $avgNaCetak }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        <!-- TABEL INTERVAL PREDIKAT & CATATAN WALI KELAS -->
        <div class="grid grid-cols-12 gap-3.5 mb-5 avoid-break text-[10px]">
            <div class="col-span-5">
                <p class="font-bold uppercase mb-1">B. Tabel Interval Predikat</p>
                <table class="w-full border-collapse border border-black text-center">
                    <thead>
                        <tr class="bg-gray-100 font-bold">
                            <th class="border border-black py-0.5 px-1.5">Rentang</th>
                            <th class="border border-black py-0.5 px-1.5">Predikat</th>
                            <th class="border border-black py-0.5 px-1.5">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="border border-black py-0.5 px-1.5">90 – 100</td>
                            <td class="border border-black py-0.5 px-1.5 font-bold">A</td>
                            <td class="border border-black py-0.5 px-1.5">Sangat Baik</td>
                        </tr>
                        <tr>
                            <td class="border border-black py-0.5 px-1.5">80 – 89</td>
                            <td class="border border-black py-0.5 px-1.5 font-bold">B</td>
                            <td class="border border-black py-0.5 px-1.5">Baik</td>
                        </tr>
                        <tr>
                            <td class="border border-black py-0.5 px-1.5">70 – 79</td>
                            <td class="border border-black py-0.5 px-1.5 font-bold">C</td>
                            <td class="border border-black py-0.5 px-1.5">Cukup</td>
                        </tr>
                        <tr>
                            <td class="border border-black py-0.5 px-1.5">&lt; 70</td>
                            <td class="border border-black py-0.5 px-1.5 font-bold">D</td>
                            <td class="border border-black py-0.5 px-1.5">Perlu Bimbingan</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="col-span-7 flex flex-col">
                <p class="font-bold uppercase mb-1">C. Catatan Wali Kelas</p>
                <div class="flex-1 border border-black p-2.5 flex items-center">
                    <p id="teksCatatanWali" class="leading-relaxed italic">
                        Terus pertahankan semangat belajar, kedisiplinan, dan keaktifan dalam mengikuti setiap kegiatan pembelajaran di kelas.
                    </p>
                </div>
            </div>
        </div>

        <!-- BLOK TANDA TANGAN RESMI -->
        <div class="avoid-break text-[11px] mt-4">
            <div class="grid grid-cols-3 gap-4 text-center items-start">
                <div>
                    <p>&nbsp;</p>
                    <p>Mengetahui,</p>
                    <p class="font-bold">Orang Tua / Wali</p>
                    <div class="h-14"></div>
                    <p class="font-bold">( ...................................... )</p>
                </div>

                <div class="pt-4">
                    <p>Mengetahui,</p>
                    <p class="font-bold">Kepala SD Gembala Baik 1</p>
                    <div class="h-14"></div>
                    <p class="font-bold">( ...................................... )</p>
                </div>

                <div>
                    <p>Pontianak, {{ $tanggalCetakIndo }}</p>
                    <p>&nbsp;</p>
                    <p class="font-bold">Wali Kelas {{ $siswa->kelas ?? '' }}</p>
                    <div class="h-14"></div>
                    @if($namaWaliKelas !== '')
                        <p class="font-bold underline">{{ $namaWaliKelas }}</p>
                        @if($nipWaliKelas !== '')
                            <p class="text-[9.5px]">NIP/NUPTK. {{ $nipWaliKelas }}</p>
                        @endif
                    @else
                        <p class="font-bold">( ...................................... )</p>
                    @endif
                </div>
            </div>
        </div>

    </div>

    <script>
        window.addEventListener('load', function () {
            setTimeout(function () {
                window.print();
            }, 350);
        });
    </script>
</body>
</html>