<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;

class Audit
{
    public static function write(string $event,array $context=[],string $level='info'): void
    {
        if (!config('audit.enabled',true)) return;
        $request = app()->bound('request') ? request() : null;
        // Explicit metadata only: never log request/response bodies, headers, names or exception messages.
        $allowed = ['actor_id','target_user_id','tree_id','person_id','asset_id','business_id','revision','status','duration_ms','route','method',
            'outcome','exception_type','error_code','entity','created','updated','removed','count','pending_count','skipped',
            'email_sent','replayed','command','exit_code','page','page_id','correlation_id','action','resource','line','source'];
        $safe = array_intersect_key($context,array_flip($allowed));
        $safe = array_filter($safe,fn ($v) => is_scalar($v) || $v === null);
        if (!array_key_exists('actor_id',$safe)) {
            $safe['actor_id']=$request?->attributes->get('audit_actor_id');
            if ($safe['actor_id'] === null && $request?->hasSession()) {
                // Logging must not trigger a new authentication/database lookup, especially after a DB failure.
                try {
                    $guard=\Illuminate\Support\Facades\Auth::guard();
                    if ($guard->hasUser()) $safe['actor_id']=$guard->id();
                } catch (\Throwable) { /* Preserve the original response even if authentication is unavailable. */ }
            }
        }
        $safe['request_id']=$request?->attributes->get('request_id');
        try { Log::channel('audit')->log($level,$event,$safe); }
        catch (\Throwable) {
            // A logging filesystem/transport failure must not repeat or roll back a completed operation.
            error_log(json_encode(['event'=>'audit.transport_failed','original_event'=>$event]+$safe));
        }
    }

    public static function changes(string $entity,array $before,array $after,array $context=[]): void
    {
        $old = collect($before)->keyBy('id'); $new = collect($after)->keyBy('id');
        $created = $updated = $removed = 0;
        foreach ($new as $id=>$row) {
            if (!$old->has($id)) $created++;
            elseif ($old[$id] != $row) $updated++;
        }
        foreach ($old as $id=>$row) if (!$new->has($id)) $removed++;
        if ($created || $updated || $removed) self::write($entity.'.changed',
            ['entity'=>$entity,'created'=>$created,'updated'=>$updated,'removed'=>$removed]+$context);
    }

    public static function resource(?string $url): ?string
    {
        if (!$url) return null;
        $path = parse_url($url,PHP_URL_PATH);
        if (!is_string($path) || !preg_match('#^/(?:js|css|vendor|img)/[a-zA-Z0-9_./-]+\.(?:css|js|mjs|wasm|png|jpg|jpeg|webp|svg|woff2?)$#',$path)
            || str_contains($path,'..')) return null;
        // Only known public files, so a client cannot smuggle arbitrary content into logs via a filename.
        return is_file(public_path(ltrim($path,'/'))) ? $path : '[missing-public-resource]';
    }
}
