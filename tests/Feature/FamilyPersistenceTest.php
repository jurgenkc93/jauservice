<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FamilyPersistenceTest extends TestCase
{
    use RefreshDatabase;

    private function account(): object
    {
        $this->postJson('/api/register', ['name'=>'Mi familia', 'email'=>'owner@example.com',
            'password'=>'MiClaveSegura2026', 'password_confirmation'=>'MiClaveSegura2026'])->assertCreated();
        return DB::table('family_trees')->first();
    }

    private function profile(array $overrides = []): array
    {
        return $overrides + ['revision'=>0, 'stories'=>[['id'=>'story-1', 'title'=>'Recuerdo', 'text'=>'Mi historia', 'date'=>'1994-01-01', 'images'=>[]]],
            'documents'=>[['id'=>'doc-1', 'title'=>'Carta', 'description'=>'Una carta familiar', 'date'=>'', 'name'=>'carta.txt']]];
    }

    private function save(int $tree, int $person, array $profile, array $files = [], bool $import = false)
    {
        return $this->post("/api/trees/{$tree}/people/{$person}/memories", [
            'profile'=>json_encode($profile), 'files'=>$files, 'import'=>$import ? '1':'0',
        ], ['Accept'=>'application/json']);
    }

    public function test_people_relationships_and_private_memories_survive_a_new_session(): void
    {
        Storage::fake('family');
        $tree = $this->account();
        $people = json_decode($tree->people, true);
        $people[0]['mother'] = 2;
        $people[] = ['id'=>2, 'name'=>'Madre', 'birth'=>'1960', 'mother'=>0, 'father'=>0, 'spouses'=>[3]];
        $people[] = ['id'=>3, 'name'=>'Padre', 'birth'=>'1958', 'mother'=>0, 'father'=>0, 'spouses'=>[2]];
        $people[0]['father'] = 3;
        $this->putJson('/api/trees/'.$tree->id, ['revision'=>1, 'people'=>$people])->assertOk();
        $saved = $this->save($tree->id, 1, $this->profile(), ['doc-1'=>UploadedFile::fake()->createWithContent('carta.txt','Historia privada')])
            ->assertOk()->assertJsonPath('stories.0.text','Mi historia')->json();
        $url = $saved['documents'][0]['url'];
        $this->get($url)->assertOk()->assertDownload('carta.txt');
        $this->assertDatabaseHas('family_assets', ['name'=>'carta.txt', 'kind'=>'document']);
        $asset = DB::table('family_assets')->first();
        Storage::disk('family')->assertExists($asset->path);
        $this->assertStringNotContainsString('path', json_encode($saved));

        $this->postJson('/api/logout')->assertOk();
        Auth::forgetGuards();
        $this->flushSession(); // no browser cache or previous session is involved
        $this->getJson('/api/trees/'.$tree->id)->assertUnauthorized();
        $this->getJson($url)->assertUnauthorized();
        $this->postJson('/api/login',['email'=>'owner@example.com','password'=>'MiClaveSegura2026'])->assertOk();
        $this->getJson('/api/trees/'.$tree->id)->assertOk()->assertJsonPath('people.0.mother',2)
            ->assertJsonPath('people.0.father',3)->assertJsonPath('people.1.spouses.0',3);
        $this->getJson("/api/trees/{$tree->id}/people/1/memories")->assertOk()
            ->assertJsonPath('stories.0.text','Mi historia')->assertJsonPath('documents.0.url',$url);
        $this->get($url)->assertOk();
        $this->get('/familia')->assertOk()->assertSee('Madre');

        $stranger = User::factory()->create();
        $this->actingAs($stranger)->getJson('/api/trees/'.$tree->id)->assertForbidden();
        $this->getJson("/api/trees/{$tree->id}/people/1/memories")->assertForbidden();
        $this->getJson($url)->assertForbidden();
        $this->save($tree->id,1,$this->profile())->assertForbidden();
        $this->postJson('/api/trees/'.$tree->id.'/import',['source'=>str_repeat('a',32),'people'=>$people])->assertForbidden();
    }

    public function test_import_is_repeatable_preserves_relationships_and_does_not_overwrite_edits(): void
    {
        Storage::fake('family');
        $tree = $this->account();
        $data = ['source'=>str_repeat('b',32), 'people'=>[
            ['id'=>1, 'name'=>'Hija', 'mother'=>2, 'father'=>0, 'spouses'=>[], 'userId'=>999, 'referencePerson'=>2, 'kinshipCode'=>'child'],
            ['id'=>2, 'name'=>'Madre', 'mother'=>0, 'father'=>0, 'spouses'=>[3], 'partnerLabels'=>[3=>'Expareja']],
            ['id'=>3, 'name'=>'Pareja', 'mother'=>0, 'father'=>0, 'spouses'=>[2]],
        ]];
        $first = $this->postJson('/api/trees/'.$tree->id.'/import',$data)->assertOk()->assertJsonPath('imported',3)->json();
        $target = $first['mapping'][1];
        $this->assertSame($first['mapping'][2], $first['people'][1]['mother']);
        $this->assertSame($first['mapping'][2], $first['people'][1]['referencePerson']);
        $this->assertArrayNotHasKey('userId',$first['people'][1]);
        $this->assertSame('Expareja',$first['people'][2]['partnerLabels'][$first['mapping'][3]]);
        $profile = $this->profile();
        $saved = $this->save($tree->id,$target,$profile,['doc-1'=>UploadedFile::fake()->createWithContent('carta.txt','Importado')],true)->assertOk()->json();
        $saved['stories'][0]['text'] = 'Editado en el servidor';
        $this->save($tree->id,$target,$saved)->assertOk();
        $this->postJson('/api/trees/'.$tree->id.'/import',$data)->assertOk()->assertJsonPath('imported',0)->assertJsonPath('skipped',3)
            ->assertJsonCount(4,'people')->assertJsonPath('mapping.1',$target);
        $this->save($tree->id,$target,$profile,[],true)->assertOk()->assertJsonCount(1,'stories')
            ->assertJsonCount(1,'documents')->assertJsonPath('stories.0.text','Editado en el servidor');
        $this->assertDatabaseCount('family_imports',3);
        $this->assertDatabaseCount('family_profiles',1);
        $this->assertDatabaseCount('family_assets',1);
    }

    public function test_stale_edits_and_invalid_uploads_are_rejected_without_leaving_files(): void
    {
        Storage::fake('family');
        $tree = $this->account();
        $this->save($tree->id,1,$this->profile(),['doc-1'=>UploadedFile::fake()->createWithContent('carta.txt','Texto')])->assertOk();
        $this->save($tree->id,1,$this->profile())->assertStatus(409);
        $bad = $this->profile(['revision'=>1]);
        $bad['documents'][] = ['id'=>'valid', 'title'=>'Válido', 'name'=>'valid.txt'];
        $bad['documents'][] = ['id'=>'bad', 'title'=>'Ejecutable', 'name'=>'bad.txt'];
        $this->save($tree->id,1,$bad,['valid'=>UploadedFile::fake()->createWithContent('valid.txt','Texto'),
            'bad'=>UploadedFile::fake()->createWithContent('bad.txt',"\x7fELF\x02".str_repeat("\0",100))->mimeType('application/x-executable')])->assertUnprocessable();
        $this->assertCount(1, Storage::disk('family')->allFiles());
        $this->assertDatabaseCount('family_assets',1);
        $this->getJson("/api/trees/{$tree->id}/people/1/memories")->assertJsonPath('revision',1)->assertJsonCount(1,'documents');
        $this->getJson("/api/trees/{$tree->id}/people/999/memories")->assertNotFound();
    }

    public function test_existing_account_profiles_can_explicitly_reuse_server_people(): void
    {
        $tree = $this->account();
        $data = ['source'=>str_repeat('c',32), 'people'=>json_decode($tree->people,true), 'reuseExisting'=>true];
        $this->postJson('/api/trees/'.$tree->id.'/import',$data)->assertOk()->assertJsonPath('imported',0)
            ->assertJsonPath('mapping.1',1)->assertJsonCount(1,'people');
        $this->postJson('/api/trees/'.$tree->id.'/import',$data)->assertOk()->assertJsonPath('imported',0);
        $this->assertDatabaseCount('family_imports',1);
    }
}
