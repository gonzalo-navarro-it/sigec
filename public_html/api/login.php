<?php
// Inicio de sesión (P01, CU-01): revisa usuario y clave y decide a qué pantalla entra cada rol.
// Lo llama index.html por POST con los campos "usuario" y "clave". Responde en JSON.

session_start();
header('Content-Type: application/json; charset=utf-8');

// Ruta del disco a la carpeta de datos (fuera de lo público)
require_once __DIR__ . '/configuracion.php';   // la ruta sale del único archivo de configuración
$carpeta = SIGEC_CARPETA_DATOS;

function responder($datos) {
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

function guardar_usuarios($carpeta, $usuarios) {
    $json = json_encode($usuarios, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    file_put_contents($carpeta . 'usuarios.json', $json, LOCK_EX);
}

require_once __DIR__ . '/demo_reglas.php';

// Modo demo: la lista de roles para los botones "Entrar como…" (solo id y nombre; nunca la clave)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['accion'] ?? '') === 'demo') {
    if (MODO_DEMO !== true) {
        http_response_code(403);
        responder(['ok' => false, 'mensaje' => 'El modo demostración está apagado.']);
    }
    $usuarios = json_decode(file_get_contents($carpeta . 'usuarios.json'), true);
    $roles    = json_decode(file_get_contents($carpeta . 'roles.json'), true);
    responder(['ok' => true, 'roles' => roles_demo($usuarios, $roles)]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    responder(['ok' => false, 'mensaje' => 'Método no permitido.']);
}

$usuarios = json_decode(file_get_contents($carpeta . 'usuarios.json'), true);
$roles    = json_decode(file_get_contents($carpeta . 'roles.json'), true);

$usuario_escrito = trim($_POST['usuario'] ?? '');
$clave_escrita   = $_POST['clave'] ?? '';

// Entrada demo: el servidor pone el usuario de prueba del rol y la clave de configuracion.php,
// y sigue por el MISMO camino de abajo (bloqueo, password_verify, intentos, rol y sesión)
if (isset($_POST['demo_rol'])) {
    $demo = juzgar_pedido_demo(MODO_DEMO, $_POST['demo_rol'], $usuarios);
    if ($demo['codigo'] !== 200) {
        http_response_code($demo['codigo']);
        responder(['ok' => false, 'mensaje' => $demo['codigo'] === 403 ? 'El modo demostración está apagado.'
                                                                      : 'Ese rol no tiene usuario de prueba.']);
    }
    $usuario_escrito = $demo['usuario'];
    $clave_escrita   = CLAVE_DEMO;
}

// 1. Buscar al usuario por su nombre
$posicion = null;
foreach ($usuarios as $i => $u) {
    if ($u['usuario'] === $usuario_escrito && $u['activo']) {
        $posicion = $i;
        break;
    }
}
if ($posicion === null) {
    responder(['ok' => false, 'mensaje' => 'Usuario o clave incorrectos.']);
}
$u = $usuarios[$posicion];

// 2. Cuenta bloqueada: ni se revisa la clave (RF-02)
if ($u['bloqueado']) {
    responder(['ok' => false, 'mensaje' => 'Cuenta bloqueada. Pedile al administrador que la desbloquee.']);
}

// 3. Clave incorrecta: suma un intento y bloquea al quinto (RF-02)
if (!password_verify($clave_escrita, $u['clave_hash'])) {
    $usuarios[$posicion]['intentos_fallidos']++;
    $quedan = 5 - $usuarios[$posicion]['intentos_fallidos'];
    if ($quedan <= 0) {
        $usuarios[$posicion]['bloqueado'] = true;
        guardar_usuarios($carpeta, $usuarios);
        responder(['ok' => false, 'mensaje' => 'Cuenta bloqueada por 5 intentos fallidos. Pedile al administrador que la desbloquee.']);
    }
    guardar_usuarios($carpeta, $usuarios);
    responder(['ok' => false, 'mensaje' => "Usuario o clave incorrectos. Intentos que te quedan: $quedan."]);
}

// 4. Clave correcta: buscar su rol por id y leer a qué pantalla entra (RF-04, RN-33)
$rol = null;
foreach ($roles as $r) {
    if ($r['_id'] === $u['rol_id'] && $r['activo']) {
        $rol = $r;
        break;
    }
}
if ($rol === null) {
    responder(['ok' => false, 'mensaje' => 'Tu usuario tiene un rol que no existe. Avisale al administrador.']);
}

// 5. Reiniciar los intentos y abrir la sesión
$usuarios[$posicion]['intentos_fallidos'] = 0;
guardar_usuarios($carpeta, $usuarios);

session_regenerate_id(true);
$_SESSION['usuario_id'] = $u['_id'];
$_SESSION['usuario']    = $u['usuario'];
$_SESSION['rol_id']     = $rol['_id'];
$_SESSION['rol']        = $rol['nombre'];
$_SESSION['pantalla']   = $rol['pantalla_inicio'];
$_SESSION['ultimo_uso'] = time();

// 6. El ingreso queda en la auditoría (postcondición del CU-01, D-14), diciendo si fue por el formulario o por la demo
require_once __DIR__ . '/datos/coleccion.php';
registrar_auditoria('usuarios', $u['_id'], 'ingreso', $u['_id'], null, null,
                    ['entrada' => isset($_POST['demo_rol']) ? 'demo' : 'formulario']);

responder(['ok' => true, 'ir_a' => 'inicio.php']);