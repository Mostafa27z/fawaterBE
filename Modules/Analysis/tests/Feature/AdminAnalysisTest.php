<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use Modules\Auth\Models\Role;
use Modules\Invoices\Models\Invoice;
use Modules\Corporate\Models\Client;
use Illuminate\Support\Facades\Log;

class AdminAnalysisTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $corporateA;
    protected User $corporateB;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles
        Role::factory()->create(['name' => 'super_admin']);
        Role::factory()->create(['name' => 'admin']);
        Role::factory()->create(['name' => 'corporate']);

        // Create admin user with admin role
        $this->adminUser = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@test.com'
        ]);
        $this->adminUser->assignRole('admin');

        // Create corporate users
        $this->corporateA = User::factory()->create([
            'name' => 'Corporate A',
            'email' => 'corp-a@test.com',
            'corporate_id' => null
        ]);
        $this->corporateA->assignRole('corporate');

        $this->corporateB = User::factory()->create([
            'name' => 'Corporate B', 
            'email' => 'corp-b@test.com',
            'corporate_id' => null
        ]);
        $this->corporateB->assignRole('corporate');
    }

    /** @test */
    public function admin_can_view_global_overview()
    {
        // Verify admin has the role
        $this->adminUser->load('roles');
        $this->assertTrue(
            $this->adminUser->roles->contains('name', 'admin'),
            'Admin user must have admin role'
        );

        // Create clients for corporates
        $clientA = Client::factory()->create([
            'corporate_id' => $this->corporateA->id,
            'added_by' => $this->corporateA->id,
            'name' => 'Client A'
        ]);

        $clientB = Client::factory()->create([
            'corporate_id' => $this->corporateB->id,
            'added_by' => $this->corporateB->id,
            'name' => 'Client B'
        ]);

        // Create invoices
        Invoice::factory()->create([
            'user_id' => $this->corporateA->id,
            'client_id' => $clientA->id,
            'total' => 100.00,
            'subtotal' => 90.00,
            'tax' => 10.00,
            'invoice_number' => 'INV-001',
            'client_name' => $clientA->name,
            'client_email' => $clientA->email ?? '',
            'client_address' => $clientA->address ?? '',
            'items' => json_encode([['name' => 'Item 1', 'qty' => 1, 'price' => 90]])
        ]);

        Invoice::factory()->create([
            'user_id' => $this->corporateB->id,
            'client_id' => $clientB->id,
            'total' => 150.00,
            'subtotal' => 135.00,
            'tax' => 15.00,
            'invoice_number' => 'INV-002',
            'client_name' => $clientB->name,
            'client_email' => $clientB->email ?? '',
            'client_address' => $clientB->address ?? '',
            'items' => json_encode([['name' => 'Item 2', 'qty' => 1, 'price' => 135]])
        ]);

        // Create Sanctum token
        $token = $this->adminUser->createToken('test-token')->plainTextToken;

        // Make the request
        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/analysis/admin/overview');

        // Debug if failed
        if ($response->status() !== 200) {
            dump([
                'status' => $response->status(),
                'response' => $response->json(),
                'admin_roles' => $this->adminUser->fresh()->load('roles')->roles->pluck('name')->toArray(),
            ]);
        }

        $response->assertOk();

        $data = $response->json();

        $this->assertEquals(2, $data['total_corporates'], 'Should have 2 corporates');
        $this->assertEquals(250.00, $data['total_revenue'], 'Total revenue should be 250');
        $this->assertEquals(2, $data['total_invoices'], 'Should have 2 invoices');
        $this->assertEquals(3, $data['total_users'], 'Should have 3 users (1 admin + 2 corporates)');
    }

    /** @test */
    public function super_admin_can_access_admin_routes()
    {
        $superAdmin = User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'super@test.com'
        ]);
        $superAdmin->assignRole('super_admin');

        // Verify role
        $this->assertTrue(
            $superAdmin->fresh()->load('roles')->roles->contains('name', 'super_admin')
        );

        $token = $superAdmin->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/analysis/admin/overview');

        $response->assertOk();
    }

    /** @test */
    public function corporate_user_cannot_access_admin_routes()
    {
        $token = $this->corporateA->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/analysis/admin/overview');

        $response->assertStatus(403)
            ->assertJsonStructure(['message']);
    }

    /** @test */
    public function unauthenticated_user_cannot_access_admin_routes()
    {
        $response = $this->getJson('/api/analysis/admin/overview');

        $response->assertStatus(401);
    }

    /** @test */
    public function admin_can_view_top_corporates()
    {
        // Create clients
        $clientA = Client::factory()->create([
            'corporate_id' => $this->corporateA->id,
            'name' => 'Client A'
        ]);

        $clientB = Client::factory()->create([
            'corporate_id' => $this->corporateB->id,
            'name' => 'Client B'
        ]);

        // Corporate A: 3 invoices × 100 = 300 total
        for ($i = 0; $i < 3; $i++) {
            Invoice::factory()->create([
                'user_id' => $this->corporateA->id,
                'client_id' => $clientA->id,
                'total' => 100.00,
                'invoice_number' => 'INV-A-' . ($i + 1),
                'client_name' => $clientA->name
            ]);
        }

        // Corporate B: 2 invoices × 200 = 400 total (should be #1)
        for ($i = 0; $i < 2; $i++) {
            Invoice::factory()->create([
                'user_id' => $this->corporateB->id,
                'client_id' => $clientB->id,
                'total' => 200.00,
                'invoice_number' => 'INV-B-' . ($i + 1),
                'client_name' => $clientB->name
            ]);
        }

        $token = $this->adminUser->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/analysis/admin/top-corporates');

        $response->assertOk();

        $topCorporates = $response->json();

        $this->assertCount(2, $topCorporates);

        // Corporate B should be first (400 total)
        $this->assertEquals($this->corporateB->id, $topCorporates[0]['corporate_id']);
        $this->assertEquals(400.00, (float) $topCorporates[0]['total']);

        // Corporate A should be second (300 total)
        $this->assertEquals($this->corporateA->id, $topCorporates[1]['corporate_id']);
        $this->assertEquals(300.00, (float) $topCorporates[1]['total']);
    }
}