<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Filament\Widgets\BookingStatusChart;
use App\Filament\Widgets\TodayQueueTable;
use App\Filament\Widgets\TopServicesChart;
use App\Models\Booking;
use App\Models\Service;
use App\Models\User;
use App\Models\Vehicle;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use ReflectionMethod;
use Tests\TestCase;

/** Dashboard admin: tabel antrian hari ini dan dua diagram. */
class DashboardWidgetsTest extends TestCase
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
            'plate_number' => 'B 1111 DSH',
            'type' => 'car',
            'brand' => 'Honda',
            'color' => 'Putih',
            'year' => 2021,
        ]);
    }

    private function service(string $name): Service
    {
        return Service::create([
            'name' => $name,
            'description' => $name,
            'price' => 50000,
            'duration_minutes' => 45,
            'is_active' => true,
        ]);
    }

    private function booking(Service $service, string $date, string $time = '09:00', BookingStatus $status = BookingStatus::Pending): Booking
    {
        return Booking::create([
            'code' => 'BKG-TEST-'.(++$this->counter),
            'user_id' => $this->customer->id,
            'vehicle_id' => $this->vehicle->id,
            'service_id' => $service->id,
            'service_price' => $service->price,
            'duration_minutes' => $service->duration_minutes,
            'booking_date' => $date,
            'start_time' => $time,
            'status' => $status,
        ]);
    }

    /** getData() bersifat protected, jadi dipanggil lewat reflection. */
    private function chartData(string $class): array
    {
        $method = new ReflectionMethod($class, 'getData');
        $method->setAccessible(true);

        return $method->invoke(new $class());
    }

    public function test_admin_and_staff_can_open_dashboard_with_new_widgets(): void
    {
        $this->get('/admin')
            ->assertOk()
            ->assertSee('Antrian hari ini')
            ->assertSee('Status booking bulan ini')
            ->assertSee('Layanan terpopuler bulan ini');

        $this->actingAs(User::factory()->create(['role' => UserRole::Staff]));

        $this->get('/admin')->assertOk()->assertSee('Antrian hari ini');
    }

    public function test_today_queue_lists_only_todays_active_bookings_in_time_order(): void
    {
        $service = $this->service('Cuci Reguler');

        $late = $this->booking($service, today()->toDateString(), '14:00');
        $early = $this->booking($service, today()->toDateString(), '09:00');
        $cancelled = $this->booking($service, today()->toDateString(), '10:00', BookingStatus::Cancelled);
        $tomorrow = $this->booking($service, today()->addDay()->toDateString(), '08:00');

        Livewire::test(TodayQueueTable::class)
            ->assertCanSeeTableRecords([$early, $late], inOrder: true)
            ->assertCanNotSeeTableRecords([$cancelled, $tomorrow]);
    }

    public function test_today_queue_is_empty_when_there_are_no_bookings_today(): void
    {
        $this->booking($this->service('Cuci Reguler'), today()->addDays(2)->toDateString());

        Livewire::test(TodayQueueTable::class)->assertSee('Belum ada booking hari ini');
    }

    public function test_status_chart_counts_this_months_bookings_per_status(): void
    {
        $service = $this->service('Cuci Reguler');
        $today = today()->toDateString();

        $this->booking($service, $today, '08:00', BookingStatus::Pending);
        $this->booking($service, $today, '09:00', BookingStatus::Pending);
        $this->booking($service, $today, '10:00', BookingStatus::Completed);
        $this->booking($service, $today, '11:00', BookingStatus::Cancelled);

        $data = $this->chartData(BookingStatusChart::class);

        $byLabel = array_combine($data['labels'], $data['datasets'][0]['data']);

        $this->assertSame(2, $byLabel[BookingStatus::Pending->label()]);
        $this->assertSame(1, $byLabel[BookingStatus::Completed->label()]);
        $this->assertSame(1, $byLabel[BookingStatus::Cancelled->label()]);
        $this->assertSame(0, $byLabel[BookingStatus::Confirmed->label()]);
        $this->assertCount(count(BookingStatus::cases()), $data['datasets'][0]['backgroundColor']);
    }

    public function test_status_chart_ignores_other_months(): void
    {
        $service = $this->service('Cuci Reguler');
        $this->booking($service, now()->startOfMonth()->subDay()->toDateString());

        $data = $this->chartData(BookingStatusChart::class);

        $this->assertSame(0, array_sum($data['datasets'][0]['data']));
    }

    public function test_top_services_chart_orders_by_bookings_and_skips_cancelled_and_unused(): void
    {
        $popular = $this->service('Cuci Premium');
        $normal = $this->service('Cuci Reguler');
        $unused = $this->service('Cuci Salju');
        $today = today()->toDateString();

        $this->booking($popular, $today, '08:00');
        $this->booking($popular, $today, '09:00');
        $this->booking($normal, $today, '10:00');
        $this->booking($normal, $today, '11:00', BookingStatus::Cancelled);
        $this->booking($normal, $today, '12:00', BookingStatus::Cancelled);

        $data = $this->chartData(TopServicesChart::class);

        $this->assertSame(['Cuci Premium', 'Cuci Reguler'], $data['labels']);
        $this->assertSame([2, 1], $data['datasets'][0]['data']);
        $this->assertNotContains($unused->name, $data['labels']);
    }
}
