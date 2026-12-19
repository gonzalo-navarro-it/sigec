<?php
// API única de los registros de P06 a P11 (la configuración está en registros_reglas.php). JSON.
//   GET  registros.php?r=pesadas[&animal_id=ANI-0512]   lista, opciones para el formulario y si puede cargar
//   POST registros.php { r: "pesadas", ...campos }       carga uno nuevo
// El permiso se controla acá, en el servidor, con las funciones leer/escribir de cada registro (RN-01).

require_once __DIR__ . '/permisos.php';
require_once __DIR__ . '/datos/registros.php';

header('Content-Type: application/json; charset=utf-8');

function responder($codigo, $datos) {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

$cuerpo = $_SERVER['REQUEST_METHOD'] === 'POST' ? json_decode(file_get_contents('php://input'), true) : null;
$clave = $_SERVER['REQUEST_METHOD'] === 'POST' ? ($cuerpo['r'] ?? '') : ($_GET['r'] ?? '');
$config = configuracion_registros()[$clave] ?? null;
if ($config === null) {
    responder(404, ['ok' => false, 'mensaje' => 'Ese registro no existe.']);
}
$quien = exigir_permiso(null, []);   // sesión válida; el permiso del registro se mira abajo
$rol = $quien['rol'];
$puede_leer = $config['leer']($rol);
$puede_escribir = $config['escribir']($rol);

// Opciones de los menús del formulario: solo las que pide este registro
function opciones_formulario($config, $ctx) {
    $tipos = array_column($config['campos'], 2);
    $o = [];
    if (array_intersect($tipos, ['animal', 'macho', 'hembra'])) {
        foreach ($ctx['animales'] as $a) {
            if ($a['activo']) {
                $o['animales'][] = ['id' => $a['_id'], 'nombre' => $a['nombre'], 'sexo' => $a['sexo'], 'especie_id' => $a['especie_id'],
                                    'ubicacion' => $a['ubicacion']['establecimiento_id'] . '/' . $a['ubicacion']['potrero_id']];
            }
        }
    }
    if (in_array('potrero', $tipos, true)) {
        foreach ($ctx['establecimientos'] as $e) {
            foreach ($e['potreros'] as $p) {
                $o['potreros'][] = ['id' => $e['_id'] . '/' . $p['id'], 'nombre' => $e['nombre'] . ' · ' . $p['nombre']];
            }
        }
    }
    $lista = fn($docs, $campo) => array_values(array_map(fn($d) => ['id' => $d['_id'], 'nombre' => $d[$campo]], array_filter($docs, fn($d) => $d['activo'])));
    if (in_array('rol', $tipos, true)) {
        $o['roles'] = array_map(fn($r) => ['id' => $r['id'], 'nombre' => $r['id'] . ' · ' . $r['nombre']], $lista($ctx['roles'], 'nombre'));
    }
    if (in_array('usuario', $tipos, true)) {
        $o['usuarios'] = $lista($ctx['usuarios'], 'usuario');
    }
    foreach (['proveedor' => 'proveedores', 'instalacion' => 'instalaciones', 'tanque' => 'tanques', 'cliente' => 'clientes'] as $tipo => $coleccion) {
        if (in_array($tipo, $tipos, true)) {
            $o[$coleccion] = $lista($ctx[$coleccion], 'nombre');
        }
    }
    if (in_array('item', $tipos, true)) {
        foreach ($ctx['tanques'] as $t) {
            foreach ($t['items'] ?? [] as $i) {
                if ($i['stock'] > 0 && $i['tipo'] !== 'linea_celular') {
                    $donante = buscar_por_id($ctx['animales'], $i['animal_id'])['nombre'] ?? $i['animal_id'];
                    $o['items'][] = ['id' => $i['id'], 'nombre' => textoItem($i, $donante, $t['nombre'])];
                }
            }
        }
    }
    return $o;
}
function textoItem($i, $donante, $tanque) {
    return ucfirst(str_replace('_', ' ', $i['tipo'])) . " de $donante · $tanque {$i['canastilla']}-{$i['posicion']} · stock {$i['stock']}";
}

// ---------- Listar ----------
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!$puede_leer) {
        responder(403, ['ok' => false, 'mensaje' => 'Sin acceso: tu rol no tiene permiso para esto.']);
    }
    $ctx = contexto_registros($quien['usuario']['_id']);
    $filas = listar_registro($config, $rol, $quien['usuario']['_id'], $_GET['animal_id'] ?? '');
    responder(200, ['ok' => true, 'titulo' => $config['titulo'], 'pantalla' => $config['pantalla'], 'requisitos' => $config['requisitos'],
                    'campos' => $config['campos'], 'puede_escribir' => $puede_escribir, 'filas' => $filas,
                    'opciones' => $puede_escribir ? opciones_formulario($config, $ctx) : []]);
}

// ---------- Cargar ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$puede_escribir) {
        responder(403, ['ok' => false, 'mensaje' => 'Sin acceso: tu rol no puede cargar esto.']);
    }
    $r = guardar_registro($config, $cuerpo, $quien['usuario']['_id']);
    if (!$r['ok']) {
        responder(422, ['ok' => false, 'mensaje' => 'No se guardó.', 'errores' => $r['errores']]);
    }
    responder(201, $r);
}

responder(405, ['ok' => false, 'mensaje' => 'Método no permitido.']);
