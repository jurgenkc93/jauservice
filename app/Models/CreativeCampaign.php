<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

final class CreativeCampaign extends Model
{
    use Concerns\HasMarketingUuid;

    // The original table and UUIDs remain the unit of work for creative jobs.
    public function marketingCampaign(): BelongsTo
    {
        return $this->belongsTo(MarketingCampaign::class);
    }

    public function order(): array
    {
        return DB::table('creative_posts')->where('grid_id', $this->id)
            ->orderBy('position')->pluck('piece')->all();
    }

    protected static function booted(): void
    {
        self::created(function (self $grid) {
            $rows = [];
            foreach (array_keys($grid->cards) as $slot) {
                $piece = substr($slot, 0, -1);
                $rows[$piece] ??= ['grid_id' => $grid->id, 'piece' => $piece, 'position' => count($rows)];
            }
            if ($rows) {
                DB::table('creative_posts')->insert(array_values($rows));
            }
        });

        // Capturar antes de editar o encolar, también en el protocolo manual.
        self::updating(function (self $grid) {
            if (! $grid->isDirty('cards')) {
                return;
            }
            $next = $grid->cards;
            $rows = [];
            foreach ($grid->getOriginal('cards') as $slot => $card) {
                if (isset($next[$slot]) && $card['version'] < $next[$slot]['version']) {
                    $rows[] = ['grid_id' => $grid->id, 'slot' => $slot, 'version' => $card['version'],
                        'snapshot' => json_encode($card, JSON_THROW_ON_ERROR), 'created_at' => now()];
                }
            }
            foreach (array_chunk($rows, 80) as $chunk) {
                DB::table('creative_post_versions')->insert($chunk);
            }
        });
    }

    protected $guarded = ['id'];

    protected $hidden = ['token_hash', 'service'];

    protected $casts = ['brief' => 'array', 'cards' => 'array', 'expires_at' => 'datetime', 'revision' => 'integer'];
}
