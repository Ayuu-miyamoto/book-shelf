<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BookListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guest_can_view_the_book_list(): void
    {
        Book::factory()->create(['title' => '吾輩は猫である', 'author' => '夏目漱石']);

        $this->get('/')
            ->assertOk()
            ->assertViewIs('books.index')
            ->assertSee('書籍一覧')
            ->assertSee('吾輩は猫である')
            ->assertSee('夏目漱石');
    }

    public function test_book_list_is_only_available_at_the_root_url(): void
    {
        $this->assertSame('/', route('books.index', absolute: false));

        // /books は書籍登録（POST）のURLのため、GET では一覧を表示しない
        $this->get('/books')->assertStatus(405);
    }

    public function test_empty_message_is_shown_without_books(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('書籍が登録されていません。');
    }

    public function test_books_are_paginated_ten_per_page(): void
    {
        Book::factory()->count(12)->create();

        $this->get('/')
            ->assertOk()
            ->assertViewHas('books', fn ($books) => $books->count() === 10 && $books->total() === 12)
            ->assertSee('page=2', false);

        $this->get('/?page=2')
            ->assertOk()
            ->assertViewHas('books', fn ($books) => $books->count() === 2);
    }

    public function test_books_are_ordered_by_newest_registration_first(): void
    {
        Book::factory()->create(['title' => '古い本', 'created_at' => now()->subDays(2)]);
        Book::factory()->create(['title' => '新しい本', 'created_at' => now()]);
        Book::factory()->create(['title' => '真ん中の本', 'created_at' => now()->subDay()]);

        $this->get('/')->assertSeeInOrder(['新しい本', '真ん中の本', '古い本']);
    }

    public function test_books_registered_at_the_same_time_are_ordered_by_newest_id_first(): void
    {
        $createdAt = now()->startOfSecond();
        $first = Book::factory()->create(['title' => '先に登録した本', 'created_at' => $createdAt]);
        $second = Book::factory()->create(['title' => '後に登録した本', 'created_at' => $createdAt]);

        $this->get('/')
            ->assertViewHas('books', fn ($books) => $books->pluck('id')->all() === [$second->id, $first->id]);
    }

    public function test_genres_of_each_book_are_shown(): void
    {
        $book = Book::factory()->create();
        $book->genres()->attach([
            Genre::factory()->create(['name' => '小説'])->id,
            Genre::factory()->create(['name' => '歴史'])->id,
        ]);

        $this->get('/')
            ->assertSee('小説')
            ->assertSee('歴史');
    }

    public function test_average_rating_is_shown_when_the_book_has_reviews(): void
    {
        $book = Book::factory()->create();
        Review::factory()->for($book)->create(['rating' => 3]);
        Review::factory()->for($book)->create(['rating' => 4]);

        $this->get('/')->assertSee('(3.5)');
    }

    public function test_average_rating_is_not_shown_without_reviews(): void
    {
        Book::factory()->create();

        $this->get('/')->assertDontSee('(0.0)');
    }

    public function test_book_title_links_to_the_book_detail(): void
    {
        $book = Book::factory()->create();

        $this->get('/')->assertSee('href="'.route('books.show', $book).'"', false);
    }

    public function test_guest_is_redirected_to_login_from_the_register_book_button(): void
    {
        $this->get('/')
            ->assertSee('href="'.route('books.create').'"', false);

        $this->get(route('books.create'))->assertRedirect('/login');
    }

    public function test_guest_cannot_use_book_write_routes(): void
    {
        $book = Book::factory()->create();

        $this->post(route('books.store'))->assertRedirect('/login');
        $this->get(route('books.edit', $book))->assertRedirect('/login');
        $this->put(route('books.update', $book))->assertRedirect('/login');
        $this->delete(route('books.destroy', $book))->assertRedirect('/login');
    }

    public function test_authenticated_user_can_view_the_book_list(): void
    {
        $this->actingAs(User::factory()->create());

        Book::factory()->create(['title' => 'ログイン中に見る本']);

        $this->get('/')
            ->assertOk()
            ->assertSee('ログイン中に見る本');
    }

    public function test_number_of_queries_does_not_depend_on_the_number_of_books(): void
    {
        $genres = Genre::factory()->count(3)->create();

        $this->createBooksWithRelations(2, $genres);
        $queriesWithFewBooks = $this->countQueriesOfBookList();

        $this->createBooksWithRelations(8, $genres);
        $queriesWithManyBooks = $this->countQueriesOfBookList();

        $this->assertSame($queriesWithFewBooks, $queriesWithManyBooks);
    }

    private function createBooksWithRelations(int $count, $genres): void
    {
        Book::factory()->count($count)->create()->each(function (Book $book) use ($genres) {
            $book->genres()->attach($genres->pluck('id'));
            Review::factory()->for($book)->create();
        });
    }

    private function countQueriesOfBookList(): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->get('/')->assertOk();

        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }
}
