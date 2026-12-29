<details>
    <summary>Conciliar {{ $job->slot }} con el comprobante del proveedor</summary>
    <form action="{{ route('creative.batches.change',[$brand,$item->uuid]) }}" method="post">
        @csrf
        <input type="hidden" name="operation" value="reconcile">
        <input type="hidden" name="uuid" value="{{ $job->batch }}">
        <input type="hidden" name="job" value="{{ $job->uuid }}">
        <label>Importe verificado en centavos USD (0 si se descartó el cargo)<input required type="number" min="0" name="actual"></label>
        <label>Referencia del comprobante, sin datos personales ni secretos. Solo se guarda su huella.<input required name="reference" minlength="4" maxlength="120"></label>
        <label><input type="checkbox" name="verified" value="1" required> Verifiqué el importe y el cierre del trabajo {{ $job->uuid }}.</label>
        <button>Registrar conciliación definitiva</button>
    </form>
</details>
