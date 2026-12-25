<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BrandMember extends Model
{
    public const PERMISSIONS = [
        'update' => 'Editar información', 'assets' => 'Administrar recursos',
        'members' => 'Administrar colaboradores', 'archive' => 'Archivar y reactivar',
        'create' => 'Crear otras marcas en este negocio',
        'versions' => 'Consultar versiones', 'restoreVersion' => 'Restaurar versiones',
        'preferences' => 'Gestionar preferencias', 'approve' => 'Aprobar o rechazar preferencias',
        'policies' => 'Administrar políticas de IA y autorizaciones de originales',
        'restoreAsset' => 'Restaurar recursos', 'storage' => 'Consultar almacenamiento',
        'contexts' => 'Previsualizar contextos de IA',
        'memory' => 'Consultar el panel de memoria',
        'syncMemory' => 'Confirmar y sincronizar memoria (requiere panel y contextos de IA)',
    ];

    protected $fillable = ['permissions'];

    protected $casts = ['permissions' => 'array'];

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
