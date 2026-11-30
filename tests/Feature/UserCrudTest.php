<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Resources\UserResource\Pages\CreateUser;
use App\Filament\Resources\UserResource\Pages\EditUser;
use App\Filament\Resources\UserResource\Pages\ListUsers;
use App\Models\Service;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\BookingService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

/** CRUD 3 (bagian 2): Pengguna, data master akun yang dikelola Admin di panel /admin. */
class UserCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->admin = User::factory()->create(['role' => UserRole::Admin, 'name' => 'Admin Utama']);
        $this->actingAs($this->admin);
    }

    private function user(UserRole $role, array $attrs = []): User
    {
        return User::factory()->create(array_merge(['role' => $role], $attrs));
    }

    /** Membuat pelanggan yang sudah punya kendaraan dan booking. */
    private function customerWithBooking(): User
    {
        $customer = $this->user(UserRole::Customer);
        $vehicle = Vehicle::create([
            'user_id' => $customer->id,
            'plate_number' => 'B 4321 TES',
            'type' => 'car',
            'brand' => 'Honda',
            'color' => 'Putih',
            'year' => 2021,
        ]);
        $service = Service::create([
            'name' => 'Cuci Reguler',
            'description' => 'Cuci biasa',
            'price' => 50000,
            'duration_minutes' => 45,
            'is_active' => true,
        ]);

        app(BookingService::class)->create($customer, [
            'service_id' => $service->id,
            'vehicle_id' => $vehicle->id,
            'booking_date' => now()->addDay()->toDateString(),
            'start_time' => '09:00',
        ]);

        return $customer;
    }

    // ---------- CREATE ----------

    public function test_admin_can_create_staff_and_default_fields_are_filled(): void
    {
        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Andi Staff',
                'email' => 'andi@barakinclong.test',
                'phone' => '0812-3456-7890',
                'role' => UserRole::Staff->value,
                'password' => 'rahasia123',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $andi = User::where('email', 'andi@barakinclong.test')->firstOrFail();

        $this->assertSame(UserRole::Staff, $andi->role);
        $this->assertTrue(Hash::check('rahasia123', $andi->password));
        $this->assertNotSame('rahasia123', $andi->password);
        $this->assertDatabaseHas('users', [
            'id' => $andi->id,
            'IsDeleted' => 0,
            'CreatedBy' => (string) $this->admin->id,
            'LastUpdatedBy' => (string) $this->admin->id,
        ]);
    }

    public function test_create_requires_name_email_and_password(): void
    {
        Livewire::test(CreateUser::class)
            ->fillForm(['name' => '', 'email' => '', 'password' => ''])
            ->call('create')
            ->assertHasFormErrors(['name' => 'required', 'email' => 'required', 'password' => 'required']);
    }

    public function test_create_rejects_invalid_email_short_password_and_bad_phone(): void
    {
        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Budi',
                'email' => 'bukan-email',
                'phone' => 'abc123',
                'role' => UserRole::Staff->value,
                'password' => 'pendek',
            ])
            ->call('create')
            ->assertHasFormErrors(['email', 'phone', 'password']);
    }

    public function test_create_rejects_duplicate_email(): void
    {
        $this->user(UserRole::Staff, ['email' => 'sama@barakinclong.test']);

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Orang Lain',
                'email' => 'sama@barakinclong.test',
                'role' => UserRole::Staff->value,
                'password' => 'rahasia123',
            ])
            ->call('create')
            ->assertHasFormErrors(['email' => 'unique']);
    }

    // ---------- READ ----------

    public function test_list_shows_users_and_can_search_by_name_or_email(): void
    {
        $andi = $this->user(UserRole::Staff, ['name' => 'Andi Staff', 'email' => 'andi@barakinclong.test']);
        $sinta = $this->user(UserRole::Customer, ['name' => 'Sinta Dewi', 'email' => 'sinta@gmail.test']);

        Livewire::test(ListUsers::class)
            ->assertCanSeeTableRecords([$andi, $sinta])
            ->searchTable('Sinta')
            ->assertCanSeeTableRecords([$sinta])
            ->assertCanNotSeeTableRecords([$andi])
            ->searchTable('andi@barakinclong')
            ->assertCanSeeTableRecords([$andi])
            ->assertCanNotSeeTableRecords([$sinta]);
    }

    public function test_list_tabs_split_users_by_role(): void
    {
        $staff = $this->user(UserRole::Staff);
        $customer = $this->user(UserRole::Customer);

        Livewire::test(ListUsers::class)
            ->set('activeTab', 'staff')
            ->assertCanSeeTableRecords([$staff])
            ->assertCanNotSeeTableRecords([$customer, $this->admin])
            ->set('activeTab', 'customer')
            ->assertCanSeeTableRecords([$customer])
            ->assertCanNotSeeTableRecords([$staff, $this->admin])
            ->set('activeTab', 'admin')
            ->assertCanSeeTableRecords([$this->admin])
            ->assertCanNotSeeTableRecords([$staff, $customer]);
    }

    // ---------- UPDATE ----------

    public function test_admin_can_update_user_and_updated_by_is_recorded(): void
    {
        $target = $this->user(UserRole::Staff, ['name' => 'Nama Lama']);
        $other = $this->user(UserRole::Admin);
        $this->actingAs($other);

        Livewire::test(EditUser::class, ['record' => $target->getRouteKey()])
            ->fillForm(['name' => 'Nama Baru', 'phone' => '0899 1111 2222'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('users', [
            'id' => $target->id,
            'name' => 'Nama Baru',
            'phone' => '0899 1111 2222',
            'LastUpdatedBy' => (string) $other->id,
        ]);
    }

    public function test_blank_password_keeps_old_password_and_filled_password_changes_it(): void
    {
        $target = $this->user(UserRole::Staff);
        $oldHash = $target->password;

        Livewire::test(EditUser::class, ['record' => $target->getRouteKey()])
            ->fillForm(['password' => ''])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame($oldHash, $target->fresh()->password);

        Livewire::test(EditUser::class, ['record' => $target->getRouteKey()])
            ->fillForm(['password' => 'sandibaru123'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertTrue(Hash::check('sandibaru123', $target->fresh()->password));
    }

    public function test_editing_own_email_does_not_trigger_unique_error(): void
    {
        $target = $this->user(UserRole::Staff, ['email' => 'tetap@barakinclong.test']);

        Livewire::test(EditUser::class, ['record' => $target->getRouteKey()])
            ->fillForm(['name' => 'Nama Diubah'])
            ->call('save')
            ->assertHasNoFormErrors();
    }

    public function test_admin_cannot_change_own_role(): void
    {
        Livewire::test(EditUser::class, ['record' => $this->admin->getRouteKey()])
            ->assertFormFieldIsDisabled('role');
    }

    // ---------- DELETE ----------

    public function test_user_without_data_is_soft_deleted_and_cannot_log_in(): void
    {
        $staff = $this->user(UserRole::Staff, ['email' => 'berhenti@barakinclong.test']);

        Livewire::test(ListUsers::class)
            ->callTableAction('hapus', $staff)
            ->assertNotified('Pengguna dihapus.');

        // Baris tetap ada di database, hanya ditandai terhapus.
        $this->assertDatabaseHas('users', ['id' => $staff->id, 'IsDeleted' => 1]);
        $this->assertNull(User::find($staff->id));

        // Akun yang dihapus tidak bisa login lagi.
        auth()->logout();
        $this->post('/login', ['email' => 'berhenti@barakinclong.test', 'password' => 'password'])
            ->assertSessionHasErrors();
        $this->assertGuest();
    }

    public function test_user_with_vehicle_or_booking_cannot_be_deleted(): void
    {
        $customer = $this->customerWithBooking();

        Livewire::test(ListUsers::class)
            ->callTableAction('hapus', $customer)
            ->assertNotified('Pengguna tidak bisa dihapus');

        $this->assertDatabaseHas('users', ['id' => $customer->id, 'IsDeleted' => 0]);
    }

    public function test_admin_cannot_delete_own_account(): void
    {
        Livewire::test(ListUsers::class)
            ->assertTableActionHidden('hapus', $this->admin);

        $this->assertDatabaseHas('users', ['id' => $this->admin->id, 'IsDeleted' => 0]);
    }

    public function test_deleting_another_admin_still_leaves_at_least_one_admin(): void
    {
        $other = $this->user(UserRole::Admin);

        Livewire::test(ListUsers::class)
            ->callTableAction('hapus', $other)
            ->assertNotified('Pengguna dihapus.');

        $this->assertGreaterThanOrEqual(1, User::where('role', UserRole::Admin)->count());
        $this->assertNotNull(User::find($this->admin->id));
    }

    public function test_email_of_deleted_user_cannot_be_reused(): void
    {
        $staff = $this->user(UserRole::Staff, ['email' => 'lama@barakinclong.test']);
        $staff->delete();

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Pengganti',
                'email' => 'lama@barakinclong.test',
                'role' => UserRole::Staff->value,
                'password' => 'rahasia123',
            ])
            ->call('create')
            ->assertHasFormErrors(['email' => 'unique']);
    }

    // ---------- AKSES ----------

    public function test_staff_and_customer_cannot_manage_users(): void
    {
        $target = $this->user(UserRole::Staff);

        foreach ([UserRole::Staff, UserRole::Customer] as $role) {
            $this->actingAs($this->user($role));

            $this->get('/admin/users')->assertForbidden();
            $this->get('/admin/users/create')->assertForbidden();
            $this->get("/admin/users/{$target->id}/edit")->assertForbidden();
        }
    }
}
