<?php

namespace Modules\Timer\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Timer\Models\WorkSession;
use App\Models\User;
use Carbon\Carbon;
use Modules\Auth\Models\Role;

class WorkSessionControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $corporate, $moderator;

    protected function setUp(): void
    {
        parent::setUp();

        
        $corporateRole = Role::firstOrCreate(['name' => 'corporate']);
        $moderatorRole = Role::firstOrCreate(['name' => 'moderator']);

        
        $this->corporate = User::factory()->create();
        $this->corporate->roles()->attach($corporateRole->id);

        
        $this->moderator = User::factory()->create(['corporate_id' => $this->corporate->id]);
        $this->moderator->roles()->attach($moderatorRole->id);
    }

    /** @test */
    public function moderator_can_start_timer()
    {
        $this->actingAs($this->moderator, 'sanctum');

        $response = $this->postJson('/api/timer/start');
        $response->assertStatus(200);
        $this->assertDatabaseHas('work_sessions', ['user_id' => $this->moderator->id, 'status' => 'started']);
    }
    /** @test */
    public function cannot_start_timer_if_already_running()
    {
        $this->actingAs($this->moderator, 'sanctum');

        
        WorkSession::create([
            'user_id' => $this->moderator->id,
            'corporate_id' => $this->moderator->corporate_id,
            'start_time' => Carbon::now(),
            'status' => 'started'
        ]);

        $response = $this->postJson('/api/timer/start');
        $response->assertStatus(400);
    }
}
    