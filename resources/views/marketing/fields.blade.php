@foreach($fields as $key => $title)
    @php
        $value = $values[$key] ?? null;
        $options = match ($key) {
            'group' => \App\Services\BrandProfile::GROUPS,
            'status' => \App\Models\Brand::STATES,
            default => null,
        };
        $short = in_array($key, \App\Services\BrandProfile::SHORT, true);
    @endphp
    @if(!$canEdit)
        @if(filled($value))
            <div class="read-field"><small>{{ $title }}</small>
                @if($key === 'hex')<i class="chip" style="background-color:{{ $value }}"></i>@endif
                {{ $options[$value] ?? $value }}
            </div>
        @endif
    @else
        <label>{{ $title }}
            @if($options)
                <select data-key="{{ $key }}" required>
                    @foreach($options as $code => $text)
                        @if($code !== 'archived')<option value="{{ $code }}" @selected($value === $code)>{{ $text }}</option>@endif
                    @endforeach
                </select>
            @elseif($key === 'hex')
                <span class="hex-field">
                    <input type="color" aria-label="Selector de color" value="{{ $value ?? '#214FEB' }}">
                    <input data-key="hex" aria-label="Código HEX" required pattern="#[a-fA-F0-9]{6}" maxlength="7" value="{{ $value ?? '#214FEB' }}">
                </span>
            @elseif(in_array($key, ['age_min','age_max']))
                <input type="number" data-key="{{ $key }}" min="0" max="120" value="{{ $value }}">
            @elseif($key === 'timezone')
                <input list="zones" data-key="timezone" value="{{ $value }}" autocomplete="off">
                <datalist id="zones">@foreach(timezone_identifiers_list() as $zone)<option value="{{ $zone }}"></option>@endforeach</datalist>
            @elseif(in_array($key, ['url', 'website']))
                <input type="url" data-key="{{ $key }}" value="{{ $value }}" @required($key === 'url') maxlength="2048" placeholder="https://">
            @elseif($short)
                <input data-key="{{ $key }}" value="{{ $value }}" maxlength="{{ $key === 'name' ? 140 : 200 }}"
                    @required(($key === 'name' && $list !== 'colors') || $key === 'family')>
            @else
                <textarea data-key="{{ $key }}" rows="3" maxlength="{{ $key === 'summary' ? 500 : 5000 }}">{{ $value }}</textarea>
            @endif
        </label>
    @endif
@endforeach
