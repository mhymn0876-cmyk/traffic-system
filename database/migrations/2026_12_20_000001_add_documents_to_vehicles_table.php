<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// أوراق المركبة (نسخة محفوظة من منظومة التسجيل): الترخيص والفحص الفني والتأمين والدمغة
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->date('registration_expiry')->nullable()->after('manufacture_year'); // الترخيص
            $table->date('inspection_expiry')->nullable()->after('registration_expiry'); // الفحص الفني
            $table->string('insurance_company', 100)->nullable()->after('inspection_expiry');
            $table->date('insurance_expiry')->nullable()->after('insurance_company');     // التأمين
            $table->date('road_tax_expiry')->nullable()->after('insurance_expiry');       // الدمغة
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn(['registration_expiry', 'inspection_expiry', 'insurance_company', 'insurance_expiry', 'road_tax_expiry']);
        });
    }
};
