<?php

namespace App\Http\Controllers\Police;

use App\Http\Controllers\Controller;
use App\Support\Treasury;
use Illuminate\Http\Request;
use Illuminate\View\View;

// الخزينة اليومية للشرطي: كل المبالغ النقدية اللي استلمها في يوم معيّن.
// آخر اليوم المبلغ اللي معاه لازم يطابق الإجمالي هنا.
class TreasuryController extends Controller
{
    public function index(Request $request): View
    {
        $date     = Treasury::date($request->query('date'));
        $payments = Treasury::payments($date, $request->user()->id);
        $total    = Treasury::total($payments);

        return view('police.treasury.index', compact('date', 'payments', 'total'));
    }
}
