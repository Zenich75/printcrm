<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('custom_service_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('custom_service_id')->constrained('custom_services')->cascadeOnDelete();
            $table->foreignId('format_id')->constrained('formats')->restrictOnDelete();
            $table->string('side', 10)->nullable();
            $table->unsignedBigInteger('price');
            $table->timestamps();

            $table->unique(['custom_service_id', 'format_id', 'side']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('custom_service_prices');
    }
};
