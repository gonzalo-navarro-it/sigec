<?php
// Cálculo de consanguinidad y planes de cruzamiento (P05, CU-05, RF-21, RF-22, RF-26, RF-27,
// RN-05, RN-09). Funciones "puras": reciben los animales y devuelven números; no tocan archivos.
//
// Cómo se calcula (coeficiente de Wright con la tabla de parentesco):
//   parentesco(x, x) = 1/2 · (1 + F(x))            F(x) = consanguinidad de x
//   parentesco(x, y) = 1/2 · [parentesco(padre de y, x) + parentesco(madre de y, x)]
//                      donde y es el más joven de los dos (así nunca se abre un ancestro del otro)
//   F(cría de M × H) = parentesco(M, H)
// Un progenitor desconocido aporta 0. Un clon y su donante son el mismo individuo (RN-09).

require_once __DIR__ . '/animales_reglas.php';

const SIGEC_UMBRAL_CONSANGUINIDAD = 6.25;   // RN-05: la de cruzar primos hermanos

// RN-09: para la genética, un clon "es" su donante (si el donante también es clon, se sigue)
function individuo_genetico($id, $animales) {
    $vistos = [];
    while ($id !== null && !isset($vistos[$id])) {
        $vistos[$id] = true;
        $animal = buscar_por_id($animales, $id);
        if ($animal === null || $animal['origen'] !== 'clon' || empty($animal['donante_id'])) {
            return $id;
        }
        $id = $animal['donante_id'];
    }
    return $id;
}

function parentesco($a, $b, $animales, &$memo = []) {
    if ($a === null || $b === null) {
        return 0.0;
    }
    $a = individuo_genetico($a, $animales);
    $b = individuo_genetico($b, $animales);
    $clave = strcmp($a, $b) < 0 ? "$a|$b" : "$b|$a";
    if (isset($memo[$clave])) {
        return $memo[$clave];
    }
    $animal_a = buscar_por_id($animales, $a);
    $animal_b = buscar_por_id($animales, $b);
    if ($animal_a === null || $animal_b === null) {
        return $memo[$clave] = 0.0;
    }
    if ($a === $b) {
        return $memo[$clave] = 0.5 * (1 + parentesco($animal_a['padre']['id'], $animal_a['madre']['id'], $animales, $memo));
    }
    // Se abre el más joven: un ancestro siempre nace antes que su descendiente (RN-02)
    [$joven, $otro] = $animal_a['nacimiento']['fecha'] >= $animal_b['nacimiento']['fecha'] ? [$animal_a, $b] : [$animal_b, $a];
    return $memo[$clave] = 0.5 * (parentesco($joven['padre']['id'], $otro, $animales, $memo)
                                + parentesco($joven['madre']['id'], $otro, $animales, $memo));
}

// Consanguinidad esperada de la cría de macho × hembra, en % con 2 decimales (RF-21)
function consanguinidad_cruza($macho_id, $hembra_id, $animales) {
    return round(parentesco($macho_id, $hembra_id, $animales) * 100, 2);
}

// Consanguinidad de un animal ya nacido: la de la cruza de sus padres genéticos
function consanguinidad_animal($id, $animales) {
    $animal = buscar_por_id($animales, individuo_genetico($id, $animales));
    return $animal === null ? 0.0 : consanguinidad_cruza($animal['padre']['id'], $animal['madre']['id'], $animales);
}

// Composición racial de un animal: la guardada o, si no hay, 100 % de su raza
function composicion_de($animal) {
    return !empty($animal['composicion_racial']) ? $animal['composicion_racial'] : [['raza_id' => $animal['raza_id'], 'porcentaje' => 100]];
}

// RF-22: la cría lleva la mitad de cada padre
function composicion_cruza($macho, $hembra) {
    $total = [];
    foreach ([composicion_de($macho), composicion_de($hembra)] as $composicion) {
        foreach ($composicion as $parte) {
            $total[$parte['raza_id']] = ($total[$parte['raza_id']] ?? 0) + $parte['porcentaje'] / 2;
        }
    }
    arsort($total);
    $lista = [];
    foreach ($total as $raza_id => $porcentaje) {
        $lista[] = ['raza_id' => $raza_id, 'porcentaje' => round($porcentaje, 2)];
    }
    return $lista;
}

// Todo lo que muestra la P05 para una cruza, o los errores si no se puede cruzar
function evaluar_cruza($macho_id, $hembra_id, $animales) {
    $macho  = buscar_por_id($animales, $macho_id);
    $hembra = buscar_por_id($animales, $hembra_id);
    $errores = [];
    if ($macho === null || !$macho['activo']) {
        $errores[] = 'Elegí un macho activo.';
    } elseif ($macho['sexo'] !== 'macho') {
        $errores[] = "{$macho['nombre']} no es macho (RN-02).";
    }
    if ($hembra === null || !$hembra['activo']) {
        $errores[] = 'Elegí una hembra activa.';
    } elseif ($hembra['sexo'] !== 'hembra') {
        $errores[] = "{$hembra['nombre']} no es hembra (RN-02).";
    }
    if (count($errores) === 0 && $macho['especie_id'] !== $hembra['especie_id']) {
        $errores[] = 'El macho y la hembra tienen que ser de la misma especie (RN-02).';
    }
    if (count($errores) > 0) {
        return ['errores' => $errores];
    }
    $consanguinidad = consanguinidad_cruza($macho_id, $hembra_id, $animales);
    return [
        'errores' => [],
        'macho' => ['id' => $macho['_id'], 'nombre' => $macho['nombre']],
        'hembra' => ['id' => $hembra['_id'], 'nombre' => $hembra['nombre']],
        'consanguinidad_esperada' => $consanguinidad,
        'supera_umbral' => $consanguinidad > SIGEC_UMBRAL_CONSANGUINIDAD,                       // RN-05
        'composicion_esperada' => composicion_cruza($macho, $hembra),                          // RF-22
        'defectos_compartidos' => array_values(array_intersect($macho['defectos'] ?? [], $hembra['defectos'] ?? [])), // RF-26
        'mismo_individuo' => individuo_genetico($macho_id, $animales) === individuo_genetico($hembra_id, $animales),
    ];
}

// Arma el documento del plan (Diccionario 4.2). Si supera el umbral, la justificación es obligatoria.
function armar_plan($evaluacion, $justificacion, $genetista_id) {
    $justificacion = texto_limpio($justificacion);
    if ($evaluacion['supera_umbral'] && $justificacion === '') {
        return ['errores' => ['La consanguinidad esperada supera el ' . str_replace('.', ',', SIGEC_UMBRAL_CONSANGUINIDAD)
            . ' %: escribí la justificación para que la gerencia la evalúe (RN-05).'], 'plan' => null];
    }
    return ['errores' => [], 'plan' => [
        'macho_id'                => $evaluacion['macho']['id'],
        'hembra_id'               => $evaluacion['hembra']['id'],
        'consanguinidad_esperada' => $evaluacion['consanguinidad_esperada'],
        'composicion_esperada'    => $evaluacion['composicion_esperada'],
        'estado'                  => 'propuesto',   // queda frenado hasta que la gerencia decida (RF-28)
        'genetista_id'            => $genetista_id,
        'aprobador_id'            => null,
        'justificacion'           => $justificacion === '' ? null : $justificacion,
    ]];
}

// La gerencia aprueba o rechaza un plan propuesto (RF-28)
function decidir_plan($plan, $decision, $aprobador_id) {
    if ($plan['estado'] !== 'propuesto') {
        return ['errores' => ['Este plan ya fue ' . $plan['estado'] . '.'], 'plan' => null];
    }
    if (!in_array($decision, ['aprobado', 'rechazado'], true)) {
        return ['errores' => ['La decisión tiene que ser aprobar o rechazar.'], 'plan' => null];
    }
    $plan['estado'] = $decision;
    $plan['aprobador_id'] = $aprobador_id;
    return ['errores' => [], 'plan' => $plan];
}
