<?php

namespace App\Http\Controllers;

use App\Models\IntegrationGrant;
use App\Models\IntegrationIdentity;
use App\Models\User;
use App\Services\IntegrationAudit;
use App\Services\IntegrationContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

final class IntegrationReadController extends Controller
{
    public function me(Request $request): JsonResponse
    {
        return $this->read($request, null);
    }

    public function context(Request $request, string $uuid): JsonResponse
    {
        return $this->read($request, $uuid);
    }

    private function read(Request $request, ?string $uuid): JsonResponse
    {
        $start = hrtime(true);
        try {
            if (! app()->environment(['testing', 'local']) && ! $request->secure()) {
                return self::error(403);
            }
            if ($request->getRealMethod() !== 'GET') {
                return self::error(405);
            }
            $header = $request->header('Authorization', '');
            $hash = preg_match('/\ABearer ([a-f0-9]{64})\z/i', $header, $matches) ? hash('sha256', $matches[1]) : null;
            $identityId = $hash ? IntegrationIdentity::where('token_hash', $hash)->value('id') : null;
            if (! $identityId) {
                return $this->unauthorized($request);
            }

            // The database cache must not open a MySQL snapshot before the brand lock.
            $limited = $this->limited('identity:'.$identityId, 'per_minute');

            return DB::transaction(function () use ($request, $start, $uuid, $hash, $identityId, $limited) {
                // Recheck the digest under the same lock used for rotation and revocation.
                $identity = IntegrationIdentity::lockForUpdate()->find($identityId);
                if (! $identity || ! hash_equals((string) $identity->token_hash, $hash)) {
                    return $this->unauthorized($request);
                }
                $owner = User::sharedLock()->find($identity->owner_id);
                $grant = null;
                if (! $identity->valid() || ! $owner?->isActive()) {
                    $response = $this->unauthorized($request);
                } elseif ($limited) {
                    $response = self::error(429);
                } else {
                    $identity->last_used_at = now();
                    $identity->save();
                    if (! $request->acceptsJson() || ! in_array($request->getContent(), ['', '[]', '{}'], true)
                        || ($uuid === null ? $request->query->count() !== 0 :
                            (! Str::isUuid($uuid) || $request->query->all() !== ['purpose' => IntegrationGrant::PURPOSE]))) {
                        $response = self::error(422);
                    } elseif ($uuid === null) {
                        $response = response()->json($identity->only(['uuid', 'instance', 'destination']));
                    } else {
                        $grant = $identity->grants()->where('brand_uuid', $uuid)->whereNull('revoked_at')
                            ->where('operation', IntegrationGrant::OPERATION)->where('purpose', IntegrationGrant::PURPOSE)
                            ->where('destination', $identity->destination)->where('expires_at', '>', now())->sharedLock()->first();
                        $review = $grant ? app(IntegrationContext::class)->inspect($identity, $grant) : ['status' => 404];
                        $response = $review['status'] === 200 ? response()->json($review['projection']) : self::error($review['status']);
                    }
                }
                IntegrationAudit::record($identity, $uuid ? IntegrationGrant::OPERATION : 'identity.read',
                    $response->status(), $start, $grant);

                return $response->header('Cache-Control', 'private, no-store');
            }, 3);
        } catch (\Throwable) {
            return self::error(500);
        }
    }

    private function limited(string $key, string $setting): bool
    {
        return RateLimiter::hit('integration:'.$key, 60) > max(1, (int) config('integrations.'.$setting));
    }

    private function unauthorized(Request $request): JsonResponse
    {
        return self::error($this->limited('anonymous:'.$request->ip(), 'anonymous_per_minute') ? 429 : 401);
    }

    public static function error(int $status): JsonResponse
    {
        $code = match ($status) {
            401 => 'unauthenticated', 403 => 'forbidden', 404 => 'not_found', 405 => 'method_not_allowed',
            409 => 'approval_required', 422 => 'invalid_parameters', 429 => 'rate_limited', default => 'internal_error',
        };
        $response = response()->json(['error' => $code], $status, ['Cache-Control' => 'private, no-store']);
        if ($status === 401) {
            $response->header('WWW-Authenticate', 'Bearer');
        }
        if ($status === 429) {
            $response->header('Retry-After', '60');
        }

        return $response;
    }
}
