<?php

namespace App\Domains\Core\Models;

use App\Domains\Tenancy\Concerns\BelongsToTenant;
use App\Domains\Tenancy\Models\CompanyBranch;
use Database\Factories\Core\EmployeeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use BelongsToTenant, HasFactory, SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            // Sensitive PII encrypted at rest (AES-256-GCM via APP_KEY).
            'nik' => 'encrypted',
            'npwp' => 'encrypted',
            'birth_date' => 'date',
            'join_date' => 'date',
            'resign_date' => 'date',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Keep the NIK blind index in sync for equality lookup + per-tenant uniqueness.
        static::saving(function (Employee $employee) {
            $nik = $employee->nik;
            $employee->nik_hash = $nik ? self::blindIndex((string) $nik) : null;
        });
    }

    /** HMAC blind index over an encrypted value (deterministic; enables equality search). */
    public static function blindIndex(string $value): string
    {
        return hash_hmac('sha256', $value, (string) config('app.key'));
    }

    /** The login account linked to this employee, if any. */
    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(self::class, 'manager_id');
    }

    public function subordinates(): HasMany
    {
        return $this->hasMany(self::class, 'manager_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(CompanyBranch::class, 'branch_id');
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(EmployeeContract::class);
    }

    public function families(): HasMany
    {
        return $this->hasMany(EmployeeFamily::class);
    }

    public function bankAccounts(): HasMany
    {
        return $this->hasMany(EmployeeBankAccount::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(EmployeeDocument::class);
    }

    protected static function newFactory(): EmployeeFactory
    {
        return EmployeeFactory::new();
    }
}
