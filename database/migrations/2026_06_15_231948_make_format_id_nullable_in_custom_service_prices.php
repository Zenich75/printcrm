<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('custom_service_prices', function (Blueprint $table) {
            $table->dropForeign(['format_id']);
        });

        Schema::table('custom_service_prices', function (Blueprint $table) {
            $table->unsignedBigInteger('format_id')->nullable()->change();
            $table->foreign('format_id')->references('id')->on('formats')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('custom_service_prices', function (Blueprint $table) {
            $table->dropForeign(['format_id']);
        });

        Schema::table('custom_service_prices', function (Blueprint $table) {
            $table->unsignedBigInteger('format_id')->nullable(false)->change();
            $table->foreign('format_id')->references('id')->on('formats');
        });
    }
};
