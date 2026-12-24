<?php

namespace App\Models;

use App\Models\Concerns\HasMarketingUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BrandVersion extends Model
{
    use HasMarketingUuid;

    public const UPDATED_AT = null;

    protected $guarded = ['id', 'uuid', 'brand_id'];

    protected $casts = ['snapshot' => 'array', 'number' => 'integer'];

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
