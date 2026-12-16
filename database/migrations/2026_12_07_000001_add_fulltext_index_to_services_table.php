<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan FULLTEXT INDEX gabungan pada kolom title dan description
     * untuk mendukung pencarian MySQL Full-Text Search (Natural Language Mode).
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        Schema::table('services', function (Blueprint $table) {
            $table->fullText(['title', 'description'], 'services_title_description_fulltext');
        });
    }

    /**
     * Menghapus FULLTEXT INDEX pada tabel services.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        Schema::table('services', function (Blueprint $table) {
            $table->dropFullText('services_title_description_fulltext');
        });
    }
};
