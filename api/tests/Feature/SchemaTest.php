<?php

use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('creates every table from schema.sql', function () {
    $tables = [
        'roles', 'permissions', 'role_permissions', 'users', 'login_attempts',
        'academic_sessions', 'classes', 'sections', 'subjects', 'class_subjects',
        'staff', 'students', 'guardians', 'student_guardians', 'enrollments',
        'attendance', 'routine_slots', 'homework', 'exams', 'marks',
        'fee_heads', 'fee_structures', 'invoices', 'payments',
        'notices', 'admission_enquiries', 'contact_messages', 'gallery_items', 'sms_log',
        'books', 'book_issues', 'settings', 'audit_logs',
    ];

    expect($tables)->toHaveCount(33);

    foreach ($tables as $table) {
        expect(Schema::hasTable($table))->toBeTrue("missing table {$table}");
    }
});

it('seeds roles, classes and fee heads', function () {
    expect(Role::pluck('code')->sort()->values()->all())
        ->toBe(['accountant', 'admin', 'guardian', 'student', 'superadmin', 'teacher'])
        ->and(DB::table('classes')->count())->toBe(15)
        ->and(DB::table('classes')->where('code', 'XII')->value('name_bn'))->toBe('দ্বাদশ')
        ->and(DB::table('fee_heads')->count())->toBe(5);
});

it('seeds the default permission matrix', function () {
    $codes = fn (string $role) => Role::where('code', $role)->first()->permissions()->pluck('code')->sort()->values()->all();

    expect(DB::table('permissions')->count())->toBe(count(RoleAndPermissionSeeder::PERMISSIONS))
        ->and($codes('superadmin'))->toHaveCount(count(RoleAndPermissionSeeder::PERMISSIONS))
        ->and($codes('admin'))->toHaveCount(16)
        ->and($codes('admin'))->not->toContain('users.manage')
        ->and($codes('admin'))->not->toContain('homework.manage')
        ->and($codes('accountant'))->not->toContain('fees.structure')
        ->and($codes('teacher'))->toBe(['attendance.mark', 'attendance.view', 'exams.enter_marks', 'homework.manage', 'students.view'])
        ->and($codes('accountant'))->toBe(['fees.collect', 'fees.view', 'reports.view', 'students.view'])
        ->and($codes('student'))->toBe([]);
});

it('can run the seeders again without duplicates', function () {
    $this->seed();

    expect(DB::table('roles')->count())->toBe(6)
        ->and(DB::table('classes')->count())->toBe(15)
        ->and(DB::table('role_permissions')->count())
        ->toBe(count(RoleAndPermissionSeeder::PERMISSIONS) + 16 + 5 + 4);
});

it('does not seed demo log-ins outside local', function () {
    expect(User::count())->toBe(0);
});

it('stores Bangla text unchanged', function () {
    $name = 'মোঃ রায়হান উদ্দিন — শ্রেণি দ্বাদশ';

    $user = User::factory()->create(['name' => $name]);

    expect(DB::table('users')->where('id', $user->id)->value('name'))->toBe($name);
});

it('hashes passwords', function () {
    $user = User::factory()->create(['password' => 'secret-123']);

    expect(DB::table('users')->where('id', $user->id)->value('password'))
        ->not->toBe('secret-123')
        ->toStartWith('$argon2id$');
});

it('stores staff NID encrypted and never serializes it', function () {
    $staff = Staff::create([
        'name_en' => 'Test Teacher',
        'designation' => 'Assistant Teacher',
        'nid' => '19901234567890123',
    ]);

    $raw = DB::table('staff')->where('id', $staff->id)->value('nid');

    expect($raw)->not->toContain('19901234567890123')
        ->and(Staff::find($staff->id)->nid)->toBe('19901234567890123')
        ->and($staff->toArray())->not->toHaveKey('nid');
});
