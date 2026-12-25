<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Violation extends Model
{

    protected $fillable = ['reference_no', 'vehicle_id', 'officer_id', 'driver_license_number', 'violation_type_id',
                           'location', 'occurred_at', 'details', 'due_date', 'status', 'paid_at',
                           'receipt_number', 'paid_amount'];

    protected $casts = ['occurred_at' => 'datetime', 'due_date' => 'datetime', 'paid_at' => 'datetime', 'paid_amount' => 'decimal:2'];

    // تُحسب مهلة السداد تلقائيًا عند إنشاء المخالفة
    protected static function booted(): void
    {
        static::creating(function (Violation $v) {
            $v->due_date ??= $v->occurred_at->copy()->addDays(config('traffic.violation_payment_days', 3));
        });
    }

    // رقم مرجعي جديد بالشكل VL-2026-000123 (يستخدمه نموذج المخالفة في FR-10)
    public static function nextReference(): string
    {
        $prefix = 'VL-'.now()->year.'-';
        $last = static::where('reference_no', 'like', $prefix.'%')->max('reference_no');

        return $prefix.str_pad((string) ($last ? ((int) substr($last, -6)) + 1 : 1), 6, '0', STR_PAD_LEFT);
    }

    // رقم إيصال متسلسل لكل سنة: RC-2026-000123
    public static function nextReceipt(): string
    {
        $prefix = 'RC-'.now()->year.'-';
        $last = static::where('receipt_number', 'like', $prefix.'%')->max('receipt_number');

        return $prefix.str_pad((string) ($last ? ((int) substr($last, -6)) + 1 : 1), 6, '0', STR_PAD_LEFT);
    }

    public function vehicle()     { return $this->belongsTo(Vehicle::class); }
    public function officer()     { return $this->belongsTo(PoliceOfficer::class, 'officer_id', 'user_id'); }
    public function type()        { return $this->belongsTo(ViolationType::class, 'violation_type_id'); }

    // السائق = مالك المركبة (قد يكون فارغًا إذا لم يسجل بعد)
    public function driver(): ?Driver { return $this->vehicle?->owner; }

    public function isExpired(): bool { return $this->status === 'registered' && $this->due_date->isPast(); }
}
