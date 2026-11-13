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
        Schema::create('charging_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('station_id')->constrained()->restrictOnDelete();
            $table->foreignId('charger_id')->constrained()->restrictOnDelete();
            $table->foreignId('tariff_id')->constrained()->restrictOnDelete();
            $table->string('reference')->unique();
            $table->string('state')->default('pending');
            $table->string('payment_status')->default('unpaid');
            $table->decimal('meter_start_kwh', 10, 4)->default(0);
            $table->decimal('meter_end_kwh', 10, 4)->default(0);
            $table->decimal('energy_kwh', 10, 4)->default(0);
            $table->decimal('price_per_kwh', 12, 2);
            $table->unsignedInteger('service_fee');
            $table->unsignedInteger('cost_energy')->default(0);
            $table->unsignedInteger('cost_service')->default(0);
            $table->unsignedInteger('total_cost')->default(0);
            $table->decimal('tokens_deducted', 12, 4)->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'state']);
            $table->index(['charger_id', 'state']);
            $table->index(['station_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('charging_sessions');
    }
};
