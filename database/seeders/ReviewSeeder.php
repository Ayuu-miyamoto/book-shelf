<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class ReviewSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * UserSeeder と BookSeeder の実行後に呼び出すこと（DatabaseSeeder が順序を保証する）。
     * create を使用するため、単体で繰り返し実行するとレビューが重複して登録される。
     */
    public function run(): void
    {
        $users = User::all()->keyBy('email');
        $books = Book::all()->keyBy('isbn');

        // user_id / book_id は一括代入の対象外のため、シーダー内でのみ許可する
        Review::unguarded(function () use ($users, $books) {
            foreach ($this->reviews() as $review) {
                $user = $users[$review['email']]
                    ?? throw new RuntimeException("ユーザー {$review['email']} が見つかりません。UserSeeder を先に実行してください。");
                $book = $books[$review['isbn']]
                    ?? throw new RuntimeException("ISBN {$review['isbn']} の書籍が見つかりません。BookSeeder を先に実行してください。");

                Review::create([
                    'user_id' => $user->id,
                    'book_id' => $book->id,
                    'rating' => $review['rating'],
                    'comment' => $review['comment'],
                ]);
            }
        });
    }

    /**
     * 投入するレビューデータ（32件。各書籍に2〜4件、評価は3〜5）
     *
     * @return array<int, array{email: string, isbn: string, rating: int, comment: string}>
     */
    private function reviews(): array
    {
        $yamada = 'yamada@example.com';
        $suzuki = 'suzuki@example.com';
        $tanaka = 'tanaka@example.com';
        $sato = 'sato@example.com';
        $takahashi = 'takahashi@example.com';

        return [
            // 吾輩は猫である（4件）
            ['email' => $suzuki, 'isbn' => '9784101010014', 'rating' => 5, 'comment' => '猫の視点から人間を観察するユーモアが秀逸で、百年以上前の作品とは思えないほど楽しく読めました。'],
            ['email' => $tanaka, 'isbn' => '9784101010014', 'rating' => 4, 'comment' => '苦沙弥先生と周囲の人々のやり取りが可笑しい。文章のリズムが心地よく、何度でも読み返したくなります。'],
            ['email' => $sato, 'isbn' => '9784101010014', 'rating' => 4, 'comment' => '皮肉の効いた語り口が面白い。注釈を頼りに読み進めると、当時の風俗も分かって勉強になりました。'],
            ['email' => $takahashi, 'isbn' => '9784101010014', 'rating' => 3, 'comment' => '名作だと分かっていても、文体に慣れるまで少し時間がかかりました。後半にかけて引き込まれます。'],

            // 人を動かす（3件）
            ['email' => $yamada, 'isbn' => '9784422100524', 'rating' => 5, 'comment' => '相手の立場に立って考えることの大切さを、具体的なエピソードで学べます。仕事でも家庭でも役立つ一冊です。'],
            ['email' => $suzuki, 'isbn' => '9784422100524', 'rating' => 4, 'comment' => '批判せず、まず相手を認めるという原則が印象に残りました。実践するのは難しいけれど、読み返したい本です。'],
            ['email' => $takahashi, 'isbn' => '9784422100524', 'rating' => 4, 'comment' => '古い本ですが、人間関係の基本は今も変わらないと実感しました。要点がまとまっていて読みやすいです。'],

            // リーダブルコード（3件）
            ['email' => $tanaka, 'isbn' => '9784873115658', 'rating' => 5, 'comment' => '変数名や関数の分け方など、すぐに使えるテクニックが満載。コードレビューの前に読み返しています。'],
            ['email' => $sato, 'isbn' => '9784873115658', 'rating' => 5, 'comment' => '良い名前の付け方や、コメントの書き方の考え方が整理されていて、新人のうちに読めてよかったです。'],
            ['email' => $takahashi, 'isbn' => '9784873115658', 'rating' => 4, 'comment' => '例が多く、悪い例と改善例の対比が分かりやすい。チームで共有したい本です。'],

            // 7つの習慣（3件）
            ['email' => $yamada, 'isbn' => '9784863940246', 'rating' => 4, 'comment' => '「主体的である」という最初の習慣から、考え方を見直すきっかけになりました。ボリュームは多めです。'],
            ['email' => $suzuki, 'isbn' => '9784863940246', 'rating' => 5, 'comment' => '優先順位の付け方や「終わりを思い描くことから始める」という考え方が、日々の行動に役立っています。'],
            ['email' => $tanaka, 'isbn' => '9784863940246', 'rating' => 3, 'comment' => '内容は充実していますが、抽象的な話が続く部分があり、読み切るのに時間がかかりました。'],

            // 坊っちゃん（2件）
            ['email' => $sato, 'isbn' => '9784101010021', 'rating' => 5, 'comment' => '主人公の真っ直ぐな性格がとても痛快で、一気に読めました。赴任先での騒動の描写も楽しいです。'],
            ['email' => $takahashi, 'isbn' => '9784101010021', 'rating' => 4, 'comment' => 'テンポが良く、短い時間で読み終えられます。登場人物のあだ名が個性的で印象に残りました。'],

            // サピエンス全史（4件）
            ['email' => $yamada, 'isbn' => '9784309226712', 'rating' => 5, 'comment' => '認知革命から科学革命まで、人類の歩みを大きな視点で捉え直せる。読み終えた後、世界の見え方が変わりました。'],
            ['email' => $suzuki, 'isbn' => '9784309226712', 'rating' => 5, 'comment' => '「虚構を信じる力」が人類を発展させたという指摘が刺激的でした。読み応えがあり、最後まで飽きません。'],
            ['email' => $tanaka, 'isbn' => '9784309226712', 'rating' => 4, 'comment' => 'スケールが大きく、歴史の知識が少なくても読み進められる。著者の主張が強い部分は、批判的に読むのも大切だと思います。'],
            ['email' => $sato, 'isbn' => '9784309226712', 'rating' => 4, 'comment' => '農業革命を「史上最大の詐欺」と捉える視点が新鮮でした。ほかの歴史書も読みたくなります。'],

            // Clean Code（2件）
            ['email' => $yamada, 'isbn' => '9784048930598', 'rating' => 5, 'comment' => '関数は小さく、名前は意図が伝わるように。基本に立ち返らせてくれる、プログラマー必読の一冊です。'],
            ['email' => $tanaka, 'isbn' => '9784048930598', 'rating' => 4, 'comment' => '具体的なコード例が多く勉強になります。現代の書き方と合わない例もあるので、考え方を学ぶつもりで読むのがよいです。'],

            // 嫌われる勇気（3件）
            ['email' => $suzuki, 'isbn' => '9784478025819', 'rating' => 4, 'comment' => '青年と哲人の対話形式なので読みやすい。「課題の分離」という考え方は、人間関係の悩みを軽くしてくれました。'],
            ['email' => $sato, 'isbn' => '9784478025819', 'rating' => 3, 'comment' => '考え方は興味深いものの、すべてをそのまま実践するのは難しいと感じました。部分的に取り入れたいです。'],
            ['email' => $takahashi, 'isbn' => '9784478025819', 'rating' => 5, 'comment' => '他人の期待に縛られなくてよいと背中を押してくれる本。読み終えてから、気持ちがとても楽になりました。'],

            // 火花（3件）
            ['email' => $yamada, 'isbn' => '9784163902302', 'rating' => 3, 'comment' => '漫才師の世界の描写がリアルで引き込まれました。ただ、終盤の展開は好みが分かれると思います。'],
            ['email' => $tanaka, 'isbn' => '9784163902302', 'rating' => 4, 'comment' => '神谷の破天荒さと徳永の葛藤が胸に残る。芸人でもある著者ならではの視点を感じました。'],
            ['email' => $takahashi, 'isbn' => '9784163902302', 'rating' => 4, 'comment' => '文章が詩的で、短めなので一晩で読めました。登場人物の関係性が切なく、余韻があります。'],

            // FACTFULNESS（3件）
            ['email' => $suzuki, 'isbn' => '9784822289607', 'rating' => 5, 'comment' => '「世界は悪くなっている」という思い込みが、データで覆されて驚きました。ニュースの見方が変わります。'],
            ['email' => $sato, 'isbn' => '9784822289607', 'rating' => 5, 'comment' => '本能に基づく思い込みが整理されていて、日常でも意識できる。ぜひ多くの人に読んでほしい一冊です。'],
            ['email' => $takahashi, 'isbn' => '9784822289607', 'rating' => 4, 'comment' => 'グラフや事例が豊富で、数字が苦手でも読みやすい。仕事での判断にも活かせそうです。'],

            // コンテナ物語（2件）
            ['email' => $tanaka, 'isbn' => '9784822251468', 'rating' => 4, 'comment' => '一つの「箱」が物流と世界経済を変えた過程がドラマチックに描かれていて、予想以上に面白かったです。'],
            ['email' => $sato, 'isbn' => '9784822251468', 'rating' => 3, 'comment' => '歴史的な背景は勉強になりましたが、海運や港湾の専門的な話が続く部分は少し難しく感じました。'],
        ];
    }
}
