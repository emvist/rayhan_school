<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Classes and fee heads from backend/schema.sql. Safe to run again (upsert by code). */
class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('classes')->upsert([
            ['code' => 'PG', 'name_bn' => 'প্লে গ্রুপ', 'name_en' => 'Play Group', 'level' => 'pre_primary', 'sort_order' => 1],
            ['code' => 'NUR', 'name_bn' => 'নার্সারি', 'name_en' => 'Nursery', 'level' => 'pre_primary', 'sort_order' => 2],
            ['code' => 'KG', 'name_bn' => 'কেজি', 'name_en' => 'KG', 'level' => 'pre_primary', 'sort_order' => 3],
            ['code' => 'I', 'name_bn' => 'প্রথম', 'name_en' => 'Class I', 'level' => 'primary', 'sort_order' => 4],
            ['code' => 'II', 'name_bn' => 'দ্বিতীয়', 'name_en' => 'Class II', 'level' => 'primary', 'sort_order' => 5],
            ['code' => 'III', 'name_bn' => 'তৃতীয়', 'name_en' => 'Class III', 'level' => 'primary', 'sort_order' => 6],
            ['code' => 'IV', 'name_bn' => 'চতুর্থ', 'name_en' => 'Class IV', 'level' => 'primary', 'sort_order' => 7],
            ['code' => 'V', 'name_bn' => 'পঞ্চম', 'name_en' => 'Class V', 'level' => 'primary', 'sort_order' => 8],
            ['code' => 'VI', 'name_bn' => 'ষষ্ঠ', 'name_en' => 'Class VI', 'level' => 'lower_secondary', 'sort_order' => 9],
            ['code' => 'VII', 'name_bn' => 'সপ্তম', 'name_en' => 'Class VII', 'level' => 'lower_secondary', 'sort_order' => 10],
            ['code' => 'VIII', 'name_bn' => 'অষ্টম', 'name_en' => 'Class VIII', 'level' => 'lower_secondary', 'sort_order' => 11],
            ['code' => 'IX', 'name_bn' => 'নবম', 'name_en' => 'Class IX', 'level' => 'secondary', 'sort_order' => 12],
            ['code' => 'X', 'name_bn' => 'দশম', 'name_en' => 'Class X', 'level' => 'secondary', 'sort_order' => 13],
            ['code' => 'XI', 'name_bn' => 'একাদশ', 'name_en' => 'Class XI', 'level' => 'higher_secondary', 'sort_order' => 14],
            ['code' => 'XII', 'name_bn' => 'দ্বাদশ', 'name_en' => 'Class XII', 'level' => 'higher_secondary', 'sort_order' => 15],
        ], ['code'], ['name_bn', 'name_en', 'level', 'sort_order']);

        DB::table('fee_heads')->upsert([
            ['code' => 'tuition', 'name_bn' => 'মাসিক বেতন', 'name_en' => 'Monthly tuition', 'is_monthly' => true],
            ['code' => 'session', 'name_bn' => 'সেশন ফি', 'name_en' => 'Session fee', 'is_monthly' => false],
            ['code' => 'admission', 'name_bn' => 'ভর্তি ফি', 'name_en' => 'Admission fee', 'is_monthly' => false],
            ['code' => 'late_fine', 'name_bn' => 'বিলম্ব জরিমানা', 'name_en' => 'Late fine', 'is_monthly' => false],
            ['code' => 'absence_fine', 'name_bn' => 'অনুপস্থিতি জরিমানা', 'name_en' => 'Absence fine', 'is_monthly' => false],
        ], ['code'], ['name_bn', 'name_en', 'is_monthly']);
    }
}
