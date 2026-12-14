<?php

namespace App\Models\Concerns;

use App\Support\SyncKey;
use Illuminate\Support\Facades\Schema;

/** Immutable cross-environment identity used by settings export/import. */
trait HasSyncKey
{
    /** Tables known to have the column (older migrations run before it exists, so check lazily). */
    private static array $syncKeyReady = [];

    public static function bootHasSyncKey(): void
    {
        static::creating(function ($model) {
            $table = $model->getTable();
            self::$syncKeyReady[$table] ??= Schema::hasColumn($table, 'sync_key') ?: null;
            if (self::$syncKeyReady[$table] && empty($model->sync_key)) {
                $model->sync_key = SyncKey::random();
            }
        });
    }
}
