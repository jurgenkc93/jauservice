<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BusinessProject extends Model
{
    protected $guarded = ['id'];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function brands(): HasMany
    {
        return $this->hasMany(Brand::class, 'project_id');
    }

    protected function casts(): array
    {
        return ['content'=>'array', 'client_id'=>'integer'];
    }
}
