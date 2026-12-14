<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use Illuminate\Http\Request;

class TelemetryController extends Controller
{
    public function store(Request $request)
    {
        if (!config('audit.telemetry_enabled')) return response()->noContent();
        $data = $request->validate([
            'events'=>'required|array|min:1|max:20',
            'events.*.event'=>'required|in:ui.navigation,ui.action,ui.form.submit,ui.feedback,ui.error,ui.asset_failed,ui.promise_rejected,ui.request_failed,demo.business.saved,demo.family.saved,demo.memories.saved',
            'events.*.page'=>'required|in:home,family,person,businesses,business,movements,users,login,invitation,unknown',
            'events.*.page_id'=>'nullable|uuid','events.*.correlation_id'=>'nullable|uuid',
            'events.*.action'=>'nullable|in:person,business,movement,export,story,document,portrait,invite,accept,refresh,import,logout,login,register,password,settings,product,sale,closing,review,ticket,share,navigate,edit,users',
            'events.*.resource'=>'nullable|string|max:500','events.*.line'=>'nullable|integer|min:0|max:10000000',
            'events.*.status'=>'nullable|integer|min:100|max:599',
            'events.*.exception_type'=>'nullable|in:Error,TypeError,RangeError,SyntaxError,ReferenceError,DOMException,Other',
        ]);
        foreach ($data['events'] as $event) {
            $name = $event['event']; unset($event['event']);
            $event=array_intersect_key($event,array_flip(['page','page_id','correlation_id','action','resource','line','status','exception_type']));
            if (isset($event['resource'])) $event['resource'] = Audit::resource($event['resource']);
            $error = in_array($name,['ui.error','ui.asset_failed','ui.promise_rejected','ui.request_failed'],true);
            Audit::write('client.'.$name,['source'=>'browser','outcome'=>$error ? 'reported_error':'reported']+$event,$error ? 'warning':'info');
        }
        return response()->noContent();
    }
}
