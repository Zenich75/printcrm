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
        Schema::create('custom_item_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->unique()->constrained('order_items')->cascadeOnDelete();
            $table->foreignId('format_id')->nullable()->constrained('formats')->nullOnDelete();
            $table->foreignId('paper_id')->nullable()->constrained('papers')->nullOnDelete();
            $table->unsignedInteger('actual_quantity');
            $table->unsignedInteger('print_quantity');
            $table->unsignedInteger('units_per_sheet');
            $table->foreignId('designer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('paper_delivery_cost')->default(0);
            $table->text('client_description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('custom_item_details');
    }
};
