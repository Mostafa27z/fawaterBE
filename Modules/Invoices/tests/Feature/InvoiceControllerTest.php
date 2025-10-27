<?php

namespace Modules\Invoices\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Storage;
use Modules\Invoices\Models\Invoice;
use Modules\Currencies\Models\Currency;
use Modules\Corporate\Models\Client;
use Modules\Auth\Models\Role;
use App\Models\User;
use Tests\TestCase;
use Barryvdh\DomPDF\Facade\Pdf;

class InvoiceControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $corporate;
    protected User $moderator;
    protected Currency $currency;

    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('migrate');

        Role::factory()->create(['name' => 'corporate']);
        Role::factory()->create(['name' => 'moderator']);

        $this->corporate = User::factory()->create();
        $this->corporate->assignRole('corporate');

        $this->moderator = User::factory()->create(['corporate_id' => $this->corporate->id]);
        $this->moderator->assignRole('moderator');

        $this->currency = Currency::factory()->create([
            'code' => 'USD',
            'name' => 'US Dollar',
            'symbol' => '$',
        ]);

        $this->actingAs($this->corporate, 'sanctum');
    }

    /** @test */
    public function it_returns_a_paginated_list_of_invoices_for_corporate()
    {
        // Ensure created invoices reuse the currency created in setUp to avoid UNIQUE collisions
        Invoice::factory()->count(5)->create([
            'user_id'     => $this->corporate->id,
            'currency_id' => $this->currency->id,
        ]);

        $response = $this->getJson('/api/invoices');

        $response->assertOk()
                 ->assertJsonStructure(['data']);
    }

    /** @test */
    public function moderator_sees_invoices_of_corporate()
    {
        // Create an invoice for the corporate user
        $invoice = Invoice::factory()->create([
            'user_id'     => $this->corporate->id,
            'currency_id' => $this->currency->id,
        ]);

        // Act as the moderator linked to the corporate
        $this->actingAs($this->moderator, 'sanctum');

        $response = $this->getJson('/api/invoices');

        $response->assertOk();

        $data = $response->json('data');

        // Assert the moderator sees the invoice
        $this->assertCount(1, $data);
        $this->assertEquals($invoice->id, $data[0]['id']);
        $this->assertEquals($this->corporate->id, $data[0]['user_id']);
    }

    /** @test */
    public function it_filters_invoices_by_search()
    {
        Invoice::factory()->create([
            'user_id'     => $this->corporate->id,
            'client_name' => 'Alpha Corp',
            'currency_id' => $this->currency->id,
        ]);
        Invoice::factory()->create([
            'user_id'     => $this->corporate->id,
            'client_name' => 'Beta Inc',
            'currency_id' => $this->currency->id,
        ]);

        $response = $this->getJson('/api/invoices?search=Alpha');
        $response->assertOk()
                 ->assertJsonFragment(['client_name' => 'Alpha Corp']);
    }

    /** @test */
    public function it_creates_a_new_invoice_with_new_client()
    {
        $payload = [
            'client_name' => 'John Doe',
            'client_email' => 'john@example.com',
            'client_address' => '123 Street',
            'items' => [
                ['name' => 'Service A', 'qty' => 2, 'price' => 100],
                ['name' => 'Service B', 'qty' => 1, 'price' => 50],
            ],
            'currency_id' => $this->currency->id,
        ];

        $response = $this->postJson('/api/invoices', $payload);
        $response->assertCreated()
                 ->assertJsonFragment(['client_name' => 'John Doe']);

        $this->assertDatabaseHas('clients', ['name' => 'John Doe']);
        $this->assertDatabaseHas('invoices', ['client_name' => 'John Doe']);
    }

    /** @test */
    public function it_creates_invoice_using_existing_client()
    {
        $client = Client::factory()->create(['name' => 'Existing Client']);
        $payload = [
            'client_id' => $client->id,
            'items' => [['name' => 'X', 'qty' => 1, 'price' => 10]],
            'currency_id' => $this->currency->id,
        ];

        $response = $this->postJson('/api/invoices', $payload);
        $response->assertCreated()
                 ->assertJsonFragment(['client_name' => 'Existing Client']);
    }

    /** @test */
    public function it_fails_validation_with_missing_required_fields()
    {
        $response = $this->postJson('/api/invoices', []); // Missing required fields
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['items']);
    }

    /** @test */
    public function it_shows_a_specific_invoice()
    {
        $invoice = Invoice::factory()->create([
            'user_id'     => $this->corporate->id,
            'currency_id' => $this->currency->id,
        ]);
        $response = $this->getJson("/api/invoices/{$invoice->id}");

        $response->assertOk()
                 ->assertJsonFragment(['id' => $invoice->id]);
    }

    /** @test */
    public function it_updates_an_invoice()
    {
        $invoice = Invoice::factory()->create([
            'user_id'     => $this->corporate->id,
            'currency_id' => $this->currency->id,
        ]);

        $response = $this->putJson("/api/invoices/{$invoice->id}", ['client_name' => 'Updated']);
        $response->assertOk()->assertJsonFragment(['client_name' => 'Updated']);
        $this->assertDatabaseHas('invoices', ['client_name' => 'Updated']);
    }

    /** @test */
    public function it_deletes_an_invoice()
    {
        $invoice = Invoice::factory()->create([
            'user_id'     => $this->corporate->id,
            'currency_id' => $this->currency->id,
        ]);
        $response = $this->deleteJson("/api/invoices/{$invoice->id}");

        $response->assertOk()->assertJsonFragment(['message' => 'Invoice deleted']);
        $this->assertDatabaseMissing('invoices', ['id' => $invoice->id]);
    }

    /** @test */
    public function it_generates_pdf_when_template_exists()
    {
        $viewPath = module_path('Invoices', 'Resources/views/templates/default.blade.php');
        if (!file_exists($viewPath)) {
            @mkdir(dirname($viewPath), 0777, true);
            file_put_contents($viewPath, '<h1>Invoice Template</h1>');
        }

        Pdf::shouldReceive('loadView')->once()->andReturnSelf();
        Pdf::shouldReceive('download')->once()->andReturn(response('PDF Content', 200, [
            'Content-Type' => 'application/pdf',
        ]));

        $invoice = Invoice::factory()->create([
            'user_id'     => $this->corporate->id,
            'currency_id' => $this->currency->id,
        ]);
        $response = $this->postJson("/api/invoices/{$invoice->id}/generate-pdf");

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));
    }

    /** @test */
    public function it_returns_pdf_even_if_template_missing()
    {
        $invoice = Invoice::factory()->create([
            'user_id'     => $this->corporate->id,
            'currency_id' => $this->currency->id,
        ]);

        $response = $this->postJson("/api/invoices/{$invoice->id}/generate-pdf");

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));
    }

    /** @test */
    public function it_renders_preview_when_template_exists()
    {
        $viewPath = module_path('Invoices', 'Resources/views/templates/default.blade.php');
        if (!file_exists($viewPath)) {
            @mkdir(dirname($viewPath), 0777, true);
            file_put_contents($viewPath, '<h1>Invoice Preview</h1>');
        }

        $response = $this->get('/api/invoices/templates/default');
        $response->assertOk();
        $this->assertStringContainsString('Invoice Preview', $response->getContent());
    }

    /** @test */
    public function it_returns_404_if_preview_template_not_found()
    {
        $response = $this->get('/api/invoices/templates/missing-template');
        $response->assertStatus(404);
    }
}
