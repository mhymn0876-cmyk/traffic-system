<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// نسخة محلية من المركبات المجلوبة من منظومة التسجيل (FR-05، FR-06، FR-10)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            // فارغ إذا لم يسجل المالك في الموقع بعد؛ يُربط عند ربط هويته
            $table->foreignId('owner_id')->nullable()->constrained('drivers', 'user_id')->nullOnDelete();
            $table->string('owner_national_id', 20)->index();
            $table->string('plate_number', 20)->unique();
            $table->string('make', 50);
            $table->string('model', 50);
            $table->string('color', 30)->nullable();
            $table->unsignedSmallInteger('manufacture_year')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
