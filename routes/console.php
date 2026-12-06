<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Slice 3 — every morning, expire overdue subscriptions and list the
// ones ending within 14 days so the admin team can chase renewals.
Schedule::command('subscriptions:remind-expiring')->dailyAt('07:00');
