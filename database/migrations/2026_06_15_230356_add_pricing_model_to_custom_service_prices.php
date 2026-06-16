<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('custom_service_prices', 'pricing_model')) {
            Schema::table('custom_service_prices', function (Blueprint $table) {
                $table->string('pricing_model', 20)->default('per_size')->after('custom_service_id');
            });
        }

        // Backfill from the related service's pricing_model
        DB::statement('
            UPDATE custom_service_prices p
            JOIN custom_services s ON p.custom_service_id = s.id
            SET p.pricing_model = s.pricing_model
        ');

        $newIndex = 'csp_service_pm_format_side_uq';
        $oldIndex = 'custom_service_prices_custom_service_id_format_id_side_unique';

        $existingIndexes = collect(DB::select('SHOW INDEXES FROM custom_service_prices'))->pluck('Key_name')->unique();

        // Add new unique index first so the FK on custom_service_id is still covered
        if (! $existingIndexes->contains($newIndex)) {
            Schema::table('custom_service_prices', function (Blueprint $table) {
                $table->unique(['custom_service_id', 'pricing_model', 'format_id', 'side'], 'csp_service_pm_format_side_uq');
            });
        }

        if ($existingIndexes->contains($oldIndex)) {
            Schema::table('custom_service_prices', function (Blueprint $table) {
                $table->dropUnique(['custom_service_id', 'format_id', 'side']);
            });
        }
    }

    public function down(): void
    {
        Schema::table('custom_service_prices', function (Blueprint $table) {
            $table->unique(['custom_service_id', 'format_id', 'side']);
        });

        Schema::table('custom_service_prices', function (Blueprint $table) {
            $table->dropUnique('csp_service_pm_format_side_uq');
            $table->dropColumn('pricing_model');
        });
    }
};
