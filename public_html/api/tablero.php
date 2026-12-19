<?php
// API del tablero gerencial (P02 de R01 y R02; RF-82) y del ranking por DEP (RF-84). JSON.
//   GET tablero.php                                       indicadores (R01, R02)
//   GET tablero.php?accion=ranking&caracteristica=peso_destete   reproductores ordenados por DEP (R01, R02, R11)

require_once __DIR__ . '/permisos.php';
require_once __DIR__ . '/genetica_reglas.php';

header('Content-Type: application/json; charset=utf-8');

function responder($codigo, $datos) {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

$animales = leer_coleccion('animales');

if (($_GET['accion'] ?? '') === 'ranking') {
    exigir_permiso('informes', ['L'], ['R01', 'R02', 'R11']);
    $caracteristica = $_GET['caracteristica'] ?? 'peso_destete';
    $ranking = [];
    foreach ($animales as $a) {
        if (!$a['activo']) {
            continue;
        }
        foreach (dep_actuales($a['dep'] ?? []) as $d) {
            if ($d['caracteristica'] === $caracteristica) {
                $ranking[] = ['id' => $a['_id'], 'nombre' => $a['nombre'], 'categoria' => $a['categoria'],
                              'valor' => $d['valor'], 'precision' => $d['precision'], 'fecha' => $d['fecha']];
            }
        }
    }
    usort($ranking, fn($x, $y) => $y['valor'] <=> $x['valor']);
    responder(200, ['ok' => true, 'caracteristica' => $caracteristica, 'ranking' => $ranking]);
}

exigir_permiso('informes', ['L'], ['R01', 'R02']);   // RF-82: el tablero es de la gerencia
$hace_un_anio = date('Y-m-d', strtotime('-1 year'));
$especies = leer_coleccion('especies');
$nombre_especie = array_column($especies, 'nombre', '_id');
$cuenta = function ($lista, $clave) {
    $c = [];
    foreach ($lista as $item) {
        $valor = $clave($item);
        $c[$valor] = ($c[$valor] ?? 0) + 1;
    }
    arsort($c);
    return $c;
};
$activos = array_values(array_filter($animales, fn($a) => $a['activo']));
$nombre_raza = function ($a) use ($especies) {
    foreach ($especies as $e) {
        foreach ($e['razas'] as $r) {
            if ($e['_id'] === $a['especie_id'] && $r['id'] === $a['raza_id']) {
                return $e['nombre'] . ' ' . $r['nombre'];
            }
        }
    }
    return $a['raza_id'];
};

$servicios = leer_coleccion('servicios');
$proyectos = leer_coleccion('proyectos_clonacion');
$ventas = array_filter(leer_coleccion('ventas'), fn($v) => $v['activo'] && $v['estado'] !== 'anulada' && $v['fecha'] >= $hace_un_anio);
$egresos = array_filter(leer_coleccion('finanzas'), fn($f) => $f['activo'] && $f['tipo'] === 'egreso' && $f['fecha'] >= $hace_un_anio);

responder(200, ['ok' => true, 'desde' => $hace_un_anio, 'indicadores' => [
    'stock_total'     => count($activos),
    'por_especie'     => $cuenta($activos, fn($a) => $nombre_especie[$a['especie_id']] ?? $a['especie_id']),
    'por_raza'        => $cuenta($activos, $nombre_raza),
    'por_categoria'   => $cuenta($activos, fn($a) => $a['categoria']),
    'por_origen'      => $cuenta($activos, fn($a) => $a['origen']),
    'en_venta'        => count(array_filter($activos, fn($a) => $a['en_venta'])),
    'nacimientos'     => count(array_filter($animales, fn($a) => $a['nacimiento']['fecha'] >= $hace_un_anio)),
    'mortandad'       => count(array_filter($animales, fn($a) => !$a['activo'] && ($a['estado'] ?? '') === 'muerto'
                                                             && ($a['baja']['fecha'] ?? '') >= $hace_un_anio)),
    'servicios'       => count($servicios),
    'prenadas'        => count(array_filter($servicios, fn($s) => ($s['prenez']['diagnostico'] ?? '') === 'prenada')),
    'clonacion'       => ['proyectos' => count($proyectos),
                          'en_curso' => count(array_filter($proyectos, fn($p) => $p['estado'] === 'en_curso')),
                          'clones_verificados' => array_sum(array_map(fn($p) => $p['resultado']['clones_verificados'] ?? 0, $proyectos))],
    'ventas'          => ['cantidad' => count($ventas), 'total' => array_sum(array_column($ventas, 'total'))],
    'costos'          => array_sum(array_column($egresos, 'importe')),
]]);
