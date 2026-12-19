<?php
// API para cambiar la propia clave (RF-03, RN-39). Responde en JSON.
//   POST clave.php { actual, nueva, repetida }
// Es lo único que puede usar alguien con clave provisoria: hasta cambiarla no entra a nada más.

require_once __DIR__ . '/permisos.php';
require_once __DIR__ . '/usuarios_reglas.php';

header('Content-Type: application/json; charset=utf-8');

function responder($codigo, $datos) {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(405, ['ok' => false, 'mensaje' => 'Método no permitido.']);
}
$quien = exigir_permiso(null, [], null, true);   // cualquier sesión válida, aunque tenga clave provisoria
$datos = json_decode(file_get_contents('php://input'), true);
$usuario = $quien['usuario'];

$errores = validar_clave_nueva($usuario, $datos['actual'] ?? '', $datos['nueva'] ?? '', $datos['repetida'] ?? '');
if (count($errores) > 0) {
    responder(422, ['ok' => false, 'mensaje' => 'No se cambió la clave.', 'errores' => $errores]);
}
$usuario['clave_hash'] = password_hash($datos['nueva'], PASSWORD_DEFAULT);   // RNF-01
$usuario['debe_cambiar_clave'] = false;
$r = guardar_cambio('usuarios', $usuario, $usuario['version'], $usuario['_id']);
if (!$r['ok']) {
    responder(409, ['ok' => false, 'mensaje' => 'No se cambió la clave. Probá de nuevo.']);
}
session_regenerate_id(true);
responder(200, ['ok' => true]);
