<?php
// API de catálogos: especies (con razas, colores, categorías e identificaciones)
// y establecimientos (con potreros). Solo los activos. Responde en JSON.
//   GET catalogos.php

require_once __DIR__ . '/permisos.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'mensaje' => 'Método no permitido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

exigir_permiso('animales', ['T', 'E', 'L', 'A']);

$solo_activos = function ($documentos) {
    return array_values(array_filter($documentos, fn($documento) => $documento['activo']));
};

echo json_encode([
    'ok'               => true,
    'especies'         => $solo_activos(leer_coleccion('especies')),
    'establecimientos' => $solo_activos(leer_coleccion('establecimientos')),
], JSON_UNESCAPED_UNICODE);
