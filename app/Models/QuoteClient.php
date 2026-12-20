<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuoteClient extends Model
{
    protected $fillable = ['name', 'email', 'phone'];

    public function jobs(): HasMany
    {
        return $this->hasMany(ClientJob::class, 'client_id');
    }
}
