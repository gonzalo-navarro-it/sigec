<?php
// Reglas del modo demo (login, "Entrar como…"). Son funciones puras: no leen archivos ni la configuración,
// así las pruebas las revisan con MODO_DEMO en true y en false sin tocar configuracion.php.

// El usuario de prueba de un rol: el primero activo que tenga ese rol
function usuario_demo($rol_id, $usuarios) {
    foreach ($usuarios as $u) {
        if ($u['rol_id'] === $rol_id && $u['activo']) {
            return $u['usuario'];
        }
    }
    return null;
}

// Los roles que muestran botón: activos y con un usuario de prueba. Solo id y nombre, nada más.
function roles_demo($usuarios, $roles) {
    $lista = [];
    foreach ($roles as $r) {
        if ($r['activo'] && usuario_demo($r['_id'], $usuarios) !== null) {
            $lista[] = ['_id' => $r['_id'], 'nombre' => $r['nombre']];
        }
    }
    return $lista;
}

// Decide un pedido de entrada demo: 403 si el modo demo está apagado, 404 si el rol no tiene usuario,
// 200 con el usuario que tiene que entrar por el login de siempre
function juzgar_pedido_demo($modo_demo, $rol_id, $usuarios) {
    if ($modo_demo !== true) {
        return ['codigo' => 403, 'usuario' => null];
    }
    $usuario = usuario_demo((string) $rol_id, $usuarios);
    return $usuario === null ? ['codigo' => 404, 'usuario' => null] : ['codigo' => 200, 'usuario' => $usuario];
}
