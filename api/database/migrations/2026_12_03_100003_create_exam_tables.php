<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Exams and results, from backend/schema.sql.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exams', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedSmallInteger('session_id');
            $table->enum('type', ['class_test', 'evaluation', 'half_yearly', 'annual', 'pre_test', 'test', 'spot']);
            $table->string('name_bn', 80);
            $table->string('name_en', 80);
            $table->date('starts_on')->nullable();
            $table->dateTime('result_published_at')->nullable(); // rule: within 10 working days of the last exam
            $table->foreign('session_id')->references('id')->on('academic_sessions');
        });

        Schema::create('marks', function (Blueprint $table) {
            $table->unsignedInteger('exam_id');
            $table->unsignedInteger('enrollment_id');
            $table->unsignedSmallInteger('subject_id');
            $table->decimal('written', 5, 2)->nullable(); // creative / descriptive (pass 28 of 70)
            $table->decimal('mcq', 5, 2)->nullable(); // MCQ (pass 12 of 30)
            $table->decimal('practical', 5, 2)->nullable();
            $table->decimal('total', 5, 2);
            $table->string('grade', 3)->nullable();
            $table->decimal('grade_point', 3, 2)->nullable();
            $table->unsignedInteger('entered_by');
            $table->unsignedInteger('verified_by')->nullable(); // checked & re-checked before publishing
            $table->primary(['exam_id', 'enrollment_id', 'subject_id']);
            $table->foreign('exam_id')->references('id')->on('exams');
            $table->foreign('enrollment_id')->references('id')->on('enrollments');
            $table->foreign('subject_id')->references('id')->on('subjects');
            $table->foreign('entered_by')->references('id')->on('users');
            $table->foreign('verified_by')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marks');
        Schema::dropIfExists('exams');
    }
};
