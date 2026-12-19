<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

// رقم هاتف ليبي: 091 / 092 / 093 / 094 / 095 وبعدها 7 أرقام
// ويقبل الصيغة الدولية +21891xxxxxxx أو 0021891xxxxxxx
class LibyanPhone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^09[1-5]\d{7}$/', self::normalize($value))) {
            $fail('يجب أن يكون رقم الهاتف رقمًا ليبيًا صحيحًا، مثل 0912345678.');
        }
    }

    // يخزّن كل الأرقام بنفس الصيغة: 09xxxxxxxx
    public static function normalize(?string $phone): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }

        $digits = preg_replace('/\D/', '', strtr($phone, '٠١٢٣٤٥٦٧٨٩', '0123456789'));

        if (str_starts_with($digits, '00218')) {
            $digits = '0'.substr($digits, 5);
        } elseif (str_starts_with($digits, '218')) {
            $digits = '0'.substr($digits, 3);
        }

        return $digits;
    }
}
