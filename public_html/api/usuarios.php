<?php
// API de usuarios (P02 del R14, CU-02; RF-05, RF-06, RN-37). Responde en JSON.
//   GET  usuarios.php            R14: todos · R01: solo las cuentas del R14 (para desbloquearlas, RN-37)
//   POST usuarios.php { accion: "crear", usuario, rol_id, vence }                      (solo R14)
//   POST usuarios.php { accion: "cambiar", id, version, cambio, ... }   cambio: desbloquear, rol, activo,
//                                                                       vence, restablecer_clave

require_once __DIR__ . '/permisos.php';
require_once __DIR__ . '/usuarios_reglas.php';

header('Content-Type: application/json; charset=utf-8');

function responder($codigo, $datos) {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

// Usuarios: T para el R14; L para el R01 ("registro de actividad + desbloquea al R14", DERS 3.4)
$quien = exigir_permiso('usuarios', ['T', 'L']);
$es_admin = $quien['letra'] === 'T';
$roles = leer_coleccion('roles');
$hoy = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $lista = [];
    foreach (leer_coleccion('usuarios') as $u) {
        if ($es_admin || $u['rol_id'] === 'R14') {
            $lista[] = usuario_publico($u, $roles);
        }
    }
    responder(200, ['ok' => true, 'usuarios' => $lista, 'es_admin' => $es_admin,
        'roles' => array_map(fn($r) => ['_id' => $r['_id'], 'nombre' => $r['nombre']], array_values(array_filter($roles, fn($r) => $r['activo'])))]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos = json_decode(file_get_contents('php://input'), true);
    if (!is_array($datos)) {
        responder(400, ['ok' => false, 'mensaje' => 'Los datos no llegaron bien. Probá de nuevo.']);
    }

    if (($datos['accion'] ?? '') === 'crear') {
        if (!$es_admin) {
            responder(403, ['ok' => false, 'mensaje' => 'Sin acceso: solo el administrador del sistema crea usuarios.']);
        }
        $armado = armar_usuario_nuevo($datos, leer_coleccion('usuarios'), $roles, $hoy);
        if (count($armado['errores']) > 0) {
            responder(422, ['ok' => false, 'mensaje' => 'No se creó el usuario.', 'errores' => $armado['errores']]);
        }
        $nombre = $armado['usuario']['usuario'];
        $r = guardar_nuevo('usuarios', 'USR', $armado['usuario'], $quien['usuario']['_id'], function ($usuarios) use ($nombre) {
            foreach ($usuarios as $u) {
                if ($u['usuario'] === $nombre) {
                    return ["El usuario $nombre ya existe (RN-31)."];
                }
            }
            return [];
        });
        if (!$r['ok']) {
            responder(422, ['ok' => false, 'mensaje' => 'No se creó el usuario.', 'errores' => $r['errores']]);
        }
        // La clave provisoria se muestra UNA vez, para entregársela a la persona
        responder(201, ['ok' => true, 'usuario' => usuario_publico($r['documento'], $roles), 'clave_provisoria' => $armado['clave']]);
    }

    if (($datos['accion'] ?? '') === 'cambiar') {
        $usuario = buscar_por_id(leer_coleccion('usuarios'), $datos['id'] ?? '');
        if ($usuario === null || (!$es_admin && $usuario['rol_id'] !== 'R14')) {
            responder(404, ['ok' => false, 'mensaje' => 'No existe ese usuario.']);
        }
        if ($usuario['version'] !== ($datos['version'] ?? null)) {
            responder(409, ['ok' => false, 'mensaje' => 'No se guardó.', 'errores' => ['Otro usuario cambió esta cuenta. Volvé a cargar la lista.']]);
        }
        $quien_simple = ['_id' => $quien['usuario']['_id'], 'rol_id' => $quien['rol']['_id']];
        $cambio = aplicar_cambio_usuario($usuario, $datos['cambio'] ?? '', $datos, $roles, $quien_simple, $hoy);
        if (count($cambio['errores']) > 0) {
            $prohibido = strpos($cambio['errores'][0], 'Solo') === 0 || strpos($cambio['errores'][0], 'Al administrador') === 0;
            responder($prohibido ? 403 : 422, ['ok' => false, 'mensaje' => 'No se guardó.', 'errores' => $cambio['errores']]);
        }
        $r = guardar_cambio('usuarios', $cambio['usuario'], $usuario['version'], $quien['usuario']['_id']);
        if (!$r['ok']) {
            responder(409, ['ok' => false, 'mensaje' => 'No se guardó.', 'errores' => $r['errores']]);
        }
        responder(200, ['ok' => true, 'usuario' => usuario_publico($r['documento'], $roles), 'clave_provisoria' => $cambio['clave']]);
    }
    responder(400, ['ok' => false, 'mensaje' => 'Acción desconocida.']);
}

responder(405, ['ok' => false, 'mensaje' => 'Método no permitido.']);
