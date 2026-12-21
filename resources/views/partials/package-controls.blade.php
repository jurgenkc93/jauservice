<div class="package-controls">
    <span @class(['package-visibility', 'is-hidden' => !($package['visible'] ?? true)])>
        {{ ($package['visible'] ?? true) ? 'Visible en portada' : 'Oculto en portada' }}
    </span>
    <button data-edit-package aria-label="Editar {{ $package['name'] }}">Editar paquete</button>
    <button class="danger" data-delete-package aria-label="Eliminar {{ $package['name'] }}">Eliminar</button>
</div>
