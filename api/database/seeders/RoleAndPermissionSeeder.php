<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Roles from backend/schema.sql. Permission codes from backend/API.md (admin routes),
 * plus the Super Admin codes. Safe to run again: it upserts and resyncs the default matrix.
 */
class RoleAndPermissionSeeder extends Seeder
{
    public const ROLES = [
        ['code' => 'superadmin', 'name_bn' => 'সুপার অ্যাডমিন', 'name_en' => 'Super Admin'],
        ['code' => 'admin', 'name_bn' => 'অ্যাডমিন', 'name_en' => 'Admin'],
        ['code' => 'teacher', 'name_bn' => 'শিক্ষক', 'name_en' => 'Teacher'],
        ['code' => 'accountant', 'name_bn' => 'হিসাবরক্ষক', 'name_en' => 'Accountant'],
        ['code' => 'student', 'name_bn' => 'শিক্ষার্থী', 'name_en' => 'Student'],
        ['code' => 'guardian', 'name_bn' => 'অভিভাবক', 'name_en' => 'Guardian'],
    ];

    /** code => module */
    public const PERMISSIONS = [
        // Admin portal (API.md)
        'students.view' => 'students',
        'students.edit' => 'students',
        'admissions.view' => 'admissions',
        'admissions.edit' => 'admissions',
        'attendance.view' => 'attendance',
        'attendance.mark' => 'attendance',
        'exams.manage' => 'exams',
        'exams.enter_marks' => 'exams',
        'exams.verify' => 'exams',
        'exams.publish' => 'exams',
        'fees.view' => 'fees',
        'fees.collect' => 'fees',
        'homework.manage' => 'homework',
        'notices.publish' => 'notices',
        'staff.view' => 'staff',
        'messages.view' => 'messages',
        'reports.view' => 'reports',
        // Super Admin portal (API.md). The Super Admin passes every check anyway;
        // these codes let the matrix hand a task to another role later.
        'users.manage' => 'users',
        'roles.manage' => 'users',
        'academic.manage' => 'settings',
        'fees.structure' => 'fees',
        'settings.manage' => 'settings',
        'audit.view' => 'settings',
        'backups.run' => 'settings',
    ];

    /** Default matrix. The Super Admin gets every code. Student and guardian use /me routes, not codes. */
    public const MATRIX = [
        'admin' => [
            'students.view', 'students.edit', 'admissions.view', 'admissions.edit',
            'attendance.view', 'attendance.mark', 'exams.manage', 'exams.enter_marks',
            'exams.verify', 'exams.publish', 'fees.view', 'fees.collect', 'notices.publish',
            'staff.view', 'messages.view', 'reports.view',
        ],
        // Data scope (own sections and subjects only) is checked in app/Services/, not by these codes.
        'teacher' => ['students.view', 'attendance.view', 'attendance.mark', 'exams.enter_marks', 'homework.manage'],
        'accountant' => ['students.view', 'fees.view', 'fees.collect', 'reports.view'],
        'student' => [],
        'guardian' => [],
    ];

    public function run(): void
    {
        Role::upsert(self::ROLES, ['code'], ['name_bn', 'name_en']);

        Permission::upsert(
            collect(self::PERMISSIONS)->map(fn ($module, $code) => ['code' => $code, 'module' => $module])->values()->all(),
            ['code'],
            ['module'],
        );

        $ids = Permission::pluck('id', 'code');

        foreach (Role::all() as $role) {
            $codes = $role->code === 'superadmin' ? array_keys(self::PERMISSIONS) : self::MATRIX[$role->code];
            $role->permissions()->sync($ids->only($codes)->values());
        }
    }
}
