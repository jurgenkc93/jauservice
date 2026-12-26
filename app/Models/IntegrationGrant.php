<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class IntegrationGrant extends Model
{
    use Concerns\HasMarketingUuid;

    public const PURPOSE = 'memory';

    public const OPERATION = 'context.read';

    protected $casts = ['expires_at' => 'datetime', 'revoked_at' => 'datetime', 'approved_at' => 'datetime'];

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'brand_uuid', 'uuid');
    }

    public function permits(IntegrationIdentity $identity): bool
    {
        return $this->identity_id === $identity->id && $this->purpose === self::PURPOSE
            && $this->operation === self::OPERATION && $this->destination === $identity->destination
            && ! $this->revoked_at && $this->expires_at->isFuture();
    }

    public function approved(IntegrationIdentity $identity, array $projection): bool
    {
        return $this->approved_at && $this->approved_by === $identity->owner_id
            && $this->approved_hash === $projection['source_hash'];
    }
}
