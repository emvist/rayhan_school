<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// People: staff, students, guardians and enrollments, from backend/schema.sql.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id')->nullable()->unique();
            $table->string('name_bn', 120)->nullable();
            $table->string('name_en', 120);
            $table->string('designation', 80);
            $table->string('department', 80)->nullable();
            $table->string('qualification')->nullable();
            $table->string('training')->nullable();
            $table->string('phone', 20)->nullable(); // private: shown only to admin roles
            $table->text('nid')->nullable(); // encrypted by the model cast; never sent to the public website
            $table->string('photo_path')->nullable();
            $table->boolean('show_on_website')->default(true);
            $table->unsignedSmallInteger('sort_order')->nullable();
            $table->foreign('user_id')->references('id')->on('users');
        });

        Schema::table('sections', function (Blueprint $table) {
            $table->foreign('class_teacher_id')->references('id')->on('staff');
        });

        Schema::create('students', function (Blueprint $table) {
            $table->increments('id');
            $table->string('student_code', 20)->unique(); // e.g. 260801 (login ID)
            $table->unsignedInteger('user_id')->nullable()->unique();
            $table->string('name_bn', 120);
            $table->string('name_en', 120);
            $table->enum('gender', ['male', 'female']);
            $table->date('dob')->nullable();
            $table->string('birth_reg_no', 30)->nullable();
            $table->string('blood_group', 4)->nullable();
            $table->string('religion', 20)->nullable();
            $table->string('address')->nullable();
            $table->string('photo_path')->nullable();
            $table->enum('status', ['active', 'transferred', 'passed_out', 'cancelled'])->default('active');
            $table->date('admitted_on')->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->foreign('user_id')->references('id')->on('users');
        });

        Schema::create('guardians', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id')->nullable()->unique(); // optional guardian log-in (later)
            $table->string('name', 120);
            $table->enum('relation', ['father', 'mother', 'other']);
            $table->string('phone', 20); // used for SMS
            $table->text('nid')->nullable(); // encrypted by the model cast
            $table->string('occupation', 80)->nullable();
            $table->foreign('user_id')->references('id')->on('users');
        });

        Schema::create('student_guardians', function (Blueprint $table) {
            $table->unsignedInteger('student_id');
            $table->unsignedInteger('guardian_id');
            $table->boolean('is_primary')->default(false);
            $table->primary(['student_id', 'guardian_id']);
            $table->foreign('student_id')->references('id')->on('students')->cascadeOnDelete();
            $table->foreign('guardian_id')->references('id')->on('guardians')->cascadeOnDelete();
        });

        // One row per student per session: class, section, roll.
        Schema::create('enrollments', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('student_id');
            $table->unsignedSmallInteger('session_id');
            $table->unsignedSmallInteger('section_id');
            $table->unsignedSmallInteger('roll');
            $table->enum('grp', ['none', 'science', 'business', 'humanities'])->default('none');
            $table->unique(['student_id', 'session_id']);
            $table->unique(['session_id', 'section_id', 'roll']);
            $table->foreign('student_id')->references('id')->on('students');
            $table->foreign('session_id')->references('id')->on('academic_sessions');
            $table->foreign('section_id')->references('id')->on('sections');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollments');
        Schema::dropIfExists('student_guardians');
        Schema::dropIfExists('guardians');
        Schema::dropIfExists('students');
        Schema::table('sections', function (Blueprint $table) {
            $table->dropForeign(['class_teacher_id']);
        });
        Schema::dropIfExists('staff');
    }
};
