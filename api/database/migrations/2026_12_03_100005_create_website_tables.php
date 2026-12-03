<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Website and communication, from backend/schema.sql.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notices', function (Blueprint $table) {
            $table->increments('id');
            $table->string('title_bn');
            $table->string('title_en')->nullable();
            $table->text('body_bn')->nullable();
            $table->text('body_en')->nullable();
            $table->string('attachment')->nullable(); // PDF path
            $table->enum('audience', ['public', 'students', 'staff'])->default('public');
            $table->dateTime('published_at')->nullable(); // NULL = draft
            $table->unsignedInteger('created_by');
            $table->foreign('created_by')->references('id')->on('users');
        });

        Schema::create('admission_enquiries', function (Blueprint $table) {
            $table->increments('id');
            $table->string('student_name', 120);
            $table->string('guardian_name', 120);
            $table->string('class_code', 10);
            $table->enum('version', ['bangla', 'english'])->default('bangla');
            $table->string('phone', 20);
            $table->date('dob')->nullable();
            $table->text('note')->nullable();
            $table->enum('status', ['new', 'contacted', 'admitted', 'rejected'])->default('new');
            $table->unsignedInteger('handled_by')->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->foreign('handled_by')->references('id')->on('users');
        });

        Schema::create('contact_messages', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 120);
            $table->string('phone', 20);
            $table->string('topic', 40)->nullable();
            $table->text('message');
            $table->boolean('is_read')->default(false);
            $table->dateTime('created_at')->useCurrent();
        });

        Schema::create('gallery_items', function (Blueprint $table) {
            $table->increments('id');
            $table->enum('kind', ['photo', 'video']);
            $table->string('path_or_url');
            $table->string('caption_bn')->nullable();
            $table->string('caption_en')->nullable();
            $table->string('category', 30)->nullable();
            $table->date('taken_on')->nullable();
            $table->unsignedInteger('created_by');
            $table->foreign('created_by')->references('id')->on('users');
        });

        Schema::create('sms_log', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('phone', 20);
            $table->string('message', 500);
            $table->string('purpose', 30)->nullable(); // absence, fee_due, result, notice
            $table->string('status', 20)->nullable();
            $table->dateTime('sent_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_log');
        Schema::dropIfExists('gallery_items');
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('admission_enquiries');
        Schema::dropIfExists('notices');
    }
};
