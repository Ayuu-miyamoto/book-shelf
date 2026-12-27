<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookCreateEditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * @return array<string, mixed>
     */
    private function validInput(array $overrides = []): array
    {
        return array_merge([
            'title' => '吾輩は猫である',
            'author' => '夏目漱石',
            'isbn' => '9784003101018',
            'published_date' => '1905-01-01',
            'description' => '猫の視点で描かれた小説。',
            'image_url' => 'https://example.com/cat.jpg',
            'genres' => [Genre::factory()->create()->id],
        ], $overrides);
    }

    // ---- 登録フォーム ----

    public function test_create_form_shows_inputs_and_all_genres(): void
    {
        Genre::factory()->create(['name' => '小説']);
        Genre::factory()->create(['name' => '歴史']);

        $this->actingAs(User::factory()->create())
            ->get(route('books.create'))
            ->assertOk()
            ->assertViewIs('books.create')
            ->assertSee('name="title"', false)
            ->assertSee('name="author"', false)
            ->assertSee('name="isbn"', false)
            ->assertSee('name="published_date"', false)
            ->assertSee('name="description"', false)
            ->assertSee('name="image_url"', false)
            ->assertSee('name="genres[]"', false)
            ->assertSee('小説')
            ->assertSee('歴史');
    }

    public function test_guest_is_redirected_to_login_from_create_and_store(): void
    {
        $this->get(route('books.create'))->assertRedirect('/login');
        $this->post(route('books.store'), $this->validInput())->assertRedirect('/login');

        $this->assertDatabaseCount('books', 0);
    }

    // ---- 登録処理 ----

    public function test_book_is_created_with_creator_and_genres(): void
    {
        $user = User::factory()->create();
        $genres = Genre::factory()->count(2)->create();

        $response = $this->actingAs($user)
            ->post(route('books.store'), $this->validInput(['genres' => $genres->pluck('id')->all()]));

        $book = Book::firstOrFail();
        $response->assertRedirect(route('books.show', $book))
            ->assertSessionHas('success', '書籍を登録しました。');

        $this->assertSame($user->id, $book->user_id);
        $this->assertSame('吾輩は猫である', $book->title);
        $this->assertSame('9784003101018', $book->isbn);
        $this->assertEqualsCanonicalizing($genres->pluck('id')->all(), $book->genres->pluck('id')->all());
    }

    public function test_description_and_image_url_are_optional(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('books.store'), $this->validInput(['description' => '', 'image_url' => '']))
            ->assertSessionHasNoErrors();

        $book = Book::firstOrFail();
        $this->assertNull($book->description);
        $this->assertNull($book->image_url);
    }

    public function test_future_published_date_is_allowed(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('books.store'), $this->validInput(['published_date' => now()->addYear()->toDateString()]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('books', 1);
    }

    public function test_boundary_lengths_are_accepted(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('books.store'), $this->validInput([
                'title' => str_repeat('あ', 255),
                'author' => str_repeat('い', 255),
                'description' => str_repeat('う', 1000),
                'image_url' => 'https://example.com/'.str_repeat('a', 235),
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('books', 1);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string, 2: string}>
     */
    public static function invalidInputProvider(): array
    {
        return [
            'タイトルが空' => [['title' => ''], 'title', 'タイトルを入力してください。'],
            'タイトルが256文字' => [['title' => str_repeat('あ', 256)], 'title', 'タイトルは255文字以内で入力してください。'],
            '著者が空' => [['author' => ''], 'author', '著者を入力してください。'],
            '著者が256文字' => [['author' => str_repeat('あ', 256)], 'author', '著者は255文字以内で入力してください。'],
            'ISBNが空' => [['isbn' => ''], 'isbn', 'ISBN-13を入力してください。'],
            'ISBNが12桁' => [['isbn' => '978400310101'], 'isbn', 'ISBN-13は13桁で入力してください。'],
            'ISBNが14桁' => [['isbn' => '97840031010181'], 'isbn', 'ISBN-13は13桁で入力してください。'],
            'ISBNに数字以外' => [['isbn' => '978400310101X'], 'isbn', 'ISBN-13は13桁で入力してください。'],
            '出版日が空' => [['published_date' => ''], 'published_date', '出版日を入力してください。'],
            '出版日が日付でない' => [['published_date' => 'abc'], 'published_date', '出版日は正しい日付を入力してください。'],
            '説明が1001文字' => [['description' => str_repeat('あ', 1001)], 'description', '説明は1000文字以内で入力してください。'],
            '画像URLがURL形式でない' => [['image_url' => 'not-a-url'], 'image_url', '画像URLは正しいURL形式で入力してください。'],
            '画像URLが256文字' => [['image_url' => 'https://example.com/'.str_repeat('a', 236)], 'image_url', '画像URLは255文字以内で入力してください。'],
            'ジャンル未選択' => [['genres' => []], 'genres', 'ジャンルを入力してください。'],
            'ジャンルが配列でない' => [['genres' => 'abc'], 'genres', 'ジャンルは配列で指定してください。'],
            '存在しないジャンル' => [['genres' => [999999]], 'genres.0', '選択されたジャンルは正しくありません。'],
        ];
    }

    /**
     * @dataProvider invalidInputProvider
     */
    public function test_store_rejects_invalid_input(array $overrides, string $field, string $message): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('books.store'), $this->validInput($overrides))
            ->assertSessionHasErrors([$field => $message]);

        $this->assertDatabaseCount('books', 0);
    }

    public function test_store_rejects_duplicate_isbn(): void
    {
        Book::factory()->create(['isbn' => '9784003101018']);

        $this->actingAs(User::factory()->create())
            ->post(route('books.store'), $this->validInput())
            ->assertSessionHasErrors(['isbn' => 'このISBN-13はすでに登録されています。']);

        $this->assertDatabaseCount('books', 1);
    }

    public function test_validation_errors_and_old_input_are_shown_on_the_create_form(): void
    {
        $user = User::factory()->create();
        $genre = Genre::factory()->create();

        $this->actingAs($user)
            ->from(route('books.create'))
            ->post(route('books.store'), $this->validInput(['title' => '', 'author' => '残る著者', 'genres' => [$genre->id]]))
            ->assertRedirect(route('books.create'));

        $this->actingAs($user)
            ->get(route('books.create'))
            ->assertSee('タイトルを入力してください。')
            ->assertSee('value="残る著者"', false)
            ->assertSeeInOrder(['value="'.$genre->id.'"', 'checked'], false);
    }

    // ---- 編集フォーム ----

    public function test_owner_sees_edit_form_with_existing_values(): void
    {
        $owner = User::factory()->create();
        $book = Book::factory()->for($owner)->create(['title' => '編集前のタイトル', 'isbn' => '9784003101018', 'published_date' => '1905-01-01']);
        $selected = Genre::factory()->create(['name' => '選択済み']);
        $unselected = Genre::factory()->create(['name' => '未選択']);
        $book->genres()->attach($selected);

        $this->actingAs($owner)
            ->get(route('books.edit', $book))
            ->assertOk()
            ->assertViewIs('books.edit')
            ->assertSee('value="編集前のタイトル"', false)
            ->assertSee('value="9784003101018"', false)
            ->assertSee('value="1905-01-01"', false)
            ->assertSee('選択済み')
            ->assertSee('未選択')
            ->assertSeeInOrder(['value="'.$selected->id.'"', 'checked', 'value="'.$unselected->id.'"'], false);
    }

    public function test_non_owner_cannot_view_edit_form(): void
    {
        $book = Book::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('books.edit', $book))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login_from_edit_and_update(): void
    {
        $book = Book::factory()->create(['title' => '変更されない']);

        $this->get(route('books.edit', $book))->assertRedirect('/login');
        $this->put(route('books.update', $book), $this->validInput())->assertRedirect('/login');

        $this->assertSame('変更されない', $book->fresh()->title);
    }

    // ---- 更新処理 ----

    public function test_owner_can_update_book_and_replace_genres(): void
    {
        $owner = User::factory()->create();
        $book = Book::factory()->for($owner)->create();
        $oldGenre = Genre::factory()->create();
        $newGenres = Genre::factory()->count(2)->create();
        $book->genres()->attach($oldGenre);

        $this->actingAs($owner)
            ->put(route('books.update', $book), $this->validInput([
                'title' => '更新後のタイトル',
                'genres' => $newGenres->pluck('id')->all(),
            ]))
            ->assertRedirect(route('books.show', $book))
            ->assertSessionHas('success', '書籍を更新しました。');

        $book->refresh();
        $this->assertSame('更新後のタイトル', $book->title);
        $this->assertSame($owner->id, $book->user_id);
        $this->assertEqualsCanonicalizing($newGenres->pluck('id')->all(), $book->genres->pluck('id')->all());
    }

    public function test_owner_can_keep_the_same_isbn_on_update(): void
    {
        $owner = User::factory()->create();
        $book = Book::factory()->for($owner)->create(['isbn' => '9784003101018']);

        $this->actingAs($owner)
            ->put(route('books.update', $book), $this->validInput(['isbn' => '9784003101018']))
            ->assertSessionHasNoErrors();
    }

    public function test_update_rejects_isbn_of_another_book(): void
    {
        $owner = User::factory()->create();
        $book = Book::factory()->for($owner)->create(['isbn' => '9784000000001']);
        Book::factory()->create(['isbn' => '9784003101018']);

        $this->actingAs($owner)
            ->put(route('books.update', $book), $this->validInput(['isbn' => '9784003101018']))
            ->assertSessionHasErrors(['isbn' => 'このISBN-13はすでに登録されています。']);

        $this->assertSame('9784000000001', $book->fresh()->isbn);
    }

    public function test_update_rejects_invalid_input(): void
    {
        $owner = User::factory()->create();
        $book = Book::factory()->for($owner)->create(['title' => '変更されない']);

        $this->actingAs($owner)
            ->put(route('books.update', $book), $this->validInput(['title' => '', 'genres' => []]))
            ->assertSessionHasErrors(['title', 'genres']);

        $this->assertSame('変更されない', $book->fresh()->title);
    }

    public function test_non_owner_cannot_update_book(): void
    {
        $book = Book::factory()->create(['title' => '変更されない']);
        $genre = Genre::factory()->create();
        $book->genres()->attach($genre);

        $this->actingAs(User::factory()->create())
            ->put(route('books.update', $book), $this->validInput(['title' => '乗っ取り']))
            ->assertForbidden();

        $this->assertSame('変更されない', $book->fresh()->title);
        $this->assertSame([$genre->id], $book->genres()->pluck('genres.id')->all());
    }

    public function test_non_owner_gets_forbidden_even_with_invalid_input(): void
    {
        $book = Book::factory()->create();

        $this->actingAs(User::factory()->create())
            ->put(route('books.update', $book), $this->validInput(['title' => '']))
            ->assertForbidden();
    }

    public function test_user_id_cannot_be_changed_through_the_request(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $book = Book::factory()->for($owner)->create();

        $this->actingAs($owner)
            ->put(route('books.update', $book), $this->validInput(['user_id' => $other->id]));

        $this->assertSame($owner->id, $book->fresh()->user_id);

        $this->actingAs($owner)
            ->post(route('books.store'), $this->validInput(['isbn' => '9784000000002', 'user_id' => $other->id]));

        $this->assertSame($owner->id, Book::where('isbn', '9784000000002')->firstOrFail()->user_id);
    }
}
