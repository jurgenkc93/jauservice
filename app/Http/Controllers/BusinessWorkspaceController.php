<?php

namespace App\Http\Controllers;

use App\Services\BusinessWorkspace;
use Illuminate\Http\Request;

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

    public function sale(Request $request,string $sale,BusinessWorkspace $workspace)
    {
        $record = collect($workspace->snapshotFor(\App\Support\WorkspaceAccess::owner($request),$request->user()->id)['sales'])->firstWhere('id',$sale);
        abort_unless($record,404);
        return response()->json($record)->header('Cache-Control','private, no-store');
    }
}
