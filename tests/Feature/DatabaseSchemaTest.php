<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_book_has_creator_genres_and_reviews(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->for($user)->create();
        $genres = Genre::factory()->count(2)->create();
        $book->genres()->attach($genres);
        $reviewer = User::factory()->create();
        $review = Review::factory()->for($book)->for($reviewer)->create();

        $this->assertTrue($book->user->is($user));
        $this->assertTrue($user->books->first()->is($book));
        $this->assertCount(2, $book->genres);
        $this->assertTrue($genres[0]->books->first()->is($book));
        $this->assertTrue($book->reviews->first()->is($review));
        $this->assertTrue($review->book->is($book));
        $this->assertTrue($review->user->is($reviewer));
        $this->assertTrue($reviewer->reviews->first()->is($review));
    }

    public function test_user_favorites_and_review_likes_are_many_to_many(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        $review = Review::factory()->for($book)->create();

        $user->favoriteBooks()->attach($book);
        $user->likedReviews()->attach($review);

        $this->assertTrue($user->favoriteBooks->contains($book));
        $this->assertTrue($book->favoritedByUsers->contains($user));
        $this->assertTrue($user->likedReviews->contains($review));
        $this->assertTrue($review->likedByUsers->contains($user));
    }

    public function test_aggregates_used_by_views_can_be_built(): void
    {
        $genre = Genre::factory()->create();
        $book = Book::factory()->create();
        $book->genres()->attach($genre);
        Review::factory()->for($book)->create(['rating' => 5]);
        Review::factory()->for($book)->create(['rating' => 4]);

        $rankedBook = Book::query()
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->has('reviews')
            ->orderByDesc('reviews_avg_rating')
            ->first();
        $genreWithCount = Genre::query()->withCount('books')->first();

        $this->assertEquals(4.5, $rankedBook->reviews_avg_rating);
        $this->assertSame(2, $rankedBook->reviews_count);
        $this->assertSame(1, $genreWithCount->books_count);
    }

    public function test_published_date_is_kept_as_a_date_string(): void
    {
        $book = Book::factory()->create(['published_date' => '2024-01-05']);

        $this->assertSame('2024-01-05', $book->fresh()->published_date);
    }

    public function test_duplicate_genre_name_is_rejected(): void
    {
        Genre::factory()->create(['name' => '小説']);

        $this->expectException(QueryException::class);
        Genre::factory()->create(['name' => '小説']);
    }

    public function test_duplicate_isbn_is_rejected(): void
    {
        Book::factory()->create(['isbn' => '9784000000000']);

        $this->expectException(QueryException::class);
        Book::factory()->create(['isbn' => '9784000000000']);
    }

    public function test_favorite_and_review_like_cannot_be_duplicated(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        $review = Review::factory()->for($book)->create();
        $user->favoriteBooks()->attach($book);
        $user->likedReviews()->attach($review);

        $this->assertTrue($this->attachFails(fn () => $user->favoriteBooks()->attach($book)));
        $this->assertTrue($this->attachFails(fn () => $user->likedReviews()->attach($review)));
    }

    public function test_user_cannot_review_the_same_book_twice(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        Review::factory()->for($user)->for($book)->create();

        $this->assertTrue($this->attachFails(
            fn () => Review::factory()->for($user)->for($book)->create()
        ));

        // 別のユーザー、別の書籍であれば投稿できる
        Review::factory()->for($book)->create();
        Review::factory()->for($user)->create();

        $this->assertDatabaseCount('reviews', 3);
    }

    public function test_deleting_book_deletes_related_data(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        $book->genres()->attach(Genre::factory()->create());
        $review = Review::factory()->for($book)->create();
        $user->favoriteBooks()->attach($book);
        $user->likedReviews()->attach($review);

        $book->delete();

        $this->assertDatabaseCount('book_genre', 0);
        $this->assertDatabaseCount('reviews', 0);
        $this->assertDatabaseCount('favorites', 0);
        $this->assertDatabaseCount('review_likes', 0);
        $this->assertDatabaseCount('genres', 1);
    }

    public function test_deleting_review_deletes_its_likes(): void
    {
        $user = User::factory()->create();
        $review = Review::factory()->create();
        $user->likedReviews()->attach($review);

        $review->delete();

        $this->assertDatabaseCount('review_likes', 0);
    }

    public function test_genre_with_books_cannot_be_deleted(): void
    {
        $genre = Genre::factory()->create();
        Book::factory()->create()->genres()->attach($genre);

        $this->expectException(QueryException::class);
        $genre->delete();
    }

    public function test_genre_without_books_can_be_deleted(): void
    {
        $genre = Genre::factory()->create();

        $genre->delete();

        $this->assertDatabaseCount('genres', 0);
    }

    /**
     * 渡された処理が DB 制約違反（QueryException）で失敗するかを返す
     */
    private function attachFails(callable $attach): bool
    {
        try {
            $attach();
        } catch (QueryException) {
            return true;
        }

        return false;
    }
}
