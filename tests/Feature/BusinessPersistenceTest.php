<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class BusinessPersistenceTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $email='business@example.com'): User
    {
        $this->postJson('/api/register',['name'=>'Propietario','email'=>$email,'password'=>'MiClaveSegura2026','password_confirmation'=>'MiClaveSegura2026'])->assertCreated();
        $user=User::where('email',$email)->firstOrFail();$user->forceFill(['is_admin'=>true])->save();$this->actingAs($user);return $user;
    }

    private function base(): array
    {
        return ['businesses'=>[['id'=>1,'name'=>'Mi café','type'=>'Negocio','description'=>'Cafetería','icon'=>'☕'],
            ['id'=>2,'name'=>'Taller','type'=>'Trabajo independiente','description'=>'Servicios','icon'=>'▦']],
            'products'=>[['id'=>'coffee','business'=>1,'name'=>'Café original','priceCents'=>1999],['id'=>'service','business'=>2,'name'=>'Servicio','priceCents'=>10000]],
            'movements'=>[],'sales'=>[],'closings'=>[]];
    }

    private function sale(array $state,string $id='sale-1',string $date='2026-12-01'): array
    {
        $state['sales'][] = ['id'=>$id,'business'=>1,'businessName'=>'Mi café','movementId'=>'income-'.$id,'date'=>$date,
            'method'=>'Efectivo','folio'=>'V-'.strtoupper(substr($id,0,8)),'totalCents'=>2468,
            'items'=>[['productId'=>'coffee','name'=>'Café original','unitCents'=>1234,'quantity'=>2,'totalCents'=>2468]]];
        $state['movements'][] = ['id'=>'income-'.$id,'business'=>1,'date'=>$date,'type'=>'income','amount'=>24.68,
            'concept'=>'Venta acordada','category'=>'Ventas','method'=>'Efectivo','notes'=>'Precio especial','saleId'=>$id];
        return $state;
    }

    private function save(array $state,int $revision=0,?string $operation=null)
    {
        return $this->putJson('/api/business-workspace',['state'=>$state,'revision'=>$revision,'operationId'=>$operation ?? (string)Str::uuid()]);
    }

    private function closing(array $state): array
    {
        $state['closings'][] = ['id'=>'closing-1','business'=>1,'start'=>'2026-12-01','end'=>'2026-12-01','status'=>'open',
            'openingCash'=>10000,'income'=>2468,'expense'=>0,'expectedCash'=>12468,'movementIds'=>['income-sale-1']];
        return $state;
    }

    public function test_every_movement_has_a_private_reusable_ticket_scoped_to_its_business(): void
    {
        $url = '/movimientos/payment/ticket';
        $this->get($url)->assertRedirect('/');
        $owner = $this->account();
        $data = $this->sale($this->base());
        $data['movements'][] = [
            'id'=>'payment', 'business'=>2, 'date'=>'2026-12-01', 'type'=>'expense', 'amount'=>1050.25,
            'concept'=>'Material de <taller>', 'category'=>'Materiales', 'method'=>'Transferencia', 'notes'=>'Dato privado',
        ];
        $data['movements'][] = [
            'id'=>'deposit', 'business'=>1, 'date'=>'2026-12-01', 'type'=>'income', 'amount'=>500.60,
            'concept'=>'Anticipo', 'category'=>'Servicios', 'method'=>'Tarjeta',
        ];
        $data = $this->save($data)->assertOk()->json();
        $original = $this->get($url)->assertOk()->assertSee('Ticket de salida')->assertSee('Taller')
            ->assertSee('Material de <taller>')->assertSee('Transferencia')->assertSee('$1,050.25')
            ->assertSee('Descargar PDF')->assertDontSee('Dato privado')->viewData('ticket');
        $this->assertStringStartsWith('S-', $original['folio']);
        $this->get('/movimientos/deposit/ticket')->assertOk()->assertSee('Ticket de entrada')
            ->assertSee('$500.60')->assertSee('Anticipo')->assertSee('Tarjeta');
        $this->get('/movimientos/income-sale-1/ticket')->assertOk()->assertSee('Ticket de venta')
            ->assertSee('Café original')->assertSee('V-SALE-1')->assertSee('$24.68')->assertSee('$12.34');
        $data['businesses'][1]['name'] = 'Nuevo nombre';
        $this->save($data, 1)->assertOk();
        $this->assertSame($original, $this->get($url)->assertOk()->viewData('ticket'));
        $this->assertDatabaseCount('business_movements', 3);
        $this->assertDatabaseCount('business_sales', 1);
        $this->get('/movimientos/invalid/ticket')->assertNotFound();

        $reader = User::factory()->create(['is_admin'=>true]);
        $this->actingAs($reader)->get($url)->assertNotFound();
        $query = '?workspace_owner='.$owner->id;
        $this->get($url.$query)->assertForbidden();
        DB::table('business_collaborators')->insert([
            'project_id'=>DB::table('business_projects')->where('user_id', $owner->id)->where('client_id', 1)->value('id'),
            'user_id'=>$reader->id,
        ]);
        $this->get('/movimientos/deposit/ticket'.$query)->assertOk();
        $this->get($url.$query)->assertNotFound();
    }

    public function test_sale_and_income_persist_across_sessions_and_are_private_even_from_tree_collaborators(): void
    {
        $owner=$this->account();
        $saved=$this->save($this->sale($this->base()))->assertOk()->assertJsonPath('revision',1)->json();
        $this->assertDatabaseHas('business_movements',['user_id'=>$owner->id,'amount_cents'=>2468]);
        $this->assertDatabaseHas('business_sales',['user_id'=>$owner->id,'total_cents'=>2468]);
        $saleId=DB::table('business_sales')->value('id');
        $this->assertSame($saleId,DB::table('business_movements')->value('sale_id'));
        $this->postJson('/api/logout')->assertOk();Auth::forgetGuards();$this->flushSession();
        $this->getJson('/api/business-workspace')->assertUnauthorized();
        $this->postJson('/api/login',['email'=>$owner->email,'password'=>'MiClaveSegura2026'])->assertOk();
        $this->getJson('/api/business-workspace')->assertOk()->assertJsonPath('sales.0.items.0.unitCents',1234)
            ->assertJsonPath('movements.0.amount',24.68)->assertJsonPath('products.0.priceCents',1999);
        $this->getJson('/api/business-sales/sale-1')->assertOk()->assertJsonPath('totalCents',2468);
        $this->get('/negocios/1')->assertOk()->assertSee('business-persistence.js');
        $stranger=User::factory()->create(['is_admin'=>true]);
        DB::table('family_members')->insert(['tree_id'=>DB::table('family_trees')->value('id'),'user_id'=>$stranger->id,'role'=>'collaborator','created_at'=>now(),'updated_at'=>now()]);
        $this->actingAs($stranger)->getJson('/api/business-workspace')->assertOk()->assertJsonCount(0,'businesses')->assertJsonCount(0,'sales');
        $this->getJson('/api/business-sales/sale-1')->assertNotFound();
        $this->save(['businesses'=>[],'products'=>[],'movements'=>$saved['movements'],'sales'=>[],'closings'=>[]])->assertUnprocessable();
        $this->actingAs($owner)->getJson('/api/business-workspace')->assertJsonCount(1,'sales');
    }

    public function test_sales_are_atomic_totals_are_checked_and_operations_are_idempotent(): void
    {
        $this->account();$base=$this->base();$this->save($base)->assertOk();
        $invalid=$this->sale($base);$invalid['sales'][0]['totalCents']=100;
        $this->save($invalid,1)->assertUnprocessable();$this->assertDatabaseCount('business_sales',0);$this->assertDatabaseCount('business_movements',0);
        $invalid=$this->sale($base);$invalid['movements']=[];$this->save($invalid,1)->assertUnprocessable();
        $invalid=$this->sale($base);$invalid['sales'][0]['items'][0]['productId']='service';$this->save($invalid,1)->assertUnprocessable();
        $invalid=$this->sale($base);$invalid['movements'][0]['amount']=24.681;$this->save($invalid,1)->assertUnprocessable();
        $valid=$this->sale($base);$op=(string)Str::uuid();
        $this->save($valid,1,$op)->assertOk()->assertJsonPath('revision',2);
        $this->save($valid,1,$op)->assertOk()->assertJsonPath('revision',2);
        $this->assertDatabaseCount('business_sales',1);$this->assertDatabaseCount('business_movements',1);
        $this->save($valid,1)->assertStatus(409);
        $valid['products'][0]['name']='Otro';$this->save($valid,2,$op)->assertStatus(409);
    }

    public function test_historical_tickets_and_movements_cannot_be_changed_when_the_catalogue_is_edited(): void
    {
        $this->account();$state=$this->save($this->sale($this->base()))->assertOk()->json();
        $state['products'][0]['name']='Café actualizado';$state['products'][0]['priceCents']=3500;
        $state['businesses'][0]['name']='Nuevo nombre';
        $state=$this->save($state,1)->assertOk()->assertJsonPath('sales.0.items.0.name','Café original')
            ->assertJsonPath('sales.0.items.0.unitCents',1234)->assertJsonPath('sales.0.businessName','Mi café')->json();
        $bad=$state;$bad['movements'][0]['amount']=100;$this->save($bad,2)->assertUnprocessable();
        $bad=$state;$bad['sales'][0]['items'][0]['name']='Cambiado';$this->save($bad,2)->assertUnprocessable();
        $bad=$state;$bad['products'][0]['business']=2;$this->save($bad,2)->assertUnprocessable();
        $bad=$state;$bad['sales']=[];$this->save($bad,2)->assertUnprocessable();
        $this->assertDatabaseCount('business_sales',1);
    }

    public function test_closings_validate_totals_lock_periods_and_enforce_status_transitions(): void
    {
        $this->account();$state=$this->save($this->sale($this->base()))->assertOk()->json();
        $bad=$this->closing($state);$bad['closings'][0]['expectedCash']=0;$this->save($bad,1)->assertUnprocessable();
        $bad=$this->closing($state);$bad['closings'][0]['movementIds']=[];$this->save($bad,1)->assertUnprocessable();
        $state=$this->save($this->closing($state),1)->assertOk()->json();
        $bad=$this->sale($state,'sale-2');$this->save($bad,2)->assertUnprocessable();
        $bad=$state;$bad['closings'][]=array_replace($bad['closings'][0],['id'=>'overlap']);$this->save($bad,2)->assertUnprocessable();
        $bad=$state;$bad['closings'][0]['status']='reviewed';$this->save($bad,2)->assertUnprocessable();
        $state['closings'][0]['status']='closed';$state['closings'][0]['actualCash']=12400;
        $state=$this->save($state,2)->assertOk()->assertJsonPath('closings.0.actualCash',12400)->json();
        $bad=$state;$bad['closings'][0]['actualCash']=1;$this->save($bad,3)->assertUnprocessable();
        $state['closings'][0]['status']='reviewed';$state=$this->save($state,3)->assertOk()->json();
        $bad=$state;$bad['closings'][0]['status']='open';$this->save($bad,4)->assertUnprocessable();
        $this->assertDatabaseHas('business_closings',['status'=>'reviewed','expected_cents'=>12468]);
    }

    public function test_browser_import_preserves_links_tickets_and_closed_cuts_and_can_be_repeated(): void
    {
        $this->account();$state=$this->closing($this->sale($this->base()));
        $state['closings'][0]['status']='reviewed';$state['closings'][0]['actualCash']=12468;
        $source=(string)Str::uuid();$data=['source'=>$source,'state'=>$state];
        $first=$this->postJson('/api/business-workspace/import',$data)->assertOk()->assertJsonPath('imported.businesses',2)
            ->assertJsonPath('imported.sales',1)->assertJsonPath('imported.movements',1)->assertJsonCount(0,'pending')->json();
        $saved=$first['state'];$sale=$saved['sales'][0];$m=$saved['movements'][0];
        $this->assertSame($sale['id'],$m['saleId']);$this->assertSame($m['id'],$sale['movementId']);
        $this->assertSame([$m['id']],$saved['closings'][0]['movementIds']);
        $this->assertSame($saved['products'][0]['id'],$sale['items'][0]['productId']);
        $this->assertSame('V-SALE-1',$sale['folio']);
        $saved['products'][0]['name']='Editado después';$this->save($saved,$saved['revision'])->assertOk();
        $this->postJson('/api/business-workspace/import',$data)->assertOk()->assertJsonPath('imported.businesses',0)
            ->assertJsonPath('skipped.businesses',2)->assertJsonPath('imported.sales',0)->assertJsonCount(0,'pending')
            ->assertJsonPath('state.products.0.name','Editado después')->assertJsonCount(1,'state.sales');
        $this->assertDatabaseCount('business_projects',2);$this->assertDatabaseCount('business_sales',1);$this->assertDatabaseCount('business_movements',1);
    }

    public function test_invalid_import_reports_the_business_and_does_not_partially_import_its_money(): void
    {
        $this->account();$state=$this->sale($this->base());$state['sales'][0]['totalCents']=1;
        $duplicate=$state;$duplicate['products'][1]['id']='coffee';
        $this->postJson('/api/business-workspace/import',['source'=>(string)Str::uuid(),'state'=>$duplicate])->assertUnprocessable();
        $this->assertDatabaseCount('business_projects',0);
        $this->postJson('/api/business-workspace/import',['source'=>(string)Str::uuid(),'state'=>$state])->assertOk()
            ->assertJsonPath('imported.businesses',1)->assertJsonCount(1,'pending')->assertJsonPath('pending.0.business','Mi café');
        $this->assertDatabaseCount('business_projects',1);$this->assertDatabaseCount('business_sales',0);$this->assertDatabaseCount('business_movements',0);
    }
}
