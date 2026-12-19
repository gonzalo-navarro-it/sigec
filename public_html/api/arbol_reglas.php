<?php
// Reglas del árbol genealógico (P03, CU-03, RF-18 a RF-20, RN-06, RN-07).
// Funciones "puras": reciben los animales y devuelven el árbol; no leen ni escriben archivos.

require_once __DIR__ . '/animales_reglas.php';

const SIGEC_GENERACIONES_MIN = 3;
const SIGEC_GENERACIONES_MAX = 5;   // RF-20: hasta 5 generaciones

// Los progenitores "genéticos" de un animal. Un clon no tiene padre ni madre propios:
// su genealogía es la de su donante (RN-07). Devuelve [padre, madre, donante o null].
function progenitores_geneticos($animal, $animales) {
    if ($animal['origen'] === 'clon' && !empty($animal['donante_id'])) {
        $donante = buscar_por_id($animales, $animal['donante_id']);
        if ($donante !== null) {
            return [$donante['padre'], $donante['madre'], $donante];
        }
    }
    return [$animal['padre'], $animal['madre'], null];
}

// Una casilla del árbol. $certeza: cómo está verificado el vínculo con su cría.
// $generaciones: cuántas generaciones faltan dibujar contando esta.
function armar_arbol($animales, $id, $generaciones, $certeza = null) {
    $animal = $id === null ? null : buscar_por_id($animales, $id);
    if ($animal === null) {
        // RN-24: un progenitor desconocido es una casilla vacía, nunca un animal inventado
        return ['id' => null, 'nombre' => null, 'certeza' => 'desconocido'];
    }
    $vigentes = resumen_animal($animal)['identificaciones'];
    $casilla = [
        'id'       => $animal['_id'],
        'nombre'   => $animal['nombre'],
        'rp'       => $animal['registro']['numero'] ?? null,
        'caravana' => $vigentes['caravana_visual'] ?? ($vigentes['microchip'] ?? null),
        'sexo'     => $animal['sexo'],
        'nacimiento' => $animal['nacimiento']['fecha'],
        'certeza'  => $certeza,
        'es_clon'  => $animal['origen'] === 'clon',
        'donante'  => null,
    ];
    if ($generaciones <= 1) {
        return $casilla;
    }
    [$padre, $madre, $donante] = progenitores_geneticos($animal, $animales);
    if ($donante !== null) {
        $casilla['donante'] = ['id' => $donante['_id'], 'nombre' => $donante['nombre']];
    }
    $casilla['padre'] = armar_arbol($animales, $padre['id'], $generaciones - 1, $padre['certeza']);
    $casilla['madre'] = armar_arbol($animales, $madre['id'], $generaciones - 1, $madre['certeza']);
    return $casilla;
}

// Cuántas generaciones pidió la pantalla, dentro de 3 a 5 (y 3 como máximo en la vista pública)
function generaciones_pedidas($valor, $nivel) {
    $n = (int) $valor;
    $n = max(SIGEC_GENERACIONES_MIN, min(SIGEC_GENERACIONES_MAX, $n === 0 ? SIGEC_GENERACIONES_MIN : $n));
    return $nivel === 'publica' ? SIGEC_GENERACIONES_MIN : $n;
}
