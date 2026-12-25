<?php

namespace App\Support;

// الأسماء العربية والألوان لكل الحالات والإجراءات، في مكان واحد تستخدمه كل الصفحات
class Labels
{
    public const REPORT_STATUS_COLORS = [
        'new' => 'blue', 'under_review' => 'amber', 'forwarded' => 'purple',
        'accepted' => 'green', 'rejected' => 'red', 'closed' => 'slate',
    ];

    // أيقونة ولون لكل نوع بلاغ
    public const REPORT_TYPE_STYLE = [
        'accident'          => ['warning', 'bg-red-50 text-red-600 ring-red-100'],
        'road_damage'       => ['map', 'bg-amber-50 text-amber-600 ring-amber-100'],
        'broken_signal'     => ['signal', 'bg-purple-50 text-purple-600 ring-purple-100'],
        'congestion'        => ['clock', 'bg-blue-50 text-blue-600 ring-blue-100'],
        'abandoned_vehicle' => ['truck', 'bg-slate-100 text-slate-600 ring-slate-200'],
        'obstacle'          => ['ban', 'bg-orange-50 text-orange-600 ring-orange-100'],
    ];

    public const VIOLATION_STATUSES = [
        'registered' => 'غير مسددة', 'paid' => 'مسددة', 'expired' => 'انتهت مدتها', 'cancelled' => 'ملغاة',
    ];

    public const VIOLATION_STATUS_COLORS = [
        'registered' => 'amber', 'paid' => 'green', 'expired' => 'red', 'cancelled' => 'slate',
    ];

    public const IMPOUND_STATUSES = ['active' => 'محجوزة', 'released' => 'مُفرج عنها'];

    public const USER_TYPES = ['citizen' => 'مواطن', 'police' => 'شرطي', 'admin' => 'مدير'];

    // أسماء الإجراءات في سجل الإجراءات (FR-14)
    public const AUDIT_ACTIONS = [
        'login'                  => 'تسجيل دخول',
        'logout'                 => 'تسجيل خروج',
        'user_registered'        => 'إنشاء حساب مواطن',
        'user_created'           => 'إنشاء حساب',
        'user_updated'           => 'تعديل حساب',
        'user_activated'         => 'تفعيل حساب',
        'user_deactivated'       => 'إيقاف حساب',
        'profile_updated'        => 'تعديل الملف الشخصي',
        'password_changed'       => 'تغيير كلمة المرور',
        'report_created'         => 'إرسال بلاغ',
        'report_under_review'    => 'استلام بلاغ',
        'report_forwarded'       => 'إحالة بلاغ إلى شرطي',
        'report_public_works'    => 'إحالة بلاغ إلى الأشغال العامة',
        'report_accepted'        => 'قبول بلاغ',
        'report_rejected'        => 'رفض بلاغ',
        'report_closed'          => 'إغلاق بلاغ',
        'violation_created'      => 'تحرير مخالفة',
        'violation_paid'         => 'تسجيل سداد مخالفة',
        'violation_cancelled'    => 'إلغاء مخالفة',
        'violation_expired'      => 'انتهاء مدة مخالفة',
        'vehicle_impounded'      => 'حجز مركبة',
        'vehicle_released'       => 'الإفراج عن مركبة',
        'identity_linked'        => 'ربط الهوية',
    ];

    public const AUDIT_ENTITIES = [
        'User' => 'حساب', 'Report' => 'بلاغ', 'Violation' => 'مخالفة', 'Vehicle' => 'مركبة',
        'Impoundment' => 'حجز', 'Driver' => 'سائق',
    ];

    // أسماء الحقول داخل تفاصيل سجل الإجراءات
    public const FIELDS = [
        'name' => 'الاسم', 'email' => 'البريد', 'phone' => 'الهاتف', 'city' => 'المدينة', 'type' => 'النوع',
        'is_active' => 'مفعّل', 'password' => 'كلمة المرور', 'badge_number' => 'الرقم العسكري', 'rank' => 'الرتبة',
        'national_id' => 'الرقم الوطني', 'license_number' => 'رقم الرخصة', 'station' => 'المركز', 'employee_number' => 'الرقم الوظيفي', 'status' => 'الحالة', 'handled_by' => 'المدير',
        'assigned_officer_id' => 'الشرطي', 'decision_note' => 'سبب القرار', 'reason' => 'السبب',
        'plate_number' => 'اللوحة', 'driver_license_number' => 'رخصة السائق', 'released_to' => 'المستلم', 'receipt_number' => 'رقم الإيصال', 'paid_amount' => 'المبلغ المدفوع', 'location' => 'المكان', 'fine' => 'الغرامة', 'reference_no' => 'الرقم المرجعي', 'public_works_referred_at' => 'الإحالة إلى الأشغال العامة', 'latitude' => 'خط العرض', 'longitude' => 'خط الطول',
    ];

    public static function reportStatus(string $status): string
    {
        return config('traffic.report_statuses')[$status] ?? $status;
    }

    public static function reportType(string $type): string
    {
        return config('traffic.report_types')[$type] ?? $type;
    }

    public static function action(string $action): string
    {
        return self::AUDIT_ACTIONS[$action] ?? $action;
    }

    // قيمة مقروءة لحقل في سجل الإجراءات
    public static function value(string $field, mixed $value): string
    {
        return match (true) {
            $value === null || $value === ''      => '—',
            is_bool($value)                        => $value ? 'نعم' : 'لا',
            in_array($field, ['handled_by', 'assigned_officer_id', 'user_id'], true)
                                                   => \App\Models\User::find($value)?->name ?? "#{$value}",
            $field === 'reason'                    => \App\Models\Impoundment::REASONS[$value] ?? (string) $value,
            $field === 'status'                    => config('traffic.report_statuses')[$value] ?? self::VIOLATION_STATUSES[$value] ?? (string) $value,
            $field === 'type'                      => self::USER_TYPES[$value] ?? config('traffic.report_types')[$value] ?? (string) $value,
            is_array($value)                       => json_encode($value, JSON_UNESCAPED_UNICODE),
            default                                => (string) $value,
        };
    }
}
