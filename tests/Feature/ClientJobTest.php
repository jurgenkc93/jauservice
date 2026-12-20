<?php

namespace Tests\Feature;

use App\Models\ClientJob;
use App\Models\QuoteClient;
use App\Models\User;
use App\Services\QuoteCatalog;
use Database\Seeders\ServiceCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClientJobTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = '/administracion/clientes';
    private const JOBS = self::BASE.'/trabajos';
    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('catalog');
        $this->seed(ServiceCatalogSeeder::class);
        $this->owner = User::factory()->create(['is_superadmin' => true]);
    }

    private function payload(): array
    {
        return [
            'name' => 'Café del Valle', 'phone' => '5550101010', 'email' => 'contacto@example.com',
            'title' => 'Sitio para cafetería', 'status' => 'quoted', 'internal_notes' => 'Anotación confidencial',
            'terms' => 'Dos entregas', 'items' => [
                ['source' => 'sitios/express/modo/Solo%20archivos', 'name' => 'Ignore', 'amount' => '890.20', 'period' => 'once'],
                ['source' => 'sitios/express/maintenance/estatico', 'name' => 'Ignore', 'amount' => '500', 'period' => 'monthly'],
                ['name' => 'Fotos', 'amount' => '100.05', 'period' => 'once'],
            ],
        ];
    }

    private function createJob(): string
    {
        $id = $this->actingAs($this->owner)->postJson(self::JOBS, $this->payload())->assertOk()->json('id');

        return self::JOBS.'/'.$id;
    }

    public function test_only_the_owning_superadmin_manages_records_and_clients(): void
    {
        $this->get(self::BASE)->assertRedirect('/');
        $this->postJson(self::JOBS, [])->assertUnauthorized();
        foreach ([[], ['is_admin' => true], ['access_role' => 'trusted']] as $role) {
            $this->actingAs(User::factory()->create($role));
            $this->get('/tareas')->assertDontSee('data-page="clientes"', false);
            $this->get(self::BASE)->assertForbidden();
            $this->postJson(self::JOBS, [])->assertForbidden();
            $this->postJson(self::JOBS.'/1/liga')->assertForbidden();
        }
        $job = $this->createJob();
        $this->get('/inicio')->assertSee('data-page="clientes"', false);
        $this->get(self::BASE)->assertOk()->assertSee('Café del Valle');
        $client = QuoteClient::sole();
        $this->deleteJson(self::BASE.'/'.$client->id, ['revision' => 0])->assertConflict();
        $this->actingAs(User::factory()->create(['is_superadmin' => true]));
        $this->get(self::BASE)->assertOk()->assertDontSee('Café del Valle')->assertDontSee('contacto@example.com');
        $this->get($job.'/cotizacion')->assertNotFound();
        $this->postJson($job.'/liga', ['revision' => 0])->assertNotFound();
        $this->deleteJson($job, ['revision' => 0])->assertNotFound();
        $this->postJson(self::JOBS, ['client_id' => $client->id] + $this->payload())->assertNotFound();
        $this->deleteJson(self::BASE.'/'.$client->id, ['revision' => 0])->assertNotFound();
    }

    public function test_quote_is_frozen_private_by_default_and_only_public_by_revocable_link(): void
    {
        $job = $this->createJob();
        $record = ClientJob::sole();
        $this->assertNull($record->share_token);
        $this->assertSame(['once' => 99025, 'monthly' => 50000], $record->quote()['totals']);
        DB::table('catalog_packages')->where('code', 'express')->delete();
        $this->get($job.'/cotizacion')->assertOk()->assertSee('Express · Solo archivos');
        $link = $this->postJson($job.'/liga', ['revision' => 0])->assertOk()->json('url');
        $this->assertMatchesRegularExpression('~/cotizacion/[a-f0-9]{64}$~', $link);
        auth()->logout();
        $this->get($link)->assertOk()->assertSee('Café del Valle')->assertSee('Dos entregas')
            ->assertSee('$990.25')->assertSee('$500.00')->assertSee('Descargar PDF')
            ->assertDontSee('Anotación confidencial')->assertDontSee('contacto@example.com')
            ->assertDontSee('5550101010')->assertDontSee('administracion')->assertDontSee('Ignore')
            ->assertHeader('Referrer-Policy', 'no-referrer')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/cotizacion/'.str_repeat('0', 64))->assertNotFound();
        $this->actingAs($this->owner);
        $data = ['client_id' => $record->client_id, 'status' => 'active'] + $this->payload();
        $this->putJson($job, ['revision' => 0] + $data)->assertConflict();
        $this->putJson($job, ['revision' => 1] + $data)->assertOk()->assertJsonPath('revoked', false);
        $this->get($link)->assertOk();
        $this->putJson($job, ['revision' => 2, 'terms' => 'Cambios'] + $data)->assertOk()->assertJsonPath('revoked', true);
        $this->get($link)->assertNotFound();
        $new = $this->postJson($job.'/liga', ['revision' => 3])->assertOk()->json('url');
        $this->assertNotSame($link, $new);
        $this->deleteJson($job.'/liga', ['revision' => 4])->assertOk();
        $this->get($new)->assertNotFound();
    }

    public function test_unpriced_prospects_and_expired_quotes_cannot_be_shared(): void
    {
        $this->actingAs($this->owner);
        $client = $this->postJson(self::BASE, ['name' => 'Ejemplo'])->assertOk()->json('id');
        $data = ['client_id' => $client, 'status' => 'lead'] + $this->payload();
        $id = $this->postJson(self::JOBS, ['items' => []] + $data)->assertOk()->json('id');
        $url = self::JOBS.'/'.$id;
        $this->postJson($url.'/liga', ['revision' => 0])->assertUnprocessable();
        $this->get($url.'/cotizacion')->assertNotFound();
        $today = now('America/Mexico_City')->toDateString();
        $this->putJson($url, ['revision' => 0, 'valid_until' => $today] + $data)->assertOk();
        $link = $this->postJson($url.'/liga', ['revision' => 1])->assertOk()->json('url');
        $this->get($link)->assertOk();
        $this->travel(1)->day();
        $this->get($link)->assertNotFound();
        $this->postJson($url.'/liga', ['revision' => 2])->assertUnprocessable();
        $this->assertDatabaseCount('quote_clients', 1);
    }

    public function test_publication_and_monthly_plans_are_not_double_charged(): void
    {
        $this->actingAs($this->owner);
        $options = app(QuoteCatalog::class)->options();
        $this->assertSame('$600', $options['sitios/express-mini']['price']);
        foreach ($options as $id => $option) {
            if (!str_starts_with($id, 'sitios/')) continue;
            $this->assertSame(
                in_array($id, ['sitios/landing', 'sitios/informativo', 'sitios/catalogo'], true),
                in_array('setup', array_column($option['services'], 'group'), true),
                $id
            );
        }

        foreach ([
            ['sitios/express/modo/Solo%20archivos', 'sitios/express', 'hospedaje', 'estatico'],
            ['sistemas/desarrollo', 'sistemas/desarrollo', 'aplicacion', 'servidor'],
        ] as [$package, $base, $first, $second]) {
            $data = $this->payload();
            $data['items'][0]['source'] = $package;
            foreach ([$first, $second] as $i => $code) {
                $source = "$base/maintenance/$code";
                $this->assertArrayHasKey($source, $options[$package]['services']);
                $data['items'][$i + 1] = ['source' => $source, 'name' => $code, 'period' => 'monthly', 'amount' => '100'];
            }
            $this->postJson(self::JOBS, $data)->assertUnprocessable()->assertJsonValidationErrors('items');
        }
        $this->assertDatabaseCount('client_jobs', 0);
    }

    public function test_invalid_prices_and_unrelated_or_duplicate_services_leave_no_partial_client(): void
    {
        $this->actingAs($this->owner);
        $options = app(QuoteCatalog::class)->options();
        $this->assertArrayNotHasKey('sitios/landing/extras/formulario', $options['sitios/landing']['services']);
        $this->assertArrayNotHasKey('informacion/local/setup/local', $options['informacion/local']['services']);
        foreach (['-1', '123.456', '1e5'] as $amount) {
            $data = $this->payload();
            $data['items'][0]['amount'] = $amount;
            $this->postJson(self::JOBS, $data)->assertUnprocessable();
        }
        $data = $this->payload();
        $data['items'][] = $data['items'][1];
        $this->postJson(self::JOBS, $data)->assertUnprocessable();
        $data['items'][3]['source'] = 'informacion/miniapp/setup/miniapp';
        $this->postJson(self::JOBS, $data)->assertUnprocessable();
        $this->assertDatabaseCount('quote_clients', 0);
        $this->assertDatabaseCount('client_jobs', 0);
    }
}
