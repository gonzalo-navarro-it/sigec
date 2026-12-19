<?php
// Capa de acceso a datos (Arquitectura §2): la única que lee y escribe los .json.
// Sirve para todas las colecciones. No se abre desde el navegador: la incluyen
// otros archivos PHP con  require_once __DIR__ . '/datos/coleccion.php';

// La carpeta de las colecciones (fuera de lo público, RNF-09) y la zona horaria vienen del único
// archivo de configuración. Las pruebas pueden definir SIGEC_CARPETA_DATOS antes del require.
require_once __DIR__ . '/../configuracion.php';

// Las 21 colecciones del Diccionario (sección 2). Solo estos nombres arman una ruta (RNF-04).
const SIGEC_COLECCIONES = [
    'especies', 'establecimientos', 'animales', 'movimientos', 'alimentacion',
    'planes_cruzamiento', 'servicios', 'tareas', 'proyectos_clonacion', 'protocolos',
    'tanques', 'instalaciones', 'clientes', 'proveedores', 'ventas', 'finanzas',
    'personal', 'usuarios', 'roles', 'documentos', 'auditoria',
];

// ---------- Ayudantes ----------

// Arma la ruta al archivo de una colección; rechaza cualquier otro nombre
function ruta_coleccion($nombre) {
    if (!in_array($nombre, SIGEC_COLECCIONES, true)) {
        throw new InvalidArgumentException("La colección \"$nombre\" no existe.");
    }
    return SIGEC_CARPETA_DATOS . $nombre . '.json';
}

// Fecha y hora con el formato del Diccionario 1.1: aaaa-mm-ddThh:mm
function ahora() {
    return date('Y-m-d\TH:i');
}

// ---------- Leer ----------

// Devuelve todos los documentos de una colección (lista vacía si todavía no hay archivo)
function leer_coleccion($nombre) {
    $ruta = ruta_coleccion($nombre);
    if (!file_exists($ruta)) {
        return [];
    }
    $documentos = json_decode(file_get_contents($ruta), true);
    if (!is_array($documentos)) {
        throw new RuntimeException("El archivo de \"$nombre\" está dañado.");
    }
    return $documentos;
}

// Busca un documento por su _id; devuelve null si no está
function buscar_por_id($documentos, $id) {
    foreach ($documentos as $documento) {
        if ($documento['_id'] === $id) {
            return $documento;
        }
    }
    return null;
}

// Próximo _id: el número más alto que haya + 1. Como nada se borra (RN-21),
// un número usado nunca vuelve a salir (RN-31). Ej.: ANI-0512 -> ANI-0513
function siguiente_id($documentos, $prefijo, $cifras = 4) {
    $mayor = 0;
    foreach ($documentos as $documento) {
        if (preg_match('/^' . $prefijo . '-(\d+)$/', $documento['_id'], $partes)) {
            $mayor = max($mayor, (int) $partes[1]);
        }
    }
    return sprintf('%s-%0' . $cifras . 'd', $prefijo, $mayor + 1);
}

// ---------- Escribir (siempre con el archivo trabado) ----------

// Traba la colección, hace el trabajo y la destraba. Mientras tanto, cualquier
// otro que quiera guardar en la misma colección espera su turno (RNF-32).
function con_bloqueo($nombre, $trabajo) {
    $traba = fopen(ruta_coleccion($nombre) . '.lock', 'c');
    flock($traba, LOCK_EX);
    try {
        return $trabajo();
    } finally {
        flock($traba, LOCK_UN);
        fclose($traba);
    }
}

// Escribe el archivo completo de una vez: primero en un temporal y después lo
// cambia por el original. Si se corta la luz, queda el viejo entero, nunca a medias (RNF-29)
function escribir_coleccion($nombre, $documentos) {
    $ruta     = ruta_coleccion($nombre);
    $temporal = $ruta . '.tmp';
    $json     = json_encode($documentos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
    file_put_contents($temporal, $json);
    rename($temporal, $ruta);
}

// Alta de un documento nuevo. $validar (opcional) recibe los documentos recién leídos,
// con el archivo ya trabado, y devuelve la lista de errores ([] si está todo bien).
// Así dos altas a la vez no pueden pasar las dos con la misma caravana.
function guardar_nuevo($nombre, $prefijo, $documento, $usuario_id, $validar = null) {
    $resultado = con_bloqueo($nombre, function () use ($nombre, $prefijo, $documento, $usuario_id, $validar) {
        $documentos = leer_coleccion($nombre);

        if ($validar !== null) {
            $errores = $validar($documentos);
            if (count($errores) > 0) {
                return ['ok' => false, 'errores' => $errores];
            }
        }

        // _id primero y campos comunes al final (Diccionario 1.3)
        $sello = ['fecha_hora' => ahora(), 'usuario_id' => $usuario_id];
        $nuevo = ['_id' => siguiente_id($documentos, $prefijo)] + $documento;
        $nuevo['activo']     = true;
        $nuevo['creado']     = $sello;
        $nuevo['modificado'] = $sello;
        $nuevo['version']    = 1;

        $documentos[] = $nuevo;
        escribir_coleccion($nombre, $documentos);
        return ['ok' => true, 'documento' => $nuevo];
    });

    // Toda alta queda en la auditoría (RNF-10)
    if ($resultado['ok']) {
        registrar_auditoria($nombre, $resultado['documento']['_id'], 'alta', $usuario_id, null, $resultado['documento']);
    }
    return $resultado;
}

// Cambio de un documento que ya existe. $version_leida es la que tenía cuando se abrió:
// si otro guardó en el medio, no pisa y avisa (RNF-32).
function guardar_cambio($nombre, $documento, $version_leida, $usuario_id) {
    if ($nombre === 'auditoria') {
        return ['ok' => false, 'errores' => ['La auditoría solo recibe altas: nunca se modifica.']];
    }
    $resultado = con_bloqueo($nombre, function () use ($nombre, $documento, $version_leida, $usuario_id) {
        $documentos = leer_coleccion($nombre);

        foreach ($documentos as $i => $actual) {
            if ($actual['_id'] !== $documento['_id']) {
                continue;
            }
            if ($actual['version'] !== $version_leida) {
                return ['ok' => false, 'errores' => ['Otro usuario cambió este documento mientras lo tenías abierto. Volvé a abrirlo para ver los cambios.']];
            }
            // Lo que no se puede tocar desde afuera: quién lo creó y la versión
            // (?? null: los usuarios y roles cargados antes de los campos comunes no tienen "creado")
            $documento['creado']     = $actual['creado'] ?? null;
            $documento['modificado'] = ['fecha_hora' => ahora(), 'usuario_id' => $usuario_id];
            $documento['version']    = $actual['version'] + 1;

            $documentos[$i] = $documento;
            escribir_coleccion($nombre, $documentos);
            return ['ok' => true, 'documento' => $documento, 'anterior' => $actual];
        }

        return ['ok' => false, 'errores' => ['No existe el documento ' . $documento['_id'] . '.']];
    });

    // Todo cambio queda en la auditoría con lo de antes y lo de después; si pasó de activo
    // a inactivo es una baja (RN-21, RNF-10)
    if ($resultado['ok']) {
        $anterior = $resultado['anterior'];
        unset($resultado['anterior']);
        $accion = ($anterior['activo'] && !$resultado['documento']['activo']) ? 'baja' : 'cambio';
        [$antes, $despues] = diferencias($anterior, $resultado['documento']);
        registrar_auditoria($nombre, $documento['_id'], $accion, $usuario_id, $antes, $despues);
    }
    return $resultado;
}

// ---------- Auditoría (RF-07, RNF-10, Diccionario 7.5) ----------

// Desde dónde vino el pedido; desde la terminal no hay IP
function ip_actual() {
    return $_SERVER['REMOTE_ADDR'] ?? 'terminal';
}

// De dos versiones de un documento, se queda solo con los campos que cambiaron
// (sin modificado ni version, que cambian siempre). Devuelve [antes, despues].
function diferencias($anterior, $nuevo) {
    $antes = [];
    $despues = [];
    foreach (array_unique(array_merge(array_keys($anterior), array_keys($nuevo))) as $campo) {
        if (in_array($campo, ['modificado', 'version'], true)) {
            continue;
        }
        $viejo = $anterior[$campo] ?? null;
        $nuevo_valor = $nuevo[$campo] ?? null;
        if ($viejo !== $nuevo_valor) {
            $antes[$campo] = $viejo;
            $despues[$campo] = $nuevo_valor;
        }
    }
    return [$antes, $despues];
}

// Las claves y códigos (campos que terminan en _hash) nunca se copian a la auditoría (RNF-01)
function ocultar_secretos($valor) {
    if (!is_array($valor)) {
        return $valor;
    }
    foreach ($valor as $clave => $dato) {
        $valor[$clave] = (is_string($clave) && str_ends_with($clave, '_hash')) ? '(oculto)' : ocultar_secretos($dato);
    }
    return $valor;
}

// Deja una línea en la auditoría. La llaman solas guardar_nuevo y guardar_cambio; las
// consultas de datos confidenciales y las exportaciones la llaman las api/ que las hacen.
// $extra: para los scripts de recuperación (via, pedido_por, autorizado_por, hecho_por).
// La auditoría solo recibe altas: nunca se modifica ni se audita a sí misma.
function registrar_auditoria($coleccion, $documento_id, $accion, $usuario_id, $antes = null, $despues = null, $extra = []) {
    if ($coleccion === 'auditoria') {
        return;
    }
    $antes   = ocultar_secretos($antes);
    $despues = ocultar_secretos($despues);
    $registro = array_merge([
        'fecha_hora'   => ahora(),
        'usuario_id'   => $usuario_id,
        'ip'           => ip_actual(),
        'coleccion'    => $coleccion,
        'documento_id' => $documento_id,
        'accion'       => $accion,
        'antes'        => $antes,
        'despues'      => $despues,
        'via'          => 'sistema',
    ], $extra);

    con_bloqueo('auditoria', function () use ($registro, $usuario_id) {
        $registros = leer_coleccion('auditoria');
        $sello = ['fecha_hora' => $registro['fecha_hora'], 'usuario_id' => $usuario_id];
        $registros[] = ['_id' => siguiente_id($registros, 'AUD', 6)] + $registro
                     + ['activo' => true, 'creado' => $sello, 'modificado' => $sello, 'version' => 1];
        escribir_coleccion('auditoria', $registros);
    });
}
