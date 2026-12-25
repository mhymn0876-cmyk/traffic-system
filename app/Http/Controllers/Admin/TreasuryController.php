<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Treasury;
use Illuminate\Http\Request;
use Illuminate\View\View;

// المدير يطّلع على خزائن الشرطة اليومية (قراءة فقط، بدون أي إجراء)
class TreasuryController extends Controller
{
    public function index(Request $request): View
    {
        $date     = Treasury::date($request->query('date'));
        $payments = Treasury::payments($date);
        $total    = Treasury::total($payments);

        $officers = User::with('policeOfficer')->whereIn('id', $payments->pluck('officer_id')->unique())->get()->keyBy('id');
        $groups   = $payments->groupBy('officer_id')
            ->map(fn ($list, $id) => ['officer' => $officers[$id] ?? null, 'payments' => $list, 'total' => Treasury::total($list)])
            ->sortByDesc('total')->values();

        return view('admin.treasury.index', compact('date', 'groups', 'total', 'payments'));
    }
}
