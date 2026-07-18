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
        $topics = [
            'Coucher de soleil incroyable ce soir',
            'Enfin fini ce livre, je le recommande',
            'Première sortie running de la saison',
            'Soirée jeux de société entre amis',
            'Nouveau morceau en boucle depuis ce matin',
            'Petit week-end à la campagne',
            'Photo du jour au marché',
            'Match de samedi, on y croit',
            'Mon setup télétravail, enfin terminé',
            'Balade en bord de mer au lever du jour',
        ];

        return [
            'user_id' => User::factory(),
            'content' => fake()->randomElement($topics).' — '.fake()->sentence(),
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
