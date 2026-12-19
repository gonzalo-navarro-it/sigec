<?php
// Agrega a animales.json los reproductores en venta del catálogo de ejemplo (Estrategia,
// sección 5: "Toros y vaquillonas en venta, colorados y negros"; P12, CP-41). Datos inventados.
// Se corre una vez: C:\xampp\php\php.exe herramientas\crear_animales_catalogo.php
// Solo AGREGA animales con el id siguiente: no cambia ni borra los que hay. Si ya están, no hace nada.

require __DIR__ . '/../public_html/api/datos/coleccion.php';
require __DIR__ . '/../public_html/api/animales_reglas.php';

function en_venta($nombre, $sexo, $categoria, $nacimiento, $caravana, $color, $deps, $padre = null) {
    return [[
        'nombre' => $nombre, 'especie_id' => 'ESP-01', 'raza_id' => 'RAZ-01', 'color' => $color,
        'sexo' => $sexo, 'categoria' => $categoria, 'nacimiento' => ['fecha' => $nacimiento, 'exacta' => true],
        'origen' => 'ia', 'ubicacion' => ['establecimiento_id' => 'EST-01', 'potrero_id' => 'POT-05'],
        'identificaciones' => ['caravana_visual' => $caravana, 'rfid' => '032000000' . $caravana],
        'padre' => $padre === null ? [] : ['id' => $padre, 'certeza' => 'declarado'], 'madre' => [],
    ], $deps];
}
function dep($caracteristica, $valor, $precision) {
    return ['caracteristica' => $caracteristica, 'valor' => $valor, 'precision' => $precision,
            'fecha' => '2026-06-01', 'fuente' => 'Asociacion', 'publico' => true];
}

$catalogo = [
    en_venta('Brasero 701', 'macho', 'toro', '2024-07-20', '701', 'colorado',
             [dep('peso_nacer', 0.5, 0.58), dep('peso_destete', 15, 0.52)], 'ANI-0103'),
    en_venta('Carbón 702', 'macho', 'toro', '2024-06-11', '702', 'negro',
             [dep('peso_nacer', 1.1, 0.55), dep('peso_final', 25, 0.45)]),
    en_venta('Amapola 703', 'hembra', 'vaquillona', '2025-03-02', '703', 'colorado',
             [dep('peso_destete', 9, 0.41)]),
    en_venta('Noche 704', 'hembra', 'vaquillona', '2025-02-14', '704', 'negro', []),
];

$sello = ['fecha_hora' => ahora(), 'usuario_id' => 'USR-0011'];
$hoy = date('Y-m-d');

echo con_bloqueo('animales', function () use ($catalogo, $sello, $hoy) {
    $animales = leer_coleccion('animales');
    foreach ($animales as $animal) {
        if ($animal['nombre'] === 'Brasero 701') {
            return "Los animales del catálogo ya están cargados: no se agrega nada.\n";
        }
    }
    $especies = leer_coleccion('especies');
    $establecimientos = leer_coleccion('establecimientos');
    $lineas = [];
    foreach ($catalogo as [$datos, $deps]) {
        $revision = validar_alta_animal($datos, $animales, $especies, $establecimientos, $hoy);
        if (count($revision['errores']) > 0) {
            return "{$datos['nombre']} no cumple las reglas, no se guardó nada:\n- " . implode("\n- ", $revision['errores']) . "\n";
        }
        $id = siguiente_id($animales, 'ANI');
        $animal = ['_id' => $id] + $revision['documento'];
        $animal['en_venta'] = true;   // los pone en venta el comercial (R04); acá ya vienen así
        $animal['dep'] = $deps;
        $animales[] = $animal + ['activo' => true, 'creado' => $sello, 'modificado' => $sello, 'version' => 1];
        $lineas[] = "  $id  {$datos['nombre']}";
    }
    escribir_coleccion('animales', $animales);
    return "Listo: se agregaron " . count($lineas) . " animales en venta:\n" . implode("\n", $lineas) . "\n";
});
