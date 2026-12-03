<?php

namespace Database\Factories;

use App\Models\Notice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Notice> */
class NoticeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title_bn' => 'নোটিশ '.fake()->unique()->numberBetween(1, 99999),
            'title_en' => fake()->sentence(4),
            'body_bn' => null,
            'body_en' => null,
            'attachment' => null,
            'audience' => 'public',
            'published_at' => now()->subDay(),
            'created_by' => User::factory(),
        ];
    }

    public function draft(): static
    {
        return $this->state(['published_at' => null]);
    }
}
