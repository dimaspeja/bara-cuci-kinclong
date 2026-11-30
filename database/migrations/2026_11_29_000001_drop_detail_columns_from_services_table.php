<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Membuang 7 kolom bonus Layanan (category, vehicle_type, dst) yang sempat dibuat,
 * supaya tabel services kembali seperti semula. Aman dijalankan walau kolomnya tidak ada.
 */
return new class extends Migration
{
    private array $columns = [
        'category', 'vehicle_type', 'short_description', 'includes',
        'badge', 'is_featured', 'sort_order',
    ];

    public function up(): void
    {
        $existing = array_values(array_filter($this->columns, fn ($c) => Schema::hasColumn('services', $c)));

        if ($existing !== []) {
            Schema::table('services', function (Blueprint $table) use ($existing) {
                $table->dropColumn($existing);
            });
        }
    }

    public function down(): void
    {
        // Sengaja kosong: kolom bonus tidak dipakai lagi.
    }
};
