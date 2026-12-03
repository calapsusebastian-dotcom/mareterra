<?php

namespace Tests\Feature;

use App\Models\Allocation;
use App\Models\Commitment;
use App\Models\Farm;
use App\Models\SensoryAnalysis;
use App\Models\Variety;
use App\Models\Customer;
use App\Models\DeliveryNotice;
use App\Models\Lot;
use App\Models\PriceTable;
use App\Models\Producer;
use App\Models\Purchase;
use App\Models\User;
use App\Support\Pricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProgramaTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake();
        $this->seed();
        $this->admin = User::first();
    }

    private function user(string $role): User
    {
        return User::create(['name' => $role, 'email' => "$role@test.local", 'password' => 'secreta123', 'role' => $role]);
    }

    private function id(string $model): int
    {
        return $model::query()->value('id');
    }

    private function variety(): int
    {
        return Variety::where('name', 'Castillo')->value('id');
    }

    private function lot(): Lot
    {
        return Lot::with(Lot::WITH)->firstOrFail();
    }

    public function test_calculos_del_lote_de_ejemplo(): void
    {
        $lot = $this->lot();
        $this->assertSame(90.81, $lot->factor());
        $this->assertSame(364.61, $lot->exportableKg());
        $this->assertSame(87.0, $lot->score());
        $this->assertSame('disponible', $lot->status);
        $this->assertSame(5, $lot->presentations()['saco70']['full']);
        $this->assertSame(10, $lot->presentations()['saco35']['full']);
    }

    public function test_rangos_de_mercado_y_bandas_sca(): void
    {
        $this->assertSame(['bajo', 'medio', 'medio', 'alto'], array_map(Pricing::nyRange(...), [199.99, 200, 400, 400.01]));
        $this->assertSame([null, '85', '86', '87', '87'], array_map(Pricing::scaBand(...), [84.99, 85.75, 86.99, 87, 92]));
    }

    public function test_todas_las_pantallas_abren(): void
    {
        $lot = $this->lot();
        $producer = $lot->producer_id;
        $customer = Customer::first()->id;
        [$farm, $commitment, $sensory, $table, $admin] = [$this->id(Farm::class), $this->id(Commitment::class), $this->id(SensoryAnalysis::class), $this->id(PriceTable::class), $this->admin->id];
        $urls = [
            '/', '/clave', '/productores', '/productores/nuevo', "/productores/$producer", "/productores/$producer/editar", "/productores/$producer/fincas/nueva", "/fincas/$farm/editar",
            '/compromisos', '/compromisos/nuevo', "/compromisos/$commitment/editar", '/lotes', '/lotes?min_score=86&min_kg=1&genetics=V1', '/lotes/nuevo', "/lotes/{$lot->id}", "/lotes/{$lot->id}/editar",
            "/lotes/{$lot->id}/ficha", "/lotes/{$lot->id}/imprimir", "/lotes/{$lot->id}/fisico", "/lotes/{$lot->id}/sensorial", "/sensorial/$sensory/certificado", '/cataciones', '/inventario', '/inventario?color=rojo',
            '/compras', '/compras/simulador', "/compras/simulador?lot_id={$lot->id}&calc=1", '/precios', '/precios/tablas/nueva', "/precios/tablas/nueva?copy=$table", "/precios/tablas/$table", '/precios/simulador-cliente',
            '/clientes', '/clientes/nuevo', "/clientes/$customer", "/clientes/$customer/editar", '/asignaciones', '/auditoria', '/roles', '/roles/nuevo', '/usuarios', '/usuarios/nuevo', "/usuarios/$admin/editar", '/configuracion',
        ];
        foreach (['proyeccion', 'disponibilidad', 'cumplimiento', 'inventario', 'productores', 'compras', 'ventas', 'rentabilidad'] as $r) {
            $urls[] = "/reportes/$r";
        }
        foreach ($urls as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
        }
    }

    public function test_exportacion_a_excel(): void
    {
        $response = $this->actingAs($this->admin)->get('/reportes/inventario?excel=1')->assertOk();
        $path = $response->baseResponse->getFile()->getPathname();
        $this->assertSame('PK', file_get_contents($path, false, null, 0, 2));
        $sheet = file_get_contents('phar://'.str_replace('\\', '/', $path).'/xl/worksheets/sheet1.xml');
        $this->assertNotFalse(simplexml_load_string($sheet));
        $this->assertStringContainsString($this->lot()->code, $sheet);
    }

    public function test_al_anular_una_venta_el_cafe_queda_disponible(): void
    {
        $this->actingAs($this->admin);
        $lot = $this->lot();
        $customer = \App\Models\Customer::first();
        $free = Lot::with(Lot::WITH)->find($lot->id)->availableKg();
        $allocation = $lot->allocations()->create(['customer_id' => $customer->id, 'kg' => $free, 'status' => 'despachado', 'reserved_at' => today()]);
        $lot->update(['customer_id' => $customer->id]);

        $this->put("/asignaciones/{$allocation->id}", ['status' => 'anulado'])->assertSessionHasNoErrors();
        $fresh = Lot::with(Lot::WITH)->find($lot->id);
        $this->assertSame($free, $fresh->availableKg());
        $this->assertNull($fresh->customer_id);
        $this->get('/asignaciones')->assertOk()->assertSee('Asignar de nuevo');
        $this->post("/lotes/{$lot->id}/asignaciones", ['customer_id' => $customer->id, 'kg' => $free, 'exception_reason' => 'x'])->assertSessionHasNoErrors();
    }

    public function test_inventario_compara_el_stock_con_lo_requerido_por_receta(): void
    {
        $lot = $this->lot();
        $lot->update(['recipe' => 'DF Washed']);
        $required = (float) \App\Models\Commitment::where('recipe', 'DF Washed')->sum('kg');

        $response = $this->actingAs($this->admin)->get('/inventario')->assertOk()->assertSee('Stock frente a lo requerido');
        $row = $response->viewData('recipes')->firstWhere('recipe', 'DF Washed');
        $stock = Lot::with(Lot::WITH)->find($lot->id)->exportableKg();
        $this->assertEquals($required, $row['required']);
        $this->assertEqualsWithDelta($stock, $row['received'], 0.01);
        $this->assertEqualsWithDelta($required - $stock, $row['missing'], 0.01);

        $detail = $this->get('/inventario/receta?receta=DF+Washed')->assertOk()->assertSee($lot->code)->assertSee($lot->producer->name);
        $this->assertEquals($required, $detail->viewData('producers')->sum('required'));
        $this->assertEqualsWithDelta($stock, $detail->viewData('producers')->sum('received'), 0.01);
        $this->get('/inventario/receta?receta=No+existe')->assertNotFound();
    }

    public function test_el_requerido_cambia_por_periodo(): void
    {
        $this->actingAs($this->admin);
        $first = \App\Models\Period::current();
        $total = (float) $first->commitments()->sum('kg');
        $this->post('/compromisos/periodos', ['name' => 'Cruzado', 'starts_at' => '2027-06-01', 'ends_at' => '2028-06-01'])->assertSessionHasErrors('starts_at');
        $this->post('/compromisos/periodos', ['name' => 'Cosecha 2028', 'starts_at' => '2028-01-01', 'ends_at' => '2028-12-31', 'copy_from' => $first->id])->assertSessionHasNoErrors();
        $next = \App\Models\Period::where('name', 'Cosecha 2028')->firstOrFail();
        $this->assertEquals($total, $next->commitments()->sum('kg'));
        $next->commitments()->first()->increment('kg', 100);

        $required = fn ($periodo) => $this->get("/inventario?periodo=$periodo")->assertOk()->viewData('recipes')->sum('required');
        $this->assertEquals($total, $required($first->id));
        $this->assertEquals($total + 100, $required($next->id));
        $this->assertEquals(2 * $total + 100, $required('todos'));
        // El café del primer periodo no cuenta en el siguiente.
        $this->assertEquals(0, $this->get("/inventario?periodo={$next->id}")->viewData('recipes')->sum('received'));
        $this->get("/inventario/receta?receta=DF+Washed&periodo={$next->id}")->assertOk();
        $this->get('/compromisos/periodos')->assertOk()->assertSee('Cosecha 2028');
        $this->get("/compromisos?periodo={$next->id}")->assertOk();
        $this->delete("/compromisos/periodos/{$next->id}")->assertSessionHasErrors();
    }

    public function test_el_caficultor_elige_la_ubicacion_y_solo_su_fiel_recibe(): void
    {
        $this->actingAs($this->admin)->post('/ubicaciones', ['name' => 'Garzón', 'active' => 1])->assertSessionHasNoErrors();
        $this->post('/ubicaciones', ['name' => 'Guadalupe', 'active' => 1])->assertSessionHasNoErrors();
        [$here, $there] = [\App\Models\PurchasePoint::where('name', 'Garzón')->first(), \App\Models\PurchasePoint::where('name', 'Guadalupe')->first()];
        $producer = Producer::where('name', 'Luis Antonio Contreras')->first();
        $grower = $this->user('caficultor');
        $grower->update(['producer_id' => $producer->id]);
        $mine = $this->user('fiel');
        $mine->update(['purchase_point_id' => $here->id]);
        $body = ['expected_date' => today()->addDay()->toDateString(), 'expected_kg' => 777, 'process' => 'lavado'];

        $this->actingAs($grower)->get('/entregas/nueva')->assertOk()->assertSee('Garzón')->assertSee('Guadalupe');
        $this->post('/entregas', $body)->assertSessionHasErrors('purchase_point_id');
        $this->post('/entregas', $body + ['purchase_point_id' => $there->id])->assertSessionHasNoErrors();
        $notice = DeliveryNotice::latest('id')->first();
        $this->assertSame($there->id, $notice->purchase_point_id);

        // El fiel de otra ubicación no la ve ni la puede recibir.
        $this->actingAs($mine)->get('/entregas')->assertOk()->assertDontSee('777');
        $this->get("/entregas/{$notice->id}/ingreso")->assertForbidden();
        $this->post("/entregas/{$notice->id}/ingreso", [])->assertForbidden();
        $this->put("/entregas/{$notice->id}/rechazar", ['rejection_reason' => 'x'])->assertForbidden();
        $this->put("/entregas/{$notice->id}/cancelar")->assertForbidden();

        $mine->update(['purchase_point_id' => $there->id]);
        $this->actingAs($mine->fresh())->get('/entregas')->assertSee('777')->assertSee('Guadalupe');
        $this->get("/entregas/{$notice->id}/ingreso")->assertOk();
        $this->actingAs($this->admin)->get('/ubicaciones')->assertOk()->assertSee($mine->name);
        $this->delete("/ubicaciones/{$there->id}")->assertSessionHasErrors();
    }

    public function test_las_recetas_se_crean_en_el_catalogo_y_se_usan_en_todo_el_sistema(): void
    {
        $this->actingAs($this->admin);
        $this->assertSame(12, \App\Models\Recipe::count());
        $this->get('/recetas')->assertOk()->assertSee('DF Washed')->assertSee('Nueva receta');
        $this->post('/precios/tablas', ['name' => 'Mare Terra', 'values' => PriceTable::mareTerraValues(), 'active' => 1, 'official' => 1])->assertSessionHasNoErrors();
        $table = PriceTable::where('name', 'Mare Terra')->firstOrFail();

        // Crear: nombre único, sin puntos, con proceso.
        $this->get('/recetas/nueva')->assertOk();
        $this->post('/recetas', ['name' => 'df washed', 'process' => 'lavado'])->assertSessionHasErrors('name');
        $this->post('/recetas', ['name' => 'Receta 1.5', 'process' => 'lavado'])->assertSessionHasErrors('name');
        $this->post('/recetas', ['name' => 'Sin proceso'])->assertSessionHasErrors('process');
        $this->post('/recetas', ['name' => 'Gran Reserva Honey', 'process' => 'honey', 'ferment_hours' => '96-120', 'ph' => '3,5-4,0', 'active' => 1])->assertSessionHasNoErrors();
        $recipe = \App\Models\Recipe::where('name', 'Gran Reserva Honey')->firstOrFail();

        // Aparece en la tabla de precios con las casillas vacías; allí se llenan sus precios.
        $page = $this->get("/precios/tablas/{$table->id}")->assertOk()->assertSee('Gran Reserva Honey')->assertSee('values[recipes][Gran Reserva Honey][bajo][1]', false);
        $this->assertArrayNotHasKey('Gran Reserva Honey', $table->fresh()->values['recipes']);
        $values = PriceTable::mareTerraValues();
        $values['recipes']['Gran Reserva Honey'] = ['bajo' => [null, 500, 550, 650], 'medio' => [520, 570, 620, 720], 'alto' => [null, null, null, 800]];
        $this->put("/precios/tablas/{$table->id}", ['name' => 'Mare Terra', 'values' => $values, 'active' => 1, 'official' => 1])->assertSessionHasNoErrors();
        $in = ['ny' => 300, 'trm' => 4000, 'score' => 88, 'factor' => 90, 'parchment_kg' => 100, 'process' => 'honey', 'genetics' => 'V1', 'recipe' => 'Gran Reserva Honey', 'mtcp' => false];
        $this->assertEquals(620, \App\Support\Pricing::calculate($table->fresh(), $in)['price_clb']);

        // Se ofrece en la ficha técnica, los compromisos y los lotes.
        $this->assertContains('Gran Reserva Honey', PriceTable::recipeNames());
        $this->get("/lotes/{$this->lot()->id}/ficha")->assertOk()->assertSee('Gran Reserva Honey');
        $this->get('/compromisos/nuevo')->assertOk()->assertSee('Gran Reserva Honey');
        $this->get("/lotes/{$this->lot()->id}/editar")->assertOk()->assertSee('Gran Reserva Honey');

        // Desactivada: deja de ofrecerse, pero sus precios se conservan.
        $this->put("/recetas/{$recipe->id}", ['process' => 'honey'])->assertSessionHasNoErrors();
        $this->assertFalse($recipe->fresh()->active);
        $this->get("/lotes/{$this->lot()->id}/ficha")->assertDontSee('Gran Reserva Honey');
        $this->get("/precios/tablas/{$table->id}")->assertDontSee('Gran Reserva Honey');
        $this->put("/precios/tablas/{$table->id}", ['name' => 'Mare Terra', 'values' => PriceTable::mareTerraValues(), 'active' => 1, 'official' => 1])->assertSessionHasNoErrors();
        $this->assertArrayHasKey('Gran Reserva Honey', $table->fresh()->values['recipes']);

        // Eliminar: solo si no se usa; se quita también de las tablas.
        $this->delete('/recetas/'.\App\Models\Recipe::where('name', 'DF Washed')->value('id'))->assertSessionHasErrors();
        $this->delete("/recetas/{$recipe->id}")->assertSessionHasNoErrors();
        $this->assertNull(\App\Models\Recipe::find($recipe->id));
        $this->assertArrayNotHasKey('Gran Reserva Honey', $table->fresh()->values['recipes']);

        // Quien solo ve precios puede ver las recetas, no crearlas.
        $buyer = $this->user('compras');
        $this->actingAs($buyer)->get('/recetas')->assertOk();
        $this->post('/recetas', ['name' => 'Otra', 'process' => 'lavado'])->assertForbidden();
    }

    public function test_precio_de_compra_con_el_modelo_por_receta(): void
    {
        $this->actingAs($this->admin);
        $this->get('/precios/tablas/nueva?modelo=mareterra')->assertOk()->assertSee('Delux 90+');
        $this->post('/precios/tablas', ['name' => 'Mare Terra', 'values' => PriceTable::mareTerraValues(), 'active' => 1, 'official' => 1])->assertSessionHasNoErrors();
        $table = PriceTable::where('name', 'Mare Terra')->firstOrFail();
        $this->assertTrue($table->byRecipe());
        $this->get('/precios')->assertOk()->assertSee('DF Washed')->assertSee('n/a');
        $this->get("/precios/tablas/{$table->id}")->assertOk();

        $in = ['ny' => 300, 'trm' => 4000, 'score' => 87, 'factor' => 90.81, 'parchment_kg' => 473, 'process' => 'lavado', 'genetics' => 'V2', 'recipe' => 'df washed', 'mtcp' => true];
        $price = fn (array $change = []) => \App\Support\Pricing::calculate($table->fresh(), $change + $in)['price_clb'];
        $this->assertEquals(480 + 100 + 40, $price());
        $this->assertEquals(430, $price(['ny' => 150, 'genetics' => 'V1', 'mtcp' => false]));
        $this->assertEquals(1500, $price(['score' => 90]));
        foreach ([['score' => 85.9], ['recipe' => null], ['recipe' => 'CF Washed Cherry', 'score' => 86]] as $bad) {
            try { $price($bad); $this->fail('Debió rechazar el cálculo'); } catch (\DomainException) { }
        }

        // Compra de un lote: sin diferencial, con su receta.
        $lot = $this->lot();
        $lot->update(['recipe' => 'DF Washed', 'process' => 'lavado']);
        $this->get("/compras/simulador?lot_id={$lot->id}&calc=1&ny=300&trm=4000")->assertOk()->assertSee('Base DF Washed')->assertDontSee('Diferencial (Cnt/lb)');
        $this->post('/compras', ['lot_id' => $lot->id, 'ny' => 300, 'trm' => 4000])->assertSessionHasNoErrors();
        $purchase = Purchase::latest('id')->first();
        $this->assertEquals(480, $purchase->price_clb);
        $this->get("/compras/{$purchase->id}")->assertOk()->assertSee('DF Washed')->assertDontSee('Los datos del lote cambiaron');
        $this->get('/compras/simulador?calc=1&ny=300&trm=4000&score=88&factor=90&parchment_kg=100&process=honey&genetics=V1&recipe=Top+Honey&mtcp=0')->assertOk()->assertSee('Base Top Honey');
    }

    public function test_inventario_por_ubicacion(): void
    {
        $this->actingAs($this->admin);
        $point = \App\Models\PurchasePoint::create(['name' => 'Garzón', 'active' => true]);
        $lot = $this->lot();
        $stock = Lot::with(Lot::WITH)->find($lot->id)->exportableKg();
        $lot->update(['purchase_point_id' => $point->id]);

        $page = $this->get('/inventario')->assertOk()->assertSee('Inventario por ubicación')->assertSee('Garzón');
        $summary = $page->viewData('locations')['summary'];
        $this->assertEqualsWithDelta($stock, $summary[$point->id]['stock'], 0.01);
        $this->assertCount(1, $this->get("/inventario?ubicacion={$point->id}")->viewData('rows'));
        $this->assertCount(0, $this->get('/inventario?ubicacion=sin')->viewData('rows'));
        // El lote queda ligado a la ubicación elegida por el caficultor al confirmar el ingreso.
        $this->get("/lotes/{$lot->id}/editar")->assertOk()->assertSee('Ubicación de compra');
    }

    public function test_el_cliente_solo_ve_el_calendario_y_las_fichas_de_los_lotes_de_embarques(): void
    {
        $client = $this->user('cliente');
        $shipment = \App\Models\Shipment::where('number', 1)->firstOrFail();
        $inShip = $this->lot();
        $inShip->update(['shipment_id' => $shipment->id]);
        $producer = $inShip->producer;
        $producer->update(['document' => '98765432']);
        $outside = Lot::create(['code' => 'ML-FUERA', 'producer_id' => $inShip->producer_id]);

        $this->assertSame(['embarques.ver'], \App\Models\Role::grants('cliente'));
        $this->actingAs($client);
        // Calendario: solo consulta, sin botones de gestión.
        $this->get('/embarques')->assertOk()->assertSee('Calendario de embarques')->assertSee('Ver ficha')
            ->assertDontSee('Nuevo embarque')->assertDontSee('Cumplido hoy')->assertDontSee('Editar embarque')->assertDontSee('Asignar un lote');
        // Ficha de un lote que va en un embarque: sin cédula ni cliente destino.
        $this->get("/lotes/{$inShip->id}/imprimir")->assertOk()->assertSee($producer->name)->assertDontSee('98765432')->assertDontSee('Cliente destino')->assertSee('Volver al calendario');
        // Un lote que no va en ningún embarque no se ve.
        $this->get("/lotes/{$outside->id}/imprimir")->assertForbidden();
        // Todo lo demás lo devuelve al calendario o lo prohíbe.
        foreach (['/', '/lotes', "/lotes/{$inShip->id}", '/inventario', '/productores', '/compras', '/clientes', '/entregas', '/precios', '/asignaciones', '/usuarios'] as $url) {
            $this->get($url)->assertRedirect('/embarques');
        }
        $this->put("/embarques/hitos/".\App\Models\ShipmentMilestone::value('id'), ['planned_date' => '2026-12-31'])->assertForbidden();
        $this->post('/embarques', ['sails_at' => '2028-01-01'])->assertForbidden();
        $this->post("/embarques/{$shipment->id}/lotes", ['lot_id' => $outside->id])->assertForbidden();
        // Certificados: solo de lotes de un embarque.
        $analysis = $inShip->sensory();
        $this->get("/sensorial/{$analysis->id}/certificado")->assertStatus($analysis->certificate_path && \Illuminate\Support\Facades\Storage::exists($analysis->certificate_path) ? 200 : 404);
        $analysis->lot->update(['shipment_id' => null]);
        $this->get("/sensorial/{$analysis->id}/certificado")->assertStatus($analysis->certificate_path && \Illuminate\Support\Facades\Storage::exists($analysis->certificate_path) ? 403 : 404);
        // El personal conserva todo.
        $this->actingAs($this->admin)->get("/lotes/{$inShip->id}/imprimir")->assertOk()->assertSee('98765432');
    }

    public function test_los_estilos_no_aplastan_las_tablas(): void
    {
        // app.js le pone la clase «stack» a las tablas; ningún estilo global puede darle altura fija.
        $this->assertStringContainsString("classList.add('stack')", file_get_contents(public_path('app.js')));
        $css = file_get_contents(public_path('app.css'));
        $this->assertDoesNotMatchRegularExpression('/(^|[}\s,])\.stack\s*\{[^}]*(height|overflow)/m', $css);
    }

    public function test_calendario_de_embarques(): void
    {
        $this->actingAs($this->admin);
        $this->assertSame(4, \App\Models\Shipment::count());
        $this->assertSame(80, \App\Models\ShipmentMilestone::count());
        $this->get('/embarques')->assertOk()->assertSee('Calendario de embarques')->assertSee('Salida del barco');
        $this->get('/embarques?embarque=1&responsable=MTC')->assertOk()->assertSee('embarques/hitos/6"', false)->assertDontSee('embarques/hitos/1"', false);

        $milestone = \App\Models\ShipmentMilestone::where('number', 1)->firstOrFail();
        $this->put("/embarques/hitos/{$milestone->id}", ['planned_date' => '2026-09-16', 'done_at' => today()->addDay()->toDateString()])->assertSessionHasErrors('done_at');
        $this->put("/embarques/hitos/{$milestone->id}", ['planned_date' => '2026-09-16', 'done_at' => today()->toDateString()])->assertSessionHasNoErrors();
        $this->assertSame('Cumplido', $milestone->fresh()->state()[0]);
        // Acopio: kg exportables de los lotes asignados frente a lo requerido.
        $lot = $this->lot();
        $stock = Lot::with(Lot::WITH)->find($lot->id)->exportableKg();
        $shipment = \App\Models\Shipment::where('number', 1)->firstOrFail();
        $this->get('/embarques?embarque=2')->assertOk()->assertSee($lot->code);
        $this->post("/embarques/{$shipment->id}/lotes", ['lot_id' => $lot->id])->assertSessionHasNoErrors();
        $fresh = \App\Models\Shipment::with(['assigned' => fn ($q) => $q->with(Lot::WITH)])->find($shipment->id);
        $this->assertEqualsWithDelta($stock, $fresh->stockKg(), 0.01);
        $this->get("/embarques?embarque={$shipment->id}")->assertOk()->assertSee('Café del embarque 1');
        $this->assertSame($shipment->id, $lot->fresh()->shipment_id);
        $this->get("/lotes/{$lot->id}/editar")->assertOk()->assertSee('Embarque');
        $this->delete("/embarques/{$shipment->id}/lotes/{$lot->id}")->assertSessionHasNoErrors();
        $this->assertNull($lot->fresh()->shipment_id);

        // Un embarque nuevo nace con los 20 hitos a partir de la salida del barco.
        $this->post('/embarques', [])->assertSessionHasErrors('sails_at');
        $this->get('/embarques/nuevo')->assertOk()->assertSee('Fecha de salida del barco');
        $this->post('/embarques', ['sails_at' => '2027-10-25', 'kg' => 15000, 'lots' => 18])->assertSessionHasNoErrors();
        $new = \App\Models\Shipment::where('number', 5)->firstOrFail();
        $this->assertSame(20, $new->milestones()->count());
        $this->assertSame('2027-10-25', $new->milestones()->where('number', 15)->first()->planned_date->toDateString());
        $first = \App\Models\Shipment::where('number', 1)->first();
        $this->assertEquals(
            $first->milestones->firstWhere('number', 1)->planned_date->diffInDays($first->milestones->firstWhere('number', 15)->planned_date),
            $new->milestones()->where('number', 1)->first()->planned_date->diffInDays($new->milestones()->where('number', 15)->first()->planned_date),
        );
        $this->put("/embarques/{$new->id}", ['kg' => 16000, 'lots' => 19, 'notes' => 'Ajustado'])->assertSessionHasNoErrors();
        $this->assertEquals(16000, $new->fresh()->kg);
        $this->delete("/embarques/{$first->id}")->assertSessionHasErrors();
        $this->delete("/embarques/{$new->id}")->assertSessionHasNoErrors();
        $this->assertNull(\App\Models\Shipment::find($new->id));
        // Quien solo consulta no puede modificar.        $this->actingAs($this->user('consulta'))->put("/embarques/hitos/{$milestone->id}", ['planned_date' => '2026-09-20'])->assertForbidden();
    }

    public function test_la_catacion_se_registra_solo_con_el_certificado(): void
    {
        $this->actingAs($this->admin);
        $lot = $this->lot();
        $pdf = fn () => UploadedFile::fake()->createWithContent('cert.pdf', file_get_contents(database_path('data/certificado_13512.pdf')));
        // La muestra del ejemplo ya está cargada.
        $this->post("/lotes/{$lot->id}/sensorial", ['certificate' => $pdf()])->assertSessionHasErrors('certificate');
        \App\Models\SensoryAnalysis::query()->delete();

        $this->get("/lotes/{$lot->id}/sensorial")->assertOk()->assertDontSee('Puntaje SCA total');
        $this->post("/lotes/{$lot->id}/sensorial", ['certificate' => $pdf()])->assertSessionHasNoErrors();
        $s = \App\Models\SensoryAnalysis::firstOrFail();
        $this->assertEquals(87, $s->score);
        $this->assertSame('13512', $s->sample_number);
        $this->assertSame('2026-11-21 11:44', $s->cupped_at->format('Y-m-d H:i'));
        $this->assertSame('Sofia Zambrano Cadena', $s->cupper);
        $this->get("/lotes/{$lot->id}/imprimir")->assertOk()->assertSee("sensorial/{$s->id}/certificado", false)->assertSee("data-certificate", false)->assertSee('report.js');
    }

    public function test_analisis_fisico_calcula_como_el_formato(): void
    {
        $this->actingAs($this->admin);
        $lot = $this->lot();
        $sana = ['18' => '60', '17' => '81,2', '16' => '36', '15' => '15,5', '14' => '6,5', '13' => '0,3', '12' => '-'];
        $grid = array_map(fn ($v) => ['sana' => $v], $sana);
        $grid['18'] += ['borer_g' => '0,9', 'borer_n' => '5'];
        $grid['17'] += ['sour_g' => '0,7', 'sour_n' => '4', 'borer_g' => '1', 'borer_n' => '6'];
        $grid['16'] += ['sour_g' => '0,7', 'sour_n' => '6', 'borer_g' => '0,5', 'borer_n' => '4'];
        $grid['15'] += ['sour_g' => '0,4', 'sour_n' => '4'];
        $grid['14'] += ['black_g' => '0,2', 'black_n' => '2'];
        $grid['13'] += ['sour_g' => '0,3', 'sour_n' => '3'];
        $grid['12'] += ['broken_g' => '0,3', 'broken_n' => '6'];

        $this->get("/lotes/{$lot->id}/fisico")->assertOk()->assertSee('REGISTRO ANALISIS ESPECIALES');
        $this->post("/lotes/{$lot->id}/fisico", ['analyzed_at' => today()->toDateString(), 'analyst' => 'Lab', 'humidity' => '11', 'sample_g' => '250', 'almond_g' => '204,5', 'grid' => $grid])->assertSessionHasNoErrors();
        $a = \App\Models\PhysicalAnalysis::latest('id')->first();
        $this->assertEquals(192.7, $a->exportable_g);
        $this->assertEquals(5, $a->defects_g);
        $this->assertEquals(90.81, $a->factor);
        $this->assertSame(94.22, $a->pctOfAlmond(192.7));
        $this->assertSame(2.44, $a->pctOfAlmond(5.0));
        $this->get("/lotes/{$lot->id}/imprimir")->assertOk()->assertSee('Informe del lote')->assertSee('Granulometría')->assertSee('90,81');
        $this->get("/fisico/{$a->id}")->assertOk()->assertSee('90,81')->assertSee('192,7');
        $this->get("/lotes/{$lot->id}")->assertOk()->assertSee('Ver formato');
    }

    public function test_flujo_completo_registro_compra_venta_y_despacho(): void
    {
        $this->actingAs($this->admin);

        $this->post('/productores', ['name' => 'Ana Prueba', 'document' => '123', 'status' => 'vinculado', 'joined_at' => '2026-01-01'])->assertSessionHasNoErrors();
        $producer = Producer::where('document', '123')->first();
        $this->post("/productores/{$producer->id}/fincas", ['name' => 'La Prueba'])->assertSessionHasNoErrors();
        $this->post('/compromisos', ['period_id' => \App\Models\Period::current()->id, 'producer_id' => $producer->id, 'kg' => 300, 'process' => 'honey', 'variety_id' => $this->variety(), 'status' => 'vigente', 'due_date' => '2026-12-01'])->assertSessionHasNoErrors();
        $commitment = $producer->commitments()->first();

        $this->post('/lotes', ['producer_id' => $producer->id, 'farm_id' => $producer->farms()->first()->id, 'commitment_id' => $commitment->id, 'variety_id' => $this->variety(), 'process' => 'honey', 'received_at' => today()->toDateString(), 'parchment_kg' => 500])->assertSessionHasNoErrors();
        $lot = Lot::where('producer_id', $producer->id)->first();
        $this->assertMatchesRegularExpression('/^ML-\d{4}-0002$/', $lot->code);

        $this->post("/lotes/{$lot->id}/fisico", ['analyzed_at' => today()->toDateString(), 'analyst' => 'Lab', 'humidity' => 11, 'sample_g' => 250, 'grid' => ['18' => ['sana' => 175]]])->assertSessionHasNoErrors();
        // Una imagen no se puede leer: pide el puntaje.
        $photo = fn () => UploadedFile::fake()->createWithContent('cata.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
        $this->post("/lotes/{$lot->id}/sensorial", ['certificate' => $photo()])->assertSessionHasErrors('score');
        $this->post("/lotes/{$lot->id}/sensorial", ['certificate' => $photo(), 'score' => 86.5])->assertSessionHasNoErrors();
        $this->assertSame(350.0, Lot::with(Lot::WITH)->find($lot->id)->exportableKg()); // factor 100


        // Tabla de precios oficial.
        $values = PriceTable::emptyValues();
        $values['medio']['sca']['86'] = 40;
        $values['medio']['process']['honey'] = 20;
        $values['medio']['genetics']['V1'] = 10;
        $this->put('/precios/tablas/'.$this->id(PriceTable::class), ['name' => 'Oficial', 'values' => $values, 'official' => 1, 'active' => 1])->assertSessionHasNoErrors();

        $market = ['lot_id' => $lot->id, 'ny' => 300, 'differential' => 30, 'trm' => 4000];
        $this->post('/compras', $market)->assertSessionHasNoErrors();
        $purchase = Purchase::first();
        $this->assertEquals(400, $purchase->price_clb); // 300 + 30 + 40 + 20 + 10
        $expectedKg = round(4 * 2.2046226 * 4000, 2);
        $this->assertEquals($expectedKg, $purchase->price_kg);
        $this->assertEquals(round($expectedKg * 350), $purchase->total);

        $this->get('/compras')->assertOk()->assertSee('Revisar y aprobar');

        // Sin ficha completa no se aprueba.
        $this->put("/compras/{$purchase->id}/aprobar")->assertSessionHasErrors();
        $this->assertSame('simulada', $purchase->fresh()->status);

        $this->put("/lotes/{$lot->id}/ficha", [
            'process_name' => 'Top Honey', 'cherry_kg' => 2500, 'brix_in' => 22, 'ferment_start' => '2026-10-01', 'ferment_place' => 'Bolsa sellada', 'ferment_hours' => 48,
            'ph_final' => 3.9, 'brix_post' => 12, 'drying_technique' => 'Simple', 'drying_place' => 'Cama', 'drying_days' => 20, 'finished_at' => '2026-10-25', 'output_kg' => 500, 'humidity' => 11,
        ])->assertSessionHasNoErrors();
        foreach (array_keys(config('microlotes.file_categories')) as $category) {
            // Archivo con tipo declarado: GD no está instalado para generar imágenes.
            $png = UploadedFile::fake()->createWithContent("$category.png", base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
            $this->post("/lotes/{$lot->id}/fotos", ['category' => $category, 'photos' => [$png]])->assertSessionHasNoErrors();
        }
        $this->assertSame([], Lot::with(Lot::WITH)->find($lot->id)->missingSheet());

        $this->put("/compras/{$purchase->id}/aprobar")->assertSessionHasNoErrors();
        $this->put("/compras/{$purchase->id}/liquidar", ['payment_reference' => 'EG-1'])->assertSessionHasNoErrors();
        $this->assertSame('liquidada', $purchase->fresh()->status);
        // Solo el administrador puede anular una compra liquidada.
        $this->actingAs($this->user('compras'))->put("/compras/{$purchase->id}/anular")->assertSessionHasErrors();
        $this->actingAs($this->admin);

        // Cliente con requisito que el lote no cumple.
        $this->post('/clientes', ['name' => 'Exigente', 'type' => 'nacional', 'min_score' => 88])->assertSessionHasNoErrors();
        $customer = Customer::where('name', 'Exigente')->first();
        $this->post("/lotes/{$lot->id}/asignaciones", ['customer_id' => $customer->id, 'kg' => 100])->assertSessionHasErrors('exception_reason');
        $this->post("/lotes/{$lot->id}/asignaciones", ['customer_id' => $customer->id, 'kg' => 900, 'exception_reason' => 'x'])->assertSessionHasErrors('kg');
        $this->post("/lotes/{$lot->id}/asignaciones", ['customer_id' => $customer->id, 'kg' => 350, 'sale_clb' => 500, 'exception_reason' => 'Autorizado'])->assertSessionHasNoErrors();
        $this->assertSame('reservado', $lot->fresh()->status);

        $allocation = Allocation::first();
        $this->put("/asignaciones/{$allocation->id}", ['status' => 'despachado', 'dispatched_at' => today()->toDateString()])->assertSessionHasErrors();
        $this->put("/asignaciones/{$allocation->id}", ['status' => 'vendido', 'sale_clb' => 500, 'trm' => 4000])->assertSessionHasNoErrors();
        $this->put("/asignaciones/{$allocation->id}", ['status' => 'despachado', 'dispatched_at' => today()->toDateString()])->assertSessionHasNoErrors();
        $this->assertSame('despachado', $lot->fresh()->status);
        $this->assertEqualsWithDelta(1.0 * 2.2046226 * 4000 * 350, $allocation->fresh()->load('lot.purchases')->revenue() - $allocation->fresh()->load('lot.purchases')->cost(), 5);

        foreach (['/', "/lotes/{$lot->id}", "/compras/{$purchase->id}", '/reportes/rentabilidad', '/reportes/cumplimiento', '/reportes/proyeccion', "/clientes/{$customer->id}", "/productores/{$producer->id}", '/asignaciones', '/auditoria'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->assertDatabaseHas('audit_logs', ['model' => 'Purchase', 'action' => 'updated', 'user_id' => $this->admin->id]);
    }

    public function test_semaforo_de_conservacion(): void
    {
        $lot = $this->lot();
        $this->travelTo('2026-11-26');
        $this->assertSame('verde', $lot->semaphore()[0]);
        $this->travelTo('2027-03-01');
        $this->assertSame('amarillo', Lot::with(Lot::WITH)->first()->semaphore()[0]);
        $this->travelTo('2027-06-01');
        $this->assertSame('rojo', Lot::with(Lot::WITH)->first()->semaphore()[0]);
    }

    public function test_permisos_por_perfil(): void
    {
        $lot = $this->lot();
        $campo = $this->user('campo');
        $this->actingAs($campo)->get('/compras')->assertForbidden();
        $this->actingAs($campo)->get('/reportes/rentabilidad')->assertForbidden();
        $this->actingAs($campo)->get('/usuarios')->assertForbidden();
        $this->actingAs($campo)->get("/lotes/{$lot->id}/fisico")->assertForbidden();
        $this->actingAs($campo)->get("/lotes/{$lot->id}")->assertOk()->assertDontSee('Calcular precio');
        $this->actingAs($campo)->get('/')->assertOk()->assertDontSee('Compras pendientes');

        $compras = $this->user('compras');
        $this->actingAs($compras)->put('/precios/tablas/'.$this->id(PriceTable::class), [])->assertForbidden();
        $this->actingAs($compras)->put('/compras/1/aprobar')->assertStatus(404);

        $consulta = $this->user('consulta');
        $this->actingAs($consulta)->post('/productores', ['name' => 'X'])->assertForbidden();
        $this->actingAs($consulta)->get('/inventario')->assertOk();

        $consulta->update(['active' => false]);
        $this->actingAs($consulta)->get('/inventario')->assertRedirect('/ingresar');
    }

    public function test_administrador_edita_y_anula_un_ingreso_en_cualquier_estado(): void
    {
        $lot = $this->lot();
        $notice = DeliveryNotice::create(['producer_id' => $lot->producer_id, 'lot_id' => $lot->id, 'process' => 'lavado', 'expected_date' => '2026-11-20', 'expected_kg' => 500, 'status' => 'recibida']);
        $customer = \App\Models\Customer::first();
        $allocation = $lot->allocations()->create(['customer_id' => $customer->id, 'kg' => 10, 'status' => 'despachado', 'reserved_at' => today()]);

        $fiel = $this->user('fiel');
        $this->actingAs($fiel)->get("/entregas/{$notice->id}/editar")->assertForbidden();
        $this->actingAs($fiel)->put("/entregas/{$notice->id}/anular", ['reason' => 'x'])->assertForbidden();

        $this->actingAs($this->admin);
        $this->get('/entregas')->assertOk()->assertSee('Anular ingreso');
        $this->get("/entregas/{$notice->id}/editar")->assertOk();
        $this->put("/entregas/{$notice->id}", ['producer_id' => $lot->producer_id, 'expected_date' => '2026-11-20', 'expected_kg' => 480, 'process' => 'honey', 'received_at' => '2026-11-21', 'parchment_kg' => 460])->assertSessionHasNoErrors();
        $this->assertEquals(460, $lot->fresh()->parchment_kg);
        $this->assertSame('honey', $lot->fresh()->process);

        $this->put("/entregas/{$notice->id}/anular", ['reason' => 'Registro errado'])->assertSessionHasNoErrors();
        $this->assertSame('anulada', $notice->fresh()->status);
        $this->assertSame('anulado', $lot->fresh()->status);
        $this->assertSame('anulado', $allocation->fresh()->status);
        $this->assertEquals(0, Lot::with(Lot::WITH)->find($lot->id)->availableKg());
        $this->get("/lotes/{$lot->id}")->assertOk()->assertSee('Anulado');
        // Sigue pudiendo editarlo después de anulado, sin que cambie de estado.
        $this->get("/entregas/{$notice->id}/editar")->assertOk();
    }

    public function test_caficultor_anuncia_y_fiel_confirma_el_ingreso(): void
    {
        $producer = Producer::where('name', 'Luis Antonio Contreras')->first();
        $other = Producer::where('id', '!=', $producer->id)->first();
        $grower = $this->user('caficultor');
        $grower->update(['producer_id' => $producer->id]);
        $fiel = $this->user('fiel');
        $lots = Lot::count();

        // El caficultor solo ve sus entregas.
        $this->actingAs($grower)->get('/')->assertRedirect('/entregas');
        foreach (['/lotes', '/productores', "/productores/{$other->id}", '/inventario', '/reportes/inventario', '/clientes', '/cataciones'] as $url) {
            $this->actingAs($grower)->get($url)->assertRedirect('/entregas');
        }
        $this->actingAs($grower)->post('/lotes', [])->assertForbidden();
        $this->actingAs($grower)->get('/entregas/nueva')->assertOk()->assertDontSee($other->name);

        $mine = $producer->commitments()->first();
        $point = \App\Models\PurchasePoint::create(['name' => 'Punto de prueba', 'active' => true]);
        $body = ['expected_date' => today()->addDays(3)->toDateString(), 'expected_kg' => 400, 'process' => 'lavado', 'commitment_id' => $mine->id, 'purchase_point_id' => $point->id];
        $this->actingAs($grower)->post('/entregas', ['commitment_id' => $other->commitments()->first()->id] + $body)->assertSessionHasErrors('commitment_id');
        $this->actingAs($grower)->post('/entregas', ['expected_date' => today()->subDay()->toDateString()] + $body)->assertSessionHasErrors('expected_date');
        // Aunque envíe otro productor, el aviso queda a su nombre.
        $this->actingAs($grower)->post('/entregas', ['producer_id' => $other->id] + $body)->assertSessionHasNoErrors();
        $notice = DeliveryNotice::first();
        // Al anunciar nace el lote y el caficultor ya puede diligenciar la ficha.
        $this->assertSame('registrado', $notice->lot->status);
        $this->actingAs($grower)->get("/lotes/{$notice->lot_id}/ficha")->assertOk();
        $this->actingAs($grower)->put("/lotes/{$notice->lot_id}/ficha", ['process_name' => 'DF Washed', 'farm_id' => \App\Models\Farm::where('producer_id', $notice->producer_id)->value('id'), 'variety_id' => $this->variety(), 'process' => 'lavado'])->assertSessionHasNoErrors();
        $this->assertSame($producer->id, $notice->producer_id);
        $this->assertSame($lots + 1, Lot::count());
        // Cancelar un aviso sin ficha elimina su lote vacío.
        $this->actingAs($grower)->post('/entregas', $body)->assertSessionHasNoErrors();
        $extra = DeliveryNotice::latest('id')->first();
        $this->actingAs($grower)->put("/entregas/{$extra->id}/cancelar")->assertSessionHasNoErrors();
        $this->assertNull($extra->fresh()->lot_id);
        $this->assertSame($lots + 1, Lot::count());
        $this->actingAs($grower)->get('/entregas')->assertOk()->assertSee('400');
        $this->actingAs($grower)->get("/entregas/{$notice->id}/ingreso")->assertRedirect('/entregas');
        $this->actingAs($grower)->post("/entregas/{$notice->id}/ingreso", [])->assertForbidden();

        // El fiel confirma con el peso de la báscula.
        $this->actingAs($fiel)->get('/entregas')->assertOk()->assertSee('Confirmar ingreso');
        $this->actingAs($fiel)->get("/entregas/{$notice->id}/ingreso")->assertOk();
        $this->actingAs($fiel)->post("/entregas/{$notice->id}/ingreso", ['process' => 'lavado'])->assertSessionHasErrors(['received_at', 'parchment_kg']);
        $reception = ['received_at' => today()->toDateString(), 'parchment_kg' => 385.5, 'process' => 'lavado', 'commitment_id' => $mine->id];
        $this->actingAs($fiel)->post("/entregas/{$notice->id}/ingreso", $reception)->assertSessionHasNoErrors();
        $notice->refresh();
        $this->assertSame('recibida', $notice->status);
        $this->assertSame($fiel->id, $notice->resolved_by);
        $this->assertEquals(385.5, $notice->lot->parchment_kg);
        $this->assertSame('DF Washed', $notice->lot->techSheet->process_name);
        $this->assertSame('recibido', $notice->lot->status);
        $this->assertSame($mine->id, $notice->lot->commitment_id);

        // No se puede confirmar ni cancelar dos veces.
        $this->actingAs($fiel)->post("/entregas/{$notice->id}/ingreso", $reception)->assertSessionHasErrors();
        $this->actingAs($grower)->put("/entregas/{$notice->id}/cancelar")->assertSessionHasErrors();
        $this->assertSame($lots + 1, Lot::count());

        // No puede cancelar avisos de otro productor.
        $foreign = DeliveryNotice::create(['producer_id' => $other->id, 'process' => 'honey', 'expected_date' => today(), 'expected_kg' => 100]);
        $this->actingAs($grower)->put("/entregas/{$foreign->id}/cancelar")->assertForbidden();
        $this->actingAs($grower)->get('/entregas')->assertDontSee($other->name);
        $this->actingAs($fiel)->put("/entregas/{$foreign->id}/rechazar", ['rejection_reason' => 'Humedad alta'])->assertSessionHasNoErrors();
        $this->assertSame('rechazada', $foreign->fresh()->status);

        // Otro perfil no puede cambiar la fecha ni el peso de ingreso.
        $campo = $this->user('campo');
        $lot = $notice->lot;
        $this->actingAs($campo)->put("/lotes/{$lot->id}", ['producer_id' => $producer->id, 'process' => 'honey', 'parchment_kg' => 999, 'stored_at' => today()->toDateString()])->assertSessionHasNoErrors();
        $this->assertEquals(385.5, $lot->fresh()->parchment_kg);
        $this->assertNotNull($lot->fresh()->received_at);

        // El administrador debe ligar el caficultor a un productor.
        $this->actingAs($this->admin)->post('/usuarios', ['name' => 'X', 'email' => 'x@test.local', 'role' => 'caficultor', 'password' => 'secreta123', 'active' => 1])->assertSessionHasErrors('producer_id');
        $this->actingAs($this->admin)->get('/usuarios')->assertOk();
        $this->actingAs($this->admin)->get('/')->assertOk()->assertSee('Entregas por recibir');
    }

    public function test_roles_por_modulo(): void
    {
        $lot = $this->lot();
        $modules = ['/productores', '/compromisos', '/lotes', '/cataciones', '/inventario', '/compras', '/precios', '/clientes', '/asignaciones', '/reportes', '/auditoria', '/entregas'];

        // Un rol nuevo con un solo módulo solo entra a ese módulo.
        $this->actingAs($this->admin)->post('/roles', ['name' => 'Solo Clientes', 'permissions' => ['clientes.ver']])->assertSessionHasNoErrors();
        $role = \App\Models\Role::where('name', 'Solo Clientes')->firstOrFail();
        $user = $this->user($role->key);
        $this->actingAs($user)->get('/')->assertRedirect('/clientes');
        foreach ($modules as $url) {
            $response = $this->actingAs($user)->get($url);
            $url === '/clientes' ? $response->assertOk() : $response->assertForbidden();
        }
        $this->actingAs($user)->get('/clientes')->assertDontSee('Nuevo cliente')->assertDontSee('Lotes y fichas');
        $this->actingAs($user)->get('/clientes/nuevo')->assertForbidden();

        // Al conceder una acción se activa también "ver", y aplica de inmediato.
        $this->actingAs($this->admin)->put("/roles/{$role->id}", ['name' => 'Solo Clientes', 'permissions' => ['customers', 'quality']])->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing(['clientes.ver', 'customers', 'quality', 'calidad.ver', 'lotes.ver'], $role->fresh()->permissions);
        $this->actingAs($user)->get('/clientes/nuevo')->assertOk();
        $this->actingAs($user)->get("/lotes/{$lot->id}/fisico")->assertOk();
        $this->actingAs($user)->get('/compras')->assertForbidden();

        // La administración no se puede delegar ni los roles fijos se pueden cambiar.
        $this->actingAs($this->admin)->post('/roles', ['name' => 'Trampa', 'permissions' => ['admin']])->assertSessionHasErrors('permissions.0');
        $this->actingAs($user)->get('/roles')->assertForbidden();
        $this->actingAs($user)->post('/roles', ['name' => 'Otro', 'permissions' => ['compras.ver']])->assertForbidden();
        foreach (\App\Models\Role::whereIn('key', ['admin', 'caficultor'])->get() as $fixed) {
            $this->actingAs($this->admin)->put("/roles/{$fixed->id}", ['name' => 'X', 'permissions' => ['compras.ver']])->assertForbidden();
        }

        // No se elimina un rol en uso ni los iniciales.
        $this->actingAs($this->admin)->delete("/roles/{$role->id}")->assertSessionHasErrors();
        $user->update(['role' => 'consulta']);
        $this->actingAs($this->admin)->delete("/roles/{$role->id}")->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
        $this->actingAs($this->admin)->delete('/roles/'.\App\Models\Role::where('key', 'fiel')->value('id'))->assertSessionHasErrors();

        // Cada rol inicial abre su inicio y los módulos que tiene.
        foreach (array_keys(config('microlotes.default_roles')) as $key) {
            if ($key === 'caficultor') { continue; }
            $u = $key === 'admin' ? $this->admin : \App\Models\User::create(['name' => $key, 'email' => "ini-$key@test.local", 'password' => 'secreta123', 'role' => $key]);
            $home = $this->actingAs($u)->get('/');
            $this->assertContains($home->status(), [200, 302], $key);
            foreach (config('microlotes.modules') as $module) {
                if ($u->allows($module['view'])) {
                    $this->actingAs($u)->get(route($module['route']))->assertOk();
                }
            }
            if ($u->allows('lotes.ver')) {
                $this->actingAs($u)->get("/lotes/{$lot->id}")->assertOk();
            }
        }
    }

    public function test_el_caficultor_diligencia_la_ficha_de_sus_lotes(): void
    {
        $lot = $this->lot();
        $grower = $this->user('caficultor');
        $grower->update(['producer_id' => $lot->producer_id]);
        $lot->update(['process' => null]);
        $otherLot = Lot::create(['code' => 'ML-2026-0099', 'producer_id' => Producer::where('id', '!=', $lot->producer_id)->value('id')]);
        $photo = fn () => UploadedFile::fake()->createWithContent('foto.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));

        $this->actingAs($grower)->get('/mis-lotes')->assertOk()->assertSee($lot->code)->assertDontSee($otherLot->code);
        $this->actingAs($grower)->get("/mis-lotes/{$lot->id}")->assertOk()->assertSee('Diligenciar ficha')->assertDontSee('Calcular precio');
        $this->actingAs($grower)->get("/lotes/{$lot->id}/ficha")->assertOk()->assertSee('Proceso');
        $this->actingAs($grower)->put("/lotes/{$lot->id}/ficha", ['process_name' => 'Top Honey', 'ph_final' => 3.8])->assertSessionHasErrors('process');
        $this->actingAs($grower)->put("/lotes/{$lot->id}/ficha", ['process' => 'honey', 'process_name' => 'Top Honey', 'ph_final' => 3.8])->assertRedirect(route('mylots.show', $lot));
        $this->assertSame('honey', $lot->fresh()->process);
        $this->assertSame('Top Honey', $lot->fresh()->techSheet->process_name);

        $this->actingAs($grower)->post("/lotes/{$lot->id}/fotos", ['category' => 'secado', 'photos' => [$photo()]])->assertSessionHasNoErrors();
        $file = $lot->files()->firstOrFail();
        $this->actingAs($grower)->get("/fotos/{$file->id}")->assertOk();

        // Nada de otros productores.
        $this->actingAs($grower)->get("/mis-lotes/{$otherLot->id}")->assertForbidden();
        $this->actingAs($grower)->get("/lotes/{$otherLot->id}/ficha")->assertForbidden();
        $this->actingAs($grower)->put("/lotes/{$otherLot->id}/ficha", ['process_name' => 'x'])->assertForbidden();
        $this->actingAs($grower)->post("/lotes/{$otherLot->id}/fotos", ['category' => 'secado', 'photos' => [$photo()]])->assertForbidden();
        $foreign = $otherLot->files()->create(['category' => 'secado', 'path' => $file->path, 'original_name' => 'x.png']);
        $this->actingAs($grower)->get("/fotos/{$foreign->id}")->assertForbidden();
        $this->actingAs($grower)->delete("/fotos/{$foreign->id}")->assertForbidden();

        // El personal ya no diligencia la ficha, salvo el administrador o un rol con ese permiso.
        $campo = $this->user('campo');
        $this->actingAs($campo)->get("/lotes/{$lot->id}/ficha")->assertForbidden();
        $this->actingAs($campo)->get("/lotes/{$lot->id}")->assertOk()->assertSee('La diligencia el caficultor');
        $this->actingAs($campo)->get("/fotos/{$file->id}")->assertOk();
        $role = \App\Models\Role::where('key', 'campo')->first();
        $role->update(['permissions' => [...$role->permissions, 'sheet']]);
        $this->actingAs($campo)->get("/lotes/{$lot->id}/ficha")->assertOk();
        $this->actingAs($this->admin)->get("/lotes/{$lot->id}/ficha")->assertOk();

        // Con la compra aprobada la ficha queda cerrada para el caficultor.
        Purchase::create(['lot_id' => $lot->id, 'price_table_id' => $this->id(PriceTable::class), 'status' => 'aprobada', 'detail' => [], 'exportable_kg' => 1, 'price_clb' => 1, 'price_kg' => 1, 'total' => 1]);
        $this->actingAs($grower)->get("/lotes/{$lot->id}/ficha")->assertForbidden();
        $this->actingAs($grower)->delete("/fotos/{$file->id}")->assertForbidden();
        $this->actingAs($grower)->get("/mis-lotes/{$lot->id}")->assertOk()->assertDontSee('Diligenciar ficha');
    }

    public function test_ingreso(): void
    {
        $this->get('/')->assertRedirect('/ingresar');
        $this->get('/ingresar')->assertOk();
        $u = $this->user('calidad');
        $this->post('/ingresar', ['email' => $u->email, 'password' => 'mala'])->assertSessionHasErrors();
        $this->post('/ingresar', ['email' => $u->email, 'password' => 'secreta123'])->assertRedirect('/');
        $this->assertAuthenticatedAs($u);
    }

    public function test_integracion_acatar(): void
    {
        $lot = $this->lot();
        $body = ['lot_code' => $lot->code, 'sample_number' => '999', 'cupped_at' => '2026-11-25 09:00', 'cupper' => 'API', 'score' => 86];
        config(['services.microlotes.token' => '']);
        $this->postJson('/api/acatar/cataciones', $body)->assertStatus(503);
        config(['services.microlotes.token' => 'clave']);
        $this->postJson('/api/acatar/cataciones', $body)->assertStatus(401);
        $this->withToken('clave')->postJson('/api/acatar/cataciones', $body)->assertCreated();
        $this->withToken('clave')->postJson('/api/acatar/cataciones', ['score' => 87] + $body)->assertOk();
        $this->withToken('clave')->getJson("/api/lotes/{$lot->code}")->assertOk()->assertJsonPath('puntaje_sca', 87);
        $this->withToken('clave')->getJson('/api/lotes')->assertOk();
        $this->withToken('clave')->postJson('/api/acatar/cataciones', [])->assertStatus(422);
    }
}
