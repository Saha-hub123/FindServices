<?php

use App\Models\Booking;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Cache;
use Vinkla\Hashids\Facades\Hashids;

$decodeHashId = static function (string $hash): ?int {
    $decoded = Hashids::decode($hash);

    return isset($decoded[0]) ? (int) $decoded[0] : null;
};

// 1. Channel Chat (seragam menggunakan hash_id, tanpa query DB tambahan)
Broadcast::channel('chat.{userHash}', function ($currentUser, string $userHash) use ($decodeHashId) {
    $targetUserId = $decodeHashId($userHash);

    return $targetUserId !== null && (int) $currentUser->id === $targetUserId;
});

// 2. Channel Multiplexing Booking per User (mengurangi N subscription menjadi 1 per user)
Broadcast::channel('user.{userHash}.bookings', function ($currentUser, string $userHash) use ($decodeHashId) {
    $targetUserId = $decodeHashId($userHash);

    return $targetUserId !== null && (int) $currentUser->id === $targetUserId;
});

// 3. Channel Notifikasi Laravel Echo (seragam menggunakan hash_id)
Broadcast::channel('App.Models.User.{userHash}', function ($currentUser, string $userHash) use ($decodeHashId) {
    $targetUserId = $decodeHashId($userHash);

    return $targetUserId !== null && (int) $currentUser->id === $targetUserId;
});

// 4. Channel Detail Booking (untuk ReviewSubmitted, otorisasi di-cache di Redis)
Broadcast::channel('booking.{bookingHash}', function ($user, string $bookingHash) use ($decodeHashId) {
    $bookingId = $decodeHashId($bookingHash);
    if ($bookingId === null) {
        return false;
    }

    $cacheKey = "auth:booking:{$bookingId}:user:{$user->id}";

    return (bool) Cache::remember($cacheKey, 60, function () use ($user, $bookingId) {
        return Booking::whereKey($bookingId)
            ->where(function ($query) use ($user) {
                $query->where('customer_id', $user->id)
                    ->orWhere('provider_id', $user->id);
            })
            ->exists();
    });
});

// 5. Channel Online (PresenceChannel)
Broadcast::channel('online', function ($user) {
    if (Auth::check()) {
        return ['id' => $user->id, 'hash_id' => $user->hash_id, 'name' => $user->name];
    }
});
