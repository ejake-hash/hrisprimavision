<?php

namespace App\Domains\Payroll\Models;

use Illuminate\Database\Eloquent\Model;

/** UMP/UMK reference (§6.6). Global/platform data — no tenant scope. */
class MinimumWage extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'effective_year' => 'integer',
        ];
    }
}
