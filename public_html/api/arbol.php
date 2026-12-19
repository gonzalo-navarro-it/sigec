<?php
// API del árbol genealógico (P03, CU-03). Responde en JSON.
//   GET arbol.php?id=ANI-0512&generaciones=3    (3 a 5; la vista pública, siempre 3)

require_once __DIR__ . '/permisos.php';
require_once __DIR__ . '/arbol_reglas.php';
require_once __DIR__ . '/genetica_reglas.php';
require_once __DIR__ . '/consanguinidad_reglas.php';

header('Content-Type: application/json; charset=utf-8');

function responder($codigo, $datos) {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responder(405, ['ok' => false, 'mensaje' => 'Método no permitido.']);
}

// Hace falta alguna letra en genealogía (DERS 3.4); finanzas no tiene (RN-19)
$quien = exigir_permiso('genealogia', ['T', 'E', 'L', 'A', 'N', 'P', 'C']);
$nivel = nivel_genetica($quien['letra']);

$animales = leer_coleccion('animales');
$animal = buscar_por_id($animales, $_GET['id'] ?? '');
if ($animal === null) {
    responder(404, ['ok' => false, 'mensaje' => 'No existe ese animal.']);
}

$generaciones = generaciones_pedidas($_GET['generaciones'] ?? 3, $nivel);
$respuesta = [
    'ok' => true,
    'nivel' => $nivel,
    'generaciones' => $generaciones,
    'arbol' => armar_arbol($animales, $animal['_id'], $generaciones),
];

// Panel derecho (Prototipo P03): solo en la vista completa
if ($nivel === 'completa') {
    $respuesta['panel'] = [
        'consanguinidad'     => $animal['consanguinidad'] ?? null,
        'consanguinidad_calculada' => consanguinidad_animal($animal['_id'], $animales),   // RF-21
        'composicion_racial' => $animal['composicion_racial'] ?? [],
        'defectos'           => $animal['defectos'] ?? [],
        'raza'               => $animal['raza_id'],
    ];
    registrar_auditoria('animales', $animal['_id'], 'consulta', $quien['usuario']['_id']);   // RNF-10
}
responder(200, $respuesta);
