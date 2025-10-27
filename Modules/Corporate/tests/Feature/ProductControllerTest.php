<?php

namespace Modules\Corporate\Tests\Feature;

use Tests\TestCase;
use Modules\Corporate\Models\Product;
use App\Models\User;
use Modules\Currencies\Models\Currency;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ProductControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_product()
    {
        $user = User::factory()->create();
        $currency = Currency::factory()->create();

        $this->actingAs($user, 'sanctum');

        $response = $this->postJson('/api/products', [
            'name' => 'Test Product',
            'price' => 100,
            'currency_id' => $currency->id
        ]);

        $response->assertStatus(201)
                 ->assertJsonFragment(['name' => 'Test Product']);
    }

    public function test_user_can_update_product()
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['corporate_id' => $user->id]);

        $this->actingAs($user, 'sanctum');

        $response = $this->putJson("/api/products/{$product->id}", [
            'name' => 'Updated Product'
        ]);

        $response->assertStatus(200)
                 ->assertJsonFragment(['name' => 'Updated Product']);
    }

    public function test_user_can_delete_product()
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['corporate_id' => $user->id]);

        $this->actingAs($user, 'sanctum');

        $response = $this->deleteJson("/api/products/{$product->id}");

        $response->assertStatus(200)
                 ->assertJsonFragment(['message' => 'Deleted successfully']);
    }

    public function test_user_can_search_products()
    {
        $user = User::factory()->create();
        Product::factory()->create([
            'name' => 'Unique Product',
            'corporate_id' => $user->id
        ]);

        $this->actingAs($user, 'sanctum');

        $response = $this->getJson('/api/products?search=Unique');

        $response->assertStatus(200)
                 ->assertJsonFragment(['name' => 'Unique Product']);
    }
    public function test_user_can_view_product()
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['corporate_id' => $user->id]);

        $this->actingAs($user, 'sanctum');

        $response = $this->getJson("/api/products/{$product->id}");

        $response->assertStatus(200)
                 ->assertJsonFragment(['id' => $product->id]);
    }
}
