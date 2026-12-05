<?php

namespace App\Providers;

use App\Models\Booking;
use App\Models\BookingStatusLog;
use App\Models\Service;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WashJob;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

/**
 * Mengisi dan menjaga 7 Default Fields di semua tabel utama:
 *  - CreatedBy / LastUpdatedBy terisi otomatis dari pengguna yang login
 *  - data yang IsDeleted = 1 tidak tampil di query biasa
 *  - delete() tidak menghapus baris, hanya mengubah IsDeleted menjadi 1
 */
class DefaultFieldsServiceProvider extends ServiceProvider
{
    /** Tabel anak yang masih memakai data ini (meniru aturan RESTRICT di database). */
    private const DEPENDENTS = [
        User::class => [['vehicles', 'user_id'], ['bookings', 'user_id']],
        Service::class => [['bookings', 'service_id']],
        Vehicle::class => [['bookings', 'vehicle_id']],
        Booking::class => [['wash_jobs', 'booking_id'], ['booking_status_logs', 'booking_id']],
    ];

    public function boot(): void
    {
        $models = [User::class, Service::class, Vehicle::class, Booking::class, WashJob::class, BookingStatusLog::class];

        foreach ($models as $class) {
            $class::addGlobalScope('not_deleted', function (Builder $query) {
                $query->where($query->getModel()->getTable().'.IsDeleted', 0);
            });

            $class::creating(function (Model $model) {
                $userId = auth()->id();
                if ($userId !== null) {
                    $model->CreatedBy ??= $userId;
                    $model->LastUpdatedBy ??= $userId;
                }
                if ($model instanceof BookingStatusLog && $model->LastUpdatedDate === null) {
                    $model->LastUpdatedDate = now()->toDateTimeString();
                }
            });

            $class::updating(function (Model $model) {
                $userId = auth()->id();
                if ($userId !== null && ! $model->isDirty('LastUpdatedBy')) {
                    $model->LastUpdatedBy = $userId;
                }
            });

            $class::deleting(function (Model $model) {
                foreach (self::DEPENDENTS[$model::class] ?? [] as [$table, $column]) {
                    if (DB::table($table)->where($column, $model->getKey())->exists()) {
                        throw new DomainException('Data ini masih dipakai di tabel '.$table.' dan tidak bisa dihapus.');
                    }
                }

                // Hapus lunak: tandai saja, jangan hapus barisnya.
                $model->forceFill(['IsDeleted' => 1])->save();

                return false;
            });
        }
    }
}
