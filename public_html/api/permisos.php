<?php
// Control de sesión y permisos (RN-01): lo usan todas las api/ antes de hacer algo.
// Uso:  require_once __DIR__ . '/permisos.php';
//       $quien = exigir_permiso('animales', ['T', 'E']);      // leer y editar animales
//       $quien = exigir_alta_animal();                       // alta de animal (RF-08)
// Tiene dos partes: el "juez" (decide, sin tocar archivos, y por eso se prueba fácil)
// y el "portero" (abre la sesión, lee los datos, le pregunta al juez y corta si no pasa).

require_once __DIR__ . '/datos/coleccion.php';

const SIGEC_SEGUNDOS_SIN_USO   = 1800;            // 30 minutos (RNF-07)
const SIGEC_ROLES_ALTA_ANIMAL  = ['R09', 'R11'];  // encargado de campo y genetista (RF-08)

// ---------- El juez ----------

// Devuelve ['ok' => true, 'usuario' => ..., 'rol' => ..., 'letra' => ...]
// o ['ok' => false, 'codigo' => 401|403, 'motivo' => ..., 'mensaje' => ..., 'cerrar_sesion' => bool].
// motivo: sin_sesion, vencida, usuario, clave o permiso.
// $roles_permitidos: si no es null, además de la letra el rol tiene que estar en esa lista.
function juzgar_permiso($sesion, $usuarios, $roles, $ahora, $modulo, $letras, $roles_permitidos = null, $acepta_clave_provisoria = false) {
    $no = function ($codigo, $motivo, $mensaje, $cerrar = false) {
        return ['ok' => false, 'codigo' => $codigo, 'motivo' => $motivo, 'mensaje' => $mensaje, 'cerrar_sesion' => $cerrar];
    };

    // 1. Tiene que haber sesión
    if (empty($sesion['usuario_id'])) {
        return $no(401, 'sin_sesion', 'Tenés que iniciar sesión.');
    }

    // 2. Más de 30 minutos sin uso: la sesión venció (RNF-07)
    if (!isset($sesion['ultimo_uso']) || $ahora - $sesion['ultimo_uso'] > SIGEC_SEGUNDOS_SIN_USO) {
        return $no(401, 'vencida', 'Tu sesión venció por 30 minutos sin uso. Iniciá sesión de nuevo.', true);
    }

    // 3. El usuario se lee del archivo en cada pedido: si lo bloquearon o le cambiaron
    //    el rol, vale desde el próximo clic
    $usuario = buscar_por_id($usuarios, $sesion['usuario_id']);
    if ($usuario === null || !$usuario['activo']) {
        return $no(401, 'usuario', 'Tu usuario ya no está activo.', true);
    }
    if ($usuario['bloqueado']) {
        return $no(401, 'usuario', 'Tu cuenta está bloqueada. Pedile al administrador que la desbloquee.', true);
    }
    if (!empty($usuario['vence']) && $usuario['vence'] < date('Y-m-d', $ahora)) {
        return $no(401, 'usuario', 'Tu acceso temporal venció.', true);   // RF-06
    }

    // 4. Clave provisoria: no entra a nada hasta cambiarla (RN-39)
    if (!empty($usuario['debe_cambiar_clave']) && !$acepta_clave_provisoria) {
        return $no(403, 'clave', 'Tenés que cambiar tu clave provisoria antes de seguir.');
    }

    // 5. La letra del rol en ese módulo (roles.permisos, DERS 3.4)
    $rol = buscar_por_id($roles, $usuario['rol_id']);
    if ($rol === null || !$rol['activo']) {
        return $no(403, 'permiso', 'Sin acceso: tu rol no está habilitado.');
    }
    // Con $modulo null solo se pide sesión válida (por ejemplo, la pantalla de inicio)
    $letra = $modulo === null ? null : ($rol['permisos'][$modulo] ?? '-');
    if ($modulo !== null && !in_array($letra, $letras, true)) {
        return $no(403, 'permiso', 'Sin acceso: tu rol no tiene permiso para esto.');
    }

    // 6. Reglas que nombran roles puntuales, como el alta de animales (RF-08)
    if ($roles_permitidos !== null && !in_array($rol['_id'], $roles_permitidos, true)) {
        return $no(403, 'permiso', 'Sin acceso: tu rol no tiene permiso para esto.');
    }

    return ['ok' => true, 'usuario' => $usuario, 'rol' => $rol, 'letra' => $letra];
}

// El alta de animales: T o E en animales y además ser R09 o R11 (RF-08)
function juzgar_alta_animal($sesion, $usuarios, $roles, $ahora) {
    return juzgar_permiso($sesion, $usuarios, $roles, $ahora, 'animales', ['T', 'E'], SIGEC_ROLES_ALTA_ANIMAL);
}

// ---------- El portero ----------

// Abre la sesión, lee usuarios y roles, le pregunta al juez y, si no pasa, corta con JSON.
// Si pasa, renueva el reloj de los 30 minutos y devuelve quién es.
function exigir_permiso($modulo, $letras, $roles_permitidos = null, $acepta_clave_provisoria = false) {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $resultado = juzgar_permiso($_SESSION, leer_coleccion('usuarios'), leer_coleccion('roles'),
                                time(), $modulo, $letras, $roles_permitidos, $acepta_clave_provisoria);

    if (!$resultado['ok']) {
        if ($resultado['cerrar_sesion']) {
            $_SESSION = [];
            session_destroy();
        }
        http_response_code($resultado['codigo']);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'mensaje' => $resultado['mensaje']], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $_SESSION['ultimo_uso'] = time();
    return $resultado;
}

// Cargar ADN, DEP y registro: T o E en genealogía y además ser genetista (RF-23 a RF-25)
function juzgar_edicion_genetica($sesion, $usuarios, $roles, $ahora) {
    return juzgar_permiso($sesion, $usuarios, $roles, $ahora, 'genealogia', ['T', 'E'], ['R11']);
}
function exigir_edicion_genetica() {
    return exigir_permiso('genealogia', ['T', 'E'], ['R11']);
}

function exigir_alta_animal() {
    return exigir_permiso('animales', ['T', 'E'], SIGEC_ROLES_ALTA_ANIMAL);
}

// Portero para PÁGINAS (no para api/): en vez de responder JSON, sin sesión manda al
// login y sin permiso muestra un aviso Crítico. Mismo juez que exigir_permiso.
function exigir_pagina($modulo, $letras, $roles_permitidos = null, $acepta_clave_provisoria = false) {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $resultado = juzgar_permiso($_SESSION, leer_coleccion('usuarios'), leer_coleccion('roles'),
                                time(), $modulo, $letras, $roles_permitidos, $acepta_clave_provisoria);

    if (!$resultado['ok']) {
        if ($resultado['cerrar_sesion']) {
            $_SESSION = [];
            session_destroy();
        }
        if ($resultado['motivo'] === 'clave') {
            header('Location: cambiar_clave.php');   // RN-39: primero cambia la clave provisoria
            exit;
        }
        if ($resultado['codigo'] === 401) {
            header('Location: index.html' . ($resultado['motivo'] === 'vencida' ? '?sesion=vencida' : ''));
            exit;
        }
        http_response_code(403);
        $mensaje = htmlspecialchars($resultado['mensaje'], ENT_QUOTES, 'UTF-8');
        echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8">'
           . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
           . '<title>SIGEC · Sin acceso</title><link rel="stylesheet" href="css/sigec.css?v=20261219"></head>'
           . '<body><main class="contenido"><div class="estado estado-critico">⚠ Crítico: ' . $mensaje . '</div>'
           . '<p><a href="inicio.php">Volver al inicio</a></p></main></body></html>';
        exit;
    }

    $_SESSION['ultimo_uso'] = time();
    return $resultado;
}
