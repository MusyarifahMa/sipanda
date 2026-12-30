<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Outbox polling is explicitly enabled by renderer configuration. Deployment
// must supervise the scheduler; no converter executes inside an HTTP request.
if (config('approval-artifacts.mode') !== 'disabled') {
    \Illuminate\Support\Facades\Schedule::command('sipanda:approval-artifacts --limit=2')->everyMinute()->withoutOverlapping(10);
}
