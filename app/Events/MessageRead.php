<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow; // WAJIB NOW
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Vinkla\Hashids\Facades\Hashids;

class MessageRead implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $reader_id; // ID Orang yang membaca pesan (Penerima)
    public $sender_id; // ID Orang yang mengirim pesan (Yang perlu dikabari)
    public $reader_unread_count; // Sisa pesan belum dibaca milik pembaca untuk sinkronisasi badge navbar

    public function __construct($reader_id, $sender_id, $reader_unread_count = null)
    {
        $this->reader_id = $reader_id;
        $this->sender_id = $sender_id;
        $this->reader_unread_count = $reader_unread_count;
    }

    public function broadcastOn(): array
    {
        // Kirim notifikasi ke channel PENGIRIM ASLI dan PEMBACA (untuk sinkronisasi navbar lintas tab/aktif)
        $channels = [
            new PrivateChannel('chat.' . Hashids::encode($this->sender_id)),
        ];

        if ((int) $this->reader_id !== (int) $this->sender_id) {
            $channels[] = new PrivateChannel('chat.' . Hashids::encode($this->reader_id));
        }

        return $channels;
    }
}