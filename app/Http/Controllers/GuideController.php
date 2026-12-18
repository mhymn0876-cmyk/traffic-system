<?php

namespace App\Http\Controllers;

use App\Models\ViolationType;
use Illuminate\Http\Request;
use Illuminate\View\View;

// الإرشادات: دليل استخدام حسب نوع المستخدم + إرشادات مرورية + جدول المخالفات والغرامات
class GuideController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $role = match (true) {
            $user->isAdmin()  => 'admin',
            $user->isPolice() => 'police',
            $user->isDriver() => 'driver',
            default           => 'citizen',
        };

        $violationTypes = ViolationType::orderBy('fine_amount')->get();

        return view('guide.index', compact('role', 'violationTypes'));
    }
}
