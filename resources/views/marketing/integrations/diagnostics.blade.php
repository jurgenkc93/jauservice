<section class="stack integration-report" aria-labelledby="integration-report-title">
    <h2 id="integration-report-title">Qué se comparte con n8n</h2>
    <p>Resumen de la versión que aparece abajo. Solo el titular ve estas explicaciones.</p>
    <div class="integration-totals">
        @foreach(['audiences' => 'Públicos', 'preferences' => 'Preferencias', 'restrictions' => 'Restricciones'] as $key => $title)
            @isset($blocks[$key])
                <div class="fold" data-total="{{ $key }}"><strong>{{ count($projection[$key]) }}</strong> {{ $title }}</div>
            @endisset
        @endforeach
    </div>
    <p>JS-INT-001 cuenta públicos y preferencias por registro. En restricciones cuenta hasta tres claves de texto, aunque contengan varias reglas. Las preferencias de categoría Restricciones cuentan como preferencias.</p>
    <p>El total compartido suma lo incluido y lo parcial. Un registro parcial conserva los campos seguros. Una lista parcial conserva elementos independientes. Los campos opcionales vacíos no penalizan un registro.</p>
    @foreach($blocks as $key => $block)
        <details class="fold" data-block="{{ $key }}">
            <summary>
                <strong>{{ $block['title'] }}</strong>
                @if($block['skipped'])
                    <span>Sin evaluar por configuración</span>
                @else
                    <span>{{ $block['considered'] }} {{ $block['unit'] }} en revisión</span>
                    <span>Inclusión completa {{ $block['included'] }} · Parcial {{ $block['partial'] }} · Omisión {{ $block['omitted'] }}</span>
                @endif
            </summary>
            @if($key === 'preferences')
                <p>Se admiten comunicación, redacción, redes sociales, general y restricciones. El permiso visual corresponde a la ficha visual y mantiene esta lista de categorías.</p>
            @endif
            @if($block['issues'])
                <ul>
                    @foreach($block['issues'] as $issue)
                        <li>
                            @if($issue['field'])<strong>{{ $issue['field'] }}</strong>@endif
                            {{ $issue['reason'] }}
                            @if($issue['count'] > 1) ({{ $issue['count'] }} casos) @endif
                        </li>
                    @endforeach
                </ul>
            @elseif($block['considered'])
                <p>Se incluyen todos los elementos considerados.</p>
            @else
                <p>Sin registros en esta sección.</p>
            @endif
            <div class="actions">
                <a href="{{ $block['url'] }}">Revisar {{ $block['title'] }}</a>
                @if($key === 'restrictions')
                    <a href="{{ route('marketing.show', $access->brand) }}#voice">Revisar palabras prohibidas y restricciones comerciales</a>
                @endif
            </div>
        </details>
    @endforeach
    @can('policies', $access->brand)
        <a href="{{ route('marketing.control', [$access->brand,'policies']) }}">Consultar políticas de la marca</a>
    @endcan
</section>
