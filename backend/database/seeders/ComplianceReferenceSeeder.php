<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds Indonesian payroll compliance reference data (§6). All values are platform-global
 * (no tenant_id) and idempotent (upsert), safe to run in every environment.
 *
 * Sources (verified 2026-07-04, see docs/M2-Payroll-Compliance-Verification.md):
 *  - TER Bulanan A/B/C  : Lampiran PP 58/2023 (official DJP tables, transcribed row-for-row)
 *  - Progresif Pasal 17 : UU HPP
 *  - PTKP               : UU HPP
 *  - BPJS rates/caps    : §6.1–6.2; JP cap Mar 2026 = 11.086.300 (BPJS TK No. B/1226/022026)
 *  - JKK risk classes   : PP 44/2015
 */
class ComplianceReferenceSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedTerBrackets();
        $this->seedProgressiveBrackets();
        $this->seedPtkp();
        $this->seedBpjs();
        $this->seedJkkRiskClasses();
    }

    /** TER Bulanan — rows are [income_from, income_to|null, rate_percent]. PP 58/2023 Lampiran. */
    private function seedTerBrackets(): void
    {
        $eff = '2024-01-01';

        $a = [
            [0, 5_400_000, 0], [5_400_001, 5_650_000, 0.25], [5_650_001, 5_950_000, 0.5],
            [5_950_001, 6_300_000, 0.75], [6_300_001, 6_750_000, 1], [6_750_001, 7_500_000, 1.25],
            [7_500_001, 8_550_000, 1.5], [8_550_001, 9_650_000, 1.75], [9_650_001, 10_050_000, 2],
            [10_050_001, 10_350_000, 2.25], [10_350_001, 10_700_000, 2.5], [10_700_001, 11_050_000, 3],
            [11_050_001, 11_600_000, 3.5], [11_600_001, 12_500_000, 4], [12_500_001, 13_750_000, 5],
            [13_750_001, 15_100_000, 6], [15_100_001, 16_950_000, 7], [16_950_001, 19_750_000, 8],
            [19_750_001, 24_150_000, 9], [24_150_001, 26_450_000, 10], [26_450_001, 28_000_000, 11],
            [28_000_001, 30_050_000, 12], [30_050_001, 32_400_000, 13], [32_400_001, 35_400_000, 14],
            [35_400_001, 39_100_000, 15], [39_100_001, 43_850_000, 16], [43_850_001, 47_800_000, 17],
            [47_800_001, 51_400_000, 18], [51_400_001, 56_300_000, 19], [56_300_001, 62_200_000, 20],
            [62_200_001, 68_600_000, 21], [68_600_001, 77_500_000, 22], [77_500_001, 89_000_000, 23],
            [89_000_001, 103_000_000, 24], [103_000_001, 125_000_000, 25], [125_000_001, 157_000_000, 26],
            [157_000_001, 206_000_000, 27], [206_000_001, 337_000_000, 28], [337_000_001, 454_000_000, 29],
            [454_000_001, 550_000_000, 30], [550_000_001, 695_000_000, 31], [695_000_001, 910_000_000, 32],
            [910_000_001, 1_400_000_000, 33], [1_400_000_001, null, 34],
        ];

        $b = [
            [0, 6_200_000, 0], [6_200_001, 6_500_000, 0.25], [6_500_001, 6_850_000, 0.5],
            [6_850_001, 7_300_000, 0.75], [7_300_001, 9_200_000, 1], [9_200_001, 10_750_000, 1.5],
            [10_750_001, 11_250_000, 2], [11_250_001, 11_600_000, 2.5], [11_600_001, 12_600_000, 3],
            [12_600_001, 13_600_000, 4], [13_600_001, 14_950_000, 5], [14_950_001, 16_400_000, 6],
            [16_400_001, 18_450_000, 7], [18_450_001, 21_850_000, 8], [21_850_001, 26_000_000, 9],
            [26_000_001, 27_700_000, 10], [27_700_001, 29_350_000, 11], [29_350_001, 31_450_000, 12],
            [31_450_001, 33_950_000, 13], [33_950_001, 37_100_000, 14], [37_100_001, 41_100_000, 15],
            [41_100_001, 45_800_000, 16], [45_800_001, 49_500_000, 17], [49_500_001, 53_800_000, 18],
            [53_800_001, 58_500_000, 19], [58_500_001, 64_000_000, 20], [64_000_001, 71_000_000, 21],
            [71_000_001, 80_000_000, 22], [80_000_001, 93_000_000, 23], [93_000_001, 109_000_000, 24],
            [109_000_001, 129_000_000, 25], [129_000_001, 163_000_000, 26], [163_000_001, 211_000_000, 27],
            [211_000_001, 374_000_000, 28], [374_000_001, 459_000_000, 29], [459_000_001, 555_000_000, 30],
            [555_000_001, 704_000_000, 31], [704_000_001, 957_000_000, 32], [957_000_001, 1_405_000_000, 33],
            [1_405_000_001, null, 34],
        ];

        $c = [
            [0, 6_600_000, 0], [6_600_001, 6_950_000, 0.25], [6_950_001, 7_350_000, 0.5],
            [7_350_001, 7_800_000, 0.75], [7_800_001, 8_850_000, 1], [8_850_001, 9_800_000, 1.25],
            [9_800_001, 10_950_000, 1.5], [10_950_001, 11_200_000, 1.75], [11_200_001, 12_050_000, 2],
            [12_050_001, 12_950_000, 3], [12_950_001, 14_150_000, 4], [14_150_001, 15_550_000, 5],
            [15_550_001, 17_050_000, 6], [17_050_001, 19_500_000, 7], [19_500_001, 22_700_000, 8],
            [22_700_001, 26_600_000, 9], [26_600_001, 28_100_000, 10], [28_100_001, 30_100_000, 11],
            [30_100_001, 32_600_000, 12], [32_600_001, 35_400_000, 13], [35_400_001, 38_900_000, 14],
            [38_900_001, 43_000_000, 15], [43_000_001, 47_400_000, 16], [47_400_001, 51_200_000, 17],
            [51_200_001, 55_800_000, 18], [55_800_001, 60_400_000, 19], [60_400_001, 66_700_000, 20],
            [66_700_001, 74_500_000, 21], [74_500_001, 83_200_000, 22], [83_200_001, 95_600_000, 23],
            [95_600_001, 110_000_000, 24], [110_000_001, 134_000_000, 25], [134_000_001, 169_000_000, 26],
            [169_000_001, 221_000_000, 27], [221_000_001, 390_000_000, 28], [390_000_001, 463_000_000, 29],
            [463_000_001, 561_000_000, 30], [561_000_001, 709_000_000, 31], [709_000_001, 965_000_000, 32],
            [965_000_001, 1_419_000_000, 33], [1_419_000_001, null, 34],
        ];

        foreach (['A' => $a, 'B' => $b, 'C' => $c] as $category => $rows) {
            foreach ($rows as [$from, $to, $pct]) {
                DB::table('tax_ter_brackets')->updateOrInsert(
                    ['category' => $category, 'income_from' => $from, 'effective_date' => $eff],
                    ['income_to' => $to, 'rate' => $pct / 100, 'updated_at' => now(), 'created_at' => now()],
                );
            }
        }
    }

    /** Progressive Pasal 17 (UU HPP) — annual PKP brackets. */
    private function seedProgressiveBrackets(): void
    {
        $eff = '2022-01-01';
        $rows = [
            [0, 60_000_000, 5], [60_000_001, 250_000_000, 15], [250_000_001, 500_000_000, 25],
            [500_000_001, 5_000_000_000, 30], [5_000_000_001, null, 35],
        ];

        foreach ($rows as [$from, $to, $pct]) {
            DB::table('tax_progressive_brackets')->updateOrInsert(
                ['income_from' => $from, 'effective_date' => $eff],
                ['income_to' => $to, 'rate' => $pct / 100, 'updated_at' => now(), 'created_at' => now()],
            );
        }
    }

    /** PTKP annual (UU HPP): TK/0=54jt; +kawin 4,5jt; +tanggungan (maks 3) 4,5jt each. */
    private function seedPtkp(): void
    {
        $eff = '2022-01-01';
        $amounts = [
            'TK/0' => 54_000_000, 'TK/1' => 58_500_000, 'TK/2' => 63_000_000, 'TK/3' => 67_500_000,
            'K/0' => 58_500_000, 'K/1' => 63_000_000, 'K/2' => 67_500_000, 'K/3' => 72_000_000,
        ];

        foreach ($amounts as $status => $amount) {
            DB::table('ptkp_amounts')->updateOrInsert(
                ['status' => $status, 'effective_date' => $eff],
                ['annual_amount' => $amount, 'updated_at' => now(), 'created_at' => now()],
            );
        }
    }

    /** BPJS parameters (§6.1–6.2). JP cap is versioned: Mar 2025 & Mar 2026. */
    private function seedBpjs(): void
    {
        // [program, employer_rate, employee_rate, wage_cap, floor_type, effective_date, notes]
        $rows = [
            ['JHT', 0.037, 0.02, null, null, '2024-01-01', 'Tanpa cap upah.'],
            ['JKM', 0.003, 0.0, null, null, '2024-01-01', '100% perusahaan.'],
            ['JKP', 0.0, 0.0, null, null, '2024-01-01', 'Rekomposisi; tidak menambah potongan.'],
            ['JKK', null, 0.0, null, null, '2024-01-01', 'Tarif per kelompok risiko — lihat jkk_risk_classes.'],
            ['KESEHATAN', 0.04, 0.01, 12_000_000, 'UMK', '2024-01-01', 'Cap 12jt; floor UMK; anggota ke-6+ +1%/orang.'],
            // JP: rate tetap 3% (persh 2%/kary 1%); cap upah di-update tiap Maret.
            ['JP', 0.02, 0.01, 10_547_400, null, '2025-03-01', 'Cap upah JP Mar 2025.'],
            ['JP', 0.02, 0.01, 11_086_300, null, '2026-03-01', 'Cap upah JP Mar 2026 (BPJS TK No. B/1226/022026).'],
        ];

        foreach ($rows as [$program, $er, $ee, $cap, $floor, $eff, $notes]) {
            DB::table('bpjs_parameters')->updateOrInsert(
                ['program' => $program, 'effective_date' => $eff],
                [
                    'employer_rate' => $er, 'employee_rate' => $ee, 'wage_cap' => $cap,
                    'wage_floor_type' => $floor, 'notes' => $notes,
                    'updated_at' => now(), 'created_at' => now(),
                ],
            );
        }
    }

    /** JKK risk classes I–V (PP 44/2015), 100% employer-borne. */
    private function seedJkkRiskClasses(): void
    {
        $eff = '2015-07-01';
        $rows = [
            ['I', 0.0024, 'Risiko sangat rendah'],
            ['II', 0.0054, 'Risiko rendah'],
            ['III', 0.0089, 'Risiko sedang'],
            ['IV', 0.0127, 'Risiko tinggi'],
            ['V', 0.0174, 'Risiko sangat tinggi'],
        ];

        foreach ($rows as [$code, $rate, $desc]) {
            DB::table('jkk_risk_classes')->updateOrInsert(
                ['class_code' => $code, 'effective_date' => $eff],
                ['rate' => $rate, 'description' => $desc, 'updated_at' => now(), 'created_at' => now()],
            );
        }
    }
}
