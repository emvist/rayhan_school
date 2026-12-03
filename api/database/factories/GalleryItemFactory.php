<?php

namespace Database\Factories;

use App\Models\GalleryItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<GalleryItem> */
class GalleryItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'kind' => 'photo',
            'path_or_url' => '/assets/images/photos/'.fake()->unique()->slug(2).'.jpg',
            'caption_bn' => null,
            'caption_en' => fake()->sentence(3),
            'category' => 'events',
            'taken_on' => null,
            'created_by' => User::factory(),
        ];
    }
}
