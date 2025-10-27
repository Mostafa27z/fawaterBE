<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Invoices\Models\Quote;
use Modules\Invoices\Models\Invoice;
use Modules\Invoices\Models\InvoiceLayout;
use Modules\Currencies\Models\Currency;
use Modules\Corporate\Models\Client;
use App\Models\User;
use Modules\Auth\Models\Role;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class QuoteControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $corporateUser;
    protected User $moderatorUser;
    protected Currency $currency;

    

protected function setUp(): void
{
    parent::setUp();

    // Create roles if not exist
    Role::factory()->create(['name' => 'corporate']);
    Role::factory()->create(['name' => 'moderator']);

    $this->currency = Currency::factory()->create(['is_default' => true]);

    $this->corporateUser = User::factory()->create();
    $this->corporateUser->assignRole('corporate');

    $this->moderatorUser = User::factory()->create(['corporate_id' => $this->corporateUser->id]);
    $this->moderatorUser->assignRole('moderator');
}


    /** @test */
    public function corporate_user_can_list_their_own_quotes()
    {
        Quote::factory()->count(2)->create(['user_id' => $this->corporateUser->id]);
        Quote::factory()->count(2)->create(); // others

        $response = $this->actingAs($this->corporateUser)
            ->getJson('/api/quotes');

        $response->assertOk();
        $this->assertCount(2, $response->json('data'));
    }

    /** @test */
    public function moderator_sees_quotes_of_their_corporate()
    {
        Quote::factory()->create(['user_id' => $this->corporateUser->id]);
        Quote::factory()->create(['user_id' => $this->moderatorUser->id]); // should not appear

        $response = $this->actingAs($this->moderatorUser)
            ->getJson('/api/quotes');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
    }

    /** @test */
    public function can_search_quotes_by_client_name()
    {
        Quote::factory()->create(['user_id' => $this->corporateUser->id, 'client_name' => 'John Doe']);
        Quote::factory()->create(['user_id' => $this->corporateUser->id, 'client_name' => 'Jane Smith']);

        $response = $this->actingAs($this->corporateUser)
            ->getJson('/api/quotes?search=John');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
    }

    /** @test */
    public function can_create_quote_with_existing_client()
    {
        $client = Client::factory()->create(['name' => 'Client A']);
        $items = [['name' => 'Service A', 'qty' => 2, 'price' => 50]];

        $payload = [
            'client_id' => $client->id,
            'items' => $items,
            'currency_id' => $this->currency->id,
        ];

        $response = $this->actingAs($this->corporateUser)
            ->postJson('/api/quotes', $payload);

        $response->assertCreated();
        $this->assertDatabaseHas('quotes', ['client_id' => $client->id]);
    }

    /** @test */
    public function can_create_quote_and_auto_create_client_if_not_existing()
    {
        $items = [['name' => 'Service A', 'qty' => 1, 'price' => 100]];

        $payload = [
            'client_name' => 'New Client',
            'client_email' => 'client@test.com',
            'items' => $items,
        ];

        $response = $this->actingAs($this->corporateUser)
            ->postJson('/api/quotes', $payload);

        $response->assertCreated();
        $this->assertDatabaseHas('clients', ['name' => 'New Client']);
        $this->assertDatabaseHas('quotes', ['client_name' => 'New Client']);
    }

    /** @test */
    public function can_show_a_quote()
    {
        $quote = Quote::factory()->create([
            'user_id' => $this->corporateUser->id,
            'currency_id' => null
        ]);

        $response = $this->actingAs($this->corporateUser)
            ->getJson("/api/quotes/{$quote->id}");

        $response->assertOk()
                 ->assertJsonFragment(['id' => $quote->id]);
    }

    /** @test */
    public function can_update_a_quote_and_recalculate_totals()
    {
        $quote = Quote::factory()->create([
            'user_id' => $this->corporateUser->id,
            'items' => [['name' => 'Old Item', 'qty' => 1, 'price' => 10]],
        ]);

        $payload = [
            'items' => [['name' => 'Updated', 'qty' => 2, 'price' => 100]],
        ];

        $response = $this->actingAs($this->corporateUser)
            ->putJson("/api/quotes/{$quote->id}", $payload);

        $response->assertOk();
        $updated = $quote->fresh();
        $this->assertEquals(200, $updated->subtotal);
        $this->assertEquals(230, $updated->total); // with 15% tax
    }

    /** @test */
    public function can_delete_quote()
    {
        $quote = Quote::factory()->create(['user_id' => $this->corporateUser->id]);

        $response = $this->actingAs($this->corporateUser)
            ->deleteJson("/api/quotes/{$quote->id}");

        $response->assertOk();
        $this->assertDatabaseMissing('quotes', ['id' => $quote->id]);
    }

    /** @test */
    public function can_convert_quote_to_invoice_first_time()
    {
        $quote = Quote::factory()->create([
            'user_id' => $this->corporateUser->id,
            'client_id' => Client::factory()->create()->id,
            'items' => [['name' => 'Test', 'qty' => 1, 'price' => 100]],
        ]);
        $layout = InvoiceLayout::factory()->create();

        $response = $this->actingAs($this->corporateUser)
            ->postJson("/api/quotes/{$quote->id}/convert", ['layout_id' => $layout->id]);

        $response->assertCreated();
        $this->assertDatabaseHas('invoices', ['layout_id' => $layout->id]);
        $this->assertNotNull($quote->fresh()->converted_invoice_id);
    }

    /** @test */
    public function cannot_convert_quote_twice_if_invoice_still_exists()
    {
        $invoice = Invoice::factory()->create();
        $quote = Quote::factory()->create([
            'converted_invoice_id' => $invoice->id,
            'user_id' => $this->corporateUser->id
        ]);

        $response = $this->actingAs($this->corporateUser)
            ->postJson("/api/quotes/{$quote->id}/convert");

        $response->assertStatus(409)
            ->assertJsonFragment(['message' => 'This quote was already converted to an invoice.']);
    }

    /** @test */
    public function can_reconvert_if_previous_invoice_deleted()
    {
        $invoice = Invoice::factory()->create();
        $quote = Quote::factory()->create([
            'converted_invoice_id' => $invoice->id,
            'user_id' => $this->corporateUser->id
        ]);

        // Delete previous invoice manually
        $invoice->delete();

        $response = $this->actingAs($this->corporateUser)
            ->postJson("/api/quotes/{$quote->id}/convert");

        $response->assertCreated();
        $this->assertDatabaseHas('invoices', [
            'client_id' => $quote->client_id,
            'user_id' => $quote->user_id,
        ]);
    }
}
