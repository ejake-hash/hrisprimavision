<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * UMP (Upah Minimum Provinsi) 2026 per province (§6.6). Global reference data, idempotent.
 * region_code = BPS 2-digit province code. Used as the BPJS Kesehatan wage floor (§6.2) and for
 * salary-below-UMK validation.
 *
 * Source (2026-07-04): SK Gubernur Nov 2025 as compiled by pajakku.com / Kompas.
 * ⚠️ Figures compiled from news aggregation — a few provinces show minor cross-source variance and
 * Aceh 2026 was pending at time of seeding (uses the 2025 figure). VERIFY EACH VALUE AGAINST THE
 * OFFICIAL SK GUBERNUR before production payroll. See docs/M2-Payroll-Compliance-Verification.md §6.
 */
class MinimumWageSeeder extends Seeder
{
    public function run(): void
    {
        $year = 2026;

        // [BPS province code, name, UMP 2026 rupiah]
        $ump = [
            ['11', 'Aceh', 3_685_615], // ⚠️ 2025 figure — 2026 pending at seed time
            ['12', 'Sumatera Utara', 3_228_949],
            ['13', 'Sumatera Barat', 3_182_955],
            ['14', 'Riau', 3_780_495],
            ['15', 'Jambi', 3_471_497],
            ['16', 'Sumatera Selatan', 3_942_963],
            ['17', 'Bengkulu', 2_827_250],
            ['18', 'Lampung', 3_047_734],
            ['19', 'Kepulauan Bangka Belitung', 4_035_000],
            ['21', 'Kepulauan Riau', 3_879_520],
            ['31', 'DKI Jakarta', 5_729_876],
            ['32', 'Jawa Barat', 2_317_601],
            ['33', 'Jawa Tengah', 2_327_386],
            ['34', 'DI Yogyakarta', 2_417_495],
            ['35', 'Jawa Timur', 2_446_880],
            ['36', 'Banten', 3_100_881],
            ['51', 'Bali', 3_207_459],
            ['52', 'Nusa Tenggara Barat', 2_673_861],
            ['53', 'Nusa Tenggara Timur', 2_455_898],
            ['61', 'Kalimantan Barat', 3_054_552],
            ['62', 'Kalimantan Tengah', 3_686_138],
            ['63', 'Kalimantan Selatan', 3_725_000],
            ['64', 'Kalimantan Timur', 3_762_431],
            ['65', 'Kalimantan Utara', 3_775_243],
            ['71', 'Sulawesi Utara', 4_002_630],
            ['72', 'Sulawesi Tengah', 3_179_565],
            ['73', 'Sulawesi Selatan', 3_921_088],
            ['74', 'Sulawesi Tenggara', 3_306_496],
            ['75', 'Gorontalo', 3_405_144],
            ['76', 'Sulawesi Barat', 3_315_934],
            ['81', 'Maluku', 3_334_490],
            ['82', 'Maluku Utara', 3_510_240],
            ['91', 'Papua', 4_436_283],
            ['92', 'Papua Barat', 3_841_000],
            ['93', 'Papua Selatan', 4_508_100],
            ['94', 'Papua Tengah', 4_285_848],
            ['95', 'Papua Pegunungan', 4_508_714],
            ['96', 'Papua Barat Daya', 3_766_000],
        ];

        foreach ($ump as [$code, $name, $amount]) {
            DB::table('minimum_wages')->updateOrInsert(
                ['region_code' => $code, 'effective_year' => $year],
                [
                    'region_name' => $name,
                    'level' => 'province',
                    'amount' => $amount,
                    'updated_at' => now(),
                    'created_at' => now(),
                ],
            );
        }
    }
}
