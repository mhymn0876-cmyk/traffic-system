<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// «القيادة دون رخصة» صارت «عدم حمل رخصة القيادة»: مخالفة عادية لسائق ما عندهش الرخصة معاه وقت التوقيف
return new class extends Migration
{
    public function up(): void
    {
        DB::table('violation_types')->where('name', 'القيادة دون رخصة')->update(['name' => 'عدم حمل رخصة القيادة']);

        // على قاعدة موجودة فقط (التنصيب الجديد يضيفه ViolationTypeSeeder)
        if (DB::table('violation_types')->exists() && ! DB::table('violation_types')->where('name', 'عدم حمل رخصة القيادة')->exists()) {
            DB::table('violation_types')->insert([
                'name' => 'عدم حمل رخصة القيادة', 'fine_amount' => 200,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('violation_types')->where('name', 'عدم حمل رخصة القيادة')->update(['name' => 'القيادة دون رخصة']);
    }
};
