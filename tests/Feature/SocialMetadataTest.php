<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SocialMetadataTest extends TestCase
{
    use RefreshDatabase;
    private function tags(string $html): array {
        $document=new \DOMDocument();@$document->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        $tags=[];
        foreach($document->getElementsByTagName('meta') as $tag){
            $key=$tag->getAttribute('property')?:$tag->getAttribute('name');
            if(str_starts_with($key,'og:')||str_starts_with($key,'twitter:')||in_array($key,['description','robots','referrer']))$tags[$key]=$tag->getAttribute('content');
        }
        foreach($document->getElementsByTagName('link') as $tag)$tags['link:'.$tag->getAttribute('rel')]=$tag->getAttribute('href');
        return $tags;
    }
    public function test_guest_preview_and_tab_use_the_exact_sidebar_logo(): void {
        $html=$this->get('http://127.0.0.1:8000/login')->assertOk()->assertSee('<title>JauService',false)->getContent();
        $tags=$this->tags($html);$image='http://127.0.0.1:8000/img/jauservice-logo.png';
        foreach(['link:icon','link:apple-touch-icon','og:image','twitter:image'] as $key)$this->assertSame($image,$tags[$key]);
        $this->assertSame('website',$tags['og:type']);$this->assertSame('summary',$tags['twitter:card']);
        $this->assertSame($tags['description'],$tags['og:description']);$this->assertSame($tags['og:title'],$tags['twitter:title']);
        [$width,$height]=getimagesize(public_path('img/jauservice-logo.png'));
        $this->assertSame((string)$width,$tags['og:image:width']);$this->assertSame((string)$height,$tags['og:image:height']);
    }
    public function test_production_metadata_uses_https_when_tls_terminates_at_coolify(): void {
        config(['app.env'=>'production','app.url'=>'https://jauservice.com','app.asset_url'=>'http://jauservice.com']);
        $tags=$this->tags($this->get('http://jauservice.com/login')->assertOk()->getContent());
        foreach(['link:icon','og:image','twitter:image','og:image:secure_url','og:url','link:canonical'] as $key)$this->assertStringStartsWith('https://jauservice.com/',$tags[$key]);
    }
    public function test_share_metadata_excludes_invitation_tokens_query_strings_and_private_identity(): void {
        $token=str_repeat('a',64);
        $tags=$this->tags($this->get('/invitaciones/'.$token.'?email=private-marker@example.com')->assertOk()->getContent());
        $this->assertSame('no-referrer',$tags['referrer']);$this->assertStringNotContainsString($token,json_encode($tags));
        $this->assertStringNotContainsString('private-marker',json_encode($tags));
        $user=User::factory()->create(['name'=>'Private identity marker','email'=>'private-marker@example.com']);
        $tags=$this->tags($this->actingAs($user)->get('/familia')->assertOk()->getContent());
        $this->assertStringNotContainsString('Private identity marker',json_encode($tags));
        $this->assertStringNotContainsString($user->email,json_encode($tags));
        $this->assertSame('noindex, nofollow, noarchive',$tags['robots']);
    }
}
