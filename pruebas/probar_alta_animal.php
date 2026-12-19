<?php
// Pruebas automáticas del alta de animales (RF-08) y de la búsqueda (RF-17).
// Se corre desde la terminal: C:\xampp\php\php.exe pruebas\probar_alta_animal.php
// Trabaja en pruebas/datos_prueba/: copia los catálogos reales (solo los lee) y
// arma animales inventados. No escribe nada en sigec_datos/.

require __DIR__ . '/ayudantes.php';

// Modo "carrera": lo usa la prueba 17. Recibe la carpeta y da un alta con la caravana 777.
if (($argv[1] ?? '') === 'carrera') {
    define('SIGEC_CARPETA_DATOS', $argv[2]);
    require __DIR__ . '/../public_html/api/datos/animales.php';
    $datos = json_decode($argv[3], true);
    dar_de_alta_animal($datos, 'USR-0011', '2026-11-10');
    exit;
}

$carpeta = carpeta_de_prueba('alta');
require __DIR__ . '/../public_html/api/datos/animales.php';

// Catálogos reales copiados a la carpeta de prueba (sigec_datos/ solo se lee)
foreach (['especies', 'establecimientos'] as $catalogo) {
    copy(__DIR__ . "/../sigec_datos/colecciones/$catalogo.json", $carpeta . "$catalogo.json");
}

// Animales de prueba
function animal($id, $nombre, $especie, $sexo, $categoria, $fecha, $codigos, $extra = []) {
    $identificaciones = [];
    foreach ($codigos as $tipo => $codigo) {
        $identificaciones[] = ['tipo' => $tipo, 'codigo' => $codigo, 'alta' => '2025-01-01', 'baja' => null];
    }
    return array_merge([
        '_id' => $id, 'nombre' => $nombre, 'especie_id' => $especie, 'raza_id' => 'RAZ-01',
        'color' => $especie === 'ESP-01' ? 'colorado' : 'blanco_cara_negra', 'sexo' => $sexo,
        'categoria' => $categoria, 'nacimiento' => ['fecha' => $fecha, 'exacta' => true],
        'origen' => 'natural', 'estado' => 'activo', 'en_venta' => false, 'apto_faena' => true,
        'ubicacion' => ['establecimiento_id' => 'EST-01', 'potrero_id' => 'POT-05'],
        'identificaciones' => $identificaciones,
        'padre' => ['id' => null, 'certeza' => 'desconocido'], 'madre' => ['id' => null, 'certeza' => 'desconocido'],
        'donante_id' => null, 'activo' => true, 'version' => 1,
    ], $extra);
}
$baja = animal('ANI-0005', 'Dado de baja', 'ESP-01', 'macho', 'novillo', '2020-01-01', ['caravana_visual' => '900']);
$baja['activo'] = false;
$baja['identificaciones'][0]['baja'] = '2025-06-01';
escribir_coleccion('animales', [
    animal('ANI-0001', 'Toro Padre', 'ESP-01', 'macho', 'toro', '2018-05-01', ['caravana_visual' => '101', 'rfid' => '032000000101']),
    animal('ANI-0002', 'Vaca Madre', 'ESP-01', 'hembra', 'vaca', '2019-03-10', ['caravana_visual' => '102', 'rfid' => '032000000102']),
    animal('ANI-0003', 'Vaquillona', 'ESP-01', 'hembra', 'vaquillona', '2025-09-01', ['caravana_visual' => '103', 'rfid' => '032000000103']),
    animal('ANI-0004', 'Oveja', 'ESP-02', 'hembra', 'oveja', '2021-01-01', ['caravana_visual' => 'O-1']),
    $baja,
    animal('ANI-0006', 'Toro Joven', 'ESP-01', 'macho', 'toro', '2025-10-01', ['caravana_visual' => '106', 'rfid' => '032000000106']),
]);

$hoy = '2026-11-10';

// Datos de un alta correcta; cada prueba cambia lo que necesita
function datos($cambios = []) {
    return array_replace_recursive([
        'nombre' => 'Ternero de prueba', 'especie_id' => 'ESP-01', 'raza_id' => 'RAZ-01', 'color' => 'colorado',
        'sexo' => 'macho', 'categoria' => 'ternero', 'nacimiento' => ['fecha' => '2026-09-01', 'exacta' => true],
        'origen' => 'ia', 'ubicacion' => ['establecimiento_id' => 'EST-01', 'potrero_id' => 'POT-05'],
        'identificaciones' => ['caravana_visual' => '200', 'rfid' => '032000000200'],
        'padre' => ['id' => 'ANI-0001', 'certeza' => 'declarado'], 'madre' => ['id' => 'ANI-0002', 'certeza' => 'declarado'],
        'donante_id' => '',
    ], $cambios);
}
function alta($datos) {
    global $hoy;
    return dar_de_alta_animal($datos, 'USR-0011', $hoy);
}
function rechaza_con($resultado, $texto) {
    return !$resultado['ok'] && strpos(implode(' | ', $resultado['errores']), $texto) !== false;
}
function cantidad() {
    return count(leer_coleccion('animales'));
}

// 1. Alta correcta (CP-08, CP-12)
$r = alta(datos());
$d = $r['documento'] ?? [];
revisar(1, 'Alta correcta: ANI-0007, activo, no a la venta, apto faena, con padres y fecha de alta de las identificaciones',
    $r['ok'] && $d['_id'] === 'ANI-0007' && $d['estado'] === 'activo' && $d['en_venta'] === false
    && $d['apto_faena'] === true && $d['padre'] === ['id' => 'ANI-0001', 'certeza' => 'declarado']
    && $d['identificaciones'][0] === ['tipo' => 'caravana_visual', 'codigo' => '200', 'alta' => $hoy, 'baja' => null]
    && $d['creado']['usuario_id'] === 'USR-0011' && $d['version'] === 1);

// 2. Aparece al buscarlo por caravana, por RFID y por nombre (CP-08, RF-17)
$animales = leer_coleccion('animales');
revisar(2, 'Se encuentra por caravana 200, por RFID 032000000200 y por parte del nombre',
    array_column(buscar_animales($animales, '200'), '_id') === ['ANI-0007']
    && array_column(buscar_animales($animales, '032000000200'), '_id') === ['ANI-0007']
    && array_column(buscar_animales($animales, 'ternero de'), '_id') === ['ANI-0007']);

// 3. Caravana de otro animal activo (CP-09)
revisar(3, 'Caravana 101 de otro animal activo: rechaza y dice de quién es',
    rechaza_con(alta(datos(['identificaciones' => ['caravana_visual' => '101', 'rfid' => '032000000301']])), 'ya está registrada en Toro Padre (ANI-0001)'));

// 4. Caravana dada de baja (CP-10)
revisar(4, 'Caravana 900 de un animal dado de baja: no se reutiliza',
    rechaza_con(alta(datos(['identificaciones' => ['caravana_visual' => '900', 'rfid' => '032000000401']])), 'dada de baja'));

// 5. El mismo animal dos veces (CP-11)
revisar(5, 'Cargar otra vez el mismo animal: rechaza y sigue habiendo 7 animales',
    !alta(datos())['ok'] && cantidad() === 7);

// 6. Color vacío y color que la raza no admite (CP-59, RN-35)
revisar(6, 'Angus sin color y Angus "overo": rechaza las dos y muestra colorado, negro',
    rechaza_con(alta(datos(['color' => '', 'identificaciones' => ['caravana_visual' => '601', 'rfid' => '601']])), 'colorado, negro')
    && rechaza_con(alta(datos(['color' => 'overo', 'identificaciones' => ['caravana_visual' => '602', 'rfid' => '602']])), 'colorado, negro'));

// 7. Identificaciones obligatorias según la especie (RF-08, RN-04)
// (cada alta que tiene que guardarse lleva su propio nombre: con el mismo nombre y fecha, RF-10 avisa duplicado)
$ovino = ['nombre' => 'Cordero de prueba', 'especie_id' => 'ESP-02', 'color' => 'blanco_cara_negra', 'categoria' => 'cordero',
          'identificaciones' => ['caravana_visual' => 'O-7', 'rfid' => ''], 'padre' => ['id' => ''], 'madre' => ['id' => '']];
$equino = ['especie_id' => 'ESP-03', 'color' => 'tostado', 'categoria' => 'potrillo',
           'identificaciones' => ['caravana_visual' => '', 'rfid' => ''], 'padre' => ['id' => ''], 'madre' => ['id' => '']];
revisar(7, 'Bovino sin RFID se rechaza; ovino solo con caravana se guarda; equino sin microchip se rechaza',
    rechaza_con(alta(datos(['identificaciones' => ['caravana_visual' => '701', 'rfid' => '']])), 'Falta la RFID')
    && alta(datos($ovino))['ok']
    && rechaza_con(alta(datos($equino)), 'Falta la microchip'));

// 8. Una hembra como padre (CP-13, RN-02)
revisar(8, 'Vaca Madre como padre: rechaza porque tiene que ser macho',
    rechaza_con(alta(datos(['padre' => ['id' => 'ANI-0002'], 'identificaciones' => ['caravana_visual' => '801', 'rfid' => '801']])), 'tiene que ser macho'));

// 9. Progenitor de otra especie (RN-02)
revisar(9, 'Una oveja como madre de un bovino: rechaza por especie',
    rechaza_con(alta(datos(['madre' => ['id' => 'ANI-0004'], 'identificaciones' => ['caravana_visual' => '901', 'rfid' => '901']])), 'misma especie'));

// 10. Progenitor nacido después que la cría (RN-02)
revisar(10, 'Toro Joven (nac. 01/10/2025) como padre de una cría del 01/06/2025: rechaza',
    rechaza_con(alta(datos(['padre' => ['id' => 'ANI-0006'], 'nacimiento' => ['fecha' => '2025-06-01'],
                            'identificaciones' => ['caravana_visual' => '1001', 'rfid' => '1001']])), 'nacido antes'));

// 11. Padre que no existe (CP-20, RN-33)
revisar(11, 'Padre ANI-9999: rechaza y dice qué id falla',
    rechaza_con(alta(datos(['padre' => ['id' => 'ANI-9999'], 'identificaciones' => ['caravana_visual' => '1101', 'rfid' => '1101']])), 'ANI-9999 no existe'));

// 12. Padres desconocidos (RN-24)
$r = alta(datos(['nombre' => 'Sin padres conocidos', 'padre' => ['id' => ''], 'madre' => ['id' => ''], 'identificaciones' => ['caravana_visual' => '1201', 'rfid' => '1201']]));
revisar(12, 'Sin padre ni madre: se guardan como desconocidos, nunca como un animal ficticio',
    $r['ok'] && $r['documento']['padre'] === ['id' => null, 'certeza' => 'desconocido']
    && $r['documento']['madre'] === ['id' => null, 'certeza' => 'desconocido']);

// 13. Ciclos en el árbol (CP-14, RN-03)
$animales = leer_coleccion('animales');
revisar(13, 'Poner a ANI-0007 (hijo de Toro Padre) como padre de Toro Padre forma un ciclo; al revés no',
    forma_ciclo('ANI-0001', 'ANI-0007', $animales) === true && forma_ciclo('ANI-0007', 'ANI-0001', $animales) === false);

// 14. Raza, categoría y potrero de los catálogos (RN-33)
revisar(14, 'Raza inexistente, categoría de otra especie y potrero de otro campo: rechaza los tres',
    rechaza_con(alta(datos(['raza_id' => 'RAZ-09', 'identificaciones' => ['caravana_visual' => '1401', 'rfid' => '1401']])), 'Elegí una raza')
    && rechaza_con(alta(datos(['categoria' => 'potrillo', 'identificaciones' => ['caravana_visual' => '1402', 'rfid' => '1402']])), 'La categoría')
    && rechaza_con(alta(datos(['ubicacion' => ['potrero_id' => 'POT-99'], 'identificaciones' => ['caravana_visual' => '1403', 'rfid' => '1403']])), 'El potrero'));

// 15. Clones (RN-07, RN-08)
$clon = ['origen' => 'clon', 'padre' => ['id' => ''], 'madre' => ['id' => ''], 'nacimiento' => ['fecha' => '2026-10-01']];
$r_ok = alta(datos($clon + ['donante_id' => 'ANI-0001', 'identificaciones' => ['caravana_visual' => '1503', 'rfid' => '1503']]));
revisar(15, 'Clon sin donante y clon macho de una donante hembra se rechazan; clon de Toro Padre se guarda sin padres propios',
    rechaza_con(alta(datos($clon + ['identificaciones' => ['caravana_visual' => '1501', 'rfid' => '1501']])), 'necesita su donante')
    && rechaza_con(alta(datos($clon + ['donante_id' => 'ANI-0002', 'identificaciones' => ['caravana_visual' => '1502', 'rfid' => '1502']])), 'RN-08')
    && $r_ok['ok'] && $r_ok['documento']['donante_id'] === 'ANI-0001' && $r_ok['documento']['padre']['id'] === null);

// 16. Fecha de nacimiento futura
revisar(16, 'Nacimiento en 2027: rechaza',
    rechaza_con(alta(datos(['nacimiento' => ['fecha' => '2027-01-01'], 'identificaciones' => ['caravana_visual' => '1601', 'rfid' => '1601']])), 'no puede ser futura'));

// 17. Dos altas al mismo tiempo con la misma caravana (RN-04, RNF-32)
$antes = cantidad();
$json = json_encode(datos(['nombre' => 'Carrera', 'padre' => ['id' => ''], 'madre' => ['id' => ''],
                           'identificaciones' => ['caravana_visual' => '777', 'rfid' => '032000000777']]));
$procesos = [];
for ($i = 0; $i < 4; $i++) {
    $procesos[] = proc_open([PHP_BINARY, __FILE__, 'carrera', $carpeta, $json], [], $tuberias);
}
foreach ($procesos as $proceso) {
    proc_close($proceso);
}
$con_777 = array_filter(leer_coleccion('animales'), fn($a) => quien_tiene_identificacion([$a], 'caravana_visual', '777') !== null);
revisar(17, '4 altas simultáneas con la caravana 777: se guarda una sola', count($con_777) === 1 && cantidad() === $antes + 1);

// 18. Las altas rechazadas no dejaron nada: solo están las 6 de prueba + las 5 aceptadas
revisar(18, 'Ninguna alta rechazada quedó guardada (11 animales en total)', cantidad() === 11);

// 19. D-12: en el alta nadie pone "verificado por ADN" a mano (RN-15); "desconocido" deja el padre sin cargar
$con_adn = alta(datos(['nombre' => 'Con ADN a mano', 'identificaciones' => ['caravana_visual' => '919', 'rfid' => '032000000919'],
    'padre' => ['id' => 'ANI-0001', 'certeza' => 'adn']]));
$desconocido = alta(datos(['nombre' => 'Padre desconocido', 'identificaciones' => ['caravana_visual' => '920', 'rfid' => '032000000920'],
    'padre' => ['id' => 'ANI-0001', 'certeza' => 'desconocido']]));
revisar(19, 'D-12: el alta rechaza la certeza "adn" elegida a mano (RN-15) y "desconocido" guarda el padre como desconocido',
    rechaza_con($con_adn, 'RN-15') && $desconocido['ok'] && $desconocido['documento']['padre'] === ['id' => null, 'certeza' => 'desconocido']);

terminar();
