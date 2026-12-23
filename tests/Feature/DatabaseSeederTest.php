<?php

namespace Tests\Feature;

use Database\Seeders\BookSeeder;
use Database\Seeders\FavoriteSeeder;
use Database\Seeders\GenreSeeder;
use Database\Seeders\ReviewLikeSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_seeds_all_data_in_dependency_order(): void
    {
        $this->seed();

        $this->assertDatabaseCount('users', 5);
        $this->assertDatabaseCount('genres', 10);
        $this->assertDatabaseCount('books', 11);
        $this->assertDatabaseCount('book_genre', 16);
        $this->assertDatabaseCount('reviews', 32);
        $this->assertDatabaseCount('favorites', 20);
        $this->assertDatabaseCount('review_likes', 48);
    }

    public function test_db_seed_command_seeds_everything_at_once(): void
    {
        $this->artisan('db:seed')->assertExitCode(0);

        $this->assertDatabaseCount('users', 5);
        $this->assertDatabaseCount('reviews', 32);
        $this->assertDatabaseCount('review_likes', 48);
    }

    public function test_seeders_other_than_review_seeder_can_run_repeatedly(): void
    {
        $this->seed();
        $this->seed(UserSeeder::class);
        $this->seed(GenreSeeder::class);
        $this->seed(BookSeeder::class);
        $this->seed(FavoriteSeeder::class);
        $this->seed(ReviewLikeSeeder::class);

        $this->assertDatabaseCount('users', 5);
        $this->assertDatabaseCount('genres', 10);
        $this->assertDatabaseCount('books', 11);
        $this->assertDatabaseCount('reviews', 32);
        $this->assertDatabaseCount('favorites', 20);
        $this->assertDatabaseCount('review_likes', 48);
    }
}
