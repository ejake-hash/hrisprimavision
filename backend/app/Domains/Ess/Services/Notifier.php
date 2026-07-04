<?php

namespace App\Domains\Ess\Services;

use App\Domains\Ess\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * Central in-app notifier (FR-ESS-5). Notifications are best-effort: a failure here must never
 * break the underlying business action, so the fan-out helpers swallow and log exceptions.
 * Web-push / email transports (also FR-ESS-5) can later subscribe off the same call sites.
 */
class Notifier
{
    /** Deliver one notification to one user. */
    public function send(int $userId, string $type, string $title, ?string $body = null, array $data = []): Notification
    {
        return Notification::create([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'data' => $data ?: null,
        ]);
    }

    /** Notify the ESS user linked to an employee (no-op if the employee has no account). */
    public function toEmployee(int $employeeId, string $type, string $title, ?string $body = null, array $data = []): void
    {
        try {
            $userId = User::query()->where('employee_id', $employeeId)->value('id');
            if ($userId) {
                $this->send((int) $userId, $type, $title, $body, $data);
            }
        } catch (\Throwable $e) {
            Log::warning('Notifier::toEmployee failed', ['employee_id' => $employeeId, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Notify every user in $tenantId that holds $permission (the approver pool for MSS).
     * Returns the number notified.
     */
    public function toApprovers(int $tenantId, string $permission, string $type, string $title, ?string $body = null, array $data = []): int
    {
        try {
            $users = User::query()->where('tenant_id', $tenantId)->permission($permission)->get(['id']);
            foreach ($users as $user) {
                $this->send($user->id, $type, $title, $body, $data);
            }

            return $users->count();
        } catch (\Throwable $e) {
            Log::warning('Notifier::toApprovers failed', ['permission' => $permission, 'error' => $e->getMessage()]);

            return 0;
        }
    }
}
