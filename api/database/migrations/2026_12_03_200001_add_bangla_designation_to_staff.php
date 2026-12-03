<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // The teachers page shows designation and department in both languages (T3.3).
    // `designation` and `department` hold the English text.
    public function up(): void
    {
        Schema::table('staff', function (Blueprint $table) {
            $table->string('designation_bn', 80)->nullable()->after('designation');
            $table->string('department_bn', 80)->nullable()->after('department');
        });
    }

    public function down(): void
    {
        Schema::table('staff', function (Blueprint $table) {
            $table->dropColumn(['designation_bn', 'department_bn']);
        });
    }
};
