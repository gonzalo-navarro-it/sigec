<?php
// Prueba de herramientas/recrear_datos_de_prueba.php en una carpeta de prueba (no toca sigec_datos/).
// Copia los datos reales, recrea todo y controla que quede lo que pide la Estrategia §5.
// Se corre desde la terminal: C:\xampp\php\php.exe pruebas\probar_recrear.php

require __DIR__ . '/ayudantes.php';
$carpeta = carpeta_de_prueba('recrear') . 'colecciones/';
mkdir($carpeta);
foreach (glob(__DIR__ . '/../sigec_datos/colecciones/*.json') as $archivo) {
    copy($archivo, $carpeta . basename($archivo));
}
$antes = count(glob($carpeta . '*.json'));
$leer = fn($c) => is_file($carpeta . "$c.json") ? json_decode(file_get_contents($carpeta . "$c.json"), true) : [];

putenv("SIGEC_CARPETA_DATOS=$carpeta");
exec('"' . PHP_BINARY . '" "' . __DIR__ . '/../herramientas/recrear_datos_de_prueba.php"', $sin_confirmar, $c0);
$sin_tocar = count(glob($carpeta . '*.json')) === $antes;
exec('"' . PHP_BINARY . '" "' . __DIR__ . '/../herramientas/recrear_datos_de_prueba.php" --confirmar 2>&1', $salida, $codigo);
putenv('SIGEC_CARPETA_DATOS');

revisar(1, 'Sin --confirmar no hace nada', $sin_tocar && str_contains(implode(' ', $sin_confirmar), 'No se hizo nada'));
$respaldos = glob(dirname($carpeta) . '/respaldos/*/');
revisar(2, "Con --confirmar no borra: mueve los $antes archivos anteriores a respaldos/",
    $codigo === 0 && count($respaldos) === 1 && count(glob($respaldos[0] . '*.json')) === $antes);

$roles = $leer('roles');
revisar(3, '15 roles con su matriz de permisos y campos comunes',
    count($roles) === 15 && $roles[10]['permisos']['genealogia'] === 'T' && isset($roles[0]['creado']));
$usuarios = $leer('usuarios');
revisar(4, '15 usuarios con la clave CabanaDemo26, ninguno bloqueado, con debe_cambiar_clave y campos comunes',
    count($usuarios) === 15 && count(array_filter($usuarios, fn($u) => $u['bloqueado'])) === 0
    && password_verify('CabanaDemo26', $usuarios[6]['clave_hash']) && $usuarios[6]['usuario'] === 'reproduccion'
    && $usuarios[0]['debe_cambiar_clave'] === false && isset($usuarios[0]['creado']));
revisar(5, '3 especies y el establecimiento con sus 3 potreros', count($leer('especies')) === 3
    && count($leer('establecimientos')[0]['potreros']) === 3);
$animales = $leer('animales');
$ids = array_column($animales, '_id');
revisar(6, '29 animales: los 7 de ejemplo, los 21 de consanguinidad y catálogo (ANI-0513 a ANI-0533) y la cría del parto de ejemplo, ya vendida (ANI-0534)',
    count($animales) === 29 && in_array('ANI-0512', $ids, true) && in_array('ANI-0021', $ids, true)
    && in_array('ANI-0513', $ids, true) && max($ids) === 'ANI-0534'
    && count(array_filter($animales, fn($a) => $a['activo'])) === 28);
$capitan = array_values(array_filter($animales, fn($a) => $a['_id'] === 'ANI-0512'))[0];
revisar(7, 'El ADN de Capitán trae el progenitor (Diccionario 3.3) y el padre quedó verificado por el ADN, no a mano (RN-15, D-12)',
    ($capitan['adn'][0]['progenitor'] ?? null) === 'padre' && $capitan['padre'] === ['id' => 'ANI-0103', 'certeza' => 'adn']);
$documentos = $leer('documentos');
$auditoria = $leer('auditoria');
revisar(8, 'Documentos publicados y la auditoría arranca con esas publicaciones (via script) y las cargas de ejemplo (via sistema)',
    count($documentos) >= 7
    && count(array_filter($auditoria, fn($r) => $r['accion'] === 'publicacion' && $r['via'] === 'script')) === count($documentos)
    && count(array_filter($auditoria, fn($r) => $r['via'] === 'sistema')) > 0);
// M-10: datos de ejemplo en todas las colecciones de los módulos, para que ninguna pantalla quede vacía
$vacias = array_filter(['proveedores', 'clientes', 'instalaciones', 'tanques', 'movimientos', 'alimentacion', 'servicios',
    'planes_cruzamiento', 'proyectos_clonacion', 'ventas', 'finanzas', 'personal', 'tareas'], fn($c) => $leer($c) === []);
$servicios = $leer('servicios');
$tanques = $leer('tanques');
revisar(9, 'M-10: ninguna colección de los módulos queda vacía' . (count($vacias) ? ': ' . implode(', ', $vacias) : '')
    . '; hay servicios con preñez y con parto, pajuelas en el banco, consultas, asistencia, pesadas y sanidad',
    count($vacias) === 0 && count(array_filter($servicios, fn($x) => $x['prenez'] !== null)) >= 2
    && count(array_filter($servicios, fn($x) => $x['parto'] !== null)) === 1
    && count(array_filter(array_merge(...array_column($tanques, 'items')), fn($i) => $i['tipo'] === 'pajuela')) >= 3
    && count($leer('clientes')[0]['consultas']) >= 1 && count($leer('personal')[0]['asistencia']) === 5
    && count(array_filter($animales, fn($a) => count($a['pesadas'] ?? []) > 0)) >= 4
    && count(array_filter($animales, fn($a) => count($a['sanidad'] ?? []) > 0)) >= 4);

terminar();
