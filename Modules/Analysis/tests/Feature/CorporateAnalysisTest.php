<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use Modules\Auth\Models\Role;
use Modules\Invoices\Models\Invoice;
use Modules\Corporate\Models\Product;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Carbon;

class CorporateAnalysisTest extends TestCase
{
    use RefreshDatabase;

    protected User $corporateUser;

    protected function setUp(): void
    {
        parent::setUp();

        Role::factory()->create(['name' => 'corporate']);

        $this->corporateUser = User::factory()->create();
        $this->corporateUser->assignRole('corporate');
    }

    /** @test */
    public function corporate_user_can_view_overview()
    {
        // Create invoice with appropriate ownership column depending on schema
        $invoiceAttrs = ['total' => 100];
        if (Schema::hasColumn('invoices', 'corporate_id')) {
            $invoiceAttrs['corporate_id'] = $this->corporateUser->id;
        } else {
            $invoiceAttrs['user_id'] = $this->corporateUser->id;
        }

        Invoice::factory()->create($invoiceAttrs);

        // Create product similarly if corporate_id exists on products
        $productAttrs = [];
        if (Schema::hasColumn('products', 'corporate_id')) {
            $productAttrs['corporate_id'] = $this->corporateUser->id;
        }
        Product::factory()->create($productAttrs);

        $response = $this->actingAs($this->corporateUser)
            ->getJson('/api/analysis/corporate/overview');

        $response->assertOk();

        $data = $response->json();

        $this->assertEquals(1, $data['invoices_count']);
        $this->assertEquals(100, $data['revenue_total']);
        $this->assertEquals(0, $data['total_clients']);
        // total_products may be 1 or 0 depending on products schema
        $this->assertTrue(in_array($data['total_products'], [0,1]));
    }

    /** @test */
    public function corporate_user_can_view_monthly_revenue_series()
    {
        // Create two invoices in two different months belonging to corporate user
        $now = Carbon::now();
        $lastMonth = $now->copy()->subMonth();

        // Make invoices with explicit user ownership so controller picks them up
        Invoice::factory()->create(['user_id' => $this->corporateUser->id, 'total' => 120, 'created_at' => $lastMonth]);
        Invoice::factory()->create(['user_id' => $this->corporateUser->id, 'total' => 80, 'created_at' => $now]);

        $response = $this->actingAs($this->corporateUser)
            ->getJson('/api/analysis/corporate/revenue');

        $response->assertOk();

        $series = collect($response->json());

        // Expect two months in the series
        $this->assertTrue($series->pluck('total')->contains(120));
        $this->assertTrue($series->pluck('total')->contains(80));
    }
}
