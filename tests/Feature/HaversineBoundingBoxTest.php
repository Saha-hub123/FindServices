<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use App\Services\ServiceRankingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HaversineBoundingBoxTest extends TestCase
{
    use RefreshDatabase;

    public function test_bounding_box_prunes_far_and_false_drop_corners_correctly(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();

        // Titik pusat pengguna: Bandung (-6.9175, 107.6191), radius uji = 10 km
        $userLat = -6.9175;
        $userLng = 107.6191;

        // 1. Titik identik (0.0 km -> harus lolos & aman dari NaN/NULL)
        Service::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Jasa Titik Sama',
            'latitude' => $userLat,
            'longitude' => $userLng,
            'status' => 'active',
        ]);

        // 2. Titik dekat dalam lingkaran (~3.3 km utara) -> Candidate Hit
        Service::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Jasa Dekat 3km',
            'latitude' => -6.8875,
            'longitude' => 107.6191,
            'status' => 'active',
        ]);

        // 3. Sudut Bounding Box (False Drop: masih di dalam kotak 10 km, tapi diagonal ~12.7 km > 10 km)
        // dLat = +0.08 deg (~8.9 km), dLng = +0.082 deg (~9.05 km) -> d ≈ 12.69 km
        Service::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Jasa Sudut Kotak False Drop',
            'latitude' => $userLat + 0.080,
            'longitude' => $userLng + 0.082,
            'status' => 'active',
        ]);

        // 4. Titik jauh di luar kotak (Jakarta, ~118 km)
        Service::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'title' => 'Jasa Jauh Jakarta',
            'latitude' => -6.2000,
            'longitude' => 106.8166,
            'status' => 'active',
        ]);

        $json = $this->getJson(route('marketplace.index', [
            'latitude' => $userLat,
            'longitude' => $userLng,
            'radius' => 10,
            'sort' => 'nearest',
        ]))->json();

        $titlesAndDist = array_map(fn ($r) => $r['title'] . ':' . ($r['distance'] ?? 'null'), $json['data']);
        $this->assertCount(2, $json['data'], implode(' | ', $titlesAndDist));

        // Pastikan hanya 2 titik di dalam radius lingkaran 10 km yang lolos refine (False Drop 12.69 km terbuang)
        $response = $this->get(route('marketplace.index', [
            'latitude' => $userLat,
            'longitude' => $userLng,
            'radius' => 10,
            'sort' => 'nearest',
        ]));

        $response->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->has('services.data', 2)
                ->where('services.data.0.title', 'Jasa Titik Sama')
                ->where('services.data.1.title', 'Jasa Dekat 3km')
            );

        $this->assertEqualsWithDelta(0.0, (float) $json['data'][0]['distance'], 0.001);
        $this->assertGreaterThan(2.5, (float) $json['data'][1]['distance']);
        $this->assertLessThan(4.0, (float) $json['data'][1]['distance']);
    }

    public function test_haversine_formula_matches_jovanovic_geodesic_benchmark_examples(): void
    {
        // Uji Contoh 1 Jovanovic dkk. (2015) p. 626: Slavija <-> 261 Kumodraska
        // Evaluasi SQL/Haversine dengan R = 6371 km cocok presisi dengan tabel jurnal (5359.086 m)
        $lat1 = deg2rad(44.8025144);
        $lng1 = deg2rad(20.46637058);
        $lat2 = deg2rad(44.75934854);
        $lng2 = deg2rad(20.49657059);

        $a = sin(($lat2 - $lat1) / 2) ** 2 + cos($lat1) * cos($lat2) * (sin(($lng2 - $lng1) / 2) ** 2);
        $distMeters6371 = 2.0 * 6371000.0 * asin(sqrt($a));

        $this->assertEqualsWithDelta(5359.086, $distMeters6371, 0.1);

        // Pastikan ServiceRankingService menggunakan radius rata-rata bumi 6371 km dan rumus asin(sqrt(...))
        $service = new ServiceRankingService();
        $sql = $service->haversineSqlExpression();
        $this->assertStringContainsString('asin(sqrt(', $sql);
        $this->assertStringContainsString('6371', $sql);
        $this->assertCount(9, $service->haversineBindings(-6.9175, 107.6191));
    }
}
