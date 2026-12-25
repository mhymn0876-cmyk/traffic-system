<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// نوع مخالفة «القيادة دون رخصة»: يتفعل فقط لما السائق ما عندهوش رخصة في منظومة التسجيل
return new class extends Migration
{
    public function up(): void
    {
        // على قاعدة موجودة فقط (التنصيب الجديد يضيفه ViolationTypeSeeder بترتيبه)
        if (DB::table('violation_types')->exists() && ! DB::table('violation_types')->where('name', 'القيادة دون رخصة')->exists()) {
            DB::table('violation_types')->insert([
                'name' => 'القيادة دون رخصة', 'fine_amount' => 200,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
    }
};
