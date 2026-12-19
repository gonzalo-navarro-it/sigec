<?php
// Pruebas automáticas de la capa de acceso a datos (public_html/api/datos/coleccion.php).
// Se corre desde la terminal: C:\xampp\php\php.exe pruebas\probar_coleccion.php
// Cada corrida usa una carpeta nueva en pruebas/datos_prueba/<fecha-hora>/, nunca sigec_datos/.

date_default_timezone_set('America/Argentina/Buenos_Aires');

// Modo "carrera": lo usa la prueba 6, que lanza 3 copias de este script al mismo tiempo.
// Cada copia da 25 altas seguidas en la carpeta que recibe.
if (($argv[1] ?? '') === 'carrera') {
    define('SIGEC_CARPETA_DATOS', $argv[2]);
    require __DIR__ . '/../public_html/api/datos/coleccion.php';
    for ($i = 1; $i <= 25; $i++) {
        guardar_nuevo('animales', 'ANI', ['nombre' => "Carrera $argv[3]-$i"], 'USR-0011');
    }
    exit;
}

// 1. Carpetas de esta corrida, dentro de pruebas/
$base    = __DIR__ . '/datos_prueba/' . date('Ymd-His') . '/';
$basica  = $base . 'basica/';
$carrera = $base . 'carrera/';
mkdir($basica, 0777, true);
mkdir($carrera, 0777, true);

define('SIGEC_CARPETA_DATOS', $basica);
require __DIR__ . '/../public_html/api/datos/coleccion.php';

// Seguro: si por error la carpeta apuntara a los datos reales, no sigue
if (strpos(str_replace('\\', '/', realpath(SIGEC_CARPETA_DATOS)), '/sigec_datos/') !== false) {
    exit("Las pruebas no pueden usar sigec_datos/.\n");
}

$fallas = 0;
function revisar($numero, $descripcion, $paso) {
    global $fallas;
    echo ($paso ? 'PASÓ ' : 'FALLÓ'), " $numero. $descripcion\n";
    if (!$paso) {
        $fallas++;
    }
}

// Prueba 1: dos altas reciben ids consecutivos y los campos comunes (RN-31, Diccionario 1.3)
$r1 = guardar_nuevo('animales', 'ANI', ['nombre' => 'Uno'], 'USR-0011');
$r2 = guardar_nuevo('animales', 'ANI', ['nombre' => 'Dos'], 'USR-0011');
revisar(1, 'Ids consecutivos ANI-0001 y ANI-0002 con activo, creado, modificado y version 1',
    $r1['documento']['_id'] === 'ANI-0001' && $r2['documento']['_id'] === 'ANI-0002'
    && $r2['documento']['activo'] === true && $r2['documento']['version'] === 1
    && isset($r2['documento']['creado'], $r2['documento']['modificado']));

// Prueba 2: si la validación da un error, no se guarda nada
$r3 = guardar_nuevo('animales', 'ANI', ['nombre' => 'Tres'], 'USR-0011', fn($documentos) => ['Caravana repetida']);
revisar(2, 'Una validación con error no guarda nada',
    $r3['ok'] === false && count(leer_coleccion('animales')) === 2);

// Prueba 3: dos usuarios abren la versión 1; el segundo en guardar recibe aviso y no pisa (RNF-32)
$abierto = buscar_por_id(leer_coleccion('animales'), 'ANI-0001');
$abierto['nombre'] = 'Uno cambiado';
$primero = guardar_cambio('animales', $abierto, 1, 'USR-0009');
$segundo = guardar_cambio('animales', $abierto, 1, 'USR-0011');
revisar(3, 'El primer cambio sube a version 2; el segundo, con la version vieja, se rechaza',
    $primero['ok'] === true && $primero['documento']['version'] === 2 && $segundo['ok'] === false);

// Prueba 4: un nombre de colección inventado no arma ninguna ruta (RNF-04)
try {
    leer_coleccion('../usuarios');
    revisar(4, 'Rechaza la colección "../usuarios"', false);
} catch (InvalidArgumentException $e) {
    revisar(4, 'Rechaza la colección "../usuarios"', true);
}

// Prueba 5: dar de baja un animal y crear uno nuevo; el id dado de baja no se reutiliza (RN-31, CP-23)
$baja = buscar_por_id(leer_coleccion('animales'), 'ANI-0002');
$baja['activo'] = false;
$baja['baja']   = ['fecha' => date('Y-m-d'), 'motivo' => 'prueba', 'usuario_id' => 'USR-0009'];
guardar_cambio('animales', $baja, 1, 'USR-0009');
$despues = guardar_nuevo('animales', 'ANI', ['nombre' => 'Después de la baja'], 'USR-0011');
revisar(5, 'Después de dar de baja ANI-0002, el alta nueva recibe ANI-0003',
    $despues['documento']['_id'] === 'ANI-0003'
    && buscar_por_id(leer_coleccion('animales'), 'ANI-0002')['activo'] === false);

// Prueba 6: 3 programas dan 25 altas cada uno al mismo tiempo; ningún id se repite (RNF-32, RN-31)
$procesos = [];
foreach (['A', 'B', 'C'] as $letra) {
    $procesos[] = proc_open([PHP_BINARY, __FILE__, 'carrera', $carrera, $letra], [], $tuberias);
}
foreach ($procesos as $proceso) {
    proc_close($proceso);   // espera a que termine
}
$ids = array_column(json_decode(file_get_contents($carrera . 'animales.json'), true), '_id');
revisar(6, 'Carrera de 3 programas: 75 altas con 75 ids distintos, del ANI-0001 al ANI-0075',
    count($ids) === 75 && count(array_unique($ids)) === 75 && max($ids) === 'ANI-0075');

echo $fallas === 0 ? "\nTodas las pruebas pasaron.\n" : "\nFallaron $fallas pruebas.\n";
echo "Datos de esta corrida: $base\n";
exit($fallas === 0 ? 0 : 1);
