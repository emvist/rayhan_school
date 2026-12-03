<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Fees, from backend/schema.sql.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_heads', function (Blueprint $table) {
            $table->smallIncrements('id');
            $table->string('code', 30)->unique(); // tuition, session, admission, exam, late_fine, absence_fine
            $table->string('name_bn', 60);
            $table->string('name_en', 60);
            $table->boolean('is_monthly')->default(false);
        });

        Schema::create('fee_structures', function (Blueprint $table) {
            $table->unsignedSmallInteger('session_id');
            $table->unsignedTinyInteger('class_id');
            $table->enum('version', ['bangla', 'english'])->default('bangla');
            $table->unsignedSmallInteger('fee_head_id');
            $table->decimal('amount', 10, 2);
            $table->primary(['session_id', 'class_id', 'version', 'fee_head_id']);
            $table->foreign('session_id')->references('id')->on('academic_sessions');
            $table->foreign('class_id')->references('id')->on('classes');
            $table->foreign('fee_head_id')->references('id')->on('fee_heads');
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('enrollment_id');
            $table->unsignedSmallInteger('fee_head_id');
            $table->char('period', 7)->nullable(); // YYYY-MM for monthly tuition
            $table->decimal('amount', 10, 2);
            $table->date('due_on'); // tuition: 8th of the month; late fine Tk 10/day until the 20th
            $table->enum('status', ['due', 'partial', 'paid', 'waived'])->default('due');
            $table->unique(['enrollment_id', 'fee_head_id', 'period']);
            $table->foreign('enrollment_id')->references('id')->on('enrollments');
            $table->foreign('fee_head_id')->references('id')->on('fee_heads');
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->increments('id');
            $table->string('receipt_no', 30)->unique();
            $table->unsignedInteger('invoice_id');
            $table->decimal('amount', 10, 2);
            $table->decimal('fine', 10, 2)->default(0);
            $table->enum('method', ['cash', 'bkash', 'nagad', 'card', 'bank'])->default('cash');
            $table->string('gateway_ref', 80)->nullable();
            $table->dateTime('paid_at');
            $table->unsignedInteger('received_by')->nullable();
            $table->foreign('invoice_id')->references('id')->on('invoices');
            $table->foreign('received_by')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('fee_structures');
        Schema::dropIfExists('fee_heads');
    }
};
