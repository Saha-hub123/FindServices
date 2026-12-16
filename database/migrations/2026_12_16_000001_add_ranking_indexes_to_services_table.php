<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan composite index untuk pre-filtering Bounding Box geospasial
     * dan pengurutan multi-kriteria (status, rating_avg, total_reviews, total_completed_orders).
     */
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->index(['status', 'latitude', 'longitude'], 'services_status_lat_lng_index');
            $table->index(
                ['status', 'rating_avg', 'total_reviews', 'total_completed_orders'],
                'services_ranking_metrics_index'
            );
        });
    }

    /**
     * Menghapus composite index perankingan pada tabel services.
     */
    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropIndex('services_status_lat_lng_index');
            $table->dropIndex('services_ranking_metrics_index');
        });
    }
};
