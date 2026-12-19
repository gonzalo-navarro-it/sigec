<?php
// Pruebas automáticas del modo demo del login ("Entrar como…", api/login.php y api/demo_reglas.php).
// Se corre desde la terminal: C:\xampp\php\php.exe pruebas\probar_demo.php
// Corre login.php de verdad en otro proceso, con usuarios inventados en una carpeta de prueba
// (nunca sigec_datos/) y con MODO_DEMO en true y en false, sin tocar configuracion.php.

require __DIR__ . '/ayudantes.php';
$carpeta = carpeta_de_prueba('demo');
require __DIR__ . '/../public_html/api/configuracion.php';
require __DIR__ . '/../public_html/api/demo_reglas.php';
$publica = __DIR__ . '/../public_html/';

// Datos inventados: el genetista con la clave de prueba, el técnico en reproducción bloqueado,
// el veterinario que ya cambió su clave y un rol sin usuario
function usuario($id, $nombre, $rol_id, $clave, $extra = []) {
    return array_merge(['_id' => $id, 'usuario' => $nombre, 'rol_id' => $rol_id, 'clave_hash' => password_hash($clave, PASSWORD_DEFAULT),
                        'activo' => true, 'bloqueado' => false, 'intentos_fallidos' => 0, 'debe_cambiar_clave' => true], $extra);
}
$usuarios = [
    usuario('USR-0011', 'genetista', 'R11', CLAVE_DEMO, ['intentos_fallidos' => 2]),
    usuario('USR-0007', 'reproduccion', 'R07', CLAVE_DEMO, ['bloqueado' => true]),
    usuario('USR-0006', 'veterinario', 'R06', 'otra-clave-elegida'),
];
$roles = [
    ['_id' => 'R06', 'nombre' => 'Médico veterinario', 'pantalla_inicio' => 'P08', 'activo' => true, 'permisos' => []],
    ['_id' => 'R07', 'nombre' => 'Técnico en reproducción', 'pantalla_inicio' => 'P08', 'activo' => true, 'permisos' => []],
    ['_id' => 'R11', 'nombre' => 'Genetista', 'pantalla_inicio' => 'P03', 'activo' => true, 'permisos' => []],
    ['_id' => 'R13', 'nombre' => 'Ingeniero agrónomo', 'pantalla_inicio' => 'P08', 'activo' => true, 'permisos' => []],
];
function cargar_datos($carpeta, $usuarios, $roles) {
    file_put_contents($carpeta . 'usuarios.json', json_encode($usuarios, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    file_put_contents($carpeta . 'roles.json', json_encode($roles, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}
cargar_datos($carpeta, $usuarios, $roles);

// Corre api/login.php en otro proceso con un POST armado acá. $modo_demo false simula MODO_DEMO = false.
file_put_contents($carpeta . 'correr_login.php', '<?php
[, $carpeta, $modo, $post] = $argv;
define("SIGEC_CARPETA_DATOS", $carpeta);
if ($modo === "no") { define("MODO_DEMO", false); }   // configuracion.php no lo puede volver a poner en true
$_SERVER["REQUEST_METHOD"] = "POST";
$_POST = json_decode(base64_decode($post), true);
register_shutdown_function(function () { fwrite(STDERR, (string) http_response_code()); });
require ' . var_export(realpath($publica . 'api/login.php'), true) . ';');
function login($carpeta, $modo_demo, $post) {
    $orden = escapeshellarg(PHP_BINARY) . ' -d display_errors=0 -d log_errors=0 ' . escapeshellarg($carpeta . 'correr_login.php')
           . ' ' . escapeshellarg($carpeta) . ' ' . ($modo_demo ? 'si' : 'no') . ' ' . escapeshellarg(base64_encode(json_encode($post)));
    $proceso = proc_open($orden, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $tubos);
    $salida = stream_get_contents($tubos[1]);
    $codigo = (int) stream_get_contents($tubos[2]);
    proc_close($proceso);
    return ['codigo' => $codigo ?: 200, 'json' => json_decode($salida, true)];
}
$leer = fn() => json_decode(file_get_contents($carpeta . 'usuarios.json'), true);

// 1. La regla sola
revisar(1, 'Regla: con MODO_DEMO en false, todo pedido demo da 403; en true, da el usuario del rol, o 404 si el rol no tiene usuario',
    juzgar_pedido_demo(false, 'R11', $usuarios) === ['codigo' => 403, 'usuario' => null]
    && juzgar_pedido_demo(true, 'R11', $usuarios) === ['codigo' => 200, 'usuario' => 'genetista']
    && juzgar_pedido_demo(true, 'R13', $usuarios)['codigo'] === 404);

$lista = roles_demo($usuarios, $roles);
revisar(2, 'Los botones son los roles con usuario de prueba (no el R13) y llevan solo id y nombre, nunca la clave',
    array_column($lista, '_id') === ['R06', 'R07', 'R11'] && array_keys($lista[0]) === ['_id', 'nombre']
    && strpos(json_encode($lista), CLAVE_DEMO) === false);

// 3. CP-107: MODO_DEMO en false, el servidor rechaza la entrada demo y no cambia nada
$antes = md5_file($carpeta . 'usuarios.json');
$r = login($carpeta, false, ['demo_rol' => 'R11']);
revisar(3, 'CP-107: con MODO_DEMO en false, login.php rechaza la entrada demo con 403 y no toca los usuarios',
    $r['codigo'] === 403 && $r['json']['ok'] === false && md5_file($carpeta . 'usuarios.json') === $antes);

// 4. Con MODO_DEMO en true entra por el mismo camino: la clave se verifica y los intentos vuelven a 0
$r = login($carpeta, true, ['demo_rol' => 'R11']);
revisar(4, 'Con MODO_DEMO en true, el botón del genetista entra (ir a inicio.php) y reinicia sus intentos como el login normal',
    $r['json'] === ['ok' => true, 'ir_a' => 'inicio.php'] && $leer()[0]['intentos_fallidos'] === 0);

// 5. Cuenta bloqueada: el mismo aviso que el login normal
$demo = login($carpeta, true, ['demo_rol' => 'R07']);
$normal = login($carpeta, true, ['usuario' => 'reproduccion', 'clave' => CLAVE_DEMO]);
revisar(5, 'Cuenta bloqueada: el botón demo muestra el mismo aviso que el login normal y no entra',
    $demo['json']['ok'] === false && $demo['json'] === $normal['json'] && strpos($demo['json']['mensaje'], 'bloqueada') !== false);

// 6. Si el usuario ya cambió la clave, la demo no entra y cuenta el intento como cualquier clave incorrecta
$r = login($carpeta, true, ['demo_rol' => 'R06']);
revisar(6, 'Si el veterinario ya cambió su clave, la demo no entra y suma un intento fallido (misma verificación con hash)',
    $r['json']['ok'] === false && $leer()[2]['intentos_fallidos'] === 1);

// 9. D-14: cada ingreso queda en la auditoría, con "formulario" o "demo"; los intentos que no entran no son ingresos
$formulario = login($carpeta, true, ['usuario' => 'genetista', 'clave' => CLAVE_DEMO]);
$auditoria = is_file($carpeta . 'auditoria.json') ? json_decode(file_get_contents($carpeta . 'auditoria.json'), true) : [];
$ingresos = array_values(array_filter($auditoria, fn($a) => $a['accion'] === 'ingreso'));
revisar(9, 'D-14: los 2 ingresos del genetista (botón demo y formulario) quedan en la auditoría con su forma de entrada; los rechazados no',
    $formulario['json']['ok'] === true && count($ingresos) === 2
    && array_column($ingresos, 'entrada') === ['demo', 'formulario'] && array_unique(array_column($ingresos, 'usuario_id')) === ['USR-0011']
    && $ingresos[0]['coleccion'] === 'usuarios' && $ingresos[0]['documento_id'] === 'USR-0011' && $ingresos[0]['via'] === 'sistema');

// 7. La clave de prueba no está en lo que baja el navegador
$archivos = array_merge([$publica . 'index.html'], glob($publica . 'js/*.js'));
$con_clave = array_filter($archivos, fn($a) => strpos(file_get_contents($a), CLAVE_DEMO) !== false);
revisar(7, 'La clave de prueba no está escrita en index.html ni en ningún .js' . (count($con_clave) ? ': ' . implode(', ', array_map('basename', $con_clave)) : ''),
    count($con_clave) === 0);

// 8. En el servidor de verdad (Apache), la lista sigue a MODO_DEMO de configuracion.php
$c = curl_init('http://localhost/genetica_soft/public_html/api/login.php?accion=demo');
curl_setopt($c, CURLOPT_RETURNTRANSFER, true);
$texto = (string) curl_exec($c);
$codigo = curl_getinfo($c, CURLINFO_HTTP_CODE);
curl_close($c);
$json = json_decode($texto, true);
revisar(8, 'En Apache, la lista de roles responde ' . (MODO_DEMO ? '200 con los 15 roles' : '403') . ' según MODO_DEMO, sin la clave',
    (MODO_DEMO ? ($codigo === 200 && count($json['roles'] ?? []) === 15) : $codigo === 403) && strpos($texto, CLAVE_DEMO) === false);

terminar();
