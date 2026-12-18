<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Filament\Pages\BookingsByPeriodReport;
use App\Filament\Pages\RevenueByPeriodReport;
use App\Filament\Pages\ServicePopularityReport;
use App\Models\Booking;
use App\Models\Service;
use App\Models\User;
use App\Models\Vehicle;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Halaman Laporan: hanya Admin, hasil hitungan benar, dan ekspor CSV. */
class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private Vehicle $vehicle;

    private int $counter = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

        $this->customer = User::factory()->create(['role' => UserRole::Customer]);
        $this->vehicle = Vehicle::create([
            'user_id' => $this->customer->id,
            'plate_number' => 'B 2222 RPT',
            'type' => 'car',
            'brand' => 'Toyota',
            'color' => 'Hitam',
            'year' => 2020,
        ]);
    }

    private function service(string $name, int $price): Service
    {
        return Service::create([
            'name' => $name,
            'description' => $name,
            'price' => $price,
            'duration_minutes' => 45,
            'is_active' => true,
        ]);
    }

    private function booking(Service $service, string $date, BookingStatus $status): Booking
    {
        return Booking::create([
            'code' => 'RPT-TEST-'.(++$this->counter),
            'user_id' => $this->customer->id,
            'vehicle_id' => $this->vehicle->id,
            'service_id' => $service->id,
            'service_price' => $service->price,
            'duration_minutes' => $service->duration_minutes,
            'booking_date' => $date,
            'start_time' => '09:00',
            'status' => $status,
        ]);
    }

    /** Filter default: dari awal bulan sampai hari ini, jadi pakai tanggal hari ini. */
    private function today(): string
    {
        return now()->toDateString();
    }

    public function test_admin_can_open_all_report_pages(): void
    {
        foreach ([BookingsByPeriodReport::class, ServicePopularityReport::class, RevenueByPeriodReport::class] as $page) {
            $this->get($page::getUrl())->assertOk();
        }
    }

    public function test_staff_and_customer_cannot_open_reports(): void
    {
        foreach ([UserRole::Staff, UserRole::Customer] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));

            $this->get(BookingsByPeriodReport::getUrl())->assertForbidden();
            $this->get(RevenueByPeriodReport::getUrl())->assertForbidden();
        }
    }

    public function test_bookings_by_period_counts_each_status(): void
    {
        $service = $this->service('Cuci Reguler', 50000);
        $this->booking($service, $this->today(), BookingStatus::Pending);
        $this->booking($service, $this->today(), BookingStatus::Completed);
        $this->booking($service, $this->today(), BookingStatus::Cancelled);

        $rows = Livewire::test(BookingsByPeriodReport::class)->instance()->rows();

        $this->assertCount(1, $rows);
        $this->assertSame(3, $rows[0]['total']);
        $this->assertSame(1, $rows[0]['pending']);
        $this->assertSame(1, $rows[0]['completed']);
        $this->assertSame(1, $rows[0]['cancelled']);
    }

    public function test_bookings_by_period_respects_date_filter(): void
    {
        $service = $this->service('Cuci Reguler', 50000);
        $this->booking($service, $this->today(), BookingStatus::Pending);
        $this->booking($service, now()->subMonths(2)->toDateString(), BookingStatus::Pending);

        $rows = Livewire::test(BookingsByPeriodReport::class)->instance()->rows();

        $this->assertSame(1, array_sum(array_column($rows, 'total')));
    }

    public function test_service_popularity_ranks_by_booking_count(): void
    {
        $popular = $this->service('Cuci Premium', 90000);
        $normal = $this->service('Cuci Reguler', 50000);
        $this->booking($popular, $this->today(), BookingStatus::Completed);
        $this->booking($popular, $this->today(), BookingStatus::Pending);
        $this->booking($normal, $this->today(), BookingStatus::Pending);

        $rows = Livewire::test(ServicePopularityReport::class)->instance()->rows();

        $this->assertSame('Cuci Premium', $rows[0]['service']);
        $this->assertSame(2, $rows[0]['total']);
        $this->assertSame('Rp 90.000', $rows[0]['revenue']);
        $this->assertSame('Cuci Reguler', $rows[1]['service']);
    }

    public function test_revenue_report_sums_only_completed_bookings_and_adds_total_row(): void
    {
        $reguler = $this->service('Cuci Reguler', 50000);
        $wax = $this->service('Cuci Wax', 90000);
        $this->booking($reguler, $this->today(), BookingStatus::Completed);
        $this->booking($wax, $this->today(), BookingStatus::Completed);
        $this->booking($wax, $this->today(), BookingStatus::Cancelled);
        $this->booking($reguler, $this->today(), BookingStatus::Pending);

        $rows = Livewire::test(RevenueByPeriodReport::class)->instance()->rows();

        $this->assertCount(2, $rows); // satu baris hari ini + baris Total
        $this->assertSame(4, $rows[0]['total']);
        $this->assertSame(2, $rows[0]['completed']);
        $this->assertSame('Rp 140.000', $rows[0]['revenue']);
        $this->assertSame('Total', $rows[1]['period']);
        $this->assertSame('Rp 140.000', $rows[1]['revenue']);
    }

    public function test_revenue_report_is_empty_without_data(): void
    {
        $this->assertSame([], Livewire::test(RevenueByPeriodReport::class)->instance()->rows());
    }

    public function test_csv_export_contains_header_and_rows(): void
    {
        $service = $this->service('Cuci Reguler', 50000);
        $this->booking($service, $this->today(), BookingStatus::Completed);

        $response = Livewire::test(RevenueByPeriodReport::class)->instance()->exportCsv();

        ob_start();
        $response->sendContent();
        $csv = ob_get_clean();

        $this->assertStringContainsString('Estimasi pendapatan (selesai)', $csv);
        $this->assertStringContainsString($this->today(), $csv);
        $this->assertStringContainsString('Rp 50.000', $csv);
    }
}
