<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class IntegrationIdentity extends Model
{
    use Concerns\HasMarketingUuid;

    public const INSTANCES = ['hostinger' => 'n8n Hostinger', 'local' => 'n8n Local'];

    protected $hidden = ['token_hash'];

    protected $casts = ['active' => 'boolean', 'expires_at' => 'datetime', 'revoked_at' => 'datetime', 'last_used_at' => 'datetime'];

    public function grants(): HasMany
    {
        return $this->hasMany(IntegrationGrant::class, 'identity_id');
    }

    public function currentGrants(): HasMany
    {
        return $this->grants()->whereNull('revoked_at')->where('expires_at', '>', now())
            ->where('operation', IntegrationGrant::OPERATION)->where('purpose', IntegrationGrant::PURPOSE)
            ->where('destination', $this->destination);
    }

    public function valid(): bool
    {
        return $this->active && isset(self::INSTANCES[$this->instance]) && $this->destination === 'external'
            && $this->token_hash && ! $this->revoked_at && $this->expires_at?->isFuture();
    }

    public function issue(int $days): string
    {
        $token = bin2hex(random_bytes(32));
        $this->token_hash = hash('sha256', $token);
        $this->expires_at = now()->addDays($days);
        $this->revoked_at = null;
        $this->last_used_at = null;
        $this->save();

        return $token;
    }
}
