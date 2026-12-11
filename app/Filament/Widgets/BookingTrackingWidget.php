<?php

namespace App\Filament\Widgets;

use App\Enums\BookingStatus;
use App\Filament\Resources\BookingResource;
use App\Models\Booking;
use App\Models\BookingStatusLog;
use App\Support\Format;
use Carbon\Carbon;
use Filament\Widgets\Widget;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

/**
 * Dashboard: kartu booking aktif.
 *
 * Sebelum diklik, kartu hanya berisi logo kendaraan (motor atau mobil) dan
 * keterangan "Merek Model (Plat)". Setelah diklik, muncul rincian alur 4 tahap
 * Dibuat > Dikonfirmasi > Dicuci > Selesai.
 *
 * - Yang tampil: booking belum selesai (menunggu, dikonfirmasi, sedang dicuci)
 *   dan booking yang dibatalkan hari ini. Booking selesai tidak ditampilkan.
 * - Tahap yang sudah dilewati hijau, yang belum abu-abu, dibatalkan merah beserta alasannya.
 * - Waktu dan nama staff tiap tahap diambil dari booking_status_logs.
 */
class BookingTrackingWidget extends Widget
{
    protected static string $view = 'filament.widgets.booking-tracking';

    protected static ?int $sort = 3;

    /** Tampil langsung saat halaman dibuka, tanpa menunggu pemuatan terpisah. */
    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    /** Maksimal kartu yang ditampilkan sekaligus. */
    private const LIMIT = 12;

    /** Empat tahap alur normal, berurutan. */
    private const STEPS = [
        ['status' => BookingStatus::Pending, 'label' => 'Dibuat'],
        ['status' => BookingStatus::Confirmed, 'label' => 'Dikonfirmasi'],
        ['status' => BookingStatus::InProgress, 'label' => 'Dicuci'],
        ['status' => BookingStatus::Completed, 'label' => 'Selesai'],
    ];

    /** Booking yang masuk daftar: belum selesai, atau dibatalkan hari ini. */
    private function query()
    {
        return Booking::query()->where(function ($query) {
            $query->whereIn('status', [
                BookingStatus::Pending->value,
                BookingStatus::Confirmed->value,
                BookingStatus::InProgress->value,
            ])->orWhere(function ($cancelled) {
                $cancelled->where('status', BookingStatus::Cancelled->value)
                    ->whereDate('booking_date', today());
            });
        });
    }

    public function render(): View
    {
        return view(static::$view, $this->getViewData());
    }

    protected function getViewData(): array
    {
        $total = $this->query()->count();

        $bookings = $this->query()
            ->with(['user', 'vehicle', 'service', 'washJob.staff'])
            ->orderBy('booking_date')
            ->orderBy('start_time')
            ->limit(self::LIMIT)
            ->get();

        $logs = BookingStatusLog::with('actor')
            ->whereIn('booking_id', $bookings->pluck('id'))
            ->get()
            ->groupBy('booking_id');

        return [
            'cards' => $bookings->map(fn (Booking $booking) => $this->card($booking, $logs->get($booking->id, collect()))),
            'total' => $total,
            'limit' => self::LIMIT,
        ];
    }

    /** @param  Collection<int, BookingStatusLog>  $logs */
    private function card(Booking $booking, Collection $logs): array
    {
        $vehicle = $booking->vehicle;
        $cancelled = $booking->status === BookingStatus::Cancelled;
        $customer = $booking->user?->name ?? 'pelanggan';

        // Tahap normal: dihitung dari status sekarang. Dibatalkan: dari riwayat status.
        $rank = match ($booking->status) {
            BookingStatus::Pending => 0,
            BookingStatus::Confirmed => 1,
            BookingStatus::InProgress => 2,
            BookingStatus::Completed => 3,
            BookingStatus::Cancelled => null,
        };
        $reachedBeforeCancel = $logs->pluck('to_status')->all();

        $steps = [];
        $lastReached = 0;

        foreach (self::STEPS as $index => $step) {
            $reached = $cancelled
                ? ($index === 0 || in_array($step['status']->value, $reachedBeforeCancel, true))
                : $index <= $rank;

            if ($reached) {
                $lastReached = $index;
            }

            $log = $logs->where('to_status', $step['status']->value)->sortByDesc('CreatedDate')->first();
            $time = $reached ? $log?->CreatedDate : null;
            $actor = $log?->actor?->name ?? ($index === 2 ? $booking->washJob?->staff?->name : null);

            $steps[] = [
                'label' => $step['label'],
                'state' => ! $reached ? 'todo' : ($cancelled ? 'cancelled' : 'done'),
                'time' => $time,
                'timeLabel' => $time
                    ? ($time->isToday() ? $time->format('H:i') : $time->translatedFormat('d M H:i'))
                    : '--:--',
                'text' => $this->stepText($index, $reached, $cancelled, $customer, $actor),
                'current' => $booking->status === BookingStatus::InProgress && $index === 2,
            ];
        }

        $label = trim(($vehicle?->brand ?? '').' '.($vehicle?->model ?? ''));

        return [
            'id' => $booking->id,
            'booking' => $booking,
            'isMotor' => $vehicle?->type === 'motorcycle',
            'vehicleName' => $label,
            'plate' => $vehicle?->plate_number ?? '-',
            'vehicleLabel' => trim($label.' ('.($vehicle?->plate_number ?? '-').')'),
            'customer' => $customer,
            'phone' => $booking->user?->phone,
            'price' => Format::rupiah($booking->service_price),
            'cancelled' => $cancelled,
            'reason' => $booking->cancel_reason,
            'steps' => $steps,
            'stopIndex' => $lastReached,
            'progress' => collect($steps)->where('state', 'done')->count().'/4',
            'info' => $this->info($booking),
            'detailUrl' => BookingResource::getUrl('view', ['record' => $booking]),
        ];
    }

    /** Keterangan di bawah status: estimasi selesai (sedang dicuci) atau jadwal booking. */
    private function info(Booking $booking): ?string
    {
        $schedule = Carbon::parse($booking->booking_date->format('Y-m-d').' '.$booking->start_time);

        return match ($booking->status) {
            BookingStatus::InProgress => $this->estimate($booking, $schedule),
            BookingStatus::Cancelled, BookingStatus::Completed => null,
            default => 'Jadwal: '.$schedule->translatedFormat('d M Y H:i'),
        };
    }

    private function estimate(Booking $booking, Carbon $schedule): string
    {
        $start = $booking->washJob?->started_at ?? $schedule;
        $end = $start->copy()->addMinutes((int) $booking->duration_minutes);
        $left = (int) now()->diffInMinutes($end, false);

        return 'Estimasi selesai: '.$end->format('H:i').' '.($left > 0 ? "(sisa {$left} mnt)" : '(melewati estimasi)');
    }

    private function stepText(int $index, bool $reached, bool $cancelled, string $customer, ?string $actor): string
    {
        if (! $reached) {
            return match (true) {
                $cancelled => 'Tidak dilanjutkan',
                $index === 1 => 'Menunggu konfirmasi staff',
                $index === 2 => 'Menunggu giliran dicuci',
                default => 'Kendaraan selesai dan siap diambil',
            };
        }

        return match ($index) {
            0 => "Booking dibuat oleh {$customer}",
            1 => $actor ? "Dikonfirmasi oleh {$actor}" : 'Booking dikonfirmasi staff',
            2 => $actor ? "Pencucian dimulai oleh {$actor}" : 'Pencucian dimulai',
            default => 'Kendaraan selesai dan siap diambil',
        };
    }
}
