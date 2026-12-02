<?php

namespace App\Events;

use App\Models\Booking;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Vinkla\Hashids\Facades\Hashids;

class BookingStatusUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $booking;

    /**
     * Create a new event instance.
     */
    public function __construct(Booking $booking)
    {
        $this->booking = $booking;
    }

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): array
    {
        // Channel Multiplexing per User (hash_id) untuk mengurangi jumlah subscription
        $channels = [
            'user.' . Hashids::encode($this->booking->customer_id) . '.bookings',
            'user.' . Hashids::encode($this->booking->provider_id) . '.bookings',
        ];

        return array_map(
            fn (string $channel) => new PrivateChannel($channel),
            array_values(array_unique($channels))
        );
    }
}