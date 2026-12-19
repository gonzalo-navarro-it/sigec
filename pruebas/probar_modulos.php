<?php
// Pruebas de los módulos P06 a P11 (solo RF de prioridad Alta): producción, sanidad, traslados,
// alimentación, servicios, preñez y parto, equipamiento, clonación, finanzas, ventas y personal.
// Se corre con Apache encendido: C:\xampp\php\php.exe pruebas\probar_modulos.php
// Todo lo que guarda se prueba en pruebas/datos_prueba/ con copias de los datos reales;
// por Apache solo se prueban permisos y lecturas.

require __DIR__ . '/ayudantes.php';
$carpeta = carpeta_de_prueba('modulos');
require __DIR__ . '/../public_html/api/datos/registros.php';
require __DIR__ . '/../public_html/api/datos/acciones.php';
require __DIR__ . '/../public_html/api/datos/animales.php';
foreach (['animales', 'especies', 'establecimientos', 'roles', 'usuarios'] as $c) {
    copy(__DIR__ . "/../sigec_datos/colecciones/$c.json", $carpeta . "$c.json");
}
$R = configuracion_registros();
$hoy = date('Y-m-d');
$ayer = date('Y-m-d', strtotime('-1 day'));
$hace = fn($dias) => date('Y-m-d', strtotime("-$dias days"));
$animal = fn($id) => buscar_por_id(leer_coleccion('animales'), $id);
$falla = fn($r, $t) => !$r['ok'] && strpos(implode(' | ', $r['errores']), $t) !== false;
$g = fn($clave, $datos, $usuario = 'USR-0009') => guardar_registro($R[$clave], $datos, $usuario);

// ===== P08 =====
$r1 = $g('pesadas', ['animal_id' => 'ANI-0512', 'fecha' => $ayer, 'kg' => 615], 'USR-0010');
$capitan = $animal('ANI-0512');
revisar(1, 'Pesada de Capitán: queda en su ficha con fecha, kg y usuario (CP-33); 0 kg se rechaza',
    $r1['ok'] && end($capitan['pesadas']) === ['fecha' => $ayer, 'kg' => 615, 'usuario_id' => 'USR-0010']
    && $falla($g('pesadas', ['animal_id' => 'ANI-0512', 'fecha' => $ayer, 'kg' => 0]), 'mayor que 0'));

$en_10 = date('Y-m-d', strtotime('+10 days'));
$g('sanidad', ['animal_id' => 'ANI-0512', 'tipo' => 'vacuna', 'producto' => 'Aftosa', 'lote' => 'L1', 'dosis' => '2 ml', 'fecha' => $ayer, 'proximo' => $en_10], 'USR-0006');
$g('sanidad', ['animal_id' => 'ANI-0530', 'tipo' => 'tratamiento', 'producto' => 'Antibiótico', 'lote' => 'L2', 'dosis' => '10 ml',
               'fecha' => $ayer, 'retiro_hasta' => $en_10], 'USR-0006');
$venc = array_values(array_filter(vencimientos_sanitarios(30), fn($x) => $x['producto'] === 'Aftosa' && $x['animal_id'] === 'ANI-0512' && $x['vence'] === $en_10));
$venc7 = array_filter(vencimientos_sanitarios(7), fn($x) => $x['vence'] === $en_10 && $x['producto'] === 'Aftosa');
revisar(2, 'Sanidad: vacuna con próxima dosis en 10 días aparece en los vencimientos de 30 días (RF-59) y no en los de 7',
    count($venc) === 1 && count($venc7) === 0);

$m1 = $g('movimientos', ['animal_id' => 'ANI-0512', 'fecha' => $hace(3), 'destino' => 'EST-01/POT-03', 'motivo' => 'rotacion']);
$m2 = $g('movimientos', ['animal_id' => 'ANI-0512', 'fecha' => $hace(1), 'destino' => 'EST-01/POT-02', 'motivo' => 'rotacion']);
$movs = array_values(array_filter(leer_coleccion('movimientos'), fn($m) => $m['animal_id'] === 'ANI-0512'));
revisar(3, 'Dos traslados de Capitán: cada uno con el id del animal (RN-32) y el animal queda en el último potrero (RF-64) (CP-34)',
    $m1['ok'] && $m2['ok'] && count($movs) === 2 && $movs[1]['origen']['potrero_id'] === 'POT-03'
    && $animal('ANI-0512')['ubicacion']['potrero_id'] === 'POT-02'
    && $falla($g('movimientos', ['animal_id' => 'ANI-0512', 'fecha' => $ayer, 'destino' => 'EST-01/POT-02', 'motivo' => 'rotacion']), 'ya está'));

$equino = dar_de_alta_animal(['nombre' => 'Criollo de prueba', 'especie_id' => 'ESP-03', 'raza_id' => 'RAZ-01', 'color' => 'tostado',
    'sexo' => 'macho', 'categoria' => 'padrillo', 'nacimiento' => ['fecha' => '2020-01-01', 'exacta' => true], 'origen' => 'natural',
    'ubicacion' => ['establecimiento_id' => 'EST-01', 'potrero_id' => 'POT-02'], 'identificaciones' => ['microchip' => '985000000000001'],
    'padre' => [], 'madre' => []], 'USR-0011', $hoy)['documento']['_id'];
$sin_aie = $g('movimientos', ['animal_id' => $equino, 'fecha' => $ayer, 'destino' => 'EST-01/POT-03', 'motivo' => 'rotacion']);
$g('sanidad', ['animal_id' => $equino, 'tipo' => 'analisis', 'producto' => 'AIE (Coggins)', 'fecha' => $hace(5), 'proximo' => $en_10], 'USR-0006');
$con_aie = $g('movimientos', ['animal_id' => $equino, 'fecha' => $ayer, 'destino' => 'EST-01/POT-03', 'motivo' => 'rotacion']);
revisar(4, 'Equino sin AIE vigente: el traslado se bloquea y avisa (CP-35, RN-17); con el AIE vigente, se traslada',
    $falla($sin_aie, 'AIE') && $con_aie['ok']);

foreach ([5, 4, 2] as $dias) {
    $g('alimentacion', ['animal_id' => 'ANI-0512', 'fecha' => $hace($dias), 'tipo' => 'reserva', 'alimento' => 'Rollo de alfalfa',
                        'cantidad_kg' => 8.5, 'ubicacion' => 'EST-01/POT-05'], 'USR-0010');
}
$raciones = array_values(array_filter(leer_coleccion('alimentacion'), fn($a) => $a['animal_id'] === 'ANI-0512'));
revisar(5, 'Tres raciones de Capitán en tres días: 3 registros con su propio id ALI- y el mismo animal (CP-60, RN-36)',
    array_column($raciones, '_id') === ['ALI-0001', 'ALI-0002', 'ALI-0003']);
revisar(6, 'Una ración para ANI-9999 y otra con 0 kg: rechaza las dos y dice qué falla (CP-62)',
    $falla($g('alimentacion', ['animal_id' => 'ANI-9999', 'fecha' => $ayer, 'tipo' => 'pastura', 'alimento' => 'x', 'cantidad_kg' => 5, 'ubicacion' => 'EST-01/POT-05']), 'ANI-9999')
    && $falla($g('alimentacion', ['animal_id' => 'ANI-0512', 'fecha' => $ayer, 'tipo' => 'pastura', 'alimento' => 'x', 'cantidad_kg' => 0, 'ubicacion' => 'EST-01/POT-05']), 'mayor que 0')
    && count(leer_coleccion('alimentacion')) === 3);

$hist = historial_animal('ANI-0512');
revisar(7, 'Historial de Capitán: los 2 traslados y las 3 raciones juntos, del más nuevo al más viejo, sin otros animales (CP-61, RF-98)',
    count($hist) === 5 && $hist[0]['tipo'] === 'traslado' && $hist[0]['fecha'] === $hace(1)
    && array_column($hist, 'fecha') === [$hace(1), $hace(2), $hace(3), $hace(4), $hace(5)]);

// ===== P07 =====
$ins = $g('instalaciones', ['nombre' => 'Sala de tanques', 'tipo' => 'sala_tanques', 'temp_min' => 15, 'temp_max' => 25], 'USR-0006')['id'];
$fuera = $g('lecturas', ['instalacion_id' => $ins, 'fecha_hora' => $ayer . 'T09:30', 'temperatura' => 31], 'USR-0008');
revisar(8, 'Temperatura de 31 °C en una sala de 15 a 25 °C: se guarda con alerta Crítico (CP-30)',
    $fuera['ok'] && strpos($fuera['avisos'][0], 'Crítico') === 0 && count(buscar_por_id(leer_coleccion('instalaciones'), $ins)['lecturas']) === 1);
revisar(9, 'Lectura sin instalación o sin fecha: no se guarda (CP-31)',
    $falla($g('lecturas', ['instalacion_id' => '', 'fecha_hora' => $ayer . 'T09:30', 'temperatura' => 20]), 'instalación')
    && $falla($g('lecturas', ['instalacion_id' => $ins, 'fecha_hora' => '', 'temperatura' => 20]), 'fecha'));

$prv = $g('proveedores', ['nombre' => 'Nitrógeno de Ejemplo SA', 'cuit' => '99-11111111-1', 'rubro' => 'nitrogeno'], 'USR-0005')['id'];
$tan = $g('tanques', ['nombre' => 'Tanque 1', 'instalacion_id' => $ins, 'capacidad_litros' => 35, 'nivel_minimo_cm' => 12, 'proxima_recarga' => $en_10], 'USR-0008')['id'];
$g('items', ['tanque_id' => $tan, 'tipo' => 'pajuela', 'animal_id' => 'ANI-0512', 'canastilla' => 'C1', 'posicion' => '1', 'qr' => 'QR-0001', 'stock' => 5], 'USR-0008');
$bajo = $g('controles', ['tanque_id' => $tan, 'fecha' => $ayer, 'nivel_cm' => 9], 'USR-0008');
$g('recargas', ['tanque_id' => $tan, 'fecha' => $ayer, 'litros' => 20, 'proveedor_id' => $prv, 'proxima_recarga' => date('Y-m-d', strtotime('+40 days'))], 'USR-0008');
$tanque = buscar_por_id(leer_coleccion('tanques'), $tan);
revisar(10, 'Control de 9 cm con mínimo de 12: alerta Crítico con aviso a Compras (CP-29); la recarga actualiza la próxima fecha; el QR no se repite',
    strpos($bajo['avisos'][0], 'Crítico') === 0 && strpos($bajo['avisos'][0], 'Compras') !== false
    && $tanque['proxima_recarga'] === date('Y-m-d', strtotime('+40 days')) && count($tanque['recargas']) === 1
    && $falla($g('items', ['tanque_id' => $tan, 'tipo' => 'pajuela', 'animal_id' => 'ANI-0512', 'canastilla' => 'C1', 'posicion' => '2', 'qr' => 'QR-0001', 'stock' => 1]), 'QR'));

// ===== Servicios, preñez y parto =====
$fecha_servicio = $hace(300);
$ser = $g('servicios', ['tipo' => 'ia', 'fecha_hora' => $fecha_servicio . 'T08:00', 'hembra_id' => 'ANI-0287', 'item_id' => 'ITM-0001'], 'USR-0007');
$servicio = buscar_por_id(leer_coleccion('servicios'), $ser['id']);
$stock = buscar_por_id(leer_coleccion('tanques'), $tan)['items'][0]['stock'];
revisar(11, 'Servicio de IA a Rosita 287 con la pajuela de Capitán: se descuenta la dosis (5 -> 4, RF-52, RN-16) y queda Capitán como macho; '
          . 'una monta natural con una hembra como macho se rechaza',
    $ser['ok'] && $stock === 4 && $servicio['macho_id'] === 'ANI-0512'
    && $falla($g('servicios', ['tipo' => 'natural', 'fecha_hora' => $ayer . 'T08:00', 'hembra_id' => 'ANI-0287', 'macho_id' => 'ANI-0034']), 'RN-02'));

$p = accion_prenez($servicio['_id'], 1, ['diagnostico' => 'prenada', 'fecha' => $hace(250)], 'USR-0006');
revisar(12, 'Diagnóstico de preñez positivo: fecha probable de parto = servicio + 283 días (CP-32, RF-31)',
    $p['ok'] && $p['documento']['prenez']['fecha_probable_parto'] === date('Y-m-d', strtotime("$fecha_servicio +283 days")));

$parto = accion_parto($servicio['_id'], 2, ['fecha' => $ayer, 'facilidad' => 'normal', 'crias' => [
    ['nombre' => 'Mellizo', 'sexo' => 'macho', 'color' => 'colorado', 'identificaciones' => []],
    ['nombre' => 'Melliza', 'sexo' => 'hembra', 'color' => 'colorado', 'identificaciones' => []]]], 'USR-0009');
$cria1 = $animal($parto['crias'][0] ?? '');
revisar(13, 'Parto de mellizos sin caravana: dos crías "pendiente de identificar" (RN-20) con madre Rosita y padre Capitán, '
          . 'el servicio guarda sus ids y avisa posible freemartinismo (RF-32)',
    $parto['ok'] && count($parto['crias']) === 2 && $cria1['estado'] === 'pendiente_identificar'
    && $cria1['madre']['id'] === 'ANI-0287' && $cria1['padre']['id'] === 'ANI-0512' && $cria1['origen'] === 'ia'
    && buscar_por_id(leer_coleccion('servicios'), $servicio['_id'])['parto']['crias'] === $parto['crias']
    && strpos($parto['avisos'][0], 'freemartinismo') !== false);

$sin_rfid = accion_identificar($cria1['_id'], 1, ['identificaciones' => ['caravana_visual' => '901']], 'USR-0009');
$bien = accion_identificar($cria1['_id'], 1, ['identificaciones' => ['caravana_visual' => '901', 'rfid' => '032000000901']], 'USR-0009');
revisar(14, 'Identificar al mellizo: sin RFID se rechaza (es obligatoria en bovinos); con caravana y RFID pasa a activo (RF-13, RN-20)',
    $falla($sin_rfid, 'rfid') && $bien['ok'] && $animal($cria1['_id'])['estado'] === 'activo');

$baja = accion_baja($parto['crias'][1], 1, ['motivo' => 'muerte', 'fecha' => $ayer], 'USR-0009');
$muerta = $animal($parto['crias'][1]);
revisar(15, 'Baja de la melliza por muerte: queda con activo false, fecha, motivo y usuario, sin borrarse del archivo (CP-24, RN-21)',
    $baja['ok'] && $muerta !== null && $muerta['activo'] === false && $muerta['estado'] === 'muerto'
    && $muerta['baja'] === ['fecha' => $ayer, 'motivo' => 'muerte', 'usuario_id' => 'USR-0009']);

// ===== P06 · Clonación =====
$sin_firma = $g('proyectos', ['donante_id' => 'ANI-0103', 'motivo' => 'Conservar genética', 'max_clones' => 1, 'firmada' => false, 'fecha_autorizacion' => $hace(200)], 'USR-0012');
$pry = $g('proyectos', ['donante_id' => 'ANI-0103', 'motivo' => 'Conservar genética', 'max_clones' => 1, 'firmada' => true, 'fecha_autorizacion' => $hace(200)], 'USR-0012')['id'];
$ver = fn() => buscar_por_id(leer_coleccion('proyectos_clonacion'), $pry)['version'];
$antes_de_aprobar = accion_etapa($pry, $ver(), ['tipo' => 'biopsia', 'fecha' => $hace(190)], 'USR-0006');
accion_decidir_proyecto($pry, $ver(), 'aprobar', 'USR-0001');
$salteada = accion_etapa($pry, $ver(), ['tipo' => 'linea_celular', 'fecha' => $hace(185)], 'USR-0008');
revisar(16, 'Clonación: sin autorización firmada no se crea (RN-11); sin aprobación de la gerencia no avanza; '
          . 'la línea celular antes de la biopsia se rechaza (CP-26, RN-23)',
    $falla($sin_firma, 'RN-11') && $falla($antes_de_aprobar, 'RN-11') && $falla($salteada, 'biopsia'));

$etapas_ok = true;
foreach (['biopsia' => 180, 'linea_celular' => 170, 'transferencia_nuclear' => 160, 'transferencia_receptora' => 150, 'gestacion' => 100] as $tipo => $dias) {
    $etapas_ok = $etapas_ok && accion_etapa($pry, $ver(), ['tipo' => $tipo, 'fecha' => $hace($dias), 'costo' => 1000], 'USR-0012')['ok'];
}
$proyecto = buscar_por_id(leer_coleccion('proyectos_clonacion'), $pry);
revisar(17, 'Las etapas en orden quedan con fecha y responsable, y suman el costo (CP-25, RF-37)',
    $etapas_ok && $proyecto['etapa_actual'] === 'gestacion' && count($proyecto['etapas']) === 6 && $proyecto['costo_total'] == 5000
    && $proyecto['etapas'][1]['usuario_id'] === 'USR-0012');

$clon_datos = ['fecha' => $hace(2), 'nombre' => 'Clon Ramón II', 'color' => 'colorado', 'receptora_id' => 'ANI-0527', 'lote_ovocitos' => 'OV-12', 'identificaciones' => []];
$hembra = accion_nacimiento_clon($pry, $ver(), ['sexo' => 'hembra'] + $clon_datos, 'USR-0006');
$clon = accion_nacimiento_clon($pry, $ver(), ['sexo' => 'macho'] + $clon_datos, 'USR-0006');
$ficha_clon = $animal($clon['clon'] ?? '');
revisar(18, 'Nacimiento: un clon hembra de un donante macho se rechaza (CP-27, RN-08); el clon macho se crea con origen clon, su donante, '
          . '"pendiente de verificación" y sin la receptora en la genealogía (CP-28, RN-12)',
    $falla($hembra, 'RN-08') && $clon['ok'] && $ficha_clon['origen'] === 'clon' && $ficha_clon['donante_id'] === 'ANI-0103'
    && $ficha_clon['estado'] === 'pendiente_verificacion' && $ficha_clon['madre']['id'] === null && $ficha_clon['padre']['id'] === null
    && strpos(end(buscar_por_id(leer_coleccion('proyectos_clonacion'), $pry)['etapas'])['observaciones'], 'ANI-0527') !== false);
revisar(19, 'Un segundo clon supera el máximo de 1 del contrato: se rechaza (RN-29)',
    $falla(accion_nacimiento_clon($pry, $ver(), ['sexo' => 'macho'] + $clon_datos, 'USR-0006'), 'RN-29'));

// ===== P09 y P11 · Finanzas y ventas =====
$fin_ok = $g('finanzas', ['tipo' => 'egreso', 'fecha' => $ayer, 'categoria' => 'nitrogeno', 'centro_costo' => 'laboratorio', 'importe' => 45000, 'comprobante' => 'A-0001-00000123'], 'USR-0003');
revisar(20, 'Finanzas: un egreso se guarda con categoría y centro de costo (RF-78); un importe de 0 se rechaza',
    $fin_ok['ok'] && $falla($g('finanzas', ['tipo' => 'ingreso', 'fecha' => $ayer, 'categoria' => 'otro', 'centro_costo' => 'genetica', 'importe' => 0, 'comprobante' => 'x'], 'USR-0003'), 'mayor que 0'));

$cli = $g('clientes', ['nombre' => 'Estancia Compradora', 'cuit' => '99-22222222-2', 'telefono' => '1', 'email' => 'a@b.c', 'localidad' => 'Azul'], 'USR-0004')['id'];
$en_retiro = accion_venta(['animal_id' => 'ANI-0530', 'cliente_id' => $cli, 'fecha' => $hoy, 'canal' => 'directa', 'destino' => 'faena', 'precio' => 900000, 'comprobante' => 'B-1'], 'USR-0004');
revisar(21, 'Vender a faena a Brasero 701, en período de retiro: se rechaza (CP-45, RN-18)', $falla($en_retiro, 'RN-18') && $animal('ANI-0530')['activo']);

$venta = accion_venta(['animal_id' => 'ANI-0531', 'cliente_id' => $cli, 'fecha' => $hoy, 'canal' => 'remate', 'destino' => 'reproduccion', 'precio' => 1200000, 'comprobante' => 'B-2'], 'USR-0004');
$carbon = $animal('ANI-0531');
$ingreso = array_values(array_filter(leer_coleccion('finanzas'), fn($f) => ($f['origen']['id'] ?? '') === ($venta['venta'] ?? '')));
revisar(22, 'Vender a Carbón 702: la venta queda con su cliente, el animal de baja por venta y el ingreso en finanzas, en una sola operación (CP-44, RF-75)',
    $venta['ok'] && $carbon['activo'] === false && $carbon['estado'] === 'vendido' && $carbon['baja']['motivo'] === 'venta'
    && $carbon['en_venta'] === false && count($ingreso) === 1 && $ingreso[0]['importe'] == 1200000
    && buscar_por_id(leer_coleccion('ventas'), $venta['venta'])['cliente_id'] === $cli);

$v = fn() => buscar_por_id(leer_coleccion('ventas'), $venta['venta'])['version'];
accion_pago($venta['venta'], $v(), ['fecha' => $hoy, 'importe' => 500000, 'medio' => 'transferencia'], 'USR-0003');
$de_mas = accion_pago($venta['venta'], $v(), ['fecha' => $hoy, 'importe' => 800000, 'medio' => 'transferencia'], 'USR-0003');
$cuentas = cuentas_corrientes();
accion_pago($venta['venta'], $v(), ['fecha' => $hoy, 'importe' => 700000, 'medio' => 'cheque'], 'USR-0003');
revisar(23, 'Cuenta corriente: con un pago de $500.000 el saldo es $700.000; un pago de más se rechaza; al completar, la venta queda pagada (RF-80)',
    $cuentas[0]['saldo'] == 700000 && $falla($de_mas, 'supera') && buscar_por_id(leer_coleccion('ventas'), $venta['venta'])['estado'] === 'pagada');

// ===== P10 · Personal =====
$emp = $g('personal', ['nombre' => 'Pérez, Juan', 'rol_id' => 'R10', 'telefono' => '1', 'email' => 'j@p.c', 'fecha_ingreso' => '2025-03-01', 'usuario_id' => 'USR-0010'], 'USR-0002');
$g('personal', ['nombre' => 'Gómez, Ana', 'rol_id' => 'R07', 'telefono' => '2', 'email' => 'a@g.c', 'fecha_ingreso' => '2024-05-01', 'usuario_id' => 'USR-0007'], 'USR-0002');
$legajo = buscar_por_id(leer_coleccion('personal'), $emp['id']);
$rol_operario = buscar_por_id(leer_coleccion('roles'), 'R10');
$rol_gerente = buscar_por_id(leer_coleccion('roles'), 'R02');
revisar(24, 'Legajo con rol, área y fecha de ingreso, vinculado a su usuario (CP-37); con el rol R99 se rechaza (CP-38)',
    $emp['ok'] && $legajo['area'] === 'tecnica' && $legajo['usuario_id'] === 'USR-0010'
    && $falla($g('personal', ['nombre' => 'X', 'rol_id' => 'R99', 'fecha_ingreso' => '2025-01-01'], 'USR-0002'), 'R99'));
revisar(25, 'El operario (L en RRHH) ve solo su propio legajo; el gerente ve los dos (CP-39)',
    array_column(listar_registro($R['personal'], $rol_operario, 'USR-0010'), 'nombre') === ['Pérez, Juan']
    && count(listar_registro($R['personal'], $rol_gerente, 'USR-0002')) === 2);

revisar(26, 'Proveedor con un CUIT repetido: se rechaza (RN-31)',
    $falla($g('proveedores', ['nombre' => 'Otro', 'cuit' => '99111111111', 'rubro' => 'otro'], 'USR-0005'), 'CUIT'));

// ===== Por Apache: permisos =====
const BASE = 'http://localhost/genetica_soft/public_html/';
function http($quien, $ruta, $json = null) {
    $cookies = sys_get_temp_dir() . "/sigec_mod_$quien.txt";
    $c = curl_init(BASE . $ruta);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => $cookies, CURLOPT_COOKIEJAR => $cookies]);
    if ($json !== null) {
        curl_setopt_array($c, [CURLOPT_POSTFIELDS => json_encode($json), CURLOPT_HTTPHEADER => ['Content-Type: application/json']]);
    }
    $texto = (string) curl_exec($c);
    $codigo = curl_getinfo($c, CURLINFO_HTTP_CODE);
    curl_close($c);
    return ['codigo' => $codigo, 'json' => json_decode($texto, true), 'texto' => $texto];
}
function entrar($u) {
    $cookies = sys_get_temp_dir() . "/sigec_mod_$u.txt";
    @unlink($cookies);
    $c = curl_init(BASE . 'api/login.php');
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $cookies, CURLOPT_COOKIEFILE => $cookies,
                           CURLOPT_POSTFIELDS => ['usuario' => $u, 'clave' => 'CabanaDemo26']]);
    curl_exec($c);
    curl_close($c);
}
$quienes = ['admin', 'finanzas', 'operario', 'genetista', 'veterinario', 'biotecnologo', 'comercial'];
foreach ($quienes as $u) {
    entrar($u);
}
$reales = array_map(fn($c) => __DIR__ . "/../sigec_datos/colecciones/$c.json", ['animales', 'usuarios']);
$huellas = array_map('md5_file', $reales);

$a_fin = http('admin', 'api/registros.php?r=finanzas');
$a_pry = http('admin', 'api/registros.php?r=proyectos');
revisar(27, 'El R14 no ve finanzas ni clonación, tampoco por la dirección de la API (CP-07, RN-30)', $a_fin['codigo'] === 403 && $a_pry['codigo'] === 403);

$f_fin = http('finanzas', 'api/registros.php?r=finanzas');
$f_pes = http('finanzas', 'api/registros.php', ['r' => 'pesadas', 'animal_id' => 'ANI-0512', 'fecha' => $ayer, 'kg' => 1]);
$f_pry = http('finanzas', 'api/registros.php?r=proyectos');
$f_centro = http('finanzas', 'centro.php?p=P09');
revisar(28, 'Finanzas ve sus ingresos y egresos y la pantalla P09, pero no carga pesadas ni ve clonación (RN-19) (CP-40)',
    $f_fin['codigo'] === 200 && $f_fin['json']['puede_escribir'] === true && $f_pes['codigo'] === 403 && $f_pry['codigo'] === 403
    && $f_centro['codigo'] === 200 && stripos($f_centro['texto'], 'genealog') === false);

$o_fin = http('operario', 'api/registros.php?r=finanzas');
$o_ali = http('operario', 'api/registros.php?r=alimentacion');
$o_baja = http('operario', 'api/acciones.php', ['a' => 'baja', 'id' => 'ANI-0512', 'version' => 1, 'motivo' => 'muerte', 'fecha' => $ayer]);
$g_baja = http('genetista', 'api/acciones.php', ['a' => 'baja', 'id' => 'ANI-0512', 'version' => 1, 'motivo' => 'muerte', 'fecha' => $ayer]);
revisar(29, 'El operario carga alimentación pero no ve finanzas; ni el operario ni el genetista dan de baja animales (solo R09, RF-14)',
    $o_fin['codigo'] === 403 && $o_ali['codigo'] === 200 && $o_ali['json']['puede_escribir'] === true
    && $o_baja['codigo'] === 403 && $g_baja['codigo'] === 403);

$v_san = http('veterinario', 'api/registros.php?r=sanidad');
$b_pry = http('biotecnologo', 'api/registros.php?r=proyectos');
$c_venta = http('genetista', 'api/acciones.php', ['a' => 'venta', 'animal_id' => 'ANI-0512']);
$c_ventas = http('comercial', 'api/registros.php?r=ventas');
revisar(30, 'El veterinario carga sanidad; el biotecnólogo crea proyectos; el genetista no vende (403); el comercial ve las ventas',
    $v_san['json']['puede_escribir'] === true && $b_pry['json']['puede_escribir'] === true && $c_venta['codigo'] === 403
    && $c_ventas['codigo'] === 200);

$inicio = http('veterinario', 'inicio.php');
revisar(31, 'El inicio del veterinario muestra los centros que le tocan (P06, P07, P08) y no Finanzas',
    strpos($inicio['texto'], 'centro.php?p=P08') !== false && strpos($inicio['texto'], 'centro.php?p=P06') !== false
    && strpos($inicio['texto'], 'centro.php?p=P09') === false);

revisar(32, 'No cambió ningún animal ni usuario real', array_map('md5_file', $reales) === $huellas);

foreach ($quienes as $u) {
    http($u, 'api/logout.php');
    @unlink(sys_get_temp_dir() . "/sigec_mod_$u.txt");
}
terminar();
