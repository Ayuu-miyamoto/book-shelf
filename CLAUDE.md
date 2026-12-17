# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

読書管理アプリ (bookshelf app) built on Laravel 10 (PHP ^8.1) with Laravel Fortify for auth, Blade + Tailwind CSS 3 + Alpine.js on the front end, and Vite for assets. The README is the stock Laravel one. UI text, comments and commit messages are in Japanese.

## Commands

```bash
./vendor/bin/sail up -d
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail artisan migrate:fresh --seed
./vendor/bin/sail artisan test
./vendor/bin/sail down
```

`.env.example` defaults to MySQL (`DB_HOST=mysql` for Sail, user `sail`). `phpunit.xml` only sets `DB_DATABASE=testing` and does not switch to SQLite, so tests run against whatever `DB_CONNECTION` is configured and need a reachable `testing` database.

## Architecture

- **Auth is Fortify, not Breeze/Jetstream.** Fortify provides the routes (`/login`, `/register`, `/logout`; registration is the only enabled feature in `config/fortify.php`). `app/Providers/FortifyServiceProvider.php` wires the Blade views (`resources/views/auth/{login,register}.blade.php`), the `CreateNewUser` action (`app/Actions/Fortify/`), and a custom `login` rate limiter (5 per minute per email+IP). When throttled, it throws a `ValidationException` so the message shows on the login form in Japanese instead of a 429 page. Successful login redirects to `RouteServiceProvider::HOME` (`/books`).
- **Localization:** `config/app.php` sets `locale` to `ja` (fallback `en`). `lang/ja/` holds the translated `auth`, `validation`, `passwords` and `pagination` files. Timezone is still `UTC`.
- **Views are ahead of the backend.** `resources/views/{books,genres,favorites,ranking,reviews}` and `layouts/navigation.blade.php` already reference named routes (`books.index`, `books.create`, `ranking.index`, `favorites.index`, `genres.index`, and others) and a `session('success')` flash message. `routes/web.php` currently has only the `/` welcome route. The only model is `User`, and the only migrations are Laravel's defaults. Pages that use `route('books.*')` and similar will fail until the controllers, models, migrations and routes are added. Check the views for the expected route names and fields before designing them.
- Layout is built from anonymous Blade components in `resources/views/components/` (`<x-app-layout>` with a `header` slot, `<x-guest-layout>`, and the form and button components).
- **Tests** (`tests/Feature/AuthenticationTest.php`) call `$this->withoutVite()` in `setUp` so they run without built assets. Do the same in new feature tests that render layouts.
