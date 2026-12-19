<?php
// CU-22 · Recuperar acceso por fuera del sistema (RF-99, RN-38, RN-39, RNF-33).
// Lo corre SOLO el desarrollador, con acceso al hosting y la autorización del propietario.
// Sirve solo para las cuentas del R01 (propietario) y del R14 (administrador del sistema).
//
// Uso, desde la terminal:
//   C:\xampp\php\php.exe herramientas\recuperar_acceso.php --usuario=admin --accion=desbloqueo
//       --pedido_por="..." --autorizado_por="..." --hecho_por="..."
//   --accion=recuperacion  además asigna una clave provisoria que se cambia en el primer ingreso.
// Sin los tres datos de la autorización, no hace nada (Diccionario 7.5: "sin autorizado_por, el script no corre").

require __DIR__ . '/../public_html/api/datos/coleccion.php';
require __DIR__ . '/../public_html/api/usuarios_reglas.php';

$opciones = getopt('', ['usuario:', 'accion:', 'pedido_por:', 'autorizado_por:', 'hecho_por:']);
$faltan = [];
foreach (['usuario', 'accion', 'pedido_por', 'autorizado_por', 'hecho_por'] as $dato) {
    if (trim($opciones[$dato] ?? '') === '') {
        $faltan[] = "--$dato";
    }
}
if (count($faltan) > 0) {
    fwrite(STDERR, "No se hizo nada. Falta: " . implode(', ', $faltan) . ".\n"
        . "La recuperación necesita quién la pidió, el propietario que la autorizó y quién la hace (RN-38).\n");
    exit(1);
}
if (!in_array($opciones['accion'], ['desbloqueo', 'recuperacion'], true)) {
    fwrite(STDERR, "No se hizo nada. La acción tiene que ser desbloqueo o recuperacion.\n");
    exit(1);
}

$usuario = null;
foreach (leer_coleccion('usuarios') as $u) {
    if ($u['usuario'] === $opciones['usuario'] && $u['activo']) {
        $usuario = $u;
    }
}
if ($usuario === null) {
    fwrite(STDERR, "No se hizo nada. No existe el usuario activo {$opciones['usuario']}.\n");
    exit(1);
}
if (!in_array($usuario['rol_id'], ['R01', 'R14'], true)) {
    fwrite(STDERR, "No se hizo nada. La recuperación por fuera del sistema es solo para el propietario (R01) "
        . "y el administrador del sistema (R14); {$usuario['usuario']} es {$usuario['rol_id']} (RN-38).\n");
    exit(1);
}

$cambiado = $usuario;
$cambiado['bloqueado'] = false;
$cambiado['intentos_fallidos'] = 0;
$clave = null;
if ($opciones['accion'] === 'recuperacion') {
    $clave = generar_clave_provisoria();
    $cambiado['clave_hash'] = password_hash($clave, PASSWORD_DEFAULT);   // RNF-01
    $cambiado['debe_cambiar_clave'] = true;                              // RN-39
}

// Se guarda sin pasar por guardar_cambio(): esta acción no la hace un usuario del sistema,
// y su auditoría tiene que decir "script" con los tres responsables (RNF-33)
$resultado = con_bloqueo('usuarios', function () use ($cambiado) {
    $usuarios = leer_coleccion('usuarios');
    foreach ($usuarios as $i => $u) {
        if ($u['_id'] === $cambiado['_id']) {
            $cambiado['modificado'] = ['fecha_hora' => ahora(), 'usuario_id' => null];
            $cambiado['version'] = $u['version'] + 1;
            $usuarios[$i] = $cambiado;
            escribir_coleccion('usuarios', $usuarios);
            return [$u, $cambiado];
        }
    }
    return null;
});
[$antes, $despues] = diferencias($resultado[0], $resultado[1]);
registrar_auditoria('usuarios', $usuario['_id'], $opciones['accion'], null, $antes, $despues, [
    'via' => 'script', 'pedido_por' => $opciones['pedido_por'],
    'autorizado_por' => $opciones['autorizado_por'], 'hecho_por' => $opciones['hecho_por'],
]);

echo "Listo: {$usuario['usuario']} quedó desbloqueado.\n";
if ($clave !== null) {
    echo "Clave provisoria: $clave\nEntregásela en persona. Al entrar, el sistema le pide una clave nueva (RN-39).\n";
}
