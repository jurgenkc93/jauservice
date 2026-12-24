<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BrandAudience extends Model
{
    use Concerns\HasMarketingUuid;

    protected $fillable = ['name', 'profile'];

    protected $casts = ['profile' => 'array'];

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }
}
