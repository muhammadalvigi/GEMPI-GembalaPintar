@extends('layouts.admin')

@section('content')
@php
    // Resolusi Tahun Ajaran Aktif & Terpilih (sinkron dengan AppServiceProvider)
    $taAktifObj = $ta_aktif ?? $global_ta_aktif ?? (class_exists(\App\Models\TahunAjaran::class)
        ? \App\Models\TahunAjaran::aktif()
        : (\Illuminate\Support\Facades\Schema::hasTable('tahun_ajaran')
            ? (\Illuminate\Support\Facades\DB::table('tahun_ajaran')->where('is_active', true)->orderByDesc('id')->first()
                ?? \Illuminate\Support\Facades\DB::table('tahun_ajaran')->orderByDesc('id')->first())
            : null));

    $reqTaId = is_numeric(request('tahun_ajaran_id')) ? (int) request('tahun_ajaran_id') : 0;
    if (isset($ta_terpilih) && $ta_terpilih) {
        $taTerpilihObj = $ta_terpilih;
    } elseif ($reqTaId > 0 && \Illuminate\Support\Facades\Schema::hasTable('tahun_ajaran')) {
        $taTerpilihObj = \Illuminate\Support\Facades\DB::table('tahun_ajaran')->where('id', $reqTaId)->first()
            ?? ($global_ta_terpilih ?? $taAktifObj);
    } else {
        $taTerpilihObj = $global_ta_terpilih ?? $taAktifObj;
    }

    $taTerpilihId   = (int) ($taTerpilihObj->id ?? 0);
    $isPeriodeAktif = isset($is_periode_aktif)
        ? (bool) $is_periode_aktif
        : (!$taAktifObj || !$taTerpilihObj || (int) $taAktifObj->id === $taTerpilihId);

    $splitDeskripsiGabungan = static function (?string $raw): array {
        $text = trim((string) $raw);
        if ($text === '') {
            return ['np' => '', 'nk' => ''];
        }
        if (preg_match('/^\s*(?:NP|NK)\s*:/i', $text)) {
            $np = '';
            $nk = '';
            foreach (preg_split('/\s*\|\s*/', $text) ?: [] as $part) {
                $part = trim((string) $part);
                if (preg_match('/^(?:NP\s*:\s*)+(.+)$/i', $part, $m)) {
                    $val = trim($m[1]);
                    if ($np === '' && $val !== '') $np = $val;
                } elseif (preg_match('/^(?:NK\s*:\s*)+(.+)$/i', $part, $m)) {
                    $val = trim($m[1]);
                    if ($nk === '' && $val !== '') $nk = $val;
                }
            }
            return ['np' => $np, 'nk' => $nk];
        }
        return ['np' => $text, 'nk' => ''];
    };

    $cleanSingleDesk = static function (?string $raw, string $prefix) use ($splitDeskripsiGabungan): string {
        $text = trim((string) $raw);
        if ($text === '') return '';
        if (preg_match('/^\s*(?:NP|NK)\s*:/i', $text)) {
            $parts = $splitDeskripsiGabungan($text);
            return $parts[strtolower($prefix)] ?? '';
        }
        return trim((string) preg_replace('/^(?:' . preg_quote($prefix, '/') . '\s*:\s*)+/i', '', $text));
    };

    $formatAngkaNilai = static function ($val): string {
        if ($val === null || $val === '' || !is_numeric($val)) {
            return '';
        }
        return rtrim(rtrim(number_format((float) $val, 2, '.', ''), '0'), '.');
    };

    $untaggedLegacyCount = 0;
    $hasUnscopedGuruTable = false;

    // Jika controller kelak sudah mengirim $guru_by_mapel_norm, lewati seluruh query langsung di view
    if (isset($guru_by_mapel_norm) && is_array($guru_by_mapel_norm)) {
        $guruByMapelNorm = $guru_by_mapel_norm;
    } else {
        $tblMapel = \Illuminate\Support\Facades\Schema::hasTable('mata_pelajaran')
            ? 'mata_pelajaran'
            : (\Illuminate\Support\Facades\Schema::hasTable('mata_pelajarans') ? 'mata_pelajarans' : null);

        $daftarMapelLookup = $tblMapel
            ? \Illuminate\Support\Facades\DB::table($tblMapel)->get()->keyBy('id')
            : collect();

        $mapelByNameLookup = $daftarMapelLookup->keyBy(static fn ($m) => mb_strtolower(trim((string) $m->nama_mapel)));

        $tblJadwal = \Illuminate\Support\Facades\Schema::hasTable('jadwal')
            ? 'jadwal'
            : (\Illuminate\Support\Facades\Schema::hasTable('jadwals') ? 'jadwals' : null);

        $hasJadwalTaCol = $tblJadwal && \Illuminate\Support\Facades\Schema::hasColumn($tblJadwal, 'tahun_ajaran_id');
        if ($tblJadwal) {
            $qJadwalLookup = \Illuminate\Support\Facades\DB::table($tblJadwal);
            if ($taTerpilihId > 0 && $hasJadwalTaCol) {
                $qJadwalLookup->where('tahun_ajaran_id', $taTerpilihId);
            }
            $jadwalMapelLookup = $qJadwalLookup->get()->keyBy('id');
        } else {
            $jadwalMapelLookup = collect();
        }

        $validJadwalIdsTerpilih = $jadwalMapelLookup->keys()->map(static fn ($id) => (int) $id)->toArray();
        $guruLookup = \App\Models\User::where('role', 'guru')->get(['id', 'name'])->keyBy('id');

        // Allowlist eksplisit (tanpa scan information_schema & mengecualikan tabel rapor 'nilai' maupun 'nilais')
        $excludedGuruTables  = ['nilai', 'nilais', 'nilai_rapor', 'nilai_rapors', 'rapor', 'rapors'];
        $candidateGuruTables = array_values(array_diff(
            ['penilaian_k13', 'penilaians', 'nilai_k13', 'nilai_gurus', 'nilai_siswas', 'nilai_mapels'],
            $excludedGuruTables
        ));

        $siswaUserId  = is_numeric($siswa->id ?? null) ? (int) $siswa->id : 0;
        $siswaTableId = (!empty($siswa->siswa_id) && is_numeric($siswa->siswa_id)) ? (int) $siswa->siswa_id : 0;
        $nisnStr      = trim((string) ($siswa->nisn ?? $siswa->username ?? ''));
        $nisStr       = trim((string) ($siswa->nis ?? ''));

        $guruSiswaRecords = collect();

        foreach ($candidateGuruTables as $tblIndex => $tblGuru) {
            if (!\Illuminate\Support\Facades\Schema::hasTable($tblGuru)) {
                continue;
            }

            $rawCols = \Illuminate\Support\Facades\Schema::getColumnListing($tblGuru);
            $colMap  = [];
            foreach ($rawCols as $rc) {
                $colMap[strtolower($rc)] = $rc;
            }
            $col = static fn (string $name): ?string => $colMap[strtolower($name)] ?? null;

            $applyIdFilter = static function ($q) use ($col, $siswaUserId, $siswaTableId): bool {
                $cUser    = $col('user_id');
                $cSiswa   = $col('siswa_id');
                $cMurid   = $col('murid_id');
                $cStudent = $col('student_id');

                if ($cUser && $cSiswa && $siswaUserId > 0) {
                    $targetSiswaId = $siswaTableId > 0 ? $siswaTableId : $siswaUserId;
                    $q->where(static function ($sub) use ($cUser, $cSiswa, $siswaUserId, $targetSiswaId) {
                        $sub->where($cUser, $siswaUserId)
                            ->orWhere(static function ($sub2) use ($cUser, $cSiswa, $targetSiswaId) {
                                $sub2->whereNull($cUser)->where($cSiswa, $targetSiswaId);
                            });
                    });
                    return true;
                }
                if ($cUser && $siswaUserId > 0) {
                    $q->where($cUser, $siswaUserId);
                    return true;
                }
                if ($cSiswa) {
                    $targetSiswaId = $siswaTableId > 0 ? $siswaTableId : $siswaUserId;
                    if ($targetSiswaId > 0) {
                        $q->where($cSiswa, $targetSiswaId);
                        return true;
                    }
                }
                if ($cMurid && $siswaUserId > 0) {
                    $q->where($cMurid, $siswaTableId > 0 ? $siswaTableId : $siswaUserId);
                    return true;
                }
                if ($cStudent && $siswaUserId > 0) {
                    $q->where($cStudent, $siswaTableId > 0 ? $siswaTableId : $siswaUserId);
                    return true;
                }
                return false;
            };

            $baseQuery = \Illuminate\Support\Facades\DB::table($tblGuru);

            if ($taTerpilihId > 0 && $col('tahun_ajaran_id')) {
                $cTa = $col('tahun_ajaran_id');
                if ($isPeriodeAktif) {
                    $legacyQ = \Illuminate\Support\Facades\DB::table($tblGuru)->whereNull($cTa);
                    if ($applyIdFilter($legacyQ)) {
                        $untaggedLegacyCount += (int) $legacyQ->count();
                    }
                }
                $baseQuery->where($cTa, $taTerpilihId);
            } elseif ($col('jadwal_id') && $hasJadwalTaCol) {
                if (empty($validJadwalIdsTerpilih)) {
                    continue;
                }
                $baseQuery->whereIn($col('jadwal_id'), $validJadwalIdsTerpilih);
            } elseif (!$isPeriodeAktif) {
                // Jangan pernah menarik tabel tanpa kolom periode ke tampilan arsip
                continue;
            } else {
                $hasUnscopedGuruTable = true;
            }

            // Tier 1: cocokkan ID langsung di SQL (tanpa full-table scan dan tanpa pencocokan nama longgar)
            $qTier1 = clone $baseQuery;
            $rowsTbl = $applyIdFilter($qTier1) ? $qTier1->get() : collect();

            // Tier 2: fallback NISN / NIS unik bila Tier 1 kosong
            if ($rowsTbl->isEmpty() && ($nisnStr !== '' || $nisStr !== '')) {
                $cNisn = $col('nisn');
                $cNis  = $col('nis');
                if (($cNisn && $nisnStr !== '') || ($cNis && $nisStr !== '')) {
                    $qTier2 = clone $baseQuery;
                    $qTier2->where(static function ($sub) use ($cNisn, $cNis, $nisnStr, $nisStr) {
                        if ($cNisn && $nisnStr !== '') {
                            $sub->orWhere($cNisn, $nisnStr);
                        }
                        if ($cNis && $nisStr !== '') {
                            $sub->orWhere($cNis, $nisStr);
                        }
                    });
                    $rowsTbl = $qTier2->get();
                }
            }

            foreach ($rowsTbl as $r) {
                $tsRaw = $r->updated_at ?? ($r->created_at ?? null);
                $ts = $tsRaw ? strtotime((string) $tsRaw) : false;
                $guruSiswaRecords->push([
                    'row'      => $r,
                    'ts'       => $ts !== false ? (int) $ts : 0,
                    'priority' => $tblIndex,
                    'id'       => (int) ($r->id ?? 0),
                ]);
            }
        }

        // Prioritaskan record paling baru lintas tabel (timestamp -> prioritas tabel -> id)
        $guruSiswaRecords = $guruSiswaRecords->sort(static function ($a, $b) {
            if ($a['ts'] !== $b['ts']) {
                return $b['ts'] <=> $a['ts'];
            }
            if ($a['priority'] !== $b['priority']) {
                return $a['priority'] <=> $b['priority'];
            }
            return $b['id'] <=> $a['id'];
        })->values();

        $extractNilaiGuru = static function ($rec, array $preferredCols = []): ?float {
            $cols = array_merge($preferredCols, ['nilai_akhir', 'na', 'nilai', 'rata_rata', 'nilai_rapor', 'skor', 'nilai_kd']);
            foreach ($cols as $c) {
                if (isset($rec->$c) && $rec->$c !== '' && is_numeric($rec->$c)) {
                    return round((float) $rec->$c, 2);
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

        $guruByMapelNorm = [];
        foreach ($guruSiswaRecords as $entry) {
            $rec = $entry['row'];
            $jdw = !empty($rec->jadwal_id) ? $jadwalMapelLookup->get((int) $rec->jadwal_id) : null;
            $mId = $rec->mapel_id ?? ($rec->mata_pelajaran_id ?? ($jdw->mapel_id ?? null));
            $mpl = $mId ? $daftarMapelLookup->get((int) $mId) : null;
            $namaMpl = $mpl->nama_mapel ?? ($rec->mata_pelajaran ?? ($rec->nama_mapel ?? ($jdw->mata_pelajaran ?? null)));
            if (!$namaMpl) {
                continue;
            }

            $norm = mb_strtolower(trim((string) $namaMpl));
            if (!$mpl) {
                $mpl = $mapelByNameLookup->get($norm);
            }

            $gId  = $rec->guru_id ?? ($jdw->guru_id ?? null);
            $gObj = $gId ? $guruLookup->get((int) $gId) : null;

            if (!isset($guruByMapelNorm[$norm])) {
                $guruByMapelNorm[$norm] = [
                    'nama_mapel' => $namaMpl,
                    'kkm'        => $mpl->kkm ?? 75,
                    'nama_guru'  => $gObj->name ?? ($rec->nama_guru ?? ''),
                    'np'         => null,
                    'nk'         => null,
                    'desk_np'    => '',
                    'desk_nk'    => '',
                ];
            } elseif ($guruByMapelNorm[$norm]['nama_guru'] === '' && $gObj) {
                $guruByMapelNorm[$norm]['nama_guru'] = $gObj->name;
            }

            // Hanya lompati fallback jenis/nilai_akhir bila kolom NP/NK benar-benar berisi nilai/deskripsi
            $hasDirectCols = isset($rec->np) || isset($rec->nilai_pengetahuan) || isset($rec->nk) || isset($rec->nilai_keterampilan);
            if ($hasDirectCols) {
                $npD = $extractNilaiGuru($rec, ['np', 'nilai_pengetahuan', 'nilai_p']);
                $nkD = $extractNilaiGuru($rec, ['nk', 'nilai_keterampilan', 'nilai_k']);
                $dNp = $cleanSingleDesk($rec->deskripsi_np ?? ($rec->deskripsi ?? ''), 'NP');
                $dNk = $cleanSingleDesk($rec->deskripsi_nk ?? '', 'NK');

                if ($npD !== null || $nkD !== null || $dNp !== '' || $dNk !== '') {
                    if ($npD !== null && $guruByMapelNorm[$norm]['np'] === null) $guruByMapelNorm[$norm]['np'] = $npD;
                    if ($nkD !== null && $guruByMapelNorm[$norm]['nk'] === null) $guruByMapelNorm[$norm]['nk'] = $nkD;
                    if ($dNp !== '' && $guruByMapelNorm[$norm]['desk_np'] === '') $guruByMapelNorm[$norm]['desk_np'] = $dNp;
                    if ($dNk !== '' && $guruByMapelNorm[$norm]['desk_nk'] === '') $guruByMapelNorm[$norm]['desk_nk'] = $dNk;
                    continue;
                }
            }

            $jenisRaw = mb_strtolower(trim((string) ($rec->jenis ?? ($rec->aspek ?? ($rec->kategori ?? '')))));
            $val      = $extractNilaiGuru($rec);
            $deskRaw  = trim((string) ($rec->deskripsi ?? ($rec->catatan ?? ($rec->keterangan ?? ''))));

            $isP = str_contains($jenisRaw, 'pengetahuan') || $jenisRaw === 'np' || str_contains($jenisRaw, 'ki3') || str_contains($jenisRaw, 'ki-3');
            $isK = str_contains($jenisRaw, 'keterampilan') || $jenisRaw === 'nk' || str_contains($jenisRaw, 'ki4') || str_contains($jenisRaw, 'ki-4');

            if (!$isP && !$isK && !empty($rec->kode_kd)) {
                $kodeKdStr = trim((string) $rec->kode_kd);
                if (str_starts_with($kodeKdStr, '3')) $isP = true;
                elseif (str_starts_with($kodeKdStr, '4')) $isK = true;
            }

            if ($isP) {
                if ($val !== null && $guruByMapelNorm[$norm]['np'] === null) $guruByMapelNorm[$norm]['np'] = $val;
                if ($deskRaw !== '' && $guruByMapelNorm[$norm]['desk_np'] === '') $guruByMapelNorm[$norm]['desk_np'] = $cleanSingleDesk($deskRaw, 'NP');
            } elseif ($isK) {
                if ($val !== null && $guruByMapelNorm[$norm]['nk'] === null) $guruByMapelNorm[$norm]['nk'] = $val;
                if ($deskRaw !== '' && $guruByMapelNorm[$norm]['desk_nk'] === '') $guruByMapelNorm[$norm]['desk_nk'] = $cleanSingleDesk($deskRaw, 'NK');
            } elseif ($val !== null && $guruByMapelNorm[$norm]['np'] === null) {
                $guruByMapelNorm[$norm]['np'] = $val;
                if ($deskRaw !== '' && $guruByMapelNorm[$norm]['desk_np'] === '') $guruByMapelNorm[$norm]['desk_np'] = $cleanSingleDesk($deskRaw, 'NP');
            }
        }
    }

    // Gabungkan & deduplikasi daftar mapel berdasarkan nama normalisasi
    $allMapelByNorm = [];
    foreach (collect($mapels ?? []) as $m) {
        $norm = mb_strtolower(trim((string) $m->nama_mapel));
        if ($norm === '' || isset($allMapelByNorm[$norm])) {
            continue;
        }
        $allMapelByNorm[$norm] = $m;
    }
    foreach ($guruByMapelNorm as $normKey => $gInfo) {
        if (!isset($allMapelByNorm[$normKey])) {
            $allMapelByNorm[$normKey] = (object) [
                'id'         => 'guru_' . md5($normKey),
                'nama_mapel' => $gInfo['nama_mapel'],
                'kkm'        => $gInfo['kkm'],
            ];
        }
    }

    $nilaiSiswaCol = collect($nilai_siswa ?? []);
    $nilaiSiswaNorm = $nilaiSiswaCol->keyBy(static function ($item, $key) {
        return mb_strtolower(trim((string) ($item->mata_pelajaran ?? $key)));
    });

    $oldMapelAll = old('mapel');
    $preparedRows = [];
    $rowCounter = 0;

    foreach ($allMapelByNorm as $norm => $mapel) {
        $nilaiMapel = $nilaiSiswaCol->get($mapel->nama_mapel) ?? $nilaiSiswaNorm->get($norm);
        $kkm        = (float) ($mapel->kkm ?? 75);
        $gData      = $guruByMapelNorm[$norm] ?? null;

        $guruNpStr = ($gData && $gData['np'] !== null) ? $formatAngkaNilai($gData['np']) : '';
        $guruNkStr = ($gData && $gData['nk'] !== null) ? $formatAngkaNilai($gData['nk']) : '';

        // Prioritaskan nilai admin bila valid numerik (termasuk nilai 0 asli), selain itu pakai nilai guru
        $rawNp = ($nilaiMapel && isset($nilaiMapel->np) && $nilaiMapel->np !== '' && is_numeric($nilaiMapel->np))
            ? $nilaiMapel->np
            : (($nilaiMapel && isset($nilaiMapel->nilai_pengetahuan) && $nilaiMapel->nilai_pengetahuan !== '' && is_numeric($nilaiMapel->nilai_pengetahuan))
                ? $nilaiMapel->nilai_pengetahuan
                : (($nilaiMapel && isset($nilaiMapel->nilai_tugas) && $nilaiMapel->nilai_tugas !== '' && is_numeric($nilaiMapel->nilai_tugas))
                    ? $nilaiMapel->nilai_tugas
                    : ($gData['np'] ?? null)));

        $rawNk = ($nilaiMapel && isset($nilaiMapel->nk) && $nilaiMapel->nk !== '' && is_numeric($nilaiMapel->nk))
            ? $nilaiMapel->nk
            : (($nilaiMapel && isset($nilaiMapel->nilai_keterampilan) && $nilaiMapel->nilai_keterampilan !== '' && is_numeric($nilaiMapel->nilai_keterampilan))
                ? $nilaiMapel->nilai_keterampilan
                : (($nilaiMapel && isset($nilaiMapel->nilai_uts) && $nilaiMapel->nilai_uts !== '' && is_numeric($nilaiMapel->nilai_uts))
                    ? $nilaiMapel->nilai_uts
                    : ($gData['nk'] ?? null)));

        $valNp = $formatAngkaNilai($rawNp);
        $valNk = $formatAngkaNilai($rawNk);

        $splitCombined = $splitDeskripsiGabungan($nilaiMapel->deskripsi ?? '');
        $deskNpAwal = $cleanSingleDesk($nilaiMapel->deskripsi_np ?? '', 'NP');
        if ($deskNpAwal === '') {
            $deskNpAwal = $splitCombined['np'] !== '' ? $splitCombined['np'] : ($gData['desk_np'] ?? '');
        }
        $deskNkAwal = $cleanSingleDesk($nilaiMapel->deskripsi_nk ?? '', 'NK');
        if ($deskNkAwal === '') {
            $deskNkAwal = $splitCombined['nk'] !== '' ? $splitCombined['nk'] : ($gData['desk_nk'] ?? '');
        }

        // Hindari karakter bracket [ ] yang merusak struktur $_POST PHP
        $formKey = trim((string) preg_replace('/[\[\]]/', '', (string) $mapel->nama_mapel));
        if ($formKey === '') {
            $formKey = 'mapel_' . ($rowCounter + 1);
        }

        // Pulihkan input manual bila validasi server sebelumnya gagal
        if (is_array($oldMapelAll) && isset($oldMapelAll[$formKey]) && is_array($oldMapelAll[$formKey])) {
            $oldRow = $oldMapelAll[$formKey];
            if (array_key_exists('np', $oldRow)) {
                $valNp = $oldRow['np'] === null ? '' : trim((string) $oldRow['np']);
            }
            if (array_key_exists('nk', $oldRow)) {
                $valNk = $oldRow['nk'] === null ? '' : trim((string) $oldRow['nk']);
            }
            if (array_key_exists('deskripsi_np', $oldRow)) {
                $deskNpAwal = $oldRow['deskripsi_np'] === null ? '' : trim((string) $oldRow['deskripsi_np']);
            }
            if (array_key_exists('deskripsi_nk', $oldRow)) {
                $deskNkAwal = $oldRow['deskripsi_nk'] === null ? '' : trim((string) $oldRow['deskripsi_nk']);
            }
        }

        $rowCounter++;
        $preparedRows[] = [
            'key'        => 'row_' . $rowCounter . '_' . md5($norm),
            'id'         => $mapel->id,
            'formKey'    => $formKey,
            'nama_mapel' => $mapel->nama_mapel,
            'kkm'        => $kkm,
            'np'         => $valNp,
            'nk'         => $valNk,
            'guruNp'     => $guruNpStr,
            'guruNk'     => $guruNkStr,
            'guruDeskNp' => $gData['desk_np'] ?? '',
            'guruDeskNk' => $gData['desk_nk'] ?? '',
            'namaGuru'   => $gData['nama_guru'] ?? '',
            'deskNp'     => $deskNpAwal,
            'deskNk'     => $deskNkAwal,
            'tersinkron' => ($gData !== null && ($guruNpStr !== '' || $guruNkStr !== '')),
        ];
    }

    $kelasTampil = $kelas_historis ?? ($siswa->kelas ?? '-');
    $labelKelasSaatIni = (!$isPeriodeAktif && !isset($kelas_historis));

    $inisialSiswa = collect(explode(' ', trim((string) $siswa->name)))
        ->filter()
        ->take(2)
        ->map(static fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
        ->implode('') ?: 'S';

    $cetakParams = array_filter([
        'siswa_id'        => $siswa->id,
        'tahun_ajaran_id' => $taTerpilihId > 0 ? $taTerpilihId : null,
    ], static fn ($v) => $v !== null);

    $kembaliUrl = route('admin.rapor.index', $taTerpilihId > 0 ? ['tahun_ajaran_id' => $taTerpilihId] : []);
@endphp

<div class="max-w-7xl mx-auto space-y-5"
     x-data="{
        rows: @js($preparedRows),
        isPeriodeAktif: @js($isPeriodeAktif),
        unlockArsip: false,
        submitting: false,
        get canEdit() {
            return this.isPeriodeAktif || this.unlockArsip;
        },
        parseScore(val) {
            if (val === null || val === undefined) return null;
            const s = String(val).trim();
            if (s === '') return null;
            const n = Number(s);
            return Number.isFinite(n) ? n : null;
        },
        clampScore(row, field) {
            const n = this.parseScore(row[field]);
            if (n === null) {
                if (String(row[field] ?? '').trim() === '') row[field] = '';
                return;
            }
            if (n > 100) row[field] = 100;
            else if (n < 0) row[field] = 0;
        },
        calcNa(row) {
            const p = this.parseScore(row.np);
            const k = this.parseScore(row.nk);
            if (p !== null && k !== null) return Math.round(((p + k) / 2) * 100) / 100;
            if (p !== null) return p;
            if (k !== null) return k;
            return '';
        },
        calcPred(val, kkm = 75) {
            const n = this.parseScore(val);
            if (n === null) return '-';
            const k = this.parseScore(kkm) ?? 75;
            if (n < k) return 'D';
            const span = Math.max(100 - k, 0);
            if (span === 0) return 'A';
            const interval = span / 3;
            if (n >= k + (2 * interval)) return 'A';
            if (n >= k + interval) return 'B';
            return 'C';
        },
        predBadgeClass(pred) {
            if (pred === 'A') return 'bg-emerald-50 text-emerald-700 border-emerald-200';
            if (pred === 'B') return 'bg-blue-50 text-blue-700 border-blue-200';
            if (pred === 'C') return 'bg-amber-50 text-amber-700 border-amber-200';
            if (pred === 'D') return 'bg-rose-50 text-rose-700 border-rose-200';
            return 'bg-slate-50 text-slate-400 border-slate-200';
        },
        stripDeskPrefix(txt, prefix) {
            return String(txt ?? '').trim().replace(new RegExp(`^(?:${prefix}\\s*:\\s*)+`, 'i'), '').trim();
        },
        buildCombinedDesk(row) {
            const np = this.stripDeskPrefix(row.deskNp, 'NP');
            const nk = this.stripDeskPrefix(row.deskNk, 'NK');
            return [np ? `NP: ${np}` : '', nk ? `NK: ${nk}` : ''].filter(Boolean).join(' | ');
        },
        get avgNp() {
            const vals = this.rows.map(r => this.parseScore(r.np)).filter(v => v !== null);
            return vals.length ? (Math.round((vals.reduce((a, b) => a + b, 0) / vals.length) * 100) / 100) : '-';
        },
        get avgNk() {
            const vals = this.rows.map(r => this.parseScore(r.nk)).filter(v => v !== null);
            return vals.length ? (Math.round((vals.reduce((a, b) => a + b, 0) / vals.length) * 100) / 100) : '-';
        },
        get avgNa() {
            const vals = this.rows.map(r => this.parseScore(this.calcNa(r))).filter(v => v !== null);
            return vals.length ? (Math.round((vals.reduce((a, b) => a + b, 0) / vals.length) * 100) / 100) : '-';
        },
        get totalTuntas() {
            return this.rows.filter(r => {
                const na = this.parseScore(this.calcNa(r));
                const k = this.parseScore(r.kkm) ?? 75;
                return na !== null && na >= k;
            }).length;
        },
        muatUlangNilaiGuru() {
            if (!this.canEdit) return;
            const adaPerubahanManual = this.rows.some(r =>
                (r.guruNp !== '' && String(r.np ?? '').trim() !== String(r.guruNp)) ||
                (r.guruNk !== '' && String(r.nk ?? '').trim() !== String(r.guruNk)) ||
                (r.guruDeskNp !== '' && this.stripDeskPrefix(r.deskNp, 'NP') !== String(r.guruDeskNp).trim()) ||
                (r.guruDeskNk !== '' && this.stripDeskPrefix(r.deskNk, 'NK') !== String(r.guruDeskNk).trim())
            );
            if (adaPerubahanManual && !confirm('Menarik ulang nilai guru akan menimpa perubahan manual yang sudah diisi. Lanjutkan?')) {
                return;
            }
            this.rows.forEach(r => {
                if (r.guruNp !== '') r.np = r.guruNp;
                if (r.guruNk !== '') r.nk = r.guruNk;
                if (r.guruDeskNp !== '') r.deskNp = r.guruDeskNp;
                if (r.guruDeskNk !== '') r.deskNk = r.guruDeskNk;
            });
        },
        isiDeskripsiOtomatis() {
            if (!this.canEdit) return;
            const labelPred = (p) => ({
                'A': 'sangat baik',
                'B': 'baik',
                'C': 'cukup baik',
                'D': 'perlu bimbingan lebih lanjut'
            }[p] || 'baik');

            this.rows.forEach(r => {
                if (this.parseScore(r.np) !== null && String(r.deskNp ?? '').trim() === '') {
                    const p = this.calcPred(r.np, r.kkm);
                    r.deskNp = `Menunjukkan penguasaan materi ${r.nama_mapel} dengan ${labelPred(p)}.`;
                }
                if (this.parseScore(r.nk) !== null && String(r.deskNk ?? '').trim() === '') {
                    const p = this.calcPred(r.nk, r.kkm);
                    r.deskNk = `Terampil dalam menerapkan praktik ${r.nama_mapel} dengan ${labelPred(p)}.`;
                }
            });
        }
     }">

    <!-- HEADER HALAMAN & TOMBOL NAVIGASI -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-2xl lg:text-3xl font-black text-slate-800 tracking-tight">Input Nilai Rapor (NP &amp; NK)</h1>
                @if($taTerpilihObj)
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-black border {{ $isPeriodeAktif ? 'bg-blue-50 text-blue-700 border-blue-200' : 'bg-amber-50 text-amber-700 border-amber-200' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $isPeriodeAktif ? 'bg-blue-600' : 'bg-amber-500' }}"></span>
                        TA {{ $taTerpilihObj->nama_tahun }} • Smt {{ $taTerpilihObj->semester }}{{ $isPeriodeAktif ? ' (Aktif)' : ' (Arsip)' }}
                    </span>
                @endif
            </div>
            <p class="text-slate-500 text-sm mt-1">Nilai dari guru otomatis dimuat. Admin dapat meninjau, melengkapi, lalu menyimpan ke e-Rapor.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('admin.rapor.cetak', $cetakParams) }}" target="_blank"
               class="px-4 py-2.5 bg-slate-800 hover:bg-slate-900 text-white font-bold rounded-xl text-xs shadow-sm transition-colors inline-flex items-center gap-2">
                <i class="fas fa-print text-amber-400"></i>
                <span>Pratinjau Cetak</span>
            </a>
            <a href="{{ $kembaliUrl }}"
               class="px-4 py-2.5 bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 font-bold rounded-xl text-xs shadow-2xs transition-colors inline-flex items-center gap-2">
                <i class="fas fa-arrow-left"></i>
                <span>Kembali</span>
            </a>
        </div>
    </div>

    <!-- ALERT NOTIFIKASI -->
    @if(session('success'))
        <div class="bg-emerald-50 text-emerald-700 px-5 py-4 rounded-2xl font-bold text-xs sm:text-sm border border-emerald-200 flex items-center justify-between gap-3 shadow-2xs">
            <div class="flex items-center gap-3">
                <i class="fas fa-check-circle text-lg text-emerald-600 shrink-0"></i>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 cursor-pointer"><i class="fas fa-times"></i></button>
        </div>
    @endif
    @if(session('error'))
        <div class="bg-rose-50 text-rose-700 px-5 py-4 rounded-2xl font-bold text-xs sm:text-sm border border-rose-200 flex items-center justify-between gap-3 shadow-2xs">
            <div class="flex items-center gap-3">
                <i class="fas fa-exclamation-triangle text-lg text-rose-600 shrink-0"></i>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-400 hover:text-rose-700 cursor-pointer"><i class="fas fa-times"></i></button>
        </div>
    @endif
    @if($errors->any())
        <div class="bg-rose-50 text-rose-700 px-5 py-4 rounded-2xl font-bold border border-rose-200 shadow-2xs">
            <ul class="list-disc pl-5 text-xs sm:text-sm space-y-1">
                @foreach($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul>
        </div>
    @endif

    @if($untaggedLegacyCount > 0)
        <div class="bg-amber-50 text-amber-800 px-5 py-3.5 rounded-2xl font-semibold text-xs border border-amber-200 flex items-center gap-3">
            <i class="fas fa-database text-amber-600 text-base shrink-0"></i>
            <span>Ditemukan <strong>{{ $untaggedLegacyCount }}</strong> baris nilai guru tanpa <code>tahun_ajaran_id</code> yang tidak ikut dimuat demi akurasi periode. Jalankan migrasi/backfill <code>tahun_ajaran_id</code> bila data tersebut milik periode ini.</span>
        </div>
    @endif

    @if($hasUnscopedGuruTable)
        <div class="bg-slate-50 text-slate-600 px-5 py-3 rounded-2xl font-medium text-xs border border-slate-200 flex items-center gap-2.5">
            <i class="fas fa-info-circle text-slate-400 shrink-0"></i>
            <span>Sebagian tabel penilaian guru belum memiliki kolom <code>tahun_ajaran_id</code> maupun relasi <code>jadwal_id</code>; pastikan nilai sudah sesuai dengan periode aktif.</span>
        </div>
    @endif

    @if(!$isPeriodeAktif && $taTerpilihObj)
        <div class="bg-amber-50 text-amber-900 px-5 py-4 rounded-2xl text-xs sm:text-sm border border-amber-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs">
            <div class="flex items-start sm:items-center gap-3 font-bold">
                <i class="fas fa-lock text-amber-600 text-lg shrink-0 mt-0.5 sm:mt-0"></i>
                <span>Mode Arsip Terkunci — <strong>TA {{ $taTerpilihObj->nama_tahun }} ({{ $taTerpilihObj->semester }})</strong>. Input dinonaktifkan agar riwayat rapor tidak berubah tanpa sengaja.</span>
            </div>
            <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-white border border-amber-300 text-xs font-extrabold text-amber-800 cursor-pointer shrink-0 select-none">
                <input type="checkbox" x-model="unlockArsip" class="rounded border-amber-400 text-amber-600 focus:ring-amber-500">
                <span>Buka Koreksi Arsip</span>
            </label>
        </div>
    @endif

    <!-- KARTU IDENTITAS SISWA & RINGKASAN NILAI REAL-TIME -->
    <div class="bg-white rounded-3xl p-5 lg:p-6 border border-slate-200/80 shadow-sm flex flex-col xl:flex-row xl:items-center justify-between gap-5">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-blue-600 to-indigo-700 text-white flex items-center justify-center text-lg font-black shadow-md shadow-blue-600/20 shrink-0">
                {{ $inisialSiswa }}
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-lg font-black text-slate-800">{{ $siswa->name }}</h2>
                    <span class="px-2.5 py-0.5 rounded-lg bg-blue-50 text-blue-700 border border-blue-200/80 text-[11px] font-black">
                        Kelas {{ $kelasTampil }}{{ $labelKelasSaatIni ? ' (saat ini)' : '' }}
                    </span>
                </div>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 mt-1 text-xs font-semibold text-slate-500">
                    <span><i class="fas fa-id-card text-slate-400 mr-1"></i> NISN: <strong class="font-mono text-slate-700">{{ $siswa->username }}</strong></span>
                    <span><i class="fas fa-book text-slate-400 mr-1"></i> Total Mapel: <strong class="text-slate-700">{{ count($preparedRows) }}</strong></span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 shrink-0">
            <div class="px-4 py-2.5 rounded-2xl bg-indigo-50/70 border border-indigo-100 text-center min-w-[105px]">
                <p class="text-[10px] font-black uppercase tracking-wider text-indigo-600">Rata-Rata NP</p>
                <p class="text-xl font-black text-indigo-900 mt-0.5" x-text="avgNp">-</p>
            </div>
            <div class="px-4 py-2.5 rounded-2xl bg-emerald-50/70 border border-emerald-100 text-center min-w-[105px]">
                <p class="text-[10px] font-black uppercase tracking-wider text-emerald-600">Rata-Rata NK</p>
                <p class="text-xl font-black text-emerald-900 mt-0.5" x-text="avgNk">-</p>
            </div>
            <div class="px-4 py-2.5 rounded-2xl bg-amber-50/80 border border-amber-200/80 text-center min-w-[105px]">
                <p class="text-[10px] font-black uppercase tracking-wider text-amber-700">Rata-Rata NA</p>
                <p class="text-xl font-black text-slate-900 mt-0.5" x-text="avgNa">-</p>
            </div>
            <div class="px-4 py-2.5 rounded-2xl bg-slate-50 border border-slate-200/80 text-center min-w-[105px]">
                <p class="text-[10px] font-black uppercase tracking-wider text-slate-500">Tuntas KKM</p>
                <p class="text-xl font-black text-slate-800 mt-0.5">
                    <span x-text="totalTuntas">0</span><span class="text-xs font-bold text-slate-400">/{{ count($preparedRows) }}</span>
                </p>
            </div>
        </div>
    </div>

    <!-- BAR KETERANGAN & AKSI BANTU -->
    <div class="bg-white rounded-2xl px-5 py-3.5 border border-slate-200/80 shadow-2xs flex flex-wrap items-center justify-between gap-3 text-xs">
        <div class="flex flex-wrap items-center gap-2 font-bold text-slate-600">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-100">
                <span class="w-2 h-2 rounded-full bg-indigo-600"></span> <strong>NP</strong>: Nilai Pengetahuan
            </span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-100">
                <span class="w-2 h-2 rounded-full bg-emerald-600"></span> <strong>NK</strong>: Nilai Keterampilan
            </span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 border border-amber-200">
                <span class="w-2 h-2 rounded-full bg-amber-500"></span> <strong>NA</strong>: Nilai Akhir
            </span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="muatUlangNilaiGuru()" :disabled="!canEdit"
                    class="px-3.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border border-emerald-200/80 text-[11px] font-extrabold transition-colors inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                <i class="fas fa-sync-alt"></i>
                <span>Tarik Ulang Nilai Guru</span>
            </button>
            <button type="button" @click="isiDeskripsiOtomatis()" :disabled="!canEdit"
                    class="px-3.5 py-1.5 rounded-xl bg-blue-50 hover:bg-blue-600 text-blue-700 hover:text-white border border-blue-200/80 text-[11px] font-extrabold transition-colors inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                <i class="fas fa-magic"></i>
                <span>Isi Deskripsi Otomatis</span>
            </button>
        </div>
    </div>

    <!-- FORM TABEL INPUT NILAI NP & NK -->
    <form action="{{ route('admin.rapor.simpan', $siswa->id) }}" method="POST"
          @submit="if (!canEdit || submitting) { $event.preventDefault(); return; } submitting = true;">
        @csrf
        @if($taTerpilihId > 0)
            <input type="hidden" name="tahun_ajaran_id" value="{{ $taTerpilihId }}">
        @endif
        @if(!$isPeriodeAktif)
            <input type="hidden" name="izinkan_koreksi_arsip" :value="unlockArsip ? 1 : 0">
        @endif

        <div class="bg-white rounded-3xl shadow-sm border border-slate-200/80 overflow-hidden mb-8">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/90 border-b border-slate-200 text-[11px] text-slate-500 uppercase tracking-wider">
                            <th class="py-3.5 px-4 font-black text-center w-12">No</th>
                            <th class="py-3.5 px-4 font-black min-w-[220px]">Mata Pelajaran</th>
                            <th class="py-3.5 px-3 font-black text-center w-16">KKM</th>
                            <th class="py-3.5 px-3 font-black text-center w-28 text-indigo-700">NP (0–100)</th>
                            <th class="py-3.5 px-3 font-black text-center w-28 text-emerald-700">NK (0–100)</th>
                            <th class="py-3.5 px-3 font-black text-center w-28 text-amber-700">NA &amp; Status</th>
                            <th class="py-3.5 px-3 font-black text-center w-20">Predikat</th>
                            <th class="py-3.5 px-4 font-black min-w-[340px]">Deskripsi Capaian Kompetensi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        <template x-for="(row, index) in rows" :key="row.key">
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-3.5 px-4 text-center text-xs font-bold text-slate-400" x-text="index + 1"></td>

                                <td class="py-3.5 px-4">
                                    <p class="font-extrabold text-slate-800 text-sm leading-snug" x-text="row.nama_mapel"></p>
                                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                        <span x-show="row.tersinkron"
                                              class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200/70 text-[10px] font-bold">
                                            <i class="fas fa-check-circle text-[9px]"></i>
                                            <span x-text="row.namaGuru ? 'Guru: ' + row.namaGuru : 'Tersinkron Guru'"></span>
                                        </span>
                                        <span x-show="!row.tersinkron"
                                              class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 text-slate-500 text-[10px] font-semibold">
                                            Belum Diinput Guru
                                        </span>
                                    </div>
                                    <input type="hidden" :disabled="!canEdit" :name="`mapel[${row.formKey}][mapel_id]`" :value="row.id">
                                    <input type="hidden" :disabled="!canEdit" :name="`mapel[${row.formKey}][nama_mapel]`" :value="row.nama_mapel">
                                </td>

                                <td class="py-3.5 px-3 text-center">
                                    <span class="inline-block px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 font-extrabold text-xs" x-text="row.kkm"></span>
                                </td>

                                <!-- Input NP -->
                                <td class="py-3.5 px-3">
                                    <input type="number" step="0.01" min="0" max="100"
                                           :disabled="!canEdit"
                                           x-model="row.np"
                                           @input="clampScore(row, 'np')"
                                           :name="`mapel[${row.formKey}][np]`"
                                           placeholder="0 - 100"
                                           class="w-full h-10 border border-indigo-200 bg-indigo-50/40 rounded-xl px-2.5 text-center font-black text-sm text-indigo-800 placeholder:text-indigo-300 placeholder:font-semibold focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none transition-all disabled:opacity-60 disabled:bg-slate-100 disabled:cursor-not-allowed">
                                </td>

                                <!-- Input NK -->
                                <td class="py-3.5 px-3">
                                    <input type="number" step="0.01" min="0" max="100"
                                           :disabled="!canEdit"
                                           x-model="row.nk"
                                           @input="clampScore(row, 'nk')"
                                           :name="`mapel[${row.formKey}][nk]`"
                                           placeholder="0 - 100"
                                           class="w-full h-10 border border-emerald-200 bg-emerald-50/40 rounded-xl px-2.5 text-center font-black text-sm text-emerald-800 placeholder:text-emerald-300 placeholder:font-semibold focus:bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none transition-all disabled:opacity-60 disabled:bg-slate-100 disabled:cursor-not-allowed">
                                </td>

                                <!-- NA & Status (wajib dihitung ulang di server saat simpan) -->
                                <td class="py-3.5 px-3 text-center">
                                    <input type="hidden" :disabled="!canEdit" :name="`mapel[${row.formKey}][na]`" :value="calcNa(row)">
                                    <input type="hidden" :disabled="!canEdit" :name="`mapel[${row.formKey}][tugas]`" :value="parseScore(row.np) !== null ? parseScore(row.np) : ''">
                                    <input type="hidden" :disabled="!canEdit" :name="`mapel[${row.formKey}][uts]`" :value="parseScore(row.nk) !== null ? parseScore(row.nk) : ''">
                                    <input type="hidden" :disabled="!canEdit" :name="`mapel[${row.formKey}][uas]`" :value="calcNa(row) !== '' ? calcNa(row) : ''">

                                    <div class="flex flex-col items-center gap-1">
                                        <span class="inline-flex items-center justify-center min-w-[54px] h-8 px-2.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 font-black text-sm"
                                              x-text="calcNa(row) !== '' ? calcNa(row) : '-'">-</span>
                                        <span x-show="calcNa(row) !== ''"
                                              :class="(parseScore(calcNa(row)) ?? 0) >= (parseScore(row.kkm) ?? 75) ? 'text-emerald-600' : 'text-rose-600'"
                                              class="text-[10px] font-extrabold tracking-tight"
                                              x-text="(parseScore(calcNa(row)) ?? 0) >= (parseScore(row.kkm) ?? 75) ? 'Tuntas' : 'Remedial'"></span>
                                    </div>
                                </td>

                                <!-- Predikat berbasis KKM -->
                                <td class="py-3.5 px-3 text-center">
                                    <input type="hidden" :disabled="!canEdit" :name="`mapel[${row.formKey}][predikat]`" :value="calcPred(calcNa(row), row.kkm)">
                                    <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl border text-xs font-black"
                                          :class="predBadgeClass(calcPred(calcNa(row), row.kkm))"
                                          x-text="calcPred(calcNa(row), row.kkm)">-</span>
                                </td>

                                <!-- Deskripsi NP & NK -->
                                <td class="py-3.5 px-4">
                                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-2">
                                        <div class="relative">
                                            <span class="absolute left-2.5 top-1/2 -translate-y-1/2 px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-700 text-[9px] font-black">NP</span>
                                            <input type="text"
                                                   :disabled="!canEdit"
                                                   x-model="row.deskNp"
                                                   :name="`mapel[${row.formKey}][deskripsi_np]`"
                                                   placeholder="Catatan pengetahuan..."
                                                   class="w-full h-9 pl-10 pr-2.5 border border-slate-200 bg-slate-50/70 rounded-xl text-xs font-medium text-slate-700 focus:bg-white focus:border-indigo-400 outline-none transition-all disabled:opacity-60 disabled:bg-slate-100 disabled:cursor-not-allowed">
                                        </div>
                                        <div class="relative">
                                            <span class="absolute left-2.5 top-1/2 -translate-y-1/2 px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 text-[9px] font-black">NK</span>
                                            <input type="text"
                                                   :disabled="!canEdit"
                                                   x-model="row.deskNk"
                                                   :name="`mapel[${row.formKey}][deskripsi_nk]`"
                                                   placeholder="Catatan keterampilan..."
                                                   class="w-full h-9 pl-10 pr-2.5 border border-slate-200 bg-slate-50/70 rounded-xl text-xs font-medium text-slate-700 focus:bg-white focus:border-emerald-400 outline-none transition-all disabled:opacity-60 disabled:bg-slate-100 disabled:cursor-not-allowed">
                                        </div>
                                    </div>
                                    <input type="hidden"
                                           :disabled="!canEdit"
                                           :name="`mapel[${row.formKey}][deskripsi]`"
                                           :value="buildCombinedDesk(row)">
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="px-6 py-4 bg-slate-50/80 border-t border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <p class="text-xs font-semibold text-slate-500">
                    <i class="fas fa-info-circle text-blue-500 mr-1"></i>
                    Predikat mengikuti KKM per mapel (interval $(100 - \text{KKM}) / 3$): <strong>D</strong> (&lt;KKM, Remedial) • <strong>C</strong> • <strong>B</strong> • <strong>A</strong> (Tuntas). Nilai kosong dikirim tanpa dipaksa menjadi 0.
                </p>
                <button type="submit" :disabled="!canEdit || submitting"
                        class="px-7 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-sm shadow-lg shadow-blue-600/25 transition-all inline-flex items-center justify-center gap-2 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                    <i class="fas" :class="submitting ? 'fa-spinner fa-spin' : 'fa-save'"></i>
                    <span x-text="submitting ? 'Menyimpan...' : 'Simpan Nilai Rapor'">Simpan Nilai Rapor</span>
                </button>
            </div>
        </div>
    </form>
</div>
@endsection