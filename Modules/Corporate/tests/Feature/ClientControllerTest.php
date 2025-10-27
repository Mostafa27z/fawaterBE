<?php

namespace Modules\Corporate\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Corporate\Models\Client;
use App\Models\User;
use Modules\Auth\Models\Role;

class ClientControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $superAdmin;
    protected $admin;
    protected $corporate;
    protected $moderator;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles
        Role::create(['name' => 'super_admin']);
        Role::create(['name' => 'admin']);
        Role::create(['name' => 'corporate']);
        Role::create(['name' => 'moderator']);

        // Create users with different roles
        $this->superAdmin = User::factory()->create();
        $this->superAdmin->assignRole('super_admin');

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        $this->corporate = User::factory()->create();
        $this->corporate->assignRole('corporate');

        $this->moderator = User::factory()->create(['corporate_id' => $this->corporate->id]);
        $this->moderator->assignRole('moderator');
    }

    /** @test */
    public function admin_can_view_all_clients()
    {
        $client1 = Client::factory()->create(['name' => 'Client A']);
        $client2 = Client::factory()->create(['name' => 'Client B']);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/corporate/clients');

        $response->assertStatus(200)
                 ->assertJsonFragment(['name' => 'Client A'])
                 ->assertJsonFragment(['name' => 'Client B']);
    }

    /** @test */
    public function corporate_sees_only_their_own_clients()
    {
        $ownClient = Client::factory()->create(['corporate_id' => $this->corporate->id, 'name' => 'Own Client']);
        $otherClient = Client::factory()->create(['name' => 'Other Client']);

        $response = $this->actingAs($this->corporate, 'sanctum')
            ->getJson('/api/corporate/clients');

        $response->assertStatus(200)
                 ->assertJsonFragment(['name' => 'Own Client'])
                 ->assertJsonMissing(['name' => 'Other Client']);
    }

    /** @test */
    public function moderator_can_view_clients_of_their_corporate()
    {
        $client = Client::factory()->create(['corporate_id' => $this->corporate->id, 'name' => 'Corporate Client']);

        $response = $this->actingAs($this->moderator, 'sanctum')
            ->getJson('/api/corporate/clients');

        $response->assertStatus(200)
                 ->assertJsonFragment(['name' => 'Corporate Client']);
    }

    /** @test */
    public function corporate_can_create_client_without_providing_corporate_id()
    {
        $payload = [
            'name' => 'New Client',
            'email' => 'client@example.com',
            'phone' => '123456789',
        ];

        $response = $this->actingAs($this->corporate, 'sanctum')
            ->postJson('/api/corporate/clients', $payload);

        $response->assertStatus(201)
                 ->assertJsonFragment(['name' => 'New Client']);

        $this->assertDatabaseHas('clients', [
            'name' => 'New Client',
            'corporate_id' => $this->corporate->id,
        ]);
    }

    /** @test */
    public function moderator_corporate_id_is_used_to_create_client()
{
    // Make sure moderator has corporate_id set (simulate linked moderator)
    $this->moderator->update(['corporate_id' => $this->corporate->id]);

    $payload = [
        'name' => 'Client under corporate moderator',
        'email' => 'client@example.com',
    ];

    $response = $this->actingAs($this->moderator, 'sanctum')
        ->postJson('/api/corporate/clients', $payload);

    $response->assertStatus(201)
             ->assertJsonFragment([
                 'name' => 'Client under corporate moderator',
                 'corporate_id' => $this->corporate->id,
             ]);
}


    /** @test */
    public function admin_can_delete_client()
    {
        $client = Client::factory()->create();

        $response = $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/corporate/clients/{$client->id}");

        $response->assertStatus(200)
                 ->assertJson(['message' => 'Client deleted']);

        $this->assertDatabaseMissing('clients', ['id' => $client->id]);
    }
}
