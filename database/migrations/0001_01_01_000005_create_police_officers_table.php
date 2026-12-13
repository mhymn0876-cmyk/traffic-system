<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// الشرطي: يرث من users (نفس المعرف)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('police_officers', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
            $table->string('badge_number', 30)->unique(); // الرقم العسكري
            $table->string('rank', 50);                   // الرتبة
            $table->string('station', 100)->index();      // المركز (من config('traffic.areas'))
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('police_officers');
    }
};
