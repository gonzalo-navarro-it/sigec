<?php
// Ayudantes que comparten las pruebas automáticas de pruebas/.

date_default_timezone_set('America/Argentina/Buenos_Aires');

// Crea una carpeta nueva para esta corrida en pruebas/datos_prueba/<nombre>-<fecha-hora>/
// y la deja como carpeta de datos. Así ninguna prueba toca sigec_datos/.
function carpeta_de_prueba($nombre) {
    $carpeta = __DIR__ . '/datos_prueba/' . $nombre . '-' . date('Ymd-His') . '-' . getmypid() . '/';
    mkdir($carpeta, 0777, true);
    if (strpos(str_replace('\\', '/', $carpeta), '/sigec_datos/') !== false) {
        exit("Las pruebas no pueden usar sigec_datos/.\n");
    }
    define('SIGEC_CARPETA_DATOS', $carpeta);
    return $carpeta;
}

$GLOBALS['fallas'] = 0;

// Muestra PASÓ o FALLÓ y cuenta las fallas
function revisar($numero, $descripcion, $paso) {
    echo ($paso ? 'PASÓ ' : 'FALLÓ'), " $numero. $descripcion\n";
    if (!$paso) {
        $GLOBALS['fallas']++;
    }
}

// Cierre común: resumen y código de salida (0 = todo bien)
function terminar() {
    $fallas = $GLOBALS['fallas'];
    echo $fallas === 0 ? "\nTodas las pruebas pasaron.\n" : "\nFallaron $fallas pruebas.\n";
    exit($fallas === 0 ? 0 : 1);
}
