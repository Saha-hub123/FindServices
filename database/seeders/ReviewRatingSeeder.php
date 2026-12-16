<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Seeder idempotent untuk mengisi tabel bookings (completed) dan reviews (rating 1-5)
 * agar pengujian visual di halaman Marketplace, Dashboard, dan Detail Jasa berjalan penuh.
 *
 * - Layanan lokal yang belum punya total_reviews (total_reviews == 0) diberi variasi ulasan riil
 *   (termasuk kasus cold-start 1 ulasan bintang 5, layanan mapan 15-25 ulasan, dan rating 2-4 bintang)
 *   serta disinkronkan rating_avg, total_reviews, dan total_completed_orders-nya.
 * - Layanan dari ScrapedDataSeeder yang sudah memiliki total_reviews > 0 diisi hingga 8 sampel
 *   ulasan riil di tabel reviews agar tab Ulasan di website tampil penuh tanpa menimpa total historis.
 */
class ReviewRatingSeeder extends Seeder
{
    public const SEED_TAG = '[SEED_REVIEW]';

    /**
     * Komentar ulasan realistis per rentang bintang.
     *
     * @var array<int, list<string>>
     */
    private array $reviewTemplates = [
        5 => [
            'Pelayanan sangat memuaskan, teknisi datang tepat waktu dan hasil kerjanya rapi sekali.',
            'Sangat profesional dan komunikatif! Masalah langsung beres dalam satu kali kunjungan.',
            'Harga sesuai kesepakatan awal tanpa biaya tersembunyi. Sangat direkomendasikan!',
            'Pengerjaan cepat, bersih, dan ramah. Pasti pakai jasa ini lagi kalau butuh.',
            'Kualitas kerja luar biasa, detail diperhatikan dengan baik dan garansi jelas.',
        ],
        4 => [
            'Hasil pengerjaan bagus dan rapi, hanya sedikit terlambat karena macet di jalan.',
            'Cukup memuaskan, respon cepat dan ramah saat konsultasi sebelum pengerjaan.',
            'Kualitas oke sesuai harga, pengerjaan selesai tepat estimasi waktu.',
            'Bagus dan dapat diandalkan, komunikasi lewat chat juga lancar.',
        ],
        3 => [
            'Pengerjaan standar dan berfungsi normal, masih ada sedikit bagian yang perlu dirapikan.',
            'Cukup baik, tetapi jadwal kedatangan mundur dari jam yang dijanjikan.',
            'Hasil lumayan, namun komunikasi bisa ditingkatkan lagi.',
        ],
        2 => [
            'Kurang sesuai ekspektasi, pengerjaan terasa terburu-buru dan perlu perbaikan ulang.',
            'Respon lambat dan hasil kurang rapi dibanding deskripsi layanan.',
        ],
        1 => [
            'Tidak direkomendasikan, pengerjaan tidak tuntas dan sulit dihubungi setelahnya.',
        ],
    ];

    /**
     * Balasan contoh dari penyedia jasa.
     *
     * @var list<string>
     */
    private array $providerReplies = [
        'Terima kasih banyak atas ulasan dan kepercayaannya! Senang bisa membantu Anda.',
        'Terima kasih Kak, jangan ragu menghubungi kami kembali jika membutuhkan bantuan lanjutan.',
        'Apresiasi sebesar-besarnya atas masukan yang diberikan. Akan terus kami tingkatkan pelayanannya.',
    ];

    public function run(): void
    {
        mt_srand(20261216);

        $reviewerIds = $this->ensureReviewersExist();
        $now = Carbon::now();

        // Bersihkan booking & review hasil seeder sebelumnya agar idempotent (FK cascade ikut membersihkan reviews)
        $seededBookingIds = DB::table('bookings')
            ->where('notes', 'like', self::SEED_TAG . '%')
            ->pluck('id');

        if ($seededBookingIds->isNotEmpty()) {
            DB::table('reviews')->whereIn('booking_id', $seededBookingIds)->delete();
            DB::table('bookings')->whereIn('id', $seededBookingIds)->delete();
        }

        // Ambil semua jasa aktif (serta jasa inactive yg sudah terdata kecuali sample trash)
        $services = Service::query()
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->get();

        $totalBookingsInserted = 0;
        $totalReviewsInserted = 0;

        foreach ($services as $idx => $service) {
            // Bedakan: layanan yang sudah punya total_reviews historis (ScrapedDataSeeder) vs layanan lokal
            $isScrapedHistorical = (int) $service->total_reviews > 0
                && DB::table('reviews')->where('service_id', $service->id)->whereNull('deleted_at')->count() === 0;

            if ($isScrapedHistorical) {
                $sampleTarget = min((int) $service->total_reviews, 8);
                [$bCount, $rCount] = $this->seedSamplesForScrapedService(
                    $service,
                    $sampleTarget,
                    $reviewerIds,
                    $now
                );
                $totalBookingsInserted += $bCount;
                $totalReviewsInserted += $rCount;
                continue;
            }

            // Lewati layanan yang sudah punya ulasan asli non-seeder kecuali belum punya total_reviews
            $existingRealReviews = DB::table('reviews')
                ->where('service_id', $service->id)
                ->whereNull('deleted_at')
                ->get();

            if ($existingRealReviews->isNotEmpty() && (int) $service->total_reviews > 0) {
                continue;
            }

            // Tentukan profil realistis beragam untuk layanan lokal agar pengujian Bayesian & SAW terlihat nyata di UI:
            // - Beberapa layanan: Cold-start (1 ulasan bintang 5)
            // - Beberapa layanan: Mapan berkualitas tinggi (15-24 ulasan, avg ~4.7-4.95)
            // - Beberapa layanan: Kualitas menengah/rendah (4-10 ulasan, avg ~2.8-3.9)
            // - Sebagian kecil: Tetap 0 ulasan (baru dibuat)
            $profile = $this->pickLocalReviewProfile($service, $idx);
            if ($profile['count'] === 0) {
                continue;
            }

            [$bCount, $rCount] = $this->seedReviewsAndSyncLocalService(
                $service,
                $profile['ratings'],
                $profile['extra_orders'],
                $reviewerIds,
                $now
            );
            $totalBookingsInserted += $bCount;
            $totalReviewsInserted += $rCount;
        }

        $this->command?->info('ReviewRatingSeeder selesai:');
        $this->command?->info(" - Total booking completed ditambahkan: {$totalBookingsInserted}");
        $this->command?->info(" - Total review (rating 1-5) ditambahkan: {$totalReviewsInserted}");
    }

    /**
     * Memastikan tersedia pool akun customer reviewer (bukan pemilik jasa tunggal).
     *
     * @return list<int>
     */
    private function ensureReviewersExist(): array
    {
        $names = [
            'Rizky Pratama', 'Siti Aisyah', 'Budi Santoso', 'Dewi Lestari',
            'Agus Setiawan', 'Putri Rahayu', 'Hendra Wijaya', 'Nadia Kusuma',
            'Fajar Nugroho', 'Rina Marlina', 'Dimas Saputra', 'Tania Permata',
            'Andika Mahendra', 'Laila Ramadhani', 'Yoga Prasetyo',
        ];

        $defaultPassword = Hash::make('password123');
        $ids = [];

        foreach ($names as $idx => $name) {
            $email = sprintf('reviewer%02d@findservices.local', $idx + 1);
            $user = User::query()->where('email', $email)->first();

            if (!$user) {
                $user = User::create([
                    'name' => $name,
                    'email' => $email,
                    'password' => $defaultPassword,
                    'role' => 'user',
                    'address' => 'Bandung, Jawa Barat',
                    'avatar' => 'https://ui-avatars.com/api/?name=' . urlencode($name) . '&background=random',
                    'email_verified_at' => now(),
                ]);
            }

            $ids[] = (int) $user->id;
        }

        return $ids;
    }

    /**
     * Menghasilkan daftar rating bintang untuk layanan lokal agar beragam (cold-start vs mapan vs rendah).
     *
     * @return array{count: int, ratings: list<int>, extra_orders: int}
     */
    private function pickLocalReviewProfile(Service $service, int $idx): array
    {
        if (str_contains(mb_strtolower($service->title), 'contoh untuk dihapus') || $service->status !== 'active') {
            return ['count' => 0, 'ratings' => [], 'extra_orders' => 0];
        }

        $mod = $idx % 6;

        // 0: Jasa mapan berkualitas tinggi (18-24 ulasan, avg ~4.85)
        if ($mod === 0) {
            $ratings = [5, 5, 5, 5, 5, 5, 5, 4, 5, 5, 5, 5, 4, 5, 5, 5, 4, 5, 5, 5];
            return ['count' => count($ratings), 'ratings' => $ratings, 'extra_orders' => 18];
        }

        // 1: Kasus Cold-Start (1 ulasan bintang 5) -> bahan uji Bayesian di UI
        if ($mod === 1) {
            return ['count' => 1, 'ratings' => [5], 'extra_orders' => 1];
        }

        // 2: Layanan cukup laris dengan rating bagus (10-14 ulasan, avg ~4.6)
        if ($mod === 2) {
            $ratings = [5, 4, 5, 5, 4, 5, 4, 5, 5, 4, 5, 4];
            return ['count' => count($ratings), 'ratings' => $ratings, 'extra_orders' => 10];
        }

        // 3: Layanan rating menengah ke bawah (6 ulasan, avg ~3.3) -> bahan uji filter >= 4 bintang
        if ($mod === 3) {
            $ratings = [3, 4, 3, 2, 4, 4];
            return ['count' => count($ratings), 'ratings' => $ratings, 'extra_orders' => 3];
        }

        // 4: Layanan solid berpengalaman (15 ulasan, avg ~4.8)
        if ($mod === 4) {
            $ratings = [5, 5, 4, 5, 5, 5, 5, 4, 5, 5, 5, 4, 5, 5, 5];
            return ['count' => count($ratings), 'ratings' => $ratings, 'extra_orders' => 14];
        }

        // 5: Layanan baru 2 ulasan atau belum punya ulasan (uji cold-start & baru rilis)
        if ($idx % 12 === 5) {
            return ['count' => 2, 'ratings' => [5, 4], 'extra_orders' => 2];
        }

        return ['count' => 0, 'ratings' => [], 'extra_orders' => 0];
    }

    /**
     * Mengisi booking + review riil untuk layanan lokal lalu memperbarui metrik agregatnya.
     *
     * @param  list<int>  $ratings
     * @param  list<int>  $reviewerIds
     * @return array{0: int, 1: int}
     */
    private function seedReviewsAndSyncLocalService(
        Service $service,
        array $ratings,
        int $extraOrders,
        array $reviewerIds,
        Carbon $now
    ): array {
        $pool = array_values(array_filter($reviewerIds, fn ($id) => $id !== (int) $service->user_id));
        $poolCount = count($pool);
        $bookingsCount = 0;
        $reviewsCount = 0;

        foreach ($ratings as $i => $star) {
            $customerId = $pool[$i % $poolCount];
            $ts = $now->copy()->subDays(mt_rand(2, 90))->subMinutes(mt_rand(1, 600));

            $bookingId = DB::table('bookings')->insertGetId([
                'service_id' => $service->id,
                'customer_id' => $customerId,
                'provider_id' => $service->user_id,
                'booking_date' => $ts->format('Y-m-d'),
                'booking_time' => sprintf('%02d:00:00', 9 + ($i % 8)),
                'location' => $service->location ?? 'Bandung',
                'latitude' => $service->latitude ?? -6.9175,
                'longitude' => $service->longitude ?? 107.6191,
                'notes' => self::SEED_TAG . " Order ulasan #{$i} untuk jasa #{$service->id}",
                'initial_price' => $service->price_min,
                'admin_fee' => 2000,
                'final_price' => $service->price_min,
                'payment_method' => 'gateway',
                'status' => 'completed',
                'payment_status' => 'paid',
                'created_at' => $ts,
                'updated_at' => $ts,
            ]);
            $bookingsCount++;

            $hasReply = ($i % 3 === 0);
            $replyText = $hasReply ? $this->providerReplies[$i % count($this->providerReplies)] : null;
            $comments = $this->reviewTemplates[$star] ?? $this->reviewTemplates[5];

            DB::table('reviews')->insert([
                'booking_id' => $bookingId,
                'service_id' => $service->id,
                'user_id' => $customerId,
                'rating' => $star,
                'review' => $comments[$i % count($comments)],
                'images' => null,
                'provider_reply' => $replyText,
                'provider_replied_at' => $hasReply ? $ts->copy()->addHours(3) : null,
                'created_at' => $ts->copy()->addHours(1),
                'updated_at' => $ts->copy()->addHours(1),
            ]);
            $reviewsCount++;
        }

        // Tambah pesanan completed tanpa ulasan untuk merefleksikan konversi nyata
        for ($e = 0; $e < $extraOrders; $e++) {
            $customerId = $pool[($reviewsCount + $e) % $poolCount];
            $ts = $now->copy()->subDays(mt_rand(1, 60));
            DB::table('bookings')->insert([
                'service_id' => $service->id,
                'customer_id' => $customerId,
                'provider_id' => $service->user_id,
                'booking_date' => $ts->format('Y-m-d'),
                'booking_time' => '10:00:00',
                'location' => $service->location ?? 'Bandung',
                'latitude' => $service->latitude ?? -6.9175,
                'longitude' => $service->longitude ?? 107.6191,
                'notes' => self::SEED_TAG . " Extra completed order #{$e} jasa #{$service->id}",
                'initial_price' => $service->price_min,
                'admin_fee' => 2000,
                'final_price' => $service->price_min,
                'payment_method' => 'manual',
                'status' => 'completed',
                'payment_status' => 'paid',
                'created_at' => $ts,
                'updated_at' => $ts,
            ]);
            $bookingsCount++;
        }

        // Hitung ulang agregat asli dari tabel reviews & bookings (tanpa memicu observer ulang-alik)
        $avg = (float) (DB::table('reviews')
            ->where('service_id', $service->id)
            ->whereNull('deleted_at')
            ->avg('rating') ?? 0);
        $revTotal = (int) DB::table('reviews')
            ->where('service_id', $service->id)
            ->whereNull('deleted_at')
            ->count();
        $completedTotal = (int) DB::table('bookings')
            ->where('service_id', $service->id)
            ->where('status', 'completed')
            ->whereNull('deleted_at')
            ->count();

        DB::table('services')->where('id', $service->id)->update([
            'rating_avg' => round($avg, 2),
            'total_reviews' => $revTotal,
            'total_completed_orders' => $completedTotal,
        ]);

        return [$bookingsCount, $reviewsCount];
    }

    /**
     * Mengisi sampel ulasan di tabel reviews untuk jasa hasil ScrapedDataSeeder
     * tanpa menimpa total_reviews / rating_avg historis yang sudah ada.
     *
     * @param  list<int>  $reviewerIds
     * @return array{0: int, 1: int}
     */
    private function seedSamplesForScrapedService(
        Service $service,
        int $sampleCount,
        array $reviewerIds,
        Carbon $now
    ): array {
        $pool = array_values(array_filter($reviewerIds, fn ($id) => $id !== (int) $service->user_id));
        $poolCount = count($pool);
        $targetAvg = (float) $service->rating_avg;

        $bookingsCount = 0;
        $reviewsCount = 0;

        for ($i = 0; $i < $sampleCount; $i++) {
            $customerId = $pool[$i % $poolCount];
            $ts = $now->copy()->subDays(mt_rand(3, 120))->subMinutes(mt_rand(1, 500));

            // Cocokkan proporsi bintang 4 vs 5 terhadap rating_avg historis (umumnya 4.6 - 5.0)
            $star = ($targetAvg >= 4.95 || $i % 5 !== 0) ? 5 : 4;
            if ($targetAvg < 4.75 && $i % 3 === 0) {
                $star = 4;
            }

            $bookingId = DB::table('bookings')->insertGetId([
                'service_id' => $service->id,
                'customer_id' => $customerId,
                'provider_id' => $service->user_id,
                'booking_date' => $ts->format('Y-m-d'),
                'booking_time' => sprintf('%02d:00:00', 9 + ($i % 8)),
                'location' => $service->location ?? 'Jakarta',
                'latitude' => $service->latitude ?? -6.2000,
                'longitude' => $service->longitude ?? 106.8166,
                'notes' => self::SEED_TAG . " Sampel historis #{$i} jasa #{$service->id}",
                'initial_price' => $service->price_min,
                'admin_fee' => 2000,
                'final_price' => $service->price_min,
                'payment_method' => 'gateway',
                'status' => 'completed',
                'payment_status' => 'paid',
                'created_at' => $ts,
                'updated_at' => $ts,
            ]);
            $bookingsCount++;

            $hasReply = ($i % 3 === 1);
            $comments = $this->reviewTemplates[$star] ?? $this->reviewTemplates[5];

            DB::table('reviews')->insert([
                'booking_id' => $bookingId,
                'service_id' => $service->id,
                'user_id' => $customerId,
                'rating' => $star,
                'review' => $comments[$i % count($comments)],
                'images' => null,
                'provider_reply' => $hasReply ? $this->providerReplies[$i % count($this->providerReplies)] : null,
                'provider_replied_at' => $hasReply ? $ts->copy()->addHours(4) : null,
                'created_at' => $ts->copy()->addHours(2),
                'updated_at' => $ts->copy()->addHours(2),
            ]);
            $reviewsCount++;
        }

        return [$bookingsCount, $reviewsCount];
    }
}
