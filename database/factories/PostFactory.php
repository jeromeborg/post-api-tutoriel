<?php

namespace Database\Factories;

use App\Models\Author;
use App\Models\Post;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
public function definition(): array
{
    $author = Author::first();
    return [
        'title' => fake()->words(3, true),
        'body' => fake()->sentences(3, true),
        'author_id' => $author->id,
    ];
}
}
