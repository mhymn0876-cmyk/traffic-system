<?php

namespace App\Services;

use App\Exceptions\RegistryUnavailable;
use Illuminate\Support\Carbon;

// التحقق من رخصة من يقود المركبة (FR-15) من منظومة التسجيل
// النتيجة: status = valid سارية | expired منتهية | not_found غير موجودة | unavailable المنظومة لا تستجيب
class LicenseCheck
{
    public function __construct(private RegistryClient $registry) {}

    public function byNumber(?string $number): array
    {
        $number = strtoupper(trim((string) $number));
        if ($number === '') {
            return ['status' => 'not_found', 'number' => null];
        }

        return $this->wrap(fn () => $this->registry->license($number), $number);
    }

    public function byNationalId(string $nationalId): array
    {
        return $this->wrap(fn () => $this->registry->licenseOf($nationalId), null);
    }

    private function wrap(callable $fetch, ?string $number): array
    {
        try {
            $data = $fetch();
        } catch (RegistryUnavailable) {
            return ['status' => 'unavailable', 'number' => $number];
        }

        if (! $data) {
            return ['status' => 'not_found', 'number' => $number];
        }

        $expiry = Carbon::parse($data['expiry_date']);

        return [
            'status'      => $expiry->lt(today()) ? 'expired' : 'valid',
            'number'      => $data['license_number'],
            'type'        => $data['license_type'] ?? null,
            'expiry'      => $expiry,
            'name'        => $data['person']['full_name'] ?? null,
            'national_id' => $data['national_id'] ?? null,
        ];
    }
}
