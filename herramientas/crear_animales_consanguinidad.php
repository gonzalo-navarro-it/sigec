<?php
// Agrega a animales.json las familias de ejemplo para probar la consanguinidad
// (Estrategia de Pruebas, sección 5, "Etapa 1"; CP-16 a CP-19). Todos los datos son inventados.
//   - 0 %:      Capitán 512 × Vaquillona Sin Parentesco
//   - 6,25 %:   Primo Toro × Prima Vaquillona (hijos de dos hermanos)
//   - 12,5 %:   Medio Hermano × Media Hermana (mismo padre, distinta madre); los dos son
//               portadores de artrogriposis múltiple, para el aviso de RF-26
//   - 25 %:     Clon de Don Ramón × Hija de Don Ramón (el clon "es" su donante: RN-09)
// Se corre una vez: C:\xampp\php\php.exe herramientas\crear_animales_consanguinidad.php
// Solo AGREGA animales nuevos con el id siguiente (RN-31): no cambia ni borra los que hay.
// Si ya los agregó, no hace nada. Cada animal pasa por las reglas del alta.

require __DIR__ . '/../public_html/api/datos/coleccion.php';
require __DIR__ . '/../public_html/api/animales_reglas.php';

function bovino($nombre, $sexo, $categoria, $nacimiento, $caravana, $color, $padre = null, $madre = null) {
    return [
        'nombre' => $nombre, 'especie_id' => 'ESP-01', 'raza_id' => 'RAZ-01', 'color' => $color,
        'sexo' => $sexo, 'categoria' => $categoria, 'nacimiento' => ['fecha' => $nacimiento, 'exacta' => true],
        'origen' => 'natural', 'ubicacion' => ['establecimiento_id' => 'EST-01', 'potrero_id' => 'POT-03'],
        'identificaciones' => ['caravana_visual' => $caravana, 'rfid' => '032000000' . $caravana],
        'padre' => $padre === null ? [] : ['id' => $padre, 'certeza' => 'declarado'],
        'madre' => $madre === null ? [] : ['id' => $madre, 'certeza' => 'declarado'],
    ];
}

// Cada fila: [clave para referirse a él más abajo, datos, extras]. "@clave" se cambia por el id que reciba.
$familias = [
    ['abuelo',   bovino('Abuelo Primos', 'macho', 'toro', '2014-09-01', '601', 'colorado')],
    ['abuela',   bovino('Abuela Primos', 'hembra', 'vaca', '2015-09-01', '602', 'negro')],
    ['tio',      bovino('Tío Primos', 'macho', 'toro', '2018-09-01', '603', 'colorado', '@abuelo', '@abuela')],
    ['tia',      bovino('Tía Primos', 'hembra', 'vaca', '2018-10-01', '604', 'colorado', '@abuelo', '@abuela')],
    ['ajena1',   bovino('Vaca Ajena 1', 'hembra', 'vaca', '2017-08-01', '605', 'negro')],
    ['ajeno1',   bovino('Toro Ajeno 1', 'macho', 'toro', '2016-08-01', '606', 'negro')],
    ['primo',    bovino('Primo Toro', 'macho', 'toro', '2022-09-01', '607', 'colorado', '@tio', '@ajena1')],
    ['prima',    bovino('Prima Vaquillona', 'hembra', 'vaquillona', '2023-09-01', '608', 'negro', '@ajeno1', '@tia')],
    ['comun',    bovino('Toro Padre Común', 'macho', 'toro', '2015-09-01', '609', 'colorado')],
    ['madre1',   bovino('Vaca Madre 1', 'hembra', 'vaca', '2016-09-01', '610', 'colorado')],
    ['madre2',   bovino('Vaca Madre 2', 'hembra', 'vaca', '2016-10-01', '611', 'negro')],
    ['medio',    bovino('Medio Hermano', 'macho', 'toro', '2022-08-01', '612', 'colorado', '@comun', '@madre1'), ['defectos' => ['artrogriposis_multiple']]],
    ['media',    bovino('Media Hermana', 'hembra', 'vaquillona', '2023-08-01', '613', 'colorado', '@comun', '@madre2'), ['defectos' => ['artrogriposis_multiple']]],
    ['sin',      bovino('Vaquillona Sin Parentesco', 'hembra', 'vaquillona', '2024-09-01', '614', 'negro')],
    ['ajena2',   bovino('Vaca Ajena 2', 'hembra', 'vaca', '2018-09-01', '615', 'colorado')],
    ['hija',     bovino('Hija de Don Ramón', 'hembra', 'vaquillona', '2023-09-15', '616', 'colorado', 'ANI-0103', '@ajena2')],
    ['clon',     ['origen' => 'clon', 'donante_id' => 'ANI-0103', 'padre' => [], 'madre' => []]
                 + bovino('Clon de Don Ramón', 'macho', 'toro', '2024-03-01', '617', 'colorado')],
];

$quien_carga = 'USR-0011';
$hoy = date('Y-m-d');

$resultado = con_bloqueo('animales', function () use ($familias, $quien_carga, $hoy) {
    $animales = leer_coleccion('animales');
    foreach ($animales as $animal) {
        if ($animal['nombre'] === 'Abuelo Primos') {
            return 'Las familias de consanguinidad ya están cargadas: no se agrega nada.';
        }
    }
    $especies = leer_coleccion('especies');
    $establecimientos = leer_coleccion('establecimientos');
    $ids = [];
    $sello = ['fecha_hora' => ahora(), 'usuario_id' => $quien_carga];
    $nuevos = [];

    foreach ($familias as $fila) {
        [$clave, $datos] = $fila;
        foreach (['padre', 'madre'] as $lado) {
            if (isset($datos[$lado]['id']) && $datos[$lado]['id'][0] === '@') {
                $datos[$lado]['id'] = $ids[substr($datos[$lado]['id'], 1)];
            }
        }
        $revision = validar_alta_animal($datos, $animales, $especies, $establecimientos, $hoy);
        if (count($revision['errores']) > 0) {
            return "{$datos['nombre']} no cumple las reglas, no se guardó nada:\n- " . implode("\n- ", $revision['errores']);
        }
        $id = siguiente_id($animales, 'ANI');
        $animal = ['_id' => $id] + $revision['documento'] + ($fila[2] ?? [])
                + ['activo' => true, 'creado' => $sello, 'modificado' => $sello, 'version' => 1];
        $animales[] = $animal;
        $ids[$clave] = $id;
        $nuevos[] = "  $id  {$animal['nombre']}";
    }
    escribir_coleccion('animales', $animales);
    return "Listo: se agregaron " . count($nuevos) . " animales:\n" . implode("\n", $nuevos);
});

echo $resultado . "\n";
