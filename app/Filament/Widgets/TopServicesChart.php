<?php

namespace App\Filament\Widgets;

use App\Enums\BookingStatus;
use App\Models\Service;
use Filament\Widgets\ChartWidget;

/** Dashboard: 5 layanan dengan booking terbanyak bulan ini (diagram batang). */
class TopServicesChart extends ChartWidget
{
    protected static ?string $heading = 'Layanan terpopuler bulan ini';

    protected static ?int $sort = 6;

    /** Tampil langsung saat halaman dibuka, tanpa menunggu pemuatan terpisah. */
    protected static bool $isLazy = false;

    protected static ?string $maxHeight = '260px';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $services = Service::query()
            ->withCount(['bookings as total' => function ($query) {
                $query->where('status', '!=', BookingStatus::Cancelled->value)
                    ->whereBetween('booking_date', [
                        now()->startOfMonth()->toDateString(),
                        now()->endOfMonth()->toDateString(),
                    ]);
            }])
            ->orderByDesc('total')
            ->orderBy('name')
            ->limit(5)
            ->get()
            ->filter(fn ($service) => $service->total > 0)
            ->values();

        return [
            'datasets' => [
                [
                    'label' => 'Booking',
                    'data' => $services->map(fn ($service) => (int) $service->total)->all(),
                    'backgroundColor' => '#0ea5e9',
                ],
            ],
            'labels' => $services->map(fn ($service) => $service->name)->all(),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['display' => false]],
            'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
        ];
    }
}
