<?php

namespace App\Http\Controllers\Citizen;

use App\Exceptions\RegistryUnavailable;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\DriverSync;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// FR-05: ربط الهوية وجلب الرخصة والمركبات
class IdentityController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if ($request->user()->isDriver()) {
            return redirect()->route('driver.vehicles.index');
        }

        return view('citizen.identity.create');
    }

    public function store(Request $request, DriverSync $sync): RedirectResponse
    {
        if ($request->user()->isDriver()) {
            return redirect()->route('driver.vehicles.index');
        }

        $data = $request->validate([
            'national_id'    => ['required', 'digits:12'],
            'license_number' => ['required', 'string', 'max:30'],
        ], ['national_id.digits' => 'الرقم الوطني يتكون من 12 رقمًا.']);

        $data['national_id']    = strtr($data['national_id'], '٠١٢٣٤٥٦٧٨٩', '0123456789');
        $data['license_number'] = strtoupper(trim($data['license_number']));

        try {
            $error = $sync->link($request->user(), $data['national_id'], $data['license_number']);
        } catch (RegistryUnavailable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if ($error) {
            return back()->withInput()->withErrors(['national_id' => $error]);
        }

        $user = $request->user()->fresh();
        $driver = $user->citizen->driver;

        AuditLog::record('identity_linked', $driver, null, ['national_id' => $driver->national_id, 'license_number' => $data['license_number']]);
        Notify::user($user->id, 'identity_linked', 'تم ربط هويتك', 'تم ربط هويتك بنجاح، ويمكنك الآن الاطلاع على رخصتك ومركباتك ومخالفاتك.');

        $count = $driver->vehicles()->count();

        return redirect()->route('driver.vehicles.index')
            ->with('success', $count
                ? "تم ربط هويتك بنجاح، وجُلبت رخصتك والمركبات المسجلة باسمك (عددها {$count})."
                : 'تم ربط هويتك بنجاح وجُلبت رخصتك. لا توجد مركبات مسجلة باسمك.');
    }
}
