<?php

use App\Http\Controllers\AdminController as Admin;
use App\Http\Controllers\AllocationController as Alloc;
use App\Http\Controllers\AuthController as AuthC;
use App\Http\Controllers\CommitmentController as Commit;
use App\Http\Controllers\CustomerController as Customers;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeliveryController as Deliveries;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\LotController as Lots;
use App\Http\Controllers\MyLotController as MyLots;
use App\Http\Controllers\PeriodController as Periods;
use App\Http\Controllers\PricingController as Pricing;
use App\Http\Controllers\PurchasePointController as Points;
use App\Http\Controllers\ProducerController as Producers;
use App\Http\Controllers\PurchaseController as Purchases;
use App\Http\Controllers\QualityController as Quality;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RecipeController as Recipes;
use App\Http\Controllers\RoleController as Roles;
use App\Http\Controllers\ShipmentController as Shipments;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('ingresar', [AuthC::class, 'show'])->name('login');
    Route::post('ingresar', [AuthC::class, 'login'])->middleware('throttle:6,1');
});

Route::middleware('auth')->group(function () {
    Route::post('salir', [AuthC::class, 'logout'])->name('logout');
    Route::get('clave', [AuthC::class, 'password'])->name('password.edit');
    Route::put('clave', [AuthC::class, 'updatePassword'])->name('password.update');
    Route::get('/', DashboardController::class)->name('home');

    // Avisos de entrega (caficultor) y confirmación de ingreso (fiel)
    Route::get('entregas', [Deliveries::class, 'index'])->name('deliveries.index')->middleware('can:entregas.ver');
    Route::middleware('can:announce')->group(function () {
        Route::get('entregas/nueva', [Deliveries::class, 'create'])->name('deliveries.create');
        Route::post('entregas', [Deliveries::class, 'store'])->name('deliveries.store');
        Route::put('entregas/{notice}/cancelar', [Deliveries::class, 'cancel'])->name('deliveries.cancel');
    });
    Route::middleware('can:receive')->group(function () {
        Route::get('entregas/{notice}/ingreso', [Deliveries::class, 'reception'])->name('deliveries.reception');
        Route::post('entregas/{notice}/ingreso', [Deliveries::class, 'confirm'])->name('deliveries.confirm');
        Route::put('entregas/{notice}/rechazar', [Deliveries::class, 'reject'])->name('deliveries.reject');
    });

    // El administrador edita y anula ingresos en cualquier estado
    Route::middleware('can:admin')->group(function () {
        Route::get('entregas/{notice}/editar', [Deliveries::class, 'edit'])->name('deliveries.edit');
        Route::put('entregas/{notice}', [Deliveries::class, 'update'])->name('deliveries.update');
        Route::put('entregas/{notice}/anular', [Deliveries::class, 'annul'])->name('deliveries.annul');
        Route::put('lotes/{lot}/anular', [Lots::class, 'annul'])->name('lots.annul');
    });

    // Productores y compromisos
    Route::middleware('can:producers')->group(function () {
        Route::get('productores/nuevo', [Producers::class, 'create'])->name('producers.create');
        Route::post('productores', [Producers::class, 'store'])->name('producers.store');
        Route::get('productores/{producer}/editar', [Producers::class, 'edit'])->name('producers.edit');
        Route::put('productores/{producer}', [Producers::class, 'update'])->name('producers.update');
        Route::get('productores/{producer}/fincas/nueva', [Producers::class, 'farmCreate'])->name('farms.create');
        Route::post('productores/{producer}/fincas', [Producers::class, 'farmStore'])->name('farms.store');
        Route::get('fincas/{farm}/editar', [Producers::class, 'farmEdit'])->name('farms.edit');
        Route::put('fincas/{farm}', [Producers::class, 'farmUpdate'])->name('farms.update');
    });
    Route::get('compromisos/periodos', [Periods::class, 'index'])->name('periods.index')->middleware('can:compromisos.ver');
    Route::middleware('can:commitments')->group(function () {
        Route::get('compromisos/periodos/nuevo', [Periods::class, 'create'])->name('periods.create');
        Route::post('compromisos/periodos', [Periods::class, 'store'])->name('periods.store');
        Route::get('compromisos/periodos/{period}/editar', [Periods::class, 'edit'])->name('periods.edit');
        Route::put('compromisos/periodos/{period}', [Periods::class, 'update'])->name('periods.update');
        Route::delete('compromisos/periodos/{period}', [Periods::class, 'destroy'])->name('periods.destroy');
        Route::get('compromisos/nuevo', [Commit::class, 'create'])->name('commitments.create');
        Route::post('compromisos', [Commit::class, 'store'])->name('commitments.store');
        Route::get('compromisos/{commitment}/editar', [Commit::class, 'edit'])->name('commitments.edit');
        Route::put('compromisos/{commitment}', [Commit::class, 'update'])->name('commitments.update');
    });
    Route::middleware('can:productores.ver')->group(function () {
        Route::get('productores', [Producers::class, 'index'])->name('producers.index');
        Route::get('productores/{producer}', [Producers::class, 'show'])->name('producers.show');
    });
    Route::get('compromisos', [Commit::class, 'index'])->name('commitments.index')->middleware('can:compromisos.ver');

    // Lotes y ficha técnica
    Route::middleware('can:lots')->group(function () {
        Route::get('lotes/nuevo', [Lots::class, 'create'])->name('lots.create');
        Route::post('lotes', [Lots::class, 'store'])->name('lots.store');
        Route::get('lotes/{lot}/editar', [Lots::class, 'edit'])->name('lots.edit');
        Route::put('lotes/{lot}', [Lots::class, 'update'])->name('lots.update');
    });
    // Ficha técnica y fotografías (el permiso se revisa lote por lote)
    Route::get('lotes/{lot}/ficha', [Lots::class, 'sheet'])->name('sheet.edit')->middleware('can:editSheet,lot');
    Route::put('lotes/{lot}/ficha', [Lots::class, 'saveSheet'])->name('sheet.save')->middleware('can:editSheet,lot');
    Route::post('lotes/{lot}/fotos', [Lots::class, 'upload'])->name('files.store')->middleware('can:editSheet,lot');
    Route::delete('fotos/{file}', [Lots::class, 'deleteFile'])->name('files.destroy');
    Route::get('fotos/{file}', [Lots::class, 'file'])->name('files.show');
    // Lotes propios del caficultor
    Route::get('mis-lotes', [MyLots::class, 'index'])->name('mylots.index');
    Route::get('mis-lotes/{lot}', [MyLots::class, 'show'])->name('mylots.show');
    Route::middleware('can:lotes.ver')->group(function () {
        Route::get('lotes', [Lots::class, 'index'])->name('lots.index');
        Route::get('lotes/{lot}', [Lots::class, 'show'])->name('lots.show');
        Route::get('fisico/{analysis}', [Quality::class, 'physicalShow'])->name('physical.show');
    });

    // Informe de un lote: personal con acceso a lotes y clientes (solo lotes de un embarque)
    Route::get('lotes/{lot}/imprimir', [Lots::class, 'printSheet'])->name('lots.print')->middleware('can:viewLot,lot');

    // Calidad e inventario
    Route::middleware('can:quality')->group(function () {
        Route::get('lotes/{lot}/fisico', [Quality::class, 'physicalCreate'])->name('physical.create');
        Route::post('lotes/{lot}/fisico', [Quality::class, 'physicalStore'])->name('physical.store');
        Route::delete('fisico/{analysis}', [Quality::class, 'destroyPhysical'])->name('physical.destroy');
        Route::get('lotes/{lot}/sensorial', [Quality::class, 'sensoryCreate'])->name('sensory.create');
        Route::post('lotes/{lot}/sensorial', [Quality::class, 'sensoryStore'])->name('sensory.store');
        Route::delete('sensorial/{analysis}', [Quality::class, 'destroySensory'])->name('sensory.destroy');
    });
    Route::get('cataciones', [Quality::class, 'history'])->name('cuppings')->middleware('can:calidad.ver');
    Route::get('sensorial/{analysis}/certificado', [Quality::class, 'certificate'])->name('sensory.certificate')->middleware('can:certificados');
    Route::put('lotes/{lot}/estado', [Lots::class, 'status'])->name('lots.status')->middleware('can:inventory');
    Route::get('inventario', InventoryController::class)->name('inventory')->middleware('can:inventario.ver');
    Route::get('inventario/receta', [InventoryController::class, 'recipe'])->name('inventory.recipe')->middleware('can:inventario.ver');

    // Compras y precios
    Route::middleware('can:compras.ver')->group(function () {
        Route::get('compras', [Purchases::class, 'index'])->name('purchases.index');
        Route::get('compras/simulador', [Purchases::class, 'simulator'])->name('purchases.simulator');
        Route::get('compras/{purchase}', [Purchases::class, 'show'])->name('purchases.show')->whereNumber('purchase');
    });
    Route::get('recetas', [Recipes::class, 'index'])->name('recipes.index')->middleware('can:precios.ver');
    Route::middleware('can:pricing')->group(function () {
        Route::get('recetas/nueva', [Recipes::class, 'create'])->name('recipes.create');
        Route::post('recetas', [Recipes::class, 'store'])->name('recipes.store');
        Route::get('recetas/{recipe}/editar', [Recipes::class, 'edit'])->name('recipes.edit');
        Route::put('recetas/{recipe}', [Recipes::class, 'update'])->name('recipes.update');
        Route::delete('recetas/{recipe}', [Recipes::class, 'destroy'])->name('recipes.destroy');
    });
    Route::middleware('can:precios.ver')->group(function () {
        Route::get('precios', [Pricing::class, 'index'])->name('pricing.index');
        Route::get('precios/simulador-cliente', [Pricing::class, 'clientSimulator'])->name('pricing.client');
    });
    Route::get('asignaciones', [Alloc::class, 'index'])->name('allocations.index')->middleware('can:ventas.ver');
    Route::get('embarques', [Shipments::class, 'index'])->name('shipments.index')->middleware('can:embarques.ver');
    Route::middleware('can:sales')->group(function () {
        Route::get('embarques/nuevo', [Shipments::class, 'create'])->name('shipments.create');
        Route::post('embarques', [Shipments::class, 'store'])->name('shipments.store');
        Route::get('embarques/{shipment}/editar', [Shipments::class, 'edit'])->name('shipments.edit')->whereNumber('shipment');
        Route::put('embarques/{shipment}', [Shipments::class, 'updateShipment'])->name('shipments.update')->whereNumber('shipment');
        Route::post('embarques/{shipment}/lotes', [Shipments::class, 'addLot'])->name('shipments.lots.add')->whereNumber('shipment');
        Route::delete('embarques/{shipment}/lotes/{lot}', [Shipments::class, 'removeLot'])->name('shipments.lots.remove')->whereNumber('shipment');
        Route::delete('embarques/{shipment}', [Shipments::class, 'destroy'])->name('shipments.destroy')->whereNumber('shipment');
    });
    Route::put('embarques/hitos/{milestone}', [Shipments::class, 'update'])->name('shipments.milestone')->middleware('can:sales');
    Route::post('compras', [Purchases::class, 'store'])->name('purchases.store')->middleware('can:purchases');
    Route::put('compras/{purchase}/aprobar', [Purchases::class, 'approve'])->name('purchases.approve')->middleware('can:approve');
    Route::put('compras/{purchase}/liquidar', [Purchases::class, 'settle'])->name('purchases.settle')->middleware('can:purchases');
    Route::put('compras/{purchase}/anular', [Purchases::class, 'annul'])->name('purchases.annul')->middleware('can:purchases');
    Route::post('precios/cotizacion', [Pricing::class, 'storeQuote'])->name('quotes.store')->middleware('can:purchases');
    Route::middleware('can:pricing')->group(function () {
        Route::get('precios/tablas/nueva', [Pricing::class, 'edit'])->name('tables.create');
        Route::post('precios/tablas', [Pricing::class, 'save'])->name('tables.store');
        Route::get('precios/tablas/{table}', [Pricing::class, 'edit'])->name('tables.edit');
        Route::put('precios/tablas/{table}', [Pricing::class, 'save'])->name('tables.update');
    });

    // Clientes y ventas
    Route::middleware('can:sales')->group(function () {
        Route::post('lotes/{lot}/asignaciones', [Alloc::class, 'store'])->name('allocations.store');
        Route::put('asignaciones/{allocation}', [Alloc::class, 'update'])->name('allocations.update');
    });
    Route::middleware('can:customers')->group(function () {
        Route::get('clientes/nuevo', [Customers::class, 'create'])->name('customers.create');
        Route::post('clientes', [Customers::class, 'store'])->name('customers.store');
        Route::get('clientes/{customer}/editar', [Customers::class, 'edit'])->name('customers.edit');
        Route::put('clientes/{customer}', [Customers::class, 'update'])->name('customers.update');
    });
    Route::middleware('can:clientes.ver')->group(function () {
        Route::get('clientes', [Customers::class, 'index'])->name('customers.index');
        Route::get('clientes/{customer}', [Customers::class, 'show'])->name('customers.show');
    });

    Route::get('reportes/{report?}', [ReportController::class, 'show'])->name('reports');

    // Administración
    Route::get('auditoria', [Admin::class, 'audit'])->name('audit')->middleware('can:audit');
    Route::middleware('can:admin')->group(function () {
        Route::get('usuarios', [Admin::class, 'users'])->name('users.index');
        Route::get('usuarios/nuevo', [Admin::class, 'userCreate'])->name('users.create');
        Route::post('usuarios', [Admin::class, 'userStore'])->name('users.store');
        Route::get('usuarios/{user}/editar', [Admin::class, 'userEdit'])->name('users.edit');
        Route::put('usuarios/{user}', [Admin::class, 'userUpdate'])->name('users.update');
        Route::get('configuracion', [Admin::class, 'settings'])->name('settings');
        Route::put('configuracion', [Admin::class, 'saveSettings'])->name('settings.save');
        Route::post('variedades', [Admin::class, 'saveVariety'])->name('varieties.save');
        Route::get('ubicaciones', [Points::class, 'index'])->name('points.index');
        Route::get('ubicaciones/nueva', [Points::class, 'create'])->name('points.create');
        Route::post('ubicaciones', [Points::class, 'store'])->name('points.store');
        Route::get('ubicaciones/{point}/editar', [Points::class, 'edit'])->name('points.edit');
        Route::put('ubicaciones/{point}', [Points::class, 'update'])->name('points.update');
        Route::delete('ubicaciones/{point}', [Points::class, 'destroy'])->name('points.destroy');
        Route::get('roles', [Roles::class, 'index'])->name('roles.index');
        Route::get('roles/nuevo', [Roles::class, 'create'])->name('roles.create');
        Route::post('roles', [Roles::class, 'store'])->name('roles.store');
        Route::get('roles/{role}/editar', [Roles::class, 'edit'])->name('roles.edit');
        Route::put('roles/{role}', [Roles::class, 'update'])->name('roles.update');
        Route::delete('roles/{role}', [Roles::class, 'destroy'])->name('roles.destroy');
    });
});
