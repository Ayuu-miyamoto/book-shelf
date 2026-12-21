<?php

namespace Tests\Feature;

use App\Models\Genre;
use Database\Seeders\GenreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GenreSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_ten_genres(): void
    {
        $this->seed(GenreSeeder::class);

        $this->assertDatabaseCount('genres', 10);

        foreach (['小説', 'ビジネス', '技術書', '自己啓発', 'エッセイ', '歴史', '科学', '芸術', '料理', '旅行'] as $genreName) {
            $this->assertDatabaseHas('genres', ['name' => $genreName]);
        }
    }

    public function test_running_seeder_twice_does_not_duplicate_genres(): void
    {
        $this->seed(GenreSeeder::class);
        $this->seed(GenreSeeder::class);

        $this->assertDatabaseCount('genres', 10);
    }

    public function test_existing_genre_is_not_duplicated(): void
    {
        $existingGenre = Genre::factory()->create(['name' => '小説']);

        $this->seed(GenreSeeder::class);

        $this->assertDatabaseCount('genres', 10);
        $this->assertSame(1, Genre::where('name', '小説')->count());
        $this->assertTrue(Genre::where('name', '小説')->first()->is($existingGenre));
    }
}
