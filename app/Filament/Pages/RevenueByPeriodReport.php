<?php

namespace App\Filament\Pages;

use App\Enums\BookingStatus;
use App\Filament\Support\ReportPage;
use App\Models\Booking;
use App\Support\Format;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;

/** Laporan: estimasi pendapatan dari booking selesai, per hari atau per bulan. */
class RevenueByPeriodReport extends ReportPage
{
    protected static ?string $title = 'Pendapatan per Periode';

    protected static ?string $navigationLabel = 'Pendapatan per Periode';

    protected static ?int $navigationSort = 4;

    protected function defaultFilters(): array
    {
        return [...parent::defaultFilters(), 'group' => 'day'];
    }

    protected function filterSchema(): array
    {
        return [
            DatePicker::make('from')->label('Dari tanggal')->live(),
            DatePicker::make('to')->label('Sampai tanggal')->live(),
            Select::make('group')
                ->label('Kelompokkan')
                ->options(['day' => 'Per hari', 'month' => 'Per bulan'])
                ->selectablePlaceholder(false)
                ->live(),
        ];
    }

    public function columns(): array
    {
        return [
            'period' => 'Periode',
            'total' => 'Jumlah booking',
            'completed' => 'Booking selesai',
            'revenue' => 'Estimasi pendapatan (selesai)',
        ];
    }

    public function rows(): array
    {
        $from = $this->data['from'] ?? null;
        $to = $this->data['to'] ?? null;
        $format = ($this->data['group'] ?? 'day') === 'month' ? 'Y-m' : 'Y-m-d';

        $bookings = Booking::query()
            ->when($from, fn ($q) => $q->whereDate('booking_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('booking_date', '<=', $to))
            ->get(['id', 'booking_date', 'status', 'service_price']);

        $rows = $bookings
            ->groupBy(fn (Booking $b) => $b->booking_date->format($format))
            ->sortKeys()
            ->map(function ($group, $period) {
                $done = $group->filter(fn (Booking $b) => $b->status === BookingStatus::Completed);

                return [
                    'period' => (string) $period,
                    'total' => $group->count(),
                    'completed' => $done->count(),
                    'revenue' => Format::rupiah($done->sum(fn (Booking $b) => (float) $b->service_price)),
                    '_revenue' => (float) $done->sum(fn (Booking $b) => (float) $b->service_price),
                ];
            })
            ->values();

        if ($rows->isEmpty()) {
            return [];
        }

        $rows->push([
            'period' => 'Total',
            'total' => $rows->sum('total'),
            'completed' => $rows->sum('completed'),
            'revenue' => Format::rupiah($rows->sum('_revenue')),
        ]);

        return $rows->map(fn (array $row) => collect($row)->except('_revenue')->all())->all();
    }
}
