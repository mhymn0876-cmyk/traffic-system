<?php

namespace App\Services;

use App\Models\Driver;
use App\Models\DrivingLicense;
use App\Models\Vehicle;
use App\Models\User;
use Illuminate\Support\Facades\DB;

// ربط الهوية (FR-05) وتحديث الرخصة والمركبات من منظومة التسجيل (FR-06)
class DriverSync
{
    public function __construct(private RegistryClient $registry) {}

    // يرجع null عند النجاح، أو رسالة الخطأ
    public function link(User $user, string $nationalId, string $licenseNumber): ?string
    {
        if (Driver::where('national_id', $nationalId)->exists()) {
            return 'هذا الرقم الوطني مرتبط بحساب آخر في النظام.';
        }
        if (DrivingLicense::where('license_number', $licenseNumber)->exists()) {
            return 'رقم الرخصة هذا مرتبط بحساب آخر في النظام.';
        }

        $data = $this->registry->verify($nationalId, $licenseNumber); // يرمي RegistryUnavailable
        if (! $data || empty($data['valid'])) {
            return 'الرقم الوطني ورقم الرخصة غير متطابقين مع بيانات منظومة تسجيل المركبات.';
        }

        $vehicles = $this->registry->vehiclesOf($nationalId);

        DB::transaction(function () use ($user, $nationalId, $data, $vehicles) {
            Driver::create(['user_id' => $user->id, 'national_id' => $nationalId]);

            DrivingLicense::create([
                'driver_id'      => $user->id,
                'license_number' => $data['license']['license_number'],
                'license_type'   => $data['license']['license_type'],
                'expiry_date'    => $data['license']['expiry_date'],
                'synced_at'      => now(),
            ]);

            $this->syncVehicles($user->id, $nationalId, $vehicles);
        });

        return null;
    }

    // تحديث الرخصة والمركبات عند فتح صفحة السائق. يرمي RegistryUnavailable لو المنظومة ما ردّتش
    public function refresh(Driver $driver): void
    {
        $license = $driver->drivingLicense;
        $data = $license ? $this->registry->verify($driver->national_id, $license->license_number) : null;
        $vehicles = $this->registry->vehiclesOf($driver->national_id);

        DB::transaction(function () use ($driver, $license, $data, $vehicles) {
            if ($license && $data && ! empty($data['valid'])) {
                $license->update([
                    'license_type' => $data['license']['license_type'],
                    'expiry_date'  => $data['license']['expiry_date'],
                    'synced_at'    => now(),
                ]);
            }

            $this->syncVehicles($driver->user_id, $driver->national_id, $vehicles);
        });
    }

    // المركبات حسب المنظومة: تنحفظ أو تتحدث وتنربط بالسائق،
    // والمركبات اللي ما عادتش باسمه في المنظومة تنفك عنه
    private function syncVehicles(int $driverId, string $nationalId, array $vehicles): void
    {
        $plates = [];

        foreach ($vehicles as $v) {
            $plates[] = $v['plate_number'];

            Vehicle::updateOrCreate(['plate_number' => $v['plate_number']], [
                'owner_id'          => $driverId,
                'owner_national_id' => $nationalId,
                'make'              => $v['make'],
                'model'             => $v['model'],
                'color'             => $v['color'] ?? null,
                'manufacture_year'  => $v['manufacture_year'] ?? null,
                'registration_expiry' => $v['registration_expiry'] ?? null,
                'inspection_expiry'   => $v['inspection_expiry'] ?? null,
                'insurance_company'   => $v['insurance_company'] ?? null,
                'insurance_expiry'    => $v['insurance_expiry'] ?? null,
                'road_tax_expiry'     => $v['road_tax_expiry'] ?? null,
                'synced_at'         => now(),
            ]);
        }

        Vehicle::where('owner_id', $driverId)->whereNotIn('plate_number', $plates)->update(['owner_id' => null]);
    }
}
