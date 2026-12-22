<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Instance-level protection. Query builder, bulk updates and raw SQL bypass
 * model events; later services and database privileges must forbid those paths.
 */
trait AppendOnly
{
    public static function bootAppendOnly(): void
    {
        static::updating(static function (Model $model): void {
            throw new LogicException($model->getTable().' is append-only.');
        });

        static::deleting(static function (Model $model): void {
            throw new LogicException($model->getTable().' is append-only.');
        });
    }
}
