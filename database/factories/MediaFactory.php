<?php

namespace Database\Factories;

use App\Models\Media;
use Illuminate\Database\Eloquent\Factories\Factory;

class MediaFactory extends Factory
{
    protected $model = Media::class;

    public function definition(): array
    {
        return [
            'title' => fake()->unique()->sentence(3),
            'type' => fake()->randomElement(['anime', 'manga', 'drama', 'light_novel']),
            'genre' => fake()->randomElement(['Action', 'Drama', 'Fantasy', 'Romance']),
            'year' => fake()->numberBetween(1990, 2024),
            'rating' => fake()->randomFloat(1, 5, 10),
            'episodes' => fake()->numberBetween(1, 100),
            'status' => fake()->randomElement(['ongoing', 'completed', 'hiatus']),
        ];
    }
}
