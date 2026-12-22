# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## プロジェクト概要

書籍レビューアプリ（bookshelf-app）。Laravel 10（PHP ^8.1）、認証は Laravel Fortify、フロントエンドは Blade + Tailwind CSS 3 + Alpine.js、アセットのビルドは Vite を使用する。README は Laravel 標準のもので、このプロジェクト固有の内容はない。UI の文言・コメント・コミットメッセージは日本語で書く。

## 開発環境とコマンド

開発環境は Laravel Sail（PHP 8.5 ランタイム、MySQL 8.4、phpMyAdmin）。コマンドはすべて Sail 経由で実行する。

```bash
./vendor/bin/sail up -d                                # 起動
./vendor/bin/sail down                                 # 停止
./vendor/bin/sail artisan migrate --seed               # マイグレーションとシーディング
./vendor/bin/sail artisan migrate:status               # マイグレーションの実行状況
./vendor/bin/sail artisan route:list                   # ルーティング一覧
./vendor/bin/sail artisan test                         # 全テスト
./vendor/bin/sail artisan test --filter=テストメソッド名  # 単一テスト
./vendor/bin/sail artisan test tests/Feature/AuthenticationTest.php  # 単一ファイル
./vendor/bin/sail bin pint --test                      # コード整形のチェック（変更なし）
./vendor/bin/sail bin pint                             # コード整形（自動修正）
./vendor/bin/sail npm run dev                          # Vite 開発サーバー
./vendor/bin/sail npm run build                        # アセットのビルド
```

- データベースの削除・初期化（`migrate:fresh`、`migrate:refresh`、`migrate:reset`、`db:wipe` など）は、許可なく実行しない。
- 開発用 DB は `laravel`、テスト用 DB は `testing` で、分離されている。`testing` は Sail の初期化スクリプトで作成される。テストは `phpunit.xml` の `DB_DATABASE=testing` により `testing` を使う（`.env.testing` はない）。テストは SQLite ではなく MySQL に接続する。

## アーキテクチャ

- **認証は Fortify を使用している（Breeze / Jetstream ではない）。**
  - ルート（`/login`、`/register`、`/logout`）は Fortify が提供する。有効な機能は会員登録のみ（`config/fortify.php`）。
  - `app/Providers/FortifyServiceProvider.php` が Blade ビュー（`resources/views/auth/{login,register}.blade.php`）、`CreateNewUser` アクション（`app/Actions/Fortify/`）、独自の `login` レートリミッタ（メールアドレスと IP の組み合わせごとに 1 分間 5 回）を設定する。
  - 制限超過時は 429 画面ではなく `ValidationException` を投げ、ログインフォーム上に日本語で表示する。
  - ログアウト後は `/login` に遷移する。ログイン成功後は `RouteServiceProvider::HOME`（`/books`）に遷移する。
  - `CreateNewUser` は Fortify の標準的な構成で `Validator::make` を使用している。FormRequest 規約との関係は未確定のため、変更する場合は独自に決めずコーチに相談する。
- **ロケール:** `config/app.php` は `locale=ja`、`fallback_locale=en`。`lang/ja/` に `auth`、`validation`、`passwords`、`pagination` を用意している。タイムゾーンは `UTC`。
- **ビュー:** `resources/views/{books,genres,favorites,ranking,reviews}` と `layouts/navigation.blade.php` は、名前付きルート（`books.index`、`books.create`、`ranking.index`、`favorites.index`、`genres.index` など）とフラッシュメッセージ `session('success')` を参照している。コントローラー・モデル・マイグレーション・ルートを設計するときは、先にビュー側が参照するルート名と項目を確認する。
- **レイアウト:** `resources/views/components/` の匿名 Blade コンポーネントで構成する（`<x-app-layout>`（`header` スロットあり）、`<x-guest-layout>`、フォーム・ボタン類）。
- **テスト:** `tests/Feature/AuthenticationTest.php` は `setUp` で `$this->withoutVite()` を呼び、ビルド済みアセットがなくても動くようにしている。レイアウトを描画する Feature テストでは同様にする。

## 案件指定のルール

案件として指定された要件。内容に重複や曖昧な表現があっても、独自に解釈して変更しない。

### コード品質

#### 命名規則
- 変数/メソッド: camelCase
- クラス: PascalCase
- DBテーブル: snake_case（複数形）
- DBカラム: snake_case（単数形）
- モデル名：アッパーキャメル
- コントローラー名：アッパーキャメル
- フォームリクエスト名：アッパーキャメル
- マイグレーションファイル名：スネークケース
- シーディングファイル名：アッパーキャメル
- 変数名やメソッド名に a, x など意味のない命名をしないこと
- ローマ字（例: okyakusama）など英単語ではないもので命名しないこと

#### コードフォーマット
- Laravel Pintを使用してコードを自動整形すること
- コミット前に vendor/bin/pint を実行し、整形されたコードをコミットする
- 採点基準: sail bin pint --test を実行し「No fixable issues were found」と表示されること

#### Eloquent ORM
- DB操作にはEloquentを最大限活用し、クエリビルダや生SQLは原則使用しない
- N+1問題を避けるため、with()メソッドによるEager Loadingを適切に使用する

#### FormRequest
- バリデーションロジックは必ずFormRequestクラスに分離する

#### Policy
- 認可処理（リソースの所有者チェック等）は必ずPolicyクラスで実装する
- コントローラーで $this->authorize() を使用してPolicyを適用する

#### 設定のハードコーディング禁止
- DB接続情報やAPIキーなどの設定値は、必ず.envファイルで管理する
- コード内に直接設定値を書き込まない

### Git・GitHub運用（案件指定）
- 機能ごとにブランチを作成し、mainブランチにマージすること
- コミットメッセージは何をしたか明確にわかるように記述すること
- 例：feat: 書籍一覧表示を実装

## 独自に定めた開発ルール

案件指定を補うために、このプロジェクトで定めたルール。

### Git・GitHub運用

#### Issue
- 作業開始前にGitHub Issueを発行すること
- Issueには概要・タスク・完了条件を記載すること
- タスクはチェックリスト形式で記載すること
- 1タスク1 Issueに固定せず、関連するタスクを適切な作業単位にまとめる
- タスク完了時にIssueのチェックリストを更新すること
- Issue・Pull Requestのテンプレートは、現時点では作成しない

#### ブランチ
- Issue発行後、mainから作業ブランチを作成すること
- mainブランチで直接実装しないこと
- ブランチ名は「種別/Issue番号-英語の短い説明」とする（例: `docs/1-organize-claude-md`）

#### コミット
- コミットは意味のある作業単位で行うこと
- コミットメッセージは「種別: 日本語の内容」とする（例: `docs: CLAUDE.md を整備`）
- 種別は `feat`、`fix`、`chore`、`docs`、`test`、`refactor`、`style` を使用する
- 過去のコミット履歴は書き換えない

#### Pull Request
- Pull Requestには対象Issueを紐づけること
- 本文に `Closes #Issue番号` を記載する

#### 承認
- 許可なくコミット・Push・マージを行わないこと

### 開発の進め方（AI 駆動開発）
- 実装前に、関連する仕様書と既存コードを確認する。
- 実装前に、変更対象ファイル、実装方法、採用理由を提示する。
- タスクは一括で実装せず、1つずつ進める。
- タスクごとに動作確認・テストを行う。
- タスク完了時に、変更内容、テスト結果、残課題を報告する。
- 承認なく次のタスクに進まない。
- 作業は「調査・報告 → 修正案の提示 → 承認 → 実装」の順に進め、承認前にファイルの変更・コミット・Push・マージをしない。
- 「実装済み」と「動作確認済み」を区別して報告する。
- 実行したコマンド、実行結果、成功・失敗の判定、不足事項を報告する。
- エラーが発生しても独自に修正せず、原因と対応案を報告する。
- パッケージの追加・更新は、指示があるまで行わない。

### 仕様確認と技術相談
- 機能要件や画面仕様などの仕様確認は、PM に行う。
- 設計や実装方法などの技術相談は、コーチに行う。
- Git 管理や開発環境など、開発側で判断できる事項は、PM への質問に含めない。
- 未確定の仕様や技術方針を、独自に確定しない。

### 実装の優先順位
- 基本要件を優先して実装する。
- 応用要件は、指示があるまで実装しない。
- 現在のマイルストーンの範囲外の実装には着手しない。

### 変更に許可が必要なもの
- 提供された Blade ファイルは、許可なく変更しない。
- データベースの削除・初期化は、許可なく行わない。
