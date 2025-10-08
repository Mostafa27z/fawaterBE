<?php

namespace Modules\Auth\Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Modules\Auth\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;

class RoleControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $admin;
    protected User $corporate;
    protected User $moderator;
    protected string $superAdminToken;
    protected string $adminToken;
    protected string $corporateToken;
    protected string $moderatorToken;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles
        $roleSuper = Role::create(['name' => 'super_admin', 'description' => 'Super Administrator']);
        $roleAdmin = Role::create(['name' => 'admin', 'description' => 'Administrator']);
        $roleCorporate = Role::create(['name' => 'corporate', 'description' => 'Corporate User']);
        $roleModerator = Role::create(['name' => 'moderator', 'description' => 'Moderator']);

        // Create users and attach roles
        $this->superAdmin = User::factory()->create(['name' => 'Super Admin']);
        $this->superAdmin->roles()->attach($roleSuper->id);
        $this->superAdminToken = $this->superAdmin->createToken('super-admin-token')->plainTextToken;

        $this->admin = User::factory()->create(['name' => 'Admin']);
        $this->admin->roles()->attach($roleAdmin->id);
        $this->adminToken = $this->admin->createToken('admin-token')->plainTextToken;

        $this->corporate = User::factory()->create(['name' => 'Corporate']);
        $this->corporate->roles()->attach($roleCorporate->id);
        $this->corporateToken = $this->corporate->createToken('corporate-token')->plainTextToken;

        $this->moderator = User::factory()->create(['name' => 'Moderator']);
        $this->moderator->roles()->attach($roleModerator->id);
        $this->moderatorToken = $this->moderator->createToken('moderator-token')->plainTextToken;
    }

    //
    // BASIC AUTH / PERMISSION CHECKS
    //

    /** @test */
    public function unauthenticated_users_cannot_access_routes()
    {
        $this->getJson('/api/auth/users')->assertStatus(401);
    }

    /** @test */
    public function non_admin_users_are_forbidden_from_admin_endpoints()
    {
        // corporate
        $this->withHeader('Authorization', 'Bearer '.$this->corporateToken)
            ->getJson('/api/auth/users')
            ->assertStatus(403);

        // moderator
        $this->withHeader('Authorization', 'Bearer '.$this->moderatorToken)
            ->getJson('/api/auth/users')
            ->assertStatus(403);
    }

    //
    // LIST & SHOW
    //

        /** @test */
    public function super_admin_can_list_all_users()
    {
        $response = $this->withHeader('Authorization', 'Bearer '.$this->superAdminToken)
            ->getJson('/api/auth/users')
            ->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'name', 'email', 'roles']
                ],
                'meta' => ['current_page', 'per_page', 'total', 'last_page']
            ]);

        // super admin should see all created users (4)
        $this->assertCount(4, $response->json('data'));
    }

    /** @test */
    public function admin_can_list_users_but_not_super_admins()
    {
        $response = $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->getJson('/api/auth/users')
            ->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'name', 'email', 'roles']
                ],
                'meta' => ['current_page', 'per_page', 'total', 'last_page']
            ]);

        $users = collect($response->json('data'));
        $this->assertFalse($users->contains('id', $this->superAdmin->id), 'Admin must not see super_admin');
        $this->assertTrue($users->contains('id', $this->admin->id));
        $this->assertTrue($users->contains('id', $this->corporate->id));
        $this->assertTrue($users->contains('id', $this->moderator->id));
    }


    /** @test */
    public function super_admin_can_view_any_user()
    {
        $this->withHeader('Authorization', 'Bearer '.$this->superAdminToken)
            ->getJson("/api/auth/users/{$this->admin->id}")
            ->assertStatus(200)
            ->assertJsonFragment(['id' => $this->admin->id]);

        $this->withHeader('Authorization', 'Bearer '.$this->superAdminToken)
            ->getJson("/api/auth/users/{$this->superAdmin->id}")
            ->assertStatus(200)
            ->assertJsonFragment(['id' => $this->superAdmin->id]);
    }

    /** @test */
    public function admin_cannot_view_super_admin_but_can_view_other_admins_readonly()
    {
        // admin cannot view super admin
        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->getJson("/api/auth/users/{$this->superAdmin->id}")
            ->assertStatus(403);

        // admin can view another admin (read-only). create another admin:
        $anotherAdmin = User::factory()->create(['name' => 'Another Admin']);
        $anotherAdmin->roles()->attach(Role::where('name', 'admin')->first()->id);

        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->getJson("/api/auth/users/{$anotherAdmin->id}")
            ->assertStatus(200)
            ->assertJsonFragment(['id' => $anotherAdmin->id]);
    }

    //
    // CREATE (store)
    //

    /** @test */
    public function super_admin_can_create_users_with_any_role()
    {
        $payload = [
            'name' => 'New Admin',
            'email' => 'newadmin@example.test',
            'password' => 'password123',
            'role' => 'admin',
        ];

        $this->withHeader('Authorization', 'Bearer '.$this->superAdminToken)
            ->postJson('/api/auth/users', $payload)
            ->assertStatus(201)
            ->assertJsonFragment(['message' => 'User created successfully.'])
            ->assertJsonFragment(['email' => 'newadmin@example.test']);

        $this->assertDatabaseHas('users', ['email' => 'newadmin@example.test']);
        $this->assertDatabaseHas('roles', ['name' => 'admin']);
        // role_user row exists
        $userId = User::where('email', 'newadmin@example.test')->first()->id;
        $this->assertDatabaseHas('role_user', ['user_id' => $userId]);
    }

    /** @test */
    public function admin_can_create_corporate_and_moderator_but_not_admin_or_super_admin()
    {
        // can create corporate
        $payload = [
            'name' => 'Corp Created',
            'email' => 'corpcreate@example.test',
            'password' => 'password123',
            'role' => 'corporate',
        ];

        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->postJson('/api/auth/users', $payload)
            ->assertStatus(201)
            ->assertJsonFragment(['message' => 'User created successfully.']);

        $this->assertDatabaseHas('users', ['email' => 'corpcreate@example.test']);

        // cannot create admin
        $payload['email'] = 'mustfail@example.test';
        $payload['role'] = 'admin';

        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->postJson('/api/auth/users', $payload)
            ->assertStatus(403);

        // cannot create super_admin
        $payload['role'] = 'super_admin';
        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->postJson('/api/auth/users', $payload)
            ->assertStatus(403);
    }

    /** @test */
    public function creating_user_with_invalid_role_returns_422()
    {
        $payload = [
            'name' => 'Bad Role',
            'email' => 'badrole@example.test',
            'password' => 'password123',
            'role' => 'no_such_role',
        ];

        $this->withHeader('Authorization', 'Bearer '.$this->superAdminToken)
            ->postJson('/api/auth/users', $payload)
            ->assertStatus(422);
    }

    /** @test */
    public function creating_user_with_duplicate_email_fails()
    {
        // create user with email
        User::factory()->create(['email' => 'duplicate@example.test']);

        $payload = [
            'name' => 'Duplicate',
            'email' => 'duplicate@example.test',
            'password' => 'password123',
            'role' => 'moderator',
        ];

        $this->withHeader('Authorization', 'Bearer '.$this->superAdminToken)
            ->postJson('/api/auth/users', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    //
    // UPDATE
    //

    /** @test */
    public function super_admin_can_update_any_user()
    {
        $payload = ['name' => 'Updated Corporate', 'email' => 'updatedcorp@example.test'];

        $this->withHeader('Authorization', 'Bearer '.$this->superAdminToken)
            ->putJson("/api/auth/users/{$this->corporate->id}", $payload)
            ->assertStatus(200)
            ->assertJsonFragment(['message' => 'User updated successfully.']);

        $this->assertDatabaseHas('users', ['id' => $this->corporate->id, 'email' => 'updatedcorp@example.test']);
    }

    /** @test */
    public function admin_can_update_corporate_and_moderator_but_not_admin_or_super_admin()
    {
        // admin updates corporate (allowed)
        $payload = ['name' => 'Corp by Admin'];
        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->putJson("/api/auth/users/{$this->corporate->id}", $payload)
            ->assertStatus(200)
            ->assertJsonFragment(['message' => 'User updated successfully.']);

        // admin cannot update another admin
        $anotherAdmin = User::factory()->create();
        $anotherAdmin->roles()->attach(Role::where('name', 'admin')->first()->id);

        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->putJson("/api/auth/users/{$anotherAdmin->id}", ['name' => 'X'])
            ->assertStatus(403);

        // admin cannot update super admin
        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->putJson("/api/auth/users/{$this->superAdmin->id}", ['name' => 'X'])
            ->assertStatus(403);
    }

    /** @test */
    public function update_with_duplicate_email_fails()
    {
        $userA = User::factory()->create(['email' => 'a@example.test']);
        $userB = User::factory()->create(['email' => 'b@example.test']);

        $this->withHeader('Authorization', 'Bearer '.$this->superAdminToken)
            ->putJson("/api/auth/users/{$userB->id}", ['email' => 'a@example.test'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    //
    // ASSIGN / REMOVE ROLE
    //

    /** @test */
    public function super_admin_can_assign_and_remove_any_role()
    {
        // assign admin to corporate
        $this->withHeader('Authorization', 'Bearer '.$this->superAdminToken)
            ->postJson("/api/auth/users/{$this->corporate->id}/assign-role", ['role' => 'admin'])
            ->assertStatus(200)
            ->assertJsonFragment(["message" => "Role 'admin' assigned to user successfully"]);

        // remove admin role
        $this->withHeader('Authorization', 'Bearer '.$this->superAdminToken)
            ->postJson("/api/auth/users/{$this->corporate->id}/remove-role", ['role' => 'admin'])
            ->assertStatus(200)
            ->assertJsonFragment(["message" => "Role 'admin' removed from user successfully"]);
    }

    /** @test */
    public function admin_can_assign_and_remove_manageable_roles_only()
    {
        $newUser = User::factory()->create();

        // assign corporate (allowed)
        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->postJson("/api/auth/users/{$newUser->id}/assign-role", ['role' => 'corporate'])
            ->assertStatus(200);

        // assign moderator (allowed)
        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->postJson("/api/auth/users/{$newUser->id}/assign-role", ['role' => 'moderator'])
            ->assertStatus(200);

        // try to assign admin (not allowed)
        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->postJson("/api/auth/users/{$newUser->id}/assign-role", ['role' => 'admin'])
            ->assertStatus(403);

        // try to assign super_admin (not allowed)
        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->postJson("/api/auth/users/{$newUser->id}/assign-role", ['role' => 'super_admin'])
            ->assertStatus(403);
    }

    /** @test */
    public function assigning_invalid_role_returns_422()
    {
        $this->withHeader('Authorization', 'Bearer '.$this->superAdminToken)
            ->postJson("/api/auth/users/{$this->corporate->id}/assign-role", ['role' => 'not_exist'])
            ->assertStatus(422);
    }

    //
    // DELETE
    //

    /** @test */
    public function super_admin_can_delete_any_user_but_cannot_delete_self()
    {
        // delete admin
        $this->withHeader('Authorization', 'Bearer '.$this->superAdminToken)
            ->deleteJson("/api/auth/users/{$this->admin->id}")
            ->assertStatus(200)
            ->assertJsonFragment(['message' => 'User deleted successfully']);

        // cannot delete self
        $this->withHeader('Authorization', 'Bearer '.$this->superAdminToken)
            ->deleteJson("/api/auth/users/{$this->superAdmin->id}")
            ->assertStatus(403)
            ->assertJsonFragment(['message' => 'You cannot delete your own account.']);
    }

    /** @test */
    public function admin_can_delete_corporate_and_moderator_but_not_admin_or_super_admin_or_self()
    {
        // admin deletes corporate
        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->deleteJson("/api/auth/users/{$this->corporate->id}")
            ->assertStatus(200)
            ->assertJsonFragment(['message' => 'User deleted successfully']);

        // admin deletes moderator
        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->deleteJson("/api/auth/users/{$this->moderator->id}")
            ->assertStatus(200)
            ->assertJsonFragment(['message' => 'User deleted successfully']);

        // admin cannot delete another admin
        $anotherAdmin = User::factory()->create();
        $anotherAdmin->roles()->attach(Role::where('name', 'admin')->first()->id);

        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->deleteJson("/api/auth/users/{$anotherAdmin->id}")
            ->assertStatus(403);

        // admin cannot delete super_admin
        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->deleteJson("/api/auth/users/{$this->superAdmin->id}")
            ->assertStatus(403);

        // admin cannot delete themselves
        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->deleteJson("/api/auth/users/{$this->admin->id}")
            ->assertStatus(403)
            ->assertJsonFragment(['message' => 'You cannot delete your own account.']);
    }

    /** @test */
    public function deleting_non_existing_user_returns_404()
    {
        $this->withHeader('Authorization', 'Bearer '.$this->superAdminToken)
            ->deleteJson("/api/auth/users/999999")
            ->assertStatus(404);
    }
        //
    // SEARCH & FILTER & PAGINATION
    //

    /** @test */
    public function super_admin_can_search_users_by_name_or_email()
    {
        // create sample users
        User::factory()->create(['name' => 'Alice Example', 'email' => 'alice@example.test']);
        User::factory()->create(['name' => 'Bob Example', 'email' => 'bob@example.test']);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->superAdminToken)
            ->getJson('/api/auth/users?search=alice')
            ->assertStatus(200);

        $users = collect($response->json('data'));
        $this->assertTrue($users->contains(fn($u) => str_contains(strtolower($u['name']), 'alice')));
        $this->assertFalse($users->contains(fn($u) => str_contains(strtolower($u['name']), 'bob')));
    }

    /** @test */
    public function super_admin_can_filter_users_by_role()
    {
        $response = $this->withHeader('Authorization', 'Bearer '.$this->superAdminToken)
            ->getJson('/api/auth/users?role=corporate')
            ->assertStatus(200);

        $users = collect($response->json('data'));
        $this->assertTrue($users->every(fn($u) => collect($u['roles'])->pluck('name')->contains('corporate')));
    }

    /** @test */
    public function pagination_returns_correct_structure_and_limits_results()
    {
        User::factory(15)->create();

        $response = $this->withHeader('Authorization', 'Bearer '.$this->superAdminToken)
            ->getJson('/api/auth/users?per_page=5&page=1')
            ->assertStatus(200)
            ->assertJsonStructure([
                'data',
                'meta' => ['current_page', 'per_page', 'total', 'last_page']
            ]);

        $data = $response->json('data');
        $this->assertCount(5, $data, 'Should return only 5 users per page');
        $this->assertEquals(1, $response->json('meta.current_page'));
    }

}
