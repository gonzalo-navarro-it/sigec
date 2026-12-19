<?php
// API de animales (capa de lógica). Responde siempre en JSON.
//   GET  animales.php?accion=buscar&texto=512          busca por identificación o nombre (RF-17)
//   GET  animales.php?accion=candidatos&especie_id=…    animales activos de una especie, para elegir
//                                                       padre, madre o donante en el alta
//   POST animales.php  (cuerpo JSON con los datos)      alta de un animal (RF-08)

require_once __DIR__ . '/permisos.php';
require_once __DIR__ . '/datos/animales.php';

header('Content-Type: application/json; charset=utf-8');

function responder($codigo, $datos) {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

$metodo = $_SERVER['REQUEST_METHOD'];

// ---------- Consultas ----------
if ($metodo === 'GET') {
    $accion = $_GET['accion'] ?? 'buscar';

    if ($accion === 'buscar') {
        exigir_permiso('animales', ['T', 'E', 'L', 'A', 'C']);   // C: el comercial busca lo que vende
        $texto = trim($_GET['texto'] ?? '');
        if ($texto === '') {
            responder(400, ['ok' => false, 'mensaje' => 'Escribí una caravana, RFID, microchip o nombre.']);
        }
        responder(200, ['ok' => true, 'animales' => buscar_animales(leer_coleccion('animales'), $texto)]);
    }

    if ($accion === 'candidatos') {
        exigir_alta_animal();
        $especie_id = $_GET['especie_id'] ?? '';
        $lista = [];
        foreach (leer_coleccion('animales') as $animal) {
            if ($animal['activo'] && $animal['especie_id'] === $especie_id) {
                $lista[] = resumen_animal($animal);
            }
        }
        responder(200, ['ok' => true, 'animales' => $lista]);
    }

    responder(400, ['ok' => false, 'mensaje' => 'Acción desconocida.']);
}

// ---------- Alta ----------
if ($metodo === 'POST') {
    $quien = exigir_alta_animal();   // solo R09 y R11 (RF-08), controlado en el servidor (RN-01)

    $datos = json_decode(file_get_contents('php://input'), true);
    if (!is_array($datos)) {
        responder(400, ['ok' => false, 'mensaje' => 'Los datos no llegaron bien. Probá de nuevo.']);
    }

    $resultado = dar_de_alta_animal($datos, $quien['usuario']['_id'], date('Y-m-d'), ($datos['confirmar_duplicado'] ?? false) === true);
    if (!$resultado['ok'] && isset($resultado['duplicados'])) {
        responder(409, ['ok' => false, 'mensaje' => $resultado['errores'][0], 'duplicados' => $resultado['duplicados']]);   // RF-10
    }
    if (!$resultado['ok']) {
        responder(422, ['ok' => false, 'mensaje' => 'No se guardó el animal.', 'errores' => $resultado['errores']]);
    }
    responder(201, ['ok' => true, 'animal' => resumen_animal($resultado['documento'])]);
}

responder(405, ['ok' => false, 'mensaje' => 'Método no permitido.']);
