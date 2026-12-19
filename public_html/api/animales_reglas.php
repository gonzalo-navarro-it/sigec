<?php
// Reglas de negocio de los animales: alta (RF-08) y búsqueda (RF-17).
// Son funciones "puras": reciben los datos y devuelven el resultado; no leen ni
// escriben archivos. Por eso se prueban con datos inventados (pruebas/probar_alta_animal.php).
// Necesita buscar_por_id() de datos/coleccion.php.

require_once __DIR__ . '/datos/coleccion.php';

// Valores permitidos (Diccionario 3.3), en minúscula y sin tildes
const SIGEC_SEXOS    = ['macho', 'hembra'];
const SIGEC_ORIGENES = ['natural', 'ia', 'te', 'fiv', 'clon'];
const SIGEC_CERTEZAS = ['adn', 'declarado'];   // con progenitor conocido; si no, "desconocido" (RN-24)
// Lo que puede elegir una persona: "adn" lo pone solo el sistema al registrar un ADN verificado (RN-15, D-12)
const SIGEC_CERTEZAS_ELEGIBLES = ['declarado', 'desconocido'];
const SIGEC_TIPOS_IDENTIFICACION = ['caravana_visual', 'rfid', 'microchip', 'tatuaje'];
const SIGEC_NOMBRE_IDENTIFICACION = [
    'caravana_visual' => 'caravana', 'rfid' => 'RFID', 'microchip' => 'microchip', 'tatuaje' => 'tatuaje',
];

// ---------- Ayudantes ----------

function texto_limpio($valor) {
    return is_string($valor) ? trim($valor) : '';
}

function es_fecha_valida($fecha) {
    $dia = DateTime::createFromFormat('Y-m-d', $fecha);
    return $dia !== false && $dia->format('Y-m-d') === $fecha;
}

// ¿Qué animal ya usa esta identificación? Mira las activas y las dadas de baja,
// porque una caravana dada de baja tampoco se reutiliza (RN-04, RF-13)
function quien_tiene_identificacion($animales, $tipo, $codigo) {
    foreach ($animales as $animal) {
        foreach ($animal['identificaciones'] ?? [] as $identificacion) {
            if ($identificacion['tipo'] === $tipo && $identificacion['codigo'] === $codigo) {
                return ['animal' => $animal, 'dada_de_baja' => $identificacion['baja'] !== null];
            }
        }
    }
    return null;
}

// RN-03: ¿poner a $progenitor_id como padre o madre de $animal_id forma un ciclo?
// Sube por los ancestros del progenitor: si en algún momento aparece $animal_id, sí.
// En un alta nunca pasa (el animal todavía no tiene id), pero sirve para editar vínculos.
function forma_ciclo($animal_id, $progenitor_id, $animales) {
    $por_revisar = [$progenitor_id];
    $vistos = [];
    while (count($por_revisar) > 0) {
        $id = array_pop($por_revisar);
        if ($id === $animal_id) {
            return true;
        }
        if (isset($vistos[$id])) {
            continue;
        }
        $vistos[$id] = true;
        $ancestro = buscar_por_id($animales, $id);
        if ($ancestro === null) {
            continue;
        }
        foreach (['padre', 'madre'] as $lado) {
            if (!empty($ancestro[$lado]['id'])) {
                $por_revisar[] = $ancestro[$lado]['id'];
            }
        }
        if (!empty($ancestro['donante_id'])) {
            $por_revisar[] = $ancestro['donante_id'];
        }
    }
    return false;
}

// Valida el padre o la madre (RN-02, RN-03, RN-15, RN-24, RN-33). Devuelve [errores, objeto a guardar].
// $vinculo_actual: el vínculo que ya tiene el animal (al editar). Si ya está verificado por ADN y no cambia
// el progenitor, se conserva; nunca se puede poner "adn" a mano (RN-15).
function validar_progenitor($lado, $dato, $especie_id, $nacimiento_cria, $animales, $animal_id = null, $vinculo_actual = null) {
    $id = texto_limpio($dato['id'] ?? '');
    if (($dato['certeza'] ?? '') === 'desconocido') {
        $id = '';   // elegir "desconocido" deja el progenitor sin cargar (RN-24)
    }
    if ($id === '') {
        return [[], ['id' => null, 'certeza' => 'desconocido']];   // RN-24: nunca un animal ficticio
    }

    $nombre_lado   = $lado === 'padre' ? 'El padre' : 'La madre';
    $sexo_esperado = $lado === 'padre' ? 'macho' : 'hembra';
    $errores = [];

    $certeza = $dato['certeza'] ?? '';
    $ya_verificado = $vinculo_actual !== null && ($vinculo_actual['id'] ?? null) === $id && ($vinculo_actual['certeza'] ?? '') === 'adn';
    if ($certeza === 'adn' && !$ya_verificado) {
        $errores[] = "$nombre_lado no puede quedar verificado por ADN a mano: eso lo hace el sistema al registrar un ADN compatible (RN-15). Elegí declarado o desconocido.";
    } elseif (!in_array($certeza, SIGEC_CERTEZAS_ELEGIBLES, true) && !$ya_verificado) {
        $errores[] = "$nombre_lado tiene que tener certeza: declarado o desconocido (RF-18).";
    }

    $progenitor = buscar_por_id($animales, $id);
    if ($progenitor === null || !$progenitor['activo']) {
        $errores[] = "$nombre_lado $id no existe o no está activo (RN-33).";
        return [$errores, null];
    }
    if ($progenitor['sexo'] !== $sexo_esperado) {
        $errores[] = "$nombre_lado tiene que ser $sexo_esperado: {$progenitor['nombre']} ($id) es {$progenitor['sexo']} (RN-02).";
    }
    if ($progenitor['especie_id'] !== $especie_id) {
        $errores[] = "$nombre_lado tiene que ser de la misma especie que la cría: {$progenitor['nombre']} ($id) es de otra (RN-02).";
    }
    if ($nacimiento_cria !== null && $progenitor['nacimiento']['fecha'] >= $nacimiento_cria) {
        $errores[] = "$nombre_lado tiene que haber nacido antes que la cría: {$progenitor['nombre']} ($id) nació el {$progenitor['nacimiento']['fecha']} (RN-02).";
    }
    if ($animal_id !== null && forma_ciclo($animal_id, $id, $animales)) {
        $errores[] = "$nombre_lado no puede ser un descendiente del animal: formaría un ciclo en el árbol (RN-03).";
    }

    return [$errores, ['id' => $id, 'certeza' => $certeza]];
}

// ---------- Alta (RF-08) ----------

// $datos: lo que mandó el formulario. Devuelve ['errores' => [...], 'documento' => [...]].
// Si hay errores, 'documento' es null. El _id y los campos comunes los pone coleccion.php.
// $ids_opcionales: en un parto o un nacimiento de clon, la cría puede nacer sin caravana y queda
// "pendiente de identificar" (RN-20); si trae alguna identificación, igual tiene que ser única (RN-04).
function validar_alta_animal($datos, $animales, $especies, $establecimientos, $hoy, $ids_opcionales = false) {
    $errores = [];

    // Nombre
    $nombre = texto_limpio($datos['nombre'] ?? '');
    if ($nombre === '') {
        $errores[] = 'Falta el nombre.';
    }

    // Especie: si no hay, no se puede revisar el resto (raza, color, categoría, identificación)
    $especie = buscar_por_id($especies, texto_limpio($datos['especie_id'] ?? ''));
    if ($especie === null || !$especie['activo']) {
        $errores[] = 'Elegí una especie del catálogo.';
        return ['errores' => $errores, 'documento' => null];
    }

    // Raza de esa especie y color de esa raza (RN-35)
    $raza = null;
    foreach ($especie['razas'] as $una_raza) {
        if ($una_raza['id'] === ($datos['raza_id'] ?? '')) {
            $raza = $una_raza;
        }
    }
    $color = texto_limpio($datos['color'] ?? '');
    if ($raza === null) {
        $errores[] = "Elegí una raza de la especie {$especie['nombre']}.";
    } elseif (!in_array($color, $raza['colores'], true)) {
        $errores[] = "El color es obligatorio y tiene que ser uno de los que admite {$raza['nombre']}: "
                   . implode(', ', $raza['colores']) . ' (RN-35).';
    }

    // Sexo y categoría de esa especie
    $sexo = $datos['sexo'] ?? '';
    if (!in_array($sexo, SIGEC_SEXOS, true)) {
        $errores[] = 'Elegí el sexo: macho o hembra.';
    }
    $categoria = $datos['categoria'] ?? '';
    if (!in_array($categoria, $especie['categorias'], true)) {
        $errores[] = "La categoría tiene que ser una de {$especie['nombre']}: " . implode(', ', $especie['categorias']) . '.';
    }

    // Nacimiento: fecha válida, no futura, exacta o estimada (RF-09)
    $fecha = texto_limpio($datos['nacimiento']['fecha'] ?? '');
    $nacimiento_ok = es_fecha_valida($fecha) && $fecha <= $hoy;
    if (!$nacimiento_ok) {
        $errores[] = 'La fecha de nacimiento tiene que ser una fecha válida y no puede ser futura.';
    }
    $exacta = ($datos['nacimiento']['exacta'] ?? true) === true;

    // Origen
    $origen = $datos['origen'] ?? '';
    if (!in_array($origen, SIGEC_ORIGENES, true)) {
        $errores[] = 'Elegí el origen: monta natural, IA, TE, FIV o clon.';
    }

    // Ubicación: el potrero pertenece al establecimiento (Diccionario §8)
    $establecimiento = buscar_por_id($establecimientos, texto_limpio($datos['ubicacion']['establecimiento_id'] ?? ''));
    $potrero_id = texto_limpio($datos['ubicacion']['potrero_id'] ?? '');
    if ($establecimiento === null || !$establecimiento['activo']) {
        $errores[] = 'Elegí un establecimiento del catálogo (RN-33).';
    } elseif (!in_array($potrero_id, array_column($establecimiento['potreros'], 'id'), true)) {
        $errores[] = "El potrero tiene que ser uno de {$establecimiento['nombre']} (RN-33).";
    }

    // Identificaciones: las obligatorias de la especie (RF-08) y únicas (RN-04)
    $codigos = is_array($datos['identificaciones'] ?? null) ? $datos['identificaciones'] : [];
    $sin_ninguna = count(array_filter(array_map('texto_limpio', $codigos))) === 0;
    $identificaciones = [];
    foreach (SIGEC_TIPOS_IDENTIFICACION as $tipo) {
        $codigo = texto_limpio($codigos[$tipo] ?? '');
        $nombre_tipo = SIGEC_NOMBRE_IDENTIFICACION[$tipo];
        if ($codigo === '') {
            if (in_array($tipo, $especie['identificacion_obligatoria'], true) && !($ids_opcionales && $sin_ninguna)) {
                $errores[] = "Falta la $nombre_tipo: es obligatoria en {$especie['nombre']} (RF-08).";
            }
            continue;
        }
        $duenio = quien_tiene_identificacion($animales, $tipo, $codigo);
        if ($duenio !== null) {
            $otro = "{$duenio['animal']['nombre']} ({$duenio['animal']['_id']})";
            $errores[] = $duenio['dada_de_baja']
                ? "La $nombre_tipo $codigo fue de $otro y está dada de baja: no se reutiliza (RN-04)."
                : "La $nombre_tipo $codigo ya está registrada en $otro (RN-04).";
        }
        $identificaciones[] = ['tipo' => $tipo, 'codigo' => $codigo, 'alta' => $hoy, 'baja' => null];
    }

    // Genealogía. Clon: sin padre ni madre propios y con donante obligatorio (RN-07, RN-08)
    $especie_id = $especie['_id'];
    $donante_id = null;
    $padre = ['id' => null, 'certeza' => 'desconocido'];
    $madre = ['id' => null, 'certeza' => 'desconocido'];

    if ($origen === 'clon') {
        if (!empty($datos['padre']['id']) || !empty($datos['madre']['id'])) {
            $errores[] = 'Un clon no tiene padre ni madre propios: su genealogía es la de su donante (RN-07).';
        }
        $donante_id = texto_limpio($datos['donante_id'] ?? '');
        $donante = $donante_id === '' ? null : buscar_por_id($animales, $donante_id);
        if ($donante_id === '') {
            $errores[] = 'Un clon necesita su donante genético (RN-07).';
        } elseif ($donante === null || !$donante['activo']) {
            $errores[] = "El donante $donante_id no existe o no está activo (RN-33).";
        } elseif ($donante['sexo'] !== $sexo || $donante['especie_id'] !== $especie_id
                  || $donante['raza_id'] !== ($datos['raza_id'] ?? '')) {
            $errores[] = "El clon tiene que tener el mismo sexo, especie y raza que su donante {$donante['nombre']} ($donante_id) (RN-08).";
        }
    } else {
        if (!empty($datos['donante_id'])) {
            $errores[] = 'Solo un clon tiene donante genético.';
        }
        $nacimiento_cria = $nacimiento_ok ? $fecha : null;
        [$errores_padre, $padre] = validar_progenitor('padre', $datos['padre'] ?? [], $especie_id, $nacimiento_cria, $animales);
        [$errores_madre, $madre] = validar_progenitor('madre', $datos['madre'] ?? [], $especie_id, $nacimiento_cria, $animales);
        $errores = array_merge($errores, $errores_padre, $errores_madre);
    }

    if (count($errores) > 0) {
        return ['errores' => $errores, 'documento' => null];
    }

    // Arranca activo, no a la venta y apto para faena; en equinos se elige (RN-27)
    $apto_faena = $especie['nombre'] === 'Equino' ? (($datos['apto_faena'] ?? true) === true) : true;

    $documento = [
        'nombre'           => $nombre,
        'especie_id'       => $especie_id,
        'raza_id'          => $raza['id'],
        'color'            => $color,
        'sexo'             => $sexo,
        'categoria'        => $categoria,
        'nacimiento'       => ['fecha' => $fecha, 'exacta' => $exacta],
        'origen'           => $origen,
        'estado'           => ($ids_opcionales && $sin_ninguna) ? 'pendiente_identificar' : 'activo',   // RN-20
        'en_venta'         => false,
        'apto_faena'       => $apto_faena,
        'ubicacion'        => ['establecimiento_id' => $establecimiento['_id'], 'potrero_id' => $potrero_id],
        'identificaciones' => $identificaciones,
        'padre'            => $padre,
        'madre'            => $madre,
        'donante_id'       => $donante_id,
    ];
    return ['errores' => [], 'documento' => $documento];
}

// ---------- RF-10: posibles duplicados ----------

// Animales activos con el mismo nombre (sin importar mayúsculas) y la misma fecha de nacimiento.
// No es un error: puede ser otro animal; quien carga lo confirma. (La identificación repetida sí es un error, RN-04.)
function posibles_duplicados($datos, $animales) {
    $nombre = mb_strtolower(texto_limpio($datos['nombre'] ?? ''));
    $fecha = texto_limpio($datos['nacimiento']['fecha'] ?? '');
    $iguales = [];
    foreach ($animales as $a) {
        if ($a['activo'] && mb_strtolower($a['nombre']) === $nombre && $a['nacimiento']['fecha'] === $fecha) {
            $iguales[] = $a['nombre'] . ' (' . $a['_id'] . '), nacido el ' . $fecha;
        }
    }
    return $iguales;
}

// ---------- Búsqueda (RF-17) ----------

// Busca por cualquier identificación vigente (código exacto) o por parte del nombre.
// Devuelve un resumen de cada animal activo que coincide.
function buscar_animales($animales, $texto) {
    $texto = trim($texto);
    $encontrados = [];
    foreach ($animales as $animal) {
        if (!$animal['activo']) {
            continue;
        }
        $coincide = $texto !== '' && mb_stripos($animal['nombre'], $texto) !== false;
        foreach ($animal['identificaciones'] as $identificacion) {
            if ($identificacion['baja'] === null && $identificacion['codigo'] === $texto) {
                $coincide = true;
            }
        }
        if ($coincide) {
            $encontrados[] = resumen_animal($animal);
        }
    }
    return $encontrados;
}

// Los datos básicos de un animal para listas y buscadores
function resumen_animal($animal) {
    $vigentes = [];
    foreach ($animal['identificaciones'] as $identificacion) {
        if ($identificacion['baja'] === null) {
            $vigentes[$identificacion['tipo']] = $identificacion['codigo'];
        }
    }
    return [
        '_id'              => $animal['_id'],
        'nombre'           => $animal['nombre'],
        'especie_id'       => $animal['especie_id'],
        'raza_id'          => $animal['raza_id'],
        'sexo'             => $animal['sexo'],
        'categoria'        => $animal['categoria'],
        'nacimiento'       => $animal['nacimiento'],
        'identificaciones' => $vigentes,
        'potrero_id'       => $animal['ubicacion']['potrero_id'],
    ];
}
