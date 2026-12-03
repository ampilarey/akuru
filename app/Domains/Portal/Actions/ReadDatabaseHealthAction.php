<?php

namespace App\Domains\Portal\Actions;

use Illuminate\Support\Facades\DB;

/**
 * The database's two lines on the system admin's full dashboard (moved from
 * DashboardController, NEXT_WORK_PLAN H2; unchanged): whether a connection
 * opens, and the schema's size in megabytes. Each answers its quiet value
 * ("error", 0) rather than failing the page.
 */
class ReadDatabaseHealthAction
{
    public function status(): string
    {
        try {
            DB::connection()->getPdo();

            return 'healthy';
        } catch (\Exception $e) {
            return 'error';
        }
    }

    public function sizeMb(): float|int|string
    {
        try {
            $dbName = config('database.connections.mysql.database');
            $size = DB::select('
                SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb 
                FROM information_schema.TABLES 
                WHERE table_schema = ?
            ', [$dbName]);

            return $size[0]->size_mb ?? 0;
        } catch (\Exception $e) {
            return 0;
        }
    }
}
