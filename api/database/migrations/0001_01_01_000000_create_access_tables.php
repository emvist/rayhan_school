<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Identity and access, from the old backend/schema.sql (roles, permissions, users, login attempts),
// plus Laravel's sessions table (SESSION_DRIVER=database).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->tinyIncrements('id');
            $table->string('code', 30)->unique(); // superadmin, admin, teacher, accountant, student, guardian
            $table->string('name_bn', 60);
            $table->string('name_en', 60);
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->smallIncrements('id');
            $table->string('code', 60)->unique(); // e.g. students.view, fees.collect
            $table->string('module', 30);
        });

        Schema::create('role_permissions', function (Blueprint $table) {
            $table->unsignedTinyInteger('role_id');
            $table->unsignedSmallInteger('permission_id');
            $table->primary(['role_id', 'permission_id']);
            $table->foreign('role_id')->references('id')->on('roles')->cascadeOnDelete();
            $table->foreign('permission_id')->references('id')->on('permissions')->cascadeOnDelete();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('username', 50)->unique(); // staff username, or student ID for students
            $table->string('password'); // hashed (schema.sql: password_hash), never plain text
            $table->unsignedTinyInteger('role_id');
            $table->string('name', 120);
            $table->string('phone', 20)->nullable();
            $table->string('email', 120)->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('must_change_password')->default(true);
            $table->dateTime('last_login_at')->nullable();
            $table->rememberToken();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->foreign('role_id')->references('id')->on('roles');
        });

        Schema::create('login_attempts', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('username', 50);
            $table->string('ip', 45);
            $table->boolean('success');
            $table->dateTime('created_at')->useCurrent();
            $table->index(['username', 'created_at']);
            $table->index(['ip', 'created_at']);
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('login_attempts');
        Schema::dropIfExists('users');
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
