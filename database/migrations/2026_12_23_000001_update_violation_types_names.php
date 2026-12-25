<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// «انتهاء رخصة المركبة» كانت تتلخبط مع رخصة القيادة، فصار اسمها «انتهاء ترخيص المركبة»
// وأضفنا نوع «انتهاء رخصة القيادة» (يتفعل فقط لما تكون رخصة السائق منتهية)
return new class extends Migration
{
    public function up(): void
    {
        DB::table('violation_types')->where('name', 'انتهاء رخصة المركبة')->update(['name' => 'انتهاء ترخيص المركبة']);

        // على قاعدة موجودة فقط (التنصيب الجديد يضيفه ViolationTypeSeeder بترتيبه)
        if (DB::table('violation_types')->exists() && ! DB::table('violation_types')->where('name', 'انتهاء رخصة القيادة')->exists()) {
            DB::table('violation_types')->insert([
                'name' => 'انتهاء رخصة القيادة', 'fine_amount' => 100,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('violation_types')->where('name', 'انتهاء ترخيص المركبة')->update(['name' => 'انتهاء رخصة المركبة']);
    }
};
