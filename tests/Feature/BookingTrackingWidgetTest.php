<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Filament\Widgets\BookingTrackingWidget;
use App\Models\Booking;
use App\Models\BookingStatusLog;
use App\Models\Service;
use App\Models\User;
use App\Models\Vehicle;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Dashboard admin: kartu booking aktif (logo + kendaraan), rincian alur Dibuat > Dikonfirmasi > Dicuci > Selesai. */
class BookingTrackingWidgetTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private User $customer;

    private Vehicle $vehicle;

    private Service $service;

    private int $counter = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->staff = User::factory()->create(['role' => UserRole::Staff, 'name' => 'Staff Doni']);
        $this->customer = User::factory()->create(['role' => UserRole::Customer, 'name' => 'Rina Maharani']);
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

        $this->vehicle = Vehicle::create([
            'user_id' => $this->customer->id,
            'plate_number' => 'B 1234 KLM',
            'type' => 'car',
            'brand' => 'Honda',
            'model' => 'Brio',
            'color' => 'Putih',
            'year' => 2021,
        ]);

        $this->service = Service::create([
            'name' => 'Cuci Premium',
            'description' => 'Cuci premium',
            'price' => 75000,
            'duration_minutes' => 60,
            'is_active' => true,
        ]);
    }

    private function booking(BookingStatus $status, ?string $reason = null, ?string $date = null): Booking
    {
        return Booking::create([
            'code' => 'BKG-TEST-'.(++$this->counter),
            'user_id' => $this->customer->id,
            'vehicle_id' => $this->vehicle->id,
            'service_id' => $this->service->id,
            'service_price' => $this->service->price,
            'duration_minutes' => $this->service->duration_minutes,
            'booking_date' => $date ?? today()->toDateString(),
            'start_time' => '09:00',
            'status' => $status,
            'cancel_reason' => $reason,
        ]);
    }

    private function log(Booking $booking, ?string $from, string $to, User $by, int $minutesAgo): void
    {
        BookingStatusLog::create([
            'booking_id' => $booking->id,
            'from_status' => $from,
            'to_status' => $to,
            'changed_by' => $by->id,
            'CreatedDate' => now()->subMinutes($minutesAgo),
        ]);
    }

    /** @return array<int, string> state tiap tahap: done, todo, atau cancelled */
    private function states(Booking $booking): array
    {
        $cards = Livewire::test(BookingTrackingWidget::class)->viewData('cards');
        $card = $cards->first(fn ($c) => $c['booking']->id === $booking->id);

        return collect($card['steps'])->pluck('state')->all();
    }

    private function card(Booking $booking): array
    {
        $cards = Livewire::test(BookingTrackingWidget::class)->viewData('cards');

        return $cards->first(fn ($c) => $c['booking']->id === $booking->id);
    }

    public function test_card_shows_vehicle_label_with_plate_like_honda_brio(): void
    {
        $booking = $this->booking(BookingStatus::Pending);

        $this->assertSame('Honda Brio (B 1234 KLM)', $this->card($booking)['vehicleLabel']);

        Livewire::test(BookingTrackingWidget::class)->assertSee('Honda Brio')->assertSee('(B 1234 KLM)');
    }

    public function test_logo_follows_vehicle_type_motorcycle_or_car(): void
    {
        $car = $this->booking(BookingStatus::Pending);

        $motorVehicle = Vehicle::create([
            'user_id' => $this->customer->id,
            'plate_number' => 'B 4411 RMA',
            'type' => 'motorcycle',
            'brand' => 'Honda',
            'model' => 'Vario 125',
        ]);
        $motor = $this->booking(BookingStatus::Pending);
        $motor->update(['vehicle_id' => $motorVehicle->id]);

        $this->assertFalse($this->card($car)['isMotor']);
        $this->assertTrue($this->card($motor)['isMotor']);
    }

    public function test_in_progress_card_shows_washing_badge_and_estimate(): void
    {
        $booking = $this->booking(BookingStatus::InProgress);

        $card = $this->card($booking);

        $this->assertTrue($card['steps'][2]['current']);
        $this->assertStringStartsWith('Estimasi selesai:', $card['info']);

        Livewire::test(BookingTrackingWidget::class)->assertSee('Sedang dicuci');
    }

    public function test_detail_has_a_link_to_the_booking_page(): void
    {
        $booking = $this->booking(BookingStatus::Pending);

        Livewire::test(BookingTrackingWidget::class)
            ->assertSee('Lihat Rincian Booking')
            ->assertSee($this->card($booking)['detailUrl'], false);
    }

    public function test_dashboard_shows_the_widget(): void
    {
        $this->get('/admin')->assertOk()->assertSee('Booking aktif');
    }

    public function test_only_active_bookings_are_listed_and_completed_ones_are_not(): void
    {
        $pending = $this->booking(BookingStatus::Pending);
        $confirmed = $this->booking(BookingStatus::Confirmed);
        $washing = $this->booking(BookingStatus::InProgress);
        $done = $this->booking(BookingStatus::Completed);

        Livewire::test(BookingTrackingWidget::class)
            ->assertSee($pending->code)
            ->assertSee($confirmed->code)
            ->assertSee($washing->code)
            ->assertDontSee($done->code);
    }

    public function test_steps_turn_green_up_to_the_current_status_and_stay_gray_after(): void
    {
        $pending = $this->booking(BookingStatus::Pending);
        $confirmed = $this->booking(BookingStatus::Confirmed);
        $washing = $this->booking(BookingStatus::InProgress);

        $this->assertSame(['done', 'todo', 'todo', 'todo'], $this->states($pending));
        $this->assertSame(['done', 'done', 'todo', 'todo'], $this->states($confirmed));
        $this->assertSame(['done', 'done', 'done', 'todo'], $this->states($washing));
    }

    public function test_step_time_comes_from_the_status_log(): void
    {
        $booking = $this->booking(BookingStatus::Confirmed);
        $this->log($booking, null, 'pending', $this->customer, 90);
        $this->log($booking, 'pending', 'confirmed', $this->staff, 30);

        $cards = Livewire::test(BookingTrackingWidget::class)->viewData('cards');
        $steps = $cards->first()['steps'];

        $this->assertNotNull($steps[0]['time']);
        $this->assertNotNull($steps[1]['time']);
        $this->assertNull($steps[2]['time']);
        $this->assertNull($steps[3]['time']);
    }

    public function test_cancelled_today_is_red_with_the_reason(): void
    {
        $booking = $this->booking(BookingStatus::Cancelled, 'Pelanggan berhalangan hadir');
        $this->log($booking, null, 'pending', $this->customer, 60);
        $this->log($booking, 'pending', 'cancelled', $this->customer, 10);

        $this->assertSame(['cancelled', 'todo', 'todo', 'todo'], $this->states($booking));

        Livewire::test(BookingTrackingWidget::class)
            ->assertSee('Dibatalkan')
            ->assertSee('Alasan: Pelanggan berhalangan hadir');
    }

    public function test_cancelled_after_confirmation_keeps_both_reached_steps_red(): void
    {
        $booking = $this->booking(BookingStatus::Cancelled, 'Jadwal diganti');
        $this->log($booking, null, 'pending', $this->customer, 90);
        $this->log($booking, 'pending', 'confirmed', $this->staff, 60);
        $this->log($booking, 'confirmed', 'cancelled', $this->staff, 5);

        $this->assertSame(['cancelled', 'cancelled', 'todo', 'todo'], $this->states($booking));
    }

    public function test_cancelled_on_another_day_is_not_listed(): void
    {
        $old = $this->booking(BookingStatus::Cancelled, 'Lama', today()->subDays(2)->toDateString());

        Livewire::test(BookingTrackingWidget::class)
            ->assertDontSee($old->code)
            ->assertSee('Tidak ada booking aktif saat ini.');
    }

    public function test_message_is_shown_when_there_are_no_bookings(): void
    {
        Livewire::test(BookingTrackingWidget::class)->assertSee('Tidak ada booking aktif saat ini.');
    }
}
