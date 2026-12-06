<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->string('latest_wifi_ssid', 64)->nullable()->after('latest_rssi');
            $table->unsignedInteger('latest_wifi_speed')->nullable()->after('latest_wifi_ssid');
        });
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropColumn(['latest_wifi_ssid', 'latest_wifi_speed']);
        });
    }
};
