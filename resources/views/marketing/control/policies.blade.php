@php($flags=\App\Models\BrandAiPolicy::FLAGS)
<p>El procesamiento externo y la indexación semántica permiten que una integración con acceso vigente lea el contexto filtrado. Si desactivas la aprobación humana, la lectura puede habilitarse sin revisión. Los originales quedan fuera de la integración.</p>
<p><strong>Consulta de identidad visual</strong> permite leer la paleta, las tipografías y las reglas visuales en los destinos autorizados. También las incluye en la memoria y en las integraciones de esta marca que tengan acceso. El permiso para generar imágenes se configura por separado.</p>
<form data-save method="post" class="stack" data-confirm="¿Confirmas estos permisos de IA para esta marca?" action="{{ route('marketing.policy',$brand) }}">
    @method('PUT')
    <div class="grid">
        @foreach($flags as $key=>$label)
            <label class="check fold"><input type="hidden" name="settings[{{ $key }}]" value="0">
                <input name="settings[{{ $key }}]" type="checkbox" value="1" @checked($controls[$key]) @disabled(!$editable)>{{ $label }}
            </label>
        @endforeach
    </div>
    @if($editable)<button class="primary">Guardar políticas</button>@endif
</form>
<h3>Autorizaciones por original</h3>
@forelse($brand->assets as $file)
    <details class="fold">
        <summary>{{ $file::TYPES[$file->type] }} · {{ $file->description ?: $file->uuid }}</summary>
        <small>{{ $file->uuid }} · {{ $file::CLASSES[$file->classification] }}</small>
        <p>{{ $file->license ?: 'Sin licencia registrada' }} · {{ $file->restrictions ?: 'Sin restricciones escritas' }}</p>
        @if($file->obstacle($today))<p class="banner">{{ $file->obstacle($today) }}. Solo puedes revocar permisos.</p>@endif
        <form data-save method="post" action="{{ route('marketing.rights',[$brand,$file]) }}" class="stack">
            @method('PUT')
            @foreach(['local'=>'Uso local','external'=>'Uso externo','training'=>'Entrenamiento'] as $key=>$label)
                <label class="check"><input type="hidden" name="allow_{{ $key }}" value="0">
                    <input type="checkbox" name="allow_{{ $key }}" value="1" @checked($file->{'allow_'.$key}) @disabled(!$editable || $file->obstacle($today))>{{ $label }}
                </label>
            @endforeach
            @if($editable)<button>Guardar autorización</button>@endif
        </form>
    </details>
@empty
    <p>Al subir un recurso podrás revisar aquí su licencia y permisos.</p>
@endforelse
<h3>Historial de políticas</h3>
@forelse($history as $entry)
    <details class="fold">
        <summary>Revisión {{ $entry->revision }} · {{ $entry->author?->name }} · {{ $entry->created_at }}</summary>
        @foreach($flags as $key=>$label)<p>{{ $label }} · {{ isset($entry->settings[$key]) ? ($entry->settings[$key] ? 'Sí' : 'No') : 'Sin configurar' }}</p>@endforeach
    </details>
@empty
    <p>Sin cambios. Solo está activa la aprobación humana.</p>
@endforelse
