<?php

namespace App\Http\Controllers\Police;

use App\Exceptions\RegistryUnavailable;
use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use App\Models\ViolationType;
use App\Services\LicenseCheck;
use App\Services\VehicleLookup;
use Illuminate\Http\Request;
use Illuminate\View\View;

// FR-15: الاستعلام عن المركبة والسائق — صفحة واحدة فيها كل ما يحتاجه الشرطي عند التوقيف
class VehicleController extends Controller
{
    public function index(Request $request, VehicleLookup $lookup, LicenseCheck $licenses): View
    {
        $plate = trim((string) $request->query('plate'));
        $vehicle = null;
        $isNew = $offline = false;
        $ownerName = $error = $license = null;

        if ($plate !== '') {
            try {
                [$vehicle, $isNew, $offline, $ownerName] = $lookup->find($plate);
                if (! $vehicle) {
                    $error = 'اللوحة «'.VehicleLookup::normalize($plate).'» غير مسجلة في منظومة تسجيل المركبات. تأكد من الرقم.';
                }
            } catch (RegistryUnavailable $e) {
                $error = $e->getMessage();
            }
        }

        if ($vehicle) {
            $vehicle->load(['owner.user', 'activeImpoundment']);

            // من يقود المركبة؟ المالك (من رقمه الوطني) أو سائق آخر (برقم رخصته)
            $driver = $request->query('driver');
            if ($driver === 'owner') {
                $license = $licenses->byNationalId($vehicle->owner_national_id) + ['who' => 'owner'];
            } elseif ($driver === 'other' && $request->filled('license')) {
                $license = $licenses->byNumber($request->query('license')) + ['who' => 'other'];
            }
        }

        $due = $vehicle ? $vehicle->dueViolations()->with(['type', 'officer.user'])->orderBy('due_date')->get() : collect();
        $types = ViolationType::orderBy('name')->get();

        // أنواع المخالفات المقترحة للأوراق المنتهية
        $suggested = [];
        if ($vehicle) {
            foreach (array_keys($vehicle->expiredDocuments()) as $field) {
                $id = $types->firstWhere('name', config("traffic.document_violation_types.$field"))?->id;
                if ($id) $suggested[] = $id;
            }
        }

        // أسباب الحجز المتاحة الآن
        $reasons = [];
        if ($vehicle && ! $vehicle->activeImpoundment) {
            if ($license && $license['status'] === 'expired') $reasons[] = 'expired_license';
            if ($license && $license['status'] === 'not_found') $reasons[] = 'no_license';
            if ($due->contains('status', 'expired')) $reasons[] = 'unpaid_violation';
        }

        $ownerName ??= $vehicle?->owner?->user?->name;

        return view('police.vehicles.index', compact('plate', 'vehicle', 'isNew', 'offline', 'ownerName', 'error', 'license', 'due', 'types', 'suggested', 'reasons'));
    }
}
