<?php
// Pruebas automáticas del control de sesión y permisos (public_html/api/permisos.php).
// Se corre desde la terminal: C:\xampp\php\php.exe pruebas\probar_permisos.php
// Prueba al "juez" con usuarios y roles inventados acá mismo: no lee ni escribe sigec_datos/.

require __DIR__ . '/ayudantes.php';
carpeta_de_prueba('permisos');
require __DIR__ . '/../public_html/api/permisos.php';

// Roles de prueba, con las letras de la matriz del DERS 3.4 en los módulos que se usan
function rol($id, $animales, $finanzas) {
    return ['_id' => $id, 'activo' => true, 'permisos' => ['animales' => $animales, 'finanzas' => $finanzas]];
}
$roles = [
    rol('R01', 'A', 'A'), rol('R03', '-', 'T'), rol('R06', 'E', '-'), rol('R09', 'T', '-'),
    rol('R10', 'E', '-'), rol('R11', 'E', '-'), rol('R15', 'L', 'L'),
];

// Usuarios de prueba
function usuario($id, $rol_id, $extra = []) {
    return array_merge(['_id' => $id, 'rol_id' => $rol_id, 'activo' => true, 'bloqueado' => false,
                        'debe_cambiar_clave' => false, 'vence' => null], $extra);
}
$usuarios = [
    usuario('USR-0001', 'R01'), usuario('USR-0003', 'R03'), usuario('USR-0006', 'R06'),
    usuario('USR-0009', 'R09'), usuario('USR-0010', 'R10'), usuario('USR-0011', 'R11'),
    usuario('USR-0015', 'R15'),
    usuario('USR-0020', 'R11', ['bloqueado' => true]),
    usuario('USR-0021', 'R11', ['activo' => false]),
    usuario('USR-0022', 'R11', ['debe_cambiar_clave' => true]),
    usuario('USR-0023', 'R11', ['vence' => '2026-01-31']),
    ['_id' => 'USR-0024', 'rol_id' => 'R11', 'activo' => true, 'bloqueado' => false, 'vence' => null], // sin el campo debe_cambiar_clave
];

$ahora = strtotime('2026-11-10 10:00');
function sesion($usuario_id, $segundos_sin_uso = 60) {
    global $ahora;
    return ['usuario_id' => $usuario_id, 'ultimo_uso' => $ahora - $segundos_sin_uso];
}
function leer_animales($usuario_id, $segundos = 60) {
    global $usuarios, $roles, $ahora;
    return juzgar_permiso(sesion($usuario_id, $segundos), $usuarios, $roles, $ahora, 'animales', ['T', 'E', 'L', 'A']);
}
function alta($usuario_id) {
    global $usuarios, $roles, $ahora;
    return juzgar_alta_animal(sesion($usuario_id), $usuarios, $roles, $ahora);
}

// --- Sesión (RNF-07) ---
$r = juzgar_permiso([], $usuarios, $roles, $ahora, 'animales', ['L']);
revisar(1, 'Sin sesión: rechaza con 401', !$r['ok'] && $r['codigo'] === 401);

$r = leer_animales('USR-0011', 1801);
revisar(2, 'Con 30 minutos y 1 segundo sin uso: la sesión vence y se cierra',
    !$r['ok'] && $r['codigo'] === 401 && $r['cerrar_sesion']);

$r = leer_animales('USR-0011', 1800);
revisar(3, 'Con 30 minutos justos sin uso: todavía deja pasar', $r['ok']);

// --- Estado del usuario ---
$r = leer_animales('USR-0020');
revisar(4, 'Usuario bloqueado: rechaza y cierra la sesión', !$r['ok'] && $r['cerrar_sesion']);

$r = leer_animales('USR-0021');
revisar(5, 'Usuario dado de baja: rechaza', !$r['ok']);

$r = leer_animales('USR-0023');
revisar(6, 'Acceso temporal vencido (RF-06): rechaza', !$r['ok']);

$r = leer_animales('USR-0022');
revisar(7, 'Clave provisoria sin cambiar (RN-39): rechaza y pide cambiarla',
    !$r['ok'] && $r['codigo'] === 403 && strpos($r['mensaje'], 'clave provisoria') !== false);

$r = leer_animales('USR-0024');
revisar(8, 'Usuario viejo sin el campo debe_cambiar_clave: lo toma como false y deja pasar', $r['ok']);

// --- Letra del módulo (RN-01) ---
$r = leer_animales('USR-0003');
revisar(9, 'Finanzas (R03, "-" en animales): sin acceso con 403', !$r['ok'] && $r['codigo'] === 403);

$r = leer_animales('USR-0011');
revisar(10, 'Genetista (R11, "E" en animales): deja pasar y devuelve la letra E', $r['ok'] && $r['letra'] === 'E');

$r = juzgar_permiso(sesion('USR-0015'), $usuarios, $roles, $ahora, 'animales', ['T', 'E']);
revisar(11, 'Administrador general (R15, "L"): no puede editar animales', !$r['ok']);

$r = juzgar_permiso(sesion('USR-0011'), $usuarios, $roles, $ahora, 'modulo_inventado', ['L']);
revisar(12, 'Un módulo que el rol no tiene: sin acceso', !$r['ok']);

// --- Alta de animales: T o E y además R09 o R11 (RF-08) ---
revisar(13, 'Encargado de campo (R09, "T"): puede dar de alta', alta('USR-0009')['ok']);
revisar(14, 'Genetista (R11, "E"): puede dar de alta', alta('USR-0011')['ok']);
revisar(15, 'Operario (R10, "E"): NO puede dar de alta', !alta('USR-0010')['ok']);
revisar(16, 'Veterinario (R06, "E"): NO puede dar de alta', !alta('USR-0006')['ok']);
revisar(17, 'Propietario (R01, "A"): NO puede dar de alta', !alta('USR-0001')['ok']);

// --- El rol sale del archivo, no de la sesión ---
$sesion_trucha = sesion('USR-0010') + ['rol_id' => 'R11'];   // la sesión dice R11, el archivo dice R10
$r = juzgar_alta_animal($sesion_trucha, $usuarios, $roles, $ahora);
revisar(18, 'Si la sesión dice R11 pero el usuario es R10 en el archivo: manda el archivo y rechaza', !$r['ok']);

// --- Con la matriz real: solo R09 y R11 pueden dar de alta (lectura, no modifica nada) ---
$roles_reales = json_decode(file_get_contents(__DIR__ . '/../sigec_datos/colecciones/roles.json'), true);
$pueden = [];
foreach ($roles_reales as $rol_real) {
    $u = [usuario('USR-9999', $rol_real['_id'])];
    if (juzgar_alta_animal(sesion('USR-9999'), $u, $roles_reales, $ahora)['ok']) {
        $pueden[] = $rol_real['_id'];
    }
}
revisar(19, 'Con roles.json real, de los 15 roles solo pueden dar de alta: ' . implode(', ', $pueden),
    $pueden === ['R09', 'R11']);

terminar();
