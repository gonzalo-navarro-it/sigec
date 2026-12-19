<?php
// Capa de acceso a datos de las acciones con flujo propio: une las reglas (acciones_reglas.php)
// con el guardado seguro (coleccion.php). Lo que toca dos colecciones se hace con el archivo de
// animales trabado, para que sea una sola operación (por ejemplo, la venta: RF-75).

require_once __DIR__ . '/coleccion.php';
require_once __DIR__ . '/../acciones_reglas.php';

function sin_cambios($errores) {
    return ['ok' => false, 'errores' => $errores];
}
// Busca, controla la versión que tenía la pantalla (RNF-32), aplica y guarda
function cambiar_documento($coleccion, $id, $version, $usuario_id, $aplicar) {
    $actual = buscar_por_id(leer_coleccion($coleccion), $id);
    if ($actual === null) {
        return sin_cambios(["No existe $id."]);
    }
    if ($actual['version'] !== $version) {
        return sin_cambios(['Otro usuario cambió este registro mientras lo tenías abierto. Volvé a cargarlo.']);
    }
    [$errores, $nuevo, $avisos] = array_pad($aplicar($actual), 3, []);
    if (count($errores) > 0) {
        return sin_cambios($errores);
    }
    $r = guardar_cambio($coleccion, $nuevo, $version, $usuario_id);
    return $r['ok'] ? ['ok' => true, 'documento' => $r['documento'], 'avisos' => $avisos] : $r;
}
// Da de alta un animal ya validado, con el archivo de animales trabado por quien llama
function sumar_animal(&$animales, $documento, $usuario_id) {
    $sello = ['fecha_hora' => ahora(), 'usuario_id' => $usuario_id];
    $nuevo = ['_id' => siguiente_id($animales, 'ANI')] + $documento + ['activo' => true, 'creado' => $sello, 'modificado' => $sello, 'version' => 1];
    $animales[] = $nuevo;
    return $nuevo;
}

function accion_baja($id, $version, $d, $usuario_id) {
    return cambiar_documento('animales', $id, $version, $usuario_id, fn($a) => aplicar_baja($a, $d, date('Y-m-d'), $usuario_id));
}

function accion_identificar($id, $version, $d, $usuario_id) {
    $animales = leer_coleccion('animales');
    $especies = leer_coleccion('especies');
    return cambiar_documento('animales', $id, $version, $usuario_id, fn($a) => aplicar_identificar($a, $d, $animales, $especies, date('Y-m-d')));
}

function accion_prenez($id, $version, $d, $usuario_id) {
    $animales = leer_coleccion('animales');
    $especies = leer_coleccion('especies');
    return cambiar_documento('servicios', $id, $version, $usuario_id, fn($s) => aplicar_prenez($s, $d, $animales, $especies, date('Y-m-d')));
}

// RF-32: las crías se dan de alta y el servicio guarda sus ids, todo con animales trabado
function accion_parto($id, $version, $d, $usuario_id) {
    return con_bloqueo('animales', function () use ($id, $version, $d, $usuario_id) {
        $servicio = buscar_por_id(leer_coleccion('servicios'), $id);
        if ($servicio === null || $servicio['version'] !== $version) {
            return sin_cambios(['El servicio no existe o cambió mientras lo tenías abierto.']);
        }
        $animales = leer_coleccion('animales');
        [$errores, $con_parto, $crias, $avisos] = armar_parto($servicio, $d, $animales, leer_coleccion('especies'),
                                                              leer_coleccion('establecimientos'), date('Y-m-d'));
        if (count($errores) > 0) {
            return sin_cambios($errores);
        }
        $ids = [];
        $nuevas = [];
        foreach ($crias as $cria) {
            $nueva = sumar_animal($animales, $cria, $usuario_id);
            $ids[] = $nueva['_id'];
            $nuevas[] = $nueva;
        }
        escribir_coleccion('animales', $animales);
        foreach ($nuevas as $nueva) {
            registrar_auditoria('animales', $nueva['_id'], 'alta', $usuario_id, null, $nueva);
        }
        $con_parto['parto']['crias'] = $ids;   // cada cría tiene a esta hembra como madre (Diccionario §8)
        $r = guardar_cambio('servicios', $con_parto, $version, $usuario_id);
        return ['ok' => $r['ok'], 'crias' => $ids, 'avisos' => $avisos, 'errores' => $r['errores'] ?? []];
    });
}

function accion_decidir_proyecto($id, $version, $decision, $usuario_id) {
    return cambiar_documento('proyectos_clonacion', $id, $version, $usuario_id, fn($p) => decidir_proyecto($p, $decision, $usuario_id));
}

function accion_etapa($id, $version, $d, $usuario_id) {
    $animales = leer_coleccion('animales');
    return cambiar_documento('proyectos_clonacion', $id, $version, $usuario_id, function ($p) use ($d, $usuario_id, $animales) {
        return aplicar_etapa($p, $d, date('Y-m-d'), $usuario_id, $animales);
    });
}

// RF-44: alta del clon y etapa de nacimiento del proyecto, con animales trabado
function accion_nacimiento_clon($id, $version, $d, $usuario_id) {
    return con_bloqueo('animales', function () use ($id, $version, $d, $usuario_id) {
        $proyecto = buscar_por_id(leer_coleccion('proyectos_clonacion'), $id);
        if ($proyecto === null || $proyecto['version'] !== $version) {
            return sin_cambios(['El proyecto no existe o cambió mientras lo tenías abierto.']);
        }
        $animales = leer_coleccion('animales');
        [$errores, $clon, $con_nacimiento] = armar_clon($proyecto, $d, $animales, leer_coleccion('especies'),
                                                        leer_coleccion('establecimientos'), date('Y-m-d'));
        if (count($errores) > 0) {
            return sin_cambios($errores);
        }
        $nuevo = sumar_animal($animales, $clon, $usuario_id);
        escribir_coleccion('animales', $animales);
        registrar_auditoria('animales', $nuevo['_id'], 'alta', $usuario_id, null, $nuevo);
        $ultima = count($con_nacimiento['etapas']) - 1;
        $con_nacimiento['etapas'][$ultima]['usuario_id'] = $usuario_id;
        $con_nacimiento['etapas'][$ultima]['observaciones'] = "Clon {$nuevo['_id']} · " . $con_nacimiento['etapas'][$ultima]['observaciones'];
        $r = guardar_cambio('proyectos_clonacion', $con_nacimiento, $version, $usuario_id);
        return ['ok' => $r['ok'], 'clon' => $nuevo['_id'], 'errores' => $r['errores'] ?? []];
    });
}

// RF-75: la venta, la baja del animal y el ingreso en finanzas, en una sola operación
function accion_venta($d, $usuario_id) {
    return con_bloqueo('animales', function () use ($d, $usuario_id) {
        $animales = leer_coleccion('animales');
        [$errores, $venta] = armar_venta($d, $animales, leer_coleccion('clientes'), date('Y-m-d'));
        if (count($errores) > 0) {
            return sin_cambios($errores);
        }
        $r = guardar_nuevo('ventas', 'VEN', $venta, $usuario_id);
        $venta = $r['documento'];
        foreach ($animales as $i => $animal) {
            if ($animal['_id'] === $venta['items'][0]['animal_id']) {
                $antes = $animal;
                $animal['activo'] = false;
                $animal['estado'] = 'vendido';
                $animal['en_venta'] = false;
                $animal['baja'] = ['fecha' => $venta['fecha'], 'motivo' => 'venta', 'usuario_id' => $usuario_id];   // RF-14
                $animal['modificado'] = ['fecha_hora' => ahora(), 'usuario_id' => $usuario_id];
                $animal['version']++;
                $animales[$i] = $animal;
                [$a, $b] = diferencias($antes, $animal);
                registrar_auditoria('animales', $animal['_id'], 'baja', $usuario_id, $a, $b);
            }
        }
        escribir_coleccion('animales', $animales);
        guardar_nuevo('finanzas', 'FIN', ['tipo' => 'ingreso', 'fecha' => $venta['fecha'], 'categoria' => 'venta_animal',
            'centro_costo' => 'produccion', 'importe' => $venta['total'], 'comprobante' => $venta['comprobante'],
            'origen' => ['coleccion' => 'ventas', 'id' => $venta['_id']]], $usuario_id);
        return ['ok' => true, 'venta' => $venta['_id']];
    });
}

// RF-80: un pago a cuenta de una venta
function accion_pago($id, $version, $d, $usuario_id) {
    return cambiar_documento('ventas', $id, $version, $usuario_id, function ($venta) use ($d) {
        $e = [];
        $fecha = fecha_valida($d['fecha'] ?? '', date('Y-m-d'), $e);
        if (!positivo($d['importe'] ?? null)) {
            $e[] = 'El importe tiene que ser mayor que 0.';
        }
        $medio = obligatorio($d['medio'] ?? '', 'el medio de pago', $e);
        $pagado = array_sum(array_column($venta['pagos'], 'importe'));
        if (count($e) === 0 && $pagado + $d['importe'] > $venta['total']) {
            $e[] = 'El pago supera lo que falta pagar ($ ' . ($venta['total'] - $pagado) . ').';
        }
        if (count($e) > 0) {
            return [$e, null];
        }
        $venta['pagos'][] = ['fecha' => $fecha, 'importe' => $d['importe'] + 0, 'medio' => $medio];
        if ($pagado + $d['importe'] >= $venta['total']) {
            $venta['estado'] = 'pagada';
        }
        return [[], $venta];
    });
}

// ---------- Consultas ----------
// RF-98 y RN-32: historial de traslados y alimentación de un animal, buscando su id en cada colección
function historial_animal($animal_id) {
    $lineas = [];
    foreach (leer_coleccion('movimientos') as $m) {
        if ($m['activo'] && $m['animal_id'] === $animal_id) {
            $lineas[] = ['fecha' => $m['fecha'], 'tipo' => 'traslado', 'id' => $m['_id'],
                         'detalle' => "{$m['origen']['potrero_id']} → {$m['destino']['potrero_id']} ({$m['motivo']})"];
        }
    }
    foreach (leer_coleccion('alimentacion') as $r) {
        if ($r['activo'] && $r['animal_id'] === $animal_id) {
            $lineas[] = ['fecha' => $r['fecha'], 'tipo' => 'alimentacion', 'id' => $r['_id'],
                         'detalle' => "{$r['alimento']} ({$r['tipo']}), {$r['cantidad_kg']} kg en {$r['ubicacion']['potrero_id']}"];
        }
    }
    usort($lineas, fn($a, $b) => [$b['fecha'], $b['id']] <=> [$a['fecha'], $a['id']]);
    return $lineas;
}

// RF-59: lo sanitario que vence en los próximos $dias días (o ya venció)
function vencimientos_sanitarios($dias) {
    $limite = date('Y-m-d', strtotime("+$dias days"));
    $lista = [];
    foreach (leer_coleccion('animales') as $a) {
        foreach ($a['activo'] ? ($a['sanidad'] ?? []) : [] as $s) {
            if (!empty($s['proximo']) && $s['proximo'] <= $limite) {
                $lista[] = ['animal_id' => $a['_id'], 'animal' => $a['nombre'], 'tipo' => $s['tipo'], 'producto' => $s['producto'],
                            'vence' => $s['proximo'], 'vencido' => $s['proximo'] < date('Y-m-d')];
            }
        }
    }
    usort($lista, fn($x, $y) => strcmp($x['vence'], $y['vence']));
    return $lista;
}

// RF-80: cuenta corriente de cada cliente: lo vendido menos lo pagado
function cuentas_corrientes() {
    $clientes = leer_coleccion('clientes');
    $saldos = [];
    foreach (leer_coleccion('ventas') as $v) {
        if (!$v['activo'] || $v['estado'] === 'anulada') {
            continue;
        }
        $id = $v['cliente_id'];
        $saldos[$id] ??= ['cliente_id' => $id, 'cliente' => buscar_por_id($clientes, $id)['nombre'] ?? $id, 'vendido' => 0, 'pagado' => 0, 'ventas' => []];
        $saldos[$id]['vendido'] += $v['total'];
        $saldos[$id]['pagado'] += array_sum(array_column($v['pagos'], 'importe'));
        $saldos[$id]['ventas'][] = ['id' => $v['_id'], 'version' => $v['version'], 'fecha' => $v['fecha'], 'total' => $v['total'], 'estado' => $v['estado']];
    }
    return array_values(array_map(fn($s) => $s + ['saldo' => $s['vendido'] - $s['pagado']], $saldos));
}

function accion_potrero($id, $version, $d, $usuario_id) {
    return cambiar_documento('establecimientos', $id, $version, $usuario_id, fn($e) => aplicar_potrero($e, $d));
}

function accion_vinculos($id, $version, $d, $usuario_id) {
    $animales = leer_coleccion('animales');
    return cambiar_documento('animales', $id, $version, $usuario_id, fn($a) => aplicar_vinculos($a, $d, $animales));
}
