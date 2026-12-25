<?php

namespace Database\Seeders;

use App\Models\Impoundment;
use App\Models\Report;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Violation;
use App\Models\ViolationType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// بيانات تجريبية لتجربة صفحات المدير قبل ما تكتمل صفحات المواطن والشرطي:
// 8 بلاغات بكل الحالات، ومركبة ومخالفتين، وتنبيهات وسجل إجراءات.
// التشغيل (بعد UserSeeder وViolationTypeSeeder):
//   php artisan db:seed --class=DemoDataSeeder
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $citizen = User::where('email', 'citizen@traffic.test')->firstOrFail();
        $admin   = User::where('email', 'admin@traffic.test')->firstOrFail();
        $admin2  = User::where('email', 'admin2@traffic.test')->firstOrFail();
        $police  = User::where('email', 'police@traffic.test')->firstOrFail();

        if (Report::where('reporter_id', $citizen->id)->exists()) {
            $this->command?->warn('البيانات التجريبية موجودة مسبقًا.');
            return;
        }

        // [النوع، المنطقة، الموقع، الوصف، منذ كم دقيقة، الحالة، المدير، الشرطي، سبب القرار]
        $reports = [
            ['road_damage',       'طرابلس المركز', 'شارع عمر المختار قرب الجامع', 'حفرة كبيرة في وسط الطريق تسببت في أضرار للسيارات.', 190,  'new',          null,    null,    null],
            ['accident',          'تاجوراء',        'الطريق الساحلي، جزيرة الدوران', 'تصادم بين سيارتين دون إصابات، والطريق مغلق جزئيًا.', 25,   'new',          null,    null,    null],
            ['broken_signal',     'جنزور',          'تقاطع شارع الدراسات العليا',    'الإشارة الضوئية متوقفة عن العمل منذ الصباح.',                        70,   'new',          null,    null,    null],
            ['obstacle',          'جنزور',          'الطريق الساحلي قرب جسر جنزور',  'حجارة وأتربة على الطريق بعد سقوط حمولة شاحنة.',                     40,   'new',          null,    null,    null],
            ['abandoned_vehicle', 'عين زارة',       'أمام مدرسة الشهداء',            'سيارة دون لوحات متوقفة منذ أكثر من أسبوع.',              600,  'under_review', $admin,  null,    null],
            ['accident',          'طرابلس المركز', 'شارع الجمهورية',                'حادث بين دراجة نارية وسيارة، يستدعي حضور دورية.',           1500, 'forwarded',    $admin,  $police, null],
            ['road_damage',       'سوق الجمعة',     'طريق الشط',                     'هبوط في الأسفلت على الجانب الأيمن.',                            3000, 'accepted',     $admin2, null,    'تم إبلاغ جهاز الطرق وجدولة الصيانة.'],
            ['congestion',        'طرابلس المركز', 'ميدان الشهداء',                 'ازدحام شديد وقت الذروة.',                                4400, 'rejected',     $admin,  null,    'ازدحام معتاد في وقت الذروة ولا يستدعي التدخل.'],
            ['broken_signal',     'تاجوراء',        'تقاطع سوق الثلاثاء',            'الإشارة تعطي اللون الأخضر للاتجاهين معًا.',                          8000, 'closed',       $admin2, null,    'تم إصلاح الإشارة.'],
        ];

        $flow = [
            'new'          => ['new'],
            'under_review' => ['new', 'under_review'],
            'forwarded'    => ['new', 'under_review', 'forwarded'],
            'accepted'     => ['new', 'under_review', 'accepted'],
            'rejected'     => ['new', 'under_review', 'rejected'],
            'closed'       => ['new', 'under_review', 'accepted', 'closed'],
        ];
        $notes = [
            'new' => 'أرسل المواطن البلاغ', 'under_review' => 'استلم مدير النظام البلاغ',
            'forwarded' => 'أُحيل البلاغ إلى شرطي للنزول الميداني', 'closed' => 'أُغلق البلاغ',
        ];

        // إحداثيات تقريبية لكل منطقة (لعرض الموقع على الخريطة)
        $coords = [
            'طرابلس المركز' => [32.8925, 13.1802], 'تاجوراء' => [32.8817, 13.3500], 'جنزور' => [32.8167, 13.0167],
            'عين زارة' => [32.8000, 13.2500], 'سوق الجمعة' => [32.9000, 13.2333],
        ];

        foreach ($reports as $n => [$type, $area, $location, $description, $minutes, $status, $handler, $officer, $decision]) {
            $created = now()->subMinutes($minutes);
            [$lat, $lng] = $coords[$area];

            $report = Report::create([
                'reference_no'        => Report::nextReference(),
                'reporter_id'         => $citizen->id,
                'handled_by'          => $handler?->id,
                'assigned_officer_id' => $officer?->id,
                'type'                => $type,
                'description'         => $description,
                'area'                => $area,
                'location'            => $location,
                'latitude'            => $lat + 0.0013 * $n,
                'longitude'           => $lng + 0.0011 * $n,
                'occurred_at'         => $created->copy()->subMinutes(15),
                'status'              => $status,
                'decision_note'       => $decision,
            ]);
            $report->forceFill(['created_at' => $created, 'updated_at' => $created->copy()->addMinutes(20 * (count($flow[$status]) - 1))])->saveQuietly();

            $previous = null;
            foreach ($flow[$status] as $step => $state) {
                $at = $created->copy()->addMinutes(20 * $step);
                DB::table('report_status_history')->insert([
                    'report_id' => $report->id, 'old_status' => $previous, 'new_status' => $state,
                    'note' => $notes[$state] ?? $decision, 'created_at' => $at,
                ]);
                if ($state !== 'new') {
                    DB::table('audit_logs')->insert([
                        'user_id' => $state === 'forwarded' || $state === 'closed' ? $handler?->id : $handler?->id,
                        'action' => "report_{$state}", 'entity_type' => 'Report', 'entity_id' => $report->id,
                        'old_values' => json_encode(['status' => $previous]), 'new_values' => json_encode(['status' => $state], JSON_UNESCAPED_UNICODE),
                        'ip_address' => '127.0.0.1', 'created_at' => $at,
                    ]);
                }
                $previous = $state;
            }
        }

        // تنبيهات للمدراء عن البلاغات الجديدة
        foreach (Report::unhandled()->get() as $report) {
            foreach ([$admin, $admin2] as $a) {
                DB::table('notifications')->insert([
                    'user_id' => $a->id, 'type' => 'report_new', 'title' => 'بلاغ جديد',
                    'message' => "وصل بلاغ جديد رقم {$report->reference_no} في منطقة {$report->area}.",
                    'related_type' => 'report', 'related_id' => $report->id,
                    'created_at' => $report->created_at, 'updated_at' => $report->created_at,
                ]);
            }
        }

        // مركبة ومخالفتين للبحث (المالك لسه ما ربطش هويته)
        $vehicle = Vehicle::firstOrCreate(['plate_number' => '5-100001'], [
            'owner_national_id' => '119900000001', 'make' => 'تويوتا', 'model' => 'كامري',
            'color' => 'أبيض', 'manufacture_year' => 2019, 'synced_at' => now(),
        ]);

        $types = ViolationType::orderBy('id')->get();

        if ($types->isNotEmpty()) {
            Violation::create([
                'reference_no' => Violation::nextReference(), 'vehicle_id' => $vehicle->id, 'officer_id' => $police->id,
                'violation_type_id' => $types[0]->id, 'location' => 'طريق المطار', 'occurred_at' => now()->subDay(),
            ]);
            Violation::create([
                'reference_no' => Violation::nextReference(), 'vehicle_id' => $vehicle->id, 'officer_id' => $police->id,
                'violation_type_id' => $types[2]->id ?? $types[0]->id, 'location' => 'شارع النصر', 'occurred_at' => now()->subDays(6),
                'status' => 'paid', 'paid_at' => now()->subDays(4),
            ]);
        }

        $this->history($citizen, [$admin, $admin2], User::where('type', 'police')->get(), $types);

        $this->command?->info('تمت إضافة البيانات التجريبية: بلاغات ومخالفات آخر 60 يوم.');
    }

    // بيانات قديمة موزعة على آخر 60 يوم باش صفحة «التقارير» يكون فيها شي يتعرض
    private function history(User $citizen, array $admins, $police, $types): void
    {
        mt_srand(2026);
        $reportTypes = array_keys(config('traffic.report_types'));
        $areas = config('traffic.areas');
        $final = ['accepted', 'rejected', 'closed', 'closed', 'closed', 'forwarded'];

        for ($i = 0; $i < 45; $i++) {
            $created = now()->subDays(mt_rand(3, 60))->setTime(mt_rand(7, 22), mt_rand(0, 59));
            $status  = $final[array_rand($final)];
            $handler = $admins[array_rand($admins)];
            $officer = $status === 'forwarded' || ($status === 'closed' && mt_rand(0, 2) === 0) ? $police->random() : null;
            $takeAt  = $created->copy()->addMinutes(mt_rand(10, 240));

            $report = Report::create([
                'reference_no' => Report::nextReference(), 'reporter_id' => $citizen->id,
                'handled_by' => $handler->id, 'assigned_officer_id' => $officer?->id,
                'type' => $reportTypes[array_rand($reportTypes)], 'area' => $areas[array_rand($areas)],
                'location' => 'موقع تجريبي '.($i + 1), 'description' => 'بلاغ تجريبي قديم للإحصائيات.',
                'occurred_at' => $created->copy()->subMinutes(20), 'status' => $status,
                'decision_note' => in_array($status, ['accepted', 'rejected', 'closed']) ? 'قرار تجريبي.' : null,
            ]);
            $report->forceFill(['created_at' => $created, 'updated_at' => $takeAt])->saveQuietly();

            $rows = [['new', null, $created], ['under_review', 'new', $takeAt]];
            if ($officer) $rows[] = ['forwarded', 'under_review', $takeAt->copy()->addMinutes(15)];
            if ($status === 'closed') $rows[] = ['closed', $officer ? 'forwarded' : 'under_review', $takeAt->copy()->addHours(mt_rand(2, 72))];
            if (in_array($status, ['accepted', 'rejected'])) $rows[] = [$status, 'under_review', $takeAt->copy()->addHours(mt_rand(1, 24))];

            foreach ($rows as [$new, $old, $at]) {
                DB::table('report_status_history')->insert(['report_id' => $report->id, 'old_status' => $old, 'new_status' => $new, 'note' => null, 'created_at' => $at]);
            }
        }

        if ($types->isEmpty() || $police->isEmpty()) {
            return;
        }

        // المركبات التجريبية هي نفس مركبات منظومة التسجيل (نفس اللوحة والمالك والبيانات)، باش كل شي يكون متطابق.
        // 5-100001 عليها مخالفتين ثابتتين فوق، و5-100006 تبقى نظيفة للتجربة (فحص وتأمين منتهيان).
        $registry = [
            ['5-100002', '119900000001', 'هيونداي', 'النترا', 'رمادي', 2015],
            ['5-100003', '119900000002', 'كيا', 'سيراتو', 'أسود', 2021],
            ['5-100004', '119900000004', 'نيسان', 'صني', 'أحمر', 2018],
            ['5-100005', '119900000005', 'تويوتا', 'هايلكس', 'أبيض', 2020],
            ['5-100007', '119900000005', 'شيفروليه', 'كروز', 'أزرق', 2016],
        ];
        $vehicles = collect($registry)->map(fn ($r) => Vehicle::firstOrCreate(['plate_number' => $r[0]], [
            'owner_national_id' => $r[1], 'make' => $r[2], 'model' => $r[3], 'color' => $r[4], 'manufacture_year' => $r[5], 'synced_at' => now(),
        ]));

        for ($i = 0; $i < 35; $i++) {
            $created = now()->subDays(mt_rand(0, 60))->setTime(mt_rand(7, 22), mt_rand(0, 59));
            $old     = $created->lt(now()->subDays(config('traffic.violation_payment_days')));
            $status  = $old ? (mt_rand(0, 3) ? 'paid' : 'expired') : 'registered';

            $v = Violation::create([
                'reference_no' => Violation::nextReference(), 'vehicle_id' => $vehicles->random()->id,
                'officer_id' => $police->random()->id, 'violation_type_id' => $types->random()->id,
                'location' => 'طريق تجريبي', 'occurred_at' => $created, 'status' => $status,
                'paid_at' => $status === 'paid' ? $created->copy()->addDays(mt_rand(0, 2)) : null,
            ]);
            $v->forceFill(['created_at' => $created, 'updated_at' => $created, 'due_date' => $created->copy()->addDays(config('traffic.violation_payment_days'))])->saveQuietly();
        }

        // حجز: مركبة محجوزة الآن بسبب مخالفة منتهية، ومركبة سُددت مخالفتها وأُفرج عنها، ومركبة محجوزة بسبب رخصة منتهية
        $expired = Violation::where('status', 'expired')->orderBy('due_date')->get()->unique('vehicle_id')->values();
        if ($expired->count() >= 2) {
            Impoundment::create([
                'vehicle_id' => $expired[0]->vehicle_id, 'reason' => 'unpaid_violation', 'impounded_at' => $expired[0]->due_date->copy()->addDay(),
                'location' => 'حظيرة مرور طرابلس', 'status' => 'active',
            ]);
            Violation::where('vehicle_id', $expired[1]->vehicle_id)->whereIn('status', ['registered', 'expired'])
                ->update(['status' => 'paid', 'paid_at' => $expired[1]->due_date->copy()->addDays(3)]);
            Impoundment::create([
                'vehicle_id' => $expired[1]->vehicle_id, 'reason' => 'unpaid_violation', 'impounded_at' => $expired[1]->due_date->copy()->addDay(),
                'location' => 'حظيرة مرور تاجوراء', 'status' => 'released', 'released_at' => $expired[1]->due_date->copy()->addDays(3),
            ]);
        }

        $licenseCase = $vehicles->first(fn ($v) => ! $v->isImpounded());
        if ($licenseCase) {
            Impoundment::create([
                'vehicle_id' => $licenseCase->id, 'reason' => 'expired_license', 'driver_license_number' => 'LY-100003',
                'impounded_at' => now()->subHours(5), 'location' => 'حظيرة مرور جنزور', 'status' => 'active',
                'note' => 'أوقف السائق عند نقطة تفتيش ورخصته منتهية.',
            ]);
        }

        $this->receipts($police);
    }

    // كل مخالفة مسددة تاخذ إيصال ومبلغ، ويتسجل في سجل الإجراءات أن شرطيًا غير محررها استلم المبلغ.
    // من هذا تتعبى صفحة «الخزينة اليومية».
    private function receipts($police): void
    {
        $paid = Violation::with('type')->where('status', 'paid')->whereNull('receipt_number')->orderBy('paid_at')->get();
        $seq = [];

        foreach ($paid as $v) {
            $at = $v->paid_at ?? now();
            $year = $at->year;
            $seq[$year] = ($seq[$year] ?? (int) substr((string) Violation::where('receipt_number', 'like', "RC-$year-%")->max('receipt_number'), -6)) + 1;
            $collector = $police->firstWhere('id', '!=', $v->officer_id) ?? $police->first();

            $v->forceFill([
                'receipt_number' => 'RC-'.$year.'-'.str_pad((string) $seq[$year], 6, '0', STR_PAD_LEFT),
                'paid_amount'    => $v->type?->fine_amount ?? 0,
            ])->saveQuietly();

            DB::table('audit_logs')->insert([
                'user_id' => $collector->id, 'action' => 'violation_paid', 'entity_type' => 'Violation', 'entity_id' => $v->id,
                'old_values' => json_encode(['status' => 'registered']),
                'new_values' => json_encode(['status' => 'paid', 'receipt_number' => $v->receipt_number, 'paid_amount' => $v->paid_amount], JSON_UNESCAPED_UNICODE),
                'ip_address' => '127.0.0.1', 'created_at' => $at,
            ]);
        }
    }
}
