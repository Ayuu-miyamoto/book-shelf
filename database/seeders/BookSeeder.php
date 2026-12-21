<?php

namespace Database\Seeders;

use App\Models\Genre;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class BookSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * UserSeeder と GenreSeeder の実行後に呼び出すこと。
     */
    public function run(): void
    {
        // 登録者は最初のユーザー（山田太郎）
        $user = User::firstOrFail();

        foreach ($this->books() as $index => $book) {
            $genreIds = Genre::whereIn('name', $book['genres'])->pluck('id');

            if ($genreIds->count() !== count($book['genres'])) {
                throw new RuntimeException("「{$book['title']}」のジャンルが見つかりません。GenreSeeder を先に実行してください。");
            }

            // ISBN が重複する場合は登録しない
            $createdBook = $user->books()->firstOrCreate(
                ['isbn' => $book['isbn']],
                [
                    'title' => $book['title'],
                    'author' => $book['author'],
                    'published_date' => $book['published_date'],
                    'description' => $book['description'],
                    'image_url' => 'https://placehold.co/200x300/e2e8f0/475569?text='.($index + 1),
                ],
            );

            $createdBook->genres()->sync($genreIds);
        }
    }

    /**
     * 投入する書籍データ（image_url の番号は並び順の 1〜11）
     *
     * @return array<int, array<string, mixed>>
     */
    private function books(): array
    {
        return [
            [
                'title' => '吾輩は猫である',
                'author' => '夏目漱石',
                'isbn' => '9784101010014',
                'published_date' => '1905-01-01',
                'genres' => ['小説'],
                'description' => '中学校の英語教師の家に飼われる猫の視点から、人間社会を風刺的に描いた夏目漱石の長編小説。',
            ],
            [
                'title' => '人を動かす',
                'author' => 'D・カーネギー',
                'isbn' => '9784422100524',
                'published_date' => '1936-10-01',
                'genres' => ['ビジネス', '自己啓発'],
                'description' => '人間関係の原則を具体的なエピソードとともに解説した、自己啓発書の古典。',
            ],
            [
                'title' => 'リーダブルコード',
                'author' => 'Dustin Boswell',
                'isbn' => '9784873115658',
                'published_date' => '2012-06-23',
                'genres' => ['技術書'],
                'description' => '読みやすく理解しやすいコードを書くためのテクニックを、実例とともに紹介する技術書。',
            ],
            [
                'title' => '7つの習慣',
                'author' => 'スティーブン・R・コヴィー',
                'isbn' => '9784863940246',
                'published_date' => '2013-08-30',
                'genres' => ['ビジネス', '自己啓発'],
                'description' => '人格を土台に、成功するための7つの習慣を説いたビジネス・自己啓発書。',
            ],
            [
                'title' => '坊っちゃん',
                'author' => '夏目漱石',
                'isbn' => '9784101010021',
                'published_date' => '1906-04-01',
                'genres' => ['小説'],
                'description' => '正義感の強い江戸っ子の青年が、四国の中学校に教師として赴任して巻き起こす騒動を描いた小説。',
            ],
            [
                'title' => 'サピエンス全史',
                'author' => 'ユヴァル・ノア・ハラリ',
                'isbn' => '9784309226712',
                'published_date' => '2016-09-08',
                'genres' => ['歴史', '科学'],
                'description' => '認知革命・農業革命・科学革命を軸に、人類の歴史をたどる世界的ベストセラー。',
            ],
            [
                'title' => 'Clean Code',
                'author' => 'Robert C. Martin',
                'isbn' => '9784048930598',
                'published_date' => '2017-12-18',
                'genres' => ['技術書'],
                'description' => '保守しやすく読みやすいコードを書くための原則と実践を解説した、ソフトウェア開発の定番書。',
            ],
            [
                'title' => '嫌われる勇気',
                'author' => '岸見一郎・古賀史健',
                'isbn' => '9784478025819',
                'published_date' => '2013-12-13',
                'genres' => ['自己啓発'],
                'description' => 'アドラー心理学の考え方を、青年と哲人の対話形式でわかりやすく紹介した自己啓発書。',
            ],
            [
                'title' => '火花',
                'author' => '又吉直樹',
                'isbn' => '9784163902302',
                'published_date' => '2015-03-11',
                'genres' => ['小説'],
                'description' => '売れない若手芸人と、彼が師と仰ぐ先輩芸人との交流を描いた長編小説。',
            ],
            [
                'title' => 'FACTFULNESS',
                'author' => 'ハンス・ロスリング',
                'isbn' => '9784822289607',
                'published_date' => '2019-01-11',
                'genres' => ['ビジネス', '科学'],
                'description' => '思い込みを避け、データをもとに世界を正しく見るための習慣を紹介する一冊。',
            ],
            [
                'title' => 'コンテナ物語',
                'author' => 'マルク・レビンソン',
                'isbn' => '9784822251468',
                'published_date' => '2007-01-18',
                'genres' => ['ビジネス', '歴史'],
                'description' => 'コンテナ輸送の登場が、世界の物流と経済にもたらした変化を描いたノンフィクション。',
            ],
        ];
    }
}
