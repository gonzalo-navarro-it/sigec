<?php
// Pruebas de punta a punta del alta, a través de Apache (como lo haría el navegador).
// Se corre con Apache encendido: C:\xampp\php\php.exe pruebas\probar_http_alta.php
// Solo prueba caminos que NO guardan animales (rechazos y lecturas), así no carga nada
// en sigec_datos/. El login sí reescribe usuarios.json (pone en 0 los intentos fallidos,
// que ya están en 0): la prueba 9 controla que el contenido quede idéntico.

require __DIR__ . '/ayudantes.php';

const BASE = 'http://localhost/genetica_soft/public_html/';
$usuarios_json = __DIR__ . '/../sigec_datos/colecciones/usuarios.json';
$animales_json = __DIR__ . '/../sigec_datos/colecciones/animales.json';
$huella_antes  = md5_file($usuarios_json);
$habia_animales = file_exists($animales_json) ? md5_file($animales_json) : null;

// Hace un pedido HTTP. Cada "navegador" tiene su archivo de cookies (su sesión).
function pedir($navegador, $metodo, $ruta, $cuerpo = null, $es_json = false) {
    $cookies = sys_get_temp_dir() . "/sigec_prueba_$navegador.txt";
    $curl = curl_init(BASE . $ruta);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEFILE => $cookies, CURLOPT_COOKIEJAR => $cookies, CURLOPT_CUSTOMREQUEST => $metodo,
    ]);
    if ($cuerpo !== null) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, $es_json ? json_encode($cuerpo) : $cuerpo);
        if ($es_json) {
            curl_setopt($curl, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        }
    }
    $texto  = curl_exec($curl);
    $codigo = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $ir_a   = curl_getinfo($curl, CURLINFO_REDIRECT_URL);
    curl_close($curl);
    return ['codigo' => $codigo, 'texto' => (string) $texto, 'json' => json_decode((string) $texto, true), 'ir_a' => $ir_a];
}
function entrar($navegador, $usuario) {
    @unlink(sys_get_temp_dir() . "/sigec_prueba_$navegador.txt");   // sesión nueva (archivo temporal de la prueba)
    return pedir($navegador, 'POST', 'api/login.php', ['usuario' => $usuario, 'clave' => 'CabanaDemo26'])['json']['ok'] ?? false;
}

if (pedir('nadie', 'GET', 'index.html')['codigo'] !== 200) {
    echo "Apache no responde en " . BASE . ". Encendelo en XAMPP y volvé a correr.\n";
    exit(1);
}

// 1. Sin sesión
@unlink(sys_get_temp_dir() . '/sigec_prueba_nadie.txt');
$a = pedir('nadie', 'GET', 'api/catalogos.php');
$b = pedir('nadie', 'POST', 'api/animales.php', ['nombre' => 'x'], true);
$c = pedir('nadie', 'GET', 'alta_animal.php');
revisar(1, 'Sin sesión: catálogos y alta responden 401, y la página manda al login',
    $a['codigo'] === 401 && $b['codigo'] === 401 && $c['codigo'] === 302 && str_ends_with($c['ir_a'], 'index.html'));

// 2. Operario (R10, tiene E en animales pero no da de alta: RF-08)
entrar('operario', 'operario');
$a = pedir('operario', 'POST', 'api/animales.php', ['nombre' => 'x'], true);
$b = pedir('operario', 'GET', 'alta_animal.php');
$c = pedir('operario', 'GET', 'inicio.php');
revisar(2, 'Operario: la API del alta responde 403, la página muestra "Crítico: Sin acceso" y su inicio no tiene el botón',
    $a['codigo'] === 403 && $b['codigo'] === 403 && strpos($b['texto'], 'Crítico') !== false
    && $c['codigo'] === 200 && strpos($c['texto'], 'Dar de alta') === false);

// 3. Finanzas (R03) escribe a mano la dirección de la API de animales (CP-05, RN-01, RN-19)
entrar('finanzas', 'finanzas');
$a = pedir('finanzas', 'GET', 'api/animales.php?accion=buscar&texto=512');
$b = pedir('finanzas', 'GET', 'api/catalogos.php');
revisar(3, 'Finanzas: buscar animales y leer catálogos por la dirección de la API responde 403 sin datos',
    $a['codigo'] === 403 && !isset($a['json']['animales']) && $b['codigo'] === 403 && !isset($b['json']['especies']));

// 4. Administrador general (R15, solo lectura) intenta dar de alta por la API
entrar('auditor', 'auditor');
$a = pedir('auditor', 'POST', 'api/animales.php', ['nombre' => 'x'], true);
revisar(4, 'Administrador general: no puede dar de alta (403)', $a['codigo'] === 403);

// 5 a 8. Genetista (R11): sí puede
entrar('genetista', 'genetista');
$a = pedir('genetista', 'GET', 'alta_animal.php');
$b = pedir('genetista', 'GET', 'inicio.php');
revisar(5, 'Genetista: ve la página del alta y el botón en su inicio',
    $a['codigo'] === 200 && strpos($a['texto'], 'form-alta') !== false && strpos($b['texto'], 'Dar de alta') !== false);

$c = pedir('genetista', 'GET', 'api/catalogos.php');
revisar(6, 'Genetista: recibe las 3 especies y el establecimiento con sus potreros',
    $c['codigo'] === 200 && count($c['json']['especies']) === 3 && count($c['json']['establecimientos'][0]['potreros']) === 3);

$datos_overo = ['nombre' => 'Prueba', 'especie_id' => 'ESP-01', 'raza_id' => 'RAZ-01', 'color' => 'overo',
    'sexo' => 'macho', 'categoria' => 'ternero', 'nacimiento' => ['fecha' => '2026-09-01', 'exacta' => true],
    'origen' => 'ia', 'ubicacion' => ['establecimiento_id' => 'EST-01', 'potrero_id' => 'POT-05'],
    'identificaciones' => ['caravana_visual' => 'H1', 'rfid' => 'H1'], 'padre' => [], 'madre' => []];
$d = pedir('genetista', 'POST', 'api/animales.php', $datos_overo, true);
revisar(7, 'Genetista: un Angus "overo" por la API se rechaza con 422 y la lista de colores permitidos',
    $d['codigo'] === 422 && strpos(implode(' ', $d['json']['errores']), 'colorado, negro') !== false);

$e = pedir('genetista', 'POST', 'api/animales.php', 'esto no es json');
revisar(8, 'Genetista: datos rotos responden 400', $e['codigo'] === 400);

// 9. No quedó nada cargado ni cambiado en sigec_datos/
$animales_ahora = file_exists($animales_json) ? md5_file($animales_json) : null;
revisar(9, 'sigec_datos/: usuarios.json quedó idéntico y animales.json no cambió',
    md5_file($usuarios_json) === $huella_antes && $animales_ahora === $habia_animales);

foreach (['nadie', 'operario', 'finanzas', 'auditor', 'genetista'] as $navegador) {
    pedir($navegador, 'GET', 'api/logout.php');
    @unlink(sys_get_temp_dir() . "/sigec_prueba_$navegador.txt");
}
terminar();
