<?php
// Alertas críticas que ve cada rol (M-7). Las usan el indicador del panel de inicio (la cantidad)
// y la página alertas.php (la lista, con un enlace a dónde resolver cada una). Solo lee.
//   - tanques bajo el nivel mínimo o con la recarga vencida (RF-53): si el rol ve el banco genético
//   - instalaciones con la última temperatura fuera de rango (RF-89): si ve el banco o el campo
//   - vacunas y tratamientos vencidos (RF-59): si ve sanidad

require_once __DIR__ . '/acciones.php';

function alertas_criticas($rol) {
    $letra = fn($modulo) => $rol['permisos'][$modulo] ?? '-';
    $hoy = date('Y-m-d');
    $alertas = [];
    if ($letra('banco_genetico') !== '-') {
        foreach (leer_coleccion('tanques') as $t) {
            if (!$t['activo']) {
                continue;
            }
            $control = end($t['controles']) ?: null;
            if ($control && $control['nivel_cm'] < $t['nivel_minimo_cm']) {
                $alertas[] = ['tipo' => 'Tanque de nitrógeno', 'texto' => "{$t['nombre']}: nivel {$control['nivel_cm']} cm, por debajo del mínimo de {$t['nivel_minimo_cm']} cm",
                              'enlace' => 'centro.php?p=P07'];
            }
            if ($t['proxima_recarga'] < $hoy) {
                $alertas[] = ['tipo' => 'Tanque de nitrógeno', 'texto' => "{$t['nombre']}: la recarga venció el " . date('d/m/Y', strtotime($t['proxima_recarga'])),
                              'enlace' => 'centro.php?p=P07'];
            }
        }
    }
    if ($letra('banco_genetico') !== '-' || $letra('campo') !== '-') {
        foreach (leer_coleccion('instalaciones') as $i) {
            $lectura = end($i['lecturas']) ?: null;
            if ($i['activo'] && $lectura && ($lectura['temperatura'] < $i['temp_min'] || $lectura['temperatura'] > $i['temp_max'])) {
                $alertas[] = ['tipo' => 'Temperatura', 'texto' => "{$i['nombre']}: " . str_replace('.', ',', (string) $lectura['temperatura'])
                              . " °C, fuera del rango de {$i['temp_min']} a {$i['temp_max']} °C", 'enlace' => 'centro.php?p=P07'];
            }
        }
    }
    if ($letra('sanidad') !== '-') {
        foreach (vencimientos_sanitarios(0) as $v) {
            if ($v['vencido']) {
                $alertas[] = ['tipo' => 'Sanidad vencida', 'texto' => "{$v['animal']}: {$v['producto']} venció el " . date('d/m/Y', strtotime($v['vence'])),
                              'enlace' => 'ficha_animal.php?id=' . $v['animal_id']];
            }
        }
    }
    return $alertas;
}

// ¿El rol ve alguna fuente de alertas? (si no, el indicador no aparece)
function ve_alertas($rol) {
    foreach (['banco_genetico', 'campo', 'sanidad'] as $modulo) {
        if (($rol['permisos'][$modulo] ?? '-') !== '-') {
            return true;
        }
    }
    return false;
}
