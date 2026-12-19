<?php
// API del registro de actividad (RF-07, RNF-10). Responde en JSON.
//   GET actividad.php?usuario=&coleccion=&accion=&desde=&hasta=     los últimos 200 que coinciden
// Lo ven el R14 (usuarios T) y el R01 (usuarios L, "registro de actividad").
// RN-30: el detalle de una colección que el rol no ve (por ejemplo finanzas o clonación para el R14)
// se muestra sin "antes" ni "después".

require_once __DIR__ . '/permisos.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'mensaje' => 'Método no permitido.'], JSON_UNESCAPED_UNICODE);
    exit;
}
$quien = exigir_permiso('usuarios', ['T', 'L'], ['R01', 'R14']);

// A qué módulo de la matriz (DERS 3.4) pertenece cada colección
const MODULO_DE_COLECCION = [
    'animales' => 'animales', 'especies' => 'animales', 'establecimientos' => 'campo', 'movimientos' => 'campo',
    'alimentacion' => 'campo', 'tareas' => 'campo', 'planes_cruzamiento' => 'genealogia', 'servicios' => 'reproduccion',
    'proyectos_clonacion' => 'clonacion', 'protocolos' => 'clonacion', 'tanques' => 'banco_genetico',
    'instalaciones' => 'banco_genetico', 'clientes' => 'comercial', 'proveedores' => 'comercial', 'ventas' => 'comercial',
    'finanzas' => 'finanzas', 'personal' => 'rrhh', 'usuarios' => 'usuarios', 'roles' => 'usuarios', 'documentos' => 'usuarios',
];

$filtro = fn($clave) => trim($_GET[$clave] ?? '');
$usuarios = leer_coleccion('usuarios');
$nombres = array_column($usuarios, 'usuario', '_id');
$lista = [];
foreach (array_reverse(leer_coleccion('auditoria')) as $r) {
    $nombre = $r['usuario_id'] === null ? ($r['hecho_por'] ?? 'público (catálogo)') : ($nombres[$r['usuario_id']] ?? $r['usuario_id']);
    if (($filtro('usuario') !== '' && stripos($nombre, $filtro('usuario')) === false)
        || ($filtro('coleccion') !== '' && $r['coleccion'] !== $filtro('coleccion'))
        || ($filtro('accion') !== '' && $r['accion'] !== $filtro('accion'))
        || ($filtro('desde') !== '' && substr($r['fecha_hora'], 0, 10) < $filtro('desde'))
        || ($filtro('hasta') !== '' && substr($r['fecha_hora'], 0, 10) > $filtro('hasta'))) {
        continue;
    }
    $modulo = MODULO_DE_COLECCION[$r['coleccion']] ?? null;
    $puede_ver = $modulo === null || ($quien['rol']['permisos'][$modulo] ?? '-') !== '-';
    $lista[] = [
        'fecha_hora' => $r['fecha_hora'], 'usuario' => $nombre, 'ip' => $r['ip'], 'coleccion' => $r['coleccion'],
        'documento_id' => $r['documento_id'], 'accion' => $r['accion'], 'via' => $r['via'], 'entrada' => $r['entrada'] ?? null,
        'antes' => $puede_ver ? $r['antes'] : null, 'despues' => $puede_ver ? $r['despues'] : null,
        'oculto' => !$puede_ver,
    ];
    if (count($lista) === 200) {
        break;
    }
}
echo json_encode(['ok' => true, 'registros' => $lista], JSON_UNESCAPED_UNICODE);
