<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('name');
            $table->string('location')->nullable();
            $table->string('mushroom_type')->nullable();
            $table->boolean('status_online')->default(false);
            $table->timestamp('last_seen_at')->nullable();

            // Latest telemetry snapshot for fast dashboard rendering
            $table->decimal('latest_temperature', 5, 2)->nullable();
            $table->decimal('latest_humidity', 5, 2)->nullable();
            $table->boolean('latest_relay_temp_on')->default(false);
            $table->boolean('latest_relay_rh_on')->default(false);
            $table->boolean('latest_led_on')->default(false);
            $table->integer('latest_rssi')->nullable();
            $table->unsignedBigInteger('latest_uptime')->nullable();

            // Thresholds with hysteresis
            $table->decimal('temp_on_threshold', 5, 2)->default(50.00);
            $table->decimal('temp_off_threshold', 5, 2)->default(49.00);
            $table->decimal('rh_on_threshold', 5, 2)->default(50.00);
            $table->decimal('rh_off_threshold', 5, 2)->default(50.00);

            // Device sampling & offline detection
            $table->unsignedInteger('telemetry_interval_ms')->default(2500);
            $table->unsignedInteger('offline_timeout_seconds')->default(30);

            // Control mode & manual override
            $table->string('control_mode', 16)->default('AUTO');
            $table->boolean('manual_relay_temp')->default(false);
            $table->boolean('manual_relay_rh')->default(false);

            // Per-device authentication token
            $table->string('api_token', 128)->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
