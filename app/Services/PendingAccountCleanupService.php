<?php

namespace App\Services;

use App\Mail\PendingKtmExpiredMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class PendingAccountCleanupService
{
    public const EXPIRY_HOURS = 24;

    public static function isExpiredPending(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->role === 'admin' || $user->verification_status !== 'pending') {
            return false;
        }

        if (! $user->created_at) {
            return false;
        }

        return $user->created_at->lte(now()->subHours(self::EXPIRY_HOURS));
    }

    public static function purgeExpiredUser(User $user): bool
    {
        if (! self::isExpiredPending($user)) {
            return false;
        }

        try {
            if ($user->email) {
                Mail::to($user->email)->send(new PendingKtmExpiredMail(
                    $user->name ?: 'Mahasiswa',
                    $user->campus,
                    route('register')
                ));
            }
        } catch (\Throwable $e) {
            report($e);
        }

        try {
            if ($user->ktm_image_path && Storage::disk('local')->exists($user->ktm_image_path)) {
                Storage::disk('local')->delete($user->ktm_image_path);
            }
        } catch (\Throwable $e) {
            report($e);
        }

        $user->delete();

        return true;
    }

    public static function purgeExpiredAll(): int
    {
        $cutoff = now()->subHours(self::EXPIRY_HOURS);
        $count = 0;

        $expiredUsers = User::where('verification_status', 'pending')
            ->where('role', '!=', 'admin')
            ->where('created_at', '<=', $cutoff)
            ->get();

        foreach ($expiredUsers as $user) {
            if (self::purgeExpiredUser($user)) {
                $count++;
            }
        }

        return $count;
    }
}
