<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            RoleAndPermissionSeeder::class,
            ReferenceDataSeeder::class,
        ]);

        // Demo log-ins exist only on a developer machine, never in testing or production.
        if (app()->environment('local')) {
            $this->call(DemoUserSeeder::class);
        }
    }
}
