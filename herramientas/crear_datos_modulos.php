<?php
// Crea datos de ejemplo en TODAS las colecciones de los módulos (M-10), para que ninguna pantalla quede vacía.
// Usa las MISMAS reglas que las pantallas (guardar_registro, accion_prenez, accion_parto, accion_venta, etc.):
// si un dato no cumple una regla, el script se frena y avisa. Cada carga queda en la auditoría como
// si la hubiera hecho el usuario de prueba del rol que corresponde (así el Registro de actividad tiene contenido).
// Las fechas son relativas al día en que se corre (hace N días), para que no queden en el futuro.
//
// Lo corre recrear_datos_de_prueba.php (paso 9), después de los animales. Solo a mano:
//   C:\xampp\php\php.exe herramientas\crear_datos_modulos.php

require __DIR__ . '/../public_html/api/datos/registros.php';
require __DIR__ . '/../public_html/api/datos/acciones.php';
require __DIR__ . '/../public_html/api/datos/clientes.php';
require __DIR__ . '/../public_html/api/consanguinidad_reglas.php';

// El id del usuario de prueba de cada rol
$usuarios = leer_coleccion('usuarios');
$u = function ($rol_id) use ($usuarios) {
    foreach ($usuarios as $x) {
        if ($x['rol_id'] === $rol_id && $x['activo']) {
            return $x['_id'];
        }
    }
    exit("No hay usuario para el rol $rol_id: no cumple las reglas\n");
};
$hace = fn($dias) => date('Y-m-d', strtotime("-$dias days"));
$en = fn($dias) => date('Y-m-d', strtotime("+$dias days"));

// Frena si algo no cumple las reglas (recrear_datos_de_prueba.php busca ese texto)
function revisar_paso($que, $r) {
    if (!($r['ok'] ?? false)) {
        exit("$que no cumple las reglas: " . implode(' | ', $r['errores'] ?? [$r['mensaje'] ?? '?']) . "\n");
    }
    return $r;
}
function cargar($registro, $datos, $usuario_id) {
    return revisar_paso("$registro", guardar_registro(configuracion_registros()[$registro], $datos, $usuario_id));
}
function ultimo_id($coleccion) {
    $docs = leer_coleccion($coleccion);
    return end($docs)['_id'];
}
function version_de($coleccion, $id) {
    return buscar_por_id(leer_coleccion($coleccion), $id)['version'];
}
$cuenta = [];
$sumar = function ($que, $n = 1) use (&$cuenta) {
    $cuenta[$que] = ($cuenta[$que] ?? 0) + $n;
};

// ===== Comercial: proveedores y clientes con consultas del catálogo =====
foreach ([['Nitrógeno Ficticio SA', '99-71234567-1', 'nitrogeno', 'Río Cuarto'], ['Veterinaria de Ejemplo', '99-70987654-2', 'vacunas', 'Venado Tuerto'],
          ['Caravanas Inventadas SRL', '99-71555444-3', 'caravanas', 'Pergamino'], ['Semen de Prueba SA', '99-70111222-4', 'semen', 'Tandil']] as [$nom, $cuit, $rubro, $loc]) {
    cargar('proveedores', ['nombre' => $nom, 'cuit' => $cuit, 'rubro' => $rubro, 'telefono' => '000 000-0000',
                           'email' => 'contacto@example.com', 'localidad' => $loc], $u('R05'));
    $sumar('proveedores');
}
$proveedor_nitrogeno = leer_coleccion('proveedores')[0]['_id'];

$animales = leer_coleccion('animales');
$consultas = [
    ['Estancia Ejemplo Uno', '98-30111222-3', 'ANI-0512', 'Me interesa Capitán 512 para el servicio de primavera. ¿Tiene DEP de facilidad de parto?'],
    ['Cabaña Ficticia Dos', '97-28999888-4', 'ANI-0530', '¿Brasero 701 se puede ver en el remate de marzo?'],
    ['Agropecuaria Demo Tres', '99-70444555-6', 'ANI-0532', 'Busco vaquillonas coloradas para reposición. ¿Precio por lote?'],
    ['Estancia Ejemplo Uno', '98-30111222-3', 'ANI-0531', 'También me interesa Carbón 702.'],
];
foreach ($consultas as [$nombre, $cuit, $animal_id, $mensaje]) {
    [$errores, $limpio] = validar_consulta(['nombre' => $nombre, 'cuit' => $cuit, 'telefono' => '000 000-0000', 'email' => 'compras@example.com',
        'localidad' => 'Córdoba', 'mensaje' => $mensaje, 'animal_id' => $animal_id], $animales);
    if (count($errores) > 0) {
        exit('Consulta no cumple las reglas: ' . implode(' | ', $errores) . "\n");
    }
    registrar_consulta_cliente($limpio, $hace(3));
    $sumar('consultas');
}
// Una consulta ya respondida, para que se vean los dos estados
$clientes = leer_coleccion('clientes');
$aurora = $clientes[0];
$aurora['consultas'][0]['estado'] = 'respondida';
$aurora['consultas'][0]['respuesta'] = 'Sí: Capitán tiene DEP de peso al nacer de -1,2 kg. Lo puede ver en la cabaña con turno.';
revisar_paso('respuesta de consulta', guardar_cambio('clientes', $aurora, $aurora['version'], $u('R04')));

// ===== Equipamiento: instalaciones con lecturas, tanques con pajuelas y embriones, controles y recargas =====
foreach ([['Laboratorio de reproducción', 'laboratorio', 18, 24], ['Sala de tanques', 'sala_tanques', 10, 25], ['Establo de toros', 'establo', 5, 30]] as [$n, $t, $min, $max]) {
    cargar('instalaciones', ['nombre' => $n, 'tipo' => $t, 'temp_min' => $min, 'temp_max' => $max], $u('R07'));
    $sumar('instalaciones');
}
$inst = array_column(leer_coleccion('instalaciones'), '_id');
foreach ([[0, 3, 21.5], [0, 1, 22], [1, 2, 18], [1, 0, 27.5], [2, 1, 14]] as [$i, $dias, $temp]) {   // la sala de tanques hoy fuera de rango
    cargar('lecturas', ['instalacion_id' => $inst[$i], 'fecha_hora' => $hace($dias) . 'T08:30', 'temperatura' => $temp], $u('R08'));
    $sumar('lecturas');
}
foreach ([['Tanque 1 · Toros', 35, 12, 20], ['Tanque 2 · Embriones', 35, 12, 6]] as [$n, $cap, $min, $proxima]) {
    cargar('tanques', ['nombre' => $n, 'instalacion_id' => $inst[1], 'capacidad_litros' => $cap, 'nivel_minimo_cm' => $min,
                       'proxima_recarga' => $en($proxima)], $u('R08'));
    $sumar('tanques');
}
$tanques = array_column(leer_coleccion('tanques'), '_id');
foreach ([[0, 'pajuela', 'ANI-0103', 'A', '1', 18], [0, 'pajuela', 'ANI-0021', 'A', '2', 6], [0, 'pajuela', 'ANI-0512', 'B', '1', 25],
          [1, 'embrion', 'ANI-0287', 'C', '1', 4], [1, 'linea_celular', 'ANI-0103', 'C', '2', 2]] as [$t, $tipo, $animal, $can, $pos, $stock]) {
    cargar('items', ['tanque_id' => $tanques[$t], 'tipo' => $tipo, 'animal_id' => $animal, 'canastilla' => $can, 'posicion' => $pos,
                     'qr' => "SIGEC-$animal-$can$pos", 'stock' => $stock], $u('R08'));
    $sumar('items del banco');
}
foreach ([[0, 20, 38], [0, 5, 31], [1, 20, 30], [1, 2, 10]] as [$t, $dias, $nivel]) {   // el tanque 2 queda bajo el mínimo: alerta crítica
    cargar('controles', ['tanque_id' => $tanques[$t], 'fecha' => $hace($dias), 'nivel_cm' => $nivel], $u('R08'));
    $sumar('controles de nivel');
}
cargar('recargas', ['tanque_id' => $tanques[0], 'fecha' => $hace(25), 'litros' => 30, 'proveedor_id' => $proveedor_nitrogeno,
                    'proxima_recarga' => $en(20)], $u('R08'));
$sumar('recargas');

// ===== Producción animal: pesadas, sanidad, traslados, alimentación =====
foreach (['ANI-0512' => [520, 548, 571], 'ANI-0530' => [455, 480, 502], 'ANI-0532' => [298, 315, 333], 'ANI-0526' => [340, 352, 366]] as $animal => $kilos) {
    foreach ($kilos as $n => $kg) {
        cargar('pesadas', ['animal_id' => $animal, 'fecha' => $hace(90 - $n * 40), 'kg' => $kg], $u('R09'));
        $sumar('pesadas');
    }
}
foreach ([['ANI-0512', 'vacuna', 'Aftosa (campaña SENASA)', 'L-2026-114', '2 ml', 40, null, 140],
          ['ANI-0530', 'vacuna', 'Carbunclo', 'C-889', '2 ml', 30, null, 12],
          ['ANI-0287', 'tratamiento', 'Oxitetraciclina', 'OX-55', '20 ml', 4, 18, null],
          ['ANI-0526', 'analisis', 'Brucelosis (sangrado)', 'B-12', '—', 15, null, 20]] as [$animal, $tipo, $prod, $lote, $dosis, $dias, $retiro, $proximo]) {
    cargar('sanidad', ['animal_id' => $animal, 'tipo' => $tipo, 'producto' => $prod, 'lote' => $lote, 'dosis' => $dosis, 'fecha' => $hace($dias),
                       'retiro_hasta' => $retiro === null ? '' : $en($retiro), 'proximo' => $proximo === null ? '' : $en($proximo)], $u('R06'));
    $sumar('sanidad');
}
foreach ([['ANI-0526', 30, 'POT-02', 'rotacion'], ['ANI-0528', 30, 'POT-02', 'rotacion'], ['ANI-0520', 10, 'POT-05', 'servicio']] as [$animal, $dias, $destino, $motivo]) {
    cargar('movimientos', ['animal_id' => $animal, 'fecha' => $hace($dias), 'destino' => "EST-01/$destino", 'motivo' => $motivo, 'dte' => ''], $u('R09'));
    $sumar('movimientos');
}
foreach ([['ANI-0512', 7, 'suplemento', 'Grano de maíz', 4, 'EST-01/POT-05'], ['ANI-0530', 7, 'suplemento', 'Grano de maíz', 4, 'EST-01/POT-05'],
          ['ANI-0526', 3, 'pastura', 'Alfalfa en pie', 12, 'EST-01/POT-02'], ['ANI-0532', 2, 'reserva', 'Rollo de moha', 8, 'EST-01/POT-05']] as [$animal, $dias, $tipo, $alim, $kg, $ubic]) {
    cargar('alimentacion', ['animal_id' => $animal, 'fecha' => $hace($dias), 'tipo' => $tipo, 'alimento' => $alim, 'cantidad_kg' => $kg,
                            'ubicacion' => $ubic, 'observaciones' => ''], $u('R10'));
    $sumar('alimentación');
}

// ===== Reproducción: servicios con preñez y un parto que da de alta la cría =====
$items = [];
foreach (leer_coleccion('tanques') as $t) {
    foreach ($t['items'] as $i) {
        $items[$i['animal_id'] . '-' . $i['tipo']] = $i['id'];
    }
}
cargar('servicios', ['tipo' => 'natural', 'fecha_hora' => $hace(300) . 'T10:00', 'hembra_id' => 'ANI-0517', 'macho_id' => 'ANI-0518'], $u('R07'));
$con_parto = ultimo_id('servicios');
cargar('servicios', ['tipo' => 'ia', 'fecha_hora' => $hace(60) . 'T09:15', 'hembra_id' => 'ANI-0527', 'item_id' => $items['ANI-0103-pajuela'],
                     'protocolo_sincronizacion' => 'IATF 7 días con DIB'], $u('R07'));
$con_prenez = ultimo_id('servicios');
cargar('servicios', ['tipo' => 'ia', 'fecha_hora' => $hace(20) . 'T09:40', 'hembra_id' => 'ANI-0526', 'item_id' => $items['ANI-0512-pajuela']], $u('R07'));
$sumar('servicios', 3);
revisar_paso('preñez', accion_prenez($con_parto, version_de('servicios', $con_parto), ['diagnostico' => 'prenada', 'fecha' => $hace(255)], $u('R06')));
revisar_paso('preñez', accion_prenez($con_prenez, version_de('servicios', $con_prenez), ['diagnostico' => 'prenada', 'fecha' => $hace(25)], $u('R06')));
revisar_paso('parto', accion_parto($con_parto, version_de('servicios', $con_parto), ['fecha' => $hace(17), 'facilidad' => 'normal', 'observaciones' => '',
    'crias' => [['nombre' => 'Ternero de Vaca Ajena', 'sexo' => 'macho', 'color' => 'colorado',
                 'identificaciones' => ['caravana_visual' => '801', 'rfid' => '032000000801']]]], $u('R06')));
$sumar('partos (con su cría)');

// ===== Genética: planes de cruzamiento (uno aprobado y uno propuesto) y un proyecto de clonación en curso =====
foreach ([['ANI-0518', 'ANI-0527', 'Toro sin parentesco: mejora el peso al destete del rodeo', 'aprobado'],
          ['ANI-0512', 'ANI-0526', 'Capitán sobre vaquillona sin parentesco, para fijar facilidad de parto', null]] as [$m, $h, $just, $decision]) {
    $armado = armar_plan(evaluar_cruza($m, $h, leer_coleccion('animales')), $just, $u('R11'));
    if (count($armado['errores']) > 0) {
        exit('Plan no cumple las reglas: ' . implode(' | ', $armado['errores']) . "\n");
    }
    $plan = guardar_nuevo('planes_cruzamiento', 'PLA', $armado['plan'], $u('R11'))['documento'];
    if ($decision !== null) {
        $decidido = decidir_plan($plan, $decision, $u('R02'));
        if (count($decidido['errores']) > 0) {
            exit('Aprobar el plan no cumple las reglas: ' . implode(' | ', $decidido['errores']) . "\n");
        }
        revisar_paso('aprobar plan', guardar_cambio('planes_cruzamiento', $decidido['plan'], $plan['version'], $u('R02')));
    }
    $sumar('planes de cruzamiento');
}
cargar('proyectos', ['donante_id' => 'ANI-0021', 'cliente_id' => '', 'motivo' => 'Conservar la genética de Gaucho 21, el toro fundador',
                     'max_clones' => 2, 'firmada' => true, 'fecha_autorizacion' => $hace(120), 'archivo' => 'autorizacion-gaucho21.pdf'], $u('R12'));
$proyecto = ultimo_id('proyectos_clonacion');
revisar_paso('aprobar proyecto', accion_decidir_proyecto($proyecto, version_de('proyectos_clonacion', $proyecto), 'aprobar', $u('R01')));
foreach ([['biopsia', 110, 85000], ['linea_celular', 90, 240000], ['transferencia_nuclear', 60, 410000]] as [$etapa, $dias, $costo]) {
    revisar_paso("etapa $etapa", accion_etapa($proyecto, version_de('proyectos_clonacion', $proyecto),
        ['tipo' => $etapa, 'fecha' => $hace($dias), 'costo' => $costo, 'observaciones' => ''], $u('R12')));
}
$sumar('proyectos de clonación');

// ===== Ventas y finanzas: una venta con pago parcial, ingresos y egresos =====
$todos = leer_coleccion('animales');
$cria = end($todos);
revisar_paso('venta', accion_venta(['animal_id' => $cria['_id'], 'cliente_id' => leer_coleccion('clientes')[1]['_id'], 'fecha' => $hace(2),
    'canal' => 'directa', 'destino' => 'reproduccion', 'precio' => 1850000, 'comprobante' => 'B-0001-00000123'], $u('R04')));
$venta = ultimo_id('ventas');
revisar_paso('pago', accion_pago($venta, version_de('ventas', $venta), ['fecha' => $hace(1), 'importe' => 900000, 'medio' => 'transferencia'], $u('R03')));
$sumar('ventas (con un pago)');
foreach ([['egreso', 25, 'nitrogeno', 'laboratorio', 420000, 'A-0003-00001877'], ['egreso', 40, 'sanidad', 'produccion', 186000, 'A-0001-00004512'],
          ['egreso', 60, 'clonacion', 'genetica', 410000, 'C-0002-00000045'], ['ingreso', 45, 'venta_genetica', 'genetica', 640000, 'B-0001-00000101'],
          ['egreso', 10, 'sueldos', 'administracion', 2350000, 'REC-2026-10']] as [$tipo, $dias, $cat, $centro, $importe, $comp]) {
    cargar('finanzas', ['tipo' => $tipo, 'fecha' => $hace($dias), 'categoria' => $cat, 'centro_costo' => $centro, 'importe' => $importe,
                        'comprobante' => $comp], $u('R03'));
    $sumar('movimientos de finanzas');
}

// ===== RRHH: legajos con asistencia y tareas de campo =====
$legajos = [['Ramírez, Julio', 'R09', 900], ['Sosa, Mirta', 'R10', 400], ['Benítez, Carla', 'R06', 1200], ['Ferreyra, Diego', 'R08', 700]];
foreach ($legajos as [$nombre, $rol, $dias]) {
    cargar('personal', ['nombre' => $nombre, 'rol_id' => $rol, 'telefono' => '000 15 000-0000', 'email' => 'personal@example.com',
                        'fecha_ingreso' => $hace($dias), 'usuario_id' => $u($rol)], $u('R02'));
    $sumar('legajos');
}
foreach (leer_coleccion('personal') as $empleado) {
    $presentes = [];
    foreach ([5, 4, 3, 2, 1] as $dias) {
        $presente = !($empleado['rol_id'] === 'R10' && $dias === 3);
        $presentes[] = ['fecha' => $hace($dias), 'presente' => $presente, 'observaciones' => $presente ? null : 'Aviso por enfermedad'];
    }
    revisar_paso('asistencia', cambiar_con_reintento('personal', $empleado['_id'], function ($doc) use ($presentes) {
        $doc['asistencia'] = $presentes;
        return $doc;
    }, $u('R02')) ? ['ok' => true] : ['ok' => false]);
    $sumar('días de asistencia', count($presentes));
}
$empleados = array_column(leer_coleccion('personal'), '_id', 'rol_id');
foreach ([['tarea', 'Recorrer el potrero 3 y revisar aguadas', $empleados['R10'], null, 'POT-03', 1, 'hecha'],
          ['novedad', 'Alambrado roto en el potrero 2, lado del camino', $empleados['R10'], null, 'POT-02', 1, 'pendiente'],
          ['tarea', 'Apartar las vaquillonas para el servicio', $empleados['R09'], 'ANI-0526', 'POT-02', 0, 'pendiente'],
          ['novedad', 'Capitán 512 renguea de la mano izquierda', $empleados['R10'], 'ANI-0512', 'POT-05', 2, 'validada']] as [$tipo, $desc, $emp, $animal, $potrero, $dias, $estado]) {
    revisar_paso('tarea', guardar_nuevo('tareas', 'TAR', ['tipo' => $tipo, 'descripcion' => $desc, 'foto' => null, 'empleado_id' => $emp,
        'animal_id' => $animal, 'potrero_id' => $potrero, 'fecha' => $hace($dias), 'estado' => $estado,
        'validado_por_id' => $estado === 'validada' ? $u('R09') : null], $u('R09')));
    $sumar('tareas y novedades');
}

foreach ($cuenta as $que => $n) {
    echo "$n $que\n";
}
