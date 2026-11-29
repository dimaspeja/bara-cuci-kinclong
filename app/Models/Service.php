<?php

namespace App\Models;

use App\Support\Format;
use App\Models\Concerns\HasDefaultFields;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    use HasDefaultFields;

    /** Pilihan "Kategori" (kunci disimpan di database, nilai ditampilkan). */
    public const CATEGORIES = [
        'cuci' => 'Cuci',
        'detailing' => 'Detailing',
        'perawatan' => 'Perawatan',
    ];

    /** Pilihan "Cocok untuk" (mengikuti jenis kendaraan di tabel vehicles). */
    public const VEHICLE_TYPES = [
        'semua' => 'Semua kendaraan',
        'car' => 'Mobil',
        'suv' => 'SUV',
        'motorcycle' => 'Motor',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'duration_minutes' => 'integer',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function priceLabel(): string
    {
        return Format::rupiah($this->price);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst((string) $this->category);
    }

    public function vehicleTypeLabel(): string
    {
        return self::VEHICLE_TYPES[$this->vehicle_type] ?? ucfirst((string) $this->vehicle_type);
    }

    /** Teks singkat untuk kartu: ringkasan jika ada, kalau tidak deskripsi lengkap. */
    public function summary(): ?string
    {
        return $this->short_description ?: $this->description;
    }

    /** Isi kolom "includes" (satu item per baris) menjadi daftar. */
    public function includesList(): array
    {
        $lines = preg_split('/\R/', (string) $this->includes) ?: [];

        return array_values(array_filter(array_map('trim', $lines), fn ($line) => $line !== ''));
    }
}
