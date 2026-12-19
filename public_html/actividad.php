<?php
// P02 · Registro de actividad (RF-07, RNF-10): R14 y R01.
require_once __DIR__ . '/api/permisos.php';
$quien = exigir_pagina('usuarios', ['T', 'L'], ['R01', 'R14']);
$titulo = 'Registro de actividad';
function e($texto) { return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8'); }
require __DIR__ . '/parciales/pagina_inicio.php';
?>
    <main class="contenido contenido-ancho">
        <p class="miga"><a href="inicio.php">Inicio</a> › Registro de actividad</p>
        <h2>Registro de actividad</h2>
        <div id="mensaje" class="estado" hidden></div>
        <form id="filtros" class="filtros">
            <div><label for="f-usuario">Usuario</label><input id="f-usuario"></div>
            <div><label for="f-coleccion">Colección</label><input id="f-coleccion" placeholder="animales"></div>
            <div><label for="f-accion">Acción</label>
                <select id="f-accion">
                    <option value="">Todas</option><option>alta</option><option>cambio</option><option>baja</option>
                    <option>consulta</option><option>exportacion</option><option>desbloqueo</option>
                    <option>recuperacion</option><option>publicacion</option>
                </select></div>
            <div><label for="f-desde">Desde</label><input type="date" id="f-desde"></div>
            <div><label for="f-hasta">Hasta</label><input type="date" id="f-hasta"></div>
            <div class="casilla"><button type="submit" class="boton-chico">Filtrar</button></div>
        </form>
        <div id="registros" class="bloque"></div>
    </main>
<?php $script = 'actividad.js'; require __DIR__ . '/parciales/pagina_fin.php'; ?>
