<?php
// Recrea TODOS los datos de ejemplo para la ronda completa de pruebas (Estrategia §7, 16/11/2026).
// No borra nada: mueve los archivos actuales de sigec_datos/colecciones/ a
// sigec_datos/respaldos/<fecha-hora>/ (la carpeta de respaldos de la Arquitectura §4) y después
// corre los scripts de herramientas/ en este orden:
//   1. crear_roles.php                     15 roles (nombre, área, nivel, pantalla de inicio)
//   2. cargar_permisos.php                 la matriz 3.4 en cada rol
//   3. crear_usuarios.php                  15 usuarios de prueba, clave CabanaDemo26, ninguno bloqueado
//   4. crear_catalogos.php                 especies (con razas, colores y categorías) y el establecimiento
//   5. crear_animales_ejemplo.php          Capitán 512, sus padres y sus 4 abuelos (7)
//   6. crear_animales_consanguinidad.php   las familias de 0 %, 6,25 %, 12,5 % y el clon (17)
//   7. crear_animales_catalogo.php         4 reproductores en venta (4)
//   8. publicar_documentos.php             la carpeta de documentos del R15 (y su auditoría)
//   9. crear_datos_modulos.php             datos de ejemplo en todas las colecciones de los módulos (M-10):
//                                          proveedores, clientes y consultas, instalaciones, tanques con pajuelas,
//                                          pesadas, sanidad, traslados, alimentación, servicios con preñez y parto,
//                                          planes, un proyecto de clonación, una venta, finanzas, legajos, asistencia y tareas
// La auditoría arranca de cero con las publicaciones del paso 8 y las cargas del paso 9.
//
// Uso: C:\xampp\php\php.exe herramientas\recrear_datos_de_prueba.php --confirmar

require __DIR__ . '/../public_html/api/datos/coleccion.php';

if (!in_array('--confirmar', $argv, true)) {
    exit("No se hizo nada. Este script reemplaza los datos de sigec_datos/colecciones/ (los actuales van a respaldos/).\n"
       . "Si estás seguro, corrélo con --confirmar.\n");
}

$colecciones = rtrim(SIGEC_CARPETA_DATOS, '/\\') . '/';
$respaldo = dirname($colecciones) . '/respaldos/' . date('Ymd-His') . '/';
mkdir($respaldo, 0777, true);
$movidos = 0;
foreach (glob($colecciones . '*.{json,lock,tmp}', GLOB_BRACE) as $archivo) {
    rename($archivo, $respaldo . basename($archivo));
    $movidos++;
}
echo "Respaldo: se movieron $movidos archivos a $respaldo\n\n";

putenv('SIGEC_CARPETA_DATOS=' . $colecciones);   // los scripts usan la misma carpeta
$pasos = ['crear_roles.php', 'cargar_permisos.php', 'crear_usuarios.php', 'crear_catalogos.php', 'crear_animales_ejemplo.php',
          'crear_animales_consanguinidad.php', 'crear_animales_catalogo.php', 'publicar_documentos.php', 'crear_datos_modulos.php'];
foreach ($pasos as $n => $script) {
    echo ($n + 1) . ". $script\n";
    exec('"' . PHP_BINARY . '" "' . __DIR__ . "/$script\" 2>&1", $salida, $codigo);
    echo '   ' . implode("\n   ", $salida) . "\n";
    if ($codigo !== 0 || preg_grep('/no cumple las reglas|Fatal|Warning/', $salida)) {
        exit("\nSe frenó en $script. Los datos anteriores siguen en $respaldo\n");
    }
    $salida = [];
}

$cuenta = fn($c) => count(leer_coleccion($c));
echo "\nListo. roles: {$cuenta('roles')} · usuarios: {$cuenta('usuarios')} · especies: {$cuenta('especies')} · "
   . "establecimientos: {$cuenta('establecimientos')} · animales: {$cuenta('animales')} · documentos: {$cuenta('documentos')} · "
   . "auditoría: {$cuenta('auditoria')}\n";
