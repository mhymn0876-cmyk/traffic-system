<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// FR-12: السداد نقدًا في مكتب المرور بإيصال يولّده النظام.
// المبلغ يتحفظ وقت السداد، باش لو تغيّرت قيمة نوع المخالفة بعدين، الإيصال والخزينة ما يتغيروش.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('violations', function (Blueprint $table) {
            $table->string('receipt_number', 20)->nullable()->unique()->after('paid_at');
            $table->decimal('paid_amount', 10, 2)->nullable()->after('receipt_number');
        });
    }

    public function down(): void
    {
        Schema::table('violations', function (Blueprint $table) {
            $table->dropUnique(['receipt_number']);
            $table->dropColumn(['receipt_number', 'paid_amount']);
        });
    }
};
