<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\Hashidable; // <--- Import

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, SoftDeletes, Hashidable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'avatar', // Baru
        'phone',  // Baru
        'bio',    // Baru
        'address'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    // PENTING: Agar Vue/Inertia menerima field 'hash_id' secara otomatis
    protected $appends = ['hash_id'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isAdmin() {
        return $this->role === 'admin';
    }

    public function services() {
        return $this->hasMany(Service::class);
    }
    
    // Booking dimana user bertindak sebagai Customer (penyewa)
    public function bookingsAsCustomer() {
        return $this->hasMany(Booking::class, 'customer_id');
    }
    
    // Booking dimana user bertindak sebagai Provider (penyedia jasa)
    public function bookingsAsProvider() {
        return $this->hasMany(Booking::class, 'provider_id');
    }

    /**
     * Broadcast notifications on a Hashids-obfuscated private channel.
     */
    public function receivesBroadcastNotificationsOn(): string
    {
        return 'App.Models.User.' . $this->hash_id;
    }
}
