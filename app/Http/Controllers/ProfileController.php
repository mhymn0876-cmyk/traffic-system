<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\AuditLog;
use App\Rules\LibyanPhone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// FR-04: عرض بيانات الحساب وتعديل المسموح منها
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user()->load(['citizen.driver.drivingLicense', 'policeOfficer', 'admin']);

        return view('profile.edit', compact('user'));
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();
        $data['phone'] = LibyanPhone::normalize($data['phone'] ?? null);

        $old = [];
        $new = [];

        foreach (['name', 'email', 'phone'] as $field) {
            if ($user->{$field} != $data[$field]) {
                $old[$field] = $user->{$field};
                $new[$field] = $data[$field];
            }
        }

        $user->fill(collect($data)->only(['name', 'email', 'phone'])->all());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($user->isCitizen() && array_key_exists('city', $data) && $user->citizen && $user->citizen->city != $data['city']) {
            $old['city'] = $user->citizen->city;
            $new['city'] = $data['city'];
            $user->citizen->update(['city' => $data['city']]);
        }

        if ($new) {
            AuditLog::record('profile_updated', $user, $old, $new);
        }

        return redirect()->route('profile.edit')->with('success', 'تم حفظ بياناتك.');
    }
}
