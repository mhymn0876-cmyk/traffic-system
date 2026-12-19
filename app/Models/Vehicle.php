<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vehicle extends Model
{
    // أوراق المركبة: الحقل => الاسم
    public const DOCUMENTS = [
        'registration_expiry' => 'الترخيص',
        'inspection_expiry'   => 'الفحص الفني',
        'insurance_expiry'    => 'التأمين',
        'road_tax_expiry'     => 'الدمغة',
    ];

    protected $fillable = ['owner_id', 'owner_national_id', 'plate_number', 'make', 'model', 'color', 'manufacture_year',
                           'registration_expiry', 'inspection_expiry', 'insurance_company', 'insurance_expiry', 'road_tax_expiry', 'synced_at'];

    protected $casts = [
        'synced_at' => 'datetime', 'registration_expiry' => 'date', 'inspection_expiry' => 'date',
        'insurance_expiry' => 'date', 'road_tax_expiry' => 'date',
    ];

    public function owner()        { return $this->belongsTo(Driver::class, 'owner_id', 'user_id'); } // يملك
    public function violations()   { return $this->hasMany(Violation::class); }                     // تُسجّل عليها
    public function impoundments() { return $this->hasMany(Impoundment::class); }                   // تُحجز

    public function activeImpoundment() { return $this->hasOne(Impoundment::class)->where('status', 'active'); }

    public function isImpounded(): bool { return $this->impoundments()->where('status', 'active')->exists(); }

    // حالة الورقة: valid سارية / soon تنتهي خلال 30 يومًا / expired منتهية / unknown غير مسجلة
    public function documentStatus(string $field): string
    {
        $date = $this->{$field};

        return match (true) {
            ! $date                                  => 'unknown',
            $date->lt(today())                       => 'expired',
            $date->lte(today()->addDays(30))         => 'soon',
            default                                  => 'valid',
        };
    }

    // الأوراق المنتهية: [الحقل => الاسم]
    public function expiredDocuments(): array
    {
        return array_filter(self::DOCUMENTS, fn ($label, $field) => $this->documentStatus($field) === 'expired', ARRAY_FILTER_USE_BOTH);
    }

    // مخالفات مستحقة (غير مسددة أو انتهت مهلتها)
    public function dueViolations() { return $this->violations()->whereIn('status', ['registered', 'expired']); }
}
