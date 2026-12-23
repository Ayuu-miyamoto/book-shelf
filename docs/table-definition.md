# BookShelf テーブル定義書

実装済みのマイグレーション（`database/migrations/`）に基づくテーブル定義です。ER 図は [README.md](../README.md) を参照してください。

## 目次

- [テーブル一覧](#テーブル一覧)
- [users（ユーザー）](#usersユーザー)
- [genres（ジャンル）](#genresジャンル)
- [books（書籍）](#books書籍)
- [book_genre（書籍とジャンルの紐付け）](#book_genre書籍とジャンルの紐付け)
- [reviews（レビュー）](#reviewsレビュー)
- [favorites（お気に入り）](#favoritesお気に入り)
- [review_likes（レビューへのいいね）](#review_likesレビューへのいいね)
- [リレーション一覧](#リレーション一覧)
- [外部キーの削除時の動作](#外部キーの削除時の動作)
- [暫定の仕様（確認待ち）](#暫定の仕様確認待ち)

## 共通事項

- DBMS: MySQL 8.4（文字コード `utf8mb4`、照合順序 `utf8mb4_unicode_ci`）
- 主キーは `id`（`bigint unsigned`、自動採番）。ただし `book_genre` は複合主キーです。
- テーブル名は snake_case の複数形、カラム名は snake_case です。
- `created_at` / `updated_at` は `timestamp`（NULL 可）で、Laravel が自動で設定します。

## テーブル一覧

| テーブル名 | 役割 | 備考 |
| --- | --- | --- |
| `users` | 会員（ログインするユーザー） | Fortify による会員登録で作成。Laravel 標準のテーブル |
| `genres` | 書籍のジャンル | 初期データ 10 件 |
| `books` | 書籍 | 登録者（作成者）を持つ |
| `book_genre` | 書籍とジャンルの多対多の中間テーブル | 複合主キー |
| `reviews` | 書籍に対するレビュー（評価とコメント） | |
| `favorites` | ユーザーのお気に入り書籍 | 中間テーブル |
| `review_likes` | ユーザーによるレビューへのいいね | 中間テーブル |

Laravel 標準の `password_reset_tokens`、`failed_jobs`、`personal_access_tokens` は、本書の対象外です。

---

## users（ユーザー）

会員情報。Laravel 標準のテーブルで、このマイルストーンでの変更はありません。

| カラム名 | データ型 | NULL | キー | 備考 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NO | PK | |
| `name` | varchar(255) | NO | | 名前 |
| `email` | varchar(255) | NO | UNIQUE | メールアドレス（ログイン ID） |
| `email_verified_at` | timestamp | YES | | メール認証日時（現状は未使用） |
| `password` | varchar(255) | NO | | ハッシュ化したパスワード |
| `remember_token` | varchar(100) | YES | | ログイン保持用トークン |
| `created_at` | timestamp | YES | | |
| `updated_at` | timestamp | YES | | |

## genres（ジャンル）

書籍の分類。

| カラム名 | データ型 | NULL | キー | 備考 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NO | PK | |
| `name` | varchar(255) | NO | UNIQUE | ジャンル名 |
| `created_at` | timestamp | YES | | |
| `updated_at` | timestamp | YES | | |

## books（書籍）

登録された書籍。編集・削除は、作成者本人だけが行えます。

| カラム名 | データ型 | NULL | キー | 備考 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NO | PK | |
| `user_id` | bigint unsigned | NO | FK → `users.id` | 作成者（編集・削除の認可に使用） |
| `title` | varchar(255) | NO | | タイトル |
| `author` | varchar(255) | NO | | 著者 |
| `isbn` | varchar(13) | NO | UNIQUE | ISBN-13（13 桁） |
| `published_date` | date | NO | | 出版日 |
| `description` | text | YES | | 説明 |
| `image_url` | varchar(2048) | YES | | 表紙画像の URL |
| `created_at` | timestamp | YES | | 登録日として使用 |
| `updated_at` | timestamp | YES | | |

## book_genre（書籍とジャンルの紐付け）

書籍とジャンルの多対多を表す中間テーブル。1 冊の書籍は、1 つ以上のジャンルを持ちます。

| カラム名 | データ型 | NULL | キー | 備考 |
| --- | --- | --- | --- | --- |
| `book_id` | bigint unsigned | NO | PK、FK → `books.id` | |
| `genre_id` | bigint unsigned | NO | PK、FK → `genres.id` | インデックスあり（ジャンル別一覧用） |

主キーは (`book_id`, `genre_id`) の複合主キーです。同じ組み合わせは登録できません。

## reviews（レビュー）

書籍に対するレビュー。編集・削除は、投稿者本人だけが行えます。

| カラム名 | データ型 | NULL | キー | 備考 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NO | PK | |
| `user_id` | bigint unsigned | NO | FK → `users.id` | 投稿者 |
| `book_id` | bigint unsigned | NO | FK → `books.id` | 対象の書籍（集計用のインデックスあり） |
| `rating` | tinyint unsigned | NO | | 評価（1〜5） |
| `comment` | text | YES | | コメント（任意） |
| `created_at` | timestamp | YES | | 投稿日として表示 |
| `updated_at` | timestamp | YES | | |

## favorites（お気に入り）

ユーザーがお気に入りに登録した書籍。

| カラム名 | データ型 | NULL | キー | 備考 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NO | PK | |
| `user_id` | bigint unsigned | NO | FK → `users.id`、UNIQUE（`user_id`, `book_id`） | |
| `book_id` | bigint unsigned | NO | FK → `books.id` | |
| `created_at` | timestamp | YES | | 登録日時 |
| `updated_at` | timestamp | YES | | |

同じユーザーが同じ書籍を重複して登録することはできません（ユニーク制約）。

## review_likes（レビューへのいいね）

ユーザーがレビューに付けたいいね。

| カラム名 | データ型 | NULL | キー | 備考 |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | NO | PK | |
| `user_id` | bigint unsigned | NO | FK → `users.id`、UNIQUE（`user_id`, `review_id`） | いいねしたユーザー |
| `review_id` | bigint unsigned | NO | FK → `reviews.id` | |
| `created_at` | timestamp | YES | | |
| `updated_at` | timestamp | YES | | |

同じユーザーが同じレビューに重複していいねすることはできません（ユニーク制約）。

---

## リレーション一覧

| 関係 | 種類 | モデルのリレーション |
| --- | --- | --- |
| ユーザー → 書籍（作成者） | 1 対多 | `User::books()`、`Book::user()` |
| ユーザー → レビュー（投稿者） | 1 対多 | `User::reviews()`、`Review::user()` |
| 書籍 → レビュー | 1 対多 | `Book::reviews()`、`Review::book()` |
| 書籍 ⇔ ジャンル | 多対多（`book_genre`） | `Book::genres()`、`Genre::books()` |
| ユーザー ⇔ 書籍（お気に入り） | 多対多（`favorites`） | `User::favoriteBooks()`、`Book::favoritedByUsers()` |
| ユーザー ⇔ レビュー（いいね） | 多対多（`review_likes`） | `User::likedReviews()`、`Review::likedByUsers()` |

## 外部キーの削除時の動作

| 外部キー | 参照先 | 親を削除したとき |
| --- | --- | --- |
| `books.user_id` | `users.id` | 削除を制限（RESTRICT） |
| `reviews.user_id` | `users.id` | 削除を制限（RESTRICT） |
| `favorites.user_id` | `users.id` | 削除を制限（RESTRICT） |
| `review_likes.user_id` | `users.id` | 削除を制限（RESTRICT） |
| `book_genre.genre_id` | `genres.id` | 削除を制限（RESTRICT）。書籍が紐づくジャンルは削除できない |
| `book_genre.book_id` | `books.id` | 連動して削除（CASCADE） |
| `reviews.book_id` | `books.id` | 連動して削除（CASCADE） |
| `favorites.book_id` | `books.id` | 連動して削除（CASCADE） |
| `review_likes.review_id` | `reviews.id` | 連動して削除（CASCADE） |

書籍を削除すると、その書籍のジャンル紐付け・レビュー・お気に入りが削除され、さらにそのレビューへのいいねも削除されます。

## 暫定の仕様（確認待ち）

要件から決まらなかった点は、次のとおり暫定で実装しています。PM・コーチの回答に応じて見直します。

| 項目 | 暫定の実装 | 確認先 |
| --- | --- | --- |
| `books.isbn`、`genres.name` のユニーク制約 | 付けている | PM |
| レビューの (`user_id`, `book_id`) のユニーク制約 | 付けていない（同じユーザーが同じ書籍に複数回レビューできる） | PM |
| `reviews.rating` が 1〜5 である制約 | DB では制約せず、FormRequest で検証する想定 | コーチ |
| ユーザー削除時の外部キー | 削除を制限（ユーザー削除機能がないため） | コーチ |
| 中間テーブルの名前 | `book_genre`（Laravel の慣例）。CLAUDE.md の「テーブルは複数形」との関係は要確認 | コーチ |
| `books.published_date` | 日付型（`date`）のまま扱い、モデルでは Carbon にキャストしない（提供済みの Blade が値をそのまま出力するため） | — |
