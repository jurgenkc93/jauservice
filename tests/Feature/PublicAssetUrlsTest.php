<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicAssetUrlsTest extends TestCase
{
    use RefreshDatabase;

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
        $response=$this->get('http://127.0.0.1:8000/familia')->assertOk();
        foreach ($this->assetUrls($response->getContent()) as $url) $this->assertStringStartsWith('http://127.0.0.1:8000/',$url);
    }

    public function test_trusted_coolify_proxy_produces_https_resources_without_forwarded_host_spoofing(): void
    {
        config(['app.url'=>'https://jauservice.com','app.asset_url'=>null,'trustedproxy.proxies'=>['10.42.0.5']]);
        $response=$this->withServerVariables(['REMOTE_ADDR'=>'10.42.0.5'])->withHeaders([
            'Host'=>'jauservice.com','X-Forwarded-Proto'=>'https','X-Forwarded-Port'=>'443','X-Forwarded-Host'=>'attacker.invalid',
        ])->get('http://jauservice.com/familia')->assertOk();
        foreach ($this->assetUrls($response->getContent()) as $url) $this->assertStringStartsWith('https://jauservice.com/',$url);
        $this->assertStringNotContainsString('attacker.invalid',$response->getContent());
    }
}
