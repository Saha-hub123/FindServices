<?php

namespace Tests\Unit;

use App\Events\BookingStatusUpdated;
use App\Events\MessageDeleted;
use App\Events\MessageRead;
use App\Events\MessageSent;
use App\Events\ReviewSubmitted;
use App\Models\Booking;
use App\Models\Chat;
use App\Models\Review;
use App\Models\User;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Vinkla\Hashids\Facades\Hashids;

class EventTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test 1: MessageRead Event (ShouldBroadcastNow + hash_id untuk pengirim & pembaca)
     */
    public function test_message_read_event_structure_and_channel()
    {
        $readerId = 1;
        $senderId = 2;

        $event = new MessageRead($readerId, $senderId, 3);

        $this->assertInstanceOf(ShouldBroadcastNow::class, $event);
        $this->assertEquals($readerId, $event->reader_id);
        $this->assertEquals($senderId, $event->sender_id);
        $this->assertEquals(3, $event->reader_unread_count);

        $channels = $event->broadcastOn();
        $this->assertCount(2, $channels);
        $this->assertInstanceOf(PrivateChannel::class, $channels[0]);
        $this->assertInstanceOf(PrivateChannel::class, $channels[1]);
        $this->assertEquals('private-chat.' . Hashids::encode($senderId), $channels[0]->name);
        $this->assertEquals('private-chat.' . Hashids::encode($readerId), $channels[1]->name);
    }

    /**
     * Test 2: MessageSent Event (ShouldBroadcastNow + hash_id penerima)
     */
    public function test_message_sent_event_structure_and_channel()
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();

        $chat = Chat::factory()->create([
            'sender_id' => $sender->id,
            'receiver_id' => $receiver->id,
            'message' => 'Test message'
        ]);

        $event = new MessageSent($chat);

        $this->assertInstanceOf(ShouldBroadcastNow::class, $event);
        $this->assertEquals($chat->id, $event->chat->id);

        $channels = $event->broadcastOn();
        $this->assertEquals('private-chat.' . $receiver->hash_id, $channels[0]->name);
    }

    /**
     * Test 3: MessageDeleted Event (ShouldBroadcastNow + hash_id penerima)
     */
    public function test_message_deleted_event_structure_and_channel()
    {
        $chatId = 100;
        $receiverId = 50;

        $event = new MessageDeleted($chatId, $receiverId);

        $this->assertInstanceOf(ShouldBroadcastNow::class, $event);
        $this->assertEquals($chatId, $event->chatId);
        $this->assertEquals($receiverId, $event->receiverId);

        $channels = $event->broadcastOn();
        $this->assertEquals('private-chat.' . Hashids::encode($receiverId), $channels[0]->name);
    }

    /**
     * Test 4: BookingStatusUpdated Event (ShouldBroadcast Async + Multiplexed user.{hash_id}.bookings)
     */
    public function test_booking_status_updated_event_structure_and_channel()
    {
        $booking = Booking::factory()->create();

        $event = new BookingStatusUpdated($booking);

        $this->assertInstanceOf(ShouldBroadcast::class, $event);
        $this->assertNotInstanceOf(ShouldBroadcastNow::class, $event);
        $this->assertEquals($booking->id, $event->booking->id);

        $channels = $event->broadcastOn();
        $channelNames = array_map(fn ($ch) => $ch->name, $channels);

        $this->assertContains('private-user.' . Hashids::encode($booking->customer_id) . '.bookings', $channelNames);
        $this->assertContains('private-user.' . Hashids::encode($booking->provider_id) . '.bookings', $channelNames);
    }

    /**
     * Test 5: ReviewSubmitted Event (ShouldBroadcast Async + booking.{hash_id})
     */
    public function test_review_submitted_event_structure_and_channel()
    {
        $booking = Booking::factory()->create();
        $review = Review::factory()->create([
            'booking_id' => $booking->id,
            'user_id' => User::factory()->create()->id,
            'service_id' => $booking->service_id
        ]);

        $event = new ReviewSubmitted($review);

        $this->assertInstanceOf(ShouldBroadcast::class, $event);
        $this->assertNotInstanceOf(ShouldBroadcastNow::class, $event);
        $this->assertEquals($review->id, $event->review->id);

        $channels = $event->broadcastOn();
        $this->assertEquals('private-booking.' . $booking->hash_id, $channels[0]->name);
    }

    /**
     * Test 6: User broadcast notification channel uses hash_id
     */
    public function test_user_receives_broadcast_notifications_on_hash_id_channel()
    {
        $user = User::factory()->create();

        $this->assertEquals(
            'App.Models.User.' . $user->hash_id,
            $user->receivesBroadcastNotificationsOn()
        );
    }
}
