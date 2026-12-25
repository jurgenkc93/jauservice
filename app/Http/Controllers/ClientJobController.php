<?php

namespace App\Http\Controllers;

use App\Models\ClientJob;
use App\Models\InteractiveQuote;
use App\Models\QuoteClient;
use App\Services\QuoteAmount;
use App\Services\QuoteCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ClientJobController extends Controller
{
    private function clients()
    {
        return QuoteClient::where('user_id', auth()->id());
    }

    private function jobs()
    {
        return ClientJob::whereIn('client_id', $this->clients()->select('id'));
    }

    public function index(QuoteCatalog $catalog)
    {
        return view('jobs.index', [
            'clients' => $this->clients()->orderBy('name')->get(),
            'jobs' => $this->jobs()->latest('updated_at')->orderByDesc('id')->get(),
            'statuses' => ClientJob::STATUSES,
            'options' => $catalog->options(),
            'quotes' => $this->quoteOptions(),
            'periods' => QuoteAmount::PERIODS,
        ]);
    }

    public function availableQuotes()
    {
        return response()->json($this->quoteOptions())->header('Cache-Control', 'private, no-store');
    }

    private function quoteOptions(): array
    {
        return InteractiveQuote::where('owner_key', 'user:'.auth()->id())->whereIn('status', ['issued', 'accepted'])
            ->latest('id')->get()->filter(fn ($quote) => in_array($quote->state(), ['issued', 'accepted'], true))
            ->map(fn ($quote) => [
                'id' => $quote->id, 'folio' => $quote->folio(), 'snapshot' => $quote->snapshot,
                'url' => route('calculator.show', $quote), 'issued_on' => $quote->issued_on, 'valid_until' => $quote->valid_until,
                'acceptedProposal' => $quote->selection['acceptedProposal'] ?? null,
            ])->values()->all();
    }

    private function checkRevision(Request $request, $record): void
    {
        $request->validate(['revision' => 'required|integer|min:0']);
        abort_if((int) $record->revision !== $request->integer('revision'), 409, 'Hay cambios más recientes. Recarga el panel.');
    }

    private function contact(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:140',
            'phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:254',
        ], ['email.email' => 'Escribe una dirección de correo válida.']);
    }

    public function saveClient(Request $request, ?int $client = null)
    {
        return DB::transaction(function () use ($request, $client) {
            $record = $client ? $this->clients()->lockForUpdate()->findOrFail($client) : new QuoteClient;
            if ($client) {
                $this->checkRevision($request, $record);
                $record->revision++;
            }
            $record->user_id = auth()->id();
            $record->fill($this->contact($request))->save();

            return ['id' => $record->id];
        }, 3);
    }

    public function deleteClient(Request $request, int $client)
    {
        return DB::transaction(function () use ($request, $client) {
            $record = $this->clients()->lockForUpdate()->findOrFail($client);
            $this->checkRevision($request, $record);
            abort_if($record->jobs()->exists(), 409, 'Este cliente tiene trabajos registrados. Reasígnalos o elimínalos primero.');
            $record->delete();

            return response()->noContent();
        }, 3);
    }

    public function saveJob(Request $request, QuoteCatalog $catalog, ?int $job = null)
    {
        $data = $request->validate([
            'client_id' => 'nullable|integer|min:1', 'title' => 'required|string|max:140',
            'status' => ['required', Rule::in(array_keys(ClientJob::STATUSES))],
            'terms' => 'nullable|string|max:5000', 'internal_notes' => 'nullable|string|max:3000',
            'valid_until' => 'nullable|date_format:Y-m-d',
            'interactive_quote_id' => 'nullable|integer|min:1', 'quote_proposal' => 'nullable|integer|min:1|max:10',
            'items' => 'present|array|list|max:50', 'items.*' => 'array:source,name,amount,period,discount_type,discount_value',
            'items.*.source' => 'nullable|string|max:1200',
            'items.*.name' => 'required|string|max:300', 'items.*.period' => ['required', Rule::in(array_keys(QuoteAmount::PERIODS))],
            'items.*.amount' => ['required', 'regex:/^\d{1,9}(\.\d{1,2})?$/D'],
            'items.*.discount_type' => 'sometimes|in:fixed,percent',
            'items.*.discount_value' => ['nullable', 'regex:/^\d{1,9}(\.\d{1,2})?$/D'],
        ], [
            'items.*.amount.*' => 'Revisa los importes en pesos y usa hasta dos decimales.',
            'items.*.name.required' => 'Completa el nombre de cada concepto.',
            'items.max' => 'La cotización admite hasta 50 conceptos.',
        ]);

        return DB::transaction(function () use ($job, $request, $data, $catalog) {
            $record = $job ? $this->jobs()->lockForUpdate()->findOrFail($job) : new ClientJob;
            if ($job) {
                $this->checkRevision($request, $record);
                $record->revision++;
            }
            if (isset($data['client_id'])) {
                $client = $this->clients()->lockForUpdate()->findOrFail($data['client_id']);
            } else {
                $client = new QuoteClient($this->contact($request));
                $client->user_id = auth()->id();
                $client->save();
            }
            $old = $job ? $record->quote() : null;
            $changedClient = $record->client_id !== $client->id;
            $record->client_id = $client->id;
            $record->recipient = $client->name;
            $record->title = $data['title'];
            $record->status = $data['status'];
            $record->internal_notes = $data['internal_notes'] ?? null;
            $record->terms = $data['terms'] ?? null;
            $record->valid_until = $data['valid_until'] ?? null;
            $record->items = $catalog->lines($data['items'], $record->items ?? []);
            $quoteId = $data['interactive_quote_id'] ?? null;
            if ($quoteId) {
                $quote = InteractiveQuote::where('owner_key', 'user:'.auth()->id())->lockForUpdate()->findOrFail($quoteId);
                $same = $record->interactive_quote_id === $quote->id && $record->quote_proposal === ($data['quote_proposal'] ?? 1);
                abort_unless($same || in_array($quote->state(), ['issued', 'accepted'], true), 422, 'Selecciona una cotización emitida y vigente o aceptada.');
                $proposal = $data['quote_proposal'] ?? 1;
                abort_if(isset($quote->selection['acceptedProposal']) && $quote->selection['acceptedProposal'] !== $proposal, 422, 'Selecciona la propuesta aceptada de esta cotización.');
                $snapshot = isset($quote->snapshot['proposals']) ? ($quote->snapshot['proposals'][$proposal - 1] ?? null) : ($proposal === 1 ? $quote->snapshot : null);
                abort_unless($snapshot && ! $snapshot['estimate'], 422, 'Selecciona una propuesta formal con importes definidos.');
                $record->items = array_map(function ($line) {
                    abort_unless($line['min'] !== null && $line['min'] === $line['max'] && isset(QuoteAmount::PERIODS[$line['period']]), 422, 'La propuesta contiene importes pendientes o rangos.');

                    return ['name' => $line['name'], 'source' => '', 'package' => false, 'period' => $line['period'], 'cents' => $line['min'],
                        'original_cents' => $line['min'] + ($line['discountMin'] ?? 0), 'discount_cents' => $line['discountMin'] ?? 0, 'discount_label' => $line['discount'] ?? null];
                }, $snapshot['lines']);
                $record->terms = implode("\n", $snapshot['terms']);
                $record->valid_until = $quote->valid_until;
                $record->interactive_quote_id = $quote->id;
                $record->quote_proposal = $proposal;
            } else {
                $record->interactive_quote_id = null;
                $record->quote_proposal = null;
                $items = $record->items;
                foreach ($items as $index => &$item) {
                    $input = $data['items'][$index];
                    $value = QuoteAmount::cents((string) ($input['discount_value'] ?? '0'));
                    $percent = ($input['discount_type'] ?? 'fixed') === 'percent';
                    abort_if(($percent && $value > 10000) || (! $percent && $value > $item['cents']), 422, 'El descuento no puede superar el importe del concepto ni el 100 %.');
                    $item['original_cents'] = $item['cents'];
                    $item['discount_cents'] = $percent ? (int) round($item['cents'] * $value / 10000) : $value;
                    $item['discount_type'] = $input['discount_type'] ?? 'fixed';
                    $item['discount_value'] = $input['discount_value'] ?? '0';
                    $item['discount_label'] = $value ? ($percent ? ($value / 100).' %' : QuoteAmount::money($value)) : null;
                    $item['cents'] -= $item['discount_cents'];
                }
                unset($item);
                $record->items = $items;
            }
            $revoked = false;
            if ($changedClient || $old !== $record->quote()) {
                $record->issued_on = now('America/Mexico_City')->toDateString();
                $revoked = (bool) $record->share_token;
                $record->share_token = null;
            }
            $record->save();

            return ['id' => $record->id, 'revoked' => $revoked];
        }, 3);
    }

    public function deleteJob(Request $request, int $job)
    {
        return DB::transaction(function () use ($request, $job) {
            $record = $this->jobs()->lockForUpdate()->findOrFail($job);
            $this->checkRevision($request, $record);
            $record->delete();

            return response()->noContent();
        }, 3);
    }

    public function share(Request $request, int $job)
    {
        return DB::transaction(function () use ($request, $job) {
            $record = $this->jobs()->lockForUpdate()->findOrFail($job);
            $this->checkRevision($request, $record);
            if ($request->isMethod('delete')) {
                $record->share_token = null;
            } else {
                abort_if(!$record->items || $record->expired(), 422, 'Agrega conceptos y revisa la vigencia antes de compartir.');
                $record->share_token ??= bin2hex(random_bytes(32));
            }
            $record->revision++;
            $record->save();

            return ['url' => $record->share_token ? route('quotes.public', $record->share_token) : null, 'revision' => $record->revision];
        }, 3);
    }

    public function preview(int $job)
    {
        $record = $this->jobs()->findOrFail($job);
        abort_unless($record->items, 404);

        return $this->document($record, true);
    }

    public function published(string $token)
    {
        $record = ClientJob::where('share_token', $token)
            ->whereHas('client', function ($query) {
                $query->whereIn('user_id', \App\Models\User::where('is_superadmin', true)->where('is_blocked', false)->select('id'));
            })->firstOrFail();
        abort_if($record->expired(), 404);

        return $this->document($record, false);
    }

    private function document(ClientJob $job, bool $private)
    {
        return response()->view('jobs.quote', ['quote' => $job->quote(), 'private' => $private])
            ->header('Cache-Control', 'private, no-store')->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Referrer-Policy', 'no-referrer');
    }
}
