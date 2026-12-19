<?php
// Reglas de las acciones con flujo propio (P06, P08, P11). Funciones "puras".
//   baja (RF-14), preñez (RF-31), parto (RF-32), identificar (RF-13, RN-20), etapas de clonación
//   (RF-36, RF-37, RN-11, RN-23), nacimiento del clon (RF-44, RN-08, RN-12, RN-29) y venta (RF-75, RN-18).

require_once __DIR__ . '/registros_reglas.php';

const SIGEC_ETAPAS_CLONACION = ['autorizacion', 'biopsia', 'linea_celular', 'transferencia_nuclear',
    'transferencia_receptora', 'gestacion', 'nacimiento', 'verificacion_adn', 'cierre'];   // RF-37, orden fijo

// ---------- RF-14: baja lógica por muerte o descarte (la venta va por P11) ----------
function aplicar_baja($animal, $d, $hoy, $usuario_id) {
    $e = [];
    $motivo = una_de($d['motivo'] ?? '', ['muerte', 'descarte'], 'El motivo', $e);
    $fecha = fecha_valida($d['fecha'] ?? '', $hoy, $e);
    if (!$animal['activo']) {
        $e[] = 'Ese animal ya está dado de baja.';
    }
    if (count($e) > 0) {
        return [$e, null];
    }
    $animal['activo'] = false;
    $animal['estado'] = $motivo === 'muerte' ? 'muerto' : 'descarte';
    $animal['en_venta'] = false;
    $animal['baja'] = ['fecha' => $fecha, 'motivo' => $motivo, 'usuario_id' => $usuario_id];   // RN-21: no se borra
    return [[], $animal];
}

// ---------- RF-31: diagnóstico de preñez y fecha probable de parto ----------
function aplicar_prenez($servicio, $d, $animales, $especies, $hoy) {
    $e = [];
    $diagnostico = una_de($d['diagnostico'] ?? '', ['prenada', 'vacia', 'pendiente'], 'El diagnóstico', $e);
    $fecha = fecha_valida($d['fecha'] ?? '', $hoy, $e, 'La fecha del diagnóstico');
    if ($fecha !== null && $fecha < substr($servicio['fecha_hora'], 0, 10)) {
        $e[] = 'El diagnóstico no puede ser anterior al servicio.';
    }
    if (count($e) > 0) {
        return [$e, null];
    }
    $hembra = buscar_por_id($animales, $servicio['hembra_id']);
    $gestacion = buscar_por_id($especies, $hembra['especie_id'] ?? '')['gestacion_dias'] ?? 283;
    $probable = $diagnostico === 'prenada'
        ? date('Y-m-d', strtotime(substr($servicio['fecha_hora'], 0, 10) . " +$gestacion days")) : null;
    $servicio['prenez'] = ['diagnostico' => $diagnostico, 'fecha' => $fecha, 'fecha_probable_parto' => $probable];
    return [[], $servicio];
}

// ---------- RF-32: parto, incluso múltiple; crea la ficha de cada cría ----------
// $d: { fecha, facilidad, observaciones, crias: [{ nombre, sexo, color, identificaciones }] }
// Devuelve [errores, servicio con el parto, crías a dar de alta, avisos]
function armar_parto($servicio, $d, $animales, $especies, $establecimientos, $hoy) {
    $e = [];
    if (!empty($servicio['parto'])) {
        $e[] = 'Este servicio ya tiene un parto registrado.';
    }
    $fecha = fecha_valida($d['fecha'] ?? '', $hoy, $e, 'La fecha del parto');
    $facilidad = una_de($d['facilidad'] ?? '', ['normal', 'asistido', 'cesarea'], 'La facilidad', $e);
    $crias = is_array($d['crias'] ?? null) ? $d['crias'] : [];
    if (count($crias) === 0) {
        $e[] = 'Cargá al menos una cría.';
    }
    $madre = buscar_por_id($animales, $servicio['hembra_id']);
    $especie = buscar_por_id($especies, $madre['especie_id'] ?? '');
    $categorias = ['Bovino' => ['macho' => 'ternero', 'hembra' => 'ternero'], 'Ovino' => ['macho' => 'cordero', 'hembra' => 'cordero'],
                   'Equino' => ['macho' => 'potrillo', 'hembra' => 'potranca']][$especie['nombre'] ?? ''] ?? null;
    $documentos = [];
    $hasta_ahora = $animales;
    foreach ($crias as $n => $c) {
        $datos = [
            'nombre' => $c['nombre'] ?? '', 'especie_id' => $madre['especie_id'] ?? '', 'raza_id' => $madre['raza_id'] ?? '',
            'color' => $c['color'] ?? '', 'sexo' => $c['sexo'] ?? '', 'categoria' => $categorias[$c['sexo'] ?? ''] ?? '',
            'nacimiento' => ['fecha' => $fecha, 'exacta' => true], 'origen' => $servicio['tipo'],
            'ubicacion' => $madre['ubicacion'] ?? [], 'identificaciones' => $c['identificaciones'] ?? [],
            'padre' => $servicio['macho_id'] ? ['id' => $servicio['macho_id'], 'certeza' => 'declarado'] : [],
            'madre' => ['id' => $servicio['hembra_id'], 'certeza' => 'declarado'],   // en TE, la donante (RN-06)
        ];
        $revision = validar_alta_animal($datos, $hasta_ahora, $especies, $establecimientos, $hoy, true);   // RN-20
        foreach ($revision['errores'] as $error) {
            $e[] = 'Cría ' . ($n + 1) . ": $error";
        }
        if ($revision['documento'] !== null) {
            $documentos[] = $revision['documento'];
            $hasta_ahora[] = ['_id' => 'NUEVA-' . $n, 'identificaciones' => $revision['documento']['identificaciones']] + $revision['documento'];
        }
    }
    if (count($e) > 0) {
        return [$e, null, [], []];
    }
    // RF-32: en bovinos, la hembra melliza de un macho es posible freemartin
    $avisos = [];
    $sexos = array_column($documentos, 'sexo');
    $observaciones = texto_limpio($d['observaciones'] ?? '');
    if (($especie['nombre'] ?? '') === 'Bovino' && in_array('macho', $sexos, true) && in_array('hembra', $sexos, true)) {
        $avisos[] = 'Atención: la hembra es melliza de un macho: posible freemartinismo (RF-32).';
        $observaciones = trim($observaciones . ' Posible freemartinismo en la hembra.');
    }
    $servicio['parto'] = ['fecha' => $fecha, 'facilidad' => $facilidad, 'crias' => [], 'observaciones' => $observaciones ?: null];
    return [[], $servicio, $documentos, $avisos];
}

// ---------- RF-13 y RN-20: aplicar la caravana, RFID o microchip a un animal pendiente ----------
function aplicar_identificar($animal, $d, $animales, $especies, $hoy) {
    $e = [];
    $especie = buscar_por_id($especies, $animal['especie_id']);
    $vigentes = array_column(array_filter($animal['identificaciones'], fn($i) => $i['baja'] === null), 'codigo', 'tipo');
    $codigos = is_array($d['identificaciones'] ?? null) ? $d['identificaciones'] : [];
    $nuevas = [];
    foreach ($codigos as $tipo => $codigo) {
        $codigo = texto_limpio($codigo);
        if ($codigo === '' || !in_array($tipo, SIGEC_TIPOS_IDENTIFICACION, true)) {
            continue;
        }
        if (isset($vigentes[$tipo])) {
            $e[] = "Ya tiene $tipo {$vigentes[$tipo]}.";
            continue;
        }
        $duenio = quien_tiene_identificacion($animales, $tipo, $codigo);
        if ($duenio !== null) {
            $e[] = "La identificación $codigo ya es de {$duenio['animal']['nombre']} ({$duenio['animal']['_id']}): no se repite ni se reutiliza (RN-04).";
        }
        $nuevas[] = ['tipo' => $tipo, 'codigo' => $codigo, 'alta' => $hoy, 'baja' => null];
        $vigentes[$tipo] = $codigo;
    }
    foreach ($especie['identificacion_obligatoria'] as $obligatoria) {
        if (!isset($vigentes[$obligatoria])) {
            $e[] = "Falta la identificación $obligatoria, obligatoria en {$especie['nombre']} (RF-08).";
        }
    }
    if (count($e) > 0) {
        return [$e, null];
    }
    $animal['identificaciones'] = array_merge($animal['identificaciones'], $nuevas);
    if ($animal['estado'] === 'pendiente_identificar') {
        $animal['estado'] = 'activo';   // RN-20
    }
    return [[], $animal];
}

// ---------- Clonación ----------
// RF-36 y RN-11: la gerencia aprueba o rechaza; sin aprobación no arranca
function decidir_proyecto($proyecto, $decision, $aprobador_id) {
    if ($proyecto['estado'] !== 'pendiente_aprobacion') {
        return [['Este proyecto ya no está pendiente de aprobación.'], null];
    }
    if (!in_array($decision, ['aprobar', 'rechazar'], true)) {
        return [['La decisión tiene que ser aprobar o rechazar.'], null];
    }
    $proyecto['estado'] = $decision === 'aprobar' ? 'en_curso' : 'cancelado';
    $proyecto['aprobador_id'] = $aprobador_id;
    return [[], $proyecto];
}

function clones_del_proyecto($proyecto) {
    return count(array_filter($proyecto['etapas'], fn($etapa) => $etapa['tipo'] === 'nacimiento'));
}

// RF-37 y RN-23: cada etapa en orden; no se salta ninguna. El nacimiento va por armar_clon().
function aplicar_etapa($proyecto, $d, $hoy, $usuario_id, $animales = []) {
    $e = [];
    if ($proyecto['estado'] !== 'en_curso') {
        return [['El proyecto no está en curso: primero lo tiene que aprobar la gerencia (RN-11).'], null];
    }
    $tipo = $d['tipo'] ?? '';
    $actual = array_search($proyecto['etapa_actual'], SIGEC_ETAPAS_CLONACION, true);
    $pedida = array_search($tipo, SIGEC_ETAPAS_CLONACION, true);
    if ($pedida === false) {
        return [['Esa etapa no existe.'], null];
    }
    if ($tipo === 'nacimiento') {
        return [['El nacimiento se registra con los datos del clon (RF-44).'], null];
    }
    if ($pedida !== $actual + 1) {
        $siguiente = SIGEC_ETAPAS_CLONACION[$actual + 1] ?? 'ninguna';
        return [["No se puede registrar $tipo: la etapa que sigue es $siguiente (RN-23)."], null];
    }
    if ($tipo === 'verificacion_adn' && clones_del_proyecto($proyecto) === 0) {
        return [['No hay clones nacidos para verificar.'], null];
    }
    $fecha = fecha_valida($d['fecha'] ?? '', $hoy, $e);
    $costo = $d['costo'] ?? 0;
    if (!is_numeric($costo) || $costo < 0) {
        $e[] = 'El costo tiene que ser un número de 0 en adelante.';
    }
    if (count($e) > 0) {
        return [$e, null];
    }
    $proyecto['etapas'][] = ['tipo' => $tipo, 'fecha' => $fecha, 'estado' => 'completa', 'costo' => $costo + 0,
                             'usuario_id' => $usuario_id, 'observaciones' => texto_limpio($d['observaciones'] ?? '') ?: null];
    $proyecto['etapa_actual'] = $tipo;
    $proyecto['costo_total'] = array_sum(array_column($proyecto['etapas'], 'costo'));   // RF-47: finanzas ve este total
    if ($tipo === 'cierre') {
        $proyecto['estado'] = 'cerrado';
        $verificados = 0;
        foreach ($animales as $a) {
            if ($a['origen'] === 'clon' && $a['donante_id'] === $proyecto['donante_id'] && $a['estado'] === 'activo') {
                $verificados++;
            }
        }
        $proyecto['resultado'] = ['clones_verificados' => $verificados, 'observaciones' => texto_limpio($d['observaciones'] ?? '') ?: null];
    }
    return [[], $proyecto];
}

// RF-44: el nacimiento del clon crea su ficha "pendiente de verificación" (RN-12), con el mismo sexo,
// especie y raza que el donante (RN-08), sin pasar el máximo del contrato (RN-29).
// $d: { fecha, nombre, sexo, color, receptora_id, lote_ovocitos, costo, identificaciones }
function armar_clon($proyecto, $d, $animales, $especies, $establecimientos, $hoy) {
    $e = [];
    if ($proyecto['estado'] !== 'en_curso') {
        return [['El proyecto no está en curso (RN-11).'], null, null];
    }
    if (!in_array($proyecto['etapa_actual'], ['gestacion', 'nacimiento'], true)) {
        return [['No se puede registrar el nacimiento: la etapa que sigue es '
                 . (SIGEC_ETAPAS_CLONACION[array_search($proyecto['etapa_actual'], SIGEC_ETAPAS_CLONACION, true) + 1] ?? '—') . ' (RN-23).'], null, null];
    }
    if (clones_del_proyecto($proyecto) >= $proyecto['max_clones']) {
        return [["El proyecto ya llegó al máximo de {$proyecto['max_clones']} clones del contrato: hace falta una nueva autorización (RN-29)."], null, null];
    }
    $donante = buscar_por_id($animales, $proyecto['donante_id']);
    if (($d['sexo'] ?? '') !== $donante['sexo']) {
        $e[] = "El clon tiene que ser {$donante['sexo']}, como su donante {$donante['nombre']} (RN-08).";
    }
    $receptora = animal_activo(['animales' => $animales], $d['receptora_id'] ?? '', $e, 'La receptora');
    if ($receptora !== null && $receptora['sexo'] !== 'hembra') {
        $e[] = 'La receptora tiene que ser hembra.';
    }
    $lote = obligatorio($d['lote_ovocitos'] ?? '', 'el lote de ovocitos', $e);
    $especie = buscar_por_id($especies, $donante['especie_id']);
    $categoria = ['Bovino' => 'ternero', 'Ovino' => 'cordero', 'Equino' => ($donante['sexo'] === 'macho' ? 'potrillo' : 'potranca')][$especie['nombre']] ?? '';
    $datos = [
        'nombre' => $d['nombre'] ?? '', 'especie_id' => $donante['especie_id'], 'raza_id' => $donante['raza_id'],
        'color' => $d['color'] ?? '', 'sexo' => $d['sexo'] ?? '', 'categoria' => $categoria,
        'nacimiento' => ['fecha' => $d['fecha'] ?? '', 'exacta' => true], 'origen' => 'clon', 'donante_id' => $donante['_id'],
        'ubicacion' => $receptora['ubicacion'] ?? $donante['ubicacion'], 'identificaciones' => $d['identificaciones'] ?? [],
        'padre' => [], 'madre' => [],   // un clon no tiene padre ni madre propios (RN-07); la receptora no entra (RN-10)
    ];
    $revision = validar_alta_animal($datos, $animales, $especies, $establecimientos, $hoy, true);
    $e = array_merge($e, $revision['errores']);
    if (count($e) > 0) {
        return [$e, null, null];
    }
    $clon = $revision['documento'];
    $clon['estado'] = 'pendiente_verificacion';   // RN-12 (y RN-20 se cumple al identificarlo)
    $clon['composicion_racial'] = composicion_de_animal($donante);
    $costo = is_numeric($d['costo'] ?? null) ? $d['costo'] + 0 : 0;
    $proyecto['etapas'][] = ['tipo' => 'nacimiento', 'fecha' => $clon['nacimiento']['fecha'], 'estado' => 'completa', 'costo' => $costo,
                             'usuario_id' => null, 'observaciones' => "Receptora {$receptora['_id']} · lote de ovocitos $lote"];
    $proyecto['etapa_actual'] = 'nacimiento';
    $proyecto['costo_total'] = array_sum(array_column($proyecto['etapas'], 'costo'));
    return [[], $clon, $proyecto];
}
function composicion_de_animal($animal) {
    return !empty($animal['composicion_racial']) ? $animal['composicion_racial'] : [['raza_id' => $animal['raza_id'], 'porcentaje' => 100]];
}

// ---------- RF-75 y RN-18: venta ----------
// $d: { animal_id, cliente_id, fecha, canal, destino (reproduccion o faena), precio, comprobante }
function armar_venta($d, $animales, $clientes, $hoy) {
    $e = [];
    $animal = animal_activo(['animales' => $animales], $d['animal_id'] ?? '', $e);
    $cliente = buscar_por_id($clientes, $d['cliente_id'] ?? '');
    if ($cliente === null || !$cliente['activo']) {
        $e[] = 'Elegí un cliente activo (RN-33).';
    }
    $fecha = fecha_valida($d['fecha'] ?? '', $hoy, $e);
    $canal = una_de($d['canal'] ?? '', ['directa', 'remate', 'exposicion'], 'El canal', $e);
    $destino = una_de($d['destino'] ?? '', ['reproduccion', 'faena'], 'El destino', $e);
    if (!positivo($d['precio'] ?? null)) {
        $e[] = 'El precio tiene que ser mayor que 0.';
    }
    $comprobante = obligatorio($d['comprobante'] ?? '', 'el número de comprobante', $e);
    if ($animal !== null && $destino === 'faena' && $fecha !== null && ($hasta = en_retiro($animal, $fecha)) !== null) {
        $e[] = "No se puede vender a faena: {$animal['nombre']} está en período de retiro hasta el $hasta (RN-18).";
    }
    if ($animal !== null && $destino === 'faena' && $animal['apto_faena'] === false) {
        $e[] = "{$animal['nombre']} está marcado no apto para faena (RN-27).";
    }
    if (count($e) > 0) {
        return [$e, null];
    }
    $precio = $d['precio'] + 0;
    return [[], ['fecha' => $fecha, 'canal' => $canal, 'cliente_id' => $cliente['_id'],
                 'items' => [['tipo' => 'animal', 'animal_id' => $animal['_id'], 'item_banco' => null, 'precio' => $precio, 'destino' => $destino]],
                 'total' => $precio, 'pagos' => [], 'comprobante' => $comprobante, 'estado' => 'confirmada']];
}

// ---------- RF-64: crear o editar un potrero de un establecimiento ----------
// $d: { potrero_id (vacío para uno nuevo), nombre, superficie_ha, pastura, capacidad_cabezas }
function aplicar_potrero($establecimiento, $d) {
    $e = [];
    $nombre = obligatorio($d['nombre'] ?? '', 'el nombre del potrero', $e);
    if (!positivo($d['superficie_ha'] ?? null)) {
        $e[] = 'La superficie tiene que ser mayor que 0 hectáreas.';
    }
    $capacidad = $d['capacidad_cabezas'] ?? null;
    if ($capacidad !== null && $capacidad !== '' && (!is_numeric($capacidad) || $capacidad < 0)) {
        $e[] = 'La capacidad tiene que ser un número de 0 en adelante.';
    }
    $id = texto_limpio($d['potrero_id'] ?? '');
    $indice = $id === '' ? null : array_search($id, array_column($establecimiento['potreros'], 'id'), true);
    if ($id !== '' && $indice === false) {
        $e[] = "El potrero $id no es de {$establecimiento['nombre']} (RN-33).";
    }
    if (count($e) > 0) {
        return [$e, null];
    }
    $potrero = ['id' => $id, 'nombre' => $nombre, 'superficie_ha' => $d['superficie_ha'] + 0,
                'pastura' => texto_limpio($d['pastura'] ?? '') ?: null,
                'capacidad_cabezas' => ($capacidad === null || $capacidad === '') ? null : (int) $capacidad];
    if ($id === '') {
        // Un potrero nuevo: el número siguiente al más alto (POT-06 después de POT-05), nunca reutilizado (RN-31)
        $mayor = max(array_map(fn($p) => (int) substr($p['id'], 4), $establecimiento['potreros']) ?: [0]);
        $potrero['id'] = sprintf('POT-%02d', $mayor + 1);
        $establecimiento['potreros'][] = $potrero;
    } else {
        $establecimiento['potreros'][$indice] = $potrero;
    }
    return [[], $establecimiento];
}

// ---------- RF-18, RN-02, RN-03, RN-07: cambiar el padre y la madre de un animal ----------
// $d: { padre: { id, certeza }, madre: { id, certeza } }. Un id vacío deja al progenitor como desconocido (RN-24).
function aplicar_vinculos($animal, $d, $animales) {
    if ($animal['origen'] === 'clon') {
        return [['Un clon no tiene padre ni madre propios: su genealogía es la de su donante (RN-07).'], null];
    }
    $e = [];
    $nuevo = $animal;
    foreach (['padre', 'madre'] as $lado) {
        [$errores, $vinculo] = validar_progenitor($lado, $d[$lado] ?? [], $animal['especie_id'], $animal['nacimiento']['fecha'],
                                                  $animales, $animal['_id'], $animal[$lado] ?? null);   // controla ciclos (RN-03) y conserva el ADN (RN-15)
        if (($d[$lado]['id'] ?? '') === $animal['_id']) {
            $errores[] = 'Un animal no puede ser su propio ' . $lado . ' (RN-03).';
        }
        $e = array_merge($e, $errores);
        $nuevo[$lado] = $vinculo;
    }
    return count($e) > 0 ? [$e, null] : [[], $nuevo];
}
