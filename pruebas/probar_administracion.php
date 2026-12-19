<?php
// Pruebas de la P02 para gerencia, R14 y R15: usuarios (RF-03, RF-05, RF-06, RN-37, RN-39),
// recuperación de acceso (CU-22, RF-99, RN-38), registro de actividad (RF-07, RN-30),
// tablero (RF-82, RF-84) y documentos (RF-95, RN-34).
// Se corre con Apache encendido: C:\xampp\php\php.exe pruebas\probar_administracion.php
// Lo que cambia usuarios o documentos se prueba en pruebas/datos_prueba/ (también los scripts de
// herramientas/, con SIGEC_CARPETA_DATOS). Por Apache solo se lee o se prueban rechazos.

require __DIR__ . '/ayudantes.php';
$carpeta = carpeta_de_prueba('administracion');
require __DIR__ . '/../public_html/api/datos/coleccion.php';
require __DIR__ . '/../public_html/api/usuarios_reglas.php';
require __DIR__ . '/../public_html/api/markdown.php';
foreach (['usuarios', 'roles'] as $c) {
    copy(__DIR__ . "/../sigec_datos/colecciones/$c.json", $carpeta . "$c.json");
}
$usuarios = leer_coleccion('usuarios');
$roles = leer_coleccion('roles');
$hoy = '2026-11-13';
$por_nombre = fn($n) => array_values(array_filter(leer_coleccion('usuarios'), fn($u) => $u['usuario'] === $n))[0] ?? null;
$falla = fn($r, $t) => count($r['errores']) > 0 && strpos(implode(' | ', $r['errores']), $t) !== false;

// 1. Clave nueva (RF-03)
$genetista = $por_nombre('genetista');
revisar(1, 'Clave nueva: rechaza la actual equivocada, menos de 8 letras, las dos distintas y repetir la actual; acepta una buena',
    validar_clave_nueva($genetista, 'otra', 'ClaveNueva1', 'ClaveNueva1') === ['La clave actual no es correcta.']
    && count(validar_clave_nueva($genetista, 'CabanaDemo26', 'corta', 'corta')) === 1
    && count(validar_clave_nueva($genetista, 'CabanaDemo26', 'ClaveNueva1', 'ClaveNueva2')) === 1
    && count(validar_clave_nueva($genetista, 'CabanaDemo26', 'CabanaDemo26', 'CabanaDemo26')) === 1
    && validar_clave_nueva($genetista, 'CabanaDemo26', 'ClaveNueva1', 'ClaveNueva1') === []);

// 2. Alta de usuario (RF-05, RF-06, RNF-02, RN-39)
$nuevo = armar_usuario_nuevo(['usuario' => 'Tecnico.Nuevo', 'rol_id' => 'R07', 'vence' => '2026-12-13'], $usuarios, $roles, $hoy);
$lab = armar_usuario_nuevo(['usuario' => 'laboratorio2', 'rol_id' => 'R12'], $usuarios, $roles, $hoy);
revisar(2, 'Usuario nuevo R07 por 30 días: en minúscula, con clave provisoria con hash, debe cambiarla, sin doble factor; un R12 (N3-C) con doble factor',
    $nuevo['errores'] === [] && $nuevo['usuario']['usuario'] === 'tecnico.nuevo' && $nuevo['usuario']['vence'] === '2026-12-13'
    && $nuevo['usuario']['debe_cambiar_clave'] === true && $nuevo['usuario']['doble_factor'] === false
    && password_verify($nuevo['clave'], $nuevo['usuario']['clave_hash']) && $nuevo['usuario']['clave_hash'] !== $nuevo['clave']
    && $lab['usuario']['doble_factor'] === true);
revisar(3, 'Alta rechazada: usuario repetido, nombre con espacios, rol R99 y vencimiento pasado',
    $falla(armar_usuario_nuevo(['usuario' => 'genetista', 'rol_id' => 'R11'], $usuarios, $roles, $hoy), 'ya existe')
    && $falla(armar_usuario_nuevo(['usuario' => 'con espacio', 'rol_id' => 'R11'], $usuarios, $roles, $hoy), 'El usuario va')
    && $falla(armar_usuario_nuevo(['usuario' => 'x99', 'rol_id' => 'R99'], $usuarios, $roles, $hoy), 'rol que exista')
    && $falla(armar_usuario_nuevo(['usuario' => 'viejo', 'rol_id' => 'R11', 'vence' => '2026-01-01'], $usuarios, $roles, $hoy), 'vencimiento'));

// 3. RN-37: al R14 solo lo desbloquea el R01
$admin = $por_nombre('admin');
$admin_bloqueado = ['bloqueado' => true, 'intentos_fallidos' => 5] + $admin;
$gen_bloqueado = ['bloqueado' => true, 'intentos_fallidos' => 5] + $genetista;
$r01 = ['_id' => 'USR-0001', 'rol_id' => 'R01'];
$r02 = ['_id' => 'USR-0002', 'rol_id' => 'R02'];
$r14 = ['_id' => $admin['_id'], 'rol_id' => 'R14'];
$desbloqueado = aplicar_cambio_usuario($admin_bloqueado, 'desbloquear', [], $roles, $r01, $hoy);
revisar(4, 'RN-37: el propietario desbloquea al R14 (intentos a 0); el gerente y el mismo R14 no; al genetista lo desbloquea el R14 y no el R01',
    $desbloqueado['usuario']['bloqueado'] === false && $desbloqueado['usuario']['intentos_fallidos'] === 0
    && $falla(aplicar_cambio_usuario($admin_bloqueado, 'desbloquear', [], $roles, $r02, $hoy), 'RN-37')
    && $falla(aplicar_cambio_usuario($admin_bloqueado, 'desbloquear', [], $roles, $r14, $hoy), 'RN-37')
    && aplicar_cambio_usuario($gen_bloqueado, 'desbloquear', [], $roles, $r14, $hoy)['errores'] === []
    && count(aplicar_cambio_usuario($gen_bloqueado, 'desbloquear', [], $roles, $r01, $hoy)['errores']) === 1);

// 4. Otros cambios del R14
$restablecida = aplicar_cambio_usuario($genetista, 'restablecer_clave', [], $roles, $r14, $hoy);
revisar(5, 'El R14 cambia el rol, da de baja y restablece la clave (provisoria, a cambiar); no puede cambiar su propio rol; el R01 no edita',
    aplicar_cambio_usuario($genetista, 'rol', ['rol_id' => 'R12'], $roles, $r14, $hoy)['usuario']['doble_factor'] === true
    && aplicar_cambio_usuario($genetista, 'activo', ['activo' => false], $roles, $r14, $hoy)['usuario']['activo'] === false
    && $restablecida['usuario']['debe_cambiar_clave'] === true && password_verify($restablecida['clave'], $restablecida['usuario']['clave_hash'])
    && $falla(aplicar_cambio_usuario($admin, 'rol', ['rol_id' => 'R01'], $roles, $r14, $hoy), 'propio rol')
    && $falla(aplicar_cambio_usuario($genetista, 'rol', ['rol_id' => 'R12'], $roles, $r01, $hoy), 'Solo el administrador'));

// 5. La auditoría nunca guarda una clave (RNF-01)
guardar_cambio('usuarios', $restablecida['usuario'], $genetista['version'], $admin['_id']);
$auditoria = leer_coleccion('auditoria');
$ultimo = end($auditoria);
revisar(6, 'Al cambiar una clave, la auditoría guarda "(oculto)" en vez del hash',
    $ultimo['antes']['clave_hash'] === '(oculto)' && $ultimo['despues']['clave_hash'] === '(oculto)'
    && strpos(file_get_contents($carpeta . 'auditoria.json'), $restablecida['usuario']['clave_hash']) === false);

// 6. Script de recuperación (CU-22, RF-99, RN-38) en la carpeta de prueba
function script($nombre, $argumentos) {
    global $carpeta;
    putenv("SIGEC_CARPETA_DATOS=$carpeta");
    $comando = '"' . PHP_BINARY . '" "' . __DIR__ . "/../herramientas/$nombre\" $argumentos 2>&1";
    exec($comando, $salida, $codigo);
    putenv('SIGEC_CARPETA_DATOS');
    return [$codigo, implode("\n", $salida)];
}
$antes = md5_file($carpeta . 'usuarios.json');
[$c1, $s1] = script('recuperar_acceso.php', '--usuario=propietario --accion=recuperacion --pedido_por="Gerente" --hecho_por="Desarrollador"');
revisar(7, 'Recuperación sin autorizado_por: no hace nada y avisa qué falta (CP-67)',
    $c1 === 1 && strpos($s1, '--autorizado_por') !== false && md5_file($carpeta . 'usuarios.json') === $antes);
[$c2, $s2] = script('recuperar_acceso.php', '--usuario=genetista --accion=desbloqueo --pedido_por="G" --autorizado_por="P" --hecho_por="D"');
revisar(8, 'Recuperación sobre el genetista: no hace nada, solo R01 y R14 (CP-68)',
    $c2 === 1 && strpos($s2, 'RN-38') !== false && md5_file($carpeta . 'usuarios.json') === $antes);
[$c3, $s3] = script('recuperar_acceso.php', '--usuario=propietario --accion=recuperacion --pedido_por="Gerente general" --autorizado_por="Propietario" --hecho_por="Desarrollador"');
preg_match('/Clave provisoria: (\S+)/', $s3, $m);
$propietario = $por_nombre('propietario');
$auditoria = leer_coleccion('auditoria');
$ultimo = end($auditoria);
revisar(9, 'Recuperación del propietario: clave provisoria que debe cambiar, y la auditoría guarda via script con quién pidió, autorizó e hizo (CP-69)',
    $c3 === 0 && isset($m[1]) && password_verify($m[1], $propietario['clave_hash']) && $propietario['debe_cambiar_clave'] === true
    && $ultimo['via'] === 'script' && $ultimo['accion'] === 'recuperacion' && $ultimo['usuario_id'] === null
    && $ultimo['pedido_por'] === 'Gerente general' && $ultimo['autorizado_por'] === 'Propietario' && $ultimo['hecho_por'] === 'Desarrollador'
    && $ultimo['despues']['clave_hash'] === '(oculto)');

// 7. Publicar documentos (RN-34) en la carpeta de prueba
[$c4, $s4] = script('publicar_documentos.php', '');
[$c5, $s5] = script('publicar_documentos.php', '');
$docs = leer_coleccion('documentos');
$publicaciones = array_filter(leer_coleccion('auditoria'), fn($r) => $r['accion'] === 'publicacion');
revisar(10, 'El analista publica los documentos que tienen versión en el índice con version_documento; la segunda vez no cambia nada; '
          . 'cada publicación queda en la auditoría por script',
    $c4 === 0 && count($docs) >= 7 && $docs[0]['version_documento'] !== '' && $docs[0]['publicado_por_id'] === null
    && $docs[0]['version'] === 1 && strpos($s5, 'ya estaba publicado') !== false && count($publicaciones) === count($docs)
    && array_values($publicaciones)[0]['hecho_por'] === 'Gonzalo Navarro (analista)');

// 8. Markdown seguro (RNF-05)
$html = markdown_a_html("# T\n<script>alert(1)</script> [x](javascript:alert(1)) **b**");
revisar(11, 'Los documentos se muestran escapados: <script> como texto y sin enlaces javascript:',
    strpos($html, '<script>') === false && strpos($html, '&lt;script&gt;') !== false && strpos($html, 'href="javascript') === false
    && strpos($html, '<strong>b</strong>') !== false);

// --- Por Apache ---
const BASE = 'http://localhost/genetica_soft/public_html/';
function http($quien, $ruta, $json = null, $metodo = null) {
    $cookies = sys_get_temp_dir() . "/sigec_admin_$quien.txt";
    $c = curl_init(BASE . $ruta);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => $cookies, CURLOPT_COOKIEJAR => $cookies]);
    if ($json !== null) {
        curl_setopt_array($c, [CURLOPT_POSTFIELDS => json_encode($json), CURLOPT_HTTPHEADER => ['Content-Type: application/json']]);
    }
    if ($metodo !== null) {
        curl_setopt($c, CURLOPT_CUSTOMREQUEST, $metodo);
    }
    $texto = (string) curl_exec($c);
    $codigo = curl_getinfo($c, CURLINFO_HTTP_CODE);
    curl_close($c);
    return ['codigo' => $codigo, 'json' => json_decode($texto, true), 'texto' => $texto];
}
function entrar($usuario) {
    $cookies = sys_get_temp_dir() . "/sigec_admin_$usuario.txt";
    @unlink($cookies);
    $c = curl_init(BASE . 'api/login.php');
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $cookies, CURLOPT_COOKIEFILE => $cookies,
                           CURLOPT_POSTFIELDS => ['usuario' => $usuario, 'clave' => 'CabanaDemo26']]);
    curl_exec($c);
    curl_close($c);
}
$quienes = ['admin', 'propietario', 'gerente', 'genetista', 'finanzas', 'auditor'];
foreach ($quienes as $u) {
    entrar($u);
}
$real_usuarios = __DIR__ . '/../sigec_datos/colecciones/usuarios.json';
$real_animales = __DIR__ . '/../sigec_datos/colecciones/animales.json';
$huellas = [md5_file($real_usuarios), md5_file($real_animales)];
$id_admin = $admin['_id'];
$id_genetista = $genetista['_id'];

$a = http('admin', 'api/usuarios.php');
$p = http('propietario', 'api/usuarios.php');
$g = http('gerente', 'api/usuarios.php');
revisar(12, 'Usuarios por la API: el R14 ve todos sin ningún hash; el propietario solo la cuenta del R14; el gerente, sin acceso (403)',
    $a['codigo'] === 200 && count($a['json']['usuarios']) >= 15 && strpos($a['texto'], 'hash') === false
    && $p['codigo'] === 200 && array_unique(array_column($p['json']['usuarios'], 'rol_id')) === ['R14'] && $g['codigo'] === 403);

$admin_se_desbloquea = http('admin', 'api/usuarios.php', ['accion' => 'cambiar', 'id' => $id_admin, 'version' => $admin['version'], 'cambio' => 'desbloquear']);
$gerente_desbloquea = http('gerente', 'api/usuarios.php', ['accion' => 'cambiar', 'id' => $id_admin, 'version' => $admin['version'], 'cambio' => 'desbloquear']);
$p_crea = http('propietario', 'api/usuarios.php', ['accion' => 'crear', 'usuario' => 'x', 'rol_id' => 'R11']);
$p_otro = http('propietario', 'api/usuarios.php', ['accion' => 'cambiar', 'id' => $id_genetista, 'version' => 1, 'cambio' => 'desbloquear']);
revisar(13, 'RN-37 por la API: el R14 no se desbloquea a sí mismo y el gerente no desbloquea al R14 (403); el propietario no crea usuarios (403) ni toca otras cuentas (404)',
    $admin_se_desbloquea['codigo'] === 403 && $gerente_desbloquea['codigo'] === 403 && $p_crea['codigo'] === 403 && $p_otro['codigo'] === 404);

// La prueba no depende de lo que haya: el genetista abre la ficha de Capitán y eso deja una consulta (RNF-10)
http('genetista', 'api/ficha.php?id=ANI-0512');
$act_admin = http('admin', 'api/actividad.php?accion=consulta');
$act_p = http('propietario', 'api/actividad.php');
$act_g = http('genetista', 'api/actividad.php');
revisar(14, 'Registro de actividad: lo ven el R14 (filtrado por acción) y el R01, con fecha, quién e IP; el genetista no (403)',
    $act_admin['codigo'] === 200 && count($act_admin['json']['registros']) > 0
    && array_unique(array_column($act_admin['json']['registros'], 'accion')) === ['consulta']
    && isset($act_admin['json']['registros'][0]['ip']) && $act_p['codigo'] === 200 && $act_g['codigo'] === 403);

$tab_p = http('propietario', 'api/tablero.php');
$tab_g = http('gerente', 'api/tablero.php');
$tab_gen = http('genetista', 'api/tablero.php');
$rank_gen = http('genetista', 'api/tablero.php?accion=ranking&caracteristica=peso_destete');
$rank_f = http('finanzas', 'api/tablero.php?accion=ranking');
revisar(15, 'Tablero: propietario y gerente lo ven (stock por especie, raza, categoría y origen); el genetista no, pero sí el ranking por DEP, '
          . 'ordenado de mayor a menor; finanzas no ve el ranking',
    $tab_p['codigo'] === 200 && $tab_p['json']['indicadores']['stock_total'] >= 28 && isset($tab_p['json']['indicadores']['por_origen']['clon'])
    && $tab_g['codigo'] === 200 && $tab_gen['codigo'] === 403 && $rank_gen['codigo'] === 200
    && $rank_gen['json']['ranking'][0]['valor'] >= end($rank_gen['json']['ranking'])['valor'] && $rank_f['codigo'] === 403);

$lista = http('auditor', 'api/documentos.php');
$ders = http('auditor', 'api/documentos.php?numero=1');
$doc_admin = http('admin', 'api/documentos.php');
$doc_post = http('auditor', 'api/documentos.php', ['numero' => 1, 'version_documento' => '9.9']);
revisar(16, 'Documentos: el administrador general ve la lista y lee el DERS dentro del sistema; el R14 no (403); modificarlos se rechaza (RN-34)',
    $lista['codigo'] === 200 && count($lista['json']['documentos']) >= 7 && $ders['codigo'] === 200
    && strpos($ders['json']['documento']['html'], 'DERS') !== false && $doc_admin['codigo'] === 403 && $doc_post['codigo'] === 405);

$au_animal = http('auditor', 'api/ficha.php', ['accion' => 'registro', 'id' => 'ANI-0512', 'version' => 1, 'asociacion' => 'X', 'numero' => '1', 'estado' => 'x']);
$au_alta = http('auditor', 'api/animales.php', ['nombre' => 'x']);
$au_inicio = http('auditor', 'inicio.php');
revisar(17, 'Administrador general: no modifica animales (403 en la ficha y en el alta) y su inicio muestra la carpeta de documentos (CP-52)',
    $au_animal['codigo'] === 403 && $au_alta['codigo'] === 403 && strpos($au_inicio['texto'], 'documentos.php') !== false);

$sin = http('nadie', 'api/clave.php', ['actual' => 'a', 'nueva' => 'b', 'repetida' => 'b']);
$corta = http('genetista', 'api/clave.php', ['actual' => 'CabanaDemo26', 'nueva' => 'corta', 'repetida' => 'corta']);
revisar(18, 'Cambiar clave: sin sesión, 401; con una clave nueva corta, 422 sin cambiar nada', $sin['codigo'] === 401 && $corta['codigo'] === 422);

revisar(19, 'No cambió ningún usuario ni animal real', [md5_file($real_usuarios), md5_file($real_animales)] === $huellas);

foreach ($quienes as $u) {
    http($u, 'api/logout.php');
    @unlink(sys_get_temp_dir() . "/sigec_admin_$u.txt");
}
terminar();
