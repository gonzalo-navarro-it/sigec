<?php
// Pruebas de la P03 · Árbol genealógico (CU-03, RF-18 a RF-20, RN-07, RN-24).
// Se corre con Apache encendido: C:\xampp\php\php.exe pruebas\probar_arbol.php
// Las reglas se prueban con una copia de los animales en pruebas/datos_prueba/;
// por Apache solo se lee (abrir el árbol completo deja una "consulta" en la auditoría, RNF-10).

require __DIR__ . '/ayudantes.php';
$carpeta = carpeta_de_prueba('arbol');
require __DIR__ . '/../public_html/api/arbol_reglas.php';
copy(__DIR__ . '/../sigec_datos/colecciones/animales.json', $carpeta . 'animales.json');
$animales = leer_coleccion('animales');

// Cuenta las casillas con animal de cada generación
function por_generacion($casilla, $g = 0, &$cuenta = []) {
    $cuenta[$g] = ($cuenta[$g] ?? 0) + ($casilla['id'] !== null ? 1 : 0);
    foreach (['padre', 'madre'] as $lado) {
        if (isset($casilla[$lado])) {
            por_generacion($casilla[$lado], $g + 1, $cuenta);
        }
    }
    return $cuenta;
}

// 1. Capitán, 3 generaciones (CP-15)
$a = armar_arbol($animales, 'ANI-0512', 3);
revisar(1, 'Capitán con 3 generaciones: 1 + 2 padres + 4 abuelos; padre "adn" y madre "declarado"',
    por_generacion($a) === [1, 2, 4] && $a['padre']['nombre'] === 'Don Ramón 103' && $a['padre']['certeza'] === 'adn'
    && $a['madre']['nombre'] === 'Rosita 287' && $a['madre']['certeza'] === 'declarado'
    && $a['padre']['padre']['nombre'] === 'Gaucho 21' && $a['madre']['madre']['nombre'] === 'Paloma 58');

// 2. Hasta 5 generaciones: los bisabuelos que no se conocen son casillas "desconocido" (RN-24)
$a = armar_arbol($animales, 'ANI-0512', 5);
revisar(2, 'Con 5 generaciones: los ancestros que no existen quedan como casilla desconocida, sin inventar animales',
    por_generacion($a) === [1, 2, 4, 0] && $a['padre']['padre']['padre'] === ['id' => null, 'nombre' => null, 'certeza' => 'desconocido']);

// 3. Generaciones pedidas: de 3 a 5; la vista pública, siempre 3
revisar(3, 'Generaciones: 9 -> 5, 1 -> 3, vacío -> 3; en la vista pública siempre 3',
    generaciones_pedidas(9, 'completa') === 5 && generaciones_pedidas(1, 'completa') === 3
    && generaciones_pedidas('', 'completa') === 3 && generaciones_pedidas(5, 'publica') === 3);

// 4. Un clon muestra como genealogía la de su donante (RN-07)
$clon = $animales[0];
$clon = array_merge($clon, ['_id' => 'ANI-0900', 'nombre' => 'Clon de Don Ramón', 'origen' => 'clon', 'donante_id' => 'ANI-0103',
    'padre' => ['id' => null, 'certeza' => 'desconocido'], 'madre' => ['id' => null, 'certeza' => 'desconocido']]);
$con_clon = array_merge($animales, [$clon]);
$a = armar_arbol($con_clon, 'ANI-0900', 3);
revisar(4, 'El clon de Don Ramón 103 muestra como padres a Gaucho 21 y Estrella 34 (los de su donante) y se marca como clon',
    $a['es_clon'] === true && $a['donante']['id'] === 'ANI-0103'
    && $a['padre']['id'] === 'ANI-0021' && $a['madre']['id'] === 'ANI-0034');

// --- Por Apache ---
const BASE = 'http://localhost/genetica_soft/public_html/';
function http($quien, $ruta) {
    $cookies = sys_get_temp_dir() . "/sigec_arbol_$quien.txt";
    $c = curl_init(BASE . $ruta);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => $cookies, CURLOPT_COOKIEJAR => $cookies]);
    $texto = (string) curl_exec($c);
    $codigo = curl_getinfo($c, CURLINFO_HTTP_CODE);
    curl_close($c);
    return ['codigo' => $codigo, 'json' => json_decode($texto, true), 'texto' => $texto];
}
function entrar($usuario) {
    $cookies = sys_get_temp_dir() . "/sigec_arbol_$usuario.txt";
    @unlink($cookies);
    $c = curl_init(BASE . 'api/login.php');
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $cookies, CURLOPT_COOKIEFILE => $cookies,
                           CURLOPT_POSTFIELDS => ['usuario' => $usuario, 'clave' => 'CabanaDemo26']]);
    curl_exec($c);
    curl_close($c);
}
foreach (['genetista', 'comercial', 'finanzas', 'agronomo', 'propietario'] as $u) {
    entrar($u);
}

$g = http('genetista', 'api/arbol.php?id=ANI-0512&generaciones=4');
$pagina = http('genetista', 'arbol.php?id=ANI-0512');
revisar(5, 'Genetista: árbol de 4 generaciones con el panel (consanguinidad 1,2 % y 100 % Angus), y la página abre',
    $g['codigo'] === 200 && $g['json']['generaciones'] === 4 && $g['json']['panel']['consanguinidad'] === 1.2
    && $g['json']['panel']['composicion_racial'][0]['porcentaje'] === 100 && $pagina['codigo'] === 200);

$c = http('comercial', 'api/arbol.php?id=ANI-0512&generaciones=5');
revisar(6, 'Comercial: aunque pida 5, recibe el pedigrí público de 3 generaciones y sin panel',
    $c['codigo'] === 200 && $c['json']['generaciones'] === 3 && !isset($c['json']['panel']));

$f = http('finanzas', 'api/arbol.php?id=ANI-0512');
$ag = http('agronomo', 'api/arbol.php?id=ANI-0512');
$p = http('propietario', 'api/arbol.php?id=ANI-0512');
revisar(7, 'Finanzas y el agrónomo (sin letra en genealogía) reciben 403; el propietario (A) lo ve',
    $f['codigo'] === 403 && !isset($f['json']['arbol']) && $ag['codigo'] === 403 && $p['codigo'] === 200);

$x = http('genetista', 'api/arbol.php?id=ANI-9999');
revisar(8, 'Un animal que no existe responde 404', $x['codigo'] === 404);

foreach (['genetista', 'comercial', 'finanzas', 'agronomo', 'propietario'] as $u) {
    http($u, 'api/logout.php');
    @unlink(sys_get_temp_dir() . "/sigec_arbol_$u.txt");
}
terminar();
