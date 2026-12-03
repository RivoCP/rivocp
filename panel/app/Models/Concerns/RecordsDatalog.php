<?php

namespace App\Models\Concerns;

use App\Services\DatalogService;
use Illuminate\Database\Eloquent\Model;

/**
 * Automatically records Eloquent create/update/delete events into ISPConfig's
 * `sys_datalog` table so the `server/` daemon applies changes to system services.
 */
trait RecordsDatalog
{
    public static function bootRecordsDatalog(): void
    {
        static::created(function (Model $model): void {
            app(DatalogService::class)->record(
                table: $model->getTable(),
                action: 'INSERT',
                primaryField: $model->getKeyName(),
                primaryId: $model->getKey(),
                oldRecord: [],
                newRecord: $model->getAttributes(),
            );
        });

        static::updated(function (Model $model): void {
            if (! $model->wasChanged()) {
                return;
            }

            app(DatalogService::class)->record(
                table: $model->getTable(),
                action: 'UPDATE',
                primaryField: $model->getKeyName(),
                primaryId: $model->getKey(),
                oldRecord: $model->getOriginal(),
                newRecord: $model->getAttributes(),
            );
        });

        static::deleted(function (Model $model): void {
            app(DatalogService::class)->record(
                table: $model->getTable(),
                action: 'DELETE',
                primaryField: $model->getKeyName(),
                primaryId: $model->getKey(),
                oldRecord: $model->getOriginal(),
                newRecord: [],
            );
        });
    }
}
