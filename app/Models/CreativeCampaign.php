<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class CreativeCampaign extends Model
{
    use Concerns\HasMarketingUuid;

    // The original table and UUIDs remain the unit of work for creative jobs.
    public function marketingCampaign(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(MarketingCampaign::class);
    }

    protected $guarded = ['id'];

    protected $hidden = ['token_hash', 'service'];

    protected $casts = ['brief' => 'array', 'cards' => 'array', 'expires_at' => 'datetime', 'revision' => 'integer'];
}
