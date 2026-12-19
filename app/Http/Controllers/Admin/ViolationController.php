<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Violation;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

// المدير: عرض المخالفة وإلغاؤها لو اتحررت غلط
class ViolationController extends Controller
{
    public function show(Violation $violation): View
    {
        $violation->load(['vehicle.owner.user', 'type', 'officer.user', 'impoundment']);
        $logs = AuditLog::with('user')->where('entity_type', 'Violation')->where('entity_id', $violation->id)->latest('created_at')->get();

        return view('violations.show', compact('violation', 'logs'));
    }

    public function cancel(Request $request, Violation $violation): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']], ['reason.required' => 'اكتب سبب الإلغاء.']);

        if (! in_array($violation->status, ['registered', 'expired'], true)) {
            return back()->with('error', 'لا يمكن إلغاء مخالفة مسددة أو ملغاة مسبقًا.');
        }

        DB::transaction(function () use ($violation, $data) {
            $old = $violation->status;
            $violation->update(['status' => 'cancelled']);

            // لو المركبة محجوزة بسببها، تتفرج تلقائيًا
            if ($violation->impoundment?->status === 'active') {
                $violation->impoundment->update(['status' => 'released', 'released_at' => now()]);
            }

            AuditLog::record('violation_cancelled', $violation, ['status' => $old], ['status' => 'cancelled', 'reason' => $data['reason']]);

            Notify::user($violation->vehicle?->owner_id, 'violation_cancelled', 'تم إلغاء مخالفة',
                "تم إلغاء المخالفة رقم {$violation->reference_no}. السبب: {$data['reason']}", 'violation', $violation->id);
            Notify::user($violation->officer_id, 'violation_cancelled', 'ألغى المدير مخالفة حررتها',
                "المخالفة {$violation->reference_no} أُلغيت. السبب: {$data['reason']}", 'violation', $violation->id);
        });

        return back()->with('success', 'تم إلغاء المخالفة.');
    }
}
