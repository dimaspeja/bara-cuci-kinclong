<?php

namespace App\Filament\Widgets;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Filament\Widgets\ChartWidget;

/** Dashboard: jumlah booking bulan ini per status (diagram donat). */
class BookingStatusChart extends ChartWidget
{
    protected static ?string $heading = 'Status booking bulan ini';

    protected static ?int $sort = 6;

    /** Tampil langsung saat halaman dibuka, tanpa menunggu pemuatan terpisah. */
    protected static bool $isLazy = false;

    protected static ?string $maxHeight = '260px';

    /** Warna tiap status, urutannya sama dengan label. */
    private const COLORS = [
        'pending' => '#f59e0b',
        'confirmed' => '#0ea5e9',
        'in_progress' => '#6366f1',
        'completed' => '#22c55e',
        'cancelled' => '#ef4444',
    ];

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $counts = Booking::whereBetween('booking_date', [
                now()->startOfMonth()->toDateString(),
                now()->endOfMonth()->toDateString(),
            ])
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statuses = BookingStatus::cases();

        return [
            'datasets' => [
                [
                    'label' => 'Booking',
                    'data' => array_map(fn (BookingStatus $s) => (int) ($counts[$s->value] ?? 0), $statuses),
                    'backgroundColor' => array_map(fn (BookingStatus $s) => self::COLORS[$s->value], $statuses),
                ],
            ],
            'labels' => array_map(fn (BookingStatus $s) => $s->label(), $statuses),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'scales' => [
                'x' => ['display' => false],
                'y' => ['display' => false],
            ],
            'plugins' => [
                'legend' => ['position' => 'bottom'],
            ],
        ];
    }
}
