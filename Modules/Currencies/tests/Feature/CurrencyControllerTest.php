<?php

namespace Modules\Currencies\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Currencies\Models\Currency;
use Tests\TestCase;

class CurrencyControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_currencies(): void
    {
        Currency::factory()->count(15)->create();

        // Default pagination (10 per page)
        $response = $this->getJson('/api/currencies');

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
                 ->assertJsonCount(10, 'data'); // default 10 per page
    }

    public function test_can_search_currencies(): void
    {
        Currency::factory()->create(['name' => 'Canadian Dollar', 'code' => 'CAD']);
        Currency::factory()->create(['name' => 'US Dollar', 'code' => 'USD']);

        $response = $this->getJson('/api/currencies?search=Canadian');

        $response->assertStatus(200)
                 ->assertJsonCount(1, 'data')
                 ->assertJsonFragment(['code' => 'CAD']);
    }

    public function test_can_filter_currencies(): void
    {
        Currency::factory()->create(['is_active' => true, 'is_default' => true, 'symbol_position' => 'before']);
        Currency::factory()->create(['is_active' => false, 'is_default' => false, 'symbol_position' => 'after']);

        $response = $this->getJson('/api/currencies?is_active=true&is_default=true&symbol_position=before');

        $response->assertStatus(200)
                 ->assertJsonCount(1, 'data');
    }

    public function test_can_create_currency(): void
    {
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

        $response = $this->postJson('/api/currencies', $data);

        $response->assertStatus(201)
                 ->assertJsonFragment(['code' => 'CAD']);

        $this->assertDatabaseHas('currencies', ['code' => 'CAD']);
    }

    public function test_can_show_currency(): void
    {
        $currency = Currency::factory()->create();

        $response = $this->getJson("/api/currencies/{$currency->id}");

        $response->assertStatus(200)
                 ->assertJsonFragment(['code' => $currency->code]);
    }

    public function test_can_update_currency(): void
    {
        $currency = Currency::factory()->create();

        $response = $this->putJson("/api/currencies/{$currency->id}", [
            'name' => 'Updated Currency',
        ]);

        $response->assertStatus(200)
                 ->assertJsonFragment(['name' => 'Updated Currency']);
    }
    public function test_only_one_currency_can_be_default(): void
{
    // Create two currencies
    $currency1 = Currency::factory()->create(['is_default' => true]);
    $currency2 = Currency::factory()->create(['is_default' => false]);

    // Make second currency default
    $response = $this->putJson("/api/currencies/{$currency2->id}", [
        'is_default' => true,
    ]);

    $response->assertStatus(200)
             ->assertJsonFragment(['is_default' => true]);

    // Refresh models from DB
    $currency1->refresh();
    $currency2->refresh();

    // Assert that only the second one is now default
    $this->assertFalse($currency1->is_default, 'First currency should no longer be default');
    $this->assertTrue($currency2->is_default, 'Second currency should now be default');
}
/** @test */
    public function it_returns_the_default_currency()
    {
        // Arrange: create multiple currencies
        $usd = Currency::factory()->create([
            'name' => 'US Dollar',
            'code' => 'USD',
            'is_default' => true,
        ]);

        Currency::factory()->create([
            'name' => 'Euro',
            'code' => 'EUR',
            'is_default' => false,
        ]);

        // Act
        $response = $this->getJson('/api/currencies/default');

        // Assert
        $response->assertStatus(200)
                 ->assertJson([
                     'id' => $usd->id,
                     'code' => 'USD',
                     'is_default' => true,
                 ]);
    }

    /** @test */
    public function it_returns_404_if_no_default_currency_exists()
    {
        // Arrange: all currencies non-default
        Currency::factory()->create([
            'name' => 'Euro',
            'code' => 'EUR',
            'is_default' => false,
        ]);

        // Act
        $response = $this->getJson('/api/currencies/default');

        // Assert
        $response->assertStatus(404)
                 ->assertJson([
                     'message' => 'No default currency found',
                 ]);
    }
    public function test_can_delete_currency(): void
    {
        $currency = Currency::factory()->create();

        $response = $this->deleteJson("/api/currencies/{$currency->id}");

        $response->assertStatus(200)
                 ->assertJson(['message' => 'Currency deleted successfully']);

        $this->assertDatabaseMissing('currencies', ['id' => $currency->id]);
    }
}
