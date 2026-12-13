<?php

namespace App\Http\Controllers;

use App\Support\FamilyAccess;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class FamilyMemoryController extends Controller
{
    private function payload(?object $profile, int $person): array
    {
        $content = $profile ? json_decode($profile->content, true) : ['stories'=>[], 'documents'=>[]];
        $assets = $profile ? DB::table('family_assets')->where('profile_id', $profile->id)->get()->keyBy('client_id') : collect();
        $decorate = function (array $item) use ($assets) {
            $asset = $assets->get($item['id']);
            if ($asset) $item += ['name'=>$asset->name, 'size'=>(int)$asset->size, 'mime'=>$asset->mime,
                'url'=>route('family.asset', ['asset'=>$asset->id], false)];
            return $item;
        };
        foreach ($content['stories'] as &$story) $story['images'] = array_map($decorate, $story['images']);
        unset($story);
        $content['documents'] = array_map($decorate, $content['documents']);
        return ['id'=>$person, 'revision'=>(int)($profile->revision ?? 0)] + $content;
    }

    public function show(Request $r, int $tree, int $person)
    {
        FamilyAccess::person($r, $tree, $person);
        return response()->json($this->payload(DB::table('family_profiles')->where('tree_id', $tree)->where('person_id', $person)->first(), $person));
    }

    public function save(Request $r, int $tree, int $person)
    {
        FamilyAccess::person($r, $tree, $person);
        $r->validate(['profile'=>'required|json', 'files'=>'sometimes|array|max:38', 'files.*'=>'file|max:20480', 'import'=>'sometimes|boolean']);
        $content = json_decode($r->input('profile'), true);
        abort_unless(is_array($content), 422, 'El archivo familiar no es válido.');
        $d = Validator::make($content, [
            'revision'=>'required|integer|min:0',
            'stories'=>'present|array|max:10000',
            'stories.*.id'=>'required|string|max:100|regex:/^[a-zA-Z0-9_-]+$/|distinct',
            'stories.*.title'=>'required|string|max:180',
            'stories.*.text'=>'required|string|max:1000000',
            'stories.*.date'=>'nullable|date_format:Y-m-d',
            'stories.*.createdAt'=>'nullable|string|max:50',
            'stories.*.images'=>'present|array|max:33',
            'stories.*.images.*.id'=>'required|string|max:100|regex:/^[a-zA-Z0-9_-]+$/',
            'stories.*.images.*.name'=>'required|string|max:255',
            'documents'=>'present|array|max:5',
            'documents.*.id'=>'required|string|max:100|regex:/^[a-zA-Z0-9_-]+$/|distinct',
            'documents.*.title'=>'required|string|max:180',
            'documents.*.name'=>'required|string|max:255',
            'documents.*.description'=>'nullable|string|max:100000',
            'documents.*.date'=>'nullable|date_format:Y-m-d',
            'documents.*.createdAt'=>'nullable|string|max:50',
        ])->validate();
        $written = []; $auditBefore = ['stories'=>[],'documents'=>[]];
        try {
            $result = DB::transaction(function () use ($r, $tree, $person, $d, &$written, &$auditBefore) {
                // Serialize first creation and enforce aggregate limits across collaborators.
                FamilyAccess::person($r, $tree, $person, true);
                $profile = DB::table('family_profiles')->where('tree_id', $tree)->where('person_id', $person)->first();
                $old = $profile ? json_decode($profile->content, true) : ['stories'=>[], 'documents'=>[]];
                $auditBefore = $this->payload($profile,$person);
                $import = $r->boolean('import');
                abort_unless($import || (int)($profile->revision ?? 0) === (int)$d['revision'], 409, 'Otro colaborador modificó los recuerdos. Vuelve a abrir la persona.');
                // Ignore client-provided paths/URLs/size/MIME. Only metadata is accepted.
                $stories = array_map(function ($s) {
                    $s = array_intersect_key($s, array_flip(['id','title','text','date','createdAt','images']));
                    $s['images'] = array_map(fn ($i) => array_intersect_key($i, array_flip(['id','name'])), $s['images']);
                    return $s;
                }, $d['stories']);
                $documents = array_map(fn ($v) => array_intersect_key($v, array_flip(['id','title','description','date','name','createdAt'])), $d['documents']);
                if ($import) {
                    $stories = array_merge($old['stories'], array_values(array_filter($stories, fn ($v) => !collect($old['stories'])->contains('id', $v['id']))));
                    $documents = array_merge($old['documents'], array_values(array_filter($documents, fn ($v) => !collect($old['documents'])->contains('id', $v['id']))));
                }
                $images = collect($stories)->flatMap(fn ($s) => $s['images']);
                abort_if($images->count() > 33 || count($documents) > 5, 422, 'Máximo 33 imágenes y 5 documentos por persona.');
                $items = $images->map(fn ($i) => $i + ['kind'=>'image'])->concat(array_map(fn ($v) => $v + ['kind'=>'document'], $documents));
                abort_if($items->pluck('id')->unique()->count() !== $items->count(), 422, 'Los archivos deben tener identificadores distintos.');
                if (!$profile) {
                    $profileId = DB::table('family_profiles')->insertGetId(['tree_id'=>$tree, 'person_id'=>$person,
                        'content'=>json_encode($old), 'revision'=>0, 'created_at'=>now(), 'updated_at'=>now()]);
                } else $profileId = $profile->id;
                $existing = DB::table('family_assets')->where('profile_id', $profileId)->get()->keyBy('client_id');
                foreach ($items as $item) {
                    if ($asset = $existing->get($item['id'])) {
                        abort_unless($asset->kind === $item['kind'], 422, 'El tipo del archivo no coincide.');
                        continue;
                    }
                    $file = $r->file('files.'.$item['id']);
                    abort_unless($file && $file->isValid(), 422, 'Falta un archivo adjunto.');
                    if ($item['kind'] === 'image') {
                        Validator::make(['image'=>$file], ['image'=>'required|image|mimes:jpg,jpeg,png,webp|max:20480'])->validate();
                        $size = @getimagesize($file->getRealPath());
                        abort_unless($size && $size[0]*$size[1] <= 40000000, 422, 'Máximo 40 megapíxeles por imagen.');
                    } else {
                        Validator::make(['document'=>$file], ['document'=>'required|file|mimes:pdf,doc,docx,txt|max:20480'])->validate();
                        abort_unless(preg_match('/\.(pdf|doc|docx|txt)$/i', $item['name']), 422, 'Selecciona PDF, Word o texto.');
                    }
                    $path = Storage::disk('family')->putFile("trees/{$tree}/{$person}", $file);
                    abort_unless($path, 500, 'No se pudo guardar el archivo.');
                    $written[] = $path;
                    DB::table('family_assets')->insert(['profile_id'=>$profileId, 'client_id'=>$item['id'], 'kind'=>$item['kind'],
                        'path'=>$path, 'name'=>basename(str_replace('\\','/', $item['name'])), 'mime'=>$file->getMimeType(),
                        'size'=>$file->getSize(), 'created_at'=>now(), 'updated_at'=>now()]);
                }
                $revision = (int)($profile->revision ?? 0) + 1;
                DB::table('family_profiles')->where('id', $profileId)->update(['content'=>json_encode(['stories'=>$stories, 'documents'=>$documents]),
                    'revision'=>$revision, 'updated_at'=>now()]);
                return $this->payload(DB::table('family_profiles')->find($profileId), $person);
            });
        } catch (\Throwable $e) {
            foreach ($written as $path) Storage::disk('family')->delete($path);
            Audit::write('family.memories.rolled_back',['tree_id'=>$tree,'person_id'=>$person,'count'=>count($written),'exception_type'=>$e::class],'warning');
            throw $e;
        }
        foreach (['stories','documents'] as $key) Audit::changes('family.'.$key,$auditBefore[$key],$result[$key],['tree_id'=>$tree,'person_id'=>$person,'revision'=>$result['revision']]);
        Audit::write('family.assets.saved',['tree_id'=>$tree,'person_id'=>$person,'count'=>count($written)]);
        return response()->json($result);
    }

    public function download(Request $r, int $asset)
    {
        $file = DB::table('family_assets')->find($asset);
        abort_unless($file, 404);
        $profile = DB::table('family_profiles')->find($file->profile_id);
        FamilyAccess::person($r, $profile->tree_id, $profile->person_id);
        // Only files still linked from the current content can be downloaded.
        $content = json_decode($profile->content, true);
        $ids = collect($content['stories'])->flatMap(fn ($s) => $s['images'])->pluck('id')->merge(array_column($content['documents'], 'id'));
        abort_unless($ids->contains($file->client_id) && Storage::disk('family')->exists($file->path), 404);
        return Storage::disk('family')->download($file->path, $file->name, [
            'Content-Type'=>$file->mime, 'X-Content-Type-Options'=>'nosniff', 'Cache-Control'=>'private, no-store',
        ]);
    }
}
