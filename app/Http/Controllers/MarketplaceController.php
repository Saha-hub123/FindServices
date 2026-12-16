<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\Category;
use App\Services\ServiceRankingService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class MarketplaceController extends Controller
{
    public function index(Request $request, ServiceRankingService $rankingService)
    {
        // 1. Inisialisasi Query (hindari withAvg mubazir & gunakan rating_avg terindeks)
        $query = Service::query()
            ->select('services.*')
            ->with(['user', 'category', 'galleries'])
            ->where('services.status', 'active');

        // A. Filter Pencarian (MySQL Full-Text Search + Relevance Score dari fts_algorithm)
        $searchTerm = trim((string) $request->search);
        $hasSearch = $searchTerm !== '';
        if ($hasSearch) {
            $query->fullTextSearch($searchTerm);
        }

        // B. Filter Kategori
        if ($request->category) {
            $query->whereHas('category', function ($q) use ($request) {
                $q->where('slug', $request->category);
            });
        }

        // C. Filter Harga & Rating
        if ($request->price_min) {
            $query->where('services.price_min', '>=', $request->price_min);
        }
        if ($request->price_max) {
            $query->where('services.price_min', '<=', $request->price_max);
        }
        if ($request->rating_avg) {
            $query->where('services.rating_avg', '>=', (float) $request->rating_avg);
        }

        // D. Filter Lokasi 2 Tahap (Bounding Box Pre-Filter -> Haversine)
        $hasLocation = $request->filled('latitude') && $request->filled('longitude');
        $latitude = $hasLocation ? (float) $request->latitude : null;
        $longitude = $hasLocation ? (float) $request->longitude : null;
        $radius = (float) ($request->radius ?: ServiceRankingService::DEFAULT_RADIUS_KM);

        if ($hasLocation) {
            $rankingService->applySpatialFilter($query, $latitude, $longitude, $radius);
        }

        // E. Multi-Criteria Weighted Ranking (SAW + Bayesian Rating) & Sort Option
        $allowedSorts = ['recommended', 'nearest', 'rating', 'popular', 'price_asc', 'latest'];
        $sort = in_array($request->input('sort'), $allowedSorts, true)
            ? (string) $request->input('sort')
            : 'recommended';

        $rankingService->applyMarketplaceRanking($query, [
            'has_search' => $hasSearch,
            'search_term' => $searchTerm,
            'has_location' => $hasLocation,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'radius' => $radius,
            'sort' => $sort,
        ]);

        // Eksekusi Query Paginasi
        $services = $query->withCount('reviews')
            ->paginate(12)
            ->withQueryString();

        // Jika request dari Axios (Load More), kirim JSON raw datanya
        if ($request->wantsJson()) {
            return response()->json($services);
        }

        $categories = Category::all();

        return Inertia::render('Marketplace/Index', [
            'services' => $services,
            'categories' => $categories,
            'filters' => array_merge(
                $request->only([
                    'search',
                    'category',
                    'price_min',
                    'price_max',
                    'rating_avg',
                    'latitude',
                    'longitude',
                    'radius',
                    'location_name',
                ]),
                ['sort' => $sort]
            ),
        ]);
    }
}