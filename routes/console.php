<?php

use App\Services\Permohonan\ExpirePermohonanService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Jaring pengaman: permohonan yang lewat 2 hari tanpa diproses ditolak otomatis.
Schedule::call(fn () => app(ExpirePermohonanService::class)())->everyFiveMinutes();
