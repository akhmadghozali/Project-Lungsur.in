<?php

use App\Services\PendingAccountCleanupService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('accounts:purge-expired-pending', function () {
    $purgedCount = PendingAccountCleanupService::purgeExpiredAll();
    $this->info("Akun pending > 24 jam yang dihapus & dikirimi perintah daftar ulang: {$purgedCount}");
})->purpose('Hapus akun pending verifikasi KTM > 24 jam dan kirim email perintah daftar ulang');

Schedule::command('accounts:purge-expired-pending')->hourly();
