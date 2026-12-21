<?php

namespace Tests\Feature;

use App\Models\Review;
use Database\Seeders\BookSeeder;
use Database\Seeders\GenreSeeder;
use Database\Seeders\ReviewLikeSeeder;
use Database\Seeders\ReviewSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class ReviewLikeSeederTest extends TestCase
{
    use RefreshDatabase;

    private function seedReviewLikes(): void
    {
        $this->seed([
            UserSeeder::class,
            GenreSeeder::class,
            BookSeeder::class,
            ReviewSeeder::class,
            ReviewLikeSeeder::class,
        ]);
    }

    public function test_each_review_has_zero_to_three_likes(): void
    {
        $this->seedReviewLikes();

        $reviews = Review::withCount('likedByUsers')->get();

        $this->assertCount(32, $reviews);

        foreach ($reviews as $review) {
            $this->assertGreaterThanOrEqual(0, $review->liked_by_users_count);
            $this->assertLessThanOrEqual(3, $review->liked_by_users_count);
        }

        $this->assertSame([0, 1, 2, 3], $reviews->pluck('liked_by_users_count')->unique()->sort()->values()->all());
        $this->assertDatabaseCount('review_likes', 48);
    }

    public function test_reviewers_do_not_like_their_own_reviews(): void
    {
        $this->seedReviewLikes();

        foreach (Review::with('likedByUsers')->get() as $review) {
            $this->assertFalse($review->likedByUsers->contains('id', $review->user_id));
        }
    }

    public function test_running_seeder_twice_does_not_duplicate_likes(): void
    {
        $this->seedReviewLikes();
        $this->seed(ReviewLikeSeeder::class);

        $this->assertDatabaseCount('review_likes', 48);
    }

    public function test_seeder_fails_without_reviews(): void
    {
        $this->seed([UserSeeder::class]);

        $this->expectException(RuntimeException::class);
        $this->seed(ReviewLikeSeeder::class);
    }
}
