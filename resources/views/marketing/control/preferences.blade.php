@php
    $manage=$editable && auth()->user()->can('preferences',$brand);
    $approve=$editable && auth()->user()->can('approve',$brand);
@endphp
<p>Solo se usan preferencias aprobadas y vigentes. Editar una preferencia la devuelve a propuesta. La vigencia usa el calendario de la marca.</p>
@if($manage)
    <details class="fold" @if($preferences->isEmpty()) open @endif>
        <summary>＋ Nueva preferencia</summary>
        <form method="post" class="stack" data-save action="{{ route('marketing.propose',$brand) }}">
            @include('marketing.control.preference-fields',['item'=>null])
        </form>
    </details>
@endif
@forelse($preferences as $item)
    <div class="fold stack">
        <div class="bar"><h3>{{ $item->name }}</h3><span class="badge {{ $item->effective($today)?'ok':'' }}">{{ $item::STATES[$item->status] }} · {{ $item->validity($today) }}</span></div>
        <small>{{ $item::CATEGORIES[$item->category] }} · {{ $item::PRIORITIES[$item->priority] }} · {{ $item::ORIGINS[$item->origin] }} · {{ $item->starts_on ?? 'Sin inicio' }} → {{ $item->ends_on ?? 'Sin límite' }}</small>
        <div class="read-field">{{ $item->description }}</div>
        @if($item->notes)<p>Observaciones · {{ $item->notes }}</p>@endif
        <small>Creada por {{ $item->creator?->name }} @if($item->approved_at) · Aprobación de {{ $item->approver?->name }} el {{ $item->approved_at }} @endif</small>
        @foreach($preferences as $other)
            @if($item->conflictsWith($other))
                <p class="banner">Posible incompatibilidad con «{{ $other->name }}». Revisa los criterios que coinciden en categoría y fechas antes de aprobar.</p>
            @endif
        @endforeach
        @if($manage && $item->status!=='archived')
            <details>
                <summary>Editar preferencia</summary>
                <form method="post" class="stack" data-save action="{{ route('marketing.preference',[$brand,$item->uuid]) }}">
                    @method('PUT')
                    @include('marketing.control.preference-fields')
                </form>
            </details>
        @endif
        @if($item->status !== 'archived')
            <div class="actions">
                @foreach(['approved'=>'Aprobar','rejected'=>'Rechazar','archived'=>'Archivar'] as $status=>$title)
                    @if($status==='archived' ? $manage : ($approve && ($item->status==='proposed' || ($status==='rejected' && $item->status==='approved'))))
                        <form data-save method="post" action="{{ route('marketing.decision',[$brand,$item->uuid]) }}">
                            <input type="hidden" name="status" value="{{ $status }}">
                            <button class="{{ $status==='approved' ? 'primary' : '' }}">{{ $title }}</button>
                        </form>
                    @endif
                @endforeach
            </div>
        @endif
    </div>
@empty
    <p>Aún no hay preferencias registradas.</p>
@endforelse
