<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\User;
use Database\Seeders\BookSeeder;
use Database\Seeders\GenreSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class BookSeederTest extends TestCase
{
    use RefreshDatabase;

    private function seedBooks(): void
    {
        $this->seed([UserSeeder::class, GenreSeeder::class, BookSeeder::class]);
    }

    public function test_seeder_creates_eleven_books(): void
    {
        $this->seedBooks();

        $this->assertDatabaseCount('books', 11);
        $this->assertDatabaseHas('books', [
            'title' => '吾輩は猫である',
            'author' => '夏目漱石',
            'isbn' => '9784101010014',
            'published_date' => '1905-01-01',
        ]);
        $this->assertDatabaseHas('books', [
            'title' => 'コンテナ物語',
            'author' => 'マルク・レビンソン',
            'isbn' => '9784822251468',
            'published_date' => '2007-01-18',
        ]);
    }

    public function test_all_books_are_registered_by_the_first_user(): void
    {
        $this->seedBooks();

        $firstUser = User::first();

        $this->assertSame('山田太郎', $firstUser->name);
        $this->assertSame(11, $firstUser->books()->count());
    }

    public function test_books_have_description_and_numbered_image_url(): void
    {
        $this->seedBooks();

        $books = Book::orderBy('id')->get();

        foreach ($books as $index => $book) {
            $this->assertNotEmpty($book->description);
            $this->assertSame(
                'https://placehold.co/200x300/e2e8f0/475569?text='.($index + 1),
                $book->image_url,
            );
        }
    }

    public function test_books_are_linked_to_their_genres(): void
    {
        $this->seedBooks();

        $expectedGenres = [
            '吾輩は猫である' => ['小説'],
            '人を動かす' => ['ビジネス', '自己啓発'],
            'リーダブルコード' => ['技術書'],
            '7つの習慣' => ['ビジネス', '自己啓発'],
            '坊っちゃん' => ['小説'],
            'サピエンス全史' => ['歴史', '科学'],
            'Clean Code' => ['技術書'],
            '嫌われる勇気' => ['自己啓発'],
            '火花' => ['小説'],
            'FACTFULNESS' => ['ビジネス', '科学'],
            'コンテナ物語' => ['ビジネス', '歴史'],
        ];

        foreach ($expectedGenres as $title => $genreNames) {
            $actualNames = Book::where('title', $title)->first()->genres->pluck('name')->sort()->values()->all();

            $this->assertSame(collect($genreNames)->sort()->values()->all(), $actualNames, $title);
        }

        $this->assertDatabaseCount('book_genre', 16);
    }

    public function test_running_seeder_twice_does_not_duplicate_books_or_genre_links(): void
    {
        $this->seedBooks();
        $this->seed(BookSeeder::class);

        $this->assertDatabaseCount('books', 11);
        $this->assertDatabaseCount('book_genre', 16);
    }

    public function test_seeder_fails_without_users(): void
    {
        $this->seed(GenreSeeder::class);

        $this->expectException(ModelNotFoundException::class);
        $this->seed(BookSeeder::class);
    }

    public function test_seeder_fails_without_genres(): void
    {
        $this->seed(UserSeeder::class);

        $this->expectException(RuntimeException::class);
        $this->seed(BookSeeder::class);
    }
}
