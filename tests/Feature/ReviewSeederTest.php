<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\BookSeeder;
use Database\Seeders\GenreSeeder;
use Database\Seeders\ReviewSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class ReviewSeederTest extends TestCase
{
    use RefreshDatabase;

    private function seedReviews(): void
    {
        $this->seed([UserSeeder::class, GenreSeeder::class, BookSeeder::class, ReviewSeeder::class]);
    }

    public function test_seeder_creates_thirty_two_reviews(): void
    {
        $this->seedReviews();

        $this->assertDatabaseCount('reviews', 32);
    }

    public function test_ratings_are_between_three_and_five(): void
    {
        $this->seedReviews();

        $this->assertSame(0, Review::where('rating', '<', 3)->orWhere('rating', '>', 5)->count());
        $this->assertSame([3, 4, 5], Review::distinct()->orderBy('rating')->pluck('rating')->all());
    }

    public function test_each_book_has_two_to_four_reviews(): void
    {
        $this->seedReviews();

        $books = Book::withCount('reviews')->get();

        $this->assertCount(11, $books);

        foreach ($books as $book) {
            $this->assertGreaterThanOrEqual(2, $book->reviews_count, $book->title);
            $this->assertLessThanOrEqual(4, $book->reviews_count, $book->title);
        }
    }

    public function test_all_five_users_post_reviews_and_no_user_reviews_a_book_twice(): void
    {
        $this->seedReviews();

        $users = User::withCount('reviews')->get();

        $this->assertCount(5, $users);

        foreach ($users as $user) {
            $this->assertGreaterThan(0, $user->reviews_count, $user->name);
        }

        $duplicatedPairs = Review::all()
            ->groupBy(fn (Review $review) => $review->user_id.'-'.$review->book_id)
            ->filter(fn ($reviews) => $reviews->count() > 1);

        $this->assertCount(0, $duplicatedPairs);
    }

    public function test_every_review_has_a_comment(): void
    {
        $this->seedReviews();

        $this->assertSame(0, Review::whereNull('comment')->orWhere('comment', '')->count());
    }

    public function test_seeder_fails_without_users_and_books(): void
    {
        $this->expectException(RuntimeException::class);
        $this->seed(ReviewSeeder::class);
    }
}
