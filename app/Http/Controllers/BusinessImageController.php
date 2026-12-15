<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\BusinessWorkspace;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BusinessImageController extends Controller
{
    public function store(Request $request,int $business,BusinessWorkspace $workspace)
    {
        $data=$request->validate(['revision'=>'required|integer|min:0','image'=>'required|image|mimes:jpg,jpeg,png,webp|max:5120|dimensions:max_width=4096,max_height=4096']);
        $user=$request->user()->id;
        $disk=Storage::disk('business'); $path=null; $old=null;
        try {
            $result=DB::transaction(function() use($user,$business,$data,$disk,&$path,&$old,$workspace){
                User::whereKey($user)->lockForUpdate()->firstOrFail();
                $project=DB::table('business_projects')->where('user_id',$user)->where('client_id',$business)->first();
                abort_unless($project,404);
                $revision=(int)(DB::table('business_ledgers')->where('user_id',$user)->value('revision')??0);
                abort_unless($revision===(int)$data['revision'],409,'El negocio cambió. Actualiza antes de subir la imagen.');
                $version=(string)Str::uuid();
                $path=$user.'/'.$version.'.'.$data['image']->extension();
                $disk->put($path,file_get_contents($data['image']->getRealPath()));
                $old=$project->image_path;
                DB::table('business_projects')->where('id',$project->id)->update(['image_path'=>$path,'image_mime'=>$data['image']->getMimeType(),'image_size'=>$data['image']->getSize(),'image_version'=>$version,'updated_at'=>now()]);
                DB::table('business_ledgers')->updateOrInsert(['user_id'=>$user],['revision'=>$revision+1,'operation_id'=>null,'request_hash'=>null,'updated_at'=>now(),'created_at'=>now()]);
                return $workspace->snapshot($user);
            });
        } catch (\Throwable $error) {
            if($path)try{$disk->delete($path);}catch(\Throwable){Audit::write('business.image.cleanup_failed',[],'warning');}
            throw $error;
        }
        if($old)try{$disk->delete($old);}catch(\Throwable){Audit::write('business.image.cleanup_failed',[],'warning');}
        Audit::write('business.image.updated',['actor_id'=>$user,'business_id'=>$business,'revision'=>$result['revision']]);
        return response()->json($result);
    }

    public function show(Request $request,int $business)
    {
        return DB::transaction(function() use($request,$business){
            $owner=\App\Support\WorkspaceAccess::owner($request);
            \App\Support\WorkspaceAccess::project($request->user()->id,$owner,$business);
            User::whereKey($owner)->sharedLock()->firstOrFail();
            $project=DB::table('business_projects')->where('user_id',$owner)->where('client_id',$business)->first();
            abort_unless($project && $project->image_path,404);
            if($request->has('v'))abort_unless($request->query('v')===$project->image_version,404);
            $disk=Storage::disk('business'); abort_unless($disk->exists($project->image_path),404);
            return response($disk->get($project->image_path))->header('Content-Type',$project->image_mime)->header('Cache-Control','private, no-store')->header('X-Content-Type-Options','nosniff');
        });
    }
}
