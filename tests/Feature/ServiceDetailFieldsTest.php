<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Resources\ServiceResource\Pages\CreateService;
use App\Models\Service;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

/** CRUD 3: 7 field tambahan pada tabel services. */
class ServiceDetailFieldsTest extends TestCase
{
    use RefreshDatabase;

    private function service(string $name, array $extra = []): Service
    {
        return Service::create(array_merge([
            'name' => $name,
            'description' => 'Deskripsi '.$name,
            'price' => 50000,
            'duration_minutes' => 45,
            'is_active' => true,
        ], $extra));
    }

    private function actAsAdmin(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
    }

    public function test_tujuh_kolom_tambahan_ada(): void
    {
        $this->assertTrue(Schema::hasColumns('services', [
            'category', 'vehicle_type', 'short_description', 'includes',
            'badge', 'is_featured', 'sort_order',
        ]));
    }

    public function test_nilai_bawaan(): void
    {
        $service = $this->service('Cuci Reguler')->fresh();

        $this->assertSame('cuci', $service->category);
        $this->assertSame('semua', $service->vehicle_type);
        $this->assertFalse($service->is_featured);
        $this->assertSame(0, $service->sort_order);
        $this->assertNull($service->short_description);
    }

    public function test_admin_bisa_membuat_layanan_dengan_semua_field(): void
    {
        $this->actAsAdmin();

        Livewire::test(CreateService::class)
            ->fillForm([
                'name' => 'Detailing Interior',
                'price' => 150000,
                'duration_minutes' => 90,
                'category' => 'detailing',
                'vehicle_type' => 'suv',
                'short_description' => 'Interior bersih total',
                'includes' => "Vakum jok\nPoles dashboard",
                'badge' => 'Terlaris',
                'is_featured' => true,
                'sort_order' => 3,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $service = Service::where('name', 'Detailing Interior')->firstOrFail();
        $this->assertSame('detailing', $service->category);
        $this->assertSame('suv', $service->vehicle_type);
        $this->assertSame('Terlaris', $service->badge);
        $this->assertTrue($service->is_featured);
        $this->assertSame(3, $service->sort_order);
        $this->assertSame(['Vakum jok', 'Poles dashboard'], $service->includesList());
    }

    public function test_validasi_field_tambahan(): void
    {
        $this->actAsAdmin();

        Livewire::test(CreateService::class)
            ->fillForm([
                'name' => 'Layanan X',
                'price' => 1000,
                'duration_minutes' => 30,
                'category' => 'cuci',
                'vehicle_type' => 'semua',
                'short_description' => str_repeat('a', 161),
                'badge' => str_repeat('b', 31),
                'sort_order' => 1000,
            ])
            ->call('create')
            ->assertHasFormErrors(['short_description', 'badge', 'sort_order']);

        Livewire::test(CreateService::class)
            ->fillForm([
                'name' => 'Layanan Y',
                'price' => 1000,
                'duration_minutes' => 30,
                'category' => 'cuci',
                'vehicle_type' => 'semua',
                'sort_order' => -1,
            ])
            ->call('create')
            ->assertHasFormErrors(['sort_order']);
    }

    public function test_halaman_layanan_publik_menampilkan_field_baru(): void
    {
        $this->service('Cuci Premium', [
            'badge' => 'Terlaris',
            'short_description' => 'Ringkasan premium',
            'includes' => "Cuci eksterior\nVakum interior",
        ]);

        $this->get('/services')
            ->assertOk()
            ->assertSee('Terlaris')
            ->assertSee('Ringkasan premium')
            ->assertSee('Cuci eksterior')
            ->assertSee('Vakum interior');
    }

    public function test_filter_kategori_di_halaman_layanan(): void
    {
        $this->service('Cuci Biasa', ['category' => 'cuci']);
        $this->service('Poles Body', ['category' => 'detailing']);

        $this->get('/services?kategori=detailing')
            ->assertOk()
            ->assertSee('Poles Body')
            ->assertDontSee('Cuci Biasa');

        // kategori tidak dikenal diabaikan -> tampil semua
        $this->get('/services?kategori=ngawur')
            ->assertSee('Poles Body')
            ->assertSee('Cuci Biasa');
    }

    public function test_beranda_hanya_menampilkan_layanan_pilihan_jika_ada(): void
    {
        $this->service('Layanan Biasa');
        $this->service('Layanan Unggulan', ['is_featured' => true]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Layanan Unggulan')
            ->assertDontSee('Layanan Biasa');
    }

    public function test_beranda_menampilkan_semua_jika_belum_ada_yang_dipilih(): void
    {
        $this->service('Layanan A');
        $this->service('Layanan B');

        $this->get('/')
            ->assertSee('Layanan A')
            ->assertSee('Layanan B');
    }

    public function test_urutan_tampil_mengikuti_sort_order(): void
    {
        $this->service('Murah Belakangan', ['price' => 10000, 'sort_order' => 5]);
        $this->service('Mahal Duluan', ['price' => 90000, 'sort_order' => 1]);

        $this->get('/services')->assertSeeInOrder(['Mahal Duluan', 'Murah Belakangan']);
    }
}
