<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

trait HasMarketingUuid
{
    public static function bootHasMarketingUuid(): void
    {
        static::creating(function ($record) {
            $record->uuid ??= (string) Str::uuid();
        });
        static::updating(function ($record) {
            if ($record->isDirty('uuid')) {
                throw new \LogicException('El UUID de marketing es permanente.');
            }
        });
    }
}
