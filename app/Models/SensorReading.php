<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SensorReading extends Model
{
    use HasFactory;

    protected $fillable = [
        'device_id',
        'temperature',
        'humidity',
        'relay_temp_on',
        'relay_rh_on',
        'led_on',
        'rssi',
        'uptime',
        'power_watt',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'temperature' => 'float',
            'humidity' => 'float',
            'relay_temp_on' => 'boolean',
            'relay_rh_on' => 'boolean',
            'led_on' => 'boolean',
            'rssi' => 'integer',
            'uptime' => 'integer',
            'power_watt' => 'float',
            'recorded_at' => 'datetime',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
