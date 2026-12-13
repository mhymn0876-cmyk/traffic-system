<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// السائق: يرث من citizens — مواطن ربط هويته (FR-05)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drivers', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained('citizens', 'user_id')->cascadeOnDelete();
            $table->string('national_id', 20)->unique(); // الرقم الوطني
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drivers');
    }
};
