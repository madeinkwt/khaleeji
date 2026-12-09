<?php

use App\Services\Subscriptions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('subscriptions:renew', function () {
    $this->info('Renewed: '.Subscriptions::renewDue());
})->purpose('Renew ended subscriptions that have auto-renew on, paying from the wallet');

Schedule::command('subscriptions:renew')->dailyAt('03:00');
