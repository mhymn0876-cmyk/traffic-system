<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// الحجز يصبح على المركبة مباشرة بدل المخالفة، مع سبب الحجز.
// يُحذف violation_id فتبقى العلاقات دون دورة: vehicles ← violations و vehicles ← impoundments
return new class extends Migration
{
    public function up(): void
    {
        // نحتفظ بالحجوزات الموجودة ونحوّلها للشكل الجديد
        $old = Schema::hasTable('impoundments')
            ? DB::table('impoundments')->join('violations', 'violations.id', '=', 'impoundments.violation_id')
                ->select('impoundments.*', 'violations.vehicle_id')->get()
            : collect();

        Schema::dropIfExists('impoundments');

        Schema::create('impoundments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            // expired_license: رخصة السائق منتهية | no_license: القيادة دون رخصة | unpaid_violation: مخالفة انتهت مهلة سدادها
            $table->enum('reason', ['expired_license', 'no_license', 'unpaid_violation']);
            $table->string('driver_license_number', 30)->nullable(); // رقم رخصة السائق وقت الحجز
            $table->text('note')->nullable();
            $table->dateTime('impounded_at');
            $table->string('location');                              // مكان الحجز
            // active: محجوزة | released: مُفرج عنها
            $table->enum('status', ['active', 'released'])->default('active');
            $table->dateTime('released_at')->nullable();
            $table->timestamps();

            $table->index(['vehicle_id', 'status']);
        });

        foreach ($old as $row) {
            DB::table('impoundments')->insert([
                'vehicle_id' => $row->vehicle_id, 'reason' => 'unpaid_violation', 'impounded_at' => $row->impounded_at,
                'location' => $row->location, 'status' => $row->status, 'released_at' => $row->released_at,
                'created_at' => $row->created_at, 'updated_at' => $row->updated_at,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('impoundments');

        Schema::create('impoundments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('violation_id')->unique()->constrained()->restrictOnDelete();
            $table->dateTime('impounded_at');
            $table->string('location');
            $table->enum('status', ['active', 'released'])->default('active');
            $table->dateTime('released_at')->nullable();
            $table->timestamps();
            $table->index('status');
        });
    }
};
