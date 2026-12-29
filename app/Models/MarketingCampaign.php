<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class MarketingCampaign extends Model
{
    use Concerns\HasMarketingUuid;

    protected $fillable = ['brand_id', 'owner_id', 'strategy'];

    protected $casts = ['strategy' => 'array'];

    public function grids(): HasMany
    {
        return $this->hasMany(CreativeCampaign::class);
    }
}
