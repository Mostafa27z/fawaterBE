<?php

namespace Modules\Tasks\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Models\DatabaseNotificationCustom as DatabaseNotification;


class NotificationControllerTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_returns_user_notifications()
    {
        $user = User::factory()->create();
        $notification = DatabaseNotification::factory()->create(['notifiable_id' => $user->id, 'notifiable_type' => User::class]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/notifications');

        $response->assertOk()
                 ->assertJson([
                     'success' => true,
                 ])
                 ->assertJsonPath('data.data.0.id', $notification->id);
    }

    /** @test */
    public function it_can_filter_unread_notifications()
    {
        $user = User::factory()->create();

        DatabaseNotification::factory()->create([
            'notifiable_id' => $user->id,
            'notifiable_type' => User::class,
            'read_at' => null,
        ]);

        DatabaseNotification::factory()->create([
            'notifiable_id' => $user->id,
            'notifiable_type' => User::class,
            'read_at' => now(),
        ]);

        $response = $this->actingAs($user, 'sanctum')
                         ->getJson('/api/notifications?unread=true');

        $response->assertOk()
                 ->assertJson([
                     'success' => true,
                 ]);

        $this->assertCount(1, $response->json('data.data'));
    }

    /** @test */
    public function it_marks_a_notification_as_read()
    {
        $user = User::factory()->create();
        $notification = DatabaseNotification::factory()->create([
            'notifiable_id' => $user->id,
            'notifiable_type' => User::class,
            'read_at' => null,
        ]);

        $response = $this->actingAs($user, 'sanctum')
                         ->postJson("/api/notifications/{$notification->id}/mark");

        $response->assertOk()->assertJson(['success' => true]);

        $this->assertNotNull($notification->fresh()->read_at);
    }

    /** @test */
    public function it_marks_all_notifications_as_read()
    {
        $user = User::factory()->create();

        DatabaseNotification::factory()->count(3)->create([
            'notifiable_id' => $user->id,
            'notifiable_type' => User::class,
            'read_at' => null,
        ]);

        $response = $this->actingAs($user, 'sanctum')
                         ->postJson('/api/notifications/mark-all');

        $response->assertOk()->assertJson(['success' => true]);

        $this->assertEquals(0, $user->unreadNotifications()->count());
    }
}
