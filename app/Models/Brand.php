<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Brand extends Model
{
    use Concerns\HasMarketingUuid;

    public const STATES = ['draft' => 'Borrador', 'active' => 'Activa', 'archived' => 'Archivada'];

    protected $fillable = ['name', 'profile', 'guidelines', 'status'];

    protected $casts = ['profile' => 'array', 'guidelines' => 'array', 'revision' => 'integer'];

    public function project(): BelongsTo
    {
        return $this->belongsTo(BusinessProject::class, 'project_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(BrandMember::class);
    }

    public function audiences(): HasMany
    {
        return $this->hasMany(BrandAudience::class)->orderBy('id');
    }

    public function assets(): HasMany
    {
        return $this->hasMany(BrandAsset::class)->latest('id');
    }

    public function logo(): HasOne
    {
        return $this->hasOne(BrandAsset::class)->where('in_identity', true)->where('type', 'logo')->latest('id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(BrandVersion::class)->latest('number');
    }

    public function preferences(): HasMany
    {
        return $this->hasMany(BrandPreference::class)->latest('id');
    }

    public function policies(): HasMany
    {
        return $this->hasMany(BrandAiPolicy::class)->latest('revision');
    }

    public function controls(): array
    {
        return ($this->policies()->first()?->settings ?? []) + BrandAiPolicy::defaults();
    }

    public function today(): string
    {
        $zone = $this->profile['general']['timezone'] ?? 'America/Mexico_City';

        return now(in_array($zone, timezone_identifiers_list(), true) ? $zone : 'America/Mexico_City')->toDateString();
    }

    public function scopeVisibleTo(Builder $query, User $actor): Builder
    {
        return $query->whereHas('project.owner', fn ($q) => $q->where('is_blocked', false))
            ->where(fn ($q) => $q->whereHas('project', fn ($p) => $p->where('user_id', $actor->id))
                ->orWhereHas('members', fn ($m) => $m->where('user_id', $actor->id)));
    }
}
