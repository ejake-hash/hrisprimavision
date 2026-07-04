<?php

namespace App\Domains\Recruitment\Models;

use App\Domains\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Candidate / applicant (FR-ATS-3). */
class Candidate extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['parsed_data' => 'array'];
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }
}
