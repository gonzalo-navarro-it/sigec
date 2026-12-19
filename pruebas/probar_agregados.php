<?php
// Pruebas de lo agregado el 14/11: aviso de duplicados (RF-10), potreros (RF-64) y edición de
// padre y madre con control de ciclos (RF-18, RN-02, RN-03; CP-14).
// Se corre con Apache encendido: C:\xampp\php\php.exe pruebas\probar_agregados.php
// Lo que guarda va a pruebas/datos_prueba/; por Apache solo se prueban permisos y rechazos.

require __DIR__ . '/ayudantes.php';
$carpeta = carpeta_de_prueba('agregados');
require __DIR__ . '/../public_html/api/datos/animales.php';
require __DIR__ . '/../public_html/api/datos/acciones.php';
foreach (['animales', 'especies', 'establecimientos'] as $c) {
    copy(__DIR__ . "/../sigec_datos/colecciones/$c.json", $carpeta . "$c.json");
}
$hoy = date('Y-m-d');
$falla = fn($r, $t) => !$r['ok'] && strpos(implode(' | ', $r['errores']), $t) !== false;

// --- RF-10: posibles duplicados ---
$datos = ['nombre' => 'capitán 512', 'especie_id' => 'ESP-01', 'raza_id' => 'RAZ-01', 'color' => 'colorado', 'sexo' => 'macho',
          'categoria' => 'toro', 'nacimiento' => ['fecha' => '2024-08-14', 'exacta' => true], 'origen' => 'ia',
          'ubicacion' => ['establecimiento_id' => 'EST-01', 'potrero_id' => 'POT-05'],
          'identificaciones' => ['caravana_visual' => '9512', 'rfid' => '032000009512'], 'padre' => [], 'madre' => []];
$aviso = dar_de_alta_animal($datos, 'USR-0011', $hoy);
$confirmado = dar_de_alta_animal($datos, 'USR-0011', $hoy, true);
revisar(1, 'Otro "capitán 512" nacido el mismo día: avisa el posible duplicado y no guarda; si se confirma que es otro animal, lo guarda (RF-10)',
    !$aviso['ok'] && $aviso['duplicados'] === ['Capitán 512 (ANI-0512), nacido el 2024-08-14'] && $confirmado['ok']);
$otro = dar_de_alta_animal(['nombre' => 'Capitán 513', 'identificaciones' => ['caravana_visual' => '9513', 'rfid' => '032000009513']] + $datos, 'USR-0011', $hoy);
revisar(2, 'Otro nombre con la misma fecha: no es duplicado y se guarda sin preguntar', $otro['ok']);

// --- RF-64: potreros ---
$version = fn() => buscar_por_id(leer_coleccion('establecimientos'), 'EST-01')['version'];
$nuevo = accion_potrero('EST-01', $version(), ['nombre' => 'Potrero 6', 'superficie_ha' => 18.5, 'pastura' => 'sorgo', 'capacidad_cabezas' => 25], 'USR-0013');
$cambio = accion_potrero('EST-01', $version(), ['potrero_id' => 'POT-03', 'nombre' => 'Potrero 3', 'superficie_ha' => 44, 'pastura' => 'alfalfa', 'capacidad_cabezas' => 62], 'USR-0013');
$potreros = array_column(buscar_por_id(leer_coleccion('establecimientos'), 'EST-01')['potreros'], null, 'id');
revisar(3, 'Un potrero nuevo recibe POT-06 (el siguiente al más alto); cambiar el POT-03 actualiza su superficie y capacidad (RF-64)',
    $nuevo['ok'] && isset($potreros['POT-06']) && $potreros['POT-06']['superficie_ha'] == 18.5
    && $cambio['ok'] && $potreros['POT-03']['superficie_ha'] == 44 && $potreros['POT-03']['capacidad_cabezas'] === 62 && count($potreros) === 4);
revisar(4, 'Rechaza superficie 0, un potrero de otro campo y una versión vieja (RNF-32)',
    $falla(accion_potrero('EST-01', $version(), ['nombre' => 'X', 'superficie_ha' => 0], 'USR-0013'), 'superficie')
    && $falla(accion_potrero('EST-01', $version(), ['potrero_id' => 'POT-99', 'nombre' => 'X', 'superficie_ha' => 3], 'USR-0013'), 'POT-99')
    && $falla(accion_potrero('EST-01', 1, ['nombre' => 'X', 'superficie_ha' => 3], 'USR-0013'), 'cambió'));

// --- CP-14: padre y madre con control de ciclos ---
$v = fn($id) => buscar_por_id(leer_coleccion('animales'), $id)['version'];
$ciclo = accion_vinculos('ANI-0103', $v('ANI-0103'), ['padre' => ['id' => 'ANI-0512', 'certeza' => 'declarado'], 'madre' => []], 'USR-0011');
revisar(5, 'Poner a Capitán 512 (su hijo) como padre de Don Ramón 103: rechaza porque formaría un ciclo (CP-14, RN-03)',
    $falla($ciclo, 'RN-03'));
revisar(6, 'Rechaza una hembra como padre, al propio animal y un padre nacido después (RN-02, RN-03)',
    $falla(accion_vinculos('ANI-0512', $v('ANI-0512'), ['padre' => ['id' => 'ANI-0287', 'certeza' => 'declarado'], 'madre' => ['id' => 'ANI-0287', 'certeza' => 'declarado']], 'USR-0011'), 'macho')
    && $falla(accion_vinculos('ANI-0512', $v('ANI-0512'), ['padre' => ['id' => 'ANI-0512', 'certeza' => 'declarado']], 'USR-0011'), 'propio')
    && $falla(accion_vinculos('ANI-0021', $v('ANI-0021'), ['padre' => ['id' => 'ANI-0512', 'certeza' => 'declarado']], 'USR-0011'), 'nacido antes'));
$a_mano = accion_vinculos('ANI-0526', $v('ANI-0526'), ['padre' => ['id' => 'ANI-0103', 'certeza' => 'adn'], 'madre' => ['id' => '']], 'USR-0011');
$conserva = accion_vinculos('ANI-0512', $v('ANI-0512'), ['padre' => ['id' => 'ANI-0103', 'certeza' => 'adn'],
    'madre' => ['id' => 'ANI-0287', 'certeza' => 'declarado']], 'USR-0011');
$valido = accion_vinculos('ANI-0526', $v('ANI-0526'), ['padre' => ['id' => 'ANI-0103', 'certeza' => 'declarado'], 'madre' => ['id' => '']], 'USR-0011');
$vaquillona = buscar_por_id(leer_coleccion('animales'), 'ANI-0526');
revisar(7, 'Un vínculo válido se guarda (padre Don Ramón 103 declarado) y una madre vacía queda desconocida (RN-24); "adn" a mano se rechaza y el ADN que ya tenía Capitán se conserva (D-12, RN-15)',
    $falla($a_mano, 'RN-15') && $conserva['ok']
    && $valido['ok'] && $vaquillona['padre'] === ['id' => 'ANI-0103', 'certeza' => 'declarado'] && $vaquillona['madre'] === ['id' => null, 'certeza' => 'desconocido']);
revisar(8, 'A un clon no se le cargan padres propios (RN-07)',
    $falla(accion_vinculos('ANI-0529', $v('ANI-0529'), ['padre' => ['id' => 'ANI-0021', 'certeza' => 'declarado']], 'USR-0011'), 'RN-07'));

// --- Por Apache: permisos ---
const BASE = 'http://localhost/genetica_soft/public_html/';
function http($quien, $ruta, $json) {
    $cookies = sys_get_temp_dir() . "/sigec_agr_$quien.txt";
    $c = curl_init(BASE . $ruta);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => $cookies, CURLOPT_COOKIEJAR => $cookies,
                           CURLOPT_POSTFIELDS => json_encode($json), CURLOPT_HTTPHEADER => ['Content-Type: application/json']]);
    $texto = (string) curl_exec($c);
    $codigo = curl_getinfo($c, CURLINFO_HTTP_CODE);
    curl_close($c);
    return ['codigo' => $codigo, 'json' => json_decode($texto, true)];
}
function entrar($u) {
    $cookies = sys_get_temp_dir() . "/sigec_agr_$u.txt";
    @unlink($cookies);
    $c = curl_init(BASE . 'api/login.php');
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $cookies, CURLOPT_COOKIEFILE => $cookies,
                           CURLOPT_POSTFIELDS => ['usuario' => $u, 'clave' => 'CabanaDemo26']]);
    curl_exec($c);
    curl_close($c);
}
foreach (['agronomo', 'operario', 'genetista', 'veterinario'] as $u) {
    entrar($u);
}
$reales = array_map(fn($c) => __DIR__ . "/../sigec_datos/colecciones/$c.json", ['animales', 'establecimientos']);
$huellas = array_map('md5_file', $reales);

$pot_viejo = ['a' => 'potrero', 'id' => 'EST-01', 'version' => 999, 'nombre' => 'X', 'superficie_ha' => 3];
$a = http('agronomo', 'api/acciones.php', $pot_viejo);
$o = http('operario', 'api/acciones.php', $pot_viejo);
revisar(9, 'Potreros por la API: el agrónomo puede (con una versión vieja recibe 409, sin cambios); el operario no (403)',
    $a['codigo'] === 409 && $o['codigo'] === 403);

$vin = ['accion' => 'vinculos', 'id' => 'ANI-0103', 'version' => 1, 'padre' => ['id' => 'ANI-0512', 'certeza' => 'declarado']];
$g = http('genetista', 'api/ficha.php', $vin);
$vet = http('veterinario', 'api/ficha.php', $vin);
revisar(10, 'Padre y madre por la API: el genetista recibe el rechazo del ciclo (422); el veterinario no puede (403)',
    $g['codigo'] === 422 && strpos(implode(' ', $g['json']['errores']), 'RN-03') !== false && $vet['codigo'] === 403);

$dup = http('genetista', 'api/animales.php', $datos);
revisar(11, 'El alta de un posible duplicado por la API responde 409 con la lista y no guarda (RF-10)',
    $dup['codigo'] === 409 && count($dup['json']['duplicados']) === 1);

revisar(12, 'No cambió ningún animal ni establecimiento real', array_map('md5_file', $reales) === $huellas);

foreach (['agronomo', 'operario', 'genetista', 'veterinario'] as $u) {
    http($u, 'api/logout.php', []);
    @unlink(sys_get_temp_dir() . "/sigec_agr_$u.txt");
}
terminar();
