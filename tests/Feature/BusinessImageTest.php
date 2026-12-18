<?php
namespace Tests\Feature;

use App\Models\User;
use App\Services\BusinessWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class BusinessImageTest extends TestCase
{
    use RefreshDatabase;
    private function image(): UploadedFile {
        return UploadedFile::fake()->createWithContent('logo.png',base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
    }
    public function test_private_workspace_and_business_image(): void {
        Storage::fake('business');
        foreach(['/inicio','/familia','/familia/1','/negocios','/negocios/1','/movimientos'] as $path)$this->get($path)->assertRedirect('/');
        $this->getJson('/api/businesses/1/image')->assertUnauthorized();
        $owner=User::factory()->create(['is_admin'=>true]);$this->actingAs($owner);
        $state=['businesses'=>[['id'=>1,'name'=>'Real','type'=>'Negocio','description'=>'','icon'=>'R']],'products'=>[],'sales'=>[],'movements'=>[],'closings'=>[]];
        app(BusinessWorkspace::class)->save($owner->id,$state,0,(string)Str::uuid());
        $saved=$this->post('/api/businesses/1/image',['revision'=>1,'image'=>$this->image()],['Accept'=>'application/json'])->assertOk()->assertJsonPath('revision',2)->json();
        $url=$saved['businesses'][0]['imageUrl'];
        $this->get($url)->assertOk()->assertHeader('Content-Type','image/png');
        $this->post('/api/businesses/1/image',['revision'=>1,'image'=>$this->image()],['Accept'=>'application/json'])->assertConflict();
        $saved['businesses'][0]['imageUrl']='https://attacker.invalid/fake.png';
        $this->putJson('/api/business-workspace',['state'=>$saved,'revision'=>2,'operationId'=>(string)Str::uuid()])->assertOk()->assertJsonPath('businesses.0.imageUrl',$url);
        $this->post('/api/businesses/1/image',['revision'=>3,'image'=>$this->image()],['Accept'=>'application/json'])->assertOk();
        $this->assertCount(1,Storage::disk('business')->allFiles());$this->get($url)->assertNotFound();
        $current=$this->getJson('/api/business-workspace')->json('businesses.0.imageUrl');
        $this->actingAs(User::factory()->create(['is_admin'=>true]))->get($current)->assertNotFound();
        $this->get('/negocios/1')->assertNotFound();
        $this->post('/api/businesses/1/image',['revision'=>4,'image'=>$this->image()],['Accept'=>'application/json'])->assertNotFound();
        $this->actingAs($owner)->get($current)->assertOk();
        $this->post('/api/businesses/1/image',['revision'=>4,'image'=>UploadedFile::fake()->createWithContent('fake.png','not an image')],['Accept'=>'application/json'])->assertUnprocessable();
        $this->post('/api/businesses/1/image',['revision'=>4,'image'=>UploadedFile::fake()->createWithContent('vector.svg','<svg xmlns="http://www.w3.org/2000/svg"/>')],['Accept'=>'application/json'])->assertUnprocessable();
        $this->post('/api/businesses/1/image',['revision'=>4,'image'=>$this->image()->size(5121)],['Accept'=>'application/json'])->assertUnprocessable();
        $this->assertCount(1,Storage::disk('business')->allFiles());
        $this->get('/familia/999999')->assertNotFound();
    }
}
