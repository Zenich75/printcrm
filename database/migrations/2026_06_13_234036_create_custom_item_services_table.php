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
        Schema::create('custom_item_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained('order_items')->cascadeOnDelete();
            $table->foreignId('custom_service_id')->nullable()->constrained('custom_services')->nullOnDelete();
            $table->string('service_name_snapshot');
            $table->string('pricing_model_snapshot', 20);
            $table->unsignedBigInteger('price_snapshot');
            $table->unsignedInteger('manual_quantity')->nullable();
            $table->unsignedBigInteger('calculated_cost')->default(0);
            $table->boolean('include_in_description')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('custom_item_services');
    }
};
