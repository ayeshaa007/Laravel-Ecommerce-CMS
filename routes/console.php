<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Abandoned carts hold reserved stock; return it every 15 minutes.
// Cart rows older than 60 minutes (and untouched since) are released.
Schedule::command('stock:release-expired --minutes=60')->everyFifteenMinutes();
