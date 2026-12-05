<?php

namespace App\Filament\Widgets;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Dashboard: antrian booking hari ini, urut dari jam paling awal. */
class TodayQueueTable extends TableWidget
{
    protected static ?int $sort = 4;

    /** Tampil langsung saat halaman dibuka, tanpa menunggu pemuatan terpisah. */
    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Antrian hari ini')
            ->description('Booking dengan tanggal hari ini, tidak termasuk yang dibatalkan.')
            ->query(
                Booking::query()
                    ->with(['user', 'vehicle', 'service'])
                    ->whereDate('booking_date', today())
                    ->where('status', '!=', BookingStatus::Cancelled->value)
            )
            ->defaultSort('start_time')
            ->columns([
                Tables\Columns\TextColumn::make('start_time')
                    ->label('Jam')
                    ->formatStateUsing(fn ($state) => substr((string) $state, 0, 5)),
                Tables\Columns\TextColumn::make('code')->label('Kode'),
                Tables\Columns\TextColumn::make('user.name')->label('Pelanggan'),
                Tables\Columns\TextColumn::make('vehicle.plate_number')->label('Kendaraan'),
                Tables\Columns\TextColumn::make('service.name')->label('Layanan'),
                Tables\Columns\TextColumn::make('status')->label('Status')->badge(),
            ])
            ->paginated([5, 10])
            ->defaultPaginationPageOption(5)
            ->emptyStateHeading('Belum ada booking hari ini');
    }
}
