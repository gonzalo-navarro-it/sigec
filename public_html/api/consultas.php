<?php
// API de consultas de clientes para Ventas (P11, CU-17 flujo alternativo). Responde en JSON.
//   GET  consultas.php                                 todas las consultas, las nuevas primero
//   POST consultas.php { cliente_id, version, indice, estado }   respondida o cerrada (solo R04)

require_once __DIR__ . '/permisos.php';
require_once __DIR__ . '/datos/coleccion.php';

header('Content-Type: application/json; charset=utf-8');

function responder($codigo, $datos) {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Comercial (T), finanzas (L) y la gerencia (A) ven las consultas; compras y stock (E) solo maneja proveedores
    $quien = exigir_permiso('comercial', ['T', 'L', 'A']);
    $animales = leer_coleccion('animales');
    $lista = [];
    foreach (leer_coleccion('clientes') as $cliente) {
        foreach ($cliente['consultas'] ?? [] as $indice => $c) {
            $lista[] = [
                'cliente_id' => $cliente['_id'], 'version' => $cliente['version'], 'indice' => $indice,
                'cliente' => $cliente['nombre'], 'contacto' => $cliente['contacto'],
                'fecha' => $c['fecha'], 'animal' => buscar_por_id($animales, $c['animal_id'])['nombre'] ?? $c['animal_id'],
                'animal_id' => $c['animal_id'], 'mensaje' => $c['mensaje'], 'estado' => $c['estado'],
            ];
        }
    }
    usort($lista, fn($a, $b) => [$a['estado'] !== 'nueva', $b['fecha']] <=> [$b['estado'] !== 'nueva', $a['fecha']]);
    registrar_auditoria('clientes', 'todos', 'consulta', $quien['usuario']['_id']);   // datos de clientes (RNF-10)
    responder(200, ['ok' => true, 'consultas' => $lista, 'puede_responder' => $quien['letra'] === 'T']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quien = exigir_permiso('comercial', ['T']);   // RF-72: administra clientes el comercial
    $datos = json_decode(file_get_contents('php://input'), true);
    $cliente = buscar_por_id(leer_coleccion('clientes'), $datos['cliente_id'] ?? '');
    $indice = $datos['indice'] ?? null;
    if ($cliente === null || !is_int($indice) || !isset($cliente['consultas'][$indice])) {
        responder(404, ['ok' => false, 'mensaje' => 'No existe esa consulta.']);
    }
    if (!in_array($datos['estado'] ?? '', ['nueva', 'respondida', 'cerrada'], true)) {
        responder(422, ['ok' => false, 'mensaje' => 'El estado tiene que ser nueva, respondida o cerrada.']);
    }
    $cliente['consultas'][$indice]['estado'] = $datos['estado'];
    $resultado = guardar_cambio('clientes', $cliente, $datos['version'] ?? null, $quien['usuario']['_id']);
    if (!$resultado['ok']) {
        responder(409, ['ok' => false, 'mensaje' => 'No se guardó.', 'errores' => $resultado['errores']]);
    }
    responder(200, ['ok' => true]);
}

responder(405, ['ok' => false, 'mensaje' => 'Método no permitido.']);
