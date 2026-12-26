<?php

namespace App\Services;

use App\Models\IntegrationGrant;
use App\Models\IntegrationIdentity;
use Illuminate\Support\Facades\DB;

final class IntegrationAudit
{
    public static function record(IntegrationIdentity $identity, string $operation, int $status, int $start,
        ?IntegrationGrant $grant = null, ?int $actor = null): void
    {
        DB::table('integration_events')->insert([
            'identity_id' => $identity->id, 'actor_id' => $actor, 'grant_uuid' => $grant?->uuid,
            'operation' => $operation, 'status' => $status, 'created_at' => now(),
            'request_id' => request()->attributes->get('request_id'),
            'duration_ms' => (int) ((hrtime(true) - $start) / 1000000),
        ]);
    }
}
