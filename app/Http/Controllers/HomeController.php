<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Models\Service;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /** Menu utama (publik). */
    public function landing()
    {
        $services = $this->activeServices();

        // "Layanan Pilihan": hanya yang ditandai pilihan; jika belum ada yang ditandai, tampilkan semua.
        $featured = $services->where('is_featured', true)->values();

        return view('landing', [
            'services' => $featured->isNotEmpty() ? $featured : $services,
        ]);
    }

    /** Daftar layanan; ?q=... dari kolom cari di navbar, ?kategori=... dari tab kategori. */
    public function services(Request $request)
    {
        $keyword = trim((string) $request->query('q', ''));
        $category = (string) $request->query('kategori', '');
        if (! array_key_exists($category, Service::CATEGORIES)) {
            $category = '';
        }

        return view('services', [
            'services' => $this->activeServices($keyword, $category),
            'categories' => Service::CATEGORIES,
            'category' => $category,
            'keyword' => $keyword,
        ]);
    }

    /** Beranda pelanggan: menu utama + ringkasan akun. */
    public function home(Request $request)
    {
        $user = $request->user();

        $upcoming = $user->bookings()
            ->with(['service', 'vehicle'])
            ->whereIn('status', [
                BookingStatus::Pending->value,
                BookingStatus::Confirmed->value,
                BookingStatus::InProgress->value,
            ])
            ->orderBy('booking_date')
            ->orderBy('start_time')
            ->limit(5)
            ->get();

        return view('home', [
            'services' => $this->activeServices(),
            'upcoming' => $upcoming,
            'vehicleCount' => $user->vehicles()->count(),
            'completedCount' => $user->bookings()->where('status', BookingStatus::Completed->value)->count(),
        ]);
    }

    private function activeServices(string $keyword = '', string $category = '')
    {
        return Service::where('is_active', true)
            ->when($category !== '', fn ($query) => $query->where('category', $category))
            ->when($keyword !== '', function ($query) use ($keyword) {
                $like = '%'.addcslashes($keyword, '%_\\').'%';
                $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('description', 'like', $like));
            })
            ->orderBy('sort_order')
            ->orderBy('price')
            ->get();
    }
}
