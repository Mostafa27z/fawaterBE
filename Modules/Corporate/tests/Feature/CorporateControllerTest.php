<?php

namespace Modules\Corporate\Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Modules\Auth\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;

class CorporateControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $admin;
    protected User $corporate;
    protected User $moderator;
    protected User $anotherCorporate;
    protected string $superAdminToken;
    protected string $adminToken;
    protected string $corporateToken;
    protected string $moderatorToken;
    protected string $anotherCorporateToken;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles
        $roleSuper = Role::create(['name' => 'super_admin', 'description' => 'Super Administrator']);
        $roleAdmin = Role::create(['name' => 'admin', 'description' => 'Administrator']);
        $roleCorporate = Role::create(['name' => 'corporate', 'description' => 'Corporate User']);
        $roleModerator = Role::create(['name' => 'moderator', 'description' => 'Moderator']);

        // Create super admin
        $this->superAdmin = User::factory()->create(['name' => 'Super Admin']);
        $this->superAdmin->roles()->attach($roleSuper->id);
        $this->superAdminToken = $this->superAdmin->createToken('super-admin-token')->plainTextToken;

        // Create admin
        $this->admin = User::factory()->create(['name' => 'Admin']);
        $this->admin->roles()->attach($roleAdmin->id);
        $this->adminToken = $this->admin->createToken('admin-token')->plainTextToken;

        // Create corporate user (with corporate_id pointing to itself)
        $this->corporate = User::factory()->create(['name' => 'Corporate']);
        $this->corporate->roles()->attach($roleCorporate->id);
        $this->corporate->corporate_id = $this->corporate->id;
        $this->corporate->save();
        $this->corporateToken = $this->corporate->createToken('corporate-token')->plainTextToken;

        // Create another corporate user
        $this->anotherCorporate = User::factory()->create(['name' => 'Another Corporate']);
        $this->anotherCorporate->roles()->attach($roleCorporate->id);
        $this->anotherCorporate->corporate_id = $this->anotherCorporate->id;
        $this->anotherCorporate->save();
        $this->anotherCorporateToken = $this->anotherCorporate->createToken('another-corporate-token')->plainTextToken;

        // Create moderator under corporate
        $this->moderator = User::factory()->create([
            'name' => 'Moderator',
            'corporate_id' => $this->corporate->id
        ]);
        $this->moderator->roles()->attach($roleModerator->id);
        $this->moderatorToken = $this->moderator->createToken('moderator-token')->plainTextToken;
    }

    //
    // AUTHENTICATION & AUTHORIZATION TESTS
    //

    /** @test */
    public function unauthenticated_users_cannot_access_moderator_routes()
    {
        $this->getJson('/api/corporate/moderators')->assertStatus(401);
        $this->postJson('/api/corporate/moderators')->assertStatus(401);
        $this->putJson('/api/corporate/moderators/1')->assertStatus(401);
        $this->deleteJson('/api/corporate/moderators/1')->assertStatus(401);
    }

    /** @test */
    public function non_corporate_users_cannot_access_moderator_management()
    {
        // super admin (not corporate)
        $this->withHeader('Authorization', 'Bearer '.$this->superAdminToken)
            ->getJson('/api/corporate/moderators')
            ->assertStatus(403)
            ->assertJsonFragment(['message' => 'Access denied. Corporate role required.']);

        // admin (not corporate)
        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->getJson('/api/corporate/moderators')
            ->assertStatus(403)
            ->assertJsonFragment(['message' => 'Access denied. Corporate role required.']);

        // moderator (not corporate)
        $this->withHeader('Authorization', 'Bearer '.$this->moderatorToken)
            ->getJson('/api/corporate/moderators')
            ->assertStatus(403)
            ->assertJsonFragment(['message' => 'Access denied. Corporate role required.']);
    }

    /** @test */
    public function corporate_user_with_invalid_corporate_id_is_denied_access()
    {
        // Create corporate user with invalid corporate_id
        $invalidCorporate = User::factory()->create(['name' => 'Invalid Corporate', 'corporate_id' => null]);
        $invalidCorporate->roles()->attach(Role::where('name', 'corporate')->first()->id);
        $invalidToken = $invalidCorporate->createToken('invalid-token')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$invalidToken)
            ->getJson('/api/corporate/moderators')
            ->assertStatus(403)
            ->assertJsonFragment(['message' => 'Access denied. Corporate role required.']);
    }

    //
    // LIST MODERATORS (index)
    //

    /** @test */
public function corporate_can_list_their_own_moderators()
{
    // Create additional moderators for this corporate
    $mod1 = User::factory()->create([
        'name' => 'Moderator 1',
        'corporate_id' => $this->corporate->id
    ]);
    $mod1->roles()->attach(Role::where('name', 'moderator')->first()->id);

    $mod2 = User::factory()->create([
        'name' => 'Moderator 2',
        'corporate_id' => $this->corporate->id
    ]);
    $mod2->roles()->attach(Role::where('name', 'moderator')->first()->id);

    $response = $this->withHeader('Authorization', 'Bearer ' . $this->corporateToken)
        ->getJson('/api/corporate/moderators')
        ->assertStatus(200)
        ->assertJsonStructure([
            'moderators' => [
                'data' => [
                    '*' => ['id', 'name', 'email', 'corporate_id']
                ]
            ]
        ]);

    // Extract only array of moderators
    $moderators = collect($response->json('moderators.data'));

    $this->assertGreaterThanOrEqual(3, $moderators->count());
    $this->assertTrue(
        $moderators->every(fn($m) => $m['corporate_id'] === $this->corporate->id)
    );
}

    /** @test */
    public function corporate_cannot_see_moderators_from_other_corporates()
    {
        // Create moderator under another corporate
        $otherModerator = User::factory()->create([
            'name' => 'Other Moderator',
            'corporate_id' => $this->anotherCorporate->id
        ]);
        $otherModerator->roles()->attach(Role::where('name', 'moderator')->first()->id);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->corporateToken)
            ->getJson('/api/corporate/moderators')
            ->assertStatus(200);

        $moderators = collect($response->json('moderators'));
        $this->assertFalse($moderators->contains('id', $otherModerator->id));
    }

    /** @test */
    public function corporate_with_no_moderators_returns_empty_list()
    {
        // Use another corporate that has no moderators
        $response = $this->withHeader('Authorization', 'Bearer '.$this->anotherCorporateToken)
            ->getJson('/api/corporate/moderators')
            ->assertStatus(200)
            ->assertJson(['moderators' => []]);
    }
/** @test */
public function corporate_can_list_their_own_moderators_with_pagination()
{
    // Create additional moderators for this corporate
    $mod1 = User::factory()->create([
        'name' => 'Moderator 1',
        'corporate_id' => $this->corporate->id
    ]);
    $mod1->roles()->attach(Role::where('name', 'moderator')->first()->id);

    $mod2 = User::factory()->create([
        'name' => 'Moderator 2',
        'corporate_id' => $this->corporate->id
    ]);
    $mod2->roles()->attach(Role::where('name', 'moderator')->first()->id);

    $response = $this->withHeader('Authorization', 'Bearer '.$this->corporateToken)
        ->getJson('/api/corporate/moderators?page=1') // Pagination query
        ->assertStatus(200)
        ->assertJsonStructure([
            'moderators' => [
                'data' => [
                    '*' => ['id', 'name', 'email', 'corporate_id']
                ]
            ]
        ]);

    $moderators = collect($response->json('moderators.data'));
    $this->assertGreaterThanOrEqual(2, $moderators->count()); // at least 2 moderators
    $this->assertTrue($moderators->every(fn($m) => $m['corporate_id'] === $this->corporate->id));
}
/** @test */
public function corporate_can_search_their_own_moderators()
{
    // Create moderators with specific names
    $mod1 = User::factory()->create([
        'name' => 'John Moderator',
        'corporate_id' => $this->corporate->id
    ]);
    $mod1->roles()->attach(Role::where('name', 'moderator')->first()->id);

    $mod2 = User::factory()->create([
        'name' => 'Jane Moderator',
        'corporate_id' => $this->corporate->id
    ]);
    $mod2->roles()->attach(Role::where('name', 'moderator')->first()->id);

    // Search for "John"
    $response = $this->withHeader('Authorization', 'Bearer '.$this->corporateToken)
        ->getJson('/api/corporate/moderators?search=John')
        ->assertStatus(200)
        ->assertJsonStructure([
            'moderators' => [
                'data' => [
                    '*' => ['id', 'name', 'email', 'corporate_id']
                ]
            ]
        ]);

    $moderators = collect($response->json('moderators.data'));
    $this->assertEquals(1, $moderators->count()); // Only "John Moderator" should be returned
    $this->assertEquals('John Moderator', $moderators->first()['name']);
}

    //
    // CREATE MODERATOR (store)
    //

    /** @test */
    public function corporate_can_create_moderator()
    {
        $payload = [
            'name' => 'New Moderator',
            'email' => 'newmod@example.test',
            'password' => 'password123',
        ];

        $response = $this->withHeader('Authorization', 'Bearer '.$this->corporateToken)
            ->postJson('/api/corporate/moderators', $payload)
            ->assertStatus(201)
            ->assertJsonFragment(['message' => 'Moderator created successfully.'])
            ->assertJsonStructure([
                'moderator' => ['id', 'name', 'email', 'corporate_id']
            ]);

        // Verify database
        $this->assertDatabaseHas('users', [
            'email' => 'newmod@example.test',
            'corporate_id' => $this->corporate->id
        ]);

        // Verify moderator has correct role
        $moderator = User::where('email', 'newmod@example.test')->first();
        $this->assertTrue($moderator->hasRole('moderator'));
    }

    /** @test */
    public function creating_moderator_requires_all_fields()
    {
        // Missing name
        $this->withHeader('Authorization', 'Bearer '.$this->corporateToken)
            ->postJson('/api/corporate/moderators', [
                'email' => 'test@example.test',
                'password' => 'password123',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name']);

        // Missing email
        $this->withHeader('Authorization', 'Bearer '.$this->corporateToken)
            ->postJson('/api/corporate/moderators', [
                'name' => 'Test User',
                'password' => 'password123',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        // Missing password
        $this->withHeader('Authorization', 'Bearer '.$this->corporateToken)
            ->postJson('/api/corporate/moderators', [
                'name' => 'Test User',
                'email' => 'test@example.test',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    /** @test */
    public function creating_moderator_with_duplicate_email_fails()
    {
        $payload = [
            'name' => 'Duplicate Moderator',
            'email' => $this->moderator->email, // existing email
            'password' => 'password123',
        ];

        $this->withHeader('Authorization', 'Bearer '.$this->corporateToken)
            ->postJson('/api/corporate/moderators', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    /** @test */
    public function creating_moderator_validates_email_format()
    {
        $payload = [
            'name' => 'Test Moderator',
            'email' => 'invalid-email',
            'password' => 'password123',
        ];

        $this->withHeader('Authorization', 'Bearer '.$this->corporateToken)
            ->postJson('/api/corporate/moderators', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    /** @test */
    public function creating_moderator_validates_password_length()
    {
        $payload = [
            'name' => 'Test Moderator',
            'email' => 'test@example.test',
            'password' => '12345', // too short
        ];

        $this->withHeader('Authorization', 'Bearer '.$this->corporateToken)
            ->postJson('/api/corporate/moderators', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    //
    // UPDATE MODERATOR (update)
    //

    /** @test */
    public function corporate_can_update_their_own_moderator()
    {
        $payload = [
            'name' => 'Updated Moderator Name',
            'email' => 'updated@example.test',
        ];

        $response = $this->withHeader('Authorization', 'Bearer '.$this->corporateToken)
            ->putJson("/api/corporate/moderators/{$this->moderator->id}", $payload)
            ->assertStatus(200)
            ->assertJsonFragment(['message' => 'Moderator updated successfully.']);

        // Verify database
        $this->assertDatabaseHas('users', [
            'id' => $this->moderator->id,
            'name' => 'Updated Moderator Name',
            'email' => 'updated@example.test',
        ]);
    }

    /** @test */
    public function corporate_can_update_moderator_password()
    {
        $payload = [
            'password' => 'newpassword123',
        ];

        $this->withHeader('Authorization', 'Bearer '.$this->corporateToken)
            ->putJson("/api/corporate/moderators/{$this->moderator->id}", $payload)
            ->assertStatus(200);

        // Verify password was changed (hashed)
        $this->moderator->refresh();
        $this->assertTrue(\Hash::check('newpassword123', $this->moderator->password));
    }

    /** @test */
    public function corporate_cannot_update_moderator_from_another_corporate()
    {
        // Create moderator under another corporate
        $otherModerator = User::factory()->create([
            'name' => 'Other Moderator',
            'corporate_id' => $this->anotherCorporate->id
        ]);
        $otherModerator->roles()->attach(Role::where('name', 'moderator')->first()->id);

        $payload = ['name' => 'Hacked Name'];

        $this->withHeader('Authorization', 'Bearer '.$this->corporateToken)
            ->putJson("/api/corporate/moderators/{$otherModerator->id}", $payload)
            ->assertStatus(403)
            ->assertJsonFragment(['message' => 'You do not have permission to modify this moderator.']);
    }

    /** @test */
    public function updating_moderator_with_duplicate_email_fails()
    {
        // Create another moderator
        $anotherMod = User::factory()->create([
            'email' => 'another@example.test',
            'corporate_id' => $this->corporate->id
        ]);
        $anotherMod->roles()->attach(Role::where('name', 'moderator')->first()->id);

        $payload = ['email' => $anotherMod->email];

        $this->withHeader('Authorization', 'Bearer '.$this->corporateToken)
            ->putJson("/api/corporate/moderators/{$this->moderator->id}", $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    /** @test */
    public function updating_moderator_with_same_email_succeeds()
    {
        $payload = [
            'name' => 'Updated Name',
            'email' => $this->moderator->email, // same email
        ];

        $this->withHeader('Authorization', 'Bearer '.$this->corporateToken)
            ->putJson("/api/corporate/moderators/{$this->moderator->id}", $payload)
            ->assertStatus(200);
    }

    /** @test */
    public function updating_non_existing_moderator_returns_404()
    {
        $payload = ['name' => 'Test'];

        $this->withHeader('Authorization', 'Bearer '.$this->corporateToken)
            ->putJson("/api/corporate/moderators/999999", $payload)
            ->assertStatus(404);
    }

    /** @test */
    public function update_validates_password_length_when_provided()
    {
        $payload = ['password' => '12345']; // too short

        $this->withHeader('Authorization', 'Bearer '.$this->corporateToken)
            ->putJson("/api/corporate/moderators/{$this->moderator->id}", $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    //
    // DELETE MODERATOR (destroy)
    //

    /** @test */
    public function corporate_can_delete_their_own_moderator()
    {
        $modToDelete = User::factory()->create([
            'name' => 'Moderator to Delete',
            'corporate_id' => $this->corporate->id
        ]);
        $modToDelete->roles()->attach(Role::where('name', 'moderator')->first()->id);

        $this->withHeader('Authorization', 'Bearer '.$this->corporateToken)
            ->deleteJson("/api/corporate/moderators/{$modToDelete->id}")
            ->assertStatus(200)
            ->assertJsonFragment(['message' => 'Moderator deleted successfully.']);

        // Verify database
        $this->assertDatabaseMissing('users', ['id' => $modToDelete->id]);
    }

    /** @test */
    public function corporate_cannot_delete_moderator_from_another_corporate()
    {
        // Create moderator under another corporate
        $otherModerator = User::factory()->create([
            'name' => 'Other Moderator',
            'corporate_id' => $this->anotherCorporate->id
        ]);
        $otherModerator->roles()->attach(Role::where('name', 'moderator')->first()->id);

        $this->withHeader('Authorization', 'Bearer '.$this->corporateToken)
            ->deleteJson("/api/corporate/moderators/{$otherModerator->id}")
            ->assertStatus(403)
            ->assertJsonFragment(['message' => 'You do not have permission to delete this moderator.']);

        // Verify moderator still exists
        $this->assertDatabaseHas('users', ['id' => $otherModerator->id]);
    }

    /** @test */
    public function deleting_non_existing_moderator_returns_404()
    {
        $this->withHeader('Authorization', 'Bearer '.$this->corporateToken)
            ->deleteJson("/api/corporate/moderators/999999")
            ->assertStatus(404);
    }

    //
    // EDGE CASES & SECURITY
    //

    /** @test */
    public function corporate_user_cannot_elevate_their_own_privileges()
    {
        // This tests that corporate users can only create moderators, not admins or other roles
        // The CorporateController doesn't have role parameter, so moderator role is automatically assigned
        $payload = [
            'name' => 'Test User',
            'email' => 'test@example.test',
            'password' => 'password123',
        ];

        $response = $this->withHeader('Authorization', 'Bearer '.$this->corporateToken)
            ->postJson('/api/corporate/moderators', $payload)
            ->assertStatus(201);

        $user = User::where('email', 'test@example.test')->first();
        $this->assertTrue($user->hasRole('moderator'));
        $this->assertFalse($user->hasRole('admin'));
        $this->assertFalse($user->hasRole('super_admin'));
        $this->assertFalse($user->hasRole('corporate'));
    }

    /** @test */
    public function created_moderator_has_correct_corporate_id()
    {
        $payload = [
            'name' => 'New Moderator',
            'email' => 'newmod@example.test',
            'password' => 'password123',
        ];

        $response = $this->withHeader('Authorization', 'Bearer '.$this->corporateToken)
            ->postJson('/api/corporate/moderators', $payload)
            ->assertStatus(201);

        $moderator = User::where('email', 'newmod@example.test')->first();
        $this->assertEquals($this->corporate->id, $moderator->corporate_id);
    }

    /** @test */
    public function password_is_hashed_when_creating_moderator()
    {
        $payload = [
            'name' => 'New Moderator',
            'email' => 'newmod@example.test',
            'password' => 'plainpassword',
        ];

        $this->withHeader('Authorization', 'Bearer '.$this->corporateToken)
            ->postJson('/api/corporate/moderators', $payload)
            ->assertStatus(201);

        $moderator = User::where('email', 'newmod@example.test')->first();
        $this->assertNotEquals('plainpassword', $moderator->password);
        $this->assertTrue(\Hash::check('plainpassword', $moderator->password));
    }

    /** @test */
    public function update_only_changes_provided_fields()
    {
        $originalName = $this->moderator->name;
        $originalEmail = $this->moderator->email;

        // Update only name
        $this->withHeader('Authorization', 'Bearer '.$this->corporateToken)
            ->putJson("/api/corporate/moderators/{$this->moderator->id}", ['name' => 'New Name'])
            ->assertStatus(200);

        $this->moderator->refresh();
        $this->assertEquals('New Name', $this->moderator->name);
        $this->assertEquals($originalEmail, $this->moderator->email);
    }
}