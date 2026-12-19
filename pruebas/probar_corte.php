<?php
// CP-21 · RNF-29: si el proceso se corta en medio de un guardado, el archivo queda como estaba,
// nunca a medias. Se corre desde la terminal: C:\xampp\php\php.exe pruebas\probar_corte.php
// Trabaja en pruebas/datos_prueba/: no toca sigec_datos/.

require __DIR__ . '/ayudantes.php';

// Modo "escritor": guarda una colección enorme (tarda) hasta que lo cortan
if (($argv[1] ?? '') === 'escritor') {
    define('SIGEC_CARPETA_DATOS', $argv[2]);
    require __DIR__ . '/../public_html/api/datos/coleccion.php';
    $enorme = [];
    for ($i = 1; $i <= 300000; $i++) {
        $enorme[] = ['_id' => sprintf('ANI-%06d', $i), 'nombre' => str_repeat('x', 40), 'activo' => true, 'version' => 1];
    }
    con_bloqueo('animales', fn() => escribir_coleccion('animales', $enorme));
    exit;
}

$carpeta = carpeta_de_prueba('corte');
require __DIR__ . '/../public_html/api/datos/coleccion.php';

// Estado de partida: 2 animales
guardar_nuevo('animales', 'ANI', ['nombre' => 'Uno'], 'USR-0011');
guardar_nuevo('animales', 'ANI', ['nombre' => 'Dos'], 'USR-0011');
$original = file_get_contents($carpeta . 'animales.json');

// 1. Se corta a la fuerza un guardado grande mientras escribe
$proceso = proc_open([PHP_BINARY, __FILE__, 'escritor', $carpeta], [], $tuberias);
// Espero a que aparezca el temporal (está escribiendo) y lo corto en ese momento
$en_plena_escritura = false;
for ($i = 0; $i < 2000 && !$en_plena_escritura; $i++) {
    clearstatcache();
    $en_plena_escritura = file_exists($carpeta . 'animales.json.tmp');
    usleep(5000);
}
proc_terminate($proceso, 9);
proc_close($proceso);
$despues = json_decode(file_get_contents($carpeta . 'animales.json'), true);
revisar(1, 'Cortar a la fuerza un guardado grande EN PLENA ESCRITURA: animales.json sigue siendo un JSON entero '
          . '(quedó con ' . (is_array($despues) ? count($despues) : 0) . ' animales: el viejo o el nuevo completo, nunca a medias)',
    $en_plena_escritura && is_array($despues) && (count($despues) === 2 || count($despues) === 300000));

// 2. Caída justo después de escribir el temporal y antes de reemplazar el original
file_put_contents($carpeta . 'animales.json', $original);
file_put_contents($carpeta . 'animales.json.tmp', '[{"_id": "ANI-0003", "nombre": "a med');   // temporal cortado
revisar(2, 'Si quedó un temporal cortado, el original no se tocó: sigue con sus 2 animales',
    count(leer_coleccion('animales')) === 2 && file_get_contents($carpeta . 'animales.json') === $original);

// 3. El sistema sigue andando: el próximo guardado pisa el temporal viejo y sale bien
$r = guardar_nuevo('animales', 'ANI', ['nombre' => 'Tres'], 'USR-0011');
revisar(3, 'Después del corte, el próximo guardado funciona (ANI-0003) y el archivo queda entero',
    $r['ok'] && $r['documento']['_id'] === 'ANI-0003' && count(leer_coleccion('animales')) === 3);

terminar();
