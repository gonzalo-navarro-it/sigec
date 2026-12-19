<?php
// Exportar a planilla (P15, CU-19; RF-86, RF-96, RNF-27, RN-19).
//   GET exportar.php?c=animales                    qué hojas puede bajar este rol (JSON)
//   GET exportar.php?c=animales&hoja=DEP           baja la hoja como .csv
//   GET exportar.php?r=pesadas[&hoja=principal]    baja un listado de registros (botón "Descargar CSV", RF-86)
// Cada rol exporta solo lo que puede ver; cada descarga queda en la auditoría como "exportacion".

require_once __DIR__ . '/permisos.php';
require_once __DIR__ . '/exportar_reglas.php';
require_once __DIR__ . '/datos/registros.php';

function no($codigo, $mensaje) {
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'mensaje' => $mensaje], JSON_UNESCAPED_UNICODE);
    exit;
}
function descargar($nombre, $encabezados, $filas, $quien, $coleccion) {
    registrar_auditoria($coleccion, $nombre, 'exportacion', $quien['usuario']['_id']);
    $archivo = preg_replace('/[^a-z0-9_.-]/i', '_', $nombre);
    if (($_GET['formato'] ?? 'csv') === 'xlsx') {   // M-8: lo mismo, en .xlsx (RF-96)
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $archivo . '.xlsx"');
        echo a_xlsx($encabezados, $filas, $nombre);
        exit;
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $archivo . '.csv"');
    echo a_csv($encabezados, $filas);
    exit;
}

$quien = exigir_permiso(null, []);
$rol = $quien['rol'];
$hoja = $_GET['hoja'] ?? null;

// ---------- animales (Diccionario §9.1) ----------
if (($_GET['c'] ?? '') === 'animales') {
    $letra_animales = $rol['permisos']['animales'] ?? '-';
    if (!in_array($letra_animales, ['T', 'E', 'L', 'A', 'C'], true)) {
        no(403, 'Sin acceso: tu rol no puede exportar animales.');   // finanzas: ni una hoja (RN-19)
    }
    $nivel = nivel_genetica($rol['permisos']['genealogia'] ?? '-');
    $hojas = hojas_animales($nivel);
    if ($hoja === null) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => true, 'hojas' => $hojas], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (!in_array($hoja, $hojas, true)) {
        no(403, 'Sin acceso: tu rol no puede exportar la hoja ' . $hoja . ' (RN-19).');
    }
    $animales = array_values(array_filter(leer_coleccion('animales'), fn($a) => $letra_animales !== 'C' || $a['en_venta']));
    [$encabezados, $filas] = hoja_animales($hoja, $animales, leer_coleccion('especies'), $nivel);
    descargar("animales_$hoja", $encabezados, $filas, $quien, 'animales');
}

// ---------- un listado de registros (RF-86) o su colección aplanada (RF-96) ----------
$clave = $_GET['r'] ?? '';
$config = configuracion_registros()[$clave] ?? null;
if ($config === null) {
    no(404, 'Ese listado no existe.');
}
if (!$config['leer']($rol)) {
    no(403, 'Sin acceso: tu rol no puede ver ni exportar este listado.');
}
$filas = listar_registro($config, $rol, $quien['usuario']['_id']);
$hojas = hojas_genericas($filas);
if ($hoja === 'lista') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => true, 'hojas' => array_keys($hojas)], JSON_UNESCAPED_UNICODE);
    exit;
}
$hoja = $hoja ?? 'principal';
if (!isset($hojas[$hoja])) {
    no(404, 'Esa hoja no existe.');
}
[$encabezados, $datos] = $hojas[$hoja];
descargar($clave . ($hoja === 'principal' ? '' : '_' . $hoja), $encabezados, $datos, $quien, $config['coleccion'] ?? $config['dentro'][0]);
