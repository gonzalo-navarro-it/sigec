<?php
// P04 · Ficha ADN y DEP (CU-04, RF-16, RF-23 a RF-25). También sirve de buscador (RF-17).
//   ficha_animal.php?id=ANI-0512    abre la ficha
//   ficha_animal.php?buscar=512     busca y lista los animales que coinciden
require_once __DIR__ . '/api/permisos.php';
$quien = exigir_pagina('animales', ['T', 'E', 'L', 'A', 'C']);

function e($texto) {
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');   // RNF-05
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIGEC · Ficha ADN y DEP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&family=Merriweather:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/sigec.css?v=20261219">
</head>
<body>
    <?php require __DIR__ . '/parciales/barra.php'; ?>

    <main class="contenido">
        <p class="miga"><a href="inicio.php">Inicio</a> › <a href="ficha_animal.php">Buscar animal</a><span id="miga-animal"></span></p>
        <!-- M-2: buscador propio de la pantalla, con los resultados abajo -->
        <form id="form-buscar" class="buscador-propio" role="search" hidden>
            <h2>Buscar animal</h2>
            <label for="texto-buscar">Caravana, RFID, microchip o nombre</label>
            <div class="buscador-fila">
                <input id="texto-buscar" name="buscar" autocomplete="off" placeholder="Por ejemplo 512 o Capitán">
                <button type="submit">Buscar</button>
            </div>
        </form>
        <div id="mensaje" class="estado" hidden></div>
        <section id="resultados" hidden></section>
        <section id="ficha" hidden></section>
    </main>
    <script src="js/semaforo.js?v=20261219"></script>
    <script src="js/comun.js?v=20261219"></script>
    <script src="js/ficha_animal.js?v=20261219"></script>
</body>
</html>
