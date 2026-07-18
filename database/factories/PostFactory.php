<?php

namespace Database\Factories;

use App\Models\Post;
use App\Models\User;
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
        $dishes = [
            'Tartiflette maison du dimanche',
            'Ramen au bouillon miso, 6h de cuisson',
            'Pizza napolitaine au feu de bois',
            'Poulet yassa comme à Dakar',
            'Bowl de légumes rôtis et houmous',
            'Tarte tatin caramélisée au beurre salé',
            'Pad thaï aux crevettes',
            'Attiéké poisson braisé',
            'Risotto aux champignons de saison',
            'Brunch pancakes et fruits rouges',
        ];

        return [
            'user_id' => User::factory(),
            'content' => fake()->randomElement($dishes).' — '.fake()->sentence(),
            'privacy' => fake()->randomElement(['public', 'public', 'public', 'friends']),
        ];
    }

    /**
     * Post visible par tous.
     */
    public function publicPost(): static
    {
        return $this->state(fn (array $attributes) => ['privacy' => 'public']);
    }
}
