<?php
// Pruebas de la P05 · Planificador de cruzas (CU-05, RF-21, RF-22, RF-26 a RF-28, RN-05, RN-09).
// Se corre con Apache encendido: C:\xampp\php\php.exe pruebas\probar_cruzas.php
// Los cálculos y los planes se prueban con una copia de los animales en pruebas/datos_prueba/.
// Por Apache solo se calcula y se prueban rechazos: no se guarda ningún plan real.

require __DIR__ . '/ayudantes.php';
$carpeta = carpeta_de_prueba('cruzas');
require __DIR__ . '/../public_html/api/datos/coleccion.php';
require __DIR__ . '/../public_html/api/consanguinidad_reglas.php';
copy(__DIR__ . '/../sigec_datos/colecciones/animales.json', $carpeta . 'animales.json');
$animales = leer_coleccion('animales');

function id($nombre) {
    global $animales;
    foreach ($animales as $a) {
        if ($a['nombre'] === $nombre) {
            return $a['_id'];
        }
    }
    exit("Falta el animal de ejemplo \"$nombre\": corré herramientas/crear_animales_consanguinidad.php\n");
}

// --- Los cuatro casos calculados a mano (RF-21, criterio 4.13 del DERS) ---
revisar(1, 'Padres sin ancestros comunes (Capitán 512 × Vaquillona Sin Parentesco): 0 %',
    consanguinidad_cruza(id('Capitán 512'), id('Vaquillona Sin Parentesco'), $animales) == 0);
revisar(2, 'Hijo de primos hermanos (Primo Toro × Prima Vaquillona): 6,25 %',
    consanguinidad_cruza(id('Primo Toro'), id('Prima Vaquillona'), $animales) == 6.25);
revisar(3, 'Hijo de medios hermanos (Medio Hermano × Media Hermana): 12,5 %',
    consanguinidad_cruza(id('Medio Hermano'), id('Media Hermana'), $animales) == 12.5);

$clon = evaluar_cruza(id('Clon de Don Ramón'), id('Hija de Don Ramón'), $animales);
revisar(4, 'Clon de Don Ramón × Hija de Don Ramón: NO da 0 %, da 25 % (como padre × hija), supera el umbral y se marca el mismo individuo (RN-09)',
    $clon['consanguinidad_esperada'] == 25 && $clon['supera_umbral'] === true
    && consanguinidad_cruza('ANI-0103', id('Hija de Don Ramón'), $animales) == 25
    && individuo_genetico(id('Clon de Don Ramón'), $animales) === 'ANI-0103');

// --- Composición racial (RF-22) y defectos (RF-26) ---
$cruza = composicion_cruza(['raza_id' => 'RAZ-01', 'composicion_racial' => [['raza_id' => 'RAZ-01', 'porcentaje' => 50], ['raza_id' => 'RAZ-02', 'porcentaje' => 50]]],
                           ['raza_id' => 'RAZ-01']);
revisar(5, 'Composición: 50 % Angus · 50 % otra raza × 100 % Angus = 75 % Angus · 25 % la otra',
    $cruza === [['raza_id' => 'RAZ-01', 'porcentaje' => 75.0], ['raza_id' => 'RAZ-02', 'porcentaje' => 25.0]]
    && evaluar_cruza(id('Primo Toro'), id('Prima Vaquillona'), $animales)['composicion_esperada'] === [['raza_id' => 'RAZ-01', 'porcentaje' => 100.0]]);

$medios = evaluar_cruza(id('Medio Hermano'), id('Media Hermana'), $animales);
revisar(6, 'Medio Hermano × Media Hermana, los dos portadores: avisa artrogriposis múltiple',
    $medios['defectos_compartidos'] === ['artrogriposis_multiple']
    && evaluar_cruza(id('Primo Toro'), id('Prima Vaquillona'), $animales)['defectos_compartidos'] === []);

// --- Cruzas que no se pueden hacer (RN-02) ---
$oveja = ['_id' => 'ANI-0990', 'nombre' => 'Oveja de prueba', 'especie_id' => 'ESP-02', 'sexo' => 'hembra', 'activo' => true,
          'raza_id' => 'RAZ-01', 'origen' => 'natural', 'nacimiento' => ['fecha' => '2020-01-01'],
          'padre' => ['id' => null], 'madre' => ['id' => null]];
$con_oveja = array_merge($animales, [$oveja]);
revisar(7, 'Rechaza una hembra como macho, un macho como hembra y una cruza bovino × ovino',
    count(evaluar_cruza(id('Media Hermana'), id('Prima Vaquillona'), $animales)['errores']) > 0
    && count(evaluar_cruza(id('Primo Toro'), id('Capitán 512'), $animales)['errores']) > 0
    && strpos(implode(' ', evaluar_cruza(id('Primo Toro'), 'ANI-0990', $con_oveja)['errores']), 'misma especie') !== false);

// --- Plan: umbral, justificación y aprobación (RN-05, RF-27, RF-28) ---
$sin_justificar = armar_plan($clon, '', 'USR-0011');
$justificado = armar_plan($clon, 'Fijar la línea de Don Ramón', 'USR-0011');
$primos = armar_plan(evaluar_cruza(id('Primo Toro'), id('Prima Vaquillona'), $animales), '', 'USR-0011');
revisar(8, 'Plan de 25 %: sin justificación se rechaza; con justificación queda "propuesto". Plan de 6,25 % (no supera): no la pide',
    count($sin_justificar['errores']) === 1 && $justificado['plan']['estado'] === 'propuesto'
    && $justificado['plan']['justificacion'] === 'Fijar la línea de Don Ramón' && $justificado['plan']['consanguinidad_esperada'] == 25
    && $primos['errores'] === [] && $primos['plan']['justificacion'] === null);

$guardado = guardar_nuevo('planes_cruzamiento', 'PLA', $justificado['plan'], 'USR-0011');
$aprobado = decidir_plan($guardado['documento'], 'aprobado', 'USR-0002');
revisar(9, 'El plan se guarda como PLA-0001 frenado en "propuesto"; la gerencia lo aprueba y no se puede decidir dos veces',
    $guardado['documento']['_id'] === 'PLA-0001' && $guardado['documento']['aprobador_id'] === null
    && $aprobado['plan']['estado'] === 'aprobado' && $aprobado['plan']['aprobador_id'] === 'USR-0002'
    && count(decidir_plan($aprobado['plan'], 'rechazado', 'USR-0001')['errores']) === 1
    && count(decidir_plan($guardado['documento'], 'dudoso', 'USR-0001')['errores']) === 1);

// --- Por Apache ---
const BASE = 'http://localhost/genetica_soft/public_html/';
function http($quien, $ruta, $json = null) {
    $cookies = sys_get_temp_dir() . "/sigec_cruzas_$quien.txt";
    $c = curl_init(BASE . $ruta);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => $cookies, CURLOPT_COOKIEJAR => $cookies]);
    if ($json !== null) {
        curl_setopt_array($c, [CURLOPT_POSTFIELDS => json_encode($json), CURLOPT_HTTPHEADER => ['Content-Type: application/json']]);
    }
    $texto = (string) curl_exec($c);
    $codigo = curl_getinfo($c, CURLINFO_HTTP_CODE);
    curl_close($c);
    return ['codigo' => $codigo, 'json' => json_decode($texto, true)];
}
function entrar($usuario) {
    $cookies = sys_get_temp_dir() . "/sigec_cruzas_$usuario.txt";
    @unlink($cookies);
    $c = curl_init(BASE . 'api/login.php');
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $cookies, CURLOPT_COOKIEFILE => $cookies,
                           CURLOPT_POSTFIELDS => ['usuario' => $usuario, 'clave' => 'CabanaDemo26']]);
    curl_exec($c);
    curl_close($c);
}
$usuarios = ['genetista', 'propietario', 'veterinario', 'finanzas', 'comercial'];
foreach ($usuarios as $u) {
    entrar($u);
}
$planes_real = __DIR__ . '/../sigec_datos/colecciones/planes_cruzamiento.json';
$huella = file_exists($planes_real) ? md5_file($planes_real) : null;

$g = http('genetista', 'api/planes.php?accion=calcular&macho_id=' . id('Clon de Don Ramón') . '&hembra_id=' . id('Hija de Don Ramón'));
revisar(10, 'Genetista, por la API: el clon × la hija de su donante da 25 % y supera el umbral',
    $g['codigo'] === 200 && $g['json']['evaluacion']['consanguinidad_esperada'] == 25 && $g['json']['evaluacion']['supera_umbral'] === true);

$sin = http('genetista', 'api/planes.php', ['accion' => 'crear', 'macho_id' => id('Clon de Don Ramón'), 'hembra_id' => id('Hija de Don Ramón'), 'justificacion' => '']);
revisar(11, 'Genetista, por la API: guardar ese plan sin justificación se rechaza (422) y no guarda nada',
    $sin['codigo'] === 422 && strpos(implode(' ', $sin['json']['errores']), 'justificación') !== false);

$p_crear = http('propietario', 'api/planes.php', ['accion' => 'crear', 'macho_id' => id('Primo Toro'), 'hembra_id' => id('Prima Vaquillona')]);
$g_decidir = http('genetista', 'api/planes.php', ['accion' => 'decidir', 'id' => 'PLA-9999', 'version' => 1, 'decision' => 'aprobado']);
$p_decidir = http('propietario', 'api/planes.php', ['accion' => 'decidir', 'id' => 'PLA-9999', 'version' => 1, 'decision' => 'aprobado']);
revisar(12, 'El propietario no arma planes (403); el genetista no los aprueba (403); el propietario sí puede decidir (404 porque PLA-9999 no existe)',
    $p_crear['codigo'] === 403 && $g_decidir['codigo'] === 403 && $p_decidir['codigo'] === 404);

$v = http('veterinario', 'api/planes.php?accion=lista');
$f = http('finanzas', 'api/planes.php?accion=lista');
$c = http('comercial', 'api/planes.php?accion=lista');
revisar(13, 'Veterinario (N), finanzas (-) y comercial (P) no ven los planes (403)',
    $v['codigo'] === 403 && $f['codigo'] === 403 && $c['codigo'] === 403);

$huella_despues = file_exists($planes_real) ? md5_file($planes_real) : null;
revisar(14, 'No se guardó ningún plan real', $huella === $huella_despues);

foreach ($usuarios as $u) {
    http($u, 'api/logout.php');
    @unlink(sys_get_temp_dir() . "/sigec_cruzas_$u.txt");
}
terminar();
