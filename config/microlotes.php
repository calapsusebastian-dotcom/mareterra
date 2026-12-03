<?php

return [
    'processes' => ['lavado' => 'Lavado', 'honey' => 'Honey', 'natural' => 'Natural'],
    // Recetas del plan Mare Terra: opciones de "Nombre del proceso" en la ficha técnica.
    'recipes' => [
        'Top Washed', 'XL Washed', 'DF Washed', 'CF Washed Cherry',
        'Top Honey', 'Anaerobic Honey Mountain Dry',
        'Traditional Natural', 'Natural Sleeping Bag', 'Anaerobic Natural Sleeping Bag', 'OOTB Anaerobic Natural Mountain Dry',
        'Anaerobic Natural Sleeping Bag Sumergido Agua', 'Anaerobic Natural Sleeping Bag Sumergido Mosto',
    ],
    'genetics' => ['V1' => 'V.1', 'V2' => 'V.2', 'V3' => 'V.3'],
    'presentations' => ['saco70' => 'Saco 70 kg', 'saco35' => 'Saco 35 kg', 'caja' => 'Caja al vacío'],
    'ny_ranges' => ['bajo' => 'Inferior a 200', 'medio' => 'Entre 200 y 400', 'alto' => 'Superior a 400'],
    'sca_bands' => ['85' => 'SCA 85 – 85,99', '86' => 'SCA 86 – 86,99', '87' => 'SCA 87 o superior'],
    // Bandas del modelo Mare Terra (precio por receta). Desde 90 puntos aplica el precio fijo Delux.
    'model_bands' => ['LOW 86 – 86,99', 'MIN 87 – 87,99', 'ESTIMADO 88 – 88,99', 'TOP 89 – 89,99'],
    'lot_statuses' => [
        'registrado' => 'Registrado (pendiente de recibir)',
        'recibido' => 'Recibido',
        'en_analisis' => 'En análisis',
        'disponible' => 'Disponible',
        'reservado' => 'Reservado',
        'vendido' => 'Vendido',
        'despachado' => 'Despachado',
        'retenido' => 'Retenido por calidad',
        'rechazado' => 'Rechazado',
        'anulado' => 'Anulado',
    ],
    // Estados que se cambian a mano; los demás los calcula el sistema.
    'manual_statuses' => ['retenido', 'rechazado', 'anulado'],
    'file_categories' => [
        'recoleccion' => 'Recolección y cereza',
        'fermentacion' => 'Fermentación',
        'secado' => 'Secado',
        'producto' => 'Producto terminado',
    ],
    'ferment_places' => ['Tanque o pila tradicional', 'Barrica sellada', 'Bolsa sellada', 'Tanque de acero inoxidable', 'Barrica y tanque sellados o pila tradicional', 'Bolsa y tanque sellados o pila tradicional', 'Otro'],
    'drying_techniques' => ['Simple', 'Saco de dormir', 'Seco de montaña', 'Otro'],
    'drying_places' => ['Patio', 'Cama', 'Dosel', 'Parabólico', 'Elba', 'Caja de madera', 'En el techo', 'En el suelo', 'Guardiola', 'Secadero vertical', 'Cúpula', 'Cajón de convecciones', 'Patio y guardiola', 'Dosel y guardiola', 'Cama y guardiola', 'Cama en dosel', 'Cama en parabólico', 'Mixto'],

    // Valores iniciales de los parámetros modificables desde "Configuración".
    'settings' => [
        'green_days' => ['label' => 'Semáforo: días máximos en verde', 'value' => 90],
        'yellow_days' => ['label' => 'Semáforo: días máximos en amarillo', 'value' => 150],
        'min_humidity' => ['label' => 'Humedad mínima aceptable (%)', 'value' => 10],
        'max_humidity' => ['label' => 'Humedad máxima aceptable (%)', 'value' => 12],
        'reanalysis_days' => ['label' => 'Días para pedir nuevo análisis', 'value' => 60],
        'box_kg' => ['label' => 'Kg de excelso por caja al vacío', 'value' => 24],
        'min_photos' => ['label' => 'Fotos mínimas por categoría en la ficha', 'value' => 1],
    ],

    // Módulos del sistema: permiso para verlos y acciones que se pueden conceder dentro de cada uno.
    // "Usuarios", "Roles" y "Configuración" son exclusivos del Administrador.
    'modules' => [
        'tablero' => ['label' => 'Tablero de control', 'view' => 'tablero', 'route' => 'home', 'actions' => []],
        'reportes' => ['label' => 'Planeación y reportes', 'view' => 'reportes', 'route' => 'reports', 'actions' => []],
        'entregas' => ['label' => 'Entregas e ingresos', 'view' => 'entregas.ver', 'route' => 'deliveries.index', 'actions' => ['announce' => 'Anunciar y cancelar entregas', 'receive' => 'Confirmar el ingreso del café']],
        'productores' => ['label' => 'Productores y fincas', 'view' => 'productores.ver', 'route' => 'producers.index', 'actions' => ['producers' => 'Registrar y editar']],
        'compromisos' => ['label' => 'Compromisos', 'view' => 'compromisos.ver', 'route' => 'commitments.index', 'actions' => ['commitments' => 'Registrar y editar']],
        'lotes' => ['label' => 'Lotes y fichas', 'view' => 'lotes.ver', 'route' => 'lots.index', 'actions' => ['lots' => 'Registrar y editar lotes', 'sheet' => 'Diligenciar ficha técnica y fotos (además del caficultor)']],
        'calidad' => ['label' => 'Cataciones y análisis', 'view' => 'calidad.ver', 'route' => 'cuppings', 'actions' => ['quality' => 'Registrar análisis y cataciones']],
        'inventario' => ['label' => 'Inventario y semáforo', 'view' => 'inventario.ver', 'route' => 'inventory', 'actions' => ['inventory' => 'Retener, rechazar y liberar lotes']],
        'compras' => ['label' => 'Compras y liquidaciones', 'view' => 'compras.ver', 'route' => 'purchases.index', 'actions' => ['purchases' => 'Guardar, liquidar y registrar cotización', 'approve' => 'Aprobar compras']],
        'precios' => ['label' => 'Tablas de precios y mercado', 'view' => 'precios.ver', 'route' => 'pricing.index', 'actions' => ['pricing' => 'Modificar tablas de precios']],
        'clientes' => ['label' => 'Clientes', 'view' => 'clientes.ver', 'route' => 'customers.index', 'actions' => ['customers' => 'Registrar y editar']],
        'ventas' => ['label' => 'Asignaciones y ventas', 'view' => 'ventas.ver', 'route' => 'allocations.index', 'actions' => ['sales' => 'Reservar, vender y despachar']],
        'embarques' => ['label' => 'Calendario de embarques (solo ver)', 'view' => 'embarques.ver', 'route' => 'shipments.index', 'actions' => []],
        'historial' => ['label' => 'Historial de cambios', 'view' => 'audit', 'route' => 'audit', 'actions' => []],
    ],

    // Permisos que otro permiso necesita para poder usarse (además de "ver" su propio módulo).
    'requires' => [
        'quality' => ['lotes.ver'],
        'inventory' => ['lotes.ver'],
        'sales' => ['lotes.ver'],
    ],

    // Roles iniciales. Después se modifican en pantalla (Administración → Roles y permisos).
    // "admin" siempre puede todo y "caficultor" solo ve sus propias entregas.
    'default_roles' => [
        'admin' => ['Administrador', []],
        'gerencia' => ['Gerencia', ['tablero', 'reportes', 'entregas.ver', 'productores.ver', 'compromisos.ver', 'lotes.ver', 'calidad.ver', 'inventario.ver', 'approve', 'purchases', 'pricing', 'customers', 'sales', 'audit']],
        'caficultor' => ['Caficultor', ['announce']],
        'fiel' => ['Fiel (recibo de café)', ['announce', 'receive', 'productores.ver', 'lotes.ver', 'quality']],
        'campo' => ['Extensión / Campo', ['tablero', 'reportes', 'announce', 'producers', 'commitments', 'lots']],
        'calidad' => ['Calidad y catación', ['tablero', 'productores.ver', 'lots', 'quality', 'inventory']],
        'compras' => ['Compras', ['tablero', 'reportes', 'productores.ver', 'compromisos.ver', 'lotes.ver', 'purchases', 'precios.ver']],
        'comercial' => ['Comercial', ['tablero', 'reportes', 'inventario.ver', 'customers', 'sales']],
        'inventario' => ['Bodega / Inventario', ['tablero', 'reportes', 'entregas.ver', 'lots', 'inventory']],
        'consulta' => ['Solo consulta', ['tablero', 'reportes', 'entregas.ver', 'productores.ver', 'compromisos.ver', 'lotes.ver', 'calidad.ver', 'inventario.ver', 'clientes.ver']],
        'cliente' => ['Cliente', ['embarques.ver']],
    ],
];
