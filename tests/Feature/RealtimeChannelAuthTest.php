<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Chat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;
use Vinkla\Hashids\Facades\Hashids;

class RealtimeChannelAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // phpunit.xml uses BROADCAST_CONNECTION=null (NullBroadcaster bypasses channel callbacks),
        // so switch to the reverb driver and reload routes/channels.php to exercise channel auth.
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'test-key',
            'broadcasting.connections.reverb.secret' => 'test-secret',
            'broadcasting.connections.reverb.app_id' => '123456',
        ]);

        Broadcast::forgetDrivers();
        require base_path('routes/channels.php');
    }

    public function test_private_channels_enforce_hash_id_authorization()
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        // Owner allowed on all hash_id channels
        $this->actingAs($user)
            ->postJson('/broadcasting/auth', [
                'socket_id' => '1234.5678',
                'channel_name' => 'private-chat.' . $user->hash_id,
            ])
            ->assertOk();

        $this->actingAs($user)
            ->postJson('/broadcasting/auth', [
                'socket_id' => '1234.5678',
                'channel_name' => 'private-user.' . $user->hash_id . '.bookings',
            ])
            ->assertOk();

        $this->actingAs($user)
            ->postJson('/broadcasting/auth', [
                'socket_id' => '1234.5678',
                'channel_name' => 'private-App.Models.User.' . $user->hash_id,
            ])
            ->assertOk();

        // Other user or raw integer ID rejected
        $this->actingAs($other)
            ->postJson('/broadcasting/auth', [
                'socket_id' => '1234.5678',
                'channel_name' => 'private-chat.' . $user->hash_id,
            ])
            ->assertForbidden();

        $this->actingAs($user)
            ->postJson('/broadcasting/auth', [
                'socket_id' => '1234.5678',
                'channel_name' => 'private-chat.' . $user->id,
            ])
            ->assertForbidden();
    }

    public function test_booking_channel_authorization_is_cached_and_enforced()
    {
        $customer = User::factory()->create();
        $provider = User::factory()->create();
        $outsider = User::factory()->create();

        $booking = Booking::factory()->create([
            'customer_id' => $customer->id,
            'provider_id' => $provider->id,
        ]);

        $channel = 'private-booking.' . $booking->hash_id;

        $this->actingAs($customer)
            ->postJson('/broadcasting/auth', [
                'socket_id' => '1234.5678',
                'channel_name' => $channel,
            ])
            ->assertOk();

        $this->assertTrue(Cache::has("auth:booking:{$booking->id}:user:{$customer->id}"));
        $this->assertTrue((bool) Cache::get("auth:booking:{$booking->id}:user:{$customer->id}"));

        $this->actingAs($provider)
            ->postJson('/broadcasting/auth', [
                'socket_id' => '1234.5678',
                'channel_name' => $channel,
            ])
            ->assertOk();

        $this->actingAs($outsider)
            ->postJson('/broadcasting/auth', [
                'socket_id' => '1234.5678',
                'channel_name' => $channel,
            ])
            ->assertForbidden();
    }

    public function test_unread_chat_count_cache_is_populated_and_invalidated()
    {
        Event::fake();

        $sender = User::factory()->create();
        $receiver = User::factory()->create();

        $this->assertEquals(0, Chat::unreadCountForUser($receiver->id));
        $this->assertTrue(Cache::has(Chat::unreadCacheKey($receiver->id)));

        $this->actingAs($sender)->post(route('chats.store'), [
            'receiver_id' => Hashids::encode($receiver->id),
            'message' => 'Halo realtime',
        ])->assertRedirect();

        // Cache invalidated on store and recomputed to 1
        $this->assertEquals(1, Chat::unreadCountForUser($receiver->id));

        $this->actingAs($receiver)->post(route('chats.markAsRead'), [
            'sender_id' => $sender->id,
        ])->assertOk();

        // Cache invalidated on markAsRead and recomputed to 0
        $this->assertEquals(0, Chat::unreadCountForUser($receiver->id));
    }
}
