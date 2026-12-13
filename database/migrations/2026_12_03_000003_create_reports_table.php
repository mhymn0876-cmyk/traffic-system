<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// البلاغات المرورية (FR-08، FR-09)
// مدير النظام يستلم البلاغ ويعالجه، ويحوّله لشرطي من نفس المنطقة إذا احتاج نزولًا ميدانيًا
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->string('reference_no', 20)->unique();
            $table->foreignId('reporter_id')->constrained('citizens', 'user_id')->restrictOnDelete();                         // المواطن المبلّغ
            $table->foreignId('handled_by')->nullable()->constrained('admins', 'user_id')->nullOnDelete();                     // المدير الذي استلم البلاغ
            $table->foreignId('assigned_officer_id')->nullable()->constrained('police_officers', 'user_id')->nullOnDelete(); // الشرطي المحوَّل إليه (عند الحاجة)
            $table->string('type', 50);                              // مثل: حادث، حفرة، إشارة معطلة، ازدحام
            $table->text('description');
            $table->string('area', 100);                             // المنطقة: من config('traffic.areas') وتطابق police_officers.station (بدون مفتاح أجنبي)
            $table->string('location');                              // وصف المكان بالتفصيل
            $table->dateTime('occurred_at');
            // new: جديد | under_review: قيد المعالجة (استلمه مدير) | forwarded: محوَّل لشرطي
            // accepted: مقبول (تم التصرف) | rejected: مرفوض | closed: مغلق
            $table->enum('status', ['new', 'under_review', 'forwarded', 'accepted', 'rejected', 'closed'])->default('new');
            $table->text('decision_note')->nullable();               // سبب القرار
            $table->timestamps();

            $table->index(['status', 'area']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
