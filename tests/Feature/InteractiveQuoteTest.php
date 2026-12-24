<?php

namespace Tests\Feature;

use App\Models\CatalogPackage;
use App\Models\InteractiveQuote;
use App\Models\User;
use App\Services\QuoteAmount;
use App\Services\QuoteRules;
use Database\Seeders\ServiceCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InteractiveQuoteTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/cotizador';

    private const ADMIN = '/administracion/cotizador';

    private const DOMAIN = 'sitios/extras/dominio';

    private const FORM = 'sitios/extras/formulario';

    private const HOST = 'sitios/maintenance/hospedaje';

    private const PUBLISH = 'sitios/setup/publicacion';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('catalog');
        $this->seed(ServiceCatalogSeeder::class);
    }

    private function make(string $package, array $services = [], string $mode = 'base'): array
    {
        $family = explode('/', $package)[0];
        $services = array_map(fn ($id) => ['id' => $id, 'quantity' => 1], $services);

        return compact('family', 'package', 'services', 'mode');
    }

    private function preview(array $selection)
    {
        return $this->postJson(self::URL.'/calcular', compact('selection'));
    }

    private function issue(array $selection, array $extra = []): InteractiveQuote
    {
        $fingerprint = $this->preview($selection)->assertOk()->json('fingerprint');
        $id = $this->postJson(self::URL, $extra + compact('selection', 'fingerprint') + ['intent' => 'issue'])
            ->assertOk()->json('id');

        return InteractiveQuote::findOrFail($id);
    }

    public function test_only_quote_managers_can_discount_and_each_proposal_has_its_own_services(): void
    {
        $discount = ['id' => self::DOMAIN, 'type' => 'fixed', 'value' => '99.75'];
        $base = $this->make('sitios/express', [self::DOMAIN], 'm-Solo%20archivos');
        $option = $base + ['discounts' => [$discount]];
        $selection = ['proposals' => [$option]];
        $this->preview($option)->assertUnprocessable();
        $this->preview($selection)->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->postJson(self::URL, compact('selection'))->assertForbidden();
        $this->actingAs(User::factory()->create(['is_superadmin' => true]));
        $this->get(self::ADMIN)->assertSee('Agregar propuesta')->assertDontSee('Guardar reglas');
        $this->preview($selection)->assertOk()->assertJsonPath('proposals.0.totals.once.min', 149025);
        foreach ([
            [$discount, $discount], [['value' => '600.01'] + $discount], [['value' => '-2'] + $discount],
            [['value' => '10.333'] + $discount], [['id' => self::HOST] + $discount],
            [['type' => 'percent', 'value' => '100.01'] + $discount],
        ] as $discounts) {
            $this->preview(['proposals' => [$base + compact('discounts')]])->assertUnprocessable();
        }
        foreach ([
            $this->make('sitios/landing', [self::DOMAIN, self::DOMAIN]),
            $this->make('sitios/landing', [self::FORM]),
            $this->make('sitios/express-mini', [self::DOMAIN]),
            $this->make('sistemas/plataforma') + ['discounts' => [['id' => 'sistemas/plataforma'] + $discount]],
            $this->make('sistemas/desarrollo') + ['diagnostic' => '4000', 'discounts' => [
                ['id' => 'sistemas/desarrollo', 'type' => 'percent', 'value' => '90']]],
            ['family' => 'sistemas'] + $base,
            $base + ['price' => 1],
        ] as $invalid) {
            $this->preview(['proposals' => [$option, $invalid]])->assertUnprocessable();
        }
        $this->preview(['proposals' => []])->assertUnprocessable();
        $this->preview(['proposals' => array_fill(0, 11, $base)])->assertUnprocessable();
        $this->assertDatabaseCount('interactive_quotes', 0);
    }

    public function test_discounts_apply_once_after_quantity_and_preserve_ranges_and_periods(): void
    {
        $this->actingAs(User::factory()->create(['is_superadmin' => true]));
        $local = $this->make('informacion/local', ['informacion/maintenance/local']);
        $local['services'][0]['quantity'] = 3;
        $local['discounts'] = [
            ['id' => 'informacion/local', 'type' => 'percent', 'value' => '12.50'],
            ['id' => 'informacion/maintenance/local', 'type' => 'fixed', 'value' => '100.25'],
        ];
        $web = $this->make('sitios/express', [self::HOST], 'm-'.rawurlencode('Con publicación inicial'));
        $web['discounts'] = [['id' => self::HOST, 'type' => 'percent', 'value' => '12.50']];
        $this->preview(['proposals' => [$local, $web]])->assertOk()
            ->assertJsonMissingPath('totals')
            ->assertJsonPath('proposals.0.totals.once.min', 1093750)
            ->assertJsonPath('proposals.0.totals.once.max', 2187500)
            ->assertJsonPath('proposals.0.totals.event.min', 259975)
            ->assertJsonPath('proposals.0.totals.event.savings', '$100.25')
            ->assertJsonPath('proposals.1.totals.once.min', 129000)
            ->assertJsonPath('proposals.1.totals.monthly.min', 13037);
        $landing = $this->make('sitios/landing');
        $landing['discounts'] = [['id' => 'sitios/landing', 'type' => 'percent', 'value' => '100']];
        $this->preview(['proposals' => [$landing]])->assertOk()
            ->assertJsonPath('proposals.0.totals.once.subtotal', 'Desde $4,900.00')
            ->assertJsonPath('proposals.0.totals.once.text', 'Sin costo');
    }

    public function test_comparison_keeps_snapshot_and_only_one_current_formal_option_can_be_accepted(): void
    {
        $this->actingAs(User::factory()->create(['is_superadmin' => true]));
        $formal = $this->make('sitios/express', [self::DOMAIN], 'm-Solo%20archivos');
        $formal['discounts'] = [['id' => self::DOMAIN, 'type' => 'percent', 'value' => '10']];
        $estimate = $this->make('sitios/landing', [self::DOMAIN]);
        $selection = ['proposals' => [$estimate, $formal]];
        $draft = $this->issue($selection, ['intent' => 'draft']);
        $this->get(self::ADMIN.'?draft='.$draft->id)->assertOk();
        $quote = $this->issue($selection, ['draft' => $draft->id, 'revision' => 1]);
        $snapshot = $quote->snapshot;
        $url = self::URL.'/'.$quote->id;
        CatalogPackage::whereCode('express')->update(['name' => 'Cambio posterior']);
        $this->get($url)->assertOk()->assertSee('$1,530.00')->assertDontSee('Cambio posterior')->assertSee('Propuesta 2');
        $accept = ['action' => 'accept', 'revision' => 2];
        foreach ([null, 1, 3] as $proposal) {
            $this->postJson($url, $accept + compact('proposal'))->assertUnprocessable();
        }
        $this->postJson($url, $accept + ['proposal' => 2])->assertRedirect();
        $this->assertSame(2, $quote->refresh()->selection['acceptedProposal']);
        $this->assertEquals($snapshot, $quote->snapshot);
        $this->postJson($url, ['action' => 'accept', 'revision' => 3, 'proposal' => 1])->assertUnprocessable();
        $other = $this->issue($selection);
        $this->travel(40)->days();
        $this->postJson(self::URL.'/'.$other->id, ['action' => 'accept', 'revision' => 1, 'proposal' => 2])->assertUnprocessable();
        $this->get(self::ADMIN.'?from='.$other->id)->assertOk();
        $this->actingAs(User::factory()->create(['is_superadmin' => true]))->get($url)->assertNotFound();
    }

    public function test_every_public_package_and_mode_uses_catalog_prices_and_rejects_tampering(): void
    {
        $this->get(self::URL)->assertOk();
        $packages = app(QuoteRules::class)->read()['packages'];
        $this->assertCount(14, $packages);
        foreach ($packages as $id => $p) {
            foreach ($p['modes'] as $key => $m) {
                $this->preview($this->make($id, [], $key))->assertOk()->assertJsonPath('lines.0.price', $m['price']);
            }
        }
        $published = 'm-'.rawurlencode('Con publicación inicial');
        $this->preview($this->make('sitios/express', [self::HOST, self::DOMAIN], $published))
            ->assertOk()->assertJsonPath('totals.once.min', 189000)->assertJsonPath('totals.monthly.min', 14900)
            ->assertJsonPath('estimate', false)->assertJsonCount(3, 'lines');
        $this->preview($this->make('sitios/landing', [self::PUBLISH, self::HOST]))
            ->assertOk()->assertJsonPath('totals.once.min', 520000)->assertJsonPath('totals.once.max', null);
        $this->preview($this->make('sitios/landing', [self::HOST]) + ['external' => true])->assertOk();
        $invalid = [
            ['family' => 'sistemas'] + $this->make('sitios/landing'),
            $this->make('sitios/landing', ['sistemas/setup/despliegue']),
            $this->make('sitios/landing', [self::FORM]),
            $this->make('sitios/landing', [self::HOST]),
            $this->make('sitios/landing', [self::PUBLISH]) + ['external' => true],
            $this->make('sitios/express', [self::PUBLISH], $published),
            $this->make('sitios/express', [self::HOST, 'sitios/maintenance/estatico'], $published),
            $this->make('sistemas/desarrollo', ['sistemas/maintenance/aplicacion', 'sistemas/maintenance/servidor']),
            $this->make('sitios/express-mini', [self::DOMAIN]),
            $this->make('sitios/catalogo', [self::DOMAIN, self::DOMAIN]),
            $this->make('sitios/catalogo') + ['price' => 0],
            $this->make('sitios/catalogo', [], $published),
            $this->make('informacion/local', ['informacion/setup/local']),
        ];
        $two = $this->make('sitios/catalogo', [self::DOMAIN]);
        $two['services'][0]['quantity'] = 2;
        foreach ([...$invalid, $two] as $selection) {
            $this->preview($selection)->assertUnprocessable();
            $this->postJson(self::URL, compact('selection') + ['intent' => 'issue', 'fingerprint' => str_repeat('a', 64)])
                ->assertUnprocessable();
        }
        $this->assertDatabaseCount('interactive_quotes', 0);
    }

    public function test_quantities_ranges_pending_and_software_stages(): void
    {
        $local = $this->make('informacion/local', ['informacion/maintenance/local']);
        $local['services'][0]['quantity'] = 3;
        $this->preview($local)->assertOk()->assertJsonPath('totals.event.min', 270000)
            ->assertJsonPath('totals.once.min', 1250000)->assertJsonPath('totals.once.max', 2500000);
        $this->preview($this->make('sistemas/brief'))->assertJsonPath('totals.once.min', 0);
        $diagnosis = $this->make('sistemas/diagnostico');
        $this->preview($diagnosis)->assertJsonPath('totals.once.min', 300000)->assertJsonPath('totals.once.max', 500000);
        $this->preview($diagnosis + ['diagnostic' => '4000'])->assertUnprocessable();
        $dev = $this->make('sistemas/desarrollo');
        $this->preview($dev + ['diagnostic' => '4000.25'])->assertOk()->assertJsonCount(2, 'lines')
            ->assertJsonPath('totals.once.min', 1099975)->assertJsonPath('totals.once.max', 5099975);
        $this->preview($dev + ['diagnostic' => '9000'])->assertUnprocessable();
        $this->preview($this->make('sistemas/plataforma'))->assertJsonPath('totals.phase.min', null)
            ->assertJsonPath('totals.phase.pending', true);
        $proposal = $this->issue($this->make('sitios/express', ['sitios/extras/cambios'], 'm-Solo%20archivos'));
        $this->assertTrue($proposal->snapshot['estimate']);
        $this->assertTrue($proposal->snapshot['totals']['once']['pending']);
        $this->assertNull($proposal->snapshot['lines'][1]['min']);
        $this->postJson(self::URL.'/'.$proposal->id, ['action' => 'accept', 'revision' => 1])->assertUnprocessable();
        $this->assertSame('annual', QuoteAmount::parse('$9,000/año')['period']);
        $this->assertSame('quarterly', QuoteAmount::parse('$90 trimestral')['period']);
        $this->assertSame('pending', QuoteAmount::parse('por definir')['kind']);
    }

    public function test_calendar_expiry_immutable_snapshot_and_repricing_of_new_version(): void
    {
        $this->travelTo(Carbon::parse('2028-01-31 16:00', InteractiveQuote::ZONE));
        $selection = $this->make('sitios/express-mini');
        $quote = $this->issue($selection);
        $url = self::URL.'/'.$quote->id;
        $this->assertSame('2028-02-29', $quote->valid_until);
        $this->get($url)->assertOk()->assertSee($quote->folio())->assertSee('Aceptar cotización');
        $original = $quote->snapshot;
        CatalogPackage::whereCode('express-mini')->update(['price' => '$810', 'name' => 'Nombre actualizado']);
        $this->postJson(self::URL, compact('selection') + ['intent' => 'issue', 'fingerprint' => $original['fingerprint']])->assertConflict();
        $this->assertSame($original, $quote->refresh()->snapshot);
        $this->get($url)->assertDontSee('Nombre actualizado')->assertSee('$600.00');
        $this->travelTo(Carbon::parse('2028-02-29 23:59', InteractiveQuote::ZONE));
        $this->assertSame('issued', $quote->state());
        $this->travelTo(Carbon::parse('2028-03-01 00:00', InteractiveQuote::ZONE));
        $this->get($url)->assertSee('Vencida')->assertSee('Generar nueva versión')->assertDontSee('Aceptar cotización');
        $this->postJson($url, ['action' => 'accept', 'revision' => 1])->assertUnprocessable();
        $new = $this->issue($selection, ['from' => $quote->id]);
        $this->assertSame(2, $new->version);
        $this->assertSame(81000, $new->snapshot['totals']['once']['min']);
        $this->postJson(self::URL.'/'.$new->id, ['action' => 'accept', 'revision' => 1])->assertRedirect();
        $this->assertSame('accepted', $new->refresh()->state());
        $this->assertSame('expired', $quote->refresh()->state());
        $this->flushSession();
        $this->get($url)->assertNotFound();
        $this->get(self::URL.'?from='.$quote->id)->assertNotFound();
    }

    public function test_draft_revision_cancel_and_account_privacy(): void
    {
        $this->actingAs(User::factory()->create());
        $selection = $this->make('sitios/express-mini');
        $draft = $this->issue($selection, ['intent' => 'draft']);
        $this->assertNull($draft->valid_until);
        $this->get(self::URL.'?draft='.$draft->id)->assertOk()->assertSee('Edita tu borrador');
        $fields = ['draft' => $draft->id, 'revision' => 1];
        $quote = $this->issue($selection, $fields);
        $this->assertSame($draft->id, $quote->id);
        $this->postJson(self::URL, $fields + compact('selection') + ['intent' => 'draft', 'fingerprint' => $quote->snapshot['fingerprint']])->assertConflict();
        $url = self::URL.'/'.$quote->id;
        $this->postJson($url, ['action' => 'cancel', 'revision' => 2])->assertRedirect();
        $this->assertSame('cancelled', $quote->refresh()->state());
        $this->postJson($url, ['action' => 'accept', 'revision' => 3])->assertUnprocessable();
        $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
    }

    public function test_included_publication_and_services_cannot_be_added_again_and_hidden_packages_are_rejected(): void
    {
        $this->actingAs(User::factory()->create(['is_superadmin' => true]));
        $package = 'sitios/catalogo';
        $services = [];
        foreach (app(QuoteRules::class)->read(true)['packages'][$package]['services'] as $id => $service) {
            $state = match ($id) {
                self::DOMAIN => 'included',
                self::FORM => 'hidden',
                default => 'optional',
            };
            $services[] = compact('state', 'id') + ['period' => 'auto'];
        }
        $this->putJson(self::ADMIN, compact('package', 'services') + ['revision' => 1, 'publication' => ['base']])->assertRedirect();
        foreach ([self::FORM, self::PUBLISH, self::DOMAIN] as $id) {
            $this->preview($this->make($package, [$id]))->assertUnprocessable();
        }
        $this->preview($this->make($package, [self::HOST]))->assertOk()->assertJsonCount(2, 'lines')
            ->assertJsonPath('totals.once.min', 750000)->assertJsonPath('totals.monthly.min', 14900);
        CatalogPackage::whereCode('catalogo')->update(['is_visible' => false]);
        $this->preview($this->make($package))->assertUnprocessable();
        $this->assertArrayNotHasKey($package, app(QuoteRules::class)->read()['packages']);
    }

    public function test_admin_configures_dependencies_exclusions_frequency_and_validity_by_id(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]))->get(self::ADMIN)->assertForbidden();
        $this->actingAs(User::factory()->create(['is_superadmin' => true]))->get(self::ADMIN)->assertOk();
        $this->putJson(self::ADMIN, ['revision' => 1, 'months' => 0])->assertUnprocessable();
        $this->putJson(self::ADMIN, ['revision' => 1, 'months' => 2])->assertOk()->assertJson(['months' => 2, 'revision' => 2]);
        $this->putJson(self::ADMIN, ['revision' => 1, 'months' => 3])->assertConflict();
        $package = 'sitios/catalogo';
        $services = [];
        foreach (app(QuoteRules::class)->read(true)['packages'][$package]['services'] as $id => $s) {
            $services[$id] = ['id' => $id, 'state' => $s['state'], 'needsSite' => $s['needsSite'], 'period' => 'auto'];
        }
        $services[self::DOMAIN]['requires'] = [self::PUBLISH];
        $services[self::DOMAIN]['excludes'] = [self::FORM];
        $services[self::DOMAIN]['multiple'] = true;
        $services[self::DOMAIN]['period'] = 'annual';
        $services[self::PUBLISH]['requires'] = [self::DOMAIN];
        $data = fn ($rows) => ['package' => $package, 'revision' => 2, 'services' => array_values($rows)];
        $this->putJson(self::ADMIN, $data($services))->assertUnprocessable();
        unset($services[self::PUBLISH]['requires']);
        $this->putJson(self::ADMIN, $data($services))->assertRedirect();
        CatalogPackage::whereCode('catalogo')->update(['name' => 'Marca nueva']);
        $this->preview($this->make($package, [self::DOMAIN]))->assertUnprocessable();
        $this->preview($this->make($package, [self::FORM, self::PUBLISH, self::DOMAIN]))->assertUnprocessable();
        $selection = $this->make($package, [self::PUBLISH, self::DOMAIN]);
        $selection['services'][1]['quantity'] = 2;
        $quote = $this->issue($selection);
        $this->assertSame(120000, $quote->snapshot['totals']['annual']['min']);
        $this->assertSame(780000, $quote->snapshot['totals']['once']['min']);
        $this->assertSame(now(InteractiveQuote::ZONE)->addMonthsNoOverflow(2)->toDateString(), $quote->valid_until);
    }
}
