<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceCatalog extends Model
{
    protected $fillable = ['label', 'heading', 'theme', 'goal', 'purpose', 'intro', 'setup_label', 'notes'];

    protected $casts = ['notes' => 'array'];

    public function packages(): HasMany
    {
        return $this->hasMany(CatalogPackage::class, 'catalog_id')->orderBy('position')->orderBy('id');
    }

    public function services(): HasMany
    {
        return $this->hasMany(CatalogService::class, 'catalog_id')->orderBy('position');
    }
}
