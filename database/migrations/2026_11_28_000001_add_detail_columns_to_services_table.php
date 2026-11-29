<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CRUD 3 (Layanan): 7 field tambahan di luar 7 default field.
 * Semua kolom punya nilai bawaan atau boleh kosong, jadi data layanan yang sudah ada tetap aman.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->string('category', 30)->default('cuci')->after('description');   // jenis layanan
            $table->string('vehicle_type', 20)->default('semua')->after('category'); // cocok untuk kendaraan apa
            $table->string('short_description', 160)->nullable()->after('vehicle_type'); // ringkasan di kartu
            $table->text('includes')->nullable()->after('short_description');        // yang termasuk (satu per baris)
            $table->string('badge', 30)->nullable()->after('duration_minutes');      // label, mis. "Terlaris"
            $table->boolean('is_featured')->default(false)->after('is_active');      // tampil di Layanan Pilihan
            $table->unsignedSmallInteger('sort_order')->default(0)->after('is_featured'); // urutan tampil
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn([
                'category', 'vehicle_type', 'short_description', 'includes',
                'badge', 'is_featured', 'sort_order',
            ]);
        });
    }
};
