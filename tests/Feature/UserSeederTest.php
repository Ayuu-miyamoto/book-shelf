<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_five_users(): void
    {
        $this->seed(UserSeeder::class);

        $this->assertDatabaseCount('users', 5);
        $this->assertDatabaseHas('users', ['name' => '山田太郎', 'email' => 'yamada@example.com']);
        $this->assertDatabaseHas('users', ['name' => '鈴木花子', 'email' => 'suzuki@example.com']);
        $this->assertDatabaseHas('users', ['name' => '田中一郎', 'email' => 'tanaka@example.com']);
        $this->assertDatabaseHas('users', ['name' => '佐藤美咲', 'email' => 'sato@example.com']);
        $this->assertDatabaseHas('users', ['name' => '高橋健太', 'email' => 'takahashi@example.com']);
    }

    public function test_passwords_are_hashed(): void
    {
        $this->seed(UserSeeder::class);

        $user = User::where('email', 'yamada@example.com')->first();

        $this->assertNotSame('password', $user->password);
        $this->assertTrue(Hash::check('password', $user->password));
    }

    public function test_running_seeder_twice_does_not_duplicate_users(): void
    {
        $this->seed(UserSeeder::class);
        $this->seed(UserSeeder::class);

        $this->assertDatabaseCount('users', 5);
    }

    public function test_existing_user_is_not_overwritten(): void
    {
        User::factory()->create(['name' => '既存ユーザー', 'email' => 'yamada@example.com']);

        $this->seed(UserSeeder::class);

        $this->assertDatabaseCount('users', 5);
        $this->assertDatabaseHas('users', ['name' => '既存ユーザー', 'email' => 'yamada@example.com']);
    }
}
