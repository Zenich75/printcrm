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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->foreignId('manager_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('status', 20)->default('draft');
            $table->string('payment_status', 20)->default('unpaid');
            $table->unsignedBigInteger('total_calculated')->default(0);
            $table->unsignedBigInteger('total_override')->nullable();
            $table->string('delivery_type', 20)->nullable();
            $table->string('ttn', 100)->nullable();
            $table->text('client_description')->nullable();
            $table->text('internal_notes')->nullable();
            $table->date('deadline')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index('status');
            $table->index('payment_status');
            $table->index('manager_id');
            $table->index('deadline');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
