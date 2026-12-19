<?php
// Carga los animales de ejemplo de la Estrategia de Pruebas (sección 5): Capitán 512
// (ANI-0512), su padre (ANI-0103) y su madre (ANI-0287), más sus cuatro abuelos para
// que el árbol de la P03 tenga 3 generaciones. Todos los datos son inventados.
// Se corre desde la terminal: C:\xampp\php\php.exe herramientas\crear_animales_ejemplo.php
// Si animales.json ya existe, NO hace nada: nunca pisa animales cargados.
// Cada animal pasa por las mismas reglas que el alta (RF-08, RN-02, RN-04, RN-35).

require __DIR__ . '/../public_html/api/datos/coleccion.php';
require __DIR__ . '/../public_html/api/animales_reglas.php';
require __DIR__ . '/../public_html/api/genetica_reglas.php';

$ruta = ruta_coleccion('animales');
if (file_exists($ruta)) {
    exit("animales.json ya existe: no se carga nada para no pisar datos.\n");
}

$quien_carga = 'USR-0011';   // genetista: uno de los dos roles que dan de alta (RF-08)

// Arma los datos como los mandaría el formulario de alta
function bovino($nombre, $sexo, $categoria, $nacimiento, $caravana, $potrero, $padre = [], $madre = [], $origen = 'natural') {
    return [
        'nombre' => $nombre, 'especie_id' => 'ESP-01', 'raza_id' => 'RAZ-01', 'color' => 'colorado',
        'sexo' => $sexo, 'categoria' => $categoria, 'nacimiento' => ['fecha' => $nacimiento, 'exacta' => true],
        'origen' => $origen, 'ubicacion' => ['establecimiento_id' => 'EST-01', 'potrero_id' => $potrero],
        'identificaciones' => ['caravana_visual' => $caravana, 'rfid' => '032000000' . str_pad($caravana, 3, '0', STR_PAD_LEFT)],
        'padre' => $padre, 'madre' => $madre,
    ];
}

// Ids fijos de la sección 5 de la Estrategia; los abuelos son datos de ejemplo.
// Van en orden: primero los abuelos, así cuando llega cada cría sus padres ya existen (RN-33).
$ejemplos = [
    ['ANI-0021', '2013-02-01', bovino('Gaucho 21',    'macho',  'toro', '2012-09-03', '21', 'POT-02')],
    ['ANI-0034', '2014-02-01', bovino('Estrella 34',  'hembra', 'vaca', '2013-08-20', '34', 'POT-03')],
    ['ANI-0045', '2015-02-01', bovino('Lucero 45',    'macho',  'toro', '2014-09-10', '45', 'POT-02')],
    ['ANI-0058', '2016-02-01', bovino('Paloma 58',    'hembra', 'vaca', '2015-08-30', '58', 'POT-03')],
    ['ANI-0103', '2018-01-15', bovino('Don Ramón 103', 'macho', 'toro', '2017-09-05', '103', 'POT-02',
        ['id' => 'ANI-0021', 'certeza' => 'declarado'], ['id' => 'ANI-0034', 'certeza' => 'declarado'])],
    ['ANI-0287', '2020-01-20', bovino('Rosita 287',   'hembra', 'vaca', '2019-08-25', '287', 'POT-03',
        ['id' => 'ANI-0045', 'certeza' => 'declarado'], ['id' => 'ANI-0058', 'certeza' => 'declarado'])],
    // Capitán 512: los datos del Prototipo §7.2
    ['ANI-0512', '2024-08-20', bovino('Capitán 512',  'macho',  'toro', '2024-08-14', '512', 'POT-05',
        ['id' => 'ANI-0103', 'certeza' => 'declarado'], ['id' => 'ANI-0287', 'certeza' => 'declarado'], 'ia')],
];

// ADN de filiación verificado: el padre pasa a "verificado por ADN" como en la ficha (RN-15, D-12); nunca se pone a mano
$adn_verificado = [
    'ANI-0103' => ['muestra' => 'ADN-0103', 'fecha' => '2019-03-02'],
    'ANI-0512' => ['muestra' => 'ADN-0512', 'fecha' => '2025-02-10'],
];

// Lo que el Prototipo §7.2 y la P04 le agregan a Capitán después del alta (datos de ejemplo)
$dep = function ($caracteristica, $valor, $precision) {
    return ['caracteristica' => $caracteristica, 'valor' => $valor, 'precision' => $precision,
            'fecha' => '2026-06-01', 'fuente' => 'Asociacion', 'publico' => true];
};
$extras_capitan = [
    'en_venta' => true,
    'dep' => [
        $dep('peso_nacer', 0.8, 0.62), $dep('peso_destete', 12, 0.55), $dep('peso_final', 20, 0.48),
        $dep('circunferencia_escrotal', 0.9, 0.51), $dep('area_ojo_bife', 1.5, 0.40), $dep('grasa_intramuscular', 0.15, 0.38),
    ],
    'consanguinidad'     => 1.2,
    'composicion_racial' => [['raza_id' => 'RAZ-01', 'porcentaje' => 100]],
    'pesadas'            => [['fecha' => '2026-10-01', 'kg' => 610, 'usuario_id' => 'USR-0009']],
];

$especies         = leer_coleccion('especies');
$establecimientos = leer_coleccion('establecimientos');
$hoy              = date('Y-m-d');
$sello            = ['fecha_hora' => ahora(), 'usuario_id' => $quien_carga];
$animales         = [];

foreach ($ejemplos as [$id, $fecha_identificacion, $datos]) {
    $revision = validar_alta_animal($datos, $animales, $especies, $establecimientos, $hoy);
    if (count($revision['errores']) > 0) {
        exit("$id no cumple las reglas, no se guardó nada:\n- " . implode("\n- ", $revision['errores']) . "\n");
    }
    $animal = ['_id' => $id] + $revision['documento'];
    foreach ($animal['identificaciones'] as $i => $identificacion) {
        $animal['identificaciones'][$i]['alta'] = $fecha_identificacion;   // cuándo se le puso la caravana
    }
    if ($id === 'ANI-0512') {
        $animal = array_merge($animal, $extras_capitan);
    }
    if (isset($adn_verificado[$id])) {
        $con_adn = aplicar_adn($animal, ['tipo' => 'filiacion', 'progenitor' => 'padre', 'resultado' => 'verificada',
            'laboratorio' => 'Laboratorio de ejemplo'] + $adn_verificado[$id], $hoy);
        if (count($con_adn['errores']) > 0) {
            exit("$id: el ADN no cumple las reglas:
- " . implode("
- ", $con_adn['errores']) . "
");
        }
        $animal = $con_adn['animal'];
    }
    $animal['activo']     = true;
    $animal['creado']     = $sello;
    $animal['modificado'] = $sello;
    $animal['version']    = 1;
    $animales[] = $animal;
}

con_bloqueo('animales', function () use ($animales) {
    escribir_coleccion('animales', $animales);
});

echo "Listo: se cargaron " . count($animales) . " animales en $ruta\n";
foreach ($animales as $animal) {
    echo "  {$animal['_id']}  {$animal['nombre']}\n";
}
