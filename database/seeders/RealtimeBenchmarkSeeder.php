<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class RealtimeBenchmarkSeeder extends Seeder
{
    public const BENCHMARK_TAG = '[BENCHMARK_REALTIME]';

    /**
     * Seed 100 booking aktif antara Customer (ID 2) dan Provider (ID 1)
     * untuk pengujian Pilar 1, Pilar 2, dan Pilar 3 secara idempotent.
     */
    public function run(): void
    {
        $provider = User::find(1);
        if (!$provider) {
            $provider = User::create([
                'id' => 1,
                'name' => 'admin',
                'email' => 'admin@findservices.test',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'email_verified_at' => now(),
            ]);
        }

        $customer = User::find(2);
        if (!$customer) {
            $customer = User::create([
                'id' => 2,
                'name' => 'user',
                'email' => 'user@findservices.test',
                'password' => Hash::make('password'),
                'role' => 'user',
                'email_verified_at' => now(),
            ]);
        }

        $service = Service::where('user_id', $provider->id)->first();
        if (!$service) {
            $category = Category::first() ?? Category::create([
                'name' => 'Jasa Benchmark',
                'slug' => 'jasa-benchmark',
                'icon_class' => 'fas fa-tools',
            ]);

            $title = 'Layanan Uji Realtime Benchmark';
            $service = Service::create([
                'user_id' => $provider->id,
                'category_id' => $category->id,
                'title' => $title,
                'slug' => Str::slug($title) . '-' . Str::random(5),
                'description' => 'Service khusus untuk pengujian performa realtime FindServices.',
                'price_min' => 50000,
                'price_max' => 100000,
                'location' => 'Bandung',
                'latitude' => -6.9175,
                'longitude' => 107.6191,
                'rating_avg' => 5.0,
                'status' => 'active',
            ]);
        }

        // Bersihkan data benchmark sebelumnya agar idempotent (selalu tepat 100 booking uji)
        Booking::withTrashed()
            ->where('notes', 'like', self::BENCHMARK_TAG . '%')
            ->forceDelete();

        $bookingsMeta = [];
        $baseDate = now()->addDays(1);
        $baseCreatedAt = now()->subMinutes(5);

        for ($i = 1; $i <= 100; $i++) {
            $ts = $baseCreatedAt->copy()->addSeconds($i);
            $booking = Booking::create([
                'service_id' => $service->id,
                'customer_id' => $customer->id,
                'provider_id' => $provider->id,
                'booking_date' => $baseDate->copy()->addDays($i % 25)->format('Y-m-d'),
                'booking_time' => sprintf('%02d:00:00', 8 + ($i % 10)),
                'initial_price' => 50000,
                'admin_fee' => 0,
                'final_price' => 50000,
                'location' => 'Lokasi Uji Realtime #' . $i,
                'latitude' => -6.9175,
                'longitude' => 107.6191,
                'status' => $i % 2 === 0 ? 'confirmed' : 'in_progress',
                'payment_method' => 'manual',
                'payment_status' => 'unpaid',
                'notes' => self::BENCHMARK_TAG . " Skenario uji #$i",
                'created_at' => $ts,
                'updated_at' => $ts,
            ]);

            $bookingsMeta[] = [
                'index' => $i,
                'id' => $booking->id,
                'hash_id' => $booking->hash_id,
                'status' => $booking->status,
            ];
        }

        $manifestPath = storage_path('app/realtime_benchmark_manifest.json');
        File::put($manifestPath, json_encode([
            'generated_at' => now()->toIso8601String(),
            'provider' => [
                'id' => $provider->id,
                'hash_id' => $provider->hash_id,
                'name' => $provider->name,
                'email' => $provider->email,
            ],
            'customer' => [
                'id' => $customer->id,
                'hash_id' => $customer->hash_id,
                'name' => $customer->name,
                'email' => $customer->email,
            ],
            'service_id' => $service->id,
            'total_bookings' => count($bookingsMeta),
            'bookings' => $bookingsMeta,
        ], JSON_PRETTY_PRINT));

        $this->command?->info('RealtimeBenchmarkSeeder selesai:');
        $this->command?->info(" - Provider ID {$provider->id} ({$provider->name}, hash: {$provider->hash_id}, email: {$provider->email})");
        $this->command?->info(" - Customer ID {$customer->id} ({$customer->name}, hash: {$customer->hash_id}, email: {$customer->email})");
        $this->command?->info(" - Total Booking Aktif dibuat: 100 (manifest: {$manifestPath})");
    }
}
