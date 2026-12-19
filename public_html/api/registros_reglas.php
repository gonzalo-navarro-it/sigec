<?php
// Registros de los módulos de producción, equipamiento, clonación, administración, RRHH y ventas
// (P06 a P11, solo los RF de prioridad Alta). Cada registro se describe una vez acá: sus campos,
// quién lo lee, quién lo carga y sus reglas. Una sola API (registros.php) y una sola pantalla
// (registros.php) los manejan a todos. Las reglas son funciones "puras": no tocan archivos.

require_once __DIR__ . '/animales_reglas.php';

// ---------- Ayudantes ----------

function letra_de($rol, $modulo) {
    return $rol['permisos'][$modulo] ?? '-';
}
function tiene_letra($rol, $modulo, $letras) {
    return in_array(letra_de($rol, $modulo), $letras, true);
}
function es_rol($rol, $ids) {
    return in_array($rol['_id'], $ids, true);
}
// Un número mayor que 0
function positivo($valor) {
    return is_numeric($valor) && $valor + 0 > 0;
}
// Un animal activo, o un error que dice qué id falla (RN-33)
function animal_activo($ctx, $id, &$errores, $nombre = 'El animal') {
    $animal = buscar_por_id($ctx['animales'], texto_limpio($id ?? ''));
    if ($animal === null || !$animal['activo']) {
        $errores[] = "$nombre " . (texto_limpio($id ?? '') ?: '(vacío)') . ' no existe o no está activo (RN-33).';
        return null;
    }
    return $animal;
}
function fecha_valida($valor, $hoy, &$errores, $nombre = 'La fecha') {
    $fecha = texto_limpio($valor ?? '');
    if (!es_fecha_valida($fecha) || $fecha > $hoy) {
        $errores[] = "$nombre tiene que ser una fecha válida y no futura.";
        return null;
    }
    return $fecha;
}
function obligatorio($valor, $nombre, &$errores) {
    $texto = texto_limpio($valor ?? '');
    if ($texto === '') {
        $errores[] = "Falta $nombre.";
    }
    return $texto;
}
function una_de($valor, $opciones, $nombre, &$errores) {
    if (!in_array($valor, $opciones, true)) {
        $errores[] = "$nombre tiene que ser: " . implode(', ', $opciones) . '.';
        return null;
    }
    return $valor;
}
// "EST-01/POT-03" -> ubicación, si el potrero es de ese establecimiento
function ubicacion_de($valor, $ctx, &$errores) {
    [$est, $pot] = array_pad(explode('/', texto_limpio($valor ?? '')), 2, '');
    $establecimiento = buscar_por_id($ctx['establecimientos'], $est);
    if ($establecimiento === null || !in_array($pot, array_column($establecimiento['potreros'], 'id'), true)) {
        $errores[] = 'Elegí un potrero del catálogo (RN-33).';
        return null;
    }
    return ['establecimiento_id' => $est, 'potrero_id' => $pot];
}
function cuit_valido($valor, &$errores) {
    $cuit = preg_replace('/[\s-]/', '', texto_limpio($valor ?? ''));
    if (!preg_match('/^\d{11}$/', $cuit)) {
        $errores[] = 'El CUIT tiene que tener 11 números.';
        return null;
    }
    return $cuit;
}

// RN-17: un equino no se traslada sin AIE vigente (un análisis "AIE" con vencimiento desde la fecha)
function aie_vigente($animal, $fecha) {
    foreach ($animal['sanidad'] ?? [] as $s) {
        if ($s['tipo'] === 'analisis' && stripos($s['producto'], 'AIE') !== false && ($s['proximo'] ?? '') >= $fecha) {
            return true;
        }
    }
    return false;
}
// RN-18: ¿está en período de retiro por un tratamiento en esa fecha?
function en_retiro($animal, $fecha) {
    foreach ($animal['sanidad'] ?? [] as $s) {
        if (!empty($s['retiro_hasta']) && $s['retiro_hasta'] >= $fecha) {
            return $s['retiro_hasta'];
        }
    }
    return null;
}
// Ítems de tanque disponibles (stock > 0), con su tanque
function buscar_item($tanques, $item_id) {
    foreach ($tanques as $t) {
        foreach ($t['items'] ?? [] as $i => $item) {
            if ($item['id'] === $item_id) {
                return ['tanque' => $t, 'indice' => $i, 'item' => $item];
            }
        }
    }
    return null;
}

const SIGEC_TIPOS_SERVICIO = ['natural', 'ia', 'te', 'fiv'];
const SIGEC_MOTIVOS_MOVIMIENTO = ['rotacion', 'venta', 'servicio', 'sanidad', 'remate'];
const SIGEC_TIPOS_ALIMENTO = ['pastura', 'suplemento', 'balanceado', 'reserva'];
const SIGEC_TIPOS_SANIDAD = ['vacuna', 'tratamiento', 'analisis'];

// ---------- La configuración de cada registro ----------
// destino: ['coleccion', 'prefijo'] (documento propio) o ['dentro' => [coleccion, campo, padre]] (lista dentro de otro)
// campos: [clave, etiqueta, tipo, opciones] — tipos: texto, numero, fecha, fecha_hora, animal, macho, hembra,
//         potrero, opciones, si_no, rol, usuario, proveedor, instalacion, tanque, item, cliente, en_venta, largo
// leer / escribir: function($rol) -> bool (lo controla el servidor, RN-01)
// armar: function($datos, $ctx) -> [errores, documento, avisos]

function configuracion_registros() {
    return [

    // ===== P08 · Rodeo y reproducción =====
    'pesadas' => [
        'titulo' => 'Pesadas', 'pantalla' => 'P08', 'requisitos' => 'RF-66',
        'dentro' => ['animales', 'pesadas', 'animal_id'],
        'leer' => fn($r) => tiene_letra($r, 'animales', ['T', 'E', 'L', 'A']),
        'escribir' => fn($r) => tiene_letra($r, 'animales', ['T', 'E']) && es_rol($r, ['R09', 'R10']),
        'campos' => [['animal_id', 'Animal', 'animal'], ['fecha', 'Fecha', 'fecha'], ['kg', 'Peso (kg)', 'numero']],
        'armar' => function ($d, $ctx) {
            $e = [];
            animal_activo($ctx, $d['animal_id'] ?? '', $e);
            $fecha = fecha_valida($d['fecha'] ?? '', $ctx['hoy'], $e);
            if (!positivo($d['kg'] ?? null)) {
                $e[] = 'El peso tiene que ser mayor que 0 kg.';
            }
            return [$e, ['fecha' => $fecha, 'kg' => ($d['kg'] ?? 0) + 0, 'usuario_id' => $ctx['usuario_id']], []];
        },
    ],

    'sanidad' => [
        'titulo' => 'Sanidad: vacunas, tratamientos y análisis', 'pantalla' => 'P08', 'requisitos' => 'RF-57, RF-58, RF-59',
        'dentro' => ['animales', 'sanidad', 'animal_id'],
        'leer' => fn($r) => tiene_letra($r, 'sanidad', ['T', 'E', 'L', 'A']),
        'escribir' => fn($r) => tiene_letra($r, 'sanidad', ['T']),   // el veterinario (R06)
        'campos' => [['animal_id', 'Animal', 'animal'], ['tipo', 'Tipo', 'opciones', SIGEC_TIPOS_SANIDAD],
                     ['producto', 'Producto o análisis (para el AIE escribí "AIE")', 'texto'], ['lote', 'Lote del producto', 'texto'],
                     ['dosis', 'Dosis', 'texto'], ['fecha', 'Fecha', 'fecha'],
                     ['retiro_hasta', 'Período de retiro hasta (opcional)', 'fecha_futura'],
                     ['proximo', 'Próxima dosis o vencimiento (opcional)', 'fecha_futura']],
        'armar' => function ($d, $ctx) {
            $e = [];
            animal_activo($ctx, $d['animal_id'] ?? '', $e);
            $tipo = una_de($d['tipo'] ?? '', SIGEC_TIPOS_SANIDAD, 'El tipo', $e);
            $producto = obligatorio($d['producto'] ?? '', 'el producto', $e);
            $fecha = fecha_valida($d['fecha'] ?? '', $ctx['hoy'], $e);
            $opcional = function ($clave) use ($d, $fecha, &$e) {
                $v = texto_limpio($d[$clave] ?? '');
                if ($v !== '' && (!es_fecha_valida($v) || ($fecha !== null && $v < $fecha))) {
                    $e[] = 'Las fechas de retiro y de próxima dosis tienen que ser desde la fecha del tratamiento.';
                }
                return $v === '' ? null : $v;
            };
            return [$e, ['tipo' => $tipo, 'producto' => $producto, 'lote' => texto_limpio($d['lote'] ?? ''),
                         'dosis' => texto_limpio($d['dosis'] ?? ''), 'fecha' => $fecha, 'retiro_hasta' => $opcional('retiro_hasta'),
                         'proximo' => $opcional('proximo'), 'veterinario_id' => $ctx['usuario_id']], []];
        },
    ],

    'movimientos' => [
        'titulo' => 'Traslados entre potreros', 'pantalla' => 'P08', 'requisitos' => 'RF-58, RF-64, RF-65, RN-17, RN-32',
        'coleccion' => 'movimientos', 'prefijo' => 'MOV',
        'leer' => fn($r) => tiene_letra($r, 'campo', ['T', 'E', 'L', 'A']),
        'escribir' => fn($r) => tiene_letra($r, 'campo', ['T', 'E']),
        'campos' => [['animal_id', 'Animal', 'animal'], ['fecha', 'Fecha', 'fecha'], ['destino', 'Potrero de destino', 'potrero'],
                     ['motivo', 'Motivo', 'opciones', SIGEC_MOTIVOS_MOVIMIENTO], ['dte', 'DT-e (si sale del campo)', 'texto']],
        'armar' => function ($d, $ctx) {
            $e = [];
            $animal = animal_activo($ctx, $d['animal_id'] ?? '', $e);
            $fecha = fecha_valida($d['fecha'] ?? '', $ctx['hoy'], $e);
            $destino = ubicacion_de($d['destino'] ?? '', $ctx, $e);
            $motivo = una_de($d['motivo'] ?? '', SIGEC_MOTIVOS_MOVIMIENTO, 'El motivo', $e);
            $dte = texto_limpio($d['dte'] ?? '');
            if ($animal !== null && $destino !== null) {
                if ($animal['ubicacion'] === $destino) {
                    $e[] = 'El animal ya está en ese potrero.';
                }
                if ($animal['ubicacion']['establecimiento_id'] !== $destino['establecimiento_id'] && $dte === '') {
                    $e[] = 'Sale del establecimiento: falta el número de DT-e (RF-65).';
                }
                $especie = buscar_por_id($ctx['especies'], $animal['especie_id']);
                if (($especie['nombre'] ?? '') === 'Equino' && $fecha !== null && !aie_vigente($animal, $fecha)) {
                    $e[] = 'Traslado bloqueado: el equino no tiene el AIE vigente (RF-58, RN-17).';
                }
            }
            return [$e, ['animal_id' => $animal['_id'] ?? null, 'fecha' => $fecha, 'origen' => $animal['ubicacion'] ?? null,
                         'destino' => $destino, 'motivo' => $motivo, 'dte' => $dte === '' ? null : $dte,
                         'usuario_id' => $ctx['usuario_id']], []];
        },
        // Después de guardar: el animal queda en el potrero nuevo (RF-64)
        'despues' => ['animal_id', fn($animal, $doc) => array_merge($animal, ['ubicacion' => $doc['destino']])],
    ],

    'alimentacion' => [
        'titulo' => 'Alimentación', 'pantalla' => 'P08', 'requisitos' => 'RF-97, RN-32, RN-36',
        'coleccion' => 'alimentacion', 'prefijo' => 'ALI',
        'leer' => fn($r) => tiene_letra($r, 'campo', ['T', 'E', 'L', 'A']),
        'escribir' => fn($r) => tiene_letra($r, 'campo', ['T', 'E']),
        'campos' => [['animal_id', 'Animal', 'animal'], ['fecha', 'Fecha', 'fecha'], ['tipo', 'Tipo', 'opciones', SIGEC_TIPOS_ALIMENTO],
                     ['alimento', 'Alimento', 'texto'], ['cantidad_kg', 'Cantidad (kg)', 'numero'],
                     ['ubicacion', 'Potrero donde comió', 'potrero'], ['observaciones', 'Observaciones', 'texto']],
        'armar' => function ($d, $ctx) {
            $e = [];
            $animal = animal_activo($ctx, $d['animal_id'] ?? '', $e);
            $fecha = fecha_valida($d['fecha'] ?? '', $ctx['hoy'], $e);
            $tipo = una_de($d['tipo'] ?? '', SIGEC_TIPOS_ALIMENTO, 'El tipo', $e);
            $alimento = obligatorio($d['alimento'] ?? '', 'el alimento', $e);
            if (!positivo($d['cantidad_kg'] ?? null)) {
                $e[] = 'La cantidad tiene que ser mayor que 0 kg (RF-97).';
            }
            $ubicacion = ubicacion_de($d['ubicacion'] ?? '', $ctx, $e);
            return [$e, ['animal_id' => $animal['_id'] ?? null, 'fecha' => $fecha, 'tipo' => $tipo, 'alimento' => $alimento,
                         'cantidad_kg' => ($d['cantidad_kg'] ?? 0) + 0, 'ubicacion' => $ubicacion, 'usuario_id' => $ctx['usuario_id'],
                         'observaciones' => texto_limpio($d['observaciones'] ?? '') ?: null], []];
        },
    ],

    'servicios' => [
        'titulo' => 'Servicios', 'pantalla' => 'P08', 'requisitos' => 'RF-29, RF-52, RN-02, RN-06, RN-16',
        'coleccion' => 'servicios', 'prefijo' => 'SER',
        'leer' => fn($r) => tiene_letra($r, 'reproduccion', ['T', 'E', 'L', 'A']),
        'escribir' => fn($r) => tiene_letra($r, 'reproduccion', ['T', 'E']),
        'campos' => [['tipo', 'Tipo', 'opciones', SIGEC_TIPOS_SERVICIO], ['fecha_hora', 'Fecha y hora', 'fecha_hora'],
                     ['hembra_id', 'Hembra (en TE, la donante)', 'hembra'], ['macho_id', 'Macho (monta natural)', 'macho'],
                     ['item_id', 'Pajuela o embrión (IA, TE, FIV)', 'item'], ['receptora_id', 'Receptora (TE)', 'hembra'],
                     ['protocolo_sincronizacion', 'Protocolo de IATF (opcional)', 'texto']],
        'armar' => function ($d, $ctx) {
            $e = [];
            $tipo = una_de($d['tipo'] ?? '', SIGEC_TIPOS_SERVICIO, 'El tipo', $e);
            $fh = texto_limpio($d['fecha_hora'] ?? '');
            if (!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $fh) || substr($fh, 0, 10) > $ctx['hoy']) {
                $e[] = 'La fecha y hora tiene que ser válida y no futura.';
            }
            $hembra = animal_activo($ctx, $d['hembra_id'] ?? '', $e, 'La hembra');
            if ($hembra !== null && $hembra['sexo'] !== 'hembra') {
                $e[] = "{$hembra['nombre']} no es hembra (RN-02).";
            }
            $doc = ['tipo' => $tipo, 'fecha_hora' => $fh, 'hembra_id' => $hembra['_id'] ?? null, 'macho_id' => null,
                    'item_banco' => null, 'receptora_id' => null, 'plan_id' => null, 'tecnico_id' => $ctx['usuario_id'],
                    'protocolo_sincronizacion' => texto_limpio($d['protocolo_sincronizacion'] ?? '') ?: null,
                    'prenez' => null, 'parto' => null];
            if ($tipo === 'natural') {
                $macho = animal_activo($ctx, $d['macho_id'] ?? '', $e, 'El macho');
                if ($macho !== null && ($macho['sexo'] !== 'macho' || ($hembra !== null && $macho['especie_id'] !== $hembra['especie_id']))) {
                    $e[] = 'En monta natural el macho tiene que ser macho y de la misma especie que la hembra (RN-02).';
                }
                $doc['macho_id'] = $macho['_id'] ?? null;
            } elseif ($tipo !== null) {
                $item = buscar_item($ctx['tanques'], texto_limpio($d['item_id'] ?? ''));
                if ($item === null || $item['item']['stock'] < 1) {
                    $e[] = 'En IA, TE y FIV elegí una pajuela o un embrión del banco con stock (RF-52, RN-16).';
                } else {
                    $doc['item_banco'] = ['tanque_id' => $item['tanque']['_id'], 'item_id' => $item['item']['id']];
                    $donante = buscar_por_id($ctx['animales'], $item['item']['animal_id']);
                    if ($tipo === 'ia' && $item['item']['tipo'] === 'pajuela' && $donante !== null) {
                        $doc['macho_id'] = $donante['_id'];   // el toro de la pajuela
                    }
                }
            }
            if ($tipo === 'te') {
                $receptora = animal_activo($ctx, $d['receptora_id'] ?? '', $e, 'La receptora');
                if ($receptora !== null && $receptora['sexo'] !== 'hembra') {
                    $e[] = 'La receptora tiene que ser hembra (RN-06).';
                }
                $doc['receptora_id'] = $receptora['_id'] ?? null;   // gesta, pero no entra en la genealogía (RN-06)
            }
            return [$e, $doc, []];
        },
    ],

    // ===== P07 · Equipamiento y conservación =====
    'instalaciones' => [
        'titulo' => 'Instalaciones', 'pantalla' => 'P07', 'requisitos' => 'RF-88',
        'coleccion' => 'instalaciones', 'prefijo' => 'INS',
        'leer' => fn($r) => tiene_letra($r, 'banco_genetico', ['T', 'E', 'L', 'A']) || tiene_letra($r, 'campo', ['T', 'E', 'L', 'A']),
        'escribir' => fn($r) => es_rol($r, ['R06', 'R13']),   // RF-88: el veterinario y el ingeniero agrónomo
        'campos' => [['nombre', 'Nombre', 'texto'], ['tipo', 'Tipo', 'opciones', ['laboratorio', 'sala_tanques', 'establo']],
                     ['temp_min', 'Temperatura mínima (°C)', 'numero'], ['temp_max', 'Temperatura máxima (°C)', 'numero']],
        'armar' => function ($d, $ctx) {
            $e = [];
            $nombre = obligatorio($d['nombre'] ?? '', 'el nombre', $e);
            $tipo = una_de($d['tipo'] ?? '', ['laboratorio', 'sala_tanques', 'establo'], 'El tipo', $e);
            if (!is_numeric($d['temp_min'] ?? null) || !is_numeric($d['temp_max'] ?? null) || $d['temp_min'] >= $d['temp_max']) {
                $e[] = 'El rango de temperatura tiene que tener una mínima menor que la máxima.';
            }
            return [$e, ['nombre' => $nombre, 'tipo' => $tipo, 'temp_min' => ($d['temp_min'] ?? 0) + 0,
                         'temp_max' => ($d['temp_max'] ?? 0) + 0, 'lecturas' => []], []];
        },
    ],

    'lecturas' => [
        'titulo' => 'Lecturas de temperatura', 'pantalla' => 'P07', 'requisitos' => 'RF-89',
        'dentro' => ['instalaciones', 'lecturas', 'instalacion_id'],
        'leer' => fn($r) => tiene_letra($r, 'banco_genetico', ['T', 'E', 'L', 'A']) || tiene_letra($r, 'campo', ['T', 'E', 'L', 'A']),
        'escribir' => fn($r) => es_rol($r, ['R07', 'R08', 'R09']),   // RF-89
        'campos' => [['instalacion_id', 'Instalación', 'instalacion'], ['fecha_hora', 'Fecha y hora', 'fecha_hora'],
                     ['temperatura', 'Temperatura (°C)', 'numero']],
        'armar' => function ($d, $ctx) {
            $e = [];
            $instalacion = buscar_por_id($ctx['instalaciones'], texto_limpio($d['instalacion_id'] ?? ''));
            if ($instalacion === null || !$instalacion['activo']) {
                $e[] = 'Elegí una instalación (RN-33).';
            }
            $fh = texto_limpio($d['fecha_hora'] ?? '');
            if (!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $fh)) {
                $e[] = 'Falta la fecha y hora de la lectura.';
            }
            if (!is_numeric($d['temperatura'] ?? null)) {
                $e[] = 'La temperatura tiene que ser un número.';
            }
            $avisos = [];
            if (count($e) === 0 && ($d['temperatura'] < $instalacion['temp_min'] || $d['temperatura'] > $instalacion['temp_max'])) {
                $avisos[] = "Crítico: {$d['temperatura']} °C está fuera del rango de {$instalacion['nombre']} "
                          . "({$instalacion['temp_min']} a {$instalacion['temp_max']} °C) (RF-89).";
            }
            return [$e, ['fecha_hora' => $fh, 'temperatura' => ($d['temperatura'] ?? 0) + 0, 'usuario_id' => $ctx['usuario_id']], $avisos];
        },
    ],

    'tanques' => [
        'titulo' => 'Tanques de nitrógeno', 'pantalla' => 'P07', 'requisitos' => 'RF-51, RF-53',
        'coleccion' => 'tanques', 'prefijo' => 'TAN',
        'leer' => fn($r) => tiene_letra($r, 'banco_genetico', ['T', 'E', 'L', 'A']),
        'escribir' => fn($r) => tiene_letra($r, 'banco_genetico', ['T', 'E']) && es_rol($r, ['R07', 'R08']),
        'campos' => [['nombre', 'Nombre', 'texto'], ['instalacion_id', 'Sala', 'instalacion'], ['capacidad_litros', 'Capacidad (litros)', 'numero'],
                     ['nivel_minimo_cm', 'Nivel mínimo (cm)', 'numero'], ['proxima_recarga', 'Próxima recarga', 'fecha_futura']],
        'armar' => function ($d, $ctx) {
            $e = [];
            $nombre = obligatorio($d['nombre'] ?? '', 'el nombre', $e);
            if (buscar_por_id($ctx['instalaciones'], $d['instalacion_id'] ?? '') === null) {
                $e[] = 'Elegí la sala donde está el tanque (RN-33).';
            }
            if (!positivo($d['capacidad_litros'] ?? null) || !positivo($d['nivel_minimo_cm'] ?? null)) {
                $e[] = 'La capacidad y el nivel mínimo tienen que ser mayores que 0.';
            }
            if (!es_fecha_valida($d['proxima_recarga'] ?? '')) {
                $e[] = 'Falta la fecha de la próxima recarga.';
            }
            return [$e, ['nombre' => $nombre, 'instalacion_id' => $d['instalacion_id'] ?? null, 'capacidad_litros' => ($d['capacidad_litros'] ?? 0) + 0,
                         'nivel_minimo_cm' => ($d['nivel_minimo_cm'] ?? 0) + 0, 'proxima_recarga' => $d['proxima_recarga'] ?? null,
                         'recargas' => [], 'controles' => [], 'items' => []], []];
        },
    ],

    'items' => [
        'titulo' => 'Banco genético: pajuelas, embriones y líneas celulares', 'pantalla' => 'P07', 'requisitos' => 'RF-51',
        'dentro' => ['tanques', 'items', 'tanque_id'],
        'leer' => fn($r) => tiene_letra($r, 'banco_genetico', ['T', 'E', 'L', 'A']),
        'escribir' => fn($r) => tiene_letra($r, 'banco_genetico', ['T', 'E']) && es_rol($r, ['R07', 'R08']),
        'campos' => [['tanque_id', 'Tanque', 'tanque'], ['tipo', 'Tipo', 'opciones', ['pajuela', 'embrion', 'linea_celular']],
                     ['animal_id', 'Donante del material', 'animal'], ['canastilla', 'Canastilla', 'texto'], ['posicion', 'Posición', 'texto'],
                     ['qr', 'Código QR de la etiqueta', 'texto'], ['stock', 'Dosis', 'numero']],
        'armar' => function ($d, $ctx) {
            $e = [];
            $tipo = una_de($d['tipo'] ?? '', ['pajuela', 'embrion', 'linea_celular'], 'El tipo', $e);
            $donante = animal_activo($ctx, $d['animal_id'] ?? '', $e, 'El donante');
            $canastilla = obligatorio($d['canastilla'] ?? '', 'la canastilla', $e);
            $posicion = obligatorio($d['posicion'] ?? '', 'la posición', $e);
            $qr = obligatorio($d['qr'] ?? '', 'el código QR', $e);
            if (!is_numeric($d['stock'] ?? null) || (int) $d['stock'] < 1) {
                $e[] = 'Las dosis tienen que ser al menos 1.';
            }
            $mayor = 0;
            foreach ($ctx['tanques'] as $t) {
                foreach ($t['items'] ?? [] as $i) {
                    $mayor = max($mayor, (int) substr($i['id'], 4));
                    if ($i['qr'] === $qr) {
                        $e[] = "El código QR $qr ya está en otro vial o pajuela.";
                    }
                }
            }
            return [$e, ['id' => sprintf('ITM-%04d', $mayor + 1), 'tipo' => $tipo, 'animal_id' => $donante['_id'] ?? null,
                         'proyecto_id' => null, 'canastilla' => $canastilla, 'posicion' => $posicion, 'qr' => $qr,
                         'stock' => (int) ($d['stock'] ?? 0)], []];
        },
    ],

    'controles' => [
        'titulo' => 'Controles de nivel de nitrógeno', 'pantalla' => 'P07', 'requisitos' => 'RF-53',
        'dentro' => ['tanques', 'controles', 'tanque_id'],
        'leer' => fn($r) => tiene_letra($r, 'banco_genetico', ['T', 'E', 'L', 'A']),
        'escribir' => fn($r) => tiene_letra($r, 'banco_genetico', ['T', 'E']) && es_rol($r, ['R07', 'R08']),
        'campos' => [['tanque_id', 'Tanque', 'tanque'], ['fecha', 'Fecha', 'fecha'], ['nivel_cm', 'Nivel (cm)', 'numero']],
        'armar' => function ($d, $ctx) {
            $e = [];
            $tanque = buscar_por_id($ctx['tanques'], $d['tanque_id'] ?? '');
            if ($tanque === null) {
                $e[] = 'Elegí un tanque (RN-33).';
            }
            $fecha = fecha_valida($d['fecha'] ?? '', $ctx['hoy'], $e);
            if (!is_numeric($d['nivel_cm'] ?? null) || $d['nivel_cm'] < 0) {
                $e[] = 'El nivel tiene que ser un número de 0 en adelante.';
            }
            $avisos = [];
            if (count($e) === 0 && $d['nivel_cm'] < $tanque['nivel_minimo_cm']) {
                $avisos[] = "Crítico: {$tanque['nombre']} quedó en {$d['nivel_cm']} cm, debajo del mínimo de {$tanque['nivel_minimo_cm']} cm. "
                          . 'Compras ve el aviso en Tanques (RF-53).';
            }
            return [$e, ['fecha' => $fecha, 'nivel_cm' => ($d['nivel_cm'] ?? 0) + 0, 'usuario_id' => $ctx['usuario_id']], $avisos];
        },
    ],

    'recargas' => [
        'titulo' => 'Recargas de nitrógeno', 'pantalla' => 'P07', 'requisitos' => 'RF-53',
        'dentro' => ['tanques', 'recargas', 'tanque_id'],
        'leer' => fn($r) => tiene_letra($r, 'banco_genetico', ['T', 'E', 'L', 'A']),
        'escribir' => fn($r) => tiene_letra($r, 'banco_genetico', ['T', 'E']) && es_rol($r, ['R07', 'R08']),
        'campos' => [['tanque_id', 'Tanque', 'tanque'], ['fecha', 'Fecha', 'fecha'], ['litros', 'Litros', 'numero'],
                     ['proveedor_id', 'Proveedor', 'proveedor'], ['proxima_recarga', 'Próxima recarga', 'fecha_futura']],
        'armar' => function ($d, $ctx) {
            $e = [];
            if (buscar_por_id($ctx['tanques'], $d['tanque_id'] ?? '') === null) {
                $e[] = 'Elegí un tanque (RN-33).';
            }
            $fecha = fecha_valida($d['fecha'] ?? '', $ctx['hoy'], $e);
            if (!positivo($d['litros'] ?? null)) {
                $e[] = 'Los litros tienen que ser más que 0.';
            }
            if (buscar_por_id($ctx['proveedores'], $d['proveedor_id'] ?? '') === null) {
                $e[] = 'Elegí el proveedor (RN-33).';
            }
            if (!es_fecha_valida($d['proxima_recarga'] ?? '') || ($fecha !== null && $d['proxima_recarga'] <= $fecha)) {
                $e[] = 'La próxima recarga tiene que ser después de esta.';
            }
            return [$e, ['fecha' => $fecha, 'litros' => ($d['litros'] ?? 0) + 0, 'proveedor_id' => $d['proveedor_id'] ?? null], []];
        },
        // El tanque se queda con la fecha de la próxima recarga
        'despues_padre' => fn($tanque, $d) => array_merge($tanque, ['proxima_recarga' => $d['proxima_recarga']]),
    ],

    // ===== P06 · Proyectos de clonación =====
    'proyectos' => [
        'titulo' => 'Proyectos de clonación', 'pantalla' => 'P06', 'requisitos' => 'RF-35, RN-11',
        'coleccion' => 'proyectos_clonacion', 'prefijo' => 'PRY',
        // N (nacimiento): el encargado de campo ve el proyecto para registrar el nacimiento del clon (RF-44)
        'leer' => fn($r) => tiene_letra($r, 'clonacion', ['T', 'E', 'L', 'A', 'N']),
        'escribir' => fn($r) => tiene_letra($r, 'clonacion', ['T']) && es_rol($r, ['R12']),   // RF-35 (R04 para clientes: otra etapa)
        'campos' => [['donante_id', 'Donante', 'animal'], ['cliente_id', 'Cliente (si es para un tercero)', 'cliente'],
                     ['motivo', 'Motivo', 'texto'], ['max_clones', 'Cantidad máxima de clones (contrato)', 'numero'],
                     ['firmada', 'La autorización del titular está firmada', 'si_no'], ['fecha_autorizacion', 'Fecha de la autorización', 'fecha'],
                     ['archivo', 'Archivo de la autorización', 'texto']],
        'armar' => function ($d, $ctx) {
            $e = [];
            $donante = animal_activo($ctx, $d['donante_id'] ?? '', $e, 'El donante');
            $cliente = texto_limpio($d['cliente_id'] ?? '');
            if ($cliente !== '' && buscar_por_id($ctx['clientes'], $cliente) === null) {
                $e[] = "El cliente $cliente no existe (RN-33).";
            }
            $motivo = obligatorio($d['motivo'] ?? '', 'el motivo', $e);
            if (!is_numeric($d['max_clones'] ?? null) || (int) $d['max_clones'] < 1) {
                $e[] = 'La cantidad máxima de clones tiene que ser al menos 1 (RN-29).';
            }
            if (($d['firmada'] ?? false) !== true) {
                $e[] = 'Sin la autorización firmada del titular el proyecto no arranca (RN-11).';
            }
            $fecha = fecha_valida($d['fecha_autorizacion'] ?? '', $ctx['hoy'], $e, 'La fecha de la autorización');
            return [$e, ['donante_id' => $donante['_id'] ?? null, 'cliente_id' => $cliente ?: null, 'motivo' => $motivo,
                         'max_clones' => (int) ($d['max_clones'] ?? 0),
                         'autorizacion' => ['firmada' => true, 'fecha' => $fecha, 'archivo' => texto_limpio($d['archivo'] ?? '') ?: null],
                         'aprobador_id' => null, 'estado' => 'pendiente_aprobacion', 'etapa_actual' => 'autorizacion',
                         'etapas' => [['tipo' => 'autorizacion', 'fecha' => $fecha, 'estado' => 'completa', 'costo' => 0,
                                       'usuario_id' => $ctx['usuario_id'], 'observaciones' => 'Autorización firmada del titular']],
                         'sesiones' => [], 'costo_total' => 0, 'resultado' => null], []];
        },
    ],

    // ===== P09 · Finanzas y compras =====
    'finanzas' => [
        'titulo' => 'Ingresos y egresos', 'pantalla' => 'P09', 'requisitos' => 'RF-78, RN-19',
        'coleccion' => 'finanzas', 'prefijo' => 'FIN',
        'leer' => fn($r) => tiene_letra($r, 'finanzas', ['T', 'E', 'L', 'A']),
        'escribir' => fn($r) => tiene_letra($r, 'finanzas', ['T']),   // el administrativo de finanzas (R03)
        'campos' => [['tipo', 'Tipo', 'opciones', ['ingreso', 'egreso']], ['fecha', 'Fecha', 'fecha'],
                     ['categoria', 'Categoría', 'opciones', ['venta_animal', 'venta_genetica', 'insumos', 'nitrogeno', 'sanidad', 'clonacion', 'sueldos', 'otro']],
                     ['centro_costo', 'Centro de costo', 'opciones', ['genetica', 'produccion', 'laboratorio', 'administracion']],
                     ['importe', 'Importe ($)', 'numero'], ['comprobante', 'Comprobante', 'texto']],
        'armar' => function ($d, $ctx) {
            $e = [];
            $tipo = una_de($d['tipo'] ?? '', ['ingreso', 'egreso'], 'El tipo', $e);
            $fecha = fecha_valida($d['fecha'] ?? '', $ctx['hoy'], $e);
            $categoria = una_de($d['categoria'] ?? '', ['venta_animal', 'venta_genetica', 'insumos', 'nitrogeno', 'sanidad', 'clonacion', 'sueldos', 'otro'], 'La categoría', $e);
            $centro = una_de($d['centro_costo'] ?? '', ['genetica', 'produccion', 'laboratorio', 'administracion'], 'El centro de costo', $e);
            if (!positivo($d['importe'] ?? null)) {
                $e[] = 'El importe tiene que ser mayor que 0.';
            }
            $comprobante = obligatorio($d['comprobante'] ?? '', 'el comprobante', $e);
            return [$e, ['tipo' => $tipo, 'fecha' => $fecha, 'categoria' => $categoria, 'centro_costo' => $centro,
                         'importe' => ($d['importe'] ?? 0) + 0, 'comprobante' => $comprobante, 'origen' => null], []];
        },
    ],

    'proveedores' => [
        'titulo' => 'Proveedores', 'pantalla' => 'P09', 'requisitos' => 'RF-72, RN-31',
        'coleccion' => 'proveedores', 'prefijo' => 'PRV',
        'leer' => fn($r) => tiene_letra($r, 'comercial', ['T', 'E', 'L', 'A']),   // Matriz 3.4: Proveedores es parte de Comercial (D-13)
        'escribir' => fn($r) => es_rol($r, ['R04', 'R05']),   // RF-72: comercial; compras y stock solo proveedores
        'campos' => [['nombre', 'Razón social', 'texto'], ['cuit', 'CUIT', 'texto'],
                     ['rubro', 'Rubro', 'opciones', ['nitrogeno', 'vacunas', 'caravanas', 'laboratorio', 'semen', 'otro']],
                     ['telefono', 'Teléfono', 'texto'], ['email', 'Email', 'texto'], ['localidad', 'Localidad', 'texto']],
        'armar' => function ($d, $ctx) {
            $e = [];
            $nombre = obligatorio($d['nombre'] ?? '', 'la razón social', $e);
            $cuit = cuit_valido($d['cuit'] ?? '', $e);
            foreach ($ctx['proveedores'] as $p) {
                if ($cuit !== null && $p['cuit'] === $cuit) {
                    $e[] = "Ya hay un proveedor con el CUIT $cuit (RN-31).";
                }
            }
            $rubro = una_de($d['rubro'] ?? '', ['nitrogeno', 'vacunas', 'caravanas', 'laboratorio', 'semen', 'otro'], 'El rubro', $e);
            return [$e, ['nombre' => $nombre, 'cuit' => $cuit, 'rubro' => $rubro, 'contacto' => [
                'telefono' => texto_limpio($d['telefono'] ?? ''), 'email' => texto_limpio($d['email'] ?? ''),
                'localidad' => texto_limpio($d['localidad'] ?? '')]], []];
        },
        'unico' => 'cuit',
    ],

    // ===== P11 · Ventas y remates =====
    'clientes' => [
        'titulo' => 'Clientes', 'pantalla' => 'P11', 'requisitos' => 'RF-72, RN-31',
        'coleccion' => 'clientes', 'prefijo' => 'CLI',
        'leer' => fn($r) => tiene_letra($r, 'comercial', ['T', 'L', 'A']),
        'escribir' => fn($r) => tiene_letra($r, 'comercial', ['T']),   // el comercial (R04)
        'campos' => [['nombre', 'Nombre o razón social', 'texto'], ['cuit', 'CUIT', 'texto'], ['telefono', 'Teléfono', 'texto'],
                     ['email', 'Email', 'texto'], ['localidad', 'Localidad', 'texto']],
        'armar' => function ($d, $ctx) {
            $e = [];
            $nombre = obligatorio($d['nombre'] ?? '', 'el nombre', $e);
            $cuit = cuit_valido($d['cuit'] ?? '', $e);
            foreach ($ctx['clientes'] as $c) {
                if ($cuit !== null && $c['cuit'] === $cuit) {
                    $e[] = "Ya hay un cliente con el CUIT $cuit (RN-31).";
                }
            }
            return [$e, ['nombre' => $nombre, 'cuit' => $cuit, 'contacto' => ['telefono' => texto_limpio($d['telefono'] ?? ''),
                         'email' => texto_limpio($d['email'] ?? ''), 'localidad' => texto_limpio($d['localidad'] ?? '')], 'consultas' => []], []];
        },
        'unico' => 'cuit',
    ],

    'ventas' => [
        'titulo' => 'Ventas', 'pantalla' => 'P11', 'requisitos' => 'RF-75, RN-18',
        'coleccion' => 'ventas', 'prefijo' => 'VEN',
        'leer' => fn($r) => tiene_letra($r, 'comercial', ['T', 'L', 'A']) || tiene_letra($r, 'finanzas', ['T', 'L', 'A']),
        'escribir' => fn($r) => false,   // se carga con la acción "venta": baja del animal e ingreso en una sola operación
        'campos' => [['fecha', 'Fecha', 'fecha'], ['canal', 'Canal', 'texto'], ['cliente_id', 'Cliente', 'texto'],
                     ['total', 'Total ($)', 'numero'], ['comprobante', 'Comprobante', 'texto'], ['estado', 'Estado', 'texto']],
        'armar' => fn($d, $ctx) => [['Las ventas se cargan desde Ventas y remates.'], null, []],
    ],

    // ===== P10 · Personal =====
    'personal' => [
        'titulo' => 'Legajos del personal', 'pantalla' => 'P10', 'requisitos' => 'RF-90, RN-33',
        'coleccion' => 'personal', 'prefijo' => 'EMP',
        'leer' => fn($r) => tiene_letra($r, 'rrhh', ['T', 'E', 'L', 'A']),
        'escribir' => fn($r) => tiene_letra($r, 'rrhh', ['T']),   // el gerente general (R02)
        // Con L en RRHH, cada uno ve solo su propio legajo (DERS 3.4, módulo 12)
        // El R15 (auditor) lee todo: no se le filtra (DERS 3.4)
        'filtrar' => fn($r, $doc, $quien) => !in_array(letra_de($r, 'rrhh'), ['L'], true) || es_rol($r, ['R15']) || $doc['usuario_id'] === $quien,
        'campos' => [['nombre', 'Apellido y nombre', 'texto'], ['rol_id', 'Puesto (rol)', 'rol'], ['telefono', 'Teléfono', 'texto'],
                     ['email', 'Email', 'texto'], ['fecha_ingreso', 'Fecha de ingreso', 'fecha'], ['usuario_id', 'Usuario del sistema (opcional)', 'usuario']],
        'armar' => function ($d, $ctx) {
            $e = [];
            $nombre = obligatorio($d['nombre'] ?? '', 'el nombre', $e);
            $rol = buscar_por_id($ctx['roles'], $d['rol_id'] ?? '');
            if ($rol === null) {
                $e[] = 'El rol ' . ($d['rol_id'] ?? '') . ' no existe (RN-33).';
            }
            $fecha = fecha_valida($d['fecha_ingreso'] ?? '', $ctx['hoy'], $e, 'La fecha de ingreso');
            $usuario = texto_limpio($d['usuario_id'] ?? '');
            if ($usuario !== '' && buscar_por_id($ctx['usuarios'], $usuario) === null) {
                $e[] = "El usuario $usuario no existe (RN-33).";
            }
            return [$e, ['nombre' => $nombre, 'rol_id' => $rol['_id'] ?? null, 'area' => $rol['area'] ?? null,
                         'contacto' => ['telefono' => texto_limpio($d['telefono'] ?? ''), 'email' => texto_limpio($d['email'] ?? '')],
                         'fecha_ingreso' => $fecha, 'usuario_id' => $usuario ?: null, 'asistencia' => [], 'capacitaciones' => []], []];
        },
    ],

    // Solo lectura (M-10): la carga de tareas y asistencia (RF-69, RF-70, RF-91, RF-92) no se construye en esta versión;
    // se muestran los datos de ejemplo. La ven quienes ven todos los legajos o tienen permiso en Campo.
    'asistencia' => [
        'titulo' => 'Asistencia del personal', 'pantalla' => 'P10', 'requisitos' => 'RF-91',
        'dentro' => ['personal', 'asistencia', 'empleado_id'],
        'leer' => fn($r) => tiene_letra($r, 'rrhh', ['T', 'E', 'A']) || es_rol($r, ['R15']),
        'escribir' => fn($r) => false,
        'campos' => [['empleado_id', 'Empleado', 'texto'], ['fecha', 'Fecha', 'fecha'], ['presente', 'Presente', 'si_no'],
                     ['observaciones', 'Observaciones', 'texto']],
        'armar' => fn($d, $ctx) => [['Este registro es solo de lectura.'], null, []],
    ],
    'tareas' => [
        'titulo' => 'Tareas y novedades de campo', 'pantalla' => 'P10', 'requisitos' => 'RF-69, RF-70, RF-92',
        'coleccion' => 'tareas', 'prefijo' => 'TAR',
        'leer' => fn($r) => tiene_letra($r, 'campo', ['T', 'E', 'L', 'A']) || tiene_letra($r, 'rrhh', ['T', 'E', 'A']) || es_rol($r, ['R15']),
        'escribir' => fn($r) => false,
        'campos' => [['fecha', 'Fecha', 'fecha'], ['tipo', 'Tipo', 'texto'], ['descripcion', 'Descripción', 'texto'],
                     ['animal_id', 'Animal', 'animal'], ['potrero_id', 'Potrero', 'texto'], ['estado', 'Estado', 'texto']],
        'armar' => fn($d, $ctx) => [['Este registro es solo de lectura.'], null, []],
    ],
    ];
}
