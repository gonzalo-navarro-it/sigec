<?php
// P05 · Planificador de cruzas (CU-05, RF-21, RF-22, RF-26 a RF-28, RN-05, RN-09).
require_once __DIR__ . '/api/permisos.php';
$quien = exigir_pagina('genealogia', ['T', 'E', 'L', 'A']);

function e($texto) {
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');   // RNF-05
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIGEC · Planificador de cruzas</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&family=Merriweather:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/sigec.css?v=20261219">
</head>
<body>
    <?php require __DIR__ . '/parciales/barra.php'; ?>

    <main class="contenido">
        <p class="miga"><a href="inicio.php">Inicio</a> › Planificador de cruzas</p>
        <h2>Planificador de cruzas</h2>
        <div id="mensaje" class="estado" hidden></div>

        <form id="form-cruza">
            <fieldset>
                <legend>Elegí un toro y una vaca</legend>
                <div class="grilla">
                    <div><label for="macho">Macho</label><select id="macho" required></select></div>
                    <div><label for="hembra">Hembra</label><select id="hembra" required></select></div>
                </div>
                <button type="submit">Calcular la cruza</button>
            </fieldset>
        </form>

        <section id="resultado" class="bloque" hidden>
            <h3>Cría esperada</h3>
            <div id="estado-cruza" class="estado"></div>
            <dl class="datos" id="datos-cruza"></dl>
            <form id="form-plan" hidden>
                <label for="justificacion">Justificación (obligatoria si supera el umbral)</label>
                <textarea id="justificacion" rows="3" maxlength="500"></textarea>
                <button type="submit">Guardar plan y enviarlo a la gerencia</button>
            </form>
        </section>

        <section class="bloque">
            <h3>Planes de cruzamiento</h3>
            <div id="planes"></div>
        </section>
    </main>
    <script src="js/semaforo.js?v=20261219"></script>
    <script src="js/comun.js?v=20261219"></script>
    <script src="js/planes.js?v=20261219"></script>
</body>
</html>
