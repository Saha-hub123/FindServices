<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\Category;
use App\Services\ServiceRankingService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request, ServiceRankingService $rankingService)
    {
        // 1. FILTER LOGIC (Bayesian Rating & Completed Orders Ranking)
        $filter = $request->input('filter', 'latest'); // Default 'latest'

        $servicesQuery = Service::with(['user', 'category', 'galleries'])
            ->withCount('reviews')
            ->where('status', 'active');

        $rankingService->applyDashboardRanking($servicesQuery, $filter);

        $services = $servicesQuery->paginate(10)->withQueryString(); // withQueryString agar pagination tidak mereset filter

        // [LOGIKA TAMBAHAN]
        // Jika request datang dari tombol "Load More" (Axios), kirim JSON saja
        if ($request->wantsJson()) {
            return response()->json($services);
        }

        // 2. DATA PENDUKUNG
        $categories = Category::all();
        $trendingCategories = Category::withCount(['services' => function ($query) {
            // Hanya hitung jasa yang statusnya 'active'
            $query->where('status', 'active');
        }])
        ->orderBy('services_count', 'desc')
        ->take(5)
        ->get();

        // Jasa Populer (Sidebar Kanan — Bayesian Rating + Popularitas Completed Orders)
        $popularServices = $rankingService->getPopularServices(4);

        // 3. TOP PROVIDERS (Sidebar Kanan — Deterministik via Agregat Bayesian + Completed Orders)
        $topProviders = $rankingService->getTopProviders(3);

        return Inertia::render('Dashboard', [
            'services' => $services,
            'categories' => $categories,
            'trendingCategories' => $trendingCategories,
            'popularServices' => $popularServices,
            'topProviders' => $topProviders,
            'filters' => $request->only(['filter']), // Kirim status filter ke frontend
            'is_guest' => !auth()->check()
        ]);
    }

    public function show($event)
    {
        return Inertia::render('Event/Show', [
            'event' => $event->only(
                'id',
                'title',
                'start_date',
                'description',
            ),
        ]);
    }
}