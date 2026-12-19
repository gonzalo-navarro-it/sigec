<?php
// API de cruzamientos (P05, CU-05). Responde en JSON.
//   GET  planes.php?accion=calcular&macho_id=…&hembra_id=…   consanguinidad, composición y defectos (RF-21, RF-22, RF-26)
//   GET  planes.php?accion=lista                               planes guardados, con nombres
//   GET  planes.php?accion=candidatos                          machos y hembras activos para elegir
//   POST planes.php { accion: "crear", macho_id, hembra_id, justificacion }   (RF-27, RN-05) genetista
//   POST planes.php { accion: "decidir", id, version, decision }              (RF-28) gerencia

require_once __DIR__ . '/permisos.php';
require_once __DIR__ . '/consanguinidad_reglas.php';

header('Content-Type: application/json; charset=utf-8');

function responder($codigo, $datos) {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

const LETRAS_VER_PLANES = ['T', 'E', 'L', 'A'];   // genealogía (DERS 3.4)

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $accion = $_GET['accion'] ?? 'lista';
    $quien = exigir_permiso('genealogia', LETRAS_VER_PLANES);
    $animales = leer_coleccion('animales');

    if ($accion === 'calcular') {
        $evaluacion = evaluar_cruza($_GET['macho_id'] ?? '', $_GET['hembra_id'] ?? '', $animales);
        if (count($evaluacion['errores']) > 0) {
            responder(422, ['ok' => false, 'mensaje' => 'No se puede calcular esa cruza.', 'errores' => $evaluacion['errores']]);
        }
        registrar_auditoria('animales', $evaluacion['macho']['id'], 'consulta', $quien['usuario']['_id']);   // RNF-10
        responder(200, ['ok' => true, 'evaluacion' => $evaluacion, 'umbral' => SIGEC_UMBRAL_CONSANGUINIDAD]);
    }

    if ($accion === 'candidatos') {
        $lista = [];
        foreach ($animales as $animal) {
            if ($animal['activo']) {
                $lista[] = resumen_animal($animal) + ['origen' => $animal['origen']];
            }
        }
        responder(200, ['ok' => true, 'animales' => $lista]);
    }

    if ($accion === 'lista') {
        $planes = [];
        foreach (array_reverse(leer_coleccion('planes_cruzamiento')) as $plan) {
            $planes[] = $plan + [
                'macho_nombre'  => buscar_por_id($animales, $plan['macho_id'])['nombre'] ?? $plan['macho_id'],
                'hembra_nombre' => buscar_por_id($animales, $plan['hembra_id'])['nombre'] ?? $plan['hembra_id'],
            ];
        }
        $puede_crear = juzgar_permiso($_SESSION, leer_coleccion('usuarios'), leer_coleccion('roles'), time(), 'genealogia', ['T'], ['R11'])['ok'];
        responder(200, ['ok' => true, 'planes' => $planes, 'puede_crear' => $puede_crear,
                        'puede_decidir' => $quien['letra'] === 'A', 'umbral' => SIGEC_UMBRAL_CONSANGUINIDAD]);
    }
    responder(400, ['ok' => false, 'mensaje' => 'Acción desconocida.']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos = json_decode(file_get_contents('php://input'), true);
    if (!is_array($datos)) {
        responder(400, ['ok' => false, 'mensaje' => 'Los datos no llegaron bien. Probá de nuevo.']);
    }

    if (($datos['accion'] ?? '') === 'crear') {
        $quien = exigir_permiso('genealogia', ['T'], ['R11']);   // RF-27: el genetista arma el plan
        $animales = leer_coleccion('animales');
        $evaluacion = evaluar_cruza($datos['macho_id'] ?? '', $datos['hembra_id'] ?? '', $animales);
        if (count($evaluacion['errores']) > 0) {
            responder(422, ['ok' => false, 'mensaje' => 'No se guardó el plan.', 'errores' => $evaluacion['errores']]);
        }
        $armado = armar_plan($evaluacion, $datos['justificacion'] ?? '', $quien['usuario']['_id']);
        if (count($armado['errores']) > 0) {
            responder(422, ['ok' => false, 'mensaje' => 'No se guardó el plan.', 'errores' => $armado['errores']]);
        }
        $resultado = guardar_nuevo('planes_cruzamiento', 'PLA', $armado['plan'], $quien['usuario']['_id']);
        responder(201, ['ok' => true, 'plan' => $resultado['documento']]);
    }

    if (($datos['accion'] ?? '') === 'decidir') {
        $quien = exigir_permiso('genealogia', ['A']);   // RF-28: la gerencia (R01, R02) aprueba o rechaza
        $plan = buscar_por_id(leer_coleccion('planes_cruzamiento'), $datos['id'] ?? '');
        if ($plan === null) {
            responder(404, ['ok' => false, 'mensaje' => 'No existe ese plan.']);
        }
        if ($plan['version'] !== ($datos['version'] ?? null)) {
            responder(409, ['ok' => false, 'mensaje' => 'No se guardó.', 'errores' => ['Otro usuario cambió este plan. Volvé a cargar la lista.']]);
        }
        $decidido = decidir_plan($plan, $datos['decision'] ?? '', $quien['usuario']['_id']);
        if (count($decidido['errores']) > 0) {
            responder(422, ['ok' => false, 'mensaje' => 'No se guardó.', 'errores' => $decidido['errores']]);
        }
        $resultado = guardar_cambio('planes_cruzamiento', $decidido['plan'], $plan['version'], $quien['usuario']['_id']);
        if (!$resultado['ok']) {
            responder(409, ['ok' => false, 'mensaje' => 'No se guardó.', 'errores' => $resultado['errores']]);
        }
        responder(200, ['ok' => true, 'plan' => $resultado['documento']]);
    }
    responder(400, ['ok' => false, 'mensaje' => 'Acción desconocida.']);
}

responder(405, ['ok' => false, 'mensaje' => 'Método no permitido.']);
