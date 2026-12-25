<?php

namespace App\Http\Controllers;

use App\Models\InteractiveQuote;
use App\Services\QuoteAmount;
use App\Services\QuoteCalculator;
use App\Services\QuoteRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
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
        return InteractiveQuote::where('owner_key', $this->owner($request))
            ->when(Gate::denies('manage-quotes'), fn ($query) => $query->whereNull('selection->proposals'));
    }

    public function index(Request $request)
    {
        return $this->editor($request, false);
    }

    public function settings(Request $request)
    {
        return $this->editor($request, true);
    }

    private function editor(Request $request, bool $admin)
    {
        $params = $request->validate([
            'draft' => 'sometimes|integer|min:1|prohibits:from',
            'from' => 'sometimes|integer|min:1',
        ]);
        $record = $params ? $this->owned($request)->findOrFail($params['draft'] ?? $params['from']) : null;
        if ($record) {
            $states = isset($params['draft']) ? ['draft'] : ['expired', 'cancelled'];
            abort_unless(in_array($record->state(), $states, true), 409, 'Esta versión ya no admite cambios.');
            if (isset($record->selection['proposals']) !== $admin) {
                return redirect()->route($admin ? 'calculator.index' : 'calculator.settings', $params);
            }
        }
        $quotes = $this->owned($request)->latest('id')->paginate(10);
        $linkedJobs = \App\Models\ClientJob::whereIn('interactive_quote_id', $quotes->pluck('id'))
            ->whereHas('client', fn ($query) => $query->where('user_id', $request->user()?->id))
            ->get(['id', 'title', 'interactive_quote_id'])->groupBy('interactive_quote_id');
        $catalog = $this->rules->read();

        return response()->view($admin ? 'calculator.settings' : 'calculator.index', compact('record', 'catalog', 'quotes', 'linkedJobs'))->header('Cache-Control', 'private, no-store');
    }

    private function selection(Request $request): array
    {
        $admin = $request->has('selection.proposals');
        $rules = [];
        $key = 'selection';
        if ($admin) {
            Gate::authorize('manage-quotes');
            $key = 'selection.proposals.*';
            $rules = [
                'selection' => 'required|array:proposals',
                'selection.proposals' => 'required|array|list|min:1|max:'.QuoteCalculator::MAX_PROPOSALS,
                "$key.discounts" => 'sometimes|array|list|max:121',
                "$key.discounts.*" => 'array:id,type,value',
                "$key.discounts.*.id" => 'required|string|max:180',
                "$key.discounts.*.type" => 'required|in:percent,fixed',
                "$key.discounts.*.value" => ['required', 'string', 'regex:/^\d{1,12}(?:\.\d{1,2})?$/D'],
            ];
        }

        return $request->validate($rules + [
            $key => 'required|array:family,package,mode,services,external,diagnostic'.($admin ? ',discounts' : ''),
            "$key.family" => 'required|string|max:64',
            "$key.package" => 'required|string|max:130',
            "$key.mode" => 'required|string|max:1200',
            "$key.external" => 'sometimes|boolean',
            "$key.diagnostic" => ['nullable', 'string', 'regex:/^\d{1,9}(?:\.\d{1,2})?$/D'],
            "$key.services" => 'present|array|list|max:120',
            "$key.services.*" => 'array:id,quantity',
            "$key.services.*.id" => 'required|string|max:180',
            "$key.services.*.quantity" => 'required|integer|min:1|max:999',
        ], [
            "$key.services.*.quantity.*" => 'Usa una cantidad entera entre 1 y 999.',
            "$key.diagnostic.*" => 'Escribe el diagnóstico pagado en pesos, con hasta dos decimales.',
            "$key.discounts.*.value.*" => 'Usa un descuento positivo con hasta dos decimales.',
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
            $prior = $source ?? $quote;
            abort_if($prior->exists && isset($prior->selection['proposals']) !== isset($input['proposals']), 409, 'Conserva el tipo de cotización original.');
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
        $data = $request->validate([
            'action' => 'required|in:accept,cancel', 'revision' => 'required|integer|min:1',
            'proposal' => 'nullable|integer|min:1',
        ]);

        return DB::transaction(function () use ($request, $id, $data) {
            $quote = $this->owned($request)->lockForUpdate()->findOrFail($id);
            abort_if((int) $data['revision'] !== $quote->revision, 409, 'Esta versión cambió. Actualiza la página.');
            if ($quote->state() === 'expired') {
                QuoteRules::fail('La cotización venció. Genera una nueva versión con los precios actuales.');
            }
            if ($data['action'] === 'accept') {
                $option = $quote->snapshot;
                if (isset($option['proposals'])) {
                    $number = (int) ($data['proposal'] ?? 0);
                    $option = $option['proposals'][$number - 1] ?? null;
                    if (! $option) {
                        QuoteRules::fail('Elige la propuesta que se va a aceptar.');
                    }
                    $quote->selection = $quote->selection + ['acceptedProposal' => $number];
                }
                if ($quote->state() !== 'issued' || $option['estimate']) {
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

        if ($request->expectsJson() && ! isset($data['package'])) {
            return response()->json(['months' => (int) $data['months'], 'revision' => (int) $data['revision'] + 1]);
        }

        return back()->with('message', 'Configuración guardada. Las cotizaciones emitidas conservan sus condiciones.');
    }
}
