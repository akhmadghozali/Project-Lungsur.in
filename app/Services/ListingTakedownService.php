<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\ListingTakedown;
use App\Models\Report;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class ListingTakedownService
{
    public const AUTO_BAN_STRIKE_LIMIT = User::TAKEDOWN_STRIKE_LIMIT;

    public const AUTO_BAN_REASON = 'Akun diblokir permanen otomatis karena mencapai 3 kali takedown iklan akibat pelanggaran.';

    /**
     * Menurunkan iklan berdasarkan laporan pelanggaran secara atomik dan idempoten,
     * lalu menerapkan permanent ban otomatis jika pemilik mencapai 3 strike takedown.
     *
     * @return array{already_taken_down: bool, strike_count: int, auto_banned: bool, owner: ?User}
     */
    public function takeDownFromReport(Report $report, int $adminId): array
    {
        abort_if($report->report_type !== 'listing', 404);
        abort_if(! $report->reported_listing_id, 404, 'Iklan yang dilaporkan tidak ditemukan.');

        return DB::transaction(function () use ($report, $adminId): array {
            $listing = Listing::withTrashed()
                ->whereKey($report->reported_listing_id)
                ->lockForUpdate()
                ->first();

            abort_if(! $listing, 404, 'Iklan yang dilaporkan tidak ditemukan.');

            $owner = User::withTrashed()
                ->whereKey($listing->user_id)
                ->lockForUpdate()
                ->first();

            $lockedReport = Report::query()
                ->whereKey($report->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_if($lockedReport->report_type !== 'listing', 404);
            abort_if($lockedReport->status !== 'pending', 422, 'Laporan ini sudah ditangani.');

            $now = now();
            $hasRecordedTakedown = ListingTakedown::query()
                ->where('listing_id', $listing->id)
                ->exists();

            $priorResolvedReport = Report::query()
                ->where('report_type', 'listing')
                ->where('reported_listing_id', $listing->id)
                ->where('status', 'resolved')
                ->orderBy('resolved_at')
                ->orderBy('id')
                ->first();

            $isAlreadyTakenDown = $hasRecordedTakedown || ($listing->trashed() && $priorResolvedReport !== null);

            if ($listing->trashed() && ! $isAlreadyTakenDown) {
                abort(422, 'Iklan sudah dihapus sebelumnya oleh pemilik.');
            }

            if (! $listing->trashed()) {
                $listing->delete();
            }

            if (! $hasRecordedTakedown) {
                $sourceReport = $isAlreadyTakenDown && $priorResolvedReport ? $priorResolvedReport : $lockedReport;
                $takenDownAt = $isAlreadyTakenDown
                    ? ($sourceReport->resolved_at ?? $listing->deleted_at ?? $now)
                    : $now;
                $takenDownBy = $isAlreadyTakenDown
                    ? ($sourceReport->resolved_by ?? $adminId)
                    : $adminId;

                ListingTakedown::query()->insertOrIgnore([
                    'listing_id' => $listing->id,
                    'user_id' => $listing->user_id,
                    'report_id' => $sourceReport->id,
                    'taken_down_by' => $takenDownBy,
                    'reason' => $sourceReport->reason,
                    'taken_down_at' => $takenDownAt,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            // Tutup semua laporan pending lain untuk iklan yang sama agar tidak diproses ulang.
            Report::query()
                ->where('report_type', 'listing')
                ->where('reported_listing_id', $listing->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'resolved',
                    'resolved_by' => $adminId,
                    'resolved_at' => $now,
                ]);

            [$strikeCount, $autoBanned] = $this->syncAndEnforceBan($owner, $adminId, $now);

            return [
                'already_taken_down' => $isAlreadyTakenDown,
                'strike_count' => $strikeCount,
                'auto_banned' => $autoBanned,
                'owner' => $owner?->fresh(),
            ];
        });
    }

    /**
     * Menyinkronkan riwayat takedown lama yang valid milik user, memperbarui jumlah strike,
     * dan menerapkan permanent ban jika strike >= 3.
     *
     * @return array{0: int, 1: bool}
     */
    public function syncAndEnforceBan(?User $owner, ?int $adminId = null, ?CarbonInterface $now = null): array
    {
        if (! $owner) {
            return [0, false];
        }

        $now ??= now();

        $this->syncLegacyTakedownsForUser($owner->id, $now);

        $strikeCount = (int) ListingTakedown::query()
            ->where('user_id', $owner->id)
            ->count();

        if ((int) $owner->takedown_strikes_count !== $strikeCount) {
            $owner->forceFill(['takedown_strikes_count' => $strikeCount])->save();
        }

        $autoBanned = false;

        if ($strikeCount >= self::AUTO_BAN_STRIKE_LIMIT && $owner->role !== 'admin') {
            if ($owner->status !== 'banned') {
                $owner->forceFill([
                    'status' => 'banned',
                    'ban_reason' => self::AUTO_BAN_REASON,
                    'banned_at' => $now,
                    'ban_expires_at' => null,
                    'banned_by' => $adminId,
                ])->save();

                $autoBanned = true;
            } elseif ($owner->ban_expires_at !== null) {
                $owner->forceFill(['ban_expires_at' => null])->save();
            }
        }

        return [$strikeCount, $autoBanned];
    }

    /**
     * Menghitung jumlah strike takedown unik untuk satu user (termasuk riwayat lama yang valid).
     */
    public function getUserStrikeCount(User $user): int
    {
        $counts = $this->getStrikeCountsForUserIds([$user->id]);

        return $counts[$user->id] ?? 0;
    }

    /**
     * Menghitung jumlah strike takedown unik untuk sekumpulan user ID tanpa N+1 query.
     *
     * @param  array<int, int|string>  $userIds
     * @return array<int, int>
     */
    public function getStrikeCountsForUserIds(array $userIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if ($ids === []) {
            return [];
        }

        $rows = DB::table('listings')
            ->select('listings.user_id', DB::raw('COUNT(DISTINCT listings.id) as strike_count'))
            ->whereIn('listings.user_id', $ids)
            ->where(function ($query) {
                $query->whereExists(function ($sub) {
                    $sub->selectRaw('1')
                        ->from('listing_takedowns')
                        ->whereColumn('listing_takedowns.listing_id', 'listings.id');
                })->orWhere(function ($legacyQuery) {
                    $legacyQuery->whereNotNull('listings.deleted_at')
                        ->whereExists(function ($sub) {
                            $sub->selectRaw('1')
                                ->from('reports')
                                ->whereColumn('reports.reported_listing_id', 'listings.id')
                                ->where('reports.report_type', '=', 'listing')
                                ->where('reports.status', '=', 'resolved');
                        });
                });
            })
            ->groupBy('listings.user_id')
            ->pluck('strike_count', 'user_id')
            ->all();

        $counts = [];
        foreach ($ids as $id) {
            $counts[$id] = (int) ($rows[$id] ?? 0);
        }

        return $counts;
    }

    /**
     * Memasukkan riwayat takedown lama yang valid (iklan soft-deleted dengan laporan listing resolved)
     * milik user yang belum tercatat di listing_takedowns, maksimal 1 kali per iklan.
     */
    private function syncLegacyTakedownsForUser(int $userId, CarbonInterface $now): void
    {
        $unsyncedLegacy = DB::table('listings')
            ->join('reports', function ($join) {
                $join->on('reports.reported_listing_id', '=', 'listings.id')
                    ->where('reports.report_type', '=', 'listing')
                    ->where('reports.status', '=', 'resolved');
            })
            ->leftJoin('listing_takedowns', 'listing_takedowns.listing_id', '=', 'listings.id')
            ->where('listings.user_id', $userId)
            ->whereNotNull('listings.deleted_at')
            ->whereNull('listing_takedowns.id')
            ->orderBy('reports.resolved_at')
            ->orderBy('reports.id')
            ->get([
                'listings.id as listing_id',
                'listings.user_id as owner_id',
                'listings.deleted_at as listing_deleted_at',
                'reports.id as report_id',
                'reports.resolved_by',
                'reports.reason',
                'reports.resolved_at',
                'reports.updated_at as report_updated_at',
            ])
            ->unique('listing_id');

        foreach ($unsyncedLegacy as $legacy) {
            DB::table('listing_takedowns')->insertOrIgnore([
                'listing_id' => $legacy->listing_id,
                'user_id' => $legacy->owner_id,
                'report_id' => $legacy->report_id,
                'taken_down_by' => $legacy->resolved_by,
                'reason' => $legacy->reason,
                'taken_down_at' => $legacy->resolved_at ?? $legacy->listing_deleted_at ?? $legacy->report_updated_at ?? $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
