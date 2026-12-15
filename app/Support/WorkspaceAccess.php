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
            && DB::table('workspace_collaborators')->where('owner_id', $owner)->where('user_id', $user)->exists();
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
        $ids = DB::table('workspace_collaborators')->where('user_id', $user->id)->pluck('owner_id');
        return User::where(fn ($q) => $q->whereKey($user->id)->orWhereIn('id', $ids))
            ->where('is_blocked', false)->orderBy('name')->get()->map(fn ($u) => [
                'id' => $u->id, 'name' => $u->id === $user->id ? 'Mi espacio' : 'Espacio de '.$u->name,
            ])->all();
    }

    public static function person(User $user): array
    {
        return ['id' => (string) $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $user->accessRole()];
    }

    public static function members(int $owner): array
    {
        $ids = DB::table('workspace_collaborators')->where('owner_id', $owner)->pluck('user_id');
        return User::where(fn ($q) => $q->whereKey($owner)->orWhereIn('id', $ids))
            ->where('is_blocked', false)->orderBy('name')->get()->map(fn ($u) => self::person($u))->all();
    }

    public static function sharedTree(Request $r, int $tree): bool
    {
        $owner = DB::table('family_trees')->where('id', $tree)->value('owner_id');
        return $owner && (int) $owner !== (int) $r->user()->id && self::canRead((int) $r->user()->id, (int) $owner);
    }
}
