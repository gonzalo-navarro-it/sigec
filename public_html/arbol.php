<?php
// P03 · Árbol genealógico (CU-03, RF-18 a RF-20). arbol.php?id=ANI-0512
require_once __DIR__ . '/api/permisos.php';
$quien = exigir_pagina('genealogia', ['T', 'E', 'L', 'A', 'N', 'P', 'C']);

function e($texto) {
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');   // RNF-05
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIGEC · Árbol genealógico</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&family=Merriweather:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/sigec.css?v=20261219">
</head>
<body>
    <?php require __DIR__ . '/parciales/barra.php'; ?>

    <main class="contenido contenido-ancho">
        <p class="miga"><a href="inicio.php">Inicio</a> › Árbol genealógico</p>
        <div id="mensaje" class="estado" hidden></div>

        <form id="form-buscar-arbol" class="buscador-pantalla">
            <label for="buscar-arbol">Animal (caravana, RFID, nombre o id)</label>
            <input id="buscar-arbol" required>
            <button type="submit">Ver árbol</button>
        </form>

        <section id="zona-arbol" hidden>
            <h2 id="titulo-arbol"></h2>
            <div class="acciones">
                <button type="button" class="boton-chico" data-generaciones="3">3 generaciones</button>
                <button type="button" class="boton-chico" data-generaciones="4">4 generaciones</button>
                <button type="button" class="boton-chico" data-generaciones="5">5 generaciones</button>
                <button type="button" class="boton-chico boton-claro" id="imprimir">Imprimir pedigrí</button>
                <a class="boton-chico boton-claro" id="ver-ficha" href="#">Abrir ficha ADN y DEP</a>
            </div>
            <div class="reparto-oro">
                <div class="reparto-principal"><div id="arbol" class="arbol"></div></div>
                <aside class="reparto-lateral" id="panel"></aside>
            </div>
            <p class="ayuda" id="leyenda"></p>
        </section>
    </main>
    <script src="js/semaforo.js?v=20261219"></script>
    <script src="js/comun.js?v=20261219"></script>
    <script src="js/arbol.js?v=20261219"></script>
</body>
</html>
