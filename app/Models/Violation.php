<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Violation extends Model
{

    protected $fillable = ['reference_no', 'vehicle_id', 'officer_id', 'violation_type_id',
                           'location', 'occurred_at', 'details', 'due_date', 'status', 'paid_at'];

    protected $casts = ['occurred_at' => 'datetime', 'due_date' => 'datetime', 'paid_at' => 'datetime'];

    // تُحسب مهلة السداد تلقائيًا عند إنشاء المخالفة
    protected static function booted(): void
    {
        static::creating(function (Violation $v) {
            $v->due_date ??= $v->occurred_at->copy()->addDays(config('traffic.violation_payment_days', 3));
        });
    }

    public function vehicle()     { return $this->belongsTo(Vehicle::class); }
    public function officer()     { return $this->belongsTo(PoliceOfficer::class, 'officer_id', 'user_id'); }
    public function type()        { return $this->belongsTo(ViolationType::class, 'violation_type_id'); }
    public function impoundment() { return $this->hasOne(Impoundment::class); }

    // السائق = مالك المركبة (قد يكون فارغًا إذا لم يسجل بعد)
    public function driver(): ?Driver { return $this->vehicle?->owner; }

    public function isExpired(): bool { return $this->status === 'registered' && $this->due_date->isPast(); }
}
