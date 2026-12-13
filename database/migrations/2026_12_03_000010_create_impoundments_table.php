<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// حجز المركبات بسبب مخالفة انتهت مدتها (FR-12)
// المركبة تُعرف من المخالفة، ومن نفّذ الحجز أو الإفراج يُعرف من audit_logs — بلا علاقات دائرية
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('impoundments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('violation_id')->unique()->constrained()->restrictOnDelete();
            $table->dateTime('impounded_at');
            $table->string('location');                        // مكان الحجز
            // active: محجوزة | released: مُفرج عنها
            $table->enum('status', ['active', 'released'])->default('active');
            $table->dateTime('released_at')->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('impoundments');
    }
};
