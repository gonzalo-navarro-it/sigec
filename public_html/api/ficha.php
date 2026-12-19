<?php
// API de la ficha ADN y DEP (P04, CU-04). Responde en JSON.
//   GET  ficha.php?id=ANI-0512        la ficha según los permisos de quien la pide (RF-16)
//   POST ficha.php  { accion, id, version, ... }
//        accion: adn (RF-24, RN-15) · dep (RF-23) · publicar (marcar DEP pública) · registro (RF-25)
//                · vinculos (padre y madre: RF-18, RN-02, RN-03)

require_once __DIR__ . '/permisos.php';
require_once __DIR__ . '/datos/animales.php';
require_once __DIR__ . '/genetica_reglas.php';
require_once __DIR__ . '/consanguinidad_reglas.php';
require_once __DIR__ . '/acciones_reglas.php';

header('Content-Type: application/json; charset=utf-8');

function responder($codigo, $datos) {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Ver la ficha: hace falta acceso a Animales (C = comercial acotado también entra)
    $quien = exigir_permiso('animales', ['T', 'E', 'L', 'A', 'C']);
    $animal = buscar_por_id(leer_coleccion('animales'), $_GET['id'] ?? '');
    if ($animal === null) {
        responder(404, ['ok' => false, 'mensaje' => 'No existe ese animal.']);
    }
    $letra = $quien['rol']['permisos']['genealogia'] ?? '-';
    $puede_editar = juzgar_edicion_genetica($_SESSION, leer_coleccion('usuarios'), leer_coleccion('roles'), time())['ok'];
    $ficha = armar_ficha($animal, leer_coleccion('animales'), leer_coleccion('especies'),
                         leer_coleccion('establecimientos'), $letra, $puede_editar);

    // Ver ADN y DEP completos es una consulta de datos confidenciales (RNF-10)
    if ($ficha['nivel_genetica'] === 'completa') {
        $ficha['consanguinidad_calculada'] = consanguinidad_animal($animal['_id'], leer_coleccion('animales'));   // RF-21
        registrar_auditoria('animales', $animal['_id'], 'consulta', $quien['usuario']['_id']);
    }
    responder(200, ['ok' => true, 'ficha' => $ficha]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quien = exigir_edicion_genetica();   // solo el genetista (RF-23 a RF-25), controlado en el servidor
    $datos = json_decode(file_get_contents('php://input'), true);
    if (!is_array($datos) || !is_string($datos['id'] ?? null) || !is_int($datos['version'] ?? null)) {
        responder(400, ['ok' => false, 'mensaje' => 'Los datos no llegaron bien. Probá de nuevo.']);
    }
    $hoy = date('Y-m-d');
    $aplicar = [
        'adn'      => fn($animal) => aplicar_adn($animal, $datos, $hoy),
        'dep'      => fn($animal) => aplicar_dep($animal, $datos, $hoy),
        'publicar' => fn($animal) => aplicar_publicar_dep($animal, $datos),
        'registro' => fn($animal) => aplicar_registro($animal, $datos),
        'vinculos' => fn($animal) => ['errores' => ($v = aplicar_vinculos($animal, $datos, leer_coleccion('animales')))[0], 'animal' => $v[1]],
    ][$datos['accion'] ?? ''] ?? null;
    if ($aplicar === null) {
        responder(400, ['ok' => false, 'mensaje' => 'Acción desconocida.']);
    }

    $resultado = cambiar_animal($datos['id'], $datos['version'], $quien['usuario']['_id'], $aplicar);
    if (!$resultado['ok']) {
        $conflicto = strpos($resultado['errores'][0], 'Otro usuario') === 0;
        responder($conflicto ? 409 : 422, ['ok' => false, 'mensaje' => 'No se guardó.', 'errores' => $resultado['errores']]);
    }
    responder(200, ['ok' => true, 'version' => $resultado['documento']['version'], 'avisos' => $resultado['avisos']]);
}

responder(405, ['ok' => false, 'mensaje' => 'Método no permitido.']);
