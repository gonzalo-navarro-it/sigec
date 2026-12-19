<?php
// API de las acciones con flujo propio (P06, P08, P09, P11). Responde en JSON.
//   GET  acciones.php?a=historial&animal_id=…   historial de traslados y alimentación (RF-98)
//   GET  acciones.php?a=vencimientos&dias=30    vencimientos sanitarios (RF-59)
//   GET  acciones.php?a=cuentas                 cuentas corrientes de clientes (RF-80)
//   POST acciones.php { a: baja | identificar | prenez | parto | decidir_proyecto | etapa | nacimiento_clon
//                       | venta | pago | potrero, id, version, ... }
// Cada acción controla su permiso en el servidor (RN-01): la letra del módulo y, si el RF lo nombra, el rol.

require_once __DIR__ . '/permisos.php';
require_once __DIR__ . '/datos/acciones.php';

header('Content-Type: application/json; charset=utf-8');

function responder($codigo, $datos) {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}
function resultado($r) {
    if (!$r['ok']) {
        $conflicto = strpos($r['errores'][0] ?? '', 'cambió') !== false;
        responder($conflicto ? 409 : 422, ['ok' => false, 'mensaje' => 'No se guardó.', 'errores' => $r['errores']]);
    }
    unset($r['documento']);
    responder(200, $r);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $a = $_GET['a'] ?? '';
    if ($a === 'historial') {
        exigir_permiso('animales', ['T', 'E', 'L', 'A', 'C']);
        responder(200, ['ok' => true, 'historial' => historial_animal($_GET['animal_id'] ?? '')]);
    }
    if ($a === 'vencimientos') {
        exigir_permiso('sanidad', ['T', 'E', 'L', 'A']);
        $dias = max(1, min(365, (int) ($_GET['dias'] ?? 30)));   // anticipación configurable (RF-59)
        responder(200, ['ok' => true, 'dias' => $dias, 'vencimientos' => vencimientos_sanitarios($dias)]);
    }
    if ($a === 'cuentas') {
        $quien = exigir_permiso('finanzas', ['T', 'E', 'L', 'A']);
        responder(200, ['ok' => true, 'cuentas' => cuentas_corrientes(), 'puede_cobrar' => $quien['letra'] === 'T']);
    }
    responder(400, ['ok' => false, 'mensaje' => 'Acción desconocida.']);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(405, ['ok' => false, 'mensaje' => 'Método no permitido.']);
}
$d = json_decode(file_get_contents('php://input'), true);
if (!is_array($d)) {
    responder(400, ['ok' => false, 'mensaje' => 'Los datos no llegaron bien. Probá de nuevo.']);
}
$id = $d['id'] ?? '';
$version = $d['version'] ?? null;

switch ($d['a'] ?? '') {
    case 'baja':              // RF-14: el encargado de campo (la venta, por P11)
        $q = exigir_permiso('animales', ['T'], ['R09']);
        resultado(accion_baja($id, $version, $d, $q['usuario']['_id']));
    case 'identificar':       // RF-13, RN-20
        $q = exigir_permiso('animales', ['T', 'E'], ['R09']);
        resultado(accion_identificar($id, $version, $d, $q['usuario']['_id']));
    case 'prenez':            // RF-31: el veterinario
        $q = exigir_permiso('reproduccion', ['T', 'E'], ['R06']);
        resultado(accion_prenez($id, $version, $d, $q['usuario']['_id']));
    case 'parto':             // RF-32: encargado de campo y veterinario
        $q = exigir_permiso('reproduccion', ['T', 'E'], ['R06', 'R09']);
        resultado(accion_parto($id, $version, $d, $q['usuario']['_id']));
    case 'decidir_proyecto':  // RF-36: la gerencia
        $q = exigir_permiso('clonacion', ['A']);
        resultado(accion_decidir_proyecto($id, $version, $d['decision'] ?? '', $q['usuario']['_id']));
    case 'etapa':             // RF-37: quienes trabajan en clonación
        $q = exigir_permiso('clonacion', ['T', 'E']);
        resultado(accion_etapa($id, $version, $d, $q['usuario']['_id']));
    case 'nacimiento_clon':   // RF-44: veterinario (E) y encargado de campo (N)
        $q = exigir_permiso('clonacion', ['E', 'N'], ['R06', 'R09']);
        resultado(accion_nacimiento_clon($id, $version, $d, $q['usuario']['_id']));
    case 'venta':             // RF-75: el comercial
        $q = exigir_permiso('comercial', ['T'], ['R04']);
        resultado(accion_venta($d, $q['usuario']['_id']));
    case 'potrero':           // RF-64: el ingeniero agrónomo y el encargado de campo
        $q = exigir_permiso('campo', ['T'], ['R09', 'R13']);
        resultado(accion_potrero($id, $version, $d, $q['usuario']['_id']));
    case 'pago':              // RF-80: finanzas
        $q = exigir_permiso('finanzas', ['T']);
        resultado(accion_pago($id, $version, $d, $q['usuario']['_id']));
}
responder(400, ['ok' => false, 'mensaje' => 'Acción desconocida.']);
