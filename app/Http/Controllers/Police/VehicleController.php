<?php

namespace App\Http\Controllers\Police;

use App\Exceptions\RegistryUnavailable;
use App\Http\Controllers\Controller;
use App\Models\Report;
use App\Models\Vehicle;
use App\Models\Violation;
use App\Models\ViolationType;
use App\Services\LicenseCheck;
use App\Services\VehicleLookup;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

// FR-15: الاستعلام عن المركبة والسائق — صفحة واحدة فيها كل ما يحتاجه الشرطي عند التوقيف
class VehicleController extends Controller
{
    public function index(Request $request, VehicleLookup $lookup, LicenseCheck $licenses): View|RedirectResponse
    {
        $plate = trim((string) $request->query('plate'));
        $vehicle = null;
        $isNew = $offline = $unregistered = false;
        $ownerName = $error = $license = null;

        // نفس الخانة تقبل الرقم المرجعي لمخالفة (VL-...) أو بلاغ (RP-...)
        if (preg_match('/^(VL|RP)-\d{4}-\d+$/i', $plate, $m)) {
            $ref = strtoupper($plate);
            if (strtoupper($m[1]) === 'VL') {
                $violation = Violation::where('reference_no', $ref)->first();
                if ($violation) {
                    return redirect()->route('police.violations.show', $violation);
                }
            } else {
                $report = Report::where('reference_no', $ref)->first();
                if ($report && (int) $report->assigned_officer_id === (int) $request->user()->id) {
                    return redirect()->route('police.reports.show', $report);
                }
                if ($report) {
                    $error = "البلاغ {$ref} موجود لكنه غير محال إليك، فلا يمكنك فتحه.";
                }
            }
            $error ??= "لا يوجد سجل بالرقم المرجعي «{$ref}».";
            $plate = '';
        }

        if ($plate !== '') {
            try {
                [$vehicle, $isNew, $offline, $ownerName, $unregistered] = $lookup->find($plate);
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
            // لو اللوحة مش في المنظومة، الرقم الوطني المحفوظ عندنا ما نعتمدوش عليه
            if ($driver === 'owner' && ! $unregistered) {
                $license = $licenses->byNationalId($vehicle->owner_national_id) + ['who' => 'owner'];
            } elseif ($driver === 'other' && $request->filled('license')) {
                $license = $licenses->byNumber($request->query('license')) + ['who' => 'other'];
            }
        }

        $due = $vehicle ? $vehicle->dueViolations()->with(['type', 'officer.user'])->orderBy('due_date')->get() : collect();
        $types = ViolationType::orderBy('name')->get();

        // أنواع المخالفات المقترحة، والأنواع المقفولة مع سبب القفل [id => السبب]
        $suggested = $locked = [];
        if ($vehicle && ! $unregistered) {
            // أوراق المركبة: المنتهية مقترحة، والسارية مقفولة (إلا لو المنظومة ما تردش)
            foreach (config('traffic.document_violation_types') as $field => $name) {
                $id = $types->firstWhere('name', $name)?->id;
                if (! $id) continue;
                $st = $vehicle->documentStatus($field);
                if ($st === 'expired') {
                    $suggested[] = $id;
                } elseif (! $offline && $vehicle->{$field}) {
                    $locked[$id] = 'الورقة سارية حتى '.$vehicle->{$field}->format('Y-m-d');
                }
            }

            // رخصة القيادة: النوع يتفعل فقط لو الرخصة منتهية (أو المنظومة ما تردش)
            if ($id = $types->firstWhere('name', config('traffic.license_violation_type'))?->id) {
                $st = $license['status'] ?? null;
                if ($st === 'expired') {
                    $suggested[] = $id;
                } elseif ($st !== 'unavailable') {
                    $locked[$id] = match ($st) {
                        'valid'     => 'الرخصة سارية حتى '.$license['expiry']->format('Y-m-d'),
                        'not_found' => 'لا توجد رخصة قيادة',
                        default     => 'تحقق من رخصة السائق أولًا',
                    };
                }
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

        return view('police.vehicles.index', compact('plate', 'vehicle', 'isNew', 'offline', 'unregistered', 'ownerName', 'error', 'license', 'due', 'types', 'suggested', 'locked', 'reasons'));
    }
}
