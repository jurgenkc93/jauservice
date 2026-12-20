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

    protected $casts = ['items' => 'array'];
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
        // Only these fields may reach the client or the PDF.
        $items = [];
        $totals = ['once' => 0, 'monthly' => 0];
        foreach ($this->items as $item) {
            $items[] = ['name' => $item['name'], 'period' => $item['period'], 'cents' => $item['cents']];
            $totals[$item['period']] += $item['cents'];
        }

        return [
            'folio' => 'COT-'.str_pad($this->id, 5, '0', STR_PAD_LEFT),
            'recipient' => $this->recipient, 'title' => $this->title,
            'date' => $this->issued_on, 'until' => $this->valid_until,
            'items' => $items, 'totals' => $totals, 'terms' => $this->terms,
        ];
    }
}
