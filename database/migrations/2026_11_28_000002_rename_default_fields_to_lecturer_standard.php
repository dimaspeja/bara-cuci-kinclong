<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menyamakan nama dan tipe 7 Default Fields dengan ketentuan dosen:
 *
 *   CompanyCode (PK)  -> tetap kolom "id" (PK angka, supaya login dan relasi antar tabel aman)
 *   Status            tinyint, null
 *   IsDeleted         tinyint, null
 *   CreatedBy         varchar(32), null
 *   CreatedDate       datetime, null
 *   LastUpdatedBy     varchar(32), null
 *   LastUpdatedDate   datetime, null
 *
 * Catatan: tabel bookings dan wash_jobs sudah punya kolom "status" untuk alur kerja.
 * MySQL tidak membedakan huruf besar/kecil pada nama kolom, jadi "Status" bentrok dengan itu.
 * Di dua tabel itu, kolom Status dari dosen tetap bernama "record_status".
 */
return new class extends Migration
{
    private array $tables = ['users', 'services', 'vehicles', 'bookings', 'wash_jobs', 'booking_status_logs'];

    private array $workflowTables = ['bookings', 'wash_jobs'];

    public function up(): void
    {
        foreach ($this->tables as $name) {
            $workflow = in_array($name, $this->workflowTables, true);

            // Langkah 1: ganti nama kolom.
            Schema::table($name, function (Blueprint $table) use ($workflow) {
                if (! $workflow) {
                    $table->renameColumn('status', 'status_tmp'); // dua langkah: ganti huruf besar/kecil saja
                }
                $table->renameColumn('is_deleted', 'IsDeleted');
                $table->renameColumn('created_by', 'CreatedBy');
                $table->renameColumn('updated_by', 'LastUpdatedBy');
                $table->renameColumn('created_at', 'CreatedDate');
                $table->renameColumn('updated_at', 'LastUpdatedDate');
            });

            if (! $workflow) {
                Schema::table($name, function (Blueprint $table) {
                    $table->renameColumn('status_tmp', 'Status');
                });
            }

            // Langkah 2: sesuaikan tipe data.
            $statusColumn = $workflow ? 'record_status' : 'Status';

            Schema::table($name, function (Blueprint $table) use ($name, $statusColumn) {
                $table->tinyInteger($statusColumn)->nullable()->default(1)->change();
                $table->tinyInteger('IsDeleted')->nullable()->default(0)->change();
                $table->string('CreatedBy', 32)->nullable()->change();
                $table->string('LastUpdatedBy', 32)->nullable()->change();

                if ($name === 'booking_status_logs') {
                    $table->dateTime('CreatedDate')->nullable()->useCurrent()->change();
                } else {
                    $table->dateTime('CreatedDate')->nullable()->change();
                }
                $table->dateTime('LastUpdatedDate')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $name) {
            $workflow = in_array($name, $this->workflowTables, true);
            $statusColumn = $workflow ? 'record_status' : 'Status';

            Schema::table($name, function (Blueprint $table) use ($name, $statusColumn) {
                $table->unsignedTinyInteger($statusColumn)->nullable(false)->default(1)->change();
                $table->unsignedTinyInteger('IsDeleted')->nullable(false)->default(0)->change();
                $table->unsignedBigInteger('CreatedBy')->nullable()->change();
                $table->unsignedBigInteger('LastUpdatedBy')->nullable()->change();

                if ($name === 'booking_status_logs') {
                    $table->timestamp('CreatedDate')->useCurrent()->change();
                } else {
                    $table->timestamp('CreatedDate')->nullable()->change();
                }
                $table->timestamp('LastUpdatedDate')->nullable()->change();
            });

            Schema::table($name, function (Blueprint $table) use ($workflow) {
                if (! $workflow) {
                    $table->renameColumn('Status', 'status_tmp');
                }
                $table->renameColumn('IsDeleted', 'is_deleted');
                $table->renameColumn('CreatedBy', 'created_by');
                $table->renameColumn('LastUpdatedBy', 'updated_by');
                $table->renameColumn('CreatedDate', 'created_at');
                $table->renameColumn('LastUpdatedDate', 'updated_at');
            });

            if (! $workflow) {
                Schema::table($name, function (Blueprint $table) {
                    $table->renameColumn('status_tmp', 'status');
                });
            }
        }
    }
};
