<?php

namespace App\Services;

use App\Models\BusinessProject;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class BusinessWorkspace
{
    public const TABLES = ['businesses'=>'business_projects', 'products'=>'business_products',
        'movements'=>'business_movements', 'sales'=>'business_sales', 'closings'=>'business_closings'];

    public function snapshotFor(int $owner, int $actor): array
    {
        $state = $this->snapshot($owner);
        if ($owner === $actor) return $state;
        $allowed = \App\Support\WorkspaceAccess::businessIds($actor, $owner);
        foreach (self::TABLES as $key => $table) $state[$key] = array_values(array_filter($state[$key],
            fn ($row) => in_array((int) ($key === 'businesses' ? $row['id'] : $row['business']), $allowed, true)));
        return $state;
    }

    public function snapshot(int $user): array
    {
        if (DB::transactionLevel() === 0) return DB::transaction(function () use ($user) {
            User::whereKey($user)->sharedLock()->firstOrFail();
            return $this->snapshot($user);
        });
        $state = ['revision'=>(int)(DB::table('business_ledgers')->where('user_id',$user)->value('revision') ?? 0)];
        foreach (self::TABLES as $key=>$table) {
            $state[$key] = DB::table($table)->where('user_id',$user)->orderBy('id')->pluck('content')
                ->map(fn ($v) => json_decode($v,true))->all();
        }
        $versions=DB::table('business_projects')->where('user_id',$user)->pluck('image_version','client_id');
        foreach ($state['businesses'] as &$business) {
            $version=$versions[$business['id']]??null;
            if($version)$business['imageUrl']=route('business.image',['business'=>$business['id'],'v'=>$version,'workspace_owner'=>$user],false);
        }
        unset($business);
        return $state;
    }

    public function save(int $user, array $data, int $revision, string $operation): array
    {
        $auditBefore=null; $replayed=false;
        $result=DB::transaction(function () use ($user,$data,$revision,$operation,&$auditBefore,&$replayed) {
            User::whereKey($user)->lockForUpdate()->firstOrFail();
            $ledger = DB::table('business_ledgers')->where('user_id',$user)->first();
            $hash = hash('sha256',json_encode($data));
            if ($ledger && $ledger->operation_id === $operation) {
                abort_unless(hash_equals($ledger->request_hash,$hash),409,'La operación ya se utilizó con otros datos. Actualiza los negocios.');
                $replayed=true;
                return $this->snapshot($user);
            }
            $old = $this->snapshot($user);
            $auditBefore=$old;
            abort_unless($old['revision'] === $revision,409,'Los negocios cambiaron en otra sesión. Actualiza antes de guardar.');
            $state = $this->validate($data,$old);
            $this->persist($user,$state,$old);
            $this->revision($user,$old['revision']+1,$operation,$hash);
            return $this->snapshot($user);
        });
        if ($auditBefore) foreach (array_keys(self::TABLES) as $key) Audit::changes('business.'.$key,$auditBefore[$key],$result[$key],['actor_id'=>$user,'revision'=>$result['revision']]);
        Audit::write('business.workspace.saved',['actor_id'=>$user,'revision'=>$result['revision'],'replayed'=>$replayed]);
        return $result;
    }

    private function revision(int $user,int $revision,?string $operation=null,?string $hash=null): void
    {
        DB::table('business_ledgers')->updateOrInsert(['user_id'=>$user], ['revision'=>$revision,
            'operation_id'=>$operation,'request_hash'=>$hash,'updated_at'=>now(),'created_at'=>now()]);
    }

    private function cents(mixed $amount): int
    {
        $text = (string)$amount;
        abort_unless(preg_match('/^\d{1,9}(?:\.\d{1,2})?$/',$text),422,'El importe debe tener hasta dos decimales.');
        [$whole,$fraction] = array_pad(explode('.',$text),2,'');
        $cents = (int)$whole*100+(int)str_pad($fraction,2,'0');
        abort_unless($cents > 0 && $cents <= 99999999900,422,'El importe está fuera del rango permitido.');
        return $cents;
    }

    private function unchanged(array $before,array $after,string $message): void
    {
        // Associative JSON key order is not significant.
        abort_unless($before == $after,422,$message);
    }

    public function validate(array $data,array $old,bool $import=false): array
    {
        $today=now(request()->user()?->timezone??config('app.timezone'))->toDateString();
        $id = 'required|regex:/^[a-zA-Z0-9_-]{1,80}$/';
        Validator::make($data,[
            'businesses'=>'present|array|max:1000','businesses.*'=>'required|array',
            'businesses.*.id'=>'required|integer|min:1|max:9007199254740991|distinct',
            'businesses.*.name'=>'required|string|max:80','businesses.*.description'=>'nullable|string|max:300',
            'businesses.*.type'=>'required|in:Negocio,Trabajo independiente,Proyecto personal',
            'businesses.*.icon'=>'nullable|string|max:20',
            'products'=>'present|array|max:10000','products.*.id'=>$id.'|distinct',
            'products.*.business'=>'required|integer|min:1','products.*.name'=>'required|string|max:160',
            'products.*.priceCents'=>'required|integer|min:1|max:9999999999',
            'movements'=>'present|array|max:50000','movements.*.id'=>$id.'|distinct',
            'movements.*.business'=>'required|integer|min:1','movements.*.date'=>'required|date_format:Y-m-d|before_or_equal:'.$today,
            'movements.*.type'=>'required|in:income,expense','movements.*.amount'=>'required|numeric|gt:0',
            'movements.*.concept'=>'required|string|max:100','movements.*.category'=>'required|string|max:100',
            'movements.*.method'=>'required|in:Efectivo,Transferencia,Tarjeta','movements.*.notes'=>'nullable|string|max:100000',
            'movements.*.saleId'=>'nullable|regex:/^[a-zA-Z0-9_-]{1,80}$/',
            'sales'=>'present|array|max:50000','sales.*.id'=>$id.'|distinct',
            'sales.*.business'=>'required|integer|min:1','sales.*.movementId'=>$id.'|distinct',
            'sales.*.date'=>'required|date_format:Y-m-d|before_or_equal:'.$today,'sales.*.method'=>'required|in:Efectivo,Transferencia,Tarjeta',
            'sales.*.businessName'=>'required|string|max:80','sales.*.createdAt'=>'nullable|date',
            'sales.*.folio'=>'required|string|max:100','sales.*.totalCents'=>'required|integer|min:1|max:99999999900',
            'sales.*.items'=>'required|array|min:1|max:1000','sales.*.items.*.productId'=>$id,
            'sales.*.items.*.name'=>'required|string|max:160','sales.*.items.*.quantity'=>'required|integer|min:1|max:9999',
            'sales.*.items.*.unitCents'=>'required|integer|min:1|max:9999999999','sales.*.items.*.totalCents'=>'required|integer|min:1|max:99999999900',
            'closings'=>'present|array|max:10000','closings.*.id'=>$id.'|distinct','closings.*.business'=>'required|integer|min:1',
            'closings.*.start'=>'required|date_format:Y-m-d|before_or_equal:'.$today,'closings.*.end'=>'required|date_format:Y-m-d|before_or_equal:'.$today,
            'closings.*.status'=>'required|in:open,closed,reviewed','closings.*.openingCash'=>'required|integer|min:0|max:99999999900',
            'closings.*.income'=>'required|integer|min:0','closings.*.expense'=>'required|integer|min:0',
            'closings.*.expectedCash'=>'required|integer','closings.*.movementIds'=>'present|array|max:50000',
            'closings.*.movementIds.*'=>$id,'closings.*.createdAt'=>'nullable|date','closings.*.closedAt'=>'nullable|date','closings.*.reviewedAt'=>'nullable|date',
            'closings.*.actualCash'=>'nullable|integer|min:0|max:99999999900',
        ])->validate();
        $state = $oldRecords = [];
        $allowed = [
            'businesses'=>['id','name','description','type','icon'], 'products'=>['id','business','name','priceCents'],
            'movements'=>['id','business','date','type','amount','concept','category','method','notes','saleId'],
            'sales'=>['id','business','businessName','items','totalCents','method','movementId','folio','date','createdAt'],
            'closings'=>['id','business','start','end','status','openingCash','income','expense','expectedCash','movementIds','actualCash','createdAt','closedAt','reviewedAt'],
        ];
        foreach (self::TABLES as $key=>$table) {
            $oldRecords[$key] = collect($old[$key])->keyBy('id');
            $state[$key] = array_map(function ($row) use ($key,$allowed) {
                $row = array_intersect_key($row,array_flip($allowed[$key]));
                $row['id'] = $key === 'businesses' ? (int)$row['id'] : (string)$row['id'];
                if (isset($row['business'])) $row['business'] = (int)$row['business'];
                if ($key === 'products') $row['priceCents'] = (int)$row['priceCents'];
                if ($key === 'sales') {
                    $row['totalCents'] = (int)$row['totalCents'];
                    foreach ($row['items'] as &$item) {
                        $item['productId'] = (string)$item['productId'];
                        foreach (['quantity','unitCents','totalCents'] as $field) $item[$field] = (int)$item[$field];
                    }
                    unset($item);
                }
                if ($key === 'closings') foreach (['openingCash','income','expense','expectedCash','actualCash'] as $field) {
                    if (isset($row[$field])) $row[$field] = (int)$row[$field];
                }
                return $row;
            },$data[$key]);
            $submitted = collect($state[$key])->keyBy('id');
            foreach ($old[$key] as $row) abort_unless($submitted->has($row['id']),422,'No se pueden eliminar registros financieros existentes.');
        }
        $businesses = collect($state['businesses'])->keyBy('id');
        foreach (['products','movements','sales','closings'] as $key) foreach ($state[$key] as $row) {
            abort_unless($businesses->has($row['business']),422,'Un registro pertenece a un negocio inexistente.');
            $before = $oldRecords[$key]->get($row['id']);
            if ($before) abort_unless($before['business'] === $row['business'],422,'No se puede trasladar un registro a otro negocio.');
        }
        $products = collect($state['products'])->keyBy('id');
        $movements = collect($state['movements'])->keyBy('id');
        $sales = collect($state['sales'])->keyBy('id');
        foreach ($state['sales'] as &$sale) {
            $sale['movementId'] = (string)$sale['movementId'];
            $before = $oldRecords['sales']->get($sale['id']);
            if ($before) { $this->unchanged($before,$sale,'Las ventas y sus tickets históricos no se pueden modificar.'); continue; }
            abort_if(count(array_unique(array_column($sale['items'],'productId'))) !== count($sale['items']),422,'Un producto está repetido en la venta.');
            $total = 0;
            foreach ($sale['items'] as &$item) {
                $product = $products->get((string)$item['productId']);
                abort_unless($product && $product['business'] === $sale['business'],422,'La venta contiene un producto de otro negocio o inexistente.');
                $item = array_intersect_key($item,array_flip(['productId','name','quantity','unitCents','totalCents']));
                $amount = (int)$item['quantity']*(int)$item['unitCents'];
                abort_unless($amount === (int)$item['totalCents'],422,'El importe de una línea de venta no coincide.');
                if (!$import) $item['name'] = $product['name'];
                $total += $amount;
            }
            unset($item);
            abort_unless($total <= 99999999900 && $total === (int)$sale['totalCents'],422,'El total de la venta no coincide.');
            if (!$import) {
                $sale['businessName'] = $businesses[$sale['business']]['name'];
                $sale['folio'] = 'V-'.strtoupper(substr($sale['id'],0,8));
                $sale['createdAt'] = now()->toIso8601String();
            }
            $m = $movements->get($sale['movementId']);
            abort_unless($m && ($m['saleId'] ?? null) === $sale['id'] && $m['business'] === $sale['business'] && $m['type'] === 'income'
                && $m['date'] === $sale['date'] && $m['method'] === $sale['method'] && $this->cents($m['amount']) === $total,
                422,'La venta debe guardar un único ingreso vinculado con la misma fecha, método y total.');
        }
        unset($sale);
        foreach ($state['movements'] as &$m) {
            $m['amount'] = $this->cents($m['amount'])/100;
            $before = $oldRecords['movements']->get($m['id']);
            if ($before) $this->unchanged($before,$m,'Los movimientos guardados no se pueden modificar. Registra un ajuste nuevo.');
            else foreach ($old['closings'] as $c) abort_if($c['business'] === $m['business'] && $c['start'] <= $m['date'] && $c['end'] >= $m['date'],422,'La fecha pertenece a un corte existente.');
            if (!empty($m['saleId'])) {
                $s = $sales->get($m['saleId']);
                abort_unless($s && (string)$s['movementId'] === $m['id'] && $s['business'] === $m['business'],422,'El ingreso no corresponde a una venta de este negocio.');
            }
        }
        unset($m);
        $seen = [];
        foreach ($state['closings'] as &$c) {
            abort_if($c['start'] > $c['end'],422,'El período del corte no es válido.');
            foreach ($seen as $other) abort_if($other['business'] === $c['business'] && $other['start'] <= $c['end'] && $other['end'] >= $c['start'],422,'Los períodos de los cortes no pueden superponerse.');
            $seen[] = $c;
            $rows = array_values(array_filter($state['movements'],fn ($m) => $m['business'] === $c['business'] && $m['date'] >= $c['start'] && $m['date'] <= $c['end']));
            $sum = function (string $type,bool $cash=false) use ($rows) {
                return array_sum(array_map(fn ($m) => $this->cents($m['amount']),array_filter($rows,fn ($m) => $m['type'] === $type && (!$cash || $m['method'] === 'Efectivo'))));
            };
            $ids = array_map('strval',array_column($rows,'id')); sort($ids);
            $submittedIds = array_map('strval',$c['movementIds']); sort($submittedIds);
            abort_unless($ids === $submittedIds && $sum('income') === (int)$c['income'] && $sum('expense') === (int)$c['expense']
                && (int)$c['expectedCash'] === (int)$c['openingCash']+$sum('income',true)-$sum('expense',true),422,'Los movimientos o totales del corte no coinciden con el servidor.');
            $c['movementIds'] = array_map('strval',$c['movementIds']);
            $before = $oldRecords['closings']->get($c['id']);
            if (!$before) abort_unless($import || $c['status'] === 'open',422,'Un corte nuevo debe comenzar abierto.');
            else {
                $allowedStatus = ['open'=>['open','closed'], 'closed'=>['closed','reviewed'], 'reviewed'=>['reviewed']];
                abort_unless(in_array($c['status'],$allowedStatus[$before['status']],true),422,'La transición del corte no es válida.');
                $static = fn ($v) => array_diff_key($v,array_flip(['status','actualCash','closedAt','reviewedAt']));
                $this->unchanged($static($before),$static($c),'El período y los totales de un corte guardado no se pueden modificar.');
                if ($before['status'] !== 'open') abort_unless(($before['actualCash'] ?? null) === ($c['actualCash'] ?? null),422,'No se puede cambiar el efectivo de un corte cerrado.');
            }
            if ($c['status'] !== 'open') abort_unless(isset($c['actualCash']),422,'Falta registrar el efectivo contado.');
            else abort_if(isset($c['actualCash']),422,'El efectivo contado se registra al cerrar el corte.');
            if (!$import) {
                $c['createdAt'] = $before['createdAt'] ?? now()->toIso8601String();
                if ($c['status'] !== 'open') $c['closedAt'] = $before['closedAt'] ?? now()->toIso8601String();
                else unset($c['closedAt']);
                if ($c['status'] === 'reviewed') $c['reviewedAt'] = $before['reviewedAt'] ?? now()->toIso8601String();
                else unset($c['reviewedAt']);
            }
        }
        unset($c);
        return $state;
    }

    private function persist(int $user,array $state,array $old): void
    {
        $before = [];
        foreach (self::TABLES as $key=>$table) $before[$key] = collect($old[$key])->keyBy('id');
        foreach ($state['businesses'] as $row) {
            if ($before['businesses']->get($row['id']) == $row) continue;
            BusinessProject::updateOrCreate(['user_id'=>$user,'client_id'=>$row['id']],['content'=>$row]);
        }
        $projects = DB::table('business_projects')->where('user_id',$user)->pluck('id','client_id');
        $names = array_column($state['businesses'], 'name', 'id');
        foreach (['products','sales','movements','closings'] as $key) foreach ($state[$key] as $row) {
            if ($before[$key]->get($row['id']) == $row) continue;
            $values = ['project_id'=>$projects[$row['business']], 'content'=>json_encode($row),'updated_at'=>now()];
            if ($key === 'products') $values += ['price_cents'=>$row['priceCents']];
            if ($key === 'sales') $values += ['occurred_on'=>$row['date'],'total_cents'=>$row['totalCents']];
            if ($key === 'movements') $values += ['occurred_on'=>$row['date'],'type'=>$row['type'],'amount_cents'=>$this->cents($row['amount']),
                'ticket_business_name'=>empty($row['saleId']) ? $names[$row['business']] : null,
                'sale_id'=>empty($row['saleId']) ? null : DB::table('business_sales')->where('user_id',$user)->where('client_id',$row['saleId'])->value('id')];
            if ($key === 'closings') $values += ['starts_on'=>$row['start'],'ends_on'=>$row['end'],'status'=>$row['status'],
                'opening_cents'=>$row['openingCash'],'expected_cents'=>$row['expectedCash']];
            $query = DB::table(self::TABLES[$key])->where('user_id',$user)->where('client_id',$row['id']);
            if ($query->exists()) $query->update($values);
            else DB::table(self::TABLES[$key])->insert(['user_id'=>$user,'client_id'=>$row['id'],'created_at'=>now()]+$values);
        }
    }

    public function import(int $user,string $source,array $data): array
    {
        $report = ['imported'=>array_fill_keys(array_keys(self::TABLES),0),'skipped'=>array_fill_keys(array_keys(self::TABLES),0),'pending'=>[]];
        // Validate each complete business as a unit: no sale, income or closing is imported partially.
        foreach ($data['businesses'] ?? [] as $business) {
            try {
                $counts = DB::transaction(function () use ($user,$source,$data,$business) {
                    User::whereKey($user)->lockForUpdate()->firstOrFail();
                    $old = $this->snapshot($user);
                    $fragment = ['businesses'=>[$business]];
                    foreach (['products','movements','sales','closings'] as $key) $fragment[$key] = array_values(array_filter($data[$key] ?? [],fn ($r) => (string)($r['business'] ?? '') === (string)$business['id']));
                    $empty = array_fill_keys(array_keys(self::TABLES),[]);
                    $fragment = $this->validate($fragment,$empty,true);
                    $maps = $new = [];
                    $nextBusiness = max([0,...array_column($old['businesses'],'id')])+1;
                    foreach (self::TABLES as $key=>$table) {
                        $maps[$key] = DB::table('business_imports')->where('user_id',$user)->where('source',$source)->where('entity',$key)->pluck('target_id','source_id')->all();
                        $new[$key] = [];
                        foreach ($fragment[$key] as $row) {
                            if (isset($maps[$key][$row['id']])) continue;
                            $target = $key === 'businesses' ? $nextBusiness++ : (string)Str::uuid();
                            $maps[$key][$row['id']] = $target;
                            $new[$key][] = $row;
                            DB::table('business_imports')->insert(['user_id'=>$user,'source'=>$source,'entity'=>$key,'source_id'=>(string)$row['id'],
                                'target_id'=>(string)$target,'created_at'=>now(),'updated_at'=>now()]);
                        }
                    }
                    $combined = $old;
                    foreach (self::TABLES as $key=>$table) foreach ($new[$key] as $row) {
                        $sourceId = $row['id'];
                        $row['id'] = $key === 'businesses' ? (int)$maps[$key][$sourceId] : $maps[$key][$sourceId];
                        if (isset($row['business'])) $row['business'] = (int)$maps['businesses'][$row['business']];
                        if ($key === 'sales') {
                            $row['movementId'] = $maps['movements'][$row['movementId']];
                            foreach ($row['items'] as &$item) $item['productId'] = $maps['products'][$item['productId']];
                            unset($item);
                        }
                        if ($key === 'movements' && !empty($row['saleId'])) $row['saleId'] = $maps['sales'][$row['saleId']];
                        if ($key === 'closings') $row['movementIds'] = array_map(fn ($id) => $maps['movements'][$id],$row['movementIds']);
                        $combined[$key][] = $row;
                    }
                    $validated = $this->validate($combined,$old,true);
                    $total = array_sum(array_map('count',$new));
                    if ($total) { $this->persist($user,$validated,$old); $this->revision($user,$old['revision']+1); }
                    return ['imported'=>array_map('count',$new),'skipped'=>array_map(fn ($key) => count($fragment[$key])-count($new[$key]),array_keys(self::TABLES))];
                });
                foreach (array_keys(self::TABLES) as $i=>$key) { $report['imported'][$key] += $counts['imported'][$key]; $report['skipped'][$key] += $counts['skipped'][$i]; }
                Audit::write('business.import.committed',['actor_id'=>$user,'count'=>array_sum($counts['imported']),'skipped'=>array_sum($counts['skipped'])]);
            } catch (\Illuminate\Validation\ValidationException $e) {
                Audit::write('business.import.pending',['actor_id'=>$user,'exception_type'=>$e::class],'warning');
                $report['pending'][] = ['business'=>$business['name'] ?? 'Sin nombre','message'=>collect($e->errors())->flatten()->first()];
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
                if ($e->getStatusCode() !== 422) throw $e;
                Audit::write('business.import.pending',['actor_id'=>$user,'status'=>422],'warning');
                $report['pending'][] = ['business'=>$business['name'] ?? 'Sin nombre','message'=>$e->getMessage()];
            }
        }
        $ids = array_map('strval',array_column($data['businesses'] ?? [],'id'));
        foreach (['products','movements','sales','closings'] as $key) {
            $orphans = count(array_filter($data[$key] ?? [],fn ($r) => !in_array((string)($r['business'] ?? ''),$ids,true)));
            if ($orphans) $report['pending'][] = ['business'=>'Sin negocio','message'=>"{$orphans} registros de {$key} no tienen un negocio de origen."];
        }
        return ['state'=>$this->snapshot($user)] + $report;
    }
}
