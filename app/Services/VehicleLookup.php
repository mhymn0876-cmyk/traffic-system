<?php

namespace App\Services;

use App\Exceptions\RegistryUnavailable;
use App\Models\Driver;
use App\Models\Vehicle;

// البحث عن مركبة برقم اللوحة. البيانات وأوراق المركبة تُحدَّث من منظومة التسجيل في كل بحث،
// ولو المنظومة لا تستجيب تُستخدم النسخة المحفوظة عندنا
class VehicleLookup
{
    public function __construct(private RegistryClient $registry) {}

    // يوحّد شكل اللوحة: يحوّل الأرقام العربية، ويشيل الفراغات، ويضيف الشرطة
    public static function normalize(string $plate): string
    {
        $plate = strtr(trim($plate), ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9', '–' => '-', '—' => '-', '/' => '-']);

        // «5 100001» أو «5 - 100001» ← 5-100001
        $plate = preg_replace('/\s*-\s*|\s+/', '-', $plate);

        // 5100001 (7 أرقام بدون فاصل) ← 5-100001
        if (preg_match('/^(\d)(\d{6})$/', $plate, $m)) {
            $plate = $m[1].'-'.$m[2];
        }

        return strtoupper($plate);
    }

    // يرجع [المركبة أو null، جُلبت لأول مرة؟، المنظومة لا تستجيب؟، اسم المالك في المنظومة، غير مسجلة في المنظومة؟]
    public function find(string $plate): array
    {
        $plate = self::normalize($plate);
        $local = Vehicle::where('plate_number', $plate)->first();

        try {
            $data = $this->registry->vehicle($plate);
        } catch (RegistryUnavailable $e) {
            if ($local) {
                return [$local, false, true, null, false];
            }
            throw $e;
        }

        if (! $data) {
            // المنظومة ردت إن اللوحة مش موجودة. لو عندنا نسخة قديمة نرجعها مع علامة «غير مسجلة» باش الصفحة تحذّر
            return [$local, false, false, null, true];
        }

        $vehicle = Vehicle::updateOrCreate(['plate_number' => $data['plate_number']], [
            'owner_national_id'   => $data['owner_national_id'],
            // لو صاحب المركبة رابط هويته في نظامنا، تنربط بيه
            'owner_id'            => Driver::where('national_id', $data['owner_national_id'])->value('user_id'),
            'make'                => $data['make'],
            'model'               => $data['model'],
            'color'               => $data['color'] ?? null,
            'manufacture_year'    => $data['manufacture_year'] ?? null,
            'registration_expiry' => $data['registration_expiry'] ?? null,
            'inspection_expiry'   => $data['inspection_expiry'] ?? null,
            'insurance_company'   => $data['insurance_company'] ?? null,
            'insurance_expiry'    => $data['insurance_expiry'] ?? null,
            'road_tax_expiry'     => $data['road_tax_expiry'] ?? null,
            'synced_at'           => now(),
        ]);

        return [$vehicle, ! $local, false, $data['owner']['full_name'] ?? null, false];
    }
}
