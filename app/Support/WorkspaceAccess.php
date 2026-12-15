<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WorkspaceAccess
{
    public static function canRead(int $user, int $owner): bool
    {
        if ($user === $owner) return true;
        return User::whereKey($owner)->where('is_blocked', false)->exists()
            && DB::table('business_collaborators as c')->join('business_projects as p', 'p.id', '=', 'c.project_id')
                ->where('p.user_id', $owner)->where('c.user_id', $user)->exists();
    }

    public static function owner(Request $r): int
    {
        $user = (int) $r->user()->id;
        $explicit = $r->header('X-Workspace-Owner', $r->query('workspace_owner'));
        if ($explicit !== null) {
            abort_unless(ctype_digit((string) $explicit) && self::canRead($user, (int) $explicit), $r->routeIs('business.image') ? 404 : 403, 'No tienes acceso a este espacio.');
            return (int) $explicit;
        }
        $owner = (int) $r->session()->get('workspace_owner', $user);
        if (!self::canRead($user, $owner)) {
            $r->session()->forget('workspace_owner');
            return $user;
        }
        return $owner;
    }

    public static function own(Request $r): int
    {
        $owner = self::owner($r);
        abort_unless($owner === (int) $r->user()->id, 403, 'Solo el propietario puede administrar este espacio.');
        return $owner;
    }

    public static function spaces(User $user): array
    {
        $ids = DB::table('business_collaborators as c')->join('business_projects as p', 'p.id', '=', 'c.project_id')
            ->where('c.user_id', $user->id)->pluck('p.user_id');
        return User::where(fn ($q) => $q->whereKey($user->id)->orWhereIn('id', $ids))
            ->where('is_blocked', false)->orderBy('name')->get()->map(fn ($u) => [
                'id' => $u->id, 'name' => $u->id === $user->id ? 'Mi espacio' : 'Proyectos de '.$u->name,
            ])->all();
    }

    public static function person(User $user): array
    {
        return ['id' => (string) $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $user->accessRole()];
    }

    public static function businessIds(int $actor, int $owner): array
    {
        $q = DB::table('business_projects as p')->where('p.user_id', $owner);
        if ($actor !== $owner) $q->join('business_collaborators as c', 'c.project_id', '=', 'p.id')->where('c.user_id', $actor);
        return $q->pluck('p.client_id')->map(fn ($id) => (int) $id)->all();
    }

    public static function canReadBusiness(int $actor, int $owner, ?int $business): bool
    {
        return $actor === $owner || ($business !== null && in_array($business, self::businessIds($actor, $owner), true));
    }

    public static function project(int $actor, int $owner, int $business): object
    {
        $p = DB::table('business_projects')->where('user_id', $owner)->where('client_id', $business)->first();
        abort_unless($p && self::canReadBusiness($actor, $owner, $business), 404, 'No tienes acceso a este negocio o trabajo.');
        return $p;
    }

    public static function members(int $owner, ?int $business = null, ?int $actor = null): array
    {
        $q = DB::table('business_collaborators as c')->join('business_projects as p', 'p.id', '=', 'c.project_id')->where('p.user_id', $owner);
        if ($business !== null) $q->where('p.client_id', $business);
        if ($actor !== null && $actor !== $owner) $q->whereIn('p.client_id', self::businessIds($actor, $owner));
        $ids = $q->pluck('c.user_id');
        return User::where(fn ($q) => $q->whereKey($owner)->orWhereIn('id', $ids))
            ->where('is_blocked', false)->orderBy('name')->get()->map(fn ($u) => self::person($u))->all();
    }

}
