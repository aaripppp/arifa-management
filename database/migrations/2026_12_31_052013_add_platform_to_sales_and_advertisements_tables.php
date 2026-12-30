<?php

use App\MarketplacePlatform;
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
        Schema::table('sales', function (Blueprint $table): void {
            $table->string('platform', 20)
                ->default(MarketplacePlatform::Shopee->value)
                ->after('id');
            $table->index(['platform', 'order_date', 'status'], 'sales_platform_order_date_status_index');
        });

        Schema::table('advertisements', function (Blueprint $table): void {
            $table->string('platform', 20)
                ->default(MarketplacePlatform::Shopee->value)
                ->after('id');
            $table->index(['platform', 'start_date', 'end_date'], 'advertisements_platform_period_index');
        });

        DB::table('sales')->update(['platform' => MarketplacePlatform::Shopee->value]);
        DB::table('advertisements')->update(['platform' => MarketplacePlatform::Shopee->value]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('advertisements', function (Blueprint $table): void {
            $table->dropIndex('advertisements_platform_period_index');
            $table->dropColumn('platform');
        });

        Schema::table('sales', function (Blueprint $table): void {
            $table->dropIndex('sales_platform_order_date_status_index');
            $table->dropColumn('platform');
        });
    }
};
