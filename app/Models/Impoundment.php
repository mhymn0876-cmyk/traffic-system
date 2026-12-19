<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Impoundment extends Model
{
    public const REASONS = [
        'expired_license'  => 'رخصة القيادة منتهية',
        'no_license'       => 'القيادة دون رخصة',
        'unpaid_violation' => 'مخالفة انتهت مهلة سدادها',
    ];

    protected $fillable = ['vehicle_id', 'reason', 'driver_license_number', 'note', 'impounded_at', 'location', 'status', 'released_at'];

    protected $casts = ['impounded_at' => 'datetime', 'released_at' => 'datetime'];

    public function vehicle() { return $this->belongsTo(Vehicle::class); } // تُحجز

    public function reasonLabel(): string { return self::REASONS[$this->reason] ?? $this->reason; }

    public function isForLicense(): bool { return in_array($this->reason, ['expired_license', 'no_license'], true); }
}
