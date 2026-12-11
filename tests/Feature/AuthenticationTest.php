<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_login_and_register_screens_are_displayed(): void
    {
        $this->get('/login')->assertOk()->assertViewIs('auth.login');
        $this->get('/register')->assertOk()->assertViewIs('auth.register');
    }

    public function test_user_can_register(): void
    {
        $this->post('/register', [
            'name' => 'テスト',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/books');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'test@example.com']);
    }

    public function test_register_errors_are_in_japanese(): void
    {
        $this->post('/register', [])->assertSessionHasErrors([
            'name' => 'お名前を入力してください。',
            'email' => 'メールアドレスを入力してください。',
            'password' => 'パスワードを入力してください。',
        ]);

        $this->post('/register', [
            'name' => 'テスト',
            'email' => 'test@example.com',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_user_can_login_and_logout(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/books');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => 'ログイン情報が登録されていません。']);

        $this->assertGuest();
    }

    public function test_login_throttle_message_is_in_japanese(): void
    {
        $credentials = ['email' => 'test@example.com', 'password' => 'wrong'];

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', $credentials);
        }

        $this->post('/login', $credentials)->assertSessionHasErrors('email');

        $this->assertStringStartsWith('ログインの試行回数が多すぎます。', session('errors')->first('email'));
    }

    public function test_unused_features_are_disabled(): void
    {
        $this->get('/forgot-password')->assertNotFound();
        $this->put('/user/password')->assertNotFound();
    }
}
