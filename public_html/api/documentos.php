<?php
// API de la carpeta de documentos del proyecto (P02 del R15; RF-95, RN-34). Responde en JSON.
//   GET documentos.php             los documentos publicados
//   GET documentos.php?numero=1    el documento, convertido a HTML para leerlo sin salir del sistema
// Solo lectura: no hay POST. Los publica el analista con herramientas/publicar_documentos.php.

require_once __DIR__ . '/permisos.php';
require_once __DIR__ . '/markdown.php';

header('Content-Type: application/json; charset=utf-8');

function responder($codigo, $datos) {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responder(405, ['ok' => false, 'mensaje' => 'Sin acceso: los documentos son de solo lectura (RN-34).']);
}
// RF-95: la carpeta es del administrador general (R15), que tiene L en todo
$quien = exigir_permiso('informes', ['L'], ['R15']);

$documentos = array_values(array_filter(leer_coleccion('documentos'), fn($d) => $d['activo']));
usort($documentos, fn($a, $b) => $a['numero'] <=> $b['numero']);

if (!isset($_GET['numero'])) {
    responder(200, ['ok' => true, 'documentos' => array_map(fn($d) => [
        'numero' => $d['numero'], 'nombre' => $d['nombre'], 'version_documento' => $d['version_documento'], 'fecha' => $d['fecha'],
    ], $documentos)]);
}

foreach ($documentos as $d) {
    if ($d['numero'] === (int) $_GET['numero']) {
        // basename(): el nombre del archivo nunca puede salir de la carpeta docs/ (RNF-04)
        $ruta = SIGEC_CARPETA_DOCUMENTOS . basename($d['archivo']);
        if (!is_file($ruta)) {
            responder(404, ['ok' => false, 'mensaje' => 'El archivo de este documento no está.']);
        }
        registrar_auditoria('documentos', $d['_id'], 'consulta', $quien['usuario']['_id']);
        responder(200, ['ok' => true, 'documento' => [
            'numero' => $d['numero'], 'nombre' => $d['nombre'], 'version_documento' => $d['version_documento'],
            'fecha' => $d['fecha'], 'html' => markdown_a_html(file_get_contents($ruta)),
        ]]);
    }
}
responder(404, ['ok' => false, 'mensaje' => 'No existe ese documento.']);
