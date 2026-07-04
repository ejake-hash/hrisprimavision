<?php

use App\Domains\Core\Actions\ApplyDueJobMovements;
use App\Domains\Core\Actions\SendExpiryReminders;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Apply future-dated job movements whose effective date has arrived (FR-CORE-8).
Artisan::command('movements:apply-due', function (ApplyDueJobMovements $action) {
    $n = $action();
    $this->info("Applied {$n} due job movement(s).");
})->purpose('Apply due job movements to employee records');

// Contract & document expiry reminders (FR-CORE-5, FR-CORE-11).
Artisan::command('hr:expiry-reminders {--days=30}', function (SendExpiryReminders $action) {
    $days = (int) $this->option('days');
    $n = $action($days);
    $this->info("Sent {$n} expiry reminder(s) for items {$days} days out.");
})->purpose('Notify HR of contracts/documents expiring in N days');

Schedule::command('movements:apply-due')->dailyAt('01:00');
Schedule::command('hr:expiry-reminders --days=30')->dailyAt('07:00');
Schedule::command('hr:expiry-reminders --days=7')->dailyAt('07:05');
