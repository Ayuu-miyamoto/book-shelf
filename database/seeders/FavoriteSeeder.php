<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class FavoriteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * UserSeeder と BookSeeder の実行後に呼び出すこと（DatabaseSeeder が順序を保証する）。
     */
    public function run(): void
    {
        $users = User::all()->keyBy('email');
        $bookIds = Book::pluck('id', 'isbn');

        foreach ($this->favorites() as $email => $isbns) {
            $user = $users[$email]
                ?? throw new RuntimeException("ユーザー {$email} が見つかりません。UserSeeder を先に実行してください。");

            $favoriteBookIds = array_map(
                fn (string $isbn) => $bookIds[$isbn]
                    ?? throw new RuntimeException("ISBN {$isbn} の書籍が見つかりません。BookSeeder を先に実行してください。"),
                $isbns,
            );

            // すでに登録済みのお気に入りは重複させない
            $user->favoriteBooks()->syncWithoutDetaching($favoriteBookIds);
        }
    }

    /**
     * ユーザーごとのお気に入り書籍（ISBN）。各ユーザー3〜5冊。
     *
     * @return array<string, array<int, string>>
     */
    private function favorites(): array
    {
        return [
            // 山田太郎（4冊）: 吾輩は猫である、サピエンス全史、Clean Code、FACTFULNESS
            'yamada@example.com' => ['9784101010014', '9784309226712', '9784048930598', '9784822289607'],
            // 鈴木花子（5冊）: 吾輩は猫である、7つの習慣、サピエンス全史、嫌われる勇気、FACTFULNESS
            'suzuki@example.com' => ['9784101010014', '9784863940246', '9784309226712', '9784478025819', '9784822289607'],
            // 田中一郎（3冊）: リーダブルコード、Clean Code、コンテナ物語
            'tanaka@example.com' => ['9784873115658', '9784048930598', '9784822251468'],
            // 佐藤美咲（4冊）: リーダブルコード、坊っちゃん、サピエンス全史、FACTFULNESS
            'sato@example.com' => ['9784873115658', '9784101010021', '9784309226712', '9784822289607'],
            // 高橋健太（4冊）: 人を動かす、坊っちゃん、嫌われる勇気、火花
            'takahashi@example.com' => ['9784422100524', '9784101010021', '9784478025819', '9784163902302'],
        ];
    }
}
