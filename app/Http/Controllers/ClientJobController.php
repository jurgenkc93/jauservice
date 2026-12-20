<?php

namespace App\Http\Controllers;

use App\Models\ClientJob;
use App\Models\QuoteClient;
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
        ]);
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
            'items' => 'present|array|list|max:50', 'items.*' => 'array:source,name,amount,period',
            'items.*.source' => 'nullable|string|max:1200',
            'items.*.name' => 'required|string|max:300', 'items.*.period' => 'required|in:once,monthly',
            'items.*.amount' => ['required', 'regex:/^\d{1,9}(\.\d{1,2})?$/D'],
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
