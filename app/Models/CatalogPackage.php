<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CatalogPackage extends Model
{
    protected $fillable = [
        'name', 'icon', 'result', 'price', 'price_label', 'term', 'modes',
        'limits', 'scope', 'exclusions', 'setup', 'maintenance',
    ];

    protected $casts = [
        'is_visible' => 'boolean',
        'modes' => 'array',
        'limits' => 'array',
        'scope' => 'array',
        'exclusions' => 'array',
        'maintenance' => 'array',
    ];
}
