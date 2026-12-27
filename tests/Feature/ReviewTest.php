<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    private const ALREADY_REVIEWED = 'この書籍にはすでにレビューを投稿しています。';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    // ---- 投稿 ----

    public function test_user_can_post_a_review(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $this->actingAs($user)
            ->post(route('reviews.store', $book), ['rating' => 4, 'comment' => '面白かった。'])
            ->assertRedirect(route('books.show', $book))
            ->assertSessionHas('success', 'レビューを投稿しました。');

        $review = Review::firstOrFail();
        $this->assertSame($user->id, $review->user_id);
        $this->assertSame($book->id, $review->book_id);
        $this->assertSame(4, $review->rating);
        $this->assertSame('面白かった。', $review->comment);
    }

    public function test_posted_review_is_shown_on_the_book_detail(): void
    {
        $user = User::factory()->create(['name' => '山田太郎']);
        $book = Book::factory()->create();

        $this->actingAs($user)
            ->followingRedirects()
            ->post(route('reviews.store', $book), ['rating' => 5, 'comment' => '最高の一冊'])
            ->assertOk()
            ->assertSee('レビューを投稿しました。')
            ->assertSee('最高の一冊')
            ->assertSee('山田太郎');
    }

    public function test_comment_is_optional(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('reviews.store', Book::factory()->create()), ['rating' => 3, 'comment' => ''])
            ->assertSessionHasNoErrors();

        $this->assertNull(Review::firstOrFail()->comment);
    }

    public function test_user_can_review_a_book_they_registered(): void
    {
        $owner = User::factory()->create();
        $book = Book::factory()->for($owner)->create();

        $this->actingAs($owner)
            ->post(route('reviews.store', $book), ['rating' => 5])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('reviews', 1);
    }

    public function test_boundary_values_are_accepted(): void
    {
        $book = Book::factory()->create();

        foreach ([1, 5] as $rating) {
            $this->actingAs(User::factory()->create())
                ->post(route('reviews.store', $book), ['rating' => $rating, 'comment' => str_repeat('あ', 1000)])
                ->assertSessionHasNoErrors();
        }

        $this->assertDatabaseCount('reviews', 2);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string, 2: string}>
     */
    public static function invalidInputProvider(): array
    {
        return [
            '評価が空' => [['rating' => ''], 'rating', '評価を入力してください。'],
            '評価が0' => [['rating' => 0], 'rating', '評価は1から5の間で入力してください。'],
            '評価が6' => [['rating' => 6], 'rating', '評価は1から5の間で入力してください。'],
            '評価が整数でない' => [['rating' => 'abc'], 'rating', '評価は整数で入力してください。'],
            '評価が小数' => [['rating' => '3.5'], 'rating', '評価は整数で入力してください。'],
            'コメントが1001文字' => [['rating' => 3, 'comment' => str_repeat('あ', 1001)], 'comment', 'コメントは1000文字以内で入力してください。'],
        ];
    }

    /**
     * @dataProvider invalidInputProvider
     */
    public function test_store_rejects_invalid_input(array $input, string $field, string $message): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('reviews.store', Book::factory()->create()), $input)
            ->assertSessionHasErrors([$field => $message]);

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_validation_errors_and_old_input_are_shown_on_the_book_detail(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();

        $this->actingAs($user)
            ->from(route('books.show', $book))
            ->post(route('reviews.store', $book), ['rating' => '', 'comment' => '残るコメント'])
            ->assertRedirect(route('books.show', $book));

        $this->actingAs($user)
            ->get(route('books.show', $book))
            ->assertSee('評価を入力してください。')
            ->assertSee('残るコメント');
    }

    public function test_guest_is_redirected_to_login_when_posting(): void
    {
        $this->post(route('reviews.store', Book::factory()->create()), ['rating' => 5])
            ->assertRedirect('/login');

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_posting_to_an_unknown_book_returns_not_found(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('reviews.store', 999999), ['rating' => 5])
            ->assertNotFound();
    }

    public function test_user_id_and_book_id_cannot_be_set_through_the_request(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $book = Book::factory()->create();
        $otherBook = Book::factory()->create();

        $this->actingAs($user)
            ->post(route('reviews.store', $book), ['rating' => 5, 'user_id' => $other->id, 'book_id' => $otherBook->id]);

        $review = Review::firstOrFail();
        $this->assertSame($user->id, $review->user_id);
        $this->assertSame($book->id, $review->book_id);
    }

    // ---- 1ユーザー1書籍につき1件 ----

    public function test_user_cannot_review_the_same_book_twice(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        Review::factory()->for($book)->for($user)->create(['rating' => 2, 'comment' => '最初のレビュー']);

        $this->actingAs($user)
            ->post(route('reviews.store', $book), ['rating' => 5, 'comment' => '二つ目'])
            ->assertSessionHasErrors(['rating' => self::ALREADY_REVIEWED]);

        $this->assertDatabaseCount('reviews', 1);
        $this->assertSame('最初のレビュー', Review::firstOrFail()->comment);
    }

    public function test_already_reviewed_message_is_shown_on_the_book_detail(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create();
        Review::factory()->for($book)->for($user)->create();

        $this->actingAs($user)
            ->from(route('books.show', $book))
            ->post(route('reviews.store', $book), ['rating' => 5]);

        $this->actingAs($user)
            ->get(route('books.show', $book))
            ->assertSee(self::ALREADY_REVIEWED);
    }

    public function test_different_users_can_review_the_same_book(): void
    {
        $book = Book::factory()->create();
        Review::factory()->for($book)->create();

        $this->actingAs(User::factory()->create())
            ->post(route('reviews.store', $book), ['rating' => 4])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('reviews', 2);
    }

    public function test_same_user_can_review_different_books(): void
    {
        $user = User::factory()->create();
        Review::factory()->for($user)->create();

        $this->actingAs($user)
            ->post(route('reviews.store', Book::factory()->create()), ['rating' => 4])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('reviews', 2);
    }

    // ---- 編集フォーム ----

    public function test_owner_sees_edit_form_with_existing_values(): void
    {
        $owner = User::factory()->create();
        $review = Review::factory()->for($owner)->for(Book::factory()->create(['title' => '対象の書籍']))
            ->create(['rating' => 4, 'comment' => '編集前のコメント']);

        $this->actingAs($owner)
            ->get(route('reviews.edit', $review))
            ->assertOk()
            ->assertViewIs('reviews.edit')
            ->assertSee('対象の書籍')
            ->assertSee('編集前のコメント')
            ->assertSeeInOrder(['name="rating"', 'value="4"', 'checked'], false);
    }

    public function test_non_owner_cannot_view_edit_form(): void
    {
        $review = Review::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('reviews.edit', $review))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login_from_edit_update_and_destroy(): void
    {
        $review = Review::factory()->create(['rating' => 3]);

        $this->get(route('reviews.edit', $review))->assertRedirect('/login');
        $this->put(route('reviews.update', $review), ['rating' => 5])->assertRedirect('/login');
        $this->delete(route('reviews.destroy', $review))->assertRedirect('/login');

        $this->assertSame(3, $review->fresh()->rating);
    }

    // ---- 更新 ----

    public function test_owner_can_update_a_review(): void
    {
        $owner = User::factory()->create();
        $review = Review::factory()->for($owner)->create(['rating' => 2, 'comment' => '更新前']);

        $this->actingAs($owner)
            ->put(route('reviews.update', $review), ['rating' => 5, 'comment' => '更新後'])
            ->assertRedirect(route('books.show', $review->book_id))
            ->assertSessionHas('success', 'レビューを更新しました。');

        $review->refresh();
        $this->assertSame(5, $review->rating);
        $this->assertSame('更新後', $review->comment);
        $this->assertSame($owner->id, $review->user_id);
    }

    public function test_update_rejects_invalid_input(): void
    {
        $owner = User::factory()->create();
        $review = Review::factory()->for($owner)->create(['rating' => 3, 'comment' => '変更されない']);

        $this->actingAs($owner)
            ->put(route('reviews.update', $review), ['rating' => 6, 'comment' => str_repeat('あ', 1001)])
            ->assertSessionHasErrors(['rating', 'comment']);

        $review->refresh();
        $this->assertSame(3, $review->rating);
        $this->assertSame('変更されない', $review->comment);
    }

    public function test_non_owner_cannot_update_a_review(): void
    {
        $review = Review::factory()->create(['rating' => 3]);

        $this->actingAs(User::factory()->create())
            ->put(route('reviews.update', $review), ['rating' => 1])
            ->assertForbidden();

        $this->assertSame(3, $review->fresh()->rating);
    }

    public function test_non_owner_gets_forbidden_even_with_invalid_input(): void
    {
        $review = Review::factory()->create();

        $this->actingAs(User::factory()->create())
            ->put(route('reviews.update', $review), ['rating' => 99])
            ->assertForbidden();
    }

    public function test_user_id_and_book_id_cannot_be_changed_on_update(): void
    {
        $owner = User::factory()->create();
        $review = Review::factory()->for($owner)->create();
        $bookId = $review->book_id;

        $this->actingAs($owner)
            ->put(route('reviews.update', $review), [
                'rating' => 5,
                'user_id' => User::factory()->create()->id,
                'book_id' => Book::factory()->create()->id,
            ]);

        $review->refresh();
        $this->assertSame($owner->id, $review->user_id);
        $this->assertSame($bookId, $review->book_id);
    }

    // ---- 削除 ----

    public function test_owner_can_delete_a_review_and_its_likes(): void
    {
        $owner = User::factory()->create();
        $liker = User::factory()->create();
        $review = Review::factory()->for($owner)->create();
        $otherReview = Review::factory()->for($review->book)->create();
        $review->likedByUsers()->attach($liker);
        $otherReview->likedByUsers()->attach($liker);

        $this->actingAs($owner)
            ->delete(route('reviews.destroy', $review))
            ->assertRedirect(route('books.show', $review->book_id))
            ->assertSessionHas('success', 'レビューを削除しました。');

        $this->assertModelMissing($review);
        $this->assertDatabaseMissing('review_likes', ['review_id' => $review->id]);

        // ほかのレビューやいいねは残る
        $this->assertModelExists($otherReview);
        $this->assertDatabaseHas('review_likes', ['review_id' => $otherReview->id, 'user_id' => $liker->id]);
        $this->assertModelExists($liker);
    }

    public function test_user_can_review_again_after_deleting_the_review(): void
    {
        $user = User::factory()->create();
        $review = Review::factory()->for($user)->create();

        $this->actingAs($user)->delete(route('reviews.destroy', $review));

        $this->actingAs($user)
            ->post(route('reviews.store', $review->book_id), ['rating' => 4])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('reviews', 1);
    }

    public function test_non_owner_cannot_delete_a_review(): void
    {
        $review = Review::factory()->create();

        $this->actingAs(User::factory()->create())
            ->delete(route('reviews.destroy', $review))
            ->assertForbidden();

        $this->assertModelExists($review);
    }

    // ---- 詳細画面のボタン表示 ----

    public function test_only_the_author_sees_edit_and_delete_buttons_on_the_book_detail(): void
    {
        $author = User::factory()->create();
        $book = Book::factory()->create();
        $review = Review::factory()->for($book)->for($author)->create();

        $editLink = 'href="'.route('reviews.edit', $review).'"';
        $deleteForm = 'action="'.route('reviews.destroy', $review).'"';

        $this->actingAs($author)->get(route('books.show', $book))
            ->assertSee($editLink, false)
            ->assertSee($deleteForm, false);

        $this->actingAs(User::factory()->create())->get(route('books.show', $book))
            ->assertDontSee($editLink, false)
            ->assertDontSee($deleteForm, false);

        auth()->logout();

        $this->get(route('books.show', $book))
            ->assertDontSee($editLink, false)
            ->assertDontSee($deleteForm, false);
    }
}
