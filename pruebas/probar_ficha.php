<?php
// Pruebas de la P04 · Ficha ADN y DEP (CU-04, RF-16, RF-23 a RF-25, RN-15, RN-19, RNF-32).
// Se corre con Apache encendido: C:\xampp\php\php.exe pruebas\probar_ficha.php
// Las reglas y los guardados se prueban en pruebas/datos_prueba/ con copias de los datos reales.
// A través de Apache solo se LEE la ficha o se prueban rechazos: no cambia ningún animal real.
// (Abrir la ficha completa deja una "consulta" en auditoria.json: es lo que pide RNF-10.)

require __DIR__ . '/ayudantes.php';
$carpeta = carpeta_de_prueba('ficha');
require __DIR__ . '/../public_html/api/datos/animales.php';
require __DIR__ . '/../public_html/api/genetica_reglas.php';

foreach (['especies', 'establecimientos', 'animales'] as $coleccion) {
    copy(__DIR__ . "/../sigec_datos/colecciones/$coleccion.json", $carpeta . "$coleccion.json");
}
$animales = leer_coleccion('animales');
$capitan  = buscar_por_id($animales, 'ANI-0512');
$hoy = '2026-11-13';
function ficha($letra, $animal = null) {
    global $animales, $capitan;
    return armar_ficha($animal ?? $capitan, $animales, leer_coleccion('especies'), leer_coleccion('establecimientos'), $letra, false);
}
function falla_con($r, $texto) {
    return count($r['errores']) > 0 && strpos(implode(' | ', $r['errores']), $texto) !== false;
}

// --- Qué ve cada rol (RF-16, RN-19) ---
revisar(1, 'Nivel según la letra de genealogía: T/E/L/A/N completa, P/C pública, "-" ninguna',
    nivel_genetica('T') === 'completa' && nivel_genetica('N') === 'completa' && nivel_genetica('P') === 'publica'
    && nivel_genetica('C') === 'publica' && nivel_genetica('-') === 'ninguna');

$f = ficha('T');
revisar(2, 'Ficha completa de Capitán: padre Don Ramón 103 (ADN), filiación verificada, 6 DEP y su ADN',
    $f['padre']['nombre'] === 'Don Ramón 103' && $f['padre']['certeza'] === 'adn' && $f['estado_filiacion'] === 'verificada'
    && count($f['dep_actuales']) === 6 && count($f['adn']) === 1 && $f['raza'] === 'Angus' && $f['ubicacion']['potrero'] === 'Potrero 5');

$capitan_con_privada = $capitan;
$capitan_con_privada['dep'][0]['publico'] = false;
$f = ficha('P', $capitan_con_privada);
revisar(3, 'Ficha pública (comercial): sin ADN, sin historial ni registro, y solo las DEP que se publican',
    !isset($f['adn']) && !isset($f['dep_historial']) && !isset($f['registro']) && count($f['dep_actuales']) === 5);

$f = ficha('-');
revisar(4, 'Rol sin genealogía: ve los datos del animal pero no padres, ADN ni DEP (RN-19)',
    $f['nivel_genetica'] === 'ninguna' && !isset($f['padre']) && !isset($f['dep_actuales']) && $f['nombre'] === 'Capitán 512');

// --- ADN (RF-24, RN-15) ---
$adn = ['tipo' => 'filiacion', 'progenitor' => 'madre', 'resultado' => 'verificada', 'muestra' => 'ADN-0600',
        'laboratorio' => 'Laboratorio de ejemplo', 'fecha' => '2026-11-01'];
$r = aplicar_adn($capitan, $adn, $hoy);
revisar(5, 'ADN de filiación verificada de la madre: la madre pasa a "adn" y la muestra se suma con su progenitor',
    $r['errores'] === [] && $r['animal']['madre']['certeza'] === 'adn' && count($r['animal']['adn']) === 2
    && $r['animal']['adn'][1]['progenitor'] === 'madre' && $r['animal']['padre']['certeza'] === 'adn');

$r = aplicar_adn($capitan, ['progenitor' => 'padre', 'resultado' => 'excluida'] + $adn, $hoy);
revisar(6, 'ADN que excluye al padre: lo desvincula (desconocido) y avisa al genetista (RN-15)',
    $r['animal']['padre'] === ['id' => null, 'certeza' => 'desconocido'] && strpos($r['avisos'][0], 'excluyó al padre') !== false
    && estado_filiacion($r['animal']) === 'excluida');

$sin_madre = $capitan;
$sin_madre['madre'] = ['id' => null, 'certeza' => 'desconocido'];
revisar(7, 'Rechaza: verificar una madre que no está cargada, identidad de clon en un animal que no es clon, '
         . 'resultado de otro tipo y fecha futura',
    falla_con(aplicar_adn($sin_madre, $adn, $hoy), 'No hay madre cargada')
    && falla_con(aplicar_adn($capitan, ['tipo' => 'identidad_clon', 'resultado' => 'confirmada'] + $adn, $hoy), 'solo se registra en un clon')
    && falla_con(aplicar_adn($capitan, ['resultado' => 'confirmada'] + $adn, $hoy), 'verificada o excluida')
    && falla_con(aplicar_adn($capitan, ['fecha' => '2027-01-01'] + $adn, $hoy), 'no puede ser futura'));

// --- DEP (RF-23) ---
$r = aplicar_dep($capitan, ['fecha' => '2026-11-10', 'fuente' => 'Asociacion',
    'valores' => [['caracteristica' => 'peso_nacer', 'valor' => 0.5, 'precision' => 0.7]]], $hoy);
$actual = array_values(array_filter(dep_actuales($r['animal']['dep']), fn($d) => $d['caracteristica'] === 'peso_nacer'))[0];
revisar(8, 'Evaluación nueva de DEP: se suma (7 en el historial), la anterior queda y la actual pasa a ser la nueva',
    count($r['animal']['dep']) === 7 && $r['animal']['dep'][0]['valor'] === 0.8 && $actual['valor'] === 0.5
    && $r['animal']['dep'][6]['publico'] === false);

revisar(9, 'DEP con precisión 1,5 o sin valor: rechaza y dice qué fila falla',
    falla_con(aplicar_dep($capitan, ['fecha' => '2026-11-10', 'fuente' => 'A', 'valores' => [['caracteristica' => 'peso_final', 'valor' => 3, 'precision' => 1.5]]], $hoy), 'Fila 1')
    && falla_con(aplicar_dep($capitan, ['fecha' => '2026-11-10', 'fuente' => 'A', 'valores' => [['caracteristica' => 'peso_final', 'valor' => 'x', 'precision' => 0.5]]], $hoy), 'no es un número'));

$r = aplicar_publicar_dep($capitan, ['indice' => 0, 'publico' => false]);
revisar(10, 'Marcar una DEP como no pública: el catálogo deja de verla',
    $r['animal']['dep'][0]['publico'] === false && count(dep_actuales($r['animal']['dep'], true)) === 5);

// --- Registro (RF-25) ---
$r = aplicar_registro($capitan, ['asociacion' => 'HBA', 'numero' => '123456', 'estado' => 'inscripto', 'acepta_clones' => false]);
$clon = ['origen' => 'clon'] + $capitan;
$r2 = aplicar_registro($clon, ['asociacion' => 'HBA', 'numero' => '9', 'estado' => 'en trámite', 'acepta_clones' => false]);
revisar(11, 'Registro HBA guardado; en un clon con un registro que no acepta clones, avisa',
    $r['animal']['registro']['numero'] === '123456' && $r['animal']['registro']['acepta_clones'] === false
    && count($r2['avisos']) === 1 && falla_con(aplicar_registro($capitan, ['asociacion' => 'HBA']), 'Completá'));

// --- Guardar con versión (RNF-32) y auditoría (RNF-10) ---
$cambio = fn($animal) => aplicar_registro($animal, ['asociacion' => 'HBA', 'numero' => '1', 'estado' => 'inscripto']);
$v0 = buscar_por_id(leer_coleccion('animales'), 'ANI-0512')['version'];   // con los datos de ejemplo (M-10) Capitán ya tiene cambios
$primero = cambiar_animal('ANI-0512', $v0, 'USR-0011', $cambio);
$segundo = cambiar_animal('ANI-0512', $v0, 'USR-0011', $cambio);
$auditoria = leer_coleccion('auditoria');
$registro = end($auditoria);
revisar(12, 'Dos pestañas con la misma versión: la primera guarda (versión siguiente), la segunda recibe aviso y no pisa; '
          . 'el cambio queda en la auditoría con antes y después',
    $primero['ok'] && $primero['documento']['version'] === $v0 + 1 && !$segundo['ok']
    && strpos($segundo['errores'][0], 'Otro usuario') === 0
    && $registro['accion'] === 'cambio' && $registro['antes'] === ['registro' => null] && $registro['despues']['registro']['numero'] === '1');

// --- A través de Apache ---
const BASE = 'http://localhost/genetica_soft/public_html/';
function http($quien, $ruta, $json = null) {
    $cookies = sys_get_temp_dir() . "/sigec_ficha_$quien.txt";
    $c = curl_init(BASE . $ruta);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => $cookies, CURLOPT_COOKIEJAR => $cookies]);
    if ($json !== null) {
        curl_setopt_array($c, [CURLOPT_POSTFIELDS => json_encode($json), CURLOPT_HTTPHEADER => ['Content-Type: application/json']]);
    }
    $texto = (string) curl_exec($c);
    $codigo = curl_getinfo($c, CURLINFO_HTTP_CODE);
    curl_close($c);
    return ['codigo' => $codigo, 'json' => json_decode($texto, true), 'texto' => $texto];
}
function entrar($usuario) {
    @unlink(sys_get_temp_dir() . "/sigec_ficha_$usuario.txt");
    $c = curl_init(BASE . 'api/login.php');
    $cookies = sys_get_temp_dir() . "/sigec_ficha_$usuario.txt";
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $cookies, CURLOPT_COOKIEFILE => $cookies,
                           CURLOPT_POSTFIELDS => ['usuario' => $usuario, 'clave' => 'CabanaDemo26']]);
    curl_exec($c);
    curl_close($c);
}
$real = __DIR__ . '/../sigec_datos/colecciones/animales.json';
$huella = md5_file($real);
foreach (['genetista', 'comercial', 'agronomo', 'finanzas', 'veterinario', 'auditor'] as $u) {
    entrar($u);
}

$g = http('genetista', 'api/ficha.php?id=ANI-0512');
$pagina = http('genetista', 'ficha_animal.php?id=ANI-0512');
revisar(13, 'Genetista por la API: ficha completa de Capitán con permiso de edición, y la página abre',
    $g['codigo'] === 200 && $g['json']['ficha']['nivel_genetica'] === 'completa' && $g['json']['ficha']['puede_editar'] === true
    && $pagina['codigo'] === 200 && strpos($pagina['texto'], 'ficha_animal.js') !== false);

$c = http('comercial', 'api/ficha.php?id=ANI-0512');
$a = http('agronomo', 'api/ficha.php?id=ANI-0512');
$fz = http('finanzas', 'api/ficha.php?id=ANI-0512');
revisar(14, 'Comercial ve la ficha pública sin ADN; el agrónomo, sin genética; finanzas no entra (403)',
    $c['codigo'] === 200 && $c['json']['ficha']['nivel_genetica'] === 'publica' && !isset($c['json']['ficha']['adn'])
    && $a['json']['ficha']['nivel_genetica'] === 'ninguna' && !isset($a['json']['ficha']['dep_actuales'])
    && $fz['codigo'] === 403 && !isset($fz['json']['ficha']));

$cambio_registro = ['accion' => 'registro', 'id' => 'ANI-0512', 'version' => 1, 'asociacion' => 'HBA', 'numero' => '1', 'estado' => 'x'];
$v = http('veterinario', 'api/ficha.php', $cambio_registro);
$au = http('auditor', 'api/ficha.php', $cambio_registro);
revisar(15, 'Veterinario y administrador general no pueden cargar datos genéticos por la API (403)',
    $v['codigo'] === 403 && $au['codigo'] === 403);

$viejo = http('genetista', 'api/ficha.php', ['version' => 999] + $cambio_registro);
$version_real = buscar_por_id(json_decode(file_get_contents($real), true), 'ANI-0512')['version'];
$malo  = http('genetista', 'api/ficha.php', ['accion' => 'dep', 'id' => 'ANI-0512', 'version' => $version_real, 'fecha' => '2026-11-10',
                                             'fuente' => 'A', 'valores' => [['caracteristica' => 'peso_final', 'valor' => 1, 'precision' => 5]]]);
revisar(16, 'Genetista con una versión vieja recibe 409 (otro cambió el animal); con una precisión 5 recibe 422',
    $viejo['codigo'] === 409 && $malo['codigo'] === 422);

revisar(17, 'Ningún animal real cambió', md5_file($real) === $huella);

foreach (['genetista', 'comercial', 'agronomo', 'finanzas', 'veterinario', 'auditor'] as $u) {
    http($u, 'api/logout.php');
    @unlink(sys_get_temp_dir() . "/sigec_ficha_$u.txt");
}
terminar();
