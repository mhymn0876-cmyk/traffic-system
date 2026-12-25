<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// إحالة البلاغ إلى جهاز الأشغال العامة (جهة خارجية بالاسم فقط، بدون حسابات)
// فارغ = البلاغ ما تحالش للأشغال. مع assigned_officer_id = محال للمرور والأشغال معًا
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dateTime('public_works_referred_at')->nullable()->after('assigned_officer_id');
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropColumn('public_works_referred_at');
        });
    }
};
