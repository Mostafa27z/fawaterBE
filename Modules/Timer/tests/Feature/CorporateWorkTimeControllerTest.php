<?php

namespace Modules\Timer\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Timer\Models\WorkSession;
use App\Models\User;
use Modules\Auth\Models\Role;
use Carbon\Carbon;

class CorporateWorkTimeControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $corporate;
    protected $moderator;

    protected function setUp(): void
    {
        parent::setUp();

        
        $corporateRole = Role::firstOrCreate(['name' => 'corporate']);
        $moderatorRole = Role::firstOrCreate(['name' => 'moderator']);

        
        $this->corporate = User::factory()->create();
        $this->corporate->roles()->attach($corporateRole->id);

        
        $this->moderator = User::factory()->create([
            'corporate_id' => $this->corporate->id
        ]);
        $this->moderator->roles()->attach($moderatorRole->id);

        
        WorkSession::create([
            'user_id' => $this->moderator->id,
            'corporate_id' => $this->corporate->id,
            'start_time' => Carbon::now()->subHours(3),
            'end_time' => Carbon::now()->subHours(1),
            'duration' => 7200, 
            'status' => 'ended'
        ]);
    }

    
    public function test_corporate_can_see_moderators_work_time()
    {
        $this->actingAs($this->corporate, 'sanctum');

        $response = $this->getJson('/api/corporate/work-time');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            '*' => ['moderator_name', 'today', 'week', 'month']
        ]);
        $this->assertEquals($this->moderator->name, $response->json()[0]['moderator_name']);
    }

    
    public function test_moderator_cannot_access_corporate_work_time()
    {
        $this->actingAs($this->moderator, 'sanctum');

        $response = $this->getJson('/api/corporate/work-time');

        $response->assertStatus(403);
        // $response->assertJson(['message' => 'Not authorized']);
    }

    
    public function test_guest_cannot_access_work_time()
    {
        $response = $this->getJson('/api/corporate/work-time');
        $response->assertStatus(401); // Unauthorized
    }
}
