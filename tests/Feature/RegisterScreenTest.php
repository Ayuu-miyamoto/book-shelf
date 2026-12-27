<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegisterScreenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * @return array<string, string>
     */
    private function validInput(array $overrides = []): array
    {
        return array_merge([
            'name' => '山田太郎',
            'email' => 'taro@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ], $overrides);
    }

    public function test_register_screen_has_the_required_form_fields(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false);
    }

    public function test_register_screen_has_a_link_to_the_login_screen(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('href="'.route('login').'"', false);

        $this->get('/login')->assertOk();
    }

    public function test_user_is_created_and_redirected_to_the_book_list(): void
    {
        $this->post('/register', $this->validInput())->assertRedirect('/');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['name' => '山田太郎', 'email' => 'taro@example.com']);
    }

    public function test_password_is_stored_hashed(): void
    {
        $this->post('/register', $this->validInput());

        $user = User::where('email', 'taro@example.com')->first();

        $this->assertNotSame('password', $user->password);
        $this->assertTrue(Hash::check('password', $user->password));
    }

    public function test_email_is_stored_in_lowercase(): void
    {
        $this->post('/register', $this->validInput(['email' => 'Taro@Example.COM']));

        $this->assertDatabaseHas('users', ['email' => 'taro@example.com']);
    }

    public function test_password_with_eight_characters_is_accepted(): void
    {
        $this->post('/register', $this->validInput(['password' => 'abcd1234', 'password_confirmation' => 'abcd1234']))
            ->assertRedirect('/');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_password_shorter_than_eight_characters_is_rejected(): void
    {
        $this->post('/register', $this->validInput(['password' => 'abc1234', 'password_confirmation' => 'abc1234']))
            ->assertSessionHasErrors(['password' => 'パスワードは8文字以上で入力してください。']);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_password_confirmation_mismatch_is_rejected(): void
    {
        $this->post('/register', $this->validInput(['password_confirmation' => 'different']))
            ->assertSessionHasErrors(['password' => 'パスワードが一致しません。']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_invalid_email_format_is_rejected(): void
    {
        $this->post('/register', $this->validInput(['email' => 'not-an-email']))
            ->assertSessionHasErrors(['email' => 'メールアドレスはメール形式で入力してください。']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_duplicate_email_is_rejected(): void
    {
        User::factory()->create(['email' => 'taro@example.com']);

        $this->post('/register', $this->validInput())
            ->assertSessionHasErrors(['email' => 'このメールアドレスはすでに登録されています。']);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_name_longer_than_255_characters_is_rejected(): void
    {
        $this->post('/register', $this->validInput(['name' => str_repeat('あ', 256)]))
            ->assertSessionHasErrors(['name' => 'お名前は255文字以内で入力してください。']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_validation_errors_are_shown_on_the_register_screen(): void
    {
        $this->from('/register')
            ->post('/register', $this->validInput(['email' => 'not-an-email']))
            ->assertRedirect('/register');

        $this->get('/register')->assertSee('メールアドレスはメール形式で入力してください。');
    }

    public function test_entered_values_are_kept_after_a_validation_error(): void
    {
        $this->from('/register')
            ->post('/register', $this->validInput(['email' => 'not-an-email']));

        $this->get('/register')
            ->assertSee('value="山田太郎"', false)
            ->assertSee('value="not-an-email"', false);
    }

    public function test_authenticated_user_is_redirected_to_the_book_list(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/register')->assertRedirect('/');
        $this->get('/login')->assertRedirect('/');
    }
}
