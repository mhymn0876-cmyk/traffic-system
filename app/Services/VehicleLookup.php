<?php

namespace App\Services;

use App\Models\Driver;
use App\Models\Vehicle;

// البحث عن مركبة برقم اللوحة: في قاعدة بياناتنا أولًا، ولو مش موجودة نجيبها من منظومة التسجيل ونحفظها
class VehicleLookup
{
    public function __construct(private RegistryClient $registry) {}

    // يوحّد شكل اللوحة: يحوّل الأرقام العربية، ويشيل الفراغات، والشرطة بين الرقمين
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

    // يرجع [المركبة، هل جات من المنظومة الآن؟]
    public function find(string $plate): array
    {
        $plate = self::normalize($plate);

        if ($vehicle = Vehicle::where('plate_number', $plate)->first()) {
            return [$vehicle, false];
        }

        $data = $this->registry->vehicle($plate); // يرمي RegistryUnavailable لو المنظومة طايحة
        if (! $data) {
            return [null, false];
        }

        $vehicle = Vehicle::create([
            'plate_number'      => $data['plate_number'],
            'owner_national_id' => $data['owner_national_id'],
            // لو صاحب المركبة رابط هويته في نظامنا، تنربط بيه على طول
            'owner_id'          => Driver::where('national_id', $data['owner_national_id'])->value('user_id'),
            'make'              => $data['make'],
            'model'             => $data['model'],
            'color'             => $data['color'] ?? null,
            'manufacture_year'  => $data['manufacture_year'] ?? null,
            'synced_at'         => now(),
        ]);

        return [$vehicle, true];
    }
}
