<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BookDetailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    // ---- 表示 ----

    public function test_guest_can_view_the_book_detail(): void
    {
        $book = Book::factory()->create([
            'title' => '吾輩は猫である',
            'author' => '夏目漱石',
            'isbn' => '9784003101018',
            'published_date' => '1905-01-01',
            'description' => '猫の視点で描かれた小説。',
            'image_url' => 'https://example.com/cat.jpg',
        ]);
        $book->genres()->attach([
            Genre::factory()->create(['name' => '小説'])->id,
            Genre::factory()->create(['name' => '歴史'])->id,
        ]);

        $this->get(route('books.show', $book))
            ->assertOk()
            ->assertViewIs('books.show')
            ->assertSee('吾輩は猫である')
            ->assertSee('夏目漱石')
            ->assertSee('9784003101018')
            ->assertSee('1905-01-01')
            ->assertSee('猫の視点で描かれた小説。')
            ->assertSee('src="https://example.com/cat.jpg"', false)
            ->assertSee('小説')
            ->assertSee('歴史');
    }

    public function test_placeholder_is_shown_without_image_and_description(): void
    {
        $book = Book::factory()->create(['image_url' => null, 'description' => null]);

        $this->get(route('books.show', $book))
            ->assertOk()
            ->assertSee('画像なし')
            ->assertDontSee('説明:');
    }

    public function test_unknown_book_returns_not_found(): void
    {
        $this->get(route('books.show', 999999))->assertNotFound();
    }

    public function test_reviews_are_shown_newest_first_with_like_counts(): void
    {
        $book = Book::factory()->create();
        $oldReview = Review::factory()->for($book)->create(['comment' => '古いレビュー', 'created_at' => now()->subDays(2)]);
        $newReview = Review::factory()->for($book)->create(['comment' => '新しいレビュー', 'created_at' => now()]);
        $middleReview = Review::factory()->for($book)->create(['comment' => '真ん中のレビュー', 'created_at' => now()->subDay()]);
        $newReview->likedByUsers()->attach(User::factory()->count(2)->create());
        $oldReview->likedByUsers()->attach(User::factory()->create());

        $this->get(route('books.show', $book))
            ->assertOk()
            ->assertSeeInOrder(['新しいレビュー', 'いいね (2)', '真ん中のレビュー', 'いいね (0)', '古いレビュー', 'いいね (1)'])
            ->assertViewHas('book', fn ($book) => $book->reviews->pluck('id')->all() === [$newReview->id, $middleReview->id, $oldReview->id]);
    }

    public function test_reviewer_name_and_rating_are_shown(): void
    {
        $book = Book::factory()->create();
        Review::factory()->for($book)->for(User::factory()->create(['name' => '鈴木花子']), 'user')->create(['rating' => 4]);

        $this->get(route('books.show', $book))
            ->assertSee('鈴木花子')
            ->assertSee('★★★★☆', false);
    }

    public function test_message_is_shown_without_reviews(): void
    {
        $this->get(route('books.show', Book::factory()->create()))
            ->assertSee('まだレビューはありません。');
    }

    public function test_guest_sees_login_prompt_instead_of_review_form(): void
    {
        $this->get(route('books.show', Book::factory()->create()))
            ->assertSee('レビューを投稿するには')
            ->assertDontSee('name="rating"', false);
    }

    public function test_authenticated_user_sees_review_form(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('books.show', Book::factory()->create()))
            ->assertOk()
            ->assertSee('name="rating"', false)
            ->assertSee('name="comment"', false);
    }

    public function test_liked_review_is_marked_for_the_user_who_liked_it(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        $review = Review::factory()->for($book)->create();
        $review->likedByUsers()->attach($user);

        $this->actingAs($user)->get(route('books.show', $book))->assertSee('いいね済み (1)');
        $this->actingAs(User::factory()->create())->get(route('books.show', $book))->assertDontSee('いいね済み');
    }

    // ---- 編集・削除ボタン ----

    public function test_owner_sees_edit_and_delete_buttons(): void
    {
        $owner = User::factory()->create();
        $book = Book::factory()->for($owner)->create();

        $this->actingAs($owner)
            ->get(route('books.show', $book))
            ->assertSee('href="'.route('books.edit', $book).'"', false)
            ->assertSee('action="'.route('books.destroy', $book).'"', false);
    }

    public function test_non_owner_and_guest_do_not_see_edit_and_delete_buttons(): void
    {
        $book = Book::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('books.show', $book))
            ->assertDontSee('href="'.route('books.edit', $book).'"', false)
            ->assertDontSee('action="'.route('books.destroy', $book).'"', false);

        auth()->logout();

        $this->get(route('books.show', $book))
            ->assertDontSee('href="'.route('books.edit', $book).'"', false)
            ->assertDontSee('action="'.route('books.destroy', $book).'"', false);
    }

    // ---- N+1 ----

    public function test_number_of_queries_does_not_depend_on_the_number_of_reviews(): void
    {
        $book = Book::factory()->create();
        $book->genres()->attach(Genre::factory()->count(3)->create());

        $this->createReviewsWithLikes($book, 2);
        $queriesWithFewReviews = $this->countQueriesOfDetail($book);

        $this->createReviewsWithLikes($book, 8);
        $queriesWithManyReviews = $this->countQueriesOfDetail($book);

        $this->assertSame($queriesWithFewReviews, $queriesWithManyReviews);
    }

    private function createReviewsWithLikes(Book $book, int $count): void
    {
        Review::factory()->for($book)->count($count)->create()->each(
            fn (Review $review) => $review->likedByUsers()->attach(User::factory()->count(2)->create())
        );
    }

    private function countQueriesOfDetail(Book $book): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->get(route('books.show', $book))->assertOk();

        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    // ---- 削除 ----

    public function test_owner_can_delete_book_and_related_data(): void
    {
        $owner = User::factory()->create();
        $book = Book::factory()->for($owner)->create();
        $otherBook = Book::factory()->create();
        $genre = Genre::factory()->create();
        $reviewer = User::factory()->create();

        $book->genres()->attach($genre);
        $review = Review::factory()->for($book)->create();
        $review->likedByUsers()->attach($reviewer);
        $reviewer->favoriteBooks()->attach($book);
        $otherReview = Review::factory()->for($otherBook)->create();
        $reviewer->favoriteBooks()->attach($otherBook);

        $this->actingAs($owner)
            ->delete(route('books.destroy', $book))
            ->assertRedirect('/')
            ->assertSessionHas('success', '書籍を削除しました。');

        $this->assertModelMissing($book);
        $this->assertDatabaseMissing('book_genre', ['book_id' => $book->id]);
        $this->assertDatabaseMissing('reviews', ['book_id' => $book->id]);
        $this->assertDatabaseMissing('review_likes', ['review_id' => $review->id]);
        $this->assertDatabaseMissing('favorites', ['book_id' => $book->id]);

        // ほかのデータは残る
        $this->assertModelExists($genre);
        $this->assertModelExists($reviewer);
        $this->assertModelExists($otherBook);
        $this->assertModelExists($otherReview);
        $this->assertDatabaseHas('favorites', ['book_id' => $otherBook->id, 'user_id' => $reviewer->id]);
    }

    public function test_non_owner_cannot_delete_book(): void
    {
        $book = Book::factory()->create();

        $this->actingAs(User::factory()->create())
            ->delete(route('books.destroy', $book))
            ->assertForbidden();

        $this->assertModelExists($book);
    }

    public function test_guest_is_redirected_to_login_when_deleting(): void
    {
        $book = Book::factory()->create();

        $this->delete(route('books.destroy', $book))->assertRedirect('/login');

        $this->assertModelExists($book);
    }

    public function test_deleted_book_detail_returns_not_found(): void
    {
        $owner = User::factory()->create();
        $book = Book::factory()->for($owner)->create();

        $this->actingAs($owner)->delete(route('books.destroy', $book));

        $this->get(route('books.show', $book->id))->assertNotFound();
    }

    // ---- 未実装機能のルート名（Blade が参照） ----

    public function test_route_names_used_by_the_detail_view_are_defined(): void
    {
        $book = Book::factory()->create();
        $review = Review::factory()->for($book)->create();

        $this->assertSame('/books/'.$book->id.'/reviews', route('reviews.store', $book, false));
        $this->assertSame('/reviews/'.$review->id.'/like', route('reviews.like', $review, false));
        $this->assertSame('/reviews/'.$review->id.'/edit', route('reviews.edit', $review, false));
        $this->assertSame('/reviews/'.$review->id, route('reviews.destroy', $review, false));
    }
}
