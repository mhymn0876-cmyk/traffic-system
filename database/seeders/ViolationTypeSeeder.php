<?php

namespace Database\Seeders;

use App\Models\ViolationType;
use Illuminate\Database\Seeder;

// أمثلة لأنواع المخالفات — القيم تقريبية للعرض فقط
class ViolationTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['name' => 'تجاوز السرعة المحددة',       'fine_amount' => 100],
            ['name' => 'تجاوز الإشارة الضوئية',      'fine_amount' => 150],
            ['name' => 'الوقوف في مكان ممنوع',       'fine_amount' => 50],
            ['name' => 'عدم ربط حزام الأمان',        'fine_amount' => 50],
            ['name' => 'استخدام الهاتف أثناء القيادة', 'fine_amount' => 75],
            ['name' => 'القيادة عكس الاتجاه',        'fine_amount' => 200],
            ['name' => 'انتهاء رخصة المركبة',        'fine_amount' => 100], // الترخيص
            ['name' => 'انتهاء الفحص الفني',         'fine_amount' => 80],
            ['name' => 'انتهاء التأمين',             'fine_amount' => 150],
            ['name' => 'انتهاء الدمغة',              'fine_amount' => 50],
        ];

        foreach ($types as $t) {
            ViolationType::firstOrCreate(['name' => $t['name']], $t);
        }
    }
}
