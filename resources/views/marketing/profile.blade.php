@php
    $fields = \App\Services\BrandProfile::FIELDS[$section];
    $lists = \App\Services\BrandProfile::LISTS[$section] ?? [];
    $values = $section === 'general' ? ['name' => $brand->name, 'status' => $brand->status] + ($brand->profile['general'] ?? []) : ($data[$section] ?? []);
@endphp
@if($canEdit)
    <form class="stack" data-save data-profile="{{ $section }}" method="post" action="{{ route('marketing.update', $brand) }}">
        @method('PUT')
        <p>Guarda cada pestaña por separado. Utiliza solo información de marca, sin claves, accesos ni datos privados.</p>
@endif
@if($fields)
    <div class="grid" data-fields>
        @include('marketing.fields', ['list' => ''])
    </div>
@endif
@foreach($lists as $list => $title)
    @php
        $rows = $list === 'segments' ? $data['audiences'] : ($values[$list] ?? []);
        $columns = \App\Services\BrandProfile::ROWS[$list];
    @endphp
    <div class="stack" data-list="{{ $list }}">
        <div class="bar"><h3>{{ $title }}</h3>
            @if($canEdit)<button type="button" class="soft" data-add>＋ Agregar</button>@endif
        </div>
        <p class="empty-list">Aún no se han registrado elementos.</p>
        @foreach($rows as $row)
            <div class="row-entry grid" data-row>
                @if($list === 'segments')<input data-key="id" type="hidden" value="{{ $row['id'] }}">@endif
                @include('marketing.fields', ['fields' => $columns, 'values' => $row])
                @if($canEdit)<button type="button" class="danger" data-remove>Quitar</button>@endif
            </div>
        @endforeach
        @if($canEdit)
            <template>
                <div class="row-entry grid" data-row>
                    @include('marketing.fields', ['fields' => $columns, 'values' => []])
                    <button type="button" class="danger" data-remove>Quitar</button>
                </div>
            </template>
        @endif
    </div>
@endforeach
@if($canEdit)
        <button class="primary save-section">Guardar sección</button>
    </form>
@elseif(!$lists && !array_filter($values, fn ($v) => filled($v)))
    <p>Esta sección está pendiente de completar.</p>
@endif
