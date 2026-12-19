<?php
// Pruebas de la P15 · Exportar a planilla (CU-19; RF-86, RF-96, RNF-26, RNF-27, RN-19).
// Se corre con Apache encendido: C:\xampp\php\php.exe pruebas\probar_exportar.php
// Las reglas se prueban con una copia de los animales; por Apache solo se descargan archivos
// (cada descarga deja una "exportacion" en la auditoría, como pide el Diccionario §9.2).

require __DIR__ . '/ayudantes.php';
$carpeta = carpeta_de_prueba('exportar');
require __DIR__ . '/../public_html/api/exportar_reglas.php';
foreach (['animales', 'especies'] as $c) {
    copy(__DIR__ . "/../sigec_datos/colecciones/$c.json", $carpeta . "$c.json");
}
$animales = leer_coleccion('animales');
$especies = leer_coleccion('especies');

// 1. Fórmulas neutralizadas (RNF-27)
revisar(1, 'Textos que empiezan con = + - @ se neutralizan; un número negativo y un texto común quedan igual',
    celda_csv('=1+1') === "'=1+1" && celda_csv('+54 9') === "'+54 9" && celda_csv('-x') === "'-x" && celda_csv('@sum') === "'@sum"
    && celda_csv(-0.5) === '-0,5' && celda_csv('Capitán 512') === 'Capitán 512');

// 2. Formato (RNF-26)
revisar(2, 'Fechas dd/mm/aaaa, fecha y hora, decimales con coma, lógicos SI/NO y vacíos',
    celda_csv('2026-06-01') === '01/06/2026' && celda_csv('2026-11-04T09:30') === '04/11/2026 09:30'
    && celda_csv(0.62) === '0,62' && celda_csv(true) === 'SI' && celda_csv(false) === 'NO' && celda_csv(null) === '');

$csv = a_csv(['A', 'B'], [['tiene; punto y coma', 'dice "hola"']]);
revisar(3, 'CSV en UTF-8 con BOM, separado por punto y coma, con comillas cuando el texto las necesita',
    str_starts_with($csv, "\xEF\xBB\xBFA;B\r\n") && strpos($csv, '"tiene; punto y coma";"dice ""hola"""') !== false);

// 4. La hoja DEP de Capitán, igual que el ejemplo del Diccionario §9.1 (CP-48)
[$enc, $filas] = hoja_animales('DEP', $animales, $especies, 'completa');
$dep = a_csv($enc, array_values(array_filter($filas, fn($f) => $f[0] === 'ANI-0512')));
revisar(4, 'La hoja DEP de Capitán 512 sale igual que el ejemplo del Diccionario: "ANI-0512;peso_nacer;0,8;0,62;01/06/2026;Asociacion;SI"',
    strpos($dep, "ID animal;Caracteristica;DEP;Precision;Fecha;Fuente;Publico\r\nANI-0512;peso_nacer;0,8;0,62;01/06/2026;Asociacion;SI\r\n") !== false);

// 5. Hojas por permiso (RN-19)
[$enc_publica] = hoja_animales('Animales', $animales, $especies, 'publica');
[$enc_completa, $filas_completa] = hoja_animales('Animales', $animales, $especies, 'completa');
revisar(5, 'Sin genética completa no hay hojas ADN ni DEP ni columnas de padres; con ella sí, una fila por animal con su id',
    hojas_animales('publica') === ['Animales', 'Identificaciones', 'Pesadas', 'Sanidad'] && hoja_animales('ADN', $animales, $especies, 'publica') === null
    && !in_array('ID padre', $enc_publica, true) && in_array('ID padre', $enc_completa, true)
    && count($filas_completa) === count($animales) && in_array('ADN', hojas_animales('completa'), true));

// 6. Aplanar cualquier colección (RF-96)
$hojas = hojas_genericas([['_id' => 'CLI-0001', 'nombre' => 'Uno', 'contacto' => ['email' => 'a@b.c', 'telefono' => '1'],
    'consultas' => [['fecha' => '2026-11-13', 'mensaje' => 'Hola', 'codigo_hash' => 'secreto']], '_padre' => 'x']]);
revisar(6, 'Una colección se aplana: contacto.email como columna, las consultas en su hoja con el ID, sin hashes ni auxiliares',
    in_array('contacto.email', $hojas['principal'][0], true) && isset($hojas['consultas'])
    && $hojas['consultas'][0] === ['ID', 'fecha', 'mensaje'] && $hojas['consultas'][1][0][0] === 'CLI-0001'
    && !in_array('_padre', $hojas['principal'][0], true));

// 7. Un nombre peligroso se exporta neutralizado (CP-50)
$peligroso = $animales[0];
$peligroso['nombre'] = '=1+1';
[$e7, $f7] = hoja_animales('Animales', [$peligroso], $especies, 'completa');
revisar(7, 'Un animal llamado "=1+1" se exporta como texto (\'=1+1) y Excel no lo calcula (CP-50)',
    strpos(a_csv($e7, $f7), ";'=1+1;") !== false);

// --- Por Apache ---
const BASE = 'http://localhost/genetica_soft/public_html/';
function http($quien, $ruta) {
    $cookies = sys_get_temp_dir() . "/sigec_exp_$quien.txt";
    $c = curl_init(BASE . $ruta);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => $cookies, CURLOPT_COOKIEJAR => $cookies]);
    $texto = (string) curl_exec($c);
    $codigo = curl_getinfo($c, CURLINFO_HTTP_CODE);
    $tipo = (string) curl_getinfo($c, CURLINFO_CONTENT_TYPE);
    curl_close($c);
    return ['codigo' => $codigo, 'texto' => $texto, 'json' => json_decode($texto, true), 'tipo' => $tipo];
}
function entrar($u) {
    $cookies = sys_get_temp_dir() . "/sigec_exp_$u.txt";
    @unlink($cookies);
    $c = curl_init(BASE . 'api/login.php');
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $cookies, CURLOPT_COOKIEFILE => $cookies,
                           CURLOPT_POSTFIELDS => ['usuario' => $u, 'clave' => 'CabanaDemo26']]);
    curl_exec($c);
    curl_close($c);
}
$quienes = ['genetista', 'finanzas', 'comercial', 'operario', 'veterinario'];
foreach ($quienes as $u) {
    entrar($u);
}
$real = __DIR__ . '/../sigec_datos/colecciones/animales.json';
$huella = md5_file($real);
$auditoria_antes = count(json_decode(file_get_contents(__DIR__ . '/../sigec_datos/colecciones/auditoria.json'), true));

$hojas_g = http('genetista', 'api/exportar.php?c=animales');
$dep_g = http('genetista', 'api/exportar.php?c=animales&hoja=DEP');
$ani_g = http('genetista', 'api/exportar.php?c=animales&hoja=Animales');
revisar(8, 'Genetista: baja las 6 hojas; la de DEP es un .csv UTF-8 con la fila de Capitán; la de Animales trae "Capitán 512" con su tilde (CP-46, CP-48)',
    count($hojas_g['json']['hojas']) === 6 && $dep_g['codigo'] === 200 && str_starts_with($dep_g['tipo'], 'text/csv')
    && str_starts_with($dep_g['texto'], "\xEF\xBB\xBF") && strpos($dep_g['texto'], 'ANI-0512;peso_nacer;0,8;0,62;01/06/2026;Asociacion;SI') !== false
    && strpos($ani_g['texto'], 'Capitán 512') !== false);

$f_hojas = http('finanzas', 'api/exportar.php?c=animales');
$f_dep = http('finanzas', 'api/exportar.php?c=animales&hoja=DEP');
revisar(9, 'Finanzas pide animales y la hoja de DEP escribiendo la dirección: acceso denegado, sin datos (CP-47, CP-49, RN-19)',
    $f_hojas['codigo'] === 403 && $f_dep['codigo'] === 403 && strpos($f_dep['texto'], 'ANI-') === false);

$c_hojas = http('comercial', 'api/exportar.php?c=animales');
$c_dep = http('comercial', 'api/exportar.php?c=animales&hoja=DEP');
$c_ani = http('comercial', 'api/exportar.php?c=animales&hoja=Animales');
revisar(10, 'Comercial: solo 4 hojas, sin DEP (403), y la de Animales trae solo los que están en venta, sin columnas de padres',
    $c_hojas['json']['hojas'] === ['Animales', 'Identificaciones', 'Pesadas', 'Sanidad'] && $c_dep['codigo'] === 403
    && strpos($c_ani['texto'], 'ID padre') === false && strpos($c_ani['texto'], 'Don Ramón 103') === false && strpos($c_ani['texto'], 'Capitán 512') !== false);

$v_san = http('veterinario', 'api/exportar.php?r=sanidad');
$f_fin = http('finanzas', 'api/exportar.php?r=finanzas');
$o_fin = http('operario', 'api/exportar.php?r=finanzas');
revisar(11, '"Descargar CSV" de un listado: el veterinario baja sanidad y finanzas baja sus movimientos; el operario no baja finanzas (403) (RF-86)',
    $v_san['codigo'] === 200 && str_starts_with($v_san['tipo'], 'text/csv') && $f_fin['codigo'] === 200 && $o_fin['codigo'] === 403);

$auditoria = json_decode(file_get_contents(__DIR__ . '/../sigec_datos/colecciones/auditoria.json'), true);
$exportaciones = array_filter(array_slice($auditoria, $auditoria_antes), fn($r) => $r['accion'] === 'exportacion');
revisar(12, 'Cada descarga quedó en la auditoría como "exportacion" (' . count($exportaciones) . ' descargas)', count($exportaciones) === 5);   // genetista 2, comercial 1, veterinario 1, finanzas 1

$pagina = http('comercial', 'exportar.php');
revisar(13, 'La página P15 abre y le avisa al comercial que no exporta genética', $pagina['codigo'] === 200 && strpos($pagina['texto'], 'no exporta las hojas de genética') !== false && strpos($pagina['texto'], 'RN-19') === false);   // M-1: sin códigos en pantalla

revisar(14, 'No cambió ningún animal real', md5_file($real) === $huella);

// 15 y 16. M-8: la misma exportación en .xlsx (RF-96), armada sin la extensión zip
$xlsx = a_xlsx(['Id', 'Nombre', 'DEP'], [['ANI-0512', 'Capitán «ñ»', -0.5], ['ANI-0530', '=SUMA(A1)', null]], 'Prueba');
$fin = strrpos($xlsx, "PK\x05\x06");
$partes = $fin === false ? 0 : unpack('v', substr($xlsx, $fin + 10, 2))[1];
revisar(15, 'a_xlsx() arma un ZIP con las 6 partes de una planilla; el número va como número y "=SUMA" como texto, nunca como fórmula',
    substr($xlsx, 0, 4) === "PK\x03\x04" && $partes === 6 && strpos($xlsx, '<v>-0.5</v>') !== false
    && strpos($xlsx, '<t xml:space="preserve">=SUMA(A1)</t>') !== false && strpos($xlsx, '<f>') === false
    && strpos($xlsx, 'Capitán «ñ»') !== false);
$x = http('genetista', 'api/exportar.php?c=animales&hoja=DEP&formato=xlsx');
$xf = http('finanzas', 'api/exportar.php?c=animales&hoja=Principal&formato=xlsx');
revisar(16, 'Por la API, el genetista baja la hoja DEP en .xlsx; finanzas sigue sin poder (403) aunque pida .xlsx (RN-19)',
    $x['codigo'] === 200 && strpos($x['tipo'], 'spreadsheetml') !== false && substr($x['texto'], 0, 2) === 'PK' && $xf['codigo'] === 403);

foreach ($quienes as $u) {
    http($u, 'api/logout.php');
    @unlink(sys_get_temp_dir() . "/sigec_exp_$u.txt");
}
terminar();
