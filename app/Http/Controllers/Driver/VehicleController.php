<?php

namespace App\Http\Controllers\Driver;

use App\Exceptions\RegistryUnavailable;
use App\Http\Controllers\Controller;
use App\Services\DriverSync;
use Illuminate\Http\Request;
use Illuminate\View\View;

// FR-06: الرخصة والمركبات. تتحدث من منظومة التسجيل كل ما تنفتح، ولو المنظومة طايحة تنعرض النسخة المحفوظة
class VehicleController extends Controller
{
    public function index(Request $request, DriverSync $sync): View
    {
        $driver = $request->user()->citizen->driver;

        $offline = false;
        try {
            $sync->refresh($driver);
        } catch (RegistryUnavailable) {
            $offline = true;
        }

        $driver->load('drivingLicense');
        $vehicles = $driver->vehicles()
            ->withCount(['violations as due_count' => fn ($q) => $q->whereIn('status', ['registered', 'expired'])])
            ->with('activeImpoundment')
            ->orderBy('plate_number')->get();

        return view('driver.vehicles.index', compact('driver', 'vehicles', 'offline'));
    }
}
