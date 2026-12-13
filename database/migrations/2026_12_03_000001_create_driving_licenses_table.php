<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// نسخة محلية من رخصة القيادة المجلوبة من منظومة التسجيل (FR-05، FR-06)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('driving_licenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->unique()->constrained('drivers', 'user_id')->cascadeOnDelete(); // رخصة واحدة لكل سائق
            $table->string('license_number', 30)->unique();
            $table->string('license_type', 50);
            $table->date('expiry_date');
            $table->timestamp('synced_at')->nullable(); // آخر مزامنة مع منظومة التسجيل
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driving_licenses');
    }
};
