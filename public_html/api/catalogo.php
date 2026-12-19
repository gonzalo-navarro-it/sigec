<?php
// API PÚBLICA del lado cliente (nivel N0: sin iniciar sesión). Responde en JSON.
//   GET  catalogo.php?accion=lista&categoria=toro&color=colorado     tarjetas en venta (P12, RF-73)
//   GET  catalogo.php?accion=ficha&id=ANI-0512                       ficha pública (P13)
//   POST catalogo.php { accion: "consultar", animal_id, nombre, cuit, telefono, email, localidad, mensaje }
//   POST catalogo.php { accion: "mi_consulta", cuit, codigo }        (P14)
// Solo devuelve datos públicos de animales EN VENTA: nunca internos, de laboratorio ni de clonación.

require_once __DIR__ . '/datos/clientes.php';

header('Content-Type: application/json; charset=utf-8');

function responder($codigo, $datos) {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

$hoy = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $animales = leer_coleccion('animales');
    $especies = leer_coleccion('especies');
    $accion = $_GET['accion'] ?? 'lista';

    if ($accion === 'lista') {
        $en_venta = filtrar_catalogo($animales, $_GET['categoria'] ?? '', $_GET['color'] ?? '');
        $todos = filtrar_catalogo($animales, '', '');
        responder(200, ['ok' => true,
            'animales'   => array_map(fn($a) => tarjeta_publica($a, $especies, $hoy), $en_venta),
            'categorias' => array_values(array_unique(array_column($todos, 'categoria'))),
            'colores'    => array_values(array_unique(array_column($todos, 'color'))),
        ]);
    }
    if ($accion === 'ficha') {
        $animal = buscar_por_id($animales, $_GET['id'] ?? '');
        if (!esta_en_venta($animal)) {
            responder(404, ['ok' => false, 'mensaje' => 'Ese animal no está en el catálogo.']);   // CP-42
        }
        responder(200, ['ok' => true, 'animal' => ficha_publica($animal, $animales, $especies, $hoy)]);
    }
    responder(400, ['ok' => false, 'mensaje' => 'Acción desconocida.']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos = json_decode(file_get_contents('php://input'), true);
    if (!is_array($datos)) {
        responder(400, ['ok' => false, 'mensaje' => 'Los datos no llegaron bien. Probá de nuevo.']);
    }

    if (($datos['accion'] ?? '') === 'consultar') {
        [$errores, $limpio] = validar_consulta($datos, leer_coleccion('animales'));
        if (count($errores) > 0) {
            responder(422, ['ok' => false, 'mensaje' => 'No se envió la consulta.', 'errores' => $errores]);
        }
        $resultado = registrar_consulta_cliente($limpio, $hoy);
        if (!$resultado['ok']) {
            responder(500, ['ok' => false, 'mensaje' => $resultado['errores'][0]]);
        }
        responder(201, ['ok' => true, 'codigo' => $resultado['codigo']]);
    }

    if (($datos['accion'] ?? '') === 'mi_consulta') {
        $cliente = cliente_por_codigo(leer_coleccion('clientes'), $datos['cuit'] ?? '', $datos['codigo'] ?? '');
        if ($cliente === null) {
            responder(404, ['ok' => false, 'mensaje' => 'No encontramos una consulta con ese CUIT y ese código.']);
        }
        responder(200, ['ok' => true, 'nombre' => $cliente['nombre'],
                        'consultas' => consultas_publicas($cliente, leer_coleccion('animales')),
                        'compras' => []]);   // las compras llegan con el módulo de ventas (P11)
    }
    responder(400, ['ok' => false, 'mensaje' => 'Acción desconocida.']);
}

responder(405, ['ok' => false, 'mensaje' => 'Método no permitido.']);
