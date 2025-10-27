<?php

namespace Modules\Invoices\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use CloudinaryLabs\CloudinaryLaravel\Facades\Cloudinary;
use Cloudinary\Api\ApiResponse;
use Modules\Invoices\Models\InvoiceLayout;
use Modules\Invoices\Models\Invoice;
use App\Models\User;

class InvoiceLayoutControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create a user for authentication if needed
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    /** @test */
    public function it_can_list_all_invoice_layouts()
    {
        // Arrange
        InvoiceLayout::factory()->count(3)->create();

        // Act
        $response = $this->getJson('/api/invoice-layouts');

        // Assert
        $response->assertStatus(200)
            ->assertJsonCount(3);
    }

    /** @test */
    public function it_can_create_a_new_layout_without_image()
    {
        // Arrange
        $layoutData = [
            'name' => 'Modern Layout',
            'template' => 'modern',
            'style' => [
                [
                    'section' => 'header',
                    'properties' => ['color' => '#000', 'fontSize' => '16px']
                ]
            ],
            'is_default' => false,
        ];

        // Act
        $response = $this->postJson('/api/invoice-layouts', $layoutData);

        // Assert
        $response->assertStatus(201)
            ->assertJsonFragment([
                'name' => 'Modern Layout',
                'template' => 'modern',
            ]);

        $this->assertDatabaseHas('invoice_layouts', [
            'name' => 'Modern Layout',
            'template' => 'modern',
            'is_default' => false,
        ]);
    }

    /** @test */
    public function it_can_create_a_layout_with_image_upload()
    {
        // Arrange
        Storage::fake('public');
        
        // Mock Cloudinary upload - return mock ApiResponse
        $mockResponse = \Mockery::mock(ApiResponse::class);
        $mockResponse->shouldReceive('offsetGet')
            ->with('secure_url')
            ->andReturn('https://res.cloudinary.com/demo/image/upload/v123/invoice_layouts/test.jpg');
        $mockResponse->shouldReceive('offsetGet')
            ->with('public_id')
            ->andReturn('invoice_layouts/test');

        Cloudinary::shouldReceive('uploadApi->upload')
            ->once()
            ->andReturn($mockResponse);

        $image = UploadedFile::fake()->image('preview.jpg', 800, 600);
        
        $layoutData = [
            'name' => 'Layout with Image',
            'template' => 'classic',
            'style' => json_encode([
                [
                    'section' => 'header',
                    'properties' => ['color' => '#000']
                ]
            ]),
            'preview_image' => $image,
            'is_default' => false,
        ];

        // Act
        $response = $this->postJson('/api/invoice-layouts', $layoutData);

        // Assert
        $response->assertStatus(201)
            ->assertJsonFragment([
                'name' => 'Layout with Image',
                'preview_image' => 'https://res.cloudinary.com/demo/image/upload/v123/invoice_layouts/test.jpg',
            ]);
    }

    /** @test */
    public function it_sets_new_layout_as_default_and_unsets_others()
    {
        // Arrange
        $existingDefault = InvoiceLayout::factory()->create(['is_default' => true]);
        
        $layoutData = [
            'name' => 'New Default Layout',
            'template' => 'minimal',
            'style' => [
                [
                    'section' => 'header',
                    'properties' => ['color' => '#000']
                ]
            ],
            'is_default' => true,
        ];

        // Act
        $response = $this->postJson('/api/invoice-layouts', $layoutData);

        // Assert
        $response->assertStatus(201);
        
        $this->assertDatabaseHas('invoice_layouts', [
            'name' => 'New Default Layout',
            'is_default' => true,
        ]);

        $this->assertDatabaseHas('invoice_layouts', [
            'id' => $existingDefault->id,
            'is_default' => false,
        ]);
    }

    /** @test */
    public function it_validates_required_fields_on_create()
    {
        // Act
        $response = $this->postJson('/api/invoice-layouts', []);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    /** @test */
    public function it_validates_style_array_structure()
    {
        // Arrange
        $invalidStyleData = [
            'name' => 'Invalid Style Layout',
            'template' => 'classic',
            'style' => [
                [
                    'section' => 'header',
                    // Missing 'properties' key
                ]
            ],
        ];

        // Act
        $response = $this->postJson('/api/invoice-layouts', $invalidStyleData);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['style.0.properties']);
    }

    /** @test */
    public function it_can_show_a_single_layout()
    {
        // Arrange
        $layout = InvoiceLayout::factory()->create([
            'name' => 'Test Layout',
        ]);

        // Act
        $response = $this->getJson("/api/invoice-layouts/{$layout->id}");

        // Assert
        $response->assertStatus(200)
            ->assertJsonFragment([
                'id' => $layout->id,
                'name' => 'Test Layout',
            ]);
    }

    /** @test */
    public function it_returns_404_for_non_existent_layout()
    {
        // Act
        $response = $this->getJson('/api/invoice-layouts/999');

        // Assert
        $response->assertStatus(404);
    }

    /** @test */
    public function it_can_update_a_layout()
    {
        // Arrange
        $layout = InvoiceLayout::factory()->create([
            'name' => 'Original Name',
            'template' => 'classic',
        ]);

        $updateData = [
            'name' => 'Updated Name',
            'template' => 'modern',
        ];

        // Act
        $response = $this->putJson("/api/invoice-layouts/{$layout->id}", $updateData);

        // Assert
        $response->assertStatus(200)
            ->assertJsonFragment([
                'name' => 'Updated Name',
                'template' => 'modern',
            ]);

        $this->assertDatabaseHas('invoice_layouts', [
            'id' => $layout->id,
            'name' => 'Updated Name',
            'template' => 'modern',
        ]);
    }

    /** @test */
    public function it_can_update_layout_with_new_image()
    {
        // Arrange
        $layout = InvoiceLayout::factory()->create([
            'preview_image' => 'https://res.cloudinary.com/demo/image/upload/v123/invoice_layouts/old.jpg',
        ]);

        // Mock Cloudinary destroy old image - return mock ApiResponse
        $mockDestroyResponse = \Mockery::mock(ApiResponse::class);
        $mockDestroyResponse->shouldReceive('offsetGet')
            ->with('result')
            ->andReturn('ok');

        Cloudinary::shouldReceive('uploadApi->destroy')
            ->once()
            ->with('invoice_layouts/old')
            ->andReturn($mockDestroyResponse);

        // Mock Cloudinary upload new image - return mock ApiResponse
        $mockUploadResponse = \Mockery::mock(ApiResponse::class);
        $mockUploadResponse->shouldReceive('offsetGet')
            ->with('secure_url')
            ->andReturn('https://res.cloudinary.com/demo/image/upload/v123/invoice_layouts/new.jpg');
        $mockUploadResponse->shouldReceive('offsetGet')
            ->with('public_id')
            ->andReturn('invoice_layouts/new');

        Cloudinary::shouldReceive('uploadApi->upload')
            ->once()
            ->andReturn($mockUploadResponse);

        $newImage = UploadedFile::fake()->image('new_preview.jpg');

        // Act
        $response = $this->putJson("/api/invoice-layouts/{$layout->id}", [
            'preview_image' => $newImage,
        ]);

        // Assert
        $response->assertStatus(200)
            ->assertJsonFragment([
                'preview_image' => 'https://res.cloudinary.com/demo/image/upload/v123/invoice_layouts/new.jpg',
            ]);
    }

    /** @test */
    public function it_updates_default_status_correctly()
    {
        // Arrange
        $oldDefault = InvoiceLayout::factory()->create(['is_default' => true]);
        $layout = InvoiceLayout::factory()->create(['is_default' => false]);

        // Act
        $response = $this->putJson("/api/invoice-layouts/{$layout->id}", [
            'is_default' => true,
        ]);

        // Assert
        $response->assertStatus(200);
        
        $this->assertDatabaseHas('invoice_layouts', [
            'id' => $layout->id,
            'is_default' => true,
        ]);

        $this->assertDatabaseHas('invoice_layouts', [
            'id' => $oldDefault->id,
            'is_default' => false,
        ]);
    }

    /** @test */
    public function it_can_delete_a_layout()
    {
        // Arrange
        $layout = InvoiceLayout::factory()->create();

        // Act
        $response = $this->deleteJson("/api/invoice-layouts/{$layout->id}");

        // Assert
        $response->assertStatus(200)
            ->assertJson(['message' => 'Deleted successfully']);

        $this->assertDatabaseMissing('invoice_layouts', [
            'id' => $layout->id,
        ]);
    }

    /** @test */
    public function it_deletes_cloudinary_image_when_deleting_layout()
    {
        // Arrange
        $layout = InvoiceLayout::factory()->create([
            'preview_image' => 'https://res.cloudinary.com/demo/image/upload/v123/invoice_layouts/test.jpg',
        ]);

        // Mock Cloudinary destroy - return mock ApiResponse
        $mockResponse = \Mockery::mock(ApiResponse::class);
        $mockResponse->shouldReceive('offsetGet')
            ->with('result')
            ->andReturn('ok');

        Cloudinary::shouldReceive('uploadApi->destroy')
            ->once()
            ->with('invoice_layouts/test')
            ->andReturn($mockResponse);

        // Act
        $response = $this->deleteJson("/api/invoice-layouts/{$layout->id}");

        // Assert
        $response->assertStatus(200);
    }

    /** @test */
    public function it_can_print_invoice_with_layout()
    {
        // Arrange
        $layout = InvoiceLayout::factory()->create(['is_default' => true]);
        $invoice = Invoice::factory()->create([
            'layout_id' => $layout->id,
        ]);

        // Act - Update route to match your actual route
        $response = $this->getJson("/api/invoice-layouts/{$invoice->id}/print");

        // Assert
        $response->assertStatus(200)
            ->assertJsonStructure([
                'invoice' => ['id'],
                'layout' => ['id', 'name'],
            ])
            ->assertJsonPath('layout.id', $layout->id);
    }

    /** @test */
    public function it_uses_default_layout_when_invoice_has_no_layout()
    {
        // Arrange
        $defaultLayout = InvoiceLayout::factory()->create(['is_default' => true]);
        $invoice = Invoice::factory()->create([
            'layout_id' => null,
        ]);

        // Act - Update route to match your actual route
        $response = $this->getJson("/api/invoice-layouts/{$invoice->id}/print");

        // Assert
        $response->assertStatus(200)
            ->assertJsonPath('layout.id', $defaultLayout->id)
            ->assertJsonPath('layout.is_default', true);
    }

    /** @test */
    public function it_handles_json_string_style_input_on_create()
    {
        // Arrange
        $layoutData = [
            'name' => 'JSON String Layout',
            'template' => 'modern',
            'style' => json_encode([
                [
                    'section' => 'header',
                    'properties' => ['color' => '#000']
                ]
            ]),
        ];

        // Act
        $response = $this->postJson('/api/invoice-layouts', $layoutData);

        // Assert
        $response->assertStatus(201)
            ->assertJsonFragment([
                'name' => 'JSON String Layout',
            ]);
    }

    /** @test */
    public function it_handles_json_string_style_input_on_update()
    {
        // Arrange
        $layout = InvoiceLayout::factory()->create();
        
        $updateData = [
            'style' => json_encode([
                [
                    'section' => 'footer',
                    'properties' => ['fontSize' => '12px']
                ]
            ]),
        ];

        // Act
        $response = $this->putJson("/api/invoice-layouts/{$layout->id}", $updateData);

        // Assert
        $response->assertStatus(200);
        
        $layout->refresh();
        $this->assertIsArray($layout->style);
        $this->assertEquals('footer', $layout->style[0]['section']);
    }

    protected function tearDown(): void
    {
        \Mockery::close();
        parent::tearDown();
    }
}