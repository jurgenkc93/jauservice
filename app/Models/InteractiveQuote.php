<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InteractiveQuote extends Model
{
    public const ZONE = 'America/Mexico_City';

    public const STATES = [
        'draft' => 'Borrador', 'issued' => 'Vigente', 'expired' => 'Vencida',
        'accepted' => 'Aceptada', 'cancelled' => 'Cancelada',
    ];

    protected $casts = ['selection' => 'array', 'snapshot' => 'array'];

    protected $hidden = ['owner_key'];

    public function folio(): string
    {
        return sprintf('JS-%06d-V%d', $this->id, $this->version);
    }

    public function state(): string
    {
        if ($this->status === 'issued' && $this->valid_until < now(self::ZONE)->toDateString()) {
            return 'expired';
        }

        return $this->status;
    }
}
