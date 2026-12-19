<?php
// Revisión final (criterio de aprobación 3 y 5): recorre TODAS las páginas y APIs con los 15 usuarios.
//  - Ninguna respuesta muestra un error de PHP (como el D-06) ni deja líneas nuevas en el log de Apache.
//  - Cada registro deja leer y cargar exactamente a quien dice su configuración.
//  - Cada acción de escritura la puede hacer SOLO el rol que nombra su RF en el DERS (RN-01),
//    probándolo por la dirección de la API con datos vacíos: el permitido recibe un error de datos
//    (400, 404, 409 o 422) y nunca guarda nada; el resto recibe 403.
// Se corre con Apache encendido: C:\xampp\php\php.exe pruebas\probar_revision.php

require __DIR__ . '/ayudantes.php';
carpeta_de_prueba('revision');
require __DIR__ . '/../public_html/api/registros_reglas.php';

const BASE = 'http://localhost/genetica_soft/public_html/';
$colecciones = __DIR__ . '/../sigec_datos/colecciones/';
$roles = json_decode(file_get_contents($colecciones . 'roles.json'), true);
$usuarios = json_decode(file_get_contents($colecciones . 'usuarios.json'), true);
$usuario_de_rol = array_column($usuarios, 'usuario', 'rol_id');
$rol_de = array_column($roles, null, '_id');

function http($quien, $ruta, $json = null) {
    $cookies = sys_get_temp_dir() . "/sigec_rev_$quien.txt";
    $c = curl_init(BASE . $ruta);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => $cookies, CURLOPT_COOKIEJAR => $cookies]);
    if ($json !== null) {
        curl_setopt_array($c, [CURLOPT_POSTFIELDS => json_encode($json), CURLOPT_HTTPHEADER => ['Content-Type: application/json']]);
    }
    $texto = (string) curl_exec($c);
    $codigo = curl_getinfo($c, CURLINFO_HTTP_CODE);
    curl_close($c);
    return ['codigo' => $codigo, 'texto' => $texto];
}
function entrar($u) {
    $cookies = sys_get_temp_dir() . "/sigec_rev_$u.txt";
    @unlink($cookies);
    $c = curl_init(BASE . 'api/login.php');
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $cookies, CURLOPT_COOKIEFILE => $cookies,
                           CURLOPT_POSTFIELDS => ['usuario' => $u, 'clave' => 'CabanaDemo26']]);
    $ok = json_decode((string) curl_exec($c), true)['ok'] ?? false;
    curl_close($c);
    return $ok;
}
const ERROR_PHP = '/(Fatal error|Parse error|Warning:|Notice:|Deprecated:|Uncaught)/';

$log = 'C:/xampp/apache/logs/error.log';
$largo_log = is_file($log) ? filesize($log) : 0;
$huellas = array_map('md5_file', glob($colecciones . '{animales,usuarios,clientes,planes_cruzamiento,ventas,finanzas}.json', GLOB_BRACE));

$registros = array_keys(configuracion_registros());
$paginas = array_merge(['index.html', 'catalogo.html', 'catalogo.html?id=ANI-0512', 'mi_consulta.html', 'inicio.php', 'alertas.php', 'alta_animal.php',
    'ficha_animal.php?id=ANI-0512', 'ficha_animal.php?buscar=512', 'arbol.php?id=ANI-0512', 'planes.php', 'consultas.php', 'usuarios.php',
    'actividad.php', 'tablero.php', 'documentos.php', 'cambiar_clave.php', 'exportar.php'],
    array_map(fn($r) => "registros.php?r=$r", $registros), array_map(fn($p) => "centro.php?p=$p", ['P06', 'P07', 'P08', 'P09', 'P10', 'P11']));
$apis = array_merge(['api/catalogos.php', 'api/animales.php?accion=buscar&texto=512', 'api/ficha.php?id=ANI-0512', 'api/arbol.php?id=ANI-0512',
    'api/planes.php?accion=lista', 'api/planes.php?accion=candidatos', 'api/consultas.php', 'api/usuarios.php', 'api/actividad.php',
    'api/tablero.php', 'api/tablero.php?accion=ranking', 'api/documentos.php', 'api/documentos.php?numero=1',
    'api/acciones.php?a=historial&animal_id=ANI-0512', 'api/acciones.php?a=vencimientos', 'api/acciones.php?a=cuentas',
    'api/exportar.php?c=animales', 'api/catalogo.php?accion=lista'], array_map(fn($r) => "api/registros.php?r=$r", $registros));

// Quién puede hacer cada escritura, según el RF que la define en el DERS (no según el código)
$escrituras = [
    'alta de animal (RF-08)'          => ['api/animales.php', [], ['R09', 'R11']],
    'cargar ADN, DEP o registro (RF-23 a RF-25)' => ['api/ficha.php', ['accion' => 'registro', 'id' => 'ANI-0000', 'version' => 1], ['R11']],
    'armar plan de cruza (RF-27)'     => ['api/planes.php', ['accion' => 'crear'], ['R11']],
    'aprobar plan de cruza (RF-28)'   => ['api/planes.php', ['accion' => 'decidir', 'id' => 'PLA-0000', 'version' => 1], ['R01', 'R02']],
    'crear usuario (RF-05)'           => ['api/usuarios.php', ['accion' => 'crear'], ['R14']],
    'responder consulta (RF-72)'      => ['api/consultas.php', ['cliente_id' => 'CLI-0000', 'indice' => 0], ['R04']],
    'baja de animal (RF-14)'          => ['api/acciones.php', ['a' => 'baja', 'id' => 'ANI-0000'], ['R09']],
    'identificar (RF-13)'             => ['api/acciones.php', ['a' => 'identificar', 'id' => 'ANI-0000'], ['R09']],
    'diagnóstico de preñez (RF-31)'   => ['api/acciones.php', ['a' => 'prenez', 'id' => 'SER-0000'], ['R06']],
    'parto (RF-32)'                   => ['api/acciones.php', ['a' => 'parto', 'id' => 'SER-0000'], ['R06', 'R09']],
    'aprobar proyecto de clonación (RF-36)' => ['api/acciones.php', ['a' => 'decidir_proyecto', 'id' => 'PRY-0000'], ['R01', 'R02']],
    'etapa de clonación (RF-37 a RF-43)' => ['api/acciones.php', ['a' => 'etapa', 'id' => 'PRY-0000'], ['R06', 'R07', 'R08', 'R12']],
    'nacimiento del clon (RF-44)'     => ['api/acciones.php', ['a' => 'nacimiento_clon', 'id' => 'PRY-0000'], ['R06', 'R09']],
    'venta (RF-75)'                   => ['api/acciones.php', ['a' => 'venta'], ['R04']],
    'pago (RF-80)'                    => ['api/acciones.php', ['a' => 'pago', 'id' => 'VEN-0000'], ['R03']],
];

$errores_php = [];
$codigos_raros = [];
$registros_mal = [];
$escrituras_mal = [];
$entraron = 0;
$bloqueados_ok = true;
$bloqueado = array_column($usuarios, 'bloqueado', 'usuario');
foreach ($roles as $rol) {
    $u = $usuario_de_rol[$rol['_id']];
    if ($bloqueado[$u]) {
        // Una cuenta bloqueada (por ejemplo, la de reproduccion desde el CP-03) no tiene que poder entrar
        $bloqueados_ok = $bloqueados_ok && !entrar($u);
        continue;
    }
    $entraron += entrar($u) ? 1 : 0;
    foreach (array_merge($paginas, $apis) as $ruta) {
        $r = http($u, $ruta);
        if (preg_match(ERROR_PHP, $r['texto'])) {
            $errores_php[] = "$u $ruta";
        }
        if (!in_array($r['codigo'], [200, 302, 403, 404], true)) {
            $codigos_raros[] = "$u $ruta ({$r['codigo']})";
        }
    }
    foreach (configuracion_registros() as $clave => $config) {
        $lee = http($u, "api/registros.php?r=$clave")['codigo'];
        $carga = http($u, 'api/registros.php', ['r' => $clave])['codigo'];
        $esperado_lee = $config['leer']($rol) ? 200 : 403;
        $esperado_carga = $config['escribir']($rol) ? 422 : 403;
        if ($lee !== $esperado_lee || $carga !== $esperado_carga) {
            $registros_mal[] = "{$rol['_id']} $clave: lee $lee (esperado $esperado_lee), carga $carga (esperado $esperado_carga)";
        }
    }
    foreach ($escrituras as $nombre => [$ruta, $datos, $permitidos]) {
        $r = http($u, $ruta, $datos ?: new stdClass());
        $permitido = in_array($rol['_id'], $permitidos, true);
        if (($permitido && $r['codigo'] === 403) || (!$permitido && $r['codigo'] !== 403) || preg_match(ERROR_PHP, $r['texto'])) {
            $escrituras_mal[] = "{$rol['_id']} $nombre: {$r['codigo']} (" . ($permitido ? 'debería poder' : 'no debería poder') . ')';
        }
    }
}

$cuantos_bloqueados = count(array_filter($bloqueado));
revisar(1, "Entraron los " . (15 - $cuantos_bloqueados) . " usuarios no bloqueados ($entraron); los bloqueados (" . implode(', ', array_keys(array_filter($bloqueado))) . ") no pueden entrar",
    $entraron === 15 - $cuantos_bloqueados && $bloqueados_ok);
revisar(2, 'Ninguna de las ' . count($paginas) . ' páginas ni de las ' . count($apis) . ' APIs muestra un error de PHP con ningún rol'
    . (count($errores_php) ? ': ' . implode(', ', array_slice($errores_php, 0, 5)) : ''), count($errores_php) === 0);
revisar(3, 'Todas responden 200, 302, 403 o 404 (nunca 500)' . (count($codigos_raros) ? ': ' . implode(', ', array_slice($codigos_raros, 0, 5)) : ''),
    count($codigos_raros) === 0);
revisar(4, 'Los 17 registros dejan leer y cargar exactamente a quien dice su configuración, con cada rol que puede entrar'
    . (count($registros_mal) ? ': ' . implode(' | ', array_slice($registros_mal, 0, 5)) : ''), count($registros_mal) === 0);
revisar(5, 'Las ' . count($escrituras) . ' escrituras por la API las hace solo el rol que nombra su RF; el resto recibe 403 (RN-01)'
    . (count($escrituras_mal) ? ': ' . implode(' | ', array_slice($escrituras_mal, 0, 6)) : ''), count($escrituras_mal) === 0);

$nuevas = is_file($log) ? substr((string) file_get_contents($log), $largo_log) : '';
$lineas_php = preg_grep('/PHP (Fatal|Parse|Warning|Notice|Deprecated)/', explode("\n", $nuevas));
revisar(6, 'El log de Apache no tiene errores de PHP nuevos' . (count($lineas_php) ? ': ' . substr(reset($lineas_php), 0, 160) : ''), count($lineas_php) === 0);

revisar(7, 'Ninguna escritura rechazada o de prueba cambió los datos reales',
    array_map('md5_file', glob($colecciones . '{animales,usuarios,clientes,planes_cruzamiento,ventas,finanzas}.json', GLOB_BRACE)) === $huellas);

// CP-53: la dirección del sitio sola arranca en index.html (RNF-30)
$raiz = http('nadie', '');
revisar(8, 'La dirección del sitio sin nada más muestra el inicio de sesión (CP-53)',
    $raiz['codigo'] === 200 && strpos($raiz['texto'], 'form-login') !== false);

// CP-57: los datos, las herramientas, las pruebas y los documentos no se abren desde el navegador (RNF-09)
$bloqueados = array_map(fn($ruta) => (function () use ($ruta) {
    $c = curl_init('http://localhost/genetica_soft/' . $ruta);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_NOBODY => true]);
    curl_exec($c);
    $codigo = curl_getinfo($c, CURLINFO_HTTP_CODE);
    curl_close($c);
    return $codigo;
})(), ['sigec_datos/colecciones/animales.json', 'sigec_datos/colecciones/usuarios.json', 'herramientas/crear_usuarios.php',
       'pruebas/probar_revision.php', 'docs/1-DERS.md', 'public_html/parciales/barra.php']);
revisar(9, 'Los .json, las herramientas, las pruebas, los documentos y los pedazos de página responden 403 desde el navegador (CP-57, RNF-09)',
    array_unique($bloqueados) === [403]);

foreach (array_merge(array_values($usuario_de_rol), ['nadie']) as $u) {
    http($u, 'api/logout.php');
    @unlink(sys_get_temp_dir() . "/sigec_rev_$u.txt");
}
terminar();
