<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Citizen;
use App\Models\PoliceOfficer;
use App\Models\User;
use Illuminate\Database\Seeder;

// حسابات تجريبية للتطوير والعرض — كلمة المرور للجميع: password
// كل مستخدم له سطر في users + سطر في جدول نوعه (الوراثة)
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(['email' => 'admin@traffic.test'],
            ['name' => 'مدير النظام', 'password' => 'password', 'type' => 'admin']);
        Admin::firstOrCreate(['user_id' => $admin->id], ['employee_number' => 'A-001']);

        // مدير ثانٍ: المدراء أكثر من واحد، وأول من يستلم البلاغ يعالجه
        $admin2 = User::firstOrCreate(['email' => 'admin2@traffic.test'],
            ['name' => 'مدير النظام 2', 'password' => 'password', 'type' => 'admin']);
        Admin::firstOrCreate(['user_id' => $admin2->id], ['employee_number' => 'A-002']);

        $police = User::firstOrCreate(['email' => 'police@traffic.test'],
            ['name' => 'شرطي المرور', 'password' => 'password', 'type' => 'police']);
        PoliceOfficer::firstOrCreate(['user_id' => $police->id],
            ['badge_number' => 'P-1001', 'rank' => 'ملازم', 'station' => 'طرابلس المركز']);

        // شرطي ثانٍ في منطقة أخرى لتجربة اقتراح الشرطي الأقرب عند الإسناد
        $police2 = User::firstOrCreate(['email' => 'police2@traffic.test'],
            ['name' => 'شرطي تاجوراء', 'password' => 'password', 'type' => 'police']);
        PoliceOfficer::firstOrCreate(['user_id' => $police2->id],
            ['badge_number' => 'P-1002', 'rank' => 'رقيب', 'station' => 'تاجوراء']);

        $citizen = User::firstOrCreate(['email' => 'citizen@traffic.test'],
            ['name' => 'مواطن تجريبي', 'password' => 'password', 'type' => 'citizen']);
        Citizen::firstOrCreate(['user_id' => $citizen->id], ['city' => 'طرابلس']);
        // يصبح سائقًا بعد ربط هويته من داخل الموقع (FR-05):
        // الرقم الوطني 119900000001 + رقم الرخصة LY-100001
    }
}
