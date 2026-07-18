<?php

namespace Database\Seeders;

use App\Models\Hashtag;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $demo = User::factory()->create([
            'username' => 'demo',
            'first_name' => 'Demo',
            'last_name' => 'Chef',
            'email' => 'demo@feedme.test',
            'bio' => 'Compte de démonstration FeedMe 🍜',
        ]);

        $users = User::factory(9)->create();

        $hashtags = collect(['foodporn', 'recette', 'cuisine', 'dessert', 'healthy', 'streetfood'])
            ->map(fn (string $name) => Hashtag::create(['name' => $name]));

        Post::factory(40)
            ->recycle($users->push($demo))
            ->create()
            ->each(function (Post $post) use ($hashtags) {
                $count = random_int(0, 2);

                if ($count === 0) {
                    return;
                }

                $tags = $hashtags->random($count);
                $post->hashtags()->attach($tags->pluck('id'));
                $tags->each->increment('usage_count');
            });
    }
}
