<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class RaporController extends Controller
{
public function simpan(Request $request, $id)
{
    $siswa = \App\Models\User::findOrFail($id);
    $taAktif = \Illuminate\Support\Facades\Schema::hasTable('tahun_ajaran')
        ? \Illuminate\Support\Facades\DB::table('tahun_ajaran')->where('is_active', 1)->first()
        : null;

    $mapelInputs = $request->input('mapel', []);
    $columns = \Illuminate\Support\Facades\Schema::hasTable('nilai_rapor')
        ? \Illuminate\Support\Facades\Schema::getColumnListing('nilai_rapor')
        : [];

    foreach ($mapelInputs as $namaMapel => $data) {
        $np = isset($data['np']) && $data['np'] !== '' ? (float) $data['np'] : null;
        $nk = isset($data['nk']) && $data['nk'] !== '' ? (float) $data['nk'] : null;

        if ($np === null && $nk === null) {
            continue;
        }

        $na = ($np !== null && $nk !== null)
            ? round(($np + $nk) / 2, 1)
            : ($np ?? $nk);

        $predikat = $na >= 90 ? 'A' : ($na >= 80 ? 'B' : ($na >= 70 ? 'C' : 'D'));

        $deskNp = trim((string) ($data['deskripsi_np'] ?? ''));
        $deskNk = trim((string) ($data['deskripsi_nk'] ?? ''));
        $deskGabung = trim((string) ($data['deskripsi'] ?? ''));
        if ($deskGabung === '') {
            $parts = [];
            if ($deskNp !== '') $parts[] = 'NP: ' . $deskNp;
            if ($deskNk !== '') $parts[] = 'NK: ' . $deskNk;
            $deskGabung = implode(' | ', $parts);
        }

        $where = ['mata_pelajaran' => $namaMapel];
        if (in_array('user_id', $columns)) {
            $where['user_id'] = $siswa->id;
        } elseif (in_array('siswa_id', $columns)) {
            $where['siswa_id'] = $siswa->id;
        }

        $payload = [
            'nilai_tugas' => $np ?? 0,
            'nilai_uts'   => $nk ?? 0,
            'nilai_uas'   => $na ?? 0,
            'nilai_akhir' => $na ?? 0,
            'predikat'    => $predikat,
            'deskripsi'   => $deskGabung,
            'updated_at'  => now(),
        ];

        if (in_array('np', $columns)) $payload['np'] = $np;
        if (in_array('nk', $columns)) $payload['nk'] = $nk;
        if (in_array('nilai_pengetahuan', $columns)) $payload['nilai_pengetahuan'] = $np;
        if (in_array('nilai_keterampilan', $columns)) $payload['nilai_keterampilan'] = $nk;
        if (in_array('deskripsi_np', $columns)) $payload['deskripsi_np'] = $deskNp;
        if (in_array('deskripsi_nk', $columns)) $payload['deskripsi_nk'] = $deskNk;
        if ($taAktif && in_array('tahun_ajaran_id', $columns)) {
            $payload['tahun_ajaran_id'] = $taAktif->id;
        }

        $existing = \Illuminate\Support\Facades\DB::table('nilai_rapor')->where($where)->first();
        if ($existing) {
            \Illuminate\Support\Facades\DB::table('nilai_rapor')->where('id', $existing->id)->update($payload);
        } else {
            $payload['created_at'] = now();
            \Illuminate\Support\Facades\DB::table('nilai_rapor')->insert(array_merge($where, $payload));
        }
    }

    return redirect()->route('admin.rapor.index')
        ->with('success', 'Nilai e-Rapor (NP, NK, & NA) untuk ' . $siswa->name . ' berhasil disimpan!');
}
}