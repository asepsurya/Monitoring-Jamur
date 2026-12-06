<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Device extends Model
{
    use HasFactory;

    public const MODE_AUTO = 'AUTO';

    public const MODE_MANUAL = 'MANUAL';

    public const MODE_TEMP = 'TEMP';

    public const MODE_TEMP_TIMED = 'TEMP_TIMED';

    protected $fillable = [
        'user_id',
        'code',
        'mac',
        'last_ip',
        'name',
        'location',
        'mushroom_type',
        'status_online',
        'last_seen_at',
        'latest_temperature',
        'latest_humidity',
        'latest_relay_temp_on',
        'latest_relay_rh_on',
        'latest_led_on',
        'latest_rssi',
        'latest_wifi_ssid',
        'latest_wifi_speed',
        'latest_uptime',
        'temp_on_threshold',
        'temp_off_threshold',
        'rh_on_threshold',
        'rh_off_threshold',
        'telemetry_interval_ms',
        'offline_timeout_seconds',
        'temp_relay_on_seconds',
        'temp_relay2_on_seconds',
        'control_mode',
        'manual_relay_temp',
        'manual_relay_rh',
        'api_token',
    ];

    protected $hidden = [
        'api_token',
    ];

    protected function casts(): array
    {
        return [
            'status_online' => 'boolean',
            'last_seen_at' => 'datetime',
            'latest_temperature' => 'float',
            'latest_humidity' => 'float',
            'latest_relay_temp_on' => 'boolean',
            'latest_relay_rh_on' => 'boolean',
            'latest_led_on' => 'boolean',
            'latest_rssi' => 'integer',
            'latest_wifi_ssid' => 'string',
            'latest_wifi_speed' => 'integer',
            'latest_uptime' => 'integer',
            'temp_on_threshold' => 'float',
            'temp_off_threshold' => 'float',
            'rh_on_threshold' => 'float',
            'rh_off_threshold' => 'float',
            'telemetry_interval_ms' => 'integer',
            'offline_timeout_seconds' => 'integer',
            'temp_relay_on_seconds' => 'integer',
            'temp_relay2_on_seconds' => 'integer',
            'manual_relay_temp' => 'boolean',
            'manual_relay_rh' => 'boolean',
        ];
    }

    public function readings(): HasMany
    {
        return $this->hasMany(SensorReading::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function latestReading(): HasOne
    {
        return $this->hasOne(SensorReading::class)->latestOfMany('recorded_at');
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(DeviceAlert::class);
    }

    public function isEffectivelyOnline(): bool
    {
        if (! $this->status_online || ! $this->last_seen_at) {
            return false;
        }

        $timeout = max(5, (int) $this->offline_timeout_seconds);

        return $this->last_seen_at->gt(now()->subSeconds($timeout));
    }

    public function toConfigPayload(): array
    {
        return [
            'device_code' => $this->code,
            'control_mode' => $this->control_mode,
            'telemetry_interval_ms' => $this->telemetry_interval_ms,
            'temp_relay_on_seconds' => $this->temp_relay_on_seconds,
            'temp_relay2_on_seconds' => $this->temp_relay2_on_seconds,
            'thresholds' => [
                'temp_on' => $this->temp_on_threshold,
                'temp_off' => $this->temp_off_threshold,
                'rh_on' => $this->rh_on_threshold,
                'rh_off' => $this->rh_off_threshold,
            ],
            'manual_override' => [
                'enabled' => $this->control_mode === self::MODE_MANUAL,
                'relay_temp_on' => $this->manual_relay_temp,
                'relay_rh_on' => $this->manual_relay_rh,
                'led_on' => $this->manual_relay_temp || $this->manual_relay_rh,
            ],
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }

    public static function generateApiToken(): string
    {
        return 'mjr_'.Str::random(48);
    }
}
