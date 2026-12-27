<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientJob extends Model
{
    public const STATUSES = [
        'lead' => 'Prospecto', 'quoted' => 'Cotizado', 'accepted' => 'Aprobado',
        'active' => 'En curso', 'done' => 'Terminado', 'lost' => 'Descartado',
    ];

    protected $casts = ['items' => 'array', 'interactive_quote_id' => 'integer', 'quote_proposal' => 'integer'];
    protected $hidden = ['share_token'];

    public function client(): BelongsTo
    {
        return $this->belongsTo(QuoteClient::class, 'client_id');
    }

    public function expired(): bool
    {
        return $this->valid_until && $this->valid_until < now('America/Mexico_City')->toDateString();
    }

    public function quote(): array
    {
        // Keep public fields in a fixed order for strict comparisons. MySQL can reorder JSON keys.
        $publicFields = ['name', 'period', 'cents', 'original_cents', 'discount_cents', 'discount_label'];
        $items = [];
        $totals = ['once' => 0, 'monthly' => 0];
        $subtotals = $discounts = [];
        foreach ($this->items as $item) {
            $line = [];
            foreach ($publicFields as $field) {
                if (array_key_exists($field, $item)) {
                    $line[$field] = $item[$field];
                }
            }
            $items[] = $line;
            $period = $item['period'];
            $totals[$period] = ($totals[$period] ?? 0) + $item['cents'];
            $subtotals[$period] = ($subtotals[$period] ?? 0) + ($item['original_cents'] ?? $item['cents']);
            $discounts[$period] = ($discounts[$period] ?? 0) + ($item['discount_cents'] ?? 0);
        }

        return [
            'folio' => 'COT-'.str_pad($this->id, 5, '0', STR_PAD_LEFT),
            'recipient' => $this->recipient, 'title' => $this->title,
            'date' => $this->issued_on, 'until' => $this->valid_until,
            'items' => $items, 'totals' => $totals, 'terms' => $this->terms,
            'subtotals' => $subtotals, 'discounts' => $discounts, 'periods' => \App\Services\QuoteAmount::PERIODS,
            'contact' => config('catalog.whatsapp'),
        ];
    }
}
