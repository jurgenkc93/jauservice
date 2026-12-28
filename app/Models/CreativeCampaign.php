<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class CreativeCampaign extends Model
{
    use Concerns\HasMarketingUuid;

    protected $guarded = ['id'];

    protected $hidden = ['token_hash', 'service'];

    protected $casts = ['brief' => 'array', 'cards' => 'array', 'expires_at' => 'datetime', 'revision' => 'integer'];
}
