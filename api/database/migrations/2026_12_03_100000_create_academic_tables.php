<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Academic structure, from backend/schema.sql.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_sessions', function (Blueprint $table) {
            $table->smallIncrements('id');
            $table->string('name', 20); // '2026' (PG–X) or '2026-27' (XI–XII)
            $table->enum('scope', ['school', 'college']); // school: 1 Jan–31 Dec, college: 1 Jul–30 Jun
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('is_current')->default(false);
        });

        Schema::create('classes', function (Blueprint $table) {
            $table->tinyIncrements('id');
            $table->string('code', 10)->unique(); // PG, NUR, KG, I … XII
            $table->string('name_bn', 30);
            $table->string('name_en', 30);
            $table->enum('level', ['pre_primary', 'primary', 'lower_secondary', 'secondary', 'higher_secondary']);
            $table->unsignedTinyInteger('sort_order');
        });

        Schema::create('sections', function (Blueprint $table) {
            $table->smallIncrements('id');
            $table->unsignedTinyInteger('class_id');
            $table->string('name', 30); // Meson, Neon, Science, Business, Humanities …
            $table->enum('version', ['bangla', 'english'])->default('bangla');
            $table->enum('shift', ['morning', 'day', 'college']);
            $table->unsignedInteger('class_teacher_id')->nullable(); // FK to staff, added in the people migration
            $table->unique(['class_id', 'name', 'version', 'shift']);
            $table->foreign('class_id')->references('id')->on('classes');
        });

        Schema::create('subjects', function (Blueprint $table) {
            $table->smallIncrements('id');
            $table->string('code', 20)->unique();
            $table->string('name_bn', 80);
            $table->string('name_en', 80);
        });

        Schema::create('class_subjects', function (Blueprint $table) {
            $table->unsignedTinyInteger('class_id');
            $table->unsignedSmallInteger('subject_id');
            $table->enum('grp', ['all', 'science', 'business', 'humanities'])->default('all');
            $table->boolean('is_optional')->default(false);
            $table->unsignedSmallInteger('full_marks')->default(100);
            $table->unsignedSmallInteger('pass_marks')->default(40); // institution rule: pass mark 40
            $table->primary(['class_id', 'subject_id', 'grp']);
            $table->foreign('class_id')->references('id')->on('classes');
            $table->foreign('subject_id')->references('id')->on('subjects');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_subjects');
        Schema::dropIfExists('subjects');
        Schema::dropIfExists('sections');
        Schema::dropIfExists('classes');
        Schema::dropIfExists('academic_sessions');
    }
};
