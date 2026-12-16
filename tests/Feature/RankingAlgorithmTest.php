<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use App\Services\ServiceRankingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RankingAlgorithmTest extends TestCase
{
    use RefreshDatabase;

    public function test_saw_adaptive_weights_always_sum_to_one(): void
    {
        $service = new ServiceRankingService();

        foreach ([
            [true, true],
            [true, false],
            [false, true],
            [false, false],
        ] as [$hasSearch, $hasLocation]) {
            $weights = $service->resolveWeights($hasSearch, $hasLocation);
            $this->assertEqualsWithDelta(1.0, array_sum($weights), 1e-9);
        }
    }

    public function test_bayesian_weighted_rating_mitigates_cold_start_single_five_star_bias(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();

        // Jasa baru: 1 ulasan bintang 5.0 (cold-start)
        Service::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Jasa Baru Satu Ulasan',
            'rating_avg' => 5.0,
            'total_reviews' => 1,
            'total_completed_orders' => 1,
            'status' => 'active',
        ]);

        // Jasa mapan: 50 ulasan bintang 4.85
        Service::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Jasa Mapan Lima Puluh Ulasan',
            'rating_avg' => 4.85,
            'total_reviews' => 50,
            'total_completed_orders' => 60,
            'status' => 'active',
        ]);

        // Prior global C = (5.0 + 4.85) / 2 = 4.925, m = 5
        // Jasa Baru: (1*5.0 + 5*4.925)/6 = 4.9375
        // Wait: jika ada item bintang 3.5 (10 ulasan) maka C = 4.45 -> 1*5.0 lebih rendah dari 50*4.85:
        Service::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Jasa Standar Pasar',
            'rating_avg' => 3.5,
            'total_reviews' => 10,
            'total_completed_orders' => 12,
            'status' => 'active',
        ]);

        // Uji sort=rating (Bayesian m=5, C=4.45):
        // Mapan: (50*4.85 + 5*4.45)/55 = 4.8136 > Baru: (1*5.0 + 5*4.45)/6 = 4.5417
        $response = $this->get(route('marketplace.index', ['sort' => 'rating']));

        $response->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->where('services.data.0.title', 'Jasa Mapan Lima Puluh Ulasan')
                ->where('services.data.1.title', 'Jasa Baru Satu Ulasan')
            );
    }

    public function test_marketplace_saw_multi_criteria_combines_text_rating_and_popularity(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();

        // Kueri: "Kulkas"
        // Kandidat A: "Kulkas" hanya di deskripsi (relevance=1.0), rating 3.2 (20 reviews), 2 orders
        Service::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Teknisi Umum Elektronik',
            'description' => 'Menerima perbaikan kulkas rumahan.',
            'rating_avg' => 3.2,
            'total_reviews' => 20,
            'total_completed_orders' => 2,
            'status' => 'active',
        ]);

        // Kandidat B: "Kulkas" di judul (relevance=2.0), rating 4.9 (40 reviews), 80 orders
        Service::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Spesialis Servis Kulkas Profesional',
            'description' => 'Ahli perbaikan kulkas dua pintu dan inverter.',
            'rating_avg' => 4.9,
            'total_reviews' => 40,
            'total_completed_orders' => 80,
            'status' => 'active',
        ]);

        $response = $this->get(route('marketplace.index', [
            'search' => 'Kulkas',
            'sort' => 'recommended',
        ]));

        $response->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->has('services.data', 2)
                ->where('services.data.0.title', 'Spesialis Servis Kulkas Profesional')
                ->where('filters.sort', 'recommended')
            );
    }

    public function test_marketplace_sort_options_popular_and_price_asc(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();

        Service::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Jasa Murah Baru',
            'price_min' => 25000,
            'price_max' => 50000,
            'total_completed_orders' => 2,
            'status' => 'active',
        ]);

        Service::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Jasa Mahal Populer',
            'price_min' => 250000,
            'price_max' => 500000,
            'total_completed_orders' => 120,
            'status' => 'active',
        ]);

        $this->get(route('marketplace.index', ['sort' => 'popular']))
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page->where('services.data.0.title', 'Jasa Mahal Populer'));

        $this->get(route('marketplace.index', ['sort' => 'price_asc']))
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page->where('services.data.0.title', 'Jasa Murah Baru'));
    }

    public function test_dashboard_popular_uses_completed_orders_and_top_providers_is_deterministic(): void
    {
        $category = Category::factory()->create();
        $topProvider = User::factory()->create(['name' => 'Provider Juara']);
        $weakProvider = User::factory()->create(['name' => 'Provider Biasa']);
        $customer = User::factory()->create();

        $popularService = Service::factory()->create([
            'user_id' => $topProvider->id,
            'category_id' => $category->id,
            'title' => 'Jasa Terlaris Nyata',
            'rating_avg' => 4.9,
            'total_reviews' => 45,
            'total_completed_orders' => 90,
            'status' => 'active',
        ]);

        $cancelledHeavyService = Service::factory()->create([
            'user_id' => $weakProvider->id,
            'category_id' => $category->id,
            'title' => 'Jasa Banyak Batal',
            'rating_avg' => 3.5,
            'total_reviews' => 10,
            'total_completed_orders' => 1,
            'status' => 'active',
        ]);

        // Buat 5 booking cancelled pada weakService (seharusnya tidak mengalahkan popularService)
        Booking::factory()->count(5)->create([
            'service_id' => $cancelledHeavyService->id,
            'provider_id' => $weakProvider->id,
            'customer_id' => $customer->id,
            'status' => 'cancelled',
        ]);

        $response = $this->get(route('dashboard', ['filter' => 'popular']));

        $response->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->where('services.data.0.title', $popularService->title)
                ->where('popularServices.0.title', $popularService->title)
                ->where('topProviders.0.name', 'Provider Juara')
            );
    }

    public function test_search_controller_does_not_expose_or_match_user_emails(): void
    {
        User::factory()->create([
            'name' => 'Andi Teknisi',
            'email' => 'rahasia-andi@example.com',
        ]);

        // Pencarian dengan potongan email tidak boleh membocorkan akun user
        $byEmail = $this->get(route('search.index', ['q' => 'rahasia-andi']));
        $byEmail->assertStatus(200)
            ->assertInertia(fn ($page) => $page->has('users.data', 0));

        // Pencarian berdasarkan nama tidak boleh menyertakan field email di props
        $byName = $this->get(route('search.index', ['q' => 'Andi']));
        $byName->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->has('users.data', 1)
                ->where('users.data.0.name', 'Andi Teknisi')
                ->missing('users.data.0.email')
            );
    }

    public function test_bounding_box_computation_returns_symmetric_coordinate_window(): void
    {
        $service = new ServiceRankingService();
        $box = $service->computeBoundingBox(-6.9175, 107.6191, 10.0);

        $this->assertLessThan(-6.9175, $box['min_lat']);
        $this->assertGreaterThan(-6.9175, $box['max_lat']);
        $this->assertLessThan(107.6191, $box['min_lng']);
        $this->assertGreaterThan(107.6191, $box['max_lng']);
        $this->assertEqualsWithDelta(-6.9175 - $box['min_lat'], $box['max_lat'] - (-6.9175), 1e-6);
    }
}
