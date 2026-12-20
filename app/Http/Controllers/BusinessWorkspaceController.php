<?php

namespace App\Http\Controllers;

use App\Services\BusinessWorkspace;
use App\Support\WorkspaceAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BusinessWorkspaceController extends Controller
{
    public function show(Request $request,BusinessWorkspace $workspace)
    {
        return response()->json($workspace->snapshotFor(\App\Support\WorkspaceAccess::owner($request),$request->user()->id))->header('Cache-Control','private, no-store');
    }

    public function save(Request $request,BusinessWorkspace $workspace)
    {
        $d = $request->validate(['revision'=>'required|integer|min:0', 'operationId'=>'required|uuid', 'state'=>'required|array']);
        return response()->json($workspace->save($request->user()->id,$d['state'],(int)$d['revision'],$d['operationId']));
    }

    public function import(Request $request,BusinessWorkspace $workspace)
    {
        $d = $request->validate(['source'=>'required|uuid','state'=>'required|array',
            'state.businesses'=>'required|array|min:1|max:1000','state.businesses.*'=>'required|array',
            'state.businesses.*.id'=>'required|integer|min:1|distinct','state.products'=>'sometimes|array|max:10000',
            'state.movements'=>'sometimes|array|max:50000','state.sales'=>'sometimes|array|max:50000','state.closings'=>'sometimes|array|max:10000',
            'state.products.*.id'=>'required|regex:/^[a-zA-Z0-9_-]{1,80}$/|distinct',
            'state.movements.*.id'=>'required|regex:/^[a-zA-Z0-9_-]{1,80}$/|distinct',
            'state.sales.*.id'=>'required|regex:/^[a-zA-Z0-9_-]{1,80}$/|distinct',
            'state.closings.*.id'=>'required|regex:/^[a-zA-Z0-9_-]{1,80}$/|distinct',
            'state.products.*'=>'required|array','state.movements.*'=>'required|array','state.sales.*'=>'required|array','state.closings.*'=>'required|array']);
        // The service validates every business fragment, including its full original metadata.
        return response()->json($workspace->import($request->user()->id,$d['source'],$request->input('state')));
    }

    public function ticket(Request $request, string $movement)
    {
        $owner = WorkspaceAccess::owner($request);
        $row = DB::table('business_movements as m')
            ->join('business_projects as p', 'p.id', '=', 'm.project_id')
            ->leftJoin('business_sales as s', function ($join) {
                $join->on('s.id', '=', 'm.sale_id')->on('s.project_id', '=', 'm.project_id')->on('s.user_id', '=', 'm.user_id');
            })
            ->where('m.user_id', $owner)->where('p.user_id', $owner)->where('m.client_id', $movement)
            ->first(['m.*', 'p.client_id as business', 'p.content as project', 's.content as sale']);
        abort_unless($row && WorkspaceAccess::canReadBusiness($request->user()->id, $owner, $row->business), 404);

        $record = json_decode($row->content, true, 64, JSON_THROW_ON_ERROR);
        $sale = $row->sale ? json_decode($row->sale, true, 64, JSON_THROW_ON_ERROR) : null;
        $income = $row->type === 'income';
        $ticket = [
            'title' => $sale ? 'Ticket de venta' : ($income ? 'Ticket de entrada' : 'Ticket de salida'),
            'folio' => $sale['folio'] ?? (($income ? 'E-' : 'S-').str_pad($row->id, 6, '0', STR_PAD_LEFT)),
            'businessName' => $sale['businessName'] ?? $row->ticket_business_name ?? json_decode($row->project, true)['name'],
            'date' => $row->occurred_on,
            'type' => $row->type,
            'concept' => $record['concept'],
            'category' => $record['category'],
            'method' => $record['method'],
            'totalCents' => (int) $row->amount_cents,
            'items' => $sale['items'] ?? [],
        ];
        [$back, $label] = match ($request->query('from')) {
            'inicio' => ['/inicio', 'Vista general'],
            'negocios' => ['/negocios', 'Negocios y trabajos'],
            'negocio' => ['/negocios/'.$row->business, 'Volver al negocio'],
            default => ['/movimientos', 'Movimientos'],
        };

        return response()->view('movement-ticket', compact('ticket', 'back', 'label'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function sale(Request $request,string $sale,BusinessWorkspace $workspace)
    {
        $record = collect($workspace->snapshotFor(\App\Support\WorkspaceAccess::owner($request),$request->user()->id)['sales'])->firstWhere('id',$sale);
        abort_unless($record,404);
        return response()->json($record)->header('Cache-Control','private, no-store');
    }
}
