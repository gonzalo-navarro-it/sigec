<?php
// Reglas de usuarios (P02 del R14, CU-02): RF-03, RF-05, RF-06, RN-30, RN-37, RN-39, RNF-01, RNF-02.
// Funciones "puras": reciben los datos y devuelven el resultado; no leen ni escriben archivos.

require_once __DIR__ . '/animales_reglas.php';   // texto_limpio, es_fecha_valida, buscar_por_id

const SIGEC_LARGO_MINIMO_CLAVE = 8;                       // RF-03
const SIGEC_NIVELES_DOBLE_FACTOR = ['N3-C', 'N4', 'N5', 'N6'];  // RNF-02
const SIGEC_LETRAS_CLAVE = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';

// Una clave provisoria al azar (la ve una sola vez quien la entrega; se guarda con hash)
function generar_clave_provisoria() {
    $clave = '';
    for ($i = 0; $i < 10; $i++) {
        $clave .= SIGEC_LETRAS_CLAVE[random_int(0, strlen(SIGEC_LETRAS_CLAVE) - 1)];
    }
    return $clave;
}

// RF-03: la clave nueva tiene al menos 8 caracteres, se escribe dos veces igual y no repite la actual
function validar_clave_nueva($usuario, $actual, $nueva, $repetida) {
    $errores = [];
    if (!password_verify((string) $actual, $usuario['clave_hash'])) {
        $errores[] = 'La clave actual no es correcta.';
    }
    if (mb_strlen((string) $nueva) < SIGEC_LARGO_MINIMO_CLAVE) {
        $errores[] = 'La clave nueva tiene que tener al menos ' . SIGEC_LARGO_MINIMO_CLAVE . ' caracteres (RF-03).';
    }
    if ($nueva !== $repetida) {
        $errores[] = 'Las dos claves nuevas no coinciden.';
    }
    if ($nueva === $actual) {
        $errores[] = 'La clave nueva tiene que ser distinta de la actual.';
    }
    return $errores;
}

// Lo que se puede mostrar de un usuario: nunca el hash de la clave
function usuario_publico($usuario, $roles) {
    $rol = buscar_por_id($roles, $usuario['rol_id']);
    return [
        '_id' => $usuario['_id'], 'usuario' => $usuario['usuario'], 'rol_id' => $usuario['rol_id'],
        'rol' => $rol['nombre'] ?? $usuario['rol_id'], 'activo' => $usuario['activo'], 'bloqueado' => $usuario['bloqueado'],
        'intentos_fallidos' => $usuario['intentos_fallidos'], 'vence' => $usuario['vence'] ?? null,
        'doble_factor' => $usuario['doble_factor'], 'debe_cambiar_clave' => !empty($usuario['debe_cambiar_clave']),
        'version' => $usuario['version'],
    ];
}

// RF-05: alta de un usuario con su rol. Devuelve ['errores', 'usuario' (documento sin _id), 'clave' (provisoria)]
function armar_usuario_nuevo($datos, $usuarios, $roles, $hoy) {
    $errores = [];
    $nombre = strtolower(texto_limpio($datos['usuario'] ?? ''));
    if (!preg_match('/^[a-z0-9._-]{3,30}$/', $nombre)) {
        $errores[] = 'El usuario va de 3 a 30 letras sin tildes, números, punto, guion o guion bajo.';
    }
    foreach ($usuarios as $u) {
        if ($u['usuario'] === $nombre) {
            $errores[] = "El usuario $nombre ya existe (RN-31).";
        }
    }
    $rol = buscar_por_id($roles, $datos['rol_id'] ?? '');
    if ($rol === null || !$rol['activo']) {
        $errores[] = 'Elegí un rol que exista (RN-33).';
    }
    $vence = texto_limpio($datos['vence'] ?? '');
    if ($vence !== '' && (!es_fecha_valida($vence) || $vence < $hoy)) {
        $errores[] = 'El vencimiento tiene que ser una fecha de hoy en adelante (RF-06).';
    }
    if (count($errores) > 0) {
        return ['errores' => $errores, 'usuario' => null, 'clave' => null];
    }
    $clave = generar_clave_provisoria();
    return ['errores' => [], 'clave' => $clave, 'usuario' => [
        'usuario'            => $nombre,
        'clave_hash'         => password_hash($clave, PASSWORD_DEFAULT),   // RNF-01
        'rol_id'             => $rol['_id'],
        'empleado_id'        => null,
        'doble_factor'       => in_array($rol['nivel'], SIGEC_NIVELES_DOBLE_FACTOR, true),   // RNF-02
        'intentos_fallidos'  => 0,
        'bloqueado'          => false,
        'debe_cambiar_clave' => true,   // la clave provisoria se cambia en el primer ingreso (RN-39)
        'vence'              => $vence === '' ? null : $vence,
    ]];
}

// RN-37: a un R14 bloqueado solo lo desbloquea el R01; al resto, el R14
function puede_desbloquear($rol_de_quien, $usuario_bloqueado) {
    return $usuario_bloqueado['rol_id'] === 'R14' ? $rol_de_quien === 'R01' : $rol_de_quien === 'R14';
}

// Cambios sobre un usuario. $accion: desbloquear, rol, activo, vence, restablecer_clave.
// Devuelve ['errores', 'usuario' (cambiado), 'clave' (solo al restablecer)]
function aplicar_cambio_usuario($usuario, $accion, $datos, $roles, $quien, $hoy) {
    $no = fn($mensaje) => ['errores' => [$mensaje], 'usuario' => null, 'clave' => null];
    $rol_de_quien = $quien['rol_id'];

    if ($accion === 'desbloquear') {
        if (!puede_desbloquear($rol_de_quien, $usuario)) {
            return $no($usuario['rol_id'] === 'R14'
                ? 'Al administrador del sistema solo lo desbloquea el propietario (RN-37).'
                : 'Solo el administrador del sistema desbloquea cuentas.');
        }
        $usuario['bloqueado'] = false;
        $usuario['intentos_fallidos'] = 0;
        return ['errores' => [], 'usuario' => $usuario, 'clave' => null];
    }

    // El resto lo hace solo el administrador del sistema (RF-05)
    if ($rol_de_quien !== 'R14') {
        return $no('Solo el administrador del sistema modifica usuarios.');
    }
    if ($usuario['_id'] === $quien['_id'] && in_array($accion, ['rol', 'activo'], true)) {
        return $no('No podés cambiar tu propio rol ni desactivarte: pedíselo al propietario.');
    }
    if ($accion === 'rol') {
        $rol = buscar_por_id($roles, $datos['rol_id'] ?? '');
        if ($rol === null || !$rol['activo']) {
            return $no('Elegí un rol que exista (RN-33).');
        }
        $usuario['rol_id'] = $rol['_id'];
        $usuario['doble_factor'] = in_array($rol['nivel'], SIGEC_NIVELES_DOBLE_FACTOR, true);
    } elseif ($accion === 'activo') {
        $usuario['activo'] = ($datos['activo'] ?? null) === true;   // desactivar = baja lógica (RN-21)
    } elseif ($accion === 'vence') {
        $vence = texto_limpio($datos['vence'] ?? '');
        if ($vence !== '' && (!es_fecha_valida($vence) || $vence < $hoy)) {
            return $no('El vencimiento tiene que ser una fecha de hoy en adelante (RF-06).');
        }
        $usuario['vence'] = $vence === '' ? null : $vence;
    } elseif ($accion === 'restablecer_clave') {
        $clave = generar_clave_provisoria();
        $usuario['clave_hash'] = password_hash($clave, PASSWORD_DEFAULT);
        $usuario['debe_cambiar_clave'] = true;   // RN-39
        return ['errores' => [], 'usuario' => $usuario, 'clave' => $clave];
    } else {
        return $no('Acción desconocida.');
    }
    return ['errores' => [], 'usuario' => $usuario, 'clave' => null];
}
