<?php

namespace Modules\Currencies\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Modules\Currencies\Models\Currency;
use App\Models\User;
use Modules\Auth\Models\Role;

class CurrencyControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $superAdmin;
    protected User $corporate;
    protected User $moderator;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles
        Role::factory()->create(['name' => 'super_admin']);
        Role::factory()->create(['name' => 'admin']);
        Role::factory()->create(['name' => 'corporate']);
        Role::factory()->create(['name' => 'moderator']);

        // Create users for role-based tests
        $this->superAdmin = User::factory()->create(['email' => 'super@test.com']);
        $this->superAdmin->assignRole('super_admin');

        $this->admin = User::factory()->create(['email' => 'admin@test.com']);
        $this->admin->assignRole('admin');

        $this->corporate = User::factory()->create(['email' => 'corp@test.com']);
        $this->corporate->assignRole('corporate');

        $this->moderator = User::factory()->create(['email' => 'mod@test.com']);
        $this->moderator->assignRole('moderator');
    }

    /** --------------------------
     *  🔒 ROLE-BASED ACCESS TESTS
     *  -------------------------- */

    /** @test */
    public function admin_can_access_currency_routes()
    {
        $token = $this->admin->createToken('test-token')->plainTextToken;
        $response = $this->withHeader('Authorization', 'Bearer ' . $token)->getJson('/api/currencies');
        $response->assertStatus(200);
    }

    /** @test */
    public function super_admin_can_access_currency_routes()
    {
        $token = $this->superAdmin->createToken('test-token')->plainTextToken;
        $response = $this->withHeader('Authorization', 'Bearer ' . $token)->getJson('/api/currencies');
        $response->assertStatus(200);
    }

    /** @test */
    public function corporate_user_cannot_access_currency_routes()
    {
        $token = $this->corporate->createToken('test-token')->plainTextToken;
        $response = $this->withHeader('Authorization', 'Bearer ' . $token)->getJson('/api/currencies');
        $response->assertStatus(403)->assertJsonStructure(['message']);
    }

    /** @test */
    public function moderator_user_cannot_access_currency_routes()
    {
        $token = $this->moderator->createToken('test-token')->plainTextToken;
        $response = $this->withHeader('Authorization', 'Bearer ' . $token)->getJson('/api/currencies');
        $response->assertStatus(403)->assertJsonStructure(['message']);
    }

    /** @test */
    public function unauthenticated_user_cannot_access_currency_routes()
    {
        $response = $this->getJson('/api/currencies');
        $response->assertStatus(401);
    }

    /** --------------------------
     *  💱 MAIN FUNCTIONAL TESTS
     *  -------------------------- */

    public function test_can_list_currencies(): void
    {
        Currency::factory()->count(15)->create();

        $token = $this->admin->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
                         ->getJson('/api/currencies');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'current_page',
                     'data',
                     'first_page_url',
                     'from',
                     'last_page',
                     'last_page_url',
                     'links',
                     'next_page_url',
                     'path',
                     'per_page',
                     'prev_page_url',
                     'to',
                     'total',
                 ])
                 ->assertJsonCount(10, 'data');
    }

    public function test_can_search_currencies(): void
    {
        $token = $this->superAdmin->createToken('test-token')->plainTextToken;

        Currency::factory()->create(['name' => 'Canadian Dollar', 'code' => 'CAD']);
        Currency::factory()->create(['name' => 'US Dollar', 'code' => 'USD']);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
                         ->getJson('/api/currencies?search=Canadian');

        $response->assertStatus(200)
                 ->assertJsonCount(1, 'data')
                 ->assertJsonFragment(['code' => 'CAD']);
    }

    public function test_can_filter_currencies(): void
    {
        $token = $this->admin->createToken('test-token')->plainTextToken;

        Currency::factory()->create(['is_active' => true, 'is_default' => true, 'symbol_position' => 'before']);
        Currency::factory()->create(['is_active' => false, 'is_default' => false, 'symbol_position' => 'after']);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
                         ->getJson('/api/currencies?is_active=true&is_default=true&symbol_position=before');

        $response->assertStatus(200)->assertJsonCount(1, 'data');
    }

    public function test_can_create_currency(): void
    {
        $token = $this->admin->createToken('test-token')->plainTextToken;

        $data = [
            'name' => 'Canadian Dollar',
            'code' => 'CAD',
            'symbol' => '$',
            'symbol_position' => 'before',
            'exchange_rate' => 0.74,
            'is_default' => false,
            'is_active' => true,
            'decimal_places' => 2,
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
                         ->postJson('/api/currencies', $data);

        $response->assertStatus(201)
                 ->assertJsonFragment(['code' => 'CAD']);

        $this->assertDatabaseHas('currencies', ['code' => 'CAD']);
    }

    public function test_can_show_currency(): void
    {
        $token = $this->superAdmin->createToken('test-token')->plainTextToken;
        $currency = Currency::factory()->create();

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
                         ->getJson("/api/currencies/{$currency->id}");

        $response->assertStatus(200)
                 ->assertJsonFragment(['code' => $currency->code]);
    }

    public function test_can_update_currency(): void
    {
        $token = $this->admin->createToken('test-token')->plainTextToken;
        $currency = Currency::factory()->create();

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
                         ->putJson("/api/currencies/{$currency->id}", [
                             'name' => 'Updated Currency',
                         ]);

        $response->assertStatus(200)
                 ->assertJsonFragment(['name' => 'Updated Currency']);
    }

    public function test_only_one_currency_can_be_default(): void
    {
        $token = $this->admin->createToken('test-token')->plainTextToken;

        $currency1 = Currency::factory()->create(['is_default' => true]);
        $currency2 = Currency::factory()->create(['is_default' => false]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
                         ->putJson("/api/currencies/{$currency2->id}", [
                             'is_default' => true,
                         ]);

        $response->assertStatus(200)
                 ->assertJsonFragment(['is_default' => true]);

        $currency1->refresh();
        $currency2->refresh();

        $this->assertFalse($currency1->is_default);
        $this->assertTrue($currency2->is_default);
    }

    public function test_it_returns_the_default_currency(): void
    {
        $token = $this->admin->createToken('test-token')->plainTextToken;

        $usd = Currency::factory()->create([
            'name' => 'US Dollar',
            'code' => 'USD',
            'is_default' => true,
        ]);

        Currency::factory()->create(['name' => 'Euro', 'code' => 'EUR', 'is_default' => false]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
                         ->getJson('/api/currencies/default');

        $response->assertStatus(200)
                 ->assertJson([
                     'id' => $usd->id,
                     'code' => 'USD',
                     'is_default' => true,
                 ]);
    }

    public function test_it_returns_404_if_no_default_currency_exists(): void
    {
        $token = $this->admin->createToken('test-token')->plainTextToken;

        Currency::factory()->create(['name' => 'Euro', 'code' => 'EUR', 'is_default' => false]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
                         ->getJson('/api/currencies/default');

        $response->assertStatus(404)
                 ->assertJson(['message' => 'No default currency found']);
    }

    public function test_can_delete_currency(): void
    {
        $token = $this->superAdmin->createToken('test-token')->plainTextToken;
        $currency = Currency::factory()->create();

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
                         ->deleteJson("/api/currencies/{$currency->id}");

        $response->assertStatus(200)
                 ->assertJson(['message' => 'Currency deleted successfully']);

        $this->assertDatabaseMissing('currencies', ['id' => $currency->id]);
    }
}
