<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// المخالفات المحررة (FR-10، FR-11، FR-12)
// السائق يُعرف من مالك المركبة (vehicles.owner_id)، ومن سجّل السداد يُعرف من audit_logs — بلا علاقات دائرية
// مدة السداد 3 أيام من تحرير المخالفة؛ بعدها تنتهي المدة وتُحجز المركبة
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('violations', function (Blueprint $table) {
            $table->id();
            $table->string('reference_no', 20)->unique();
            $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $table->foreignId('officer_id')->constrained('police_officers', 'user_id')->restrictOnDelete(); // الشرطي المحرر
            $table->foreignId('violation_type_id')->constrained()->restrictOnDelete();
            $table->string('location');
            $table->dateTime('occurred_at');
            $table->text('details')->nullable();
            $table->dateTime('due_date');                     // occurred_at + 3 أيام
            // registered: مسجّلة (ضمن المدة) | paid: مسدّدة | expired: منتهية المدة | cancelled: ملغاة
            $table->enum('status', ['registered', 'paid', 'expired', 'cancelled'])->default('registered');
            $table->dateTime('paid_at')->nullable();          // يسجله الشرطي بعد السداد في مكتب المرور
            $table->timestamps();

            $table->index(['status', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('violations');
    }
};
