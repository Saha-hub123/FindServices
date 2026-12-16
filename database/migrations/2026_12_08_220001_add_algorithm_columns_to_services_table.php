<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->text('tags')->nullable()->after('description');
            $table->unsignedInteger('coverage_radius_km')->default(15)->after('longitude');
            $table->string('estimated_duration', 50)->nullable()->after('coverage_radius_km');
            $table->unsignedInteger('total_completed_orders')->default(0)->after('rating_avg');
            $table->unsignedInteger('total_reviews')->default(0)->after('total_completed_orders');
        });

        // Backfill total_completed_orders dan total_reviews untuk data layanan yang sudah ada
        $completedCounts = DB::table('bookings')
            ->where('status', 'completed')
            ->whereNull('deleted_at')
            ->select('service_id', DB::raw('COUNT(*) as total'))
            ->groupBy('service_id')
            ->pluck('total', 'service_id');

        foreach ($completedCounts as $serviceId => $total) {
            DB::table('services')->where('id', $serviceId)->update([
                'total_completed_orders' => (int) $total,
            ]);
        }

        $reviewCounts = DB::table('reviews')
            ->whereNull('deleted_at')
            ->select('service_id', DB::raw('COUNT(*) as total'))
            ->groupBy('service_id')
            ->pluck('total', 'service_id');

        foreach ($reviewCounts as $serviceId => $total) {
            DB::table('services')->where('id', $serviceId)->update([
                'total_reviews' => (int) $total,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn([
                'tags',
                'coverage_radius_km',
                'estimated_duration',
                'total_completed_orders',
                'total_reviews',
            ]);
        });
    }
};
