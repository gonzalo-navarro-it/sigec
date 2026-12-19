<?php
// Pruebas automáticas de la auditoría (RF-07, RNF-10, Diccionario 7.5).
// Se corre desde la terminal: C:\xampp\php\php.exe pruebas\probar_auditoria.php
// Trabaja en pruebas/datos_prueba/: no toca sigec_datos/.

require __DIR__ . '/ayudantes.php';
carpeta_de_prueba('auditoria');
require __DIR__ . '/../public_html/api/datos/coleccion.php';

function registros() {
    return leer_coleccion('auditoria');
}
function ultimo() {
    $r = registros();
    return end($r);
}

// 1. Un alta deja un registro "alta" con quién, cuándo, desde dónde y el documento nuevo
$alta = guardar_nuevo('animales', 'ANI', ['nombre' => 'Uno', 'color' => 'colorado'], 'USR-0011');
$r = ultimo();
revisar(1, 'Alta: registro AUD-000001 con accion alta, usuario, IP, colección, documento y "despues"',
    $r['_id'] === 'AUD-000001' && $r['accion'] === 'alta' && $r['usuario_id'] === 'USR-0011'
    && $r['ip'] === 'terminal' && $r['coleccion'] === 'animales' && $r['documento_id'] === 'ANI-0001'
    && $r['via'] === 'sistema' && $r['antes'] === null && $r['despues']['nombre'] === 'Uno'
    && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $r['fecha_hora']) === 1);

// 2. Un cambio guarda solo lo que cambió, con el valor anterior y el nuevo (RF-07)
$doc = $alta['documento'];
$doc['color'] = 'negro';
guardar_cambio('animales', $doc, 1, 'USR-0009');
$r = ultimo();
revisar(2, 'Cambio: accion cambio, antes {color: colorado} y despues {color: negro}, nada más',
    $r['accion'] === 'cambio' && $r['usuario_id'] === 'USR-0009'
    && $r['antes'] === ['color' => 'colorado'] && $r['despues'] === ['color' => 'negro']);

// 3. Pasar a inactivo se registra como baja (RN-21)
$doc = buscar_por_id(leer_coleccion('animales'), 'ANI-0001');
$doc['activo'] = false;
$doc['baja'] = ['fecha' => '2026-11-13', 'motivo' => 'muerte', 'usuario_id' => 'USR-0009'];
guardar_cambio('animales', $doc, 2, 'USR-0009');
$r = ultimo();
revisar(3, 'Baja: accion baja con activo true -> false y el motivo',
    $r['accion'] === 'baja' && $r['antes']['activo'] === true && $r['despues']['activo'] === false
    && $r['despues']['baja']['motivo'] === 'muerte');

// 4. Un alta rechazada y un cambio con versión vieja no dejan registro
$antes = count(registros());
guardar_nuevo('animales', 'ANI', ['nombre' => 'Dos'], 'USR-0011', fn($d) => ['error de prueba']);
guardar_cambio('animales', $doc, 1, 'USR-0009');
revisar(4, 'Lo que no se guardó no queda en la auditoría', count(registros()) === $antes);

// 5. Una consulta de datos confidenciales se registra a mano desde la api/ (RNF-10)
registrar_auditoria('animales', 'ANI-0512', 'consulta', 'USR-0011');
revisar(5, 'Consulta: accion consulta sin antes ni después', ultimo()['accion'] === 'consulta' && ultimo()['documento_id'] === 'ANI-0512');

// 6. La auditoría no se puede modificar
$registro = registros()[0];
$registro['usuario_id'] = 'USR-9999';
$intento = guardar_cambio('auditoria', $registro, 1, 'USR-0014');
revisar(6, 'Modificar un registro de auditoría se rechaza y el registro queda igual',
    $intento['ok'] === false && registros()[0]['usuario_id'] === 'USR-0011');

// 7. Ids consecutivos y campos comunes
$ids = array_column(registros(), '_id');
revisar(7, 'Los registros tienen ids AUD consecutivos (' . implode(', ', $ids) . ') y campos comunes',
    $ids === ['AUD-000001', 'AUD-000002', 'AUD-000003', 'AUD-000004']
    && registros()[3]['version'] === 1 && isset(registros()[3]['creado']));

terminar();
