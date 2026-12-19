<?php
// Reglas de la ficha ADN y DEP (P04, CU-04): RF-16, RF-23, RF-24, RF-25, RN-15, RN-19.
// Funciones "puras": reciben datos y devuelven resultados, sin leer ni escribir archivos.

require_once __DIR__ . '/animales_reglas.php';

const SIGEC_ROLES_GENETICA = ['R11'];   // RF-23, RF-24 y RF-25: los carga el genetista
const SIGEC_RESULTADOS_ADN = [
    'filiacion'      => ['verificada', 'excluida'],
    'identidad_clon' => ['confirmada', 'rechazada'],
];
const SIGEC_PROGENITORES = ['padre', 'madre', 'ambos'];

// ¿Cuánto de la genética ve un rol? Sale de su letra en el módulo genealogía (DERS 3.4)
//   completa: T, E, L, A, N · publica: P, C (solo lo que se publica en el catálogo) · ninguna: -
function nivel_genetica($letra) {
    if (in_array($letra, ['T', 'E', 'L', 'A', 'N'], true)) {
        return 'completa';
    }
    if (in_array($letra, ['P', 'C'], true)) {
        return 'publica';
    }
    return 'ninguna';   // finanzas nunca ve genealogía, DEP ni ADN (RN-19)
}

// La última evaluación de cada característica (una nueva nunca pisa a la anterior: RF-23)
function dep_actuales($dep, $solo_publicas = false) {
    $ultimas = [];
    foreach ($dep as $evaluacion) {
        if ($solo_publicas && !$evaluacion['publico']) {
            continue;
        }
        $clave = $evaluacion['caracteristica'];
        if (!isset($ultimas[$clave]) || $evaluacion['fecha'] >= $ultimas[$clave]['fecha']) {
            $ultimas[$clave] = $evaluacion;
        }
    }
    return array_values($ultimas);
}

// Estado de la filiación para el semáforo de la P04: el último ADN de filiación manda;
// sin ADN, el vínculo es "declarada"
function estado_filiacion($animal) {
    $ultimo = null;
    foreach ($animal['adn'] ?? [] as $muestra) {
        if ($muestra['tipo'] === 'filiacion' && ($ultimo === null || $muestra['fecha'] >= $ultimo['fecha'])) {
            $ultimo = $muestra;
        }
    }
    return $ultimo === null ? 'declarada' : $ultimo['resultado'];
}

function nombre_de($animales, $id) {
    $animal = $id === null ? null : buscar_por_id($animales, $id);
    return $animal === null ? null : $animal['nombre'];
}

// Arma la ficha según lo que puede ver quien la pide (RF-16)
function armar_ficha($animal, $animales, $especies, $establecimientos, $letra_genealogia, $puede_editar) {
    $especie = buscar_por_id($especies, $animal['especie_id']);
    $raza = null;
    foreach ($especie['razas'] ?? [] as $una) {
        if ($una['id'] === $animal['raza_id']) {
            $raza = $una;
        }
    }
    $establecimiento = buscar_por_id($establecimientos, $animal['ubicacion']['establecimiento_id']);
    $potrero = null;
    foreach ($establecimiento['potreros'] ?? [] as $uno) {
        if ($uno['id'] === $animal['ubicacion']['potrero_id']) {
            $potrero = $uno;
        }
    }
    $nivel = nivel_genetica($letra_genealogia);

    $ficha = [
        '_id' => $animal['_id'], 'nombre' => $animal['nombre'], 'version' => $animal['version'],
        'especie' => $especie['nombre'] ?? '', 'raza' => $raza['nombre'] ?? '', 'color' => $animal['color'],
        'sexo' => $animal['sexo'], 'categoria' => $animal['categoria'], 'nacimiento' => $animal['nacimiento'],
        'origen' => $animal['origen'], 'estado' => $animal['estado'], 'en_venta' => $animal['en_venta'],
        'activo' => $animal['activo'],
        'ubicacion' => ['establecimiento' => $establecimiento['nombre'] ?? '', 'potrero' => $potrero['nombre'] ?? $animal['ubicacion']['potrero_id']],
        'identificaciones' => $animal['identificaciones'],
        'nivel_genetica' => $nivel,
        'puede_editar' => $puede_editar,
    ];
    if ($nivel === 'ninguna') {
        return $ficha;
    }

    // Genealogía: padres (o donante, si es un clon) con su certeza
    foreach (['padre', 'madre'] as $lado) {
        $ficha[$lado] = $animal[$lado] + ['nombre' => nombre_de($animales, $animal[$lado]['id'])];
    }
    $ficha['donante'] = $animal['donante_id'] === null ? null
        : ['id' => $animal['donante_id'], 'nombre' => nombre_de($animales, $animal['donante_id'])];
    $ficha['estado_filiacion'] = estado_filiacion($animal);

    if ($nivel === 'publica') {
        $ficha['dep_actuales'] = dep_actuales($animal['dep'] ?? [], true);   // solo las que se publican
        return $ficha;
    }

    $ficha['adn']                = $animal['adn'] ?? [];
    $ficha['dep_actuales']       = dep_actuales($animal['dep'] ?? []);
    $ficha['dep_historial']      = $animal['dep'] ?? [];
    $ficha['registro']           = $animal['registro'] ?? null;
    $ficha['consanguinidad']     = $animal['consanguinidad'] ?? null;
    $ficha['composicion_racial'] = $animal['composicion_racial'] ?? [];
    $ficha['defectos']           = $animal['defectos'] ?? [];
    return $ficha;
}

// ---------- Cargar un resultado de ADN (RF-24, RN-15) ----------
// Devuelve ['errores' => [...], 'animal' => animal cambiado, 'avisos' => [...]]
function aplicar_adn($animal, $datos, $hoy) {
    $errores = [];
    $avisos  = [];
    $tipo       = $datos['tipo'] ?? '';
    $resultado  = $datos['resultado'] ?? '';
    $muestra    = texto_limpio($datos['muestra'] ?? '');
    $laboratorio = texto_limpio($datos['laboratorio'] ?? '');
    $fecha      = texto_limpio($datos['fecha'] ?? '');
    $progenitor = $datos['progenitor'] ?? '';

    if ($muestra === '' || $laboratorio === '') {
        $errores[] = 'Faltan el código de la muestra o el laboratorio.';
    }
    if (!es_fecha_valida($fecha) || $fecha > $hoy) {
        $errores[] = 'La fecha del resultado tiene que ser válida y no puede ser futura.';
    }
    if (!isset(SIGEC_RESULTADOS_ADN[$tipo])) {
        $errores[] = 'El tipo de ADN tiene que ser filiación o identidad clon–donante.';
        return ['errores' => $errores, 'animal' => null, 'avisos' => []];
    }
    if (!in_array($resultado, SIGEC_RESULTADOS_ADN[$tipo], true)) {
        $errores[] = 'El resultado tiene que ser ' . implode(' o ', SIGEC_RESULTADOS_ADN[$tipo]) . '.';
    }

    $lados = [];
    if ($tipo === 'filiacion') {
        if (!in_array($progenitor, SIGEC_PROGENITORES, true)) {
            $errores[] = 'Elegí a qué progenitor se aplica: padre, madre o ambos.';
        } else {
            $lados = $progenitor === 'ambos' ? ['padre', 'madre'] : [$progenitor];
            foreach ($lados as $lado) {
                if ($animal[$lado]['id'] === null) {
                    $errores[] = $lado === 'padre'
                        ? 'No hay padre cargado: no hay vínculo que verificar.'
                        : 'No hay madre cargada: no hay vínculo que verificar.';
                }
            }
        }
    } elseif ($animal['origen'] !== 'clon') {
        $errores[] = 'La identidad clon–donante solo se registra en un clon.';
    }

    if (count($errores) > 0) {
        return ['errores' => $errores, 'animal' => null, 'avisos' => []];
    }

    $registro = ['muestra' => $muestra, 'laboratorio' => $laboratorio, 'tipo' => $tipo];
    if ($tipo === 'filiacion') {
        $registro['progenitor'] = $progenitor;
    }
    $registro += ['fecha' => $fecha, 'resultado' => $resultado];
    $animal['adn'] = array_merge($animal['adn'] ?? [], [$registro]);   // se suma, nunca pisa

    // RN-15: compatible -> verificada; excluye -> se desvincula ese progenitor y se avisa
    foreach ($lados as $lado) {
        if ($resultado === 'verificada') {
            $animal[$lado]['certeza'] = 'adn';
        } else {
            $avisos[] = "El ADN excluyó al $lado {$animal[$lado]['id']}: se desvinculó y quedó como desconocido (RN-15).";
            $animal[$lado] = ['id' => null, 'certeza' => 'desconocido'];
        }
    }
    if ($tipo === 'identidad_clon') {
        if ($resultado === 'confirmada' && $animal['estado'] === 'pendiente_verificacion') {
            $animal['estado'] = 'activo';
        }
        if ($resultado === 'rechazada') {
            $avisos[] = 'El ADN rechazó la identidad con el donante: revisá el proyecto de clonación.';
        }
    }
    return ['errores' => [], 'animal' => $animal, 'avisos' => $avisos];
}

// ---------- Sumar una evaluación de DEP (RF-23) ----------
// $datos: { fecha, fuente, valores: [{ caracteristica, valor, precision }] }
function aplicar_dep($animal, $datos, $hoy) {
    $errores = [];
    $fecha  = texto_limpio($datos['fecha'] ?? '');
    $fuente = texto_limpio($datos['fuente'] ?? '');
    if (!es_fecha_valida($fecha) || $fecha > $hoy) {
        $errores[] = 'La fecha de la evaluación tiene que ser válida y no puede ser futura.';
    }
    if ($fuente === '') {
        $errores[] = 'Falta la fuente de la evaluación (por ejemplo, la asociación).';
    }
    $nuevas = [];
    foreach ($datos['valores'] ?? [] as $i => $fila) {
        $caracteristica = texto_limpio($fila['caracteristica'] ?? '');
        $valor     = $fila['valor'] ?? null;
        $precision = $fila['precision'] ?? null;
        $numero = $i + 1;
        if ($caracteristica === '' || !is_numeric($valor)) {
            $errores[] = "Fila $numero: falta la característica o el valor no es un número.";
            continue;
        }
        if (!is_numeric($precision) || $precision < 0 || $precision > 1) {
            $errores[] = "Fila $numero: la precisión va de 0 a 1.";
            continue;
        }
        $nuevas[] = ['caracteristica' => $caracteristica, 'valor' => $valor + 0, 'precision' => $precision + 0,
                     'fecha' => $fecha, 'fuente' => $fuente, 'publico' => false];
    }
    if (count($nuevas) === 0 && count($errores) === 0) {
        $errores[] = 'Cargá al menos una característica.';
    }
    if (count($errores) > 0) {
        return ['errores' => $errores, 'animal' => null];
    }
    $animal['dep'] = array_merge($animal['dep'] ?? [], $nuevas);   // se suma, nunca pisa (RF-23)
    return ['errores' => [], 'animal' => $animal];
}

// ---------- Marcar qué DEP se publican en el catálogo (CU-04, paso 5) ----------
// $datos: { indice, publico } — el índice de la evaluación dentro de la lista dep
function aplicar_publicar_dep($animal, $datos) {
    $indice = $datos['indice'] ?? null;
    if (!is_int($indice) || !isset($animal['dep'][$indice])) {
        return ['errores' => ['Esa evaluación de DEP no existe.'], 'animal' => null];
    }
    $animal['dep'][$indice]['publico'] = ($datos['publico'] ?? false) === true;
    return ['errores' => [], 'animal' => $animal];
}

// ---------- Registro genealógico (RF-25) ----------
// $datos: { asociacion, numero, estado, acepta_clones }
function aplicar_registro($animal, $datos) {
    $asociacion = texto_limpio($datos['asociacion'] ?? '');
    $numero     = texto_limpio($datos['numero'] ?? '');
    $estado     = texto_limpio($datos['estado'] ?? '');
    $errores = [];
    if ($asociacion === '' || $numero === '' || $estado === '') {
        $errores[] = 'Completá la asociación, el número de registro y el estado de la inscripción.';
    }
    if (count($errores) > 0) {
        return ['errores' => $errores, 'animal' => null, 'avisos' => []];
    }
    $acepta = ($datos['acepta_clones'] ?? false) === true;
    $avisos = ($animal['origen'] === 'clon' && !$acepta)
        ? ['Este animal es un clon y ese registro no acepta clones: revisá la inscripción (RF-25).'] : [];
    $animal['registro'] = ['asociacion' => $asociacion, 'numero' => $numero, 'estado' => $estado, 'acepta_clones' => $acepta];
    return ['errores' => [], 'animal' => $animal, 'avisos' => $avisos];
}
