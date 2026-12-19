<?php
// Corre todas las pruebas automáticas de pruebas/ (criterio de aprobación 5).
// Se corre desde la terminal, con Apache encendido: C:\xampp\php\php.exe pruebas\correr_todas.php

$pruebas = glob(__DIR__ . '/probar_*.php');
$fallaron = [];

foreach ($pruebas as $prueba) {
    echo "\n=== " . basename($prueba) . " ===\n";
    passthru('"' . PHP_BINARY . '" "' . $prueba . '"', $codigo);
    if ($codigo !== 0) {
        $fallaron[] = basename($prueba);
    }
}

echo "\n==============================\n";
echo count($fallaron) === 0
    ? 'Las ' . count($pruebas) . " pruebas automáticas pasaron.\n"
    : 'Fallaron: ' . implode(', ', $fallaron) . "\n";
exit(count($fallaron) === 0 ? 0 : 1);
