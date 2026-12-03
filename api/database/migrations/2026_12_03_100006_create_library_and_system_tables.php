<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Library, settings and audit log, from backend/schema.sql.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->increments('id');
            $table->string('accession_no', 30)->unique();
            $table->string('title');
            $table->string('author', 160)->nullable();
            $table->unsignedSmallInteger('copies')->default(1);
        });

        Schema::create('book_issues', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('book_id');
            $table->unsignedInteger('user_id');
            $table->date('issued_on');
            $table->date('due_on');
            $table->date('returned_on')->nullable();
            $table->foreign('book_id')->references('id')->on('books');
            $table->foreign('user_id')->references('id')->on('users');
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('k', 60)->primary();
            $table->text('v')->nullable();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('user_id')->nullable();
            $table->string('action', 80); // e.g. marks.update, fees.collect, user.disable
            $table->string('entity', 40)->nullable();
            $table->string('entity_id', 40)->nullable();
            $table->json('details')->nullable();
            $table->string('ip', 45)->nullable();
            $table->dateTime('created_at')->useCurrent()->index();
            $table->foreign('user_id')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('book_issues');
        Schema::dropIfExists('books');
    }
};
