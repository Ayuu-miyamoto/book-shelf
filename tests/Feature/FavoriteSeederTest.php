<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\BookSeeder;
use Database\Seeders\FavoriteSeeder;
use Database\Seeders\GenreSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class FavoriteSeederTest extends TestCase
{
    use RefreshDatabase;

    private function seedFavorites(): void
    {
        $this->seed([UserSeeder::class, GenreSeeder::class, BookSeeder::class, FavoriteSeeder::class]);
    }

    public function test_each_user_has_three_to_five_favorite_books(): void
    {
        $this->seedFavorites();

        $users = User::withCount('favoriteBooks')->get();

        $this->assertCount(5, $users);

        foreach ($users as $user) {
            $this->assertGreaterThanOrEqual(3, $user->favorite_books_count, $user->name);
            $this->assertLessThanOrEqual(5, $user->favorite_books_count, $user->name);
        }

        $this->assertDatabaseCount('favorites', 20);
    }

    public function test_favorites_match_the_defined_books(): void
    {
        $this->seedFavorites();

        $titles = User::where('email', 'suzuki@example.com')->first()
            ->favoriteBooks->pluck('title')->sort()->values()->all();

        $this->assertSame(
            collect(['吾輩は猫である', '7つの習慣', 'サピエンス全史', '嫌われる勇気', 'FACTFULNESS'])->sort()->values()->all(),
            $titles,
        );
    }

    public function test_running_seeder_twice_does_not_duplicate_favorites(): void
    {
        $this->seedFavorites();
        $this->seed(FavoriteSeeder::class);

        $this->assertDatabaseCount('favorites', 20);
    }

    public function test_existing_favorite_is_kept(): void
    {
        $this->seed([UserSeeder::class, GenreSeeder::class, BookSeeder::class]);
        $user = User::where('email', 'yamada@example.com')->first();
        $extraBook = $user->books()->where('isbn', '9784422100524')->first();
        $user->favoriteBooks()->attach($extraBook);

        $this->seed(FavoriteSeeder::class);

        $this->assertTrue($user->favoriteBooks()->where('books.id', $extraBook->id)->exists());
        $this->assertSame(5, $user->favoriteBooks()->count());
    }

    public function test_seeder_fails_without_users_and_books(): void
    {
        $this->expectException(RuntimeException::class);
        $this->seed(FavoriteSeeder::class);
    }
}
