<?php

namespace App\Policies;

use App\Models\Brand;
use App\Models\BrandMember;
use App\Models\BusinessProject;
use App\Models\User;

class BrandPolicy
{
    public function integrations(User $user): bool
    {
        return $user->isActive() && Brand::whereHas('project', fn ($query) => $query->where('user_id', $user->id))->exists();
    }

    public function integrate(User $user, Brand $brand): bool
    {
        return $user->isActive() && $brand->status === 'active'
            && $brand->project()->sharedLock()->value('user_id') === $user->id;
    }

    public function view(User $user, Brand $brand): bool
    {
        return $user->isActive() && Brand::visibleTo($user)->whereKey($brand->id)->exists();
    }

    public function create(User $user, BusinessProject $project): bool
    {
        if (! $user->isActive() || ! $project->owner?->isActive()) {
            return false;
        }

        return $project->user_id == $user->id || BrandMember::where('user_id', $user->id)
            ->whereHas('brand', fn ($q) => $q->where('project_id', $project->id)->where('status', '!=', 'archived'))
            ->get()->contains(fn ($m) => in_array('create', $m->permissions, true));
    }

    private function allows(User $user, Brand $brand, string $ability): bool
    {
        if (! $this->view($user, $brand)) {
            return false;
        }

        return $brand->project->user_id == $user->id
            || in_array($ability, $brand->members()->where('user_id', $user->id)->first()?->permissions ?? [], true);
    }

    public function update(User $user, Brand $brand): bool
    {
        return $brand->status !== 'archived' && $this->allows($user, $brand, 'update');
    }

    public function assets(User $user, Brand $brand): bool
    {
        return $brand->status !== 'archived' && $this->allows($user, $brand, 'assets');
    }

    public function members(User $user, Brand $brand): bool
    {
        return $this->allows($user, $brand, 'members');
    }

    public function archive(User $user, Brand $brand): bool
    {
        return $this->allows($user, $brand, 'archive');
    }

    public function versions(User $user, Brand $brand): bool
    {
        return $this->allows($user, $brand, 'versions');
    }

    public function restoreVersion(User $user, Brand $brand): bool
    {
        return $brand->status !== 'archived' && $this->allows($user, $brand, 'restoreVersion');
    }

    public function preferences(User $user, Brand $brand): bool
    {
        return $this->allows($user, $brand, 'preferences');
    }

    public function approve(User $user, Brand $brand): bool
    {
        return $this->allows($user, $brand, 'approve');
    }

    public function policies(User $user, Brand $brand): bool
    {
        return $this->allows($user, $brand, 'policies');
    }

    public function restoreAsset(User $user, Brand $brand): bool
    {
        return $brand->status !== 'archived' && $this->allows($user, $brand, 'restoreAsset');
    }

    public function storage(User $user, Brand $brand): bool
    {
        return $this->allows($user, $brand, 'storage');
    }

    public function contexts(User $user, Brand $brand): bool
    {
        return $brand->status !== 'archived' && $this->allows($user, $brand, 'contexts');
    }

    public function memory(User $user, Brand $brand): bool
    {
        return $this->allows($user, $brand, 'memory');
    }

    public function syncMemory(User $user, Brand $brand): bool
    {
        return $this->memory($user, $brand) && $this->contexts($user, $brand)
            && $this->allows($user, $brand, 'syncMemory');
    }

    // A delegated manager cannot promote themselves, modify peers or grant powers they lack.
    public function grant(User $user, Brand $brand, int $target, array $requested): bool
    {
        if ($user->id === $target || $brand->project->user_id == $target || ! $this->members($user, $brand)) {
            return false;
        }
        if ($brand->project->user_id == $user->id) {
            return true;
        }
        $current = $brand->members()->where('user_id', $target)->first()?->permissions ?? [];
        $mine = $brand->members()->where('user_id', $user->id)->first()?->permissions ?? [];

        return ! array_diff([...$current, ...$requested], array_intersect($mine, ['update', 'assets']));
    }
}
