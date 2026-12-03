<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DeliveryNotice;
use App\Models\Lot;
use App\Models\PhysicalAnalysis;
use App\Models\PriceTable;
use App\Models\Producer;
use App\Models\Purchase;
use App\Models\Role;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Matriz de accesos: para cada pantalla y acción delicada, qué roles entran y cuáles no.
 * Si alguien cambia un permiso por error, esta prueba lo avisa.
 */
class AccesoPorRolTest extends TestCase
{
    use RefreshDatabase;

    private const ALL = ['admin', 'gerencia', 'caficultor', 'fiel', 'campo', 'calidad', 'compras', 'comercial', 'inventario', 'consulta', 'cliente'];

    private Lot $lot;
    private Lot $other;
    private DeliveryNotice $notice;
    private Purchase $purchase;
    private PhysicalAnalysis $analysis;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake();
        $this->seed();
        $this->lot = Lot::with(Lot::WITH)->firstOrFail();
        $this->lot->update(['shipment_id' => Shipment::first()->id]);
        $this->other = Lot::create(['code' => 'ML-AJENO', 'producer_id' => Producer::where('id', '!=', $this->lot->producer_id)->first()->id]);
        $this->notice = DeliveryNotice::create(['producer_id' => $this->lot->producer_id, 'process' => 'lavado', 'expected_date' => today()->addDay(), 'expected_kg' => 10]);
        $this->purchase = Purchase::create(['lot_id' => $this->lot->id, 'price_table_id' => PriceTable::first()->id, 'exportable_kg' => 100, 'price_clb' => 400, 'price_kg' => 1, 'total' => 1, 'detail' => [], 'created_by' => 1]);
        $this->analysis = $this->lot->physicals()->firstOrFail();
        foreach (self::ALL as $key) {
            User::create(['name' => $key, 'email' => "$key@m.test", 'password' => 'secreta123', 'role' => $key, 'producer_id' => $key === 'caficultor' ? $this->lot->producer_id : null]);
        }
    }

    private function as(string $role): static
    {
        return $this->actingAs(User::where('email', "$role@m.test")->first());
    }

    /** @return array<string, array<string>> pantalla => roles que sí entran */
    private function screens(): array
    {
        $staff = array_diff(self::ALL, ['caficultor', 'cliente']);

        return [
            '/usuarios' => ['admin'], '/roles' => ['admin'], '/ubicaciones' => ['admin'], '/configuracion' => ['admin'],
            "/entregas/{$this->notice->id}/editar" => ['admin'],
            '/auditoria' => ['admin', 'gerencia'],
            '/precios/tablas/nueva' => ['admin', 'gerencia'], '/recetas/nueva' => ['admin', 'gerencia'],
            '/compras' => ['admin', 'gerencia', 'compras'], '/precios' => ['admin', 'gerencia', 'compras'], '/recetas' => ['admin', 'gerencia', 'compras'],
            '/clientes' => ['admin', 'gerencia', 'comercial', 'consulta'], '/asignaciones' => ['admin', 'gerencia', 'comercial'],
            '/embarques' => ['admin', 'gerencia', 'comercial', 'cliente'], '/embarques/nuevo' => ['admin', 'gerencia', 'comercial'],
            '/inventario' => ['admin', 'gerencia', 'calidad', 'comercial', 'inventario', 'consulta'],
            '/productores/nuevo' => ['admin', 'campo'], '/compromisos/nuevo' => ['admin', 'campo'],
            '/lotes/nuevo' => ['admin', 'campo', 'calidad', 'inventario'],
            '/entregas/nueva' => ['admin', 'caficultor', 'fiel', 'campo'],
            "/entregas/{$this->notice->id}/ingreso" => ['admin', 'fiel'],
            "/lotes/{$this->lot->id}/fisico" => ['admin', 'fiel', 'calidad'], "/lotes/{$this->lot->id}/sensorial" => ['admin', 'fiel', 'calidad'],
            '/mis-lotes' => ['caficultor'],
            // La ficha: el administrador siempre; el caficultor solo la de sus lotes.
            "/lotes/{$this->lot->id}/ficha" => ['admin', 'caficultor'], "/lotes/{$this->other->id}/ficha" => ['admin'],
            // El informe del lote: el personal con acceso a lotes y el cliente, solo si el lote va en un embarque.
            "/lotes/{$this->lot->id}/imprimir" => [...$staff, 'cliente'], "/lotes/{$this->other->id}/imprimir" => $staff,
            "/lotes/{$this->lot->id}" => $staff,
        ];
    }

    public function test_pantallas_por_rol(): void
    {
        foreach ($this->screens() as $url => $allowed) {
            foreach (self::ALL as $role) {
                $status = $this->as($role)->get($url)->status();
                if (in_array($role, $allowed)) {
                    $this->assertSame(200, $status, "«{$role}» debería entrar a $url");
                } else {
                    $this->assertNotSame(200, $status, "«{$role}» NO debería entrar a $url");
                }
            }
        }
    }

    /** @return array<string, array{0: string, 1: string, 2: array<string>}> */
    private function actions(): array
    {
        $id = $this->lot->id;

        return [
            ['POST', '/usuarios', ['admin']], ['PUT', '/configuracion', ['admin']], ['POST', '/roles', ['admin']], ['POST', '/ubicaciones', ['admin']],
            ['PUT', "/lotes/$id/anular", ['admin']], ['PUT', "/entregas/{$this->notice->id}/anular", ['admin']],
            ['PUT', "/compras/{$this->purchase->id}/aprobar", ['admin', 'gerencia']],
            ['POST', '/precios/tablas', ['admin', 'gerencia']], ['POST', '/recetas', ['admin', 'gerencia']],
            ['POST', '/embarques', ['admin', 'gerencia', 'comercial']], ['POST', "/lotes/$id/asignaciones", ['admin', 'gerencia', 'comercial']],
            ['POST', '/productores', ['admin', 'campo']], ['POST', '/compromisos', ['admin', 'campo']],
            ['PUT', "/lotes/$id/estado", ['admin', 'calidad', 'inventario']],
            ['POST', "/lotes/$id/fisico", ['admin', 'fiel', 'calidad']], ['DELETE', "/fisico/{$this->analysis->id}", ['admin', 'fiel', 'calidad']],
            ['POST', "/entregas/{$this->notice->id}/ingreso", ['admin', 'fiel']], ['PUT', "/entregas/{$this->notice->id}/rechazar", ['admin', 'fiel']],
            ['POST', "/lotes/{$this->other->id}/fotos", ['admin']],
        ];
    }

    public function test_acciones_por_rol(): void
    {
        foreach ($this->actions() as [$method, $url, $allowed]) {
            foreach (self::ALL as $role) {
                DB::beginTransaction(); // cada intento parte de los mismos datos
                $status = $this->as($role)->call($method, $url, [])->status();
                DB::rollBack();
                if (in_array($role, $allowed)) {
                    $this->assertNotSame(403, $status, "«{$role}» debería poder $method $url");
                } else {
                    $this->assertSame(403, $status, "«{$role}» NO debería poder $method $url (respondió $status)");
                }
            }
        }
    }

    public function test_cada_enlace_del_menu_abre(): void
    {
        foreach (self::ALL as $role) {
            $html = $this->as($role)->get('/clave')->getContent();
            preg_match('#<aside.*?</aside>#s', $html, $aside);
            preg_match_all('#<a href="([^"]+)"#', $aside[0] ?? '', $links);
            $this->assertNotEmpty($links[1], "«{$role}» no tiene menú");
            foreach ($links[1] as $href) {
                $this->assertSame(200, $this->as($role)->get($href)->status(), "«{$role}» ve el enlace $href pero no abre");
            }
        }
    }

    public function test_los_roles_nuevos_nunca_reciben_permisos_de_administrador(): void
    {
        // Un rol personalizado, aunque se le marque todo, no entra a la administración.
        $this->as('admin')->post('/roles', ['name' => 'Todo', 'permissions' => Role::abilities()])->assertSessionHasNoErrors();
        $role = Role::where('name', 'Todo')->firstOrFail();
        $user = User::create(['name' => 'T', 'email' => 't@m.test', 'password' => 'secreta123', 'role' => $role->key]);
        foreach (['/usuarios', '/roles', '/ubicaciones', '/configuracion'] as $url) {
            $this->actingAs($user)->get($url)->assertForbidden();
        }
    }

    public function test_sin_el_archivo_del_plan_el_sistema_sigue_funcionando(): void
    {
        $file = database_path('data/mare_terra.json');
        $hidden = $file.'.oculto';
        rename($file, $hidden);
        try {
            // Tabla de precios por receta: las recetas activas, con las casillas vacías.
            $values = \App\Models\PriceTable::mareTerraValues();
            $this->assertSame(\App\Models\Recipe::activeNames(), array_keys($values['recipes']));
            $this->assertSame([null, null, null, null], $values['recipes']['DF Washed']['bajo']);
            $this->as('admin')->get('/precios/tablas/nueva?modelo=mareterra')->assertOk();

            // Un embarque nuevo, sin ningún embarque previo, nace con sus 20 hitos.
            \App\Models\Shipment::query()->delete();
            $this->post('/embarques', ['sails_at' => '2027-05-20', 'kg' => 1000])->assertSessionHasNoErrors();
            $shipment = \App\Models\Shipment::firstOrFail();
            $this->assertSame(20, $shipment->milestones()->count());
            $this->assertSame('2027-05-20', $shipment->milestones()->where('number', 15)->first()->planned_date->toDateString());
            $this->assertSame('2027-02-08', $shipment->milestones()->where('number', 1)->first()->planned_date->toDateString());

            // El simulador del cliente depende del archivo: sin él no aparece en el menú ni abre.
            $this->get('/precios/simulador-cliente')->assertNotFound();
            $this->assertStringNotContainsString('Simulador cliente', $this->get('/clave')->getContent());
        } finally {
            rename($hidden, $file);
        }
        $this->assertFileExists($file);
        $this->as('admin')->get('/clave')->assertSee('Simulador cliente');
    }

    public function test_el_sistema_tiene_su_propio_icono(): void
    {
        foreach (['favicon.svg', 'favicon.ico', 'apple-touch-icon.png'] as $file) {
            $this->assertGreaterThan(500, filesize(public_path($file)), "$file está vacío");
        }
        $this->get('/ingresar')->assertSee('favicon.svg', false)->assertSee('apple-touch-icon.png', false);
        $this->as('admin')->get('/')->assertSee('favicon.svg', false);
    }

    public function test_cabeceras_de_seguridad_y_paginas_privadas(): void
    {
        $this->get('/ingresar')->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('Referrer-Policy');
        $this->as('admin')->get('/')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->assertStringContainsString('no-store', $this->as('admin')->get('/lotes')->headers->get('Cache-Control'));
    }

    public function test_el_ingreso_se_bloquea_tras_varios_intentos_fallidos(): void
    {
        $user = User::where('email', 'consulta@m.test')->first();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/ingresar', ['email' => $user->email, 'password' => 'mala'])->assertSessionHasErrors('email');
        }
        // Aun con la contraseña correcta, el sexto intento queda bloqueado.
        $this->post('/ingresar', ['email' => $user->email, 'password' => 'secreta123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_el_formulario_de_entrega_siempre_pregunta_la_ubicacion(): void
    {
        $this->assertSame(0, \App\Models\PurchasePoint::count());
        // Sin ubicaciones creadas, el campo se ve igual y avisa qué hacer.
        $this->as('caficultor')->get('/entregas/nueva')->assertOk()->assertSee('¿En qué ubicación va a entregar?')->assertSee('comuníquese con Coocentral');
        $this->as('admin')->get('/entregas/nueva')->assertSee('¿En qué ubicación va a entregar?')->assertSee('Ubicaciones de compra');
        $body = ['expected_date' => today()->addDay()->toDateString(), 'expected_kg' => 100, 'process' => 'lavado'];
        $this->as('caficultor')->post('/entregas', $body)->assertSessionHasErrors('purchase_point_id');

        // Con una sola ubicación, ya viene elegida.
        $point = \App\Models\PurchasePoint::create(['name' => 'Garzón', 'active' => true]);
        $html = $this->get('/entregas/nueva')->assertSee('Garzón')->getContent();
        $this->assertMatchesRegularExpression('/value="'.$point->id.'"\s+selected/', $html);
        $this->post('/entregas', $body + ['purchase_point_id' => $point->id])->assertSessionHasNoErrors();
    }

    public function test_el_caficultor_puede_ingresar_con_su_cedula(): void
    {
        $grower = User::where('email', 'caficultor@m.test')->first();
        $grower->producer->update(['document' => '1077871726']);
        $this->get('/ingresar')->assertOk()->assertSee('Correo o cédula')->assertSee('Bienvenido');

        // Con la cédula (también con puntos) y la contraseña correcta. El sistema permite 6 ingresos por minuto.
        foreach (['1077871726', '1.077.871.726'] as $id) {
            $this->post('/ingresar', ['email' => $id, 'password' => 'secreta123'])->assertSessionHasNoErrors();
            $this->assertAuthenticatedAs($grower);
            auth()->logout();
        }
        // Contraseña mala, cédula inexistente o texto sin sentido: el mismo mensaje.
        $this->post('/ingresar', ['email' => '1077871726', 'password' => 'mala'])->assertSessionHasErrors('email');
        $this->post('/ingresar', ['email' => '999999', 'password' => 'secreta123'])->assertSessionHasErrors('email');
        $this->post('/ingresar', ['email' => 'abc', 'password' => 'secreta123'])->assertSessionHasErrors('email');
        $this->assertGuest();
        // La cédula no sirve para el personal: solo para caficultores.
        $staff = User::where('email', 'campo@m.test')->first();
        $staff->update(['producer_id' => $grower->producer_id]);
        $this->post('/ingresar', ['email' => '1077871726', 'password' => 'secreta123'])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($grower);
    }

    public function test_las_contrasenas_deben_tener_letras_y_numeros(): void
    {
        $body = ['name' => 'N', 'email' => 'n@m.test', 'role' => 'consulta', 'active' => 1];
        $this->as('admin')->post('/usuarios', $body + ['password' => 'sololetras'])->assertSessionHasErrors('password');
        $this->post('/usuarios', $body + ['password' => '12345678'])->assertSessionHasErrors('password');
        $this->post('/usuarios', $body + ['password' => 'segura2026'])->assertSessionHasNoErrors();
        $this->put('/clave', ['current' => 'secreta123', 'password' => 'abcdefgh', 'password_confirmation' => 'abcdefgh'])->assertSessionHasErrors('password');
    }
}
