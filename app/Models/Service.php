<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Service extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = ['id'];

    // Menentukan kolom mana saja yang boleh diisi secara massal (create/update)
    protected $fillable = [
        'user_id',                // ID Pemilik Jasa
        'category_id',            // ID Kategori
        'title',                  // Judul Jasa
        'description',            // Deskripsi
        'tags',                   // Kata Kunci Keahlian (comma-separated)
        'price_min',              // Harga Terendah
        'price_max',              // Harga Tertinggi
        'location',               // Alamat Teks
        'latitude',               // Koordinat Map (Baru)
        'longitude',              // Koordinat Map (Baru)
        'coverage_radius_km',     // Radius Jangkauan Layanan (km)
        'estimated_duration',     // Estimasi Durasi Pengerjaan
        'status',                 // active/inactive/pending
        'rating_avg',             // Rata-rata rating (opsional, jika ingin bisa diupdate langsung)
        'total_completed_orders', // Total pesanan selesai
        'total_reviews',          // Total ulasan aktif
        'slug',
    ];

    protected $casts = [
        'coverage_radius_km' => 'integer',
        'total_completed_orders' => 'integer',
        'total_reviews' => 'integer',
    ];

    // Relasi: Dimiliki oleh User (Provider)
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Relasi: Termasuk dalam Kategori tertentu
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    // Relasi: Punya banyak foto galeri
    public function galleries()
    {
        return $this->hasMany(Gallery::class);
    }

    // Relasi: Punya banyak bookingan
    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    // Relasi: Punya banyak review
    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    // Scope Helper: Untuk mempermudah query mengambil service yang aktif saja
    // Cara pakai di Controller: Service::active()->get();
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Terapkan pencarian teks menggunakan MySQL Full-Text Search (Natural Language Mode)
     * dengan filter kata utuh (word boundary) untuk token pendek (< 3 huruf seperti AC/TV/WC)
     * serta fallback LIKE untuk driver non-MySQL saat testing.
     */
    public function scopeFullTextSearch(Builder $query, string $keyword): Builder
    {
        $keyword = trim($keyword);
        if ($keyword === '') {
            return $query;
        }

        if (empty($query->getQuery()->columns)) {
            $query->select('services.*');
        }

        $tokens = self::tokenizeSearchKeyword($keyword);

        if (DB::getDriverName() !== 'mysql') {
            return $this->applyLikeSearch($query, $keyword);
        }

        if (empty($tokens['long'])) {
            return $this->applyShortOnlyMysqlSearch($query, $keyword, $tokens['short']);
        }

        $ftsTerm = implode(' ', $tokens['long']);

        $query->whereRaw('MATCH(title, description) AGAINST(? IN NATURAL LANGUAGE MODE)', [$ftsTerm]);

        foreach ($tokens['short'] as $shortToken) {
            $this->applyShortTokenWordBoundary($query, $shortToken);
        }

        return $query->selectRaw(
            'MATCH(title, description) AGAINST(? IN NATURAL LANGUAGE MODE) AS relevance_score',
            [$ftsTerm]
        );
    }

    /**
     * Mengembalikan ekspresi SQL & bindings untuk skor relevansi FTS agar dapat dipakai
     * di dalam ekspresi SELECT komposit (misalnya rumus SAW) tanpa merujuk alias sibling.
     *
     * @return array{0: string, 1: list<mixed>}
     */
    public static function relevanceSqlExpression(string $keyword): array
    {
        $keyword = trim($keyword);
        if ($keyword === '') {
            return ['0.0', []];
        }

        if (DB::getDriverName() !== 'mysql') {
            return [
                '(CASE WHEN services.title LIKE ? THEN 2.0 ELSE 1.0 END)',
                ["%{$keyword}%"],
            ];
        }

        $tokens = self::tokenizeSearchKeyword($keyword);
        if (empty($tokens['long'])) {
            if (empty($tokens['short'])) {
                return [
                    '(CASE WHEN services.title LIKE ? THEN 2.0 ELSE 1.0 END)',
                    ["%{$keyword}%"],
                ];
            }

            return [
                '(CASE WHEN services.title REGEXP ? THEN 2.0 ELSE 1.0 END)',
                ['\\b' . $tokens['short'][0] . '\\b'],
            ];
        }

        return [
            'MATCH(services.title, services.description) AGAINST(? IN NATURAL LANGUAGE MODE)',
            [implode(' ', $tokens['long'])],
        ];
    }

    /**
     * Memecah kata kunci menjadi token panjang (>= 3 karakter) untuk FTS
     * dan token pendek (1-2 karakter) yang diabaikan innodb_ft_min_token_size.
     *
     * @return array{long: list<string>, short: list<string>}
     */
    private static function tokenizeSearchKeyword(string $keyword): array
    {
        $rawTokens = preg_split('/\s+/u', $keyword, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $long = [];
        $short = [];

        foreach ($rawTokens as $token) {
            $cleaned = preg_replace('/[^\p{L}\p{N}]/u', '', $token) ?? '';
            $length = mb_strlen($cleaned);

            if ($length >= 3) {
                $long[] = $cleaned;
            } elseif ($length > 0) {
                $short[] = $cleaned;
            }
        }

        return ['long' => $long, 'short' => $short];
    }

    /**
     * Pencarian kata utuh di MySQL saat semua kata kunci berukuran < 3 karakter (misal "AC", "TV", "WC").
     *
     * @param  list<string>  $shortTokens
     */
    private function applyShortOnlyMysqlSearch(Builder $query, string $keyword, array $shortTokens): Builder
    {
        if (empty($shortTokens)) {
            return $this->applyLikeSearch($query, $keyword);
        }

        foreach ($shortTokens as $shortToken) {
            $this->applyShortTokenWordBoundary($query, $shortToken);
        }

        $firstPattern = '\\b' . $shortTokens[0] . '\\b';

        return $query->selectRaw(
            'CASE WHEN title REGEXP ? THEN 2.0 ELSE 1.0 END AS relevance_score',
            [$firstPattern]
        );
    }

    /**
     * Memastikan token pendek cocok sebagai kata utuh (bukan potongan kata seperti "bACa" atau "kACa").
     */
    private function applyShortTokenWordBoundary(Builder $query, string $shortToken): void
    {
        $pattern = '\\b' . $shortToken . '\\b';

        $query->where(function (Builder $sub) use ($pattern) {
            $sub->whereRaw('title REGEXP ?', [$pattern])
                ->orWhereRaw('description REGEXP ?', [$pattern]);
        });
    }

    /**
     * Fallback pencarian LIKE untuk driver database non-MySQL (SQLite testing).
     */
    private function applyLikeSearch(Builder $query, string $keyword): Builder
    {
        return $query
            ->where(function (Builder $sub) use ($keyword) {
                $sub->where('title', 'like', "%{$keyword}%")
                    ->orWhere('description', 'like', "%{$keyword}%");
            })
            ->selectRaw('CASE WHEN title LIKE ? THEN 2.0 ELSE 1.0 END AS relevance_score', ["%{$keyword}%"]);
    }

    public function getRouteKeyName()
    {
        return 'slug';
    }
}