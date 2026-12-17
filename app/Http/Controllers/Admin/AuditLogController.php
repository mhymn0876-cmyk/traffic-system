<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

// FR-14: سجل الإجراءات — للعرض فقط، ما فيه لا تعديل ولا حذف
class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to'   => ['nullable', 'date', 'after_or_equal:from'],
        ], [], ['from' => 'من تاريخ', 'to' => 'إلى تاريخ']);

        $logs = AuditLog::query()
            ->with('user')
            ->when($request->filled('user_id'), fn ($q) => $q->where('user_id', $request->query('user_id')))
            ->when($request->filled('action'), fn ($q) => $q->where('action', $request->query('action')))
            ->when($request->filled('entity'), fn ($q) => $q->where('entity_type', $request->query('entity')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->query('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->query('to')))
            ->latest('created_at')->latest('id')
            ->paginate(20)
            ->withQueryString();

        // قوائم التصفية من البيانات الموجودة فعلًا
        $actions  = AuditLog::query()->distinct()->orderBy('action')->pluck('action');
        $entities = AuditLog::query()->distinct()->orderBy('entity_type')->pluck('entity_type');
        $users    = User::whereIn('id', AuditLog::query()->select('user_id')->whereNotNull('user_id'))->orderBy('name')->get(['id', 'name', 'type']);

        $today = AuditLog::whereDate('created_at', today())->count();

        return view('admin.audit.index', compact('logs', 'actions', 'entities', 'users', 'today'));
    }
}
