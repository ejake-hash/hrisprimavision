<?php

namespace App\Domains\Core\Services;

use App\Domains\Core\Models\EmployeeChecklistItem;
use RuntimeException;

/**
 * Onboarding / offboarding checklists (FR-CORE-7, FR-CORE-9). Starting a checklist seeds a default
 * task template; HR ticks items off as they are completed.
 */
class ChecklistService
{
    public const TEMPLATES = [
        'onboarding' => [
            'Kumpulkan dokumen (KTP, NPWP, ijazah, rekening)',
            'Tanda tangan kontrak kerja',
            'Daftarkan BPJS Ketenagakerjaan & Kesehatan',
            'Buat akun email & ESS',
            'Serahkan aset kerja (laptop, akses)',
            'Orientasi & perkenalan tim',
        ],
        'offboarding' => [
            'Serah terima pekerjaan',
            'Kembalikan aset perusahaan',
            'Nonaktifkan akun & akses sistem',
            'Hitung hak akhir (pesangon/kompensasi PKWT)',
            'Terbitkan surat pengalaman kerja (paklaring)',
            'Exit interview',
        ],
    ];

    /** Seed the default checklist for an employee if not already started. Returns the items. */
    public function start(int $employeeId, string $type): array
    {
        if (! isset(self::TEMPLATES[$type])) {
            throw new RuntimeException("Jenis checklist tidak dikenal: {$type}.");
        }

        $existing = EmployeeChecklistItem::where('employee_id', $employeeId)->where('type', $type)->exists();
        if ($existing) {
            throw new RuntimeException('Checklist sudah dimulai untuk karyawan ini.');
        }

        $items = [];
        foreach (self::TEMPLATES[$type] as $i => $title) {
            $items[] = EmployeeChecklistItem::create([
                'employee_id' => $employeeId,
                'type' => $type,
                'title' => $title,
                'position' => $i,
            ]);
        }

        return $items;
    }

    public function toggle(EmployeeChecklistItem $item, bool $done, ?int $userId): EmployeeChecklistItem
    {
        $item->update([
            'is_done' => $done,
            'done_at' => $done ? now() : null,
            'done_by' => $done ? $userId : null,
        ]);

        return $item->refresh();
    }
}
