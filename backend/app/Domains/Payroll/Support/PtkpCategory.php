<?php

namespace App\Domains\Payroll\Support;

/**
 * Maps an employee's PTKP status to the monthly TER category (PP 58/2023):
 *   A = TK/0, TK/1, K/0   ·   B = TK/2, TK/3, K/1, K/2   ·   C = K/3
 */
class PtkpCategory
{
    private const MAP = [
        'TK/0' => 'A', 'TK/1' => 'A', 'K/0' => 'A',
        'TK/2' => 'B', 'TK/3' => 'B', 'K/1' => 'B', 'K/2' => 'B',
        'K/3' => 'C',
    ];

    public static function for(string $ptkpStatus): string
    {
        return self::MAP[$ptkpStatus] ?? 'A';
    }
}
