<?php

namespace App\Providers;

use App\Models\TahunAjaran;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public const TA_CONTEXT_ATTR = '__ta_view_context';

    public function register(): void
    {
        //
    }

    /**
     * Panggil jika controller mengubah data tahun_ajaran lalu langsung render view tanpa redirect.
     */
    public static function forgetTaViewContext(): void
    {
        $request = request();
        if ($request) {
            $request->attributes->remove(self::TA_CONTEXT_ATTR);
        }
    }

    public function boot(): void
    {
        View::composer(['layouts.*', 'admin.*', 'guru.*', 'ortu.*'], function ($view) {
            $request = request();

            if ($request && $request->attributes->has(self::TA_CONTEXT_ATTR)) {
                $context = $request->attributes->get(self::TA_CONTEXT_ATTR);
            } else {
                $context = [
                    'has_table'          => false,
                    'daftar_ta'          => collect(),
                    'ta_aktif'           => null,
                    'ta_aktif_id'        => null,
                    'ta_terpilih'        => null,
                    'ta_terpilih_id'     => null,
                    'is_admin_route'     => false,
                    'is_arsip'           => false,
                    'is_mendatang'       => false,
                ];

                if (Schema::hasTable('tahun_ajaran')) {
                    $context['has_table'] = true;

                    $buildOrderKey = static function ($ta): string {
                        $nama = trim((string) ($ta->nama_tahun ?? ''));
                        if (preg_match('/(\d{4})\D+(\d{4})/', $nama, $m)) {
                            $tahunKey = $m[1] . $m[2];
                        } elseif (preg_match('/(\d{4})/', $nama, $m)) {
                            $tahunKey = $m[1] . '0000';
                        } else {
                            $tahunKey = '00000000';
                        }

                        $smt = mb_strtolower(trim((string) ($ta->semester ?? '')));
                        $smtRank = match (true) {
                            str_contains($smt, 'genap') || $smt === '2' => 2,
                            str_contains($smt, 'ganjil') || $smt === '1' => 1,
                            default => 0,
                        };

                        return sprintf('%s-%d-%010d', $tahunKey, $smtRank, (int) ($ta->id ?? 0));
                    };

                    $periodKey = static fn ($ta): string => $ta ? substr($buildOrderKey($ta), 0, 10) : '';

                    // Urut kronologis terbalik: terbaru di paling atas dropdown (tahan beda pemisah YYYY/YYYY vs YYYY-YYYY)
                    $daftarTa = TahunAjaran::all()
                        ->sort(static fn ($a, $b) => strcmp($buildOrderKey($b), $buildOrderKey($a)))
                        ->values();

                    // Tanpa query fallback tambahan ke TahunAjaran::aktif()
                    $taAktif = $daftarTa->first(static fn ($t) => (bool) $t->is_active)
                        ?? $daftarTa->first();

                    $isAdminRoute = (bool) ($request && $request->is('admin', 'admin/*'));
                    $hasSession = (bool) ($request && $request->hasSession());
                    $taTerpilih = $taAktif;

                    if ($isAdminRoute) {
                        $resolvedFromQuery = null;

                        // Query GET hanya berlaku untuk request ini — tidak menimpa session tab lain
                        if ($request->isMethod('GET') && $request->filled('tahun_ajaran_id') && is_numeric($request->query('tahun_ajaran_id'))) {
                            $resolvedFromQuery = $daftarTa->firstWhere('id', (int) $request->query('tahun_ajaran_id'));
                        }

                        if ($resolvedFromQuery) {
                            $taTerpilih = $resolvedFromQuery;
                        } elseif ($hasSession && $request->session()->has('admin_ta_id')) {
                            $fromSession = $daftarTa->firstWhere('id', (int) $request->session()->get('admin_ta_id'));
                            if ($fromSession) {
                                $taTerpilih = $fromSession;
                            } elseif ($taAktif) {
                                $request->session()->put('admin_ta_id', (int) $taAktif->id);
                                $taTerpilih = $taAktif;
                            } else {
                                $request->session()->forget('admin_ta_id');
                                $taTerpilih = null;
                            }
                        } elseif ($hasSession && $taAktif) {
                            $request->session()->put('admin_ta_id', (int) $taAktif->id);
                        }
                    }

                    $isBedaPeriode = (bool) (
                        $taAktif
                        && $taTerpilih
                        && ((int) $taTerpilih->id !== (int) $taAktif->id)
                    );
                    $isMendatang = (bool) (
                        $isBedaPeriode
                        && strcmp($periodKey($taTerpilih), $periodKey($taAktif)) > 0
                    );

                    $context['daftar_ta']      = $daftarTa;
                    $context['ta_aktif']       = $taAktif;
                    $context['ta_aktif_id']    = $taAktif ? (int) $taAktif->id : null;
                    $context['ta_terpilih']    = $taTerpilih;
                    $context['ta_terpilih_id'] = $taTerpilih ? (int) $taTerpilih->id : null;
                    $context['is_admin_route'] = $isAdminRoute;
                    $context['is_arsip']       = $isBedaPeriode;
                    $context['is_mendatang']   = $isMendatang;
                }

                if ($request) {
                    $request->attributes->set(self::TA_CONTEXT_ATTR, $context);
                }
            }

            if (!$context['has_table']) {
                return;
            }

            $existingData = $view->getData();

            if (!array_key_exists('ta_aktif', $existingData)) {
                $view->with('ta_aktif', $context['ta_aktif']);
            }
            if (!array_key_exists('taAktifId', $existingData)) {
                $view->with('taAktifId', $context['ta_aktif_id']);
            }

            $view->with('global_ta_aktif', $context['ta_aktif']);

            // Hindari kebocoran pilihan sesi arsip admin ke view non-admin
            if ($context['is_admin_route']) {
                if (!array_key_exists('ta_terpilih', $existingData)) {
                    $view->with('ta_terpilih', $context['ta_terpilih']);
                }
                if (!array_key_exists('taTerpilihId', $existingData)) {
                    $view->with('taTerpilihId', $context['ta_terpilih_id']);
                }

                $view->with('global_daftar_ta', $context['daftar_ta']);
                $view->with('global_ta_terpilih', $context['ta_terpilih']);
                $view->with('global_ta_terpilih_id', $context['ta_terpilih_id']);
                $view->with('global_is_arsip', $context['is_arsip']);
                $view->with('global_is_mendatang', $context['is_mendatang']);
            } else {
                $view->with('global_daftar_ta', collect());
                $view->with('global_ta_terpilih', $context['ta_aktif']);
                $view->with('global_ta_terpilih_id', $context['ta_aktif_id']);
                $view->with('global_is_arsip', false);
                $view->with('global_is_mendatang', false);
            }
        });
    }
}