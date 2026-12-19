<?php
// Crea los catálogos que necesita la P04 (alta de animal):
// sigec_datos/colecciones/especies.json y establecimientos.json.
// Se corre desde la terminal: C:\xampp\php\php.exe herramientas\crear_catalogos.php
// Si se vuelve a correr, recrea los dos archivos desde cero.

require __DIR__ . '/../public_html/api/datos/coleccion.php';   // escritura segura y carpeta de datos

$quien_carga = 'USR-0014';              // admin, el administrador del sistema
$ahora       = date('Y-m-d\TH:i');      // fecha y hora: aaaa-mm-ddThh:mm (Diccionario 1.1)

// Campos comunes a todos los documentos (Diccionario 1.3)
function con_campos_comunes($documento, $quien, $cuando) {
    $documento['activo']     = true;
    $documento['creado']     = ['fecha_hora' => $cuando, 'usuario_id' => $quien];
    $documento['modificado'] = ['fecha_hora' => $cuando, 'usuario_id' => $quien];
    $documento['version']    = 1;
    return $documento;
}

// 1. Especies con sus razas (Diccionario 3.1; identificación según RF-08; categorías del DERS 4.2)
$especies = [
    [
        '_id'                        => 'ESP-01',
        'nombre'                     => 'Bovino',
        'gestacion_dias'             => 283,
        'identificacion_obligatoria' => ['caravana_visual', 'rfid'],
        'categorias'                 => ['ternero', 'vaquillona', 'novillo', 'vaca', 'toro'],
        'razas' => [
            ['id' => 'RAZ-01', 'nombre' => 'Angus', 'colores' => ['colorado', 'negro'], 'registro' => 'HBA'],
        ],
    ],
    [
        '_id'                        => 'ESP-02',
        'nombre'                     => 'Ovino',
        'gestacion_dias'             => 150,
        'identificacion_obligatoria' => ['caravana_visual'],
        'categorias'                 => ['cordero', 'borrega', 'oveja', 'carnero'],
        'razas' => [
            ['id' => 'RAZ-01', 'nombre' => 'Hampshire Down', 'colores' => ['blanco_cara_negra']],
        ],
    ],
    [
        '_id'                        => 'ESP-03',
        'nombre'                     => 'Equino',
        'gestacion_dias'             => 340,
        'identificacion_obligatoria' => ['microchip'],
        'categorias'                 => ['potrillo', 'potranca', 'yegua', 'padrillo'],
        'razas' => [
            ['id' => 'RAZ-01', 'nombre' => 'Criollo', 'colores' => ['tostado', 'zaino', 'gateado', 'overo', 'bayo'], 'registro' => 'Stud Book'],
        ],
    ],
];

// 2. Establecimientos con sus potreros (Diccionario 3.2). Datos de ejemplo, nada real.
$establecimientos = [
    [
        '_id'       => 'EST-01',
        'nombre'    => 'Campo central',
        'renspa'    => '00.000.0.00000/00',
        'localidad' => 'Chascomús',
        'potreros'  => [
            ['id' => 'POT-02', 'nombre' => 'Potrero 2', 'superficie_ha' => 35.0, 'pastura' => 'festuca', 'capacidad_cabezas' => 45],
            ['id' => 'POT-03', 'nombre' => 'Potrero 3', 'superficie_ha' => 42.5, 'pastura' => 'alfalfa', 'capacidad_cabezas' => 60],
            ['id' => 'POT-05', 'nombre' => 'Potrero 5', 'superficie_ha' => 28.0, 'pastura' => 'avena',   'capacidad_cabezas' => 40],
        ],
    ],
];

// 3. Sumar los campos comunes a cada documento
foreach ($especies as $i => $e) {
    $especies[$i] = con_campos_comunes($e, $quien_carga, $ahora);
}
foreach ($establecimientos as $i => $e) {
    $establecimientos[$i] = con_campos_comunes($e, $quien_carga, $ahora);
}

// 4. Guardar los dos archivos
con_bloqueo('especies', fn() => escribir_coleccion('especies', $especies));
con_bloqueo('establecimientos', fn() => escribir_coleccion('establecimientos', $establecimientos));
$carpeta = SIGEC_CARPETA_DATOS;

echo "Listo: " . count($especies) . " especies y " . count($establecimientos) . " establecimiento en $carpeta\n";
