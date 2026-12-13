<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->decimal('price', 18, 2)->change();
        });

        Schema::table('auctions', function (Blueprint $table) {
            $table->decimal('starting_price', 18, 2)->change();
            $table->decimal('bid_increment', 18, 2)->change();
            $table->decimal('bid_cap', 18, 2)->change();
        });

        if (Schema::hasTable('auctions_bids')) {
            Schema::table('auctions_bids', function (Blueprint $table) {
                $table->decimal('bid_amount', 18, 2)->change();
            });
        }

        if (Schema::hasTable('wanted_ads')) {
            Schema::table('wanted_ads', function (Blueprint $table) {
                $table->decimal('budget_max', 18, 2)->change();
            });
        }
    }

    public function down(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->decimal('price', 12, 2)->change();
        });

        Schema::table('auctions', function (Blueprint $table) {
            $table->decimal('starting_price', 12, 2)->change();
            $table->decimal('bid_increment', 12, 2)->change();
            $table->decimal('bid_cap', 12, 2)->change();
        });

        if (Schema::hasTable('auctions_bids')) {
            Schema::table('auctions_bids', function (Blueprint $table) {
                $table->decimal('bid_amount', 12, 2)->change();
            });
        }

        if (Schema::hasTable('wanted_ads')) {
            Schema::table('wanted_ads', function (Blueprint $table) {
                $table->decimal('budget_max', 12, 2)->change();
            });
        }
    }
};
