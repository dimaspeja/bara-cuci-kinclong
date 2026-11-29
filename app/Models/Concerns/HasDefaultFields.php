<?php

namespace App\Models\Concerns;

/**
 * Menyesuaikan nama kolom waktu Laravel dengan 7 Default Fields dari dosen:
 *   CompanyCode (PK), Status, IsDeleted, CreatedBy, CreatedDate, LastUpdatedBy, LastUpdatedDate
 */
trait HasDefaultFields
{
    public function getCreatedAtColumn()
    {
        return 'CreatedDate';
    }

    public function getUpdatedAtColumn()
    {
        return 'LastUpdatedDate';
    }
}
