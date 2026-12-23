<?php

namespace Database\Seeders;

use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class ReviewLikeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * UserSeeder と ReviewSeeder の実行後に呼び出すこと（DatabaseSeeder が順序を保証する）。
     *
     * レビューの並び順（id 順）に、いいね数を 0 → 1 → 2 → 3 人の順で繰り返し割り当てる。
     * いいねするユーザーは、レビューの投稿者を除いたユーザーから順番に選ぶ（乱数は使わない）。
     */
    public function run(): void
    {
        $users = User::orderBy('id')->get();
        $reviews = Review::orderBy('id')->get();

        if ($reviews->isEmpty()) {
            throw new RuntimeException('レビューが見つかりません。ReviewSeeder を先に実行してください。');
        }

        foreach ($reviews as $index => $review) {
            $likeCount = $index % 4;

            // 自分のレビューにはいいねしない
            $candidates = $users->where('id', '!=', $review->user_id)->values();

            $likerIds = [];
            for ($offset = 0; $offset < $likeCount; $offset++) {
                $likerIds[] = $candidates[($index + $offset) % $candidates->count()]->id;
            }

            // すでに登録済みのいいねは重複させない
            $review->likedByUsers()->syncWithoutDetaching($likerIds);
        }
    }
}
