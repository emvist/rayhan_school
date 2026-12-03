<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * DEMO LOG-INS: local development only. DatabaseSeeder runs this only when APP_ENV=local.
 * Delete these accounts before launch (ARCHITECTURE rule 7, backend/README.md).
 * The first three are the demo log-ins from the old portal.
 */
class DemoUserSeeder extends Seeder
{
    public const USERS = [
        ['username' => 'superadmin', 'password' => 'super123', 'role' => 'superadmin', 'name' => 'Demo Super Admin'],
        ['username' => 'admin', 'password' => 'admin123', 'role' => 'admin', 'name' => 'Demo Admin'],
        ['username' => '260801', 'password' => '1234', 'role' => 'student', 'name' => 'Demo Student'],
        ['username' => 'teacher', 'password' => 'teacher123', 'role' => 'teacher', 'name' => 'Demo Teacher'],
        ['username' => 'accountant', 'password' => 'accountant123', 'role' => 'accountant', 'name' => 'Demo Accountant'],
    ];

    public function run(): void
    {
        $roles = Role::pluck('id', 'code');

        foreach (self::USERS as $u) {
            User::updateOrCreate(['username' => $u['username']], [
                'password' => $u['password'],
                'role_id' => $roles[$u['role']],
                'name' => $u['name'],
                'is_active' => true,
                'must_change_password' => false,
            ]);
        }

        DB::table('students')->upsert([[
            'student_code' => '260801',
            'user_id' => User::where('username', '260801')->value('id'),
            'name_bn' => 'ডেমো শিক্ষার্থী',
            'name_en' => 'Demo Student',
            'gender' => 'male',
        ]], ['student_code'], ['user_id', 'name_bn', 'name_en']);
    }
}
