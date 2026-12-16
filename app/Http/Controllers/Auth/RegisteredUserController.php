<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Citizen;
use App\Models\User;
use App\Rules\LibyanPhone;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

// FR-01: إنشاء حساب. أي شخص يسجّل يصير مواطن (users + citizens)
class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'phone'    => ['required', new LibyanPhone],
            'city'     => ['nullable', 'string', 'max:100'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name'     => $data['name'],
                'email'    => $data['email'],
                'phone'    => LibyanPhone::normalize($data['phone']),
                'password' => $data['password'], // يتشفّر تلقائيًا (cast hashed في User)
                'type'     => 'citizen',
            ]);

            Citizen::create(['user_id' => $user->id, 'city' => $data['city'] ?? null]);

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);

        AuditLog::record('user_registered', $user, null, ['email' => $user->email]);

        return redirect()->route('citizen.dashboard')->with('success', 'تم إنشاء حسابك بنجاح. مرحبًا بك!');
    }
}
