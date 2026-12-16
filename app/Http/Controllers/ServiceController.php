<?php

namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB; 
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str; // Jangan lupa import
use Intervention\Image\Laravel\Facades\Image;

class ServiceController extends Controller
{
    public function show(Service $service)
    {
        // Load relasi:
        // 1. user: Pemilik jasa (untuk profil provider & tombol chat)
        // 2. category: Untuk badge kategori
        // 3. galleries: Untuk slider gambar
        // 4. reviews.user: Untuk list review beserta nama pengulasnya
        // 5. bookings: Kita hitung jumlahnya (completed only agar valid)
        
        $service->load([
            'user', 
            'category', 
            'galleries', 
            'reviews.user',
            'reviews.booking'
        ]);

        // Hitung statistik tambahan
        $service->bookings_count = $service->bookings()->where('status', 'completed')->count();

        return Inertia::render('Service/Show', [
            'service' => $service,
            'auth_user_id' => Auth::id() // Untuk menyembunyikan tombol chat jika lihat jasa sendiri
        ]);
    }

    
    public function create()
    {
        // Kita butuh kategori untuk dropdown
        $categories = \App\Models\Category::all();
        return Inertia::render('Service/Create', [
            'categories' => $categories
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'description' => 'required|string',
            'tags' => 'nullable|string|max:1000',
            'price_min' => 'required|numeric|min:0',
            'price_max' => 'required|numeric|gte:price_min', // Max tidak boleh lebih kecil dari Min
            'location' => 'required|string', // Alamat teks
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'coverage_radius_km' => 'nullable|integer|min:1|max:500',
            'estimated_duration' => 'nullable|integer|min:1|max:10000',
            'images' => 'required|array|min:1', // Wajib minimal 1 foto
            'images.*' => 'image|mimes:jpeg,png,jpg,webp|max:10240'
        ]);

        DB::transaction(function () use ($request, $validated) {
            // Buat Slug Unik
            // Tips: Tambahkan timestamp atau random string agar tidak bentrok jika judul sama
            $slug = Str::slug($validated['title']) . '-' . Str::random(5);
            // 1. Simpan Data Service
            $service = Auth::user()->services()->create([
                'title' => $validated['title'],
                'slug' => $slug,
                'category_id' => $validated['category_id'],
                'description' => $validated['description'],
                'tags' => $this->normalizeTags($validated['tags'] ?? null),
                'price_min' => $validated['price_min'],
                'price_max' => $validated['price_max'],
                'location' => $validated['location'],
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
                'coverage_radius_km' => (int) ($validated['coverage_radius_km'] ?? 15),
                'estimated_duration' => !empty($validated['estimated_duration'])
                    ? ((int) $validated['estimated_duration']) . ' jam'
                    : null,
                'status' => 'active', // Langsung aktif atau pending terserah Anda
            ]);

            // 2. Simpan Gambar ke Storage & Database
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $image) {
                    
                    // A. Generate Nama File Unik
                    $filename = 'services/' . Str::random(40) . '.webp';

                    // B. Proses Kompresi
                    // Resize lebar max 1000px, tinggi menyesuaikan (aspect ratio aman)
                    $manager = Image::read($image);
                    $encoded = $manager->scaleDown(width: 1000)
                                    ->toWebp(quality: 80);

                    // C. Simpan File
                    Storage::disk('public')->put($filename, (string) $encoded);

                    // D. Simpan ke Database
                    $service->galleries()->create(['image' => $filename]);
                }
            }
        });

        return redirect()->route('profile.index')->with('message', 'Jasa berhasil diterbitkan!');
    }

    public function edit(Service $service)
    {
        // Pastikan yang edit adalah pemiliknya
        if ($service->user_id !== Auth::id()) {
            abort(403);
        }

        // Load relasi galeri agar bisa ditampilkan/dihapus
        $service->load('galleries');
        
        $categories = \App\Models\Category::all();

        return Inertia::render('Service/Edit', [
            'service' => $service,
            'categories' => $categories
        ]);
    }

    // Method Update Data
    public function update(Request $request, Service $service)
    {
        if ($service->user_id !== Auth::id()) abort(403);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'description' => 'required|string',
            'tags' => 'nullable|string|max:1000',
            'price_min' => 'required|numeric|min:0',
            'price_max' => 'required|numeric|gte:price_min',
            'location' => 'required|string',
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'coverage_radius_km' => 'nullable|integer|min:1|max:500',
            'estimated_duration' => 'nullable|integer|min:1|max:10000',
            // Gambar baru opsional saat edit
            'new_images.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:10240',
            // Array ID gambar lama yang ingin dihapus
            'deleted_gallery_ids' => 'nullable|array' 
        ]);

        DB::transaction(function () use ($request, $service, $validated) {
            // 1. Update Data Text
            // Cek apakah judul berubah? Jika ya, update slug juga
            $slug = $service->slug;
            if ($request->title !== $service->title) {
                $slug = Str::slug($request->title) . '-' . Str::random(5);
            }
            $service->update([
                'title' => $validated['title'],
                'slug' => $slug,
                'category_id' => $validated['category_id'],
                'description' => $validated['description'],
                'tags' => $this->normalizeTags($validated['tags'] ?? null),
                'price_min' => $validated['price_min'],
                'price_max' => $validated['price_max'],
                'location' => $validated['location'],
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
                'coverage_radius_km' => (int) ($validated['coverage_radius_km'] ?? $service->coverage_radius_km ?? 15),
                'estimated_duration' => !empty($validated['estimated_duration'])
                    ? ((int) $validated['estimated_duration']) . ' jam'
                    : null,
            ]);

            // 2. Hapus Gambar Lama yang dipilih user
            if ($request->filled('deleted_gallery_ids')) {
                $galleriesToDelete = \App\Models\Gallery::whereIn('id', $request->deleted_gallery_ids)
                                        ->where('service_id', $service->id)
                                        ->get();
                
                foreach ($galleriesToDelete as $gallery) {
                    // Hapus file fisik (Opsional, kalau mau hemat storage)
                    Storage::disk('public')->delete($gallery->image);
                    // Hapus record DB
                    $gallery->delete();
                }
            }

            // 3. Tambah Gambar Baru (LOGIKA KOMPRESI)
            if ($request->hasFile('new_images')) {
                foreach ($request->file('new_images') as $image) {
                    
                    // A. Generate Nama File
                    $filename = 'services/' . Str::random(40) . '.webp';

                    // B. Proses Kompresi (Sama seperti store)
                    $manager = Image::read($image);
                    $encoded = $manager->scaleDown(width: 1000)
                                    ->toWebp(quality: 80);

                    // C. Simpan File
                    Storage::disk('public')->put($filename, (string) $encoded);

                    // D. Simpan ke Database
                    $service->galleries()->create(['image' => $filename]);
                }
            }
        });

        return redirect()->route('profile.index')->with('message', 'Jasa berhasil diperbarui!');
    }

    // Method Delete (Soft Delete)
    public function destroy(Service $service)
    {
        if ($service->user_id !== Auth::id()) abort(403);

        $service->delete(); // Ini otomatis Soft Delete karena trait tadi

        return redirect()->route('profile.index')->with('message', 'Jasa berhasil dihapus.');
    }

    // Menampilkan daftar jasa yang sudah dihapus
    public function trash()
    {
        $trashedServices = \App\Models\Service::onlyTrashed()
            ->where('user_id', Auth::id())
            ->get();

        return Inertia::render('Service/Trash', [
            'services' => $trashedServices
        ]);
    }

    // Mengembalikan jasa (Restore)
    public function restore($id)
    {
        // Kita harus pakai withTrashed() agar bisa menemukan ID yang sudah 'hilang'
        $service = \App\Models\Service::withTrashed()->findOrFail($id);

        // Keamanan: Pastikan milik user sendiri
        if ($service->user_id !== Auth::id()) {
            abort(403);
        }

        $service->restore();

        return redirect()->route('profile.index')->with('message', 'Jasa berhasil dikembalikan!');
    }

    // Hapus Permanen (Opsional)
    public function forceDelete($id)
    {
        $service = \App\Models\Service::withTrashed()->findOrFail($id);
        
        if ($service->user_id !== Auth::id()) abort(403);

        // Hapus gambar fisiknya dulu (cleanup storage)
        foreach ($service->galleries as $gallery) {
            Storage::disk('public')->delete($gallery->image);
        }
        
        $service->forceDelete(); // HILANG SELAMANYA

        return redirect()->back()->with('message', 'Jasa dihapus permanen.');
    }

    public function toggleStatus(Service $service)
    {
        // Pastikan yang mengubah adalah pemilik
        if ($service->user_id !== auth()->id()) {
            abort(403);
        }

        $newStatus = $service->status === 'active' ? 'inactive' : 'active';
        
        $service->update(['status' => $newStatus]);

        return back()->with('message', 'Status jasa berhasil diperbarui.');
    }

    /**
     * Rapikan tag dipisahkan koma dan hilangkan duplikat.
     */
    private function normalizeTags(?string $rawTags): ?string
    {
        if (!$rawTags) {
            return null;
        }

        $unique = [];
        foreach (explode(',', $rawTags) as $tag) {
            $trimmed = trim($tag);
            if ($trimmed === '') {
                continue;
            }

            $key = mb_strtolower($trimmed);
            if (!array_key_exists($key, $unique)) {
                $unique[$key] = $trimmed;
            }
        }

        return empty($unique) ? null : implode(', ', array_values($unique));
    }
}