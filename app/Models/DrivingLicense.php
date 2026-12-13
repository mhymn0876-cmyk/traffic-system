<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DrivingLicense extends Model
{
    protected $fillable = ['driver_id', 'license_number', 'license_type', 'expiry_date', 'synced_at'];

    protected $casts = ['expiry_date' => 'date', 'synced_at' => 'datetime'];

    public function driver() { return $this->belongsTo(Driver::class, 'driver_id', 'user_id'); }

    // للتنبيه بقرب الانتهاء (FR-07)
    public function isExpiringSoon(int $days = 30): bool { return $this->expiry_date->lte(now()->addDays($days)); }
}
