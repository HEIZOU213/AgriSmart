<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Device extends Model
{
    use HasFactory;
    
    // Field yang boleh diisi
    protected $fillable = ['serial_number', 'pin_code', 'api_secret', 'name', 'user_id', 'mode', 'is_pump_on'];

    protected $hidden = [
        'api_secret',
        'pin_code',
    ];

    protected $casts = [
        'is_pump_on' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Device $device) {
            if (empty($device->api_secret)) {
                $device->api_secret = bin2hex(random_bytes(32));
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
    
    // Relasi: Satu alat punya banyak data sensor
    public function sensorData()
    {
        return $this->hasMany(SensorData::class);
    }

    // Helper: Ambil data sensor paling baru saja
    public function latestSensorData()
    {
        return $this->hasOne(SensorData::class)->latestOfMany();
    }
}