<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Rules\LibyanPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// FR-04: الحقول المسموح للمستخدم يعدّلها بروحه.
// الرقم الوطني وبيانات الشرطي والرقم الوظيفي ما ينفعش يعدلها (المدير بس يعدّل بيانات الشرطي)
class ProfileUpdateRequest extends FormRequest
{
    public function rules(): array
    {
        $rules = [
            'name'  => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($this->user()->id)],
            'phone' => [$this->user()->isCitizen() ? 'required' : 'nullable', new LibyanPhone],
        ];

        if ($this->user()->isCitizen()) {
            $rules['city'] = ['nullable', 'string', 'max:100'];
        }

        return $rules;
    }
}
