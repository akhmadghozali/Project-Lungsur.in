<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('listing_takedowns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->unique()->constrained('listings')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('report_id')->nullable()->constrained('reports')->nullOnDelete();
            $table->foreignId('taken_down_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason', 100)->nullable();
            $table->timestamp('taken_down_at');
            $table->timestamps();

            $table->index(['user_id', 'taken_down_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('takedown_strikes_count')->default(0);
        });

        $this->backfillLegacyTakedowns();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('takedown_strikes_count');
        });

        Schema::dropIfExists('listing_takedowns');
    }

    /**
     * Memigrasikan riwayat takedown iklan lama yang valid (1 strike per iklan unik)
     * serta menerapkan permanent ban jika total strike sudah mencapai 3.
     */
    private function backfillLegacyTakedowns(): void
    {
        $now = now();

        $legacyReports = DB::table('reports')
            ->join('listings', 'listings.id', '=', 'reports.reported_listing_id')
            ->where('reports.report_type', 'listing')
            ->where('reports.status', 'resolved')
            ->whereNotNull('reports.reported_listing_id')
            ->whereNotNull('listings.deleted_at')
            ->orderBy('reports.resolved_at')
            ->orderBy('reports.id')
            ->get([
                'reports.id as report_id',
                'reports.reported_listing_id as listing_id',
                'listings.user_id as owner_id',
                'reports.resolved_by',
                'reports.reason',
                'reports.resolved_at',
                'reports.updated_at as report_updated_at',
                'listings.deleted_at as listing_deleted_at',
            ])
            ->unique('listing_id');

        foreach ($legacyReports as $row) {
            $takenDownAt = $row->resolved_at
                ?? $row->listing_deleted_at
                ?? $row->report_updated_at
                ?? $now;

            DB::table('listing_takedowns')->insertOrIgnore([
                'listing_id' => $row->listing_id,
                'user_id' => $row->owner_id,
                'report_id' => $row->report_id,
                'taken_down_by' => $row->resolved_by,
                'reason' => $row->reason,
                'taken_down_at' => $takenDownAt,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $strikeCounts = DB::table('listing_takedowns')
            ->select('user_id', DB::raw('COUNT(*) as total_strikes'))
            ->groupBy('user_id')
            ->get();

        foreach ($strikeCounts as $entry) {
            $strikes = (int) $entry->total_strikes;

            DB::table('users')
                ->where('id', $entry->user_id)
                ->update([
                    'takedown_strikes_count' => $strikes,
                    'updated_at' => $now,
                ]);

            if ($strikes >= 3) {
                $thirdTakedown = DB::table('listing_takedowns')
                    ->where('user_id', $entry->user_id)
                    ->orderBy('taken_down_at')
                    ->orderBy('id')
                    ->skip(2)
                    ->first(['taken_down_by']);

                DB::table('users')
                    ->where('id', $entry->user_id)
                    ->where('role', '!=', 'admin')
                    ->where('status', '!=', 'banned')
                    ->update([
                        'status' => 'banned',
                        'ban_reason' => 'Akun diblokir permanen otomatis karena mencapai 3 kali takedown iklan akibat pelanggaran.',
                        'banned_at' => $now,
                        'ban_expires_at' => null,
                        'banned_by' => $thirdTakedown?->taken_down_by,
                        'updated_at' => $now,
                    ]);
            }
        }
    }
};
