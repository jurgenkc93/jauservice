<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicAssetUrlsTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->actingAs(\App\Models\User::factory()->create(['is_admin'=>true])); }

    private function assetUrls(string $html): array
    {
        preg_match_all('/(?:src|href)="(https?:\/\/[^" ]+\/(?:js|css|vendor|img)\/[^" ]+)"/',$html,$matches);
        $this->assertGreaterThan(15,count($matches[1]));
        foreach ($matches[1] as $url) {
            $path=parse_url(html_entity_decode($url),PHP_URL_PATH);
            $this->assertFileExists(public_path(ltrim($path,'/')));
            $this->assertStringNotContainsString('/public/',$url);
        }
        return $matches[1];
    }

    public function test_local_resources_follow_the_actual_host_and_port(): void
    {
        config(['app.asset_url'=>null,'trustedproxy.proxies'=>null]);
        $response=$this->get('http://127.0.0.1:8000/negocios')->assertOk();
        foreach ($this->assetUrls($response->getContent()) as $url) $this->assertStringStartsWith('http://127.0.0.1:8000/',$url);
    }

    public function test_trusted_coolify_proxy_produces_https_resources_without_forwarded_host_spoofing(): void
    {
        config(['app.url'=>'https://jauservice.com','app.asset_url'=>null,'trustedproxy.proxies'=>['10.42.0.5']]);
        $response=$this->withServerVariables(['REMOTE_ADDR'=>'10.42.0.5'])->withHeaders([
            'Host'=>'jauservice.com','X-Forwarded-Proto'=>'https','X-Forwarded-Port'=>'443','X-Forwarded-Host'=>'attacker.invalid',
        ])->get('http://jauservice.com/negocios')->assertOk();
        foreach ($this->assetUrls($response->getContent()) as $url) $this->assertStringStartsWith('https://jauservice.com/',$url);
        $this->assertStringNotContainsString('attacker.invalid',$response->getContent());
    }

    public function test_https_production_does_not_emit_http_urls_when_proxy_is_not_configured(): void
    {
        config(['app.env'=>'production','app.url'=>'https://jauservice.com','app.asset_url'=>null,'trustedproxy.proxies'=>null]);
        foreach (['/inicio','/familia','/negocios','/movimientos','/login'] as $path) {
            $response=$this->get('http://jauservice.com'.$path)->assertOk();
            foreach ($this->assetUrls($response->getContent()) as $url) $this->assertStringStartsWith('https://jauservice.com/',$url);
            $this->assertStringNotContainsString('http://jauservice.com',$response->getContent());
            $this->assertSame('https://jauservice.com/api/telemetry',url('/api/telemetry'));
            $this->assertStringContainsString('href="https://jauservice.com/negocios"',$response->getContent());
        }
    }

    public function test_an_http_asset_origin_is_upgraded_for_an_https_production_site(): void
    {
        config(['app.env'=>'production','app.url'=>'https://jauservice.com','app.asset_url'=>'http://jauservice.com','trustedproxy.proxies'=>null]);
        $response=$this->get('http://jauservice.com/inicio')->assertOk();
        foreach ($this->assetUrls($response->getContent()) as $url) $this->assertStringStartsWith('https://jauservice.com/',$url);
    }
}
