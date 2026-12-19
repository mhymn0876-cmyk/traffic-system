<?php

namespace App\Services;

use App\Exceptions\RegistryUnavailable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

// الاتصال بمنظومة تسجيل المركبات (vehicle-registry) عن طريق الـAPI
// العنوان من REGISTRY_URL في .env  ←  config('services.registry.url')
class RegistryClient
{
    // مركبة برقم اللوحة. يرجع null لو اللوحة مش مسجلة
    public function vehicle(string $plate): ?array
    {
        $response = $this->send(fn ($http) => $http->get('/vehicles/'.rawurlencode($plate)));

        return $response->successful() ? $response->json() : null;
    }

    // التحقق من الهوية (FR-05): يرجع بيانات الشخص والرخصة، أو null لو البيانات غير متطابقة
    public function verify(string $nationalId, string $licenseNumber): ?array
    {
        $response = $this->send(fn ($http) => $http->post('/verify', [
            'national_id' => $nationalId, 'license_number' => $licenseNumber,
        ]));

        return $response->successful() ? $response->json() : null;
    }

    // كل المركبات المسجلة باسم رقم وطني (FR-05، FR-06)
    public function vehiclesOf(string $nationalId): array
    {
        $response = $this->send(fn ($http) => $http->get('/persons/'.rawurlencode($nationalId).'/vehicles'));

        return $response->successful() ? $response->json() : [];
    }

    // رخصة القيادة لشخص برقمه الوطني (السائق هو المالك). null لو ما عندهش رخصة
    public function licenseOf(string $nationalId): ?array
    {
        $response = $this->send(fn ($http) => $http->get('/persons/'.rawurlencode($nationalId).'/license'));

        return $response->successful() ? $response->json() : null;
    }

    // رخصة القيادة برقمها مع اسم صاحبها (السائق شخص آخر). null لو الرقم غير موجود
    public function license(string $number): ?array
    {
        $response = $this->send(fn ($http) => $http->get('/licenses/'.rawurlencode($number)));

        return $response->successful() ? $response->json() : null;
    }

    private function send(callable $request)
    {
        $http = Http::baseUrl(rtrim(config('services.registry.url'), '/').'/api')
            ->acceptJson()
            ->timeout(config('services.registry.timeout', 5))
            ->connectTimeout(3);

        try {
            $response = $request($http);
        } catch (ConnectionException) {
            throw new RegistryUnavailable;
        }

        // 404 معناها «مش موجود» وهذا رد طبيعي، لكن 500 معناها المنظومة فيها مشكلة
        if ($response->serverError()) {
            throw new RegistryUnavailable;
        }

        return $response;
    }
}
