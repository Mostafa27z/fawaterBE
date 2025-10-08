<?php

namespace Modules\Auth\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use Modules\Auth\Models\Role;
use Illuminate\Support\Facades\Hash;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // ✅ Create default "moderator" role instead of "user"
        Role::create([
            'name' => 'moderator',
            'description' => 'Default moderator role'
        ]);
    }

    /** @test */
    public function it_registers_a_user_successfully()
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(201)
                 ->assertJsonStructure([
                     'message',
                     'user' => ['id', 'name', 'email'],
                     'roles'
                 ]);

        $this->assertDatabaseHas('users', ['email' => 'john@example.com']);

        // ✅ Now checks for moderator role
        $this->assertDatabaseHas('role_user', [
            'user_id' => 1,
            'role_id' => Role::where('name', 'moderator')->first()->id
        ]);
    }

    /** @test */
    public function it_fails_registration_with_missing_fields()
    {
        $response = $this->postJson('/api/auth/register', []);
        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    /** @test */
    public function it_logs_in_successfully()
    {
        $user = User::factory()->create([
            'email' => 'jane@example.com',
            'password' => bcrypt('password123')
        ]);
        $user->roles()->attach(Role::where('name', 'moderator')->first()->id);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'jane@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'token',
                     'user' => ['id', 'name', 'email'],
                     'roles'
                 ]);
    }

    /** @test */
    public function it_fails_login_with_wrong_password()
    {
        $user = User::factory()->create([
            'email' => 'wrongpass@example.com',
            'password' => bcrypt('correctpassword')
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'wrongpass@example.com',
            'password' => 'badpassword',
        ]);

        $response->assertStatus(401)
                 ->assertJson(['message' => 'Invalid credentials']);
    }

    /** @test */
    public function it_returns_logged_in_user_with_roles()
    {
        $user = User::factory()->create([
            'email' => 'me@example.com',
            'password' => bcrypt('password123')
        ]);
        $user->roles()->attach(Role::where('name', 'moderator')->first()->id);

        $token = $user->createToken('api-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/auth/me');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'user' => ['id', 'name', 'email'],
                     'roles'
                 ]);
    }

    /** @test */
    public function it_refreshes_the_token_successfully()
    {
        $user = User::factory()->create([
            'email' => 'refresh@example.com',
            'password' => bcrypt('password123')
        ]);
        $user->roles()->attach(Role::where('name', 'moderator')->first()->id);

        $oldToken = $user->createToken('api-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $oldToken,
        ])->postJson('/api/auth/refresh');

        $response->assertStatus(200)
                 ->assertJsonStructure(['token']);

        $newToken = $response->json('token');

        $this->assertNotEquals($oldToken, $newToken);
    }

    /** @test */
    public function it_fails_refresh_when_not_authenticated()
    {
        $response = $this->postJson('/api/auth/refresh');
        $response->assertStatus(401)
                 ->assertJson(['message' => 'Unauthenticated.']);
    }

    /** @test */
    public function it_updates_user_profile_successfully()
    {
        $user = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'old@example.com',
            'password' => bcrypt('oldpassword')
        ]);

        $token = $user->createToken('api-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->putJson('/api/auth/profile', [
            'name' => 'New Name',
            'email' => 'new@example.com',
            'password' => 'newpassword'
        ]);

        $response->assertStatus(200)
                 ->assertJson([
                     'message' => 'Profile updated successfully'
                 ])
                 ->assertJsonStructure(['user' => ['id', 'name', 'email']]);

        $this->assertDatabaseHas('users', [
            'email' => 'new@example.com',
            'name' => 'New Name',
        ]);

        $this->assertTrue(Hash::check('newpassword', $user->fresh()->password));
    }

    /** @test */
    public function it_fails_updating_profile_with_duplicate_email()
    {
        $user1 = User::factory()->create(['email' => 'first@example.com']);
        $user2 = User::factory()->create(['email' => 'second@example.com']);

        $token = $user2->createToken('api-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->putJson('/api/auth/profile', [
            'email' => 'first@example.com',
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['email']);
    }

    /** @test */
    public function it_fails_updating_profile_when_not_authenticated()
    {
        $response = $this->putJson('/api/auth/profile', [
            'name' => 'New Name'
        ]);

        $response->assertStatus(401)
                 ->assertJson(['message' => 'Unauthenticated.']);
    }

    /** @test */
    public function it_logs_out_successfully()
    {
        $user = User::factory()->create();
        $token = $user->createToken('api-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/auth/logout');

        $response->assertStatus(200)
                 ->assertJson(['message' => 'Logged out successfully']);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    /** @test */
    public function it_fails_logout_when_not_authenticated()
    {
        $response = $this->postJson('/api/auth/logout');
        $response->assertStatus(401)
                 ->assertJson(['message' => 'Unauthenticated.']);
    }
}
