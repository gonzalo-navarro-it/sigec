<?php
// Pruebas del lado cliente: P12 catálogo, P13 ficha pública, P14 mi consulta y las consultas
// que recibe Ventas (CU-17, RF-72, RF-73, RN-31).
// Se corre con Apache encendido: C:\xampp\php\php.exe pruebas\probar_catalogo.php
// Las consultas se guardan solo en pruebas/datos_prueba/; por Apache solo se lee y se prueban rechazos.

require __DIR__ . '/ayudantes.php';
$carpeta = carpeta_de_prueba('catalogo');
require __DIR__ . '/../public_html/api/datos/clientes.php';
foreach (['animales', 'especies'] as $c) {
    copy(__DIR__ . "/../sigec_datos/colecciones/$c.json", $carpeta . "$c.json");
}
$animales = leer_coleccion('animales');
$especies = leer_coleccion('especies');
$hoy = '2026-11-13';

// ¿Aparece alguna de estas claves en cualquier nivel del dato?
function tiene_clave($dato, $claves) {
    if (!is_array($dato)) {
        return false;
    }
    foreach ($dato as $clave => $valor) {
        if (in_array($clave, $claves, true) || tiene_clave($valor, $claves)) {
            return true;
        }
    }
    return false;
}
const INTERNAS = ['identificaciones', 'ubicacion', 'adn', 'registro', 'pesadas', 'sanidad', 'donante_id', 'creado',
                  'version', 'consanguinidad', 'defectos', 'codigo_hash', 'muestra', 'laboratorio'];

// 1. Filtros (CP-41)
$toros_colorados = array_column(filtrar_catalogo($animales, 'toro', 'colorado'), 'nombre');
revisar(1, 'Filtro Toros + Colorado: solo toros colorados en venta (' . implode(', ', $toros_colorados) . ')',
    $toros_colorados === ['Capitán 512', 'Brasero 701']
    && count(filtrar_catalogo($animales, '', '')) === 5 && count(filtrar_catalogo($animales, 'vaquillona', 'negro')) === 1);

// 2. Tarjeta y ficha pública sin datos internos (CU-17, regla)
$capitan = buscar_por_id($animales, 'ANI-0512');
$tarjeta = tarjeta_publica($capitan, $especies, $hoy);
$ficha = ficha_publica($capitan, $animales, $especies, $hoy);
revisar(2, 'Tarjeta de Capitán: ADN verificado, 6 DEP públicas, edad, y ningún dato interno (identificación, ubicación, laboratorio...)',
    $tarjeta['adn_verificado'] === true && count($tarjeta['dep']) === 6 && $tarjeta['edad'] === '2 años y 2 meses'
    && !tiene_clave($tarjeta, INTERNAS));
revisar(3, 'Ficha pública: pedigrí de 3 generaciones solo con nombres y certeza, sin ids',
    $ficha['pedigri']['padre']['nombre'] === 'Don Ramón 103' && $ficha['pedigri']['madre']['padre']['nombre'] === 'Lucero 45'
    && !isset($ficha['pedigri']['padre']['padre']['padre']) && !tiene_clave($ficha, array_merge(INTERNAS, ['id_padre']))
    && !tiene_clave($ficha['pedigri'], ['id']));

$sin_publicar = $capitan;
$sin_publicar['dep'][0]['publico'] = false;
revisar(4, 'Una DEP no publicada no llega al catálogo; Don Ramón 103 (no en venta) no está en el catálogo (CP-42)',
    count(tarjeta_publica($sin_publicar, $especies, $hoy)['dep']) === 5 && !esta_en_venta(buscar_por_id($animales, 'ANI-0103')));

revisar(5, 'Edad: una fecha estimada se muestra "(aprox.)" (RN-25); un ternero de semanas, "0 meses"',
    edad_texto(['fecha' => '2025-11-01', 'exacta' => false], $hoy) === '1 año (aprox.)'
    && edad_texto(['fecha' => '2026-11-01', 'exacta' => true], $hoy) === '0 meses'
    && edad_texto(['fecha' => '2024-08-14', 'exacta' => true], $hoy) === '2 años y 2 meses');

// 6. Validar la consulta
$buena = ['animal_id' => 'ANI-0512', 'nombre' => 'Estancia de Prueba', 'cuit' => '99-12345678-9', 'email' => 'prueba@example.com',
          'telefono' => '2241 000000', 'localidad' => 'Chascomús', 'mensaje' => '¿Precio de Capitán?'];
[$e1] = validar_consulta(['cuit' => '123', 'email' => 'no-es-mail'] + $buena, $animales);
[$e2] = validar_consulta(['animal_id' => 'ANI-0103'] + $buena, $animales);
[$e3, $limpio] = validar_consulta($buena, $animales);
revisar(6, 'Consulta: CUIT de 3 números y email inválido se rechazan; por un animal que no está en venta también; la buena pasa con el CUIT sin guiones',
    count($e1) === 2 && $e2 === ['Ese animal no está en venta.'] && $e3 === [] && $limpio['cuit'] === '99123456789');

// 7. Guardar consultas: cliente nuevo y cliente que vuelve (RN-31)
$r1 = registrar_consulta_cliente($limpio, $hoy);
$r2 = registrar_consulta_cliente(['animal_id' => 'ANI-0530', 'mensaje' => 'Y Brasero?'] + $limpio, $hoy);
$clientes = leer_coleccion('clientes');
revisar(7, 'Primera consulta: da de alta CLI-0001 con un código de 8 letras; la segunda con el mismo CUIT se suma al mismo cliente (no se repite el CUIT)',
    $r1['ok'] && strlen($r1['codigo']) === 8 && count($clientes) === 1 && $clientes[0]['_id'] === 'CLI-0001'
    && count($clientes[0]['consultas']) === 2 && $clientes[0]['consultas'][0]['estado'] === 'nueva');
revisar(8, 'El código se guarda con hash, nunca en texto (RNF-01)',
    $clientes[0]['consultas'][0]['codigo_hash'] !== $r1['codigo'] && password_verify($r1['codigo'], $clientes[0]['consultas'][0]['codigo_hash'])
    && strpos(file_get_contents($carpeta . 'clientes.json'), $r1['codigo']) === false);

// 9. P14: entrar con CUIT y código
$encontrado = cliente_por_codigo($clientes, '99-12345678-9', strtolower($r2['codigo']));
revisar(9, 'Mi consulta: con el CUIT (con guiones) y el código (en minúscula) encuentra al cliente; con otro código o con otro CUIT, no',
    $encontrado !== null && $encontrado['_id'] === 'CLI-0001'
    && cliente_por_codigo($clientes, '99123456789', 'ZZZZZZZZ') === null && cliente_por_codigo($clientes, '98123456789', $r1['codigo']) === null);
$publicas = consultas_publicas($encontrado, $animales);
revisar(10, 'El cliente ve sus 2 consultas con el nombre del animal y el estado, sin el hash',
    count($publicas) === 2 && $publicas[1]['animal'] === 'Brasero 701' && !tiene_clave($publicas, ['codigo_hash', 'animal_id']));

// --- Por Apache ---
const BASE = 'http://localhost/genetica_soft/public_html/';
function http($quien, $ruta, $json = null) {
    $cookies = sys_get_temp_dir() . "/sigec_catalogo_$quien.txt";
    $c = curl_init(BASE . $ruta);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => $cookies, CURLOPT_COOKIEJAR => $cookies]);
    if ($json !== null) {
        curl_setopt_array($c, [CURLOPT_POSTFIELDS => json_encode($json), CURLOPT_HTTPHEADER => ['Content-Type: application/json']]);
    }
    $texto = (string) curl_exec($c);
    $codigo = curl_getinfo($c, CURLINFO_HTTP_CODE);
    curl_close($c);
    return ['codigo' => $codigo, 'json' => json_decode($texto, true)];
}
function entrar($usuario) {
    $cookies = sys_get_temp_dir() . "/sigec_catalogo_$usuario.txt";
    @unlink($cookies);
    $c = curl_init(BASE . 'api/login.php');
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $cookies, CURLOPT_COOKIEFILE => $cookies,
                           CURLOPT_POSTFIELDS => ['usuario' => $usuario, 'clave' => 'CabanaDemo26']]);
    curl_exec($c);
    curl_close($c);
}
$real_animales = __DIR__ . '/../sigec_datos/colecciones/animales.json';
$real_clientes = __DIR__ . '/../sigec_datos/colecciones/clientes.json';
$huellas = [md5_file($real_animales), file_exists($real_clientes) ? md5_file($real_clientes) : null];
@unlink(sys_get_temp_dir() . '/sigec_catalogo_publico.txt');

$lista = http('publico', 'api/catalogo.php?accion=lista&categoria=toro&color=colorado');
$ficha = http('publico', 'api/catalogo.php?accion=ficha&id=ANI-0512');
$no = http('publico', 'api/catalogo.php?accion=ficha&id=ANI-0103');
revisar(11, 'Sin sesión: el catálogo filtrado y la ficha de Capitán responden 200 sin datos internos; Don Ramón 103 (no en venta) da 404 (CP-42)',
    $lista['codigo'] === 200 && array_column($lista['json']['animales'], 'nombre') === ['Capitán 512', 'Brasero 701']
    && $ficha['codigo'] === 200 && !tiene_clave($ficha['json'], INTERNAS) && $no['codigo'] === 404 && !isset($no['json']['animal']));

$mala = http('publico', 'api/catalogo.php', ['accion' => 'consultar', 'animal_id' => 'ANI-0103'] + $buena);
$mi = http('publico', 'api/catalogo.php', ['accion' => 'mi_consulta', 'cuit' => '99123456789', 'codigo' => 'ZZZZZZZZ']);
revisar(12, 'Sin sesión: consultar por un animal que no está en venta da 422; Mi consulta con un código que no existe da 404',
    $mala['codigo'] === 422 && $mi['codigo'] === 404);

foreach (['comercial', 'finanzas', 'operario'] as $u) {
    entrar($u);
}
$c = http('comercial', 'api/consultas.php');
$f = http('finanzas', 'api/consultas.php');
$o = http('operario', 'api/consultas.php');
$f_post = http('finanzas', 'api/consultas.php', ['cliente_id' => 'CLI-0001', 'version' => 1, 'indice' => 0, 'estado' => 'cerrada']);
revisar(13, 'Ventas: comercial ve las consultas y puede responder; finanzas las ve sin responder (403 al cambiar); el operario no las ve (403)',
    $c['codigo'] === 200 && $c['json']['puede_responder'] === true && $f['codigo'] === 200 && $f['json']['puede_responder'] === false
    && $f_post['codigo'] === 403 && $o['codigo'] === 403);

revisar(14, 'No cambió ningún animal ni cliente real',
    [md5_file($real_animales), file_exists($real_clientes) ? md5_file($real_clientes) : null] === $huellas);

foreach (['comercial', 'finanzas', 'operario', 'publico'] as $u) {
    http($u, 'api/logout.php');
    @unlink(sys_get_temp_dir() . "/sigec_catalogo_$u.txt");
}
terminar();
