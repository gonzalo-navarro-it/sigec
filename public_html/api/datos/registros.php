<?php
// Capa de acceso a datos del motor de registros (P06 a P11): listar y guardar cualquiera de los
// registros de registros_reglas.php. La API (api/registros.php) solo controla el permiso y llama acá.

require_once __DIR__ . '/coleccion.php';
require_once __DIR__ . '/../registros_reglas.php';

// Todo lo que pueden necesitar las reglas
function contexto_registros($usuario_id) {
    return [
        'animales' => leer_coleccion('animales'), 'especies' => leer_coleccion('especies'),
        'establecimientos' => leer_coleccion('establecimientos'), 'instalaciones' => leer_coleccion('instalaciones'),
        'tanques' => leer_coleccion('tanques'), 'proveedores' => leer_coleccion('proveedores'),
        'clientes' => leer_coleccion('clientes'), 'roles' => leer_coleccion('roles'), 'usuarios' => leer_coleccion('usuarios'),
        'hoy' => date('Y-m-d'), 'usuario_id' => $usuario_id,
    ];
}

// Cambia un documento leyendo su versión actual; si otro guardó justo en el medio, reintenta (RNF-32)
function cambiar_con_reintento($coleccion, $id, $cambio, $usuario_id) {
    for ($intento = 0; $intento < 3; $intento++) {
        $actual = buscar_por_id(leer_coleccion($coleccion), $id);
        if ($actual === null) {
            return false;
        }
        if (guardar_cambio($coleccion, $cambio($actual), $actual['version'], $usuario_id)['ok']) {
            return true;
        }
    }
    return false;
}

// Las filas de un registro, con nombres en vez de ids para leer la tabla
function listar_registro($config, $rol, $usuario_id, $animal_filtro = '') {
    $filas = [];
    if (isset($config['coleccion'])) {
        foreach (leer_coleccion($config['coleccion']) as $doc) {
            if (!$doc['activo'] || ($animal_filtro !== '' && ($doc['animal_id'] ?? $doc['hembra_id'] ?? '') !== $animal_filtro)) {
                continue;
            }
            if (isset($config['filtrar']) && !$config['filtrar']($rol, $doc, $usuario_id)) {
                continue;
            }
            $filas[] = $doc;
        }
    } else {
        [$coleccion, $campo, $padre] = $config['dentro'];
        foreach (leer_coleccion($coleccion) as $doc) {
            if (!$doc['activo'] || ($animal_filtro !== '' && $doc['_id'] !== $animal_filtro)) {
                continue;
            }
            foreach ($doc[$campo] ?? [] as $item) {
                $filas[] = [$padre => $doc['_id'], '_padre' => $doc['nombre']] + $item;
            }
        }
    }
    $nombres = array_column(leer_coleccion('animales'), 'nombre', '_id');
    foreach ($filas as $i => $f) {
        foreach (['animal_id', 'hembra_id', 'macho_id', 'receptora_id', 'donante_id'] as $c) {
            if (!empty($f[$c])) {
                $filas[$i]['_' . $c] = $nombres[$f[$c]] ?? $f[$c];
            }
        }
    }
    usort($filas, fn($a, $b) => strcmp($b['fecha'] ?? $b['fecha_hora'] ?? $b['_id'] ?? '', $a['fecha'] ?? $a['fecha_hora'] ?? $a['_id'] ?? ''));
    return $filas;
}

// Guarda un registro nuevo. Devuelve ['ok' => true, 'id', 'avisos'] o ['ok' => false, 'errores']
function guardar_registro($config, $cuerpo, $usuario_id) {
    [$errores, $documento, $avisos] = $config['armar']($cuerpo, contexto_registros($usuario_id));
    if (count($errores) > 0) {
        return ['ok' => false, 'errores' => $errores];
    }

    if (isset($config['coleccion'])) {
        $unico = $config['unico'] ?? null;
        $r = guardar_nuevo($config['coleccion'], $config['prefijo'], $documento, $usuario_id, function ($docs) use ($unico, $documento) {
            foreach ($unico === null ? [] : $docs as $d) {
                if ($d[$unico] === $documento[$unico]) {
                    return ["Ya hay un registro con ese $unico (RN-31)."];
                }
            }
            return [];
        });
        if (!$r['ok']) {
            return $r;
        }
        $guardado = $r['documento'];
        // Lo que cambia en el animal después (por ejemplo, el potrero después de un traslado: RF-64)
        if (isset($config['despues'])) {
            [$campo, $cambio] = $config['despues'];
            cambiar_con_reintento('animales', $guardado[$campo], fn($animal) => $cambio($animal, $guardado), $usuario_id);
        }
        // RF-52 y RN-16: la dosis usada se descuenta del banco y no vuelve
        if (!empty($guardado['item_banco'])) {
            cambiar_con_reintento('tanques', $guardado['item_banco']['tanque_id'], function ($tanque) use ($guardado) {
                foreach ($tanque['items'] as $i => $item) {
                    if ($item['id'] === $guardado['item_banco']['item_id']) {
                        $tanque['items'][$i]['stock']--;
                    }
                }
                return $tanque;
            }, $usuario_id);
        }
        return ['ok' => true, 'id' => $guardado['_id'], 'avisos' => $avisos];
    }

    // Lista dentro de otro documento (pesadas del animal, lecturas de la instalación, etc.)
    [$coleccion, $campo, $padre] = $config['dentro'];
    $despues_padre = $config['despues_padre'] ?? null;
    $ok = cambiar_con_reintento($coleccion, $cuerpo[$padre] ?? '', function ($doc) use ($campo, $documento, $despues_padre, $cuerpo) {
        $doc[$campo] = array_merge($doc[$campo] ?? [], [$documento]);   // se suma, nunca pisa
        return $despues_padre === null ? $doc : $despues_padre($doc, $cuerpo);
    }, $usuario_id);
    return $ok ? ['ok' => true, 'avisos' => $avisos] : ['ok' => false, 'errores' => ['No se pudo guardar: probá de nuevo.']];
}
