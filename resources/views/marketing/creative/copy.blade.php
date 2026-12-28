@foreach(['titular'=>'Titular','apoyo'=>'Apoyo','texto'=>'Pie de publicación','palabra'=>'Palabra clave','respuesta_sugerida'=>'Pregunta inicial · uso interno'] as $key=>$label)
    <label>{{ $label }}
        <textarea rows="{{ $key==='texto'?5:2 }}" maxlength="{{ \App\Services\Creative\Studio::LIMITS[$key] }}" name="{{ isset($i)?"pieces[$i][$key]":$key }}" required>{{ isset($i)?old("pieces.$i.$key",$piece[$key]):$piece[$key] }}</textarea>
    </label>
@endforeach
