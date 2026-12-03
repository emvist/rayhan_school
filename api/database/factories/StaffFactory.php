<?php

namespace Database\Factories;

use App\Models\Staff;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Staff> */
class StaffFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name_bn' => 'শিক্ষক '.fake()->unique()->numberBetween(1, 99999),
            'name_en' => fake()->name(),
            'designation' => 'Assistant Teacher',
            'department' => 'Mathematics',
            'qualification' => 'M.Sc',
            'training' => null,
            'phone' => '017'.fake()->numerify('########'),
            'nid' => fake()->numerify('#################'),
            'photo_path' => null,
            'show_on_website' => true,
            'website_group' => 'school',
            'sort_order' => null,
        ];
    }
}
