<?php

namespace App\Http\Controllers;

use App\Models\InteractiveQuote;
use App\Services\QuoteAmount;
use App\Services\QuoteCalculator;
use App\Services\QuoteRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class InteractiveQuoteController extends Controller
{
    public function __construct(private QuoteRules $rules, private QuoteCalculator $calculator) {}

    private function owner(Request $request): string
    {
        if ($request->user()) {
            return 'user:'.$request->user()->id;
        }
        if (! $request->session()->has('quote_owner')) {
            $request->session()->put('quote_owner', Str::random(48));
        }

        return 'guest:'.$request->session()->get('quote_owner');
    }

    private function owned(Request $request)
    {
        return InteractiveQuote::where('owner_key', $this->owner($request));
    }

    public function index(Request $request)
    {
        $params = $request->validate([
            'draft' => 'sometimes|integer|min:1|prohibits:from',
            'from' => 'sometimes|integer|min:1',
        ]);
        $record = $params ? $this->owned($request)->findOrFail($params['draft'] ?? $params['from']) : null;
        if ($record) {
            $states = isset($params['draft']) ? ['draft'] : ['expired', 'cancelled'];
            abort_unless(in_array($record->state(), $states, true), 409, 'Esta versión ya no admite cambios.');
        }
        $quotes = $this->owned($request)->latest('id')->paginate(10);
        $catalog = $this->rules->read();

        return response()->view('calculator.index', compact('record', 'catalog', 'quotes'))->header('Cache-Control', 'private, no-store');
    }

    private function selection(Request $request): array
    {
        return $request->validate([
            'selection' => 'required|array:family,package,mode,services,external,diagnostic',
            'selection.family' => 'required|string|max:64',
            'selection.package' => 'required|string|max:130',
            'selection.mode' => 'required|string|max:1200',
            'selection.external' => 'sometimes|boolean',
            'selection.diagnostic' => ['nullable', 'string', 'regex:/^\d{1,9}(?:\.\d{1,2})?$/D'],
            'selection.services' => 'present|array|list|max:120',
            'selection.services.*' => 'array:id,quantity',
            'selection.services.*.id' => 'required|string|distinct:strict|max:180',
            'selection.services.*.quantity' => 'required|integer|min:1|max:999',
        ], [
            'selection.services.*.id.distinct' => 'Un servicio no puede repetirse.',
            'selection.services.*.quantity.*' => 'Usa una cantidad entera entre 1 y 999.',
            'selection.diagnostic.*' => 'Escribe el diagnóstico pagado en pesos, con hasta dos decimales.',
        ])['selection'];
    }

    public function calculate(Request $request)
    {
        $input = $this->selection($request);

        return response()->json($this->calculator->calculate($this->rules->read(), $input));
    }

    public function save(Request $request)
    {
        $input = $this->selection($request);
        $data = $request->validate([
            'intent' => 'required|in:draft,issue',
            'fingerprint' => 'required|string|size:64',
            'draft' => 'nullable|integer|min:1|prohibits:from',
            'revision' => 'required_with:draft|nullable|integer|min:1',
            'from' => 'nullable|integer|min:1',
        ]);

        return DB::transaction(function () use ($request, $input, $data) {
            $quote = new InteractiveQuote;
            $quote->owner_key = $this->owner($request);
            if (isset($data['draft'])) {
                $quote = $this->owned($request)->lockForUpdate()->findOrFail($data['draft']);
                abort_if($quote->state() !== 'draft' || $quote->revision !== (int) $data['revision'], 409, 'El borrador cambió. Actualiza la página.');
                $quote->revision++;
            } elseif (isset($data['from'])) {
                $source = $this->owned($request)->lockForUpdate()->findOrFail($data['from']);
                abort_unless(in_array($source->state(), ['expired', 'cancelled'], true), 409, 'La versión anterior sigue activa.');
                abort_if(InteractiveQuote::wherePreviousId($source->id)->exists(), 409, 'Ya hay una nueva versión. Consulta el historial.');
                $quote->previous_id = $source->id;
                $quote->version = $source->version + 1;
            }
            $result = $this->calculator->calculate($this->rules->read(), $input);
            abort_if($result['fingerprint'] !== $data['fingerprint'], 409, 'Los importes o las condiciones cambiaron. Actualiza y revisa el resumen.');
            $quote->selection = $input;
            $quote->snapshot = $result;
            $quote->status = 'draft';
            if ($data['intent'] === 'issue') {
                $now = now(InteractiveQuote::ZONE);
                $quote->status = 'issued';
                $quote->issued_on = $now->toDateString();
                $quote->valid_until = $now->copy()->addMonthsNoOverflow($result['months'])->toDateString();
            }
            $quote->save();

            return response()->json(['url' => route('calculator.show', $quote), 'id' => $quote->id]);
        }, 3);
    }

    public function show(Request $request, int $id)
    {
        $quote = $this->owned($request)->findOrFail($id);
        $next = $this->owned($request)->wherePreviousId($id)->first();
        $snapshot = $quote->snapshot;

        return response()->view('calculator.document', compact('quote', 'next', 'snapshot'))->header('Cache-Control', 'private, no-store');
    }

    public function transition(Request $request, int $id)
    {
        $data = $request->validate(['action' => 'required|in:accept,cancel', 'revision' => 'required|integer|min:1']);

        return DB::transaction(function () use ($request, $id, $data) {
            $quote = $this->owned($request)->lockForUpdate()->findOrFail($id);
            abort_if((int) $data['revision'] !== $quote->revision, 409, 'Esta versión cambió. Actualiza la página.');
            if ($quote->state() === 'expired') {
                QuoteRules::fail('La cotización venció. Genera una nueva versión con los precios actuales.');
            }
            if ($data['action'] === 'accept') {
                if ($quote->state() !== 'issued' || $quote->snapshot['estimate']) {
                    QuoteRules::fail('Solo puedes aceptar una cotización formal vigente.');
                }
                $quote->status = 'accepted';
            } else {
                if (! in_array($quote->state(), ['draft', 'issued'], true)) {
                    QuoteRules::fail('No puedes cancelar esta versión.');
                }
                $quote->status = 'cancelled';
            }
            $quote->revision++;
            $quote->save();

            return redirect()->route('calculator.show', $id);
        }, 3);
    }

    public function settings(Request $request)
    {
        $catalog = $this->rules->read(true);
        $package = $request->query('package', array_key_first($catalog['packages']));
        abort_if($package !== null && (! is_string($package) || ! isset($catalog['packages'][$package])), 404);
        $periods = QuoteAmount::PERIODS;

        return view('calculator.settings', compact('catalog', 'package', 'periods'));
    }

    public function configure(Request $request)
    {
        $data = $request->validate([
            'revision' => 'required|integer|min:1',
            'months' => 'required_without:package|integer|between:1,36',
            'package' => 'required_without:months|string|max:130',
            'publication' => 'sometimes|array|list',
            'publication.*' => 'string|distinct',
            'undefinedScope' => 'sometimes|boolean',
            'services' => 'sometimes|array|list',
            'services.*' => 'array:id,state,multiple,period,needsSite,requires,excludes',
            'services.*.id' => 'required|string|distinct',
            'services.*.state' => 'required|in:optional,required,included,hidden',
            'services.*.multiple' => 'sometimes|boolean',
            'services.*.period' => ['required', Rule::in(['auto', ...array_keys(QuoteAmount::PERIODS)])],
            'services.*.needsSite' => 'sometimes|boolean',
            'services.*.requires' => 'sometimes|array|list',
            'services.*.requires.*' => 'string',
            'services.*.excludes' => 'sometimes|array|list',
            'services.*.excludes.*' => 'string',
        ], ['months.*' => 'La vigencia debe ser de 1 a 36 meses calendario.']);
        $this->rules->save($data);

        return back()->with('message', 'Configuración guardada. Las cotizaciones emitidas conservan sus condiciones.');
    }
}
