<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Daily work: attendance, class routine and homework, from backend/schema.sql.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance', function (Blueprint $table) {
            $table->unsignedInteger('enrollment_id');
            $table->date('on_date');
            $table->enum('status', ['P', 'A', 'L', 'E']); // present, absent, late, excused (approved leave)
            $table->unsignedInteger('marked_by');
            $table->boolean('sms_sent')->default(false);
            $table->primary(['enrollment_id', 'on_date']);
            $table->foreign('enrollment_id')->references('id')->on('enrollments');
            $table->foreign('marked_by')->references('id')->on('users');
        });

        Schema::create('routine_slots', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedSmallInteger('section_id');
            $table->unsignedTinyInteger('weekday'); // 0 = Sunday
            $table->unsignedTinyInteger('period');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->unsignedSmallInteger('subject_id');
            $table->unsignedInteger('teacher_id');
            $table->unique(['section_id', 'weekday', 'period']);
            $table->foreign('section_id')->references('id')->on('sections');
            $table->foreign('subject_id')->references('id')->on('subjects');
            $table->foreign('teacher_id')->references('id')->on('staff');
        });

        Schema::create('homework', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedSmallInteger('section_id');
            $table->unsignedSmallInteger('subject_id');
            $table->string('title');
            $table->text('details')->nullable();
            $table->date('due_on');
            $table->unsignedInteger('created_by');
            $table->dateTime('created_at')->useCurrent();
            $table->foreign('section_id')->references('id')->on('sections');
            $table->foreign('subject_id')->references('id')->on('subjects');
            $table->foreign('created_by')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('homework');
        Schema::dropIfExists('routine_slots');
        Schema::dropIfExists('attendance');
    }
};
