<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SearchController extends Controller
{
    public function index(Request $request)
    {
        $query = trim((string) $request->input('q', ''));

        // Jika tidak ada query, kembalikan array kosong
        if ($query === '') {
            return Inertia::render('Search/Index', [
                'services' => [],
                'users' => [],
                'query' => ''
            ]);
        }

        // 1. Cari Jasa (Hanya yang Active) menggunakan Full-Text Search & urutkan berdasarkan skor relevansi
        $services = Service::query()
            ->where('status', 'active')
            ->fullTextSearch($query)
            ->with(['user', 'category', 'galleries'])
            ->withCount('reviews')
            ->orderByDesc('relevance_score')
            ->latest()
            ->paginate(12, ['*'], 'services_page') // <--- Named Pagination
            ->withQueryString();

        // 2. Cari User (Provider) — jangan cari atau ekspos kolom email demi privasi
        $users = User::query()
            ->select(['id', 'name', 'avatar', 'working_hours'])
            ->where('name', 'like', "%{$query}%")
            ->withCount('services')
            ->orderByDesc('services_count')
            ->paginate(12, ['*'], 'users_page')
            ->withQueryString();

        // [LOGIKA LOAD MORE]
        // Jika request JSON (dari Axios), kirim data array
        if ($request->wantsJson()) {
            return response()->json([
                'services' => $services,
                'users' => $users
            ]);
        }

        return Inertia::render('Search/Index', [
            'services' => $services,
            'users' => $users,
            'query' => $query
        ]);
    }
}