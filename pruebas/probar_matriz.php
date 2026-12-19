<?php
// Pruebas automáticas de la matriz de permisos 3.4 del DERS con LOS 15 ROLES (D-13).
// Se corre desde la terminal, con Apache encendido: C:\xampp\php\php.exe pruebas\probar_matriz.php
// La matriz está copiada acá del DERS (no se lee del código), y se compara con lo que responde el servidor,
// con lo que muestra el panel de inicio y con la barra lateral. Solo lee: no cambia datos.

require __DIR__ . '/ayudantes.php';
const BASE = 'http://localhost/genetica_soft/public_html/';

// DERS 3.4: animales, genealogía, reproducción, clonación, banco genético, sanidad, campo, comercial, finanzas,
// informes, usuarios, RRHH ("-" = sin acceso)
const MODULOS = ['animales', 'genealogia', 'reproduccion', 'clonacion', 'banco_genetico', 'sanidad', 'campo',
                 'comercial', 'finanzas', 'informes', 'usuarios', 'rrhh'];
const MATRIZ = [
    'R01' => ['propietario',  'A A A A L L L A A L L A'],
    'R02' => ['gerente',      'A A A A L L L A A L - T'],
    'R03' => ['finanzas',     '- - - - - - - L T L - L'],
    'R04' => ['comercial',    'C P - C C P - T L L - L'],
    'R05' => ['compras',      '- - - - L L - E E L - L'],
    'R06' => ['veterinario',  'E N E E L T L - - L - L'],
    'R07' => ['reproduccion', 'L L E E E L L - - L - L'],
    'R08' => ['laboratorio',  'L L - E E - - - - L - L'],
    'R09' => ['capataz',      'T N E N - L T - - L - E'],
    'R10' => ['operario',     'E - - - - - E - - - - L'],
    'R11' => ['genetista',    'E T T L T L L - - L - L'],
    'R12' => ['biotecnologo', 'L E L T T L - - - L - L'],
    'R13' => ['agronomo',     'L - - - - - T - - L - L'],
    'R14' => ['admin',        'L L L - L L L L - L T -'],
    'R15' => ['auditor',      'L L L L L L L L L L L L'],
];
function letras($rol_id) {
    return array_combine(MODULOS, explode(' ', MATRIZ[$rol_id][1]));
}

// De qué módulo de la matriz es cada registro (Diccionario de Datos y DERS 4)
const REGISTROS = [
    'pesadas' => ['animales'], 'sanidad' => ['sanidad'], 'movimientos' => ['campo'], 'alimentacion' => ['campo'],
    'servicios' => ['reproduccion'], 'instalaciones' => ['banco_genetico', 'campo'], 'lecturas' => ['banco_genetico', 'campo'],
    'tanques' => ['banco_genetico'], 'items' => ['banco_genetico'], 'controles' => ['banco_genetico'], 'recargas' => ['banco_genetico'],
    'proyectos' => ['clonacion'], 'finanzas' => ['finanzas'], 'proveedores' => ['comercial'], 'clientes' => ['comercial'],
    'ventas' => ['comercial'], 'personal' => ['rrhh'], 'asistencia' => ['rrhh'], 'tareas' => ['campo', 'rrhh'],
];
// En RRHH, "L" es "solo su propio legajo" (DERS 3.4): la asistencia y las tareas de todos las ven T, E o A (y el R15)
const PLENAS_ESPECIALES = ['asistencia' => ['rrhh' => ['T', 'E', 'A']],
                           'tareas' => ['campo' => ['T', 'E', 'L', 'A'], 'rrhh' => ['T', 'E', 'A']]];
const PANTALLA = ['pesadas' => 'P08', 'sanidad' => 'P08', 'movimientos' => 'P08', 'alimentacion' => 'P08', 'servicios' => 'P08',
    'instalaciones' => 'P07', 'lecturas' => 'P07', 'tanques' => 'P07', 'items' => 'P07', 'controles' => 'P07', 'recargas' => 'P07',
    'proyectos' => 'P06', 'finanzas' => 'P09', 'proveedores' => 'P09', 'clientes' => 'P11', 'ventas' => 'P11', 'personal' => 'P10', 'asistencia' => 'P10', 'tareas' => 'P10'];
// Excepción escrita en la matriz: compras y stock (R05) tiene "E (solo proveedores)" en Comercial
const SOLO_PROVEEDORES = ['R05'];

function pedir($u, $ruta) {
    $c = curl_init(BASE . $ruta);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => sys_get_temp_dir() . "/sigec_mat_$u.txt"]);
    $texto = (string) curl_exec($c);
    $codigo = curl_getinfo($c, CURLINFO_HTTP_CODE);
    curl_close($c);
    return [$codigo, $texto];
}
function entrar($u) {
    $k = sys_get_temp_dir() . "/sigec_mat_$u.txt";
    @unlink($k);
    $c = curl_init(BASE . 'api/login.php');
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $k, CURLOPT_COOKIEFILE => $k,
                           CURLOPT_POSTFIELDS => ['usuario' => $u, 'clave' => 'CabanaDemo26']]);
    $r = json_decode((string) curl_exec($c), true);
    curl_close($c);
    return $r['ok'] ?? false;
}

$sin_acceso_abierto = [];   // la matriz dice "—" y el servidor deja leer
$con_acceso_cerrado = [];   // la matriz dice T, E, L o A y el servidor no deja
$inicio_mal = [];
$lateral_mal = [];
$entraron = 0;
$vacios_auditor = [];
foreach (MATRIZ as $rol_id => [$usuario]) {
    if (!entrar($usuario)) {
        continue;
    }
    $entraron++;
    $l = letras($rol_id);
    $legibles = [];
    foreach (REGISTROS as $registro => $modulos) {
        [$codigo] = pedir($usuario, "api/registros.php?r=$registro");
        $letras_registro = array_map(fn($m) => $l[$m], $modulos);
        $todo_guion = count(array_filter($letras_registro, fn($x) => $x !== '-')) === 0;
        $alguna_plena = count(array_filter($letras_registro, fn($x) => in_array($x, ['T', 'E', 'L', 'A'], true))) > 0;
        if (isset(PLENAS_ESPECIALES[$registro])) {
            $alguna_plena = $rol_id === 'R15';
            foreach (PLENAS_ESPECIALES[$registro] as $modulo => $validas) {
                $alguna_plena = $alguna_plena || in_array($l[$modulo], $validas, true);
            }
        }
        if ($registro === 'clientes' || $registro === 'ventas') {
            if (in_array($rol_id, SOLO_PROVEEDORES, true)) {
                $todo_guion = true;   // "solo proveedores": ni clientes ni ventas
                $alguna_plena = false;
            }
        }
        if ($codigo === 200) {
            $legibles[PANTALLA[$registro]] = true;
        }
        if ($rol_id === 'R15') {
            [, $texto_registro] = pedir($usuario, "api/registros.php?r=$registro");
            if (count(json_decode($texto_registro, true)['filas'] ?? []) === 0) {
                $vacios_auditor[] = $registro;
            }
        }
        if ($todo_guion && $codigo === 200) {
            $sin_acceso_abierto[] = "$rol_id $registro";
        }
        if ($alguna_plena && $codigo !== 200) {
            $con_acceso_cerrado[] = "$rol_id $registro ($codigo)";
        }
    }
    // El inicio muestra el centro de un módulo solo si el servidor deja leer algo de él, y siempre que deja
    [, $inicio] = pedir($usuario, 'inicio.php');
    preg_match_all('#href="centro\.php\?p=(P\d\d)"#', $inicio, $m);
    $mostrados = array_unique($m[1]);
    sort($mostrados);
    $esperados = array_keys($legibles);
    sort($esperados);
    if ($mostrados !== $esperados) {
        $inicio_mal[] = "$rol_id muestra [" . implode(',', $mostrados) . '] y lee [' . implode(',', $esperados) . ']';
    }
    // La barra lateral: cada módulo solo si la matriz le da algo distinto de "—" en alguna de sus columnas
    $lateral = ['Genética' => ['animales', 'genealogia', 'clonacion'], 'Producción animal' => ['reproduccion', 'sanidad', 'campo'],
                'Equipamiento' => ['banco_genetico'], 'Comercial' => ['comercial'], 'Administración y RRHH' => ['finanzas', 'rrhh', 'usuarios'],
                'Datos' => ['informes']];
    preg_match_all('#class="lateral-item[^"]*"[^>]*>.*?<span>([^<]+)</span>#s', $inicio, $n);
    foreach ($n[1] as $nombre) {
        $nombre = html_entity_decode($nombre);
        if (isset($lateral[$nombre]) && count(array_filter($lateral[$nombre], fn($c) => $l[$c] !== '-')) === 0) {
            $lateral_mal[] = "$rol_id ve $nombre";
        }
    }
    pedir($usuario, 'api/logout.php');
    @unlink(sys_get_temp_dir() . "/sigec_mat_$usuario.txt");
}

revisar(1, "Entraron los usuarios de los 15 roles ($entraron)", $entraron === 15);
revisar(2, 'D-13: ningún rol lee un registro donde la matriz 3.4 le da "—" (19 registros × 15 roles)'
    . (count($sin_acceso_abierto) ? ': ' . implode(', ', $sin_acceso_abierto) : ''), count($sin_acceso_abierto) === 0);
revisar(3, 'Todo rol con T, E, L o A en la matriz puede leer ese registro'
    . (count($con_acceso_cerrado) ? ': ' . implode(', ', $con_acceso_cerrado) : ''), count($con_acceso_cerrado) === 0);
revisar(4, 'El panel de inicio muestra cada centro (P06 a P11) solo si el servidor deja leer algo de él, y siempre que deja'
    . (count($inicio_mal) ? ': ' . implode(' | ', $inicio_mal) : ''), count($inicio_mal) === 0);
revisar(5, 'La barra lateral no muestra módulos donde la matriz da "—" en todas sus columnas'
    . (count($lateral_mal) ? ': ' . implode(', ', $lateral_mal) : ''), count($lateral_mal) === 0);
revisar(6, 'M-10: con los datos de ejemplo, el administrador general (R15) no ve ningún registro vacío'
    . (count($vacios_auditor) ? ': ' . implode(', ', $vacios_auditor) : ''), count($vacios_auditor) === 0);

terminar();
