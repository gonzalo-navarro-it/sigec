<?php
// P02 · Gestión de usuarios (CU-02; RF-05, RF-06, RN-30, RN-37). R14: todo. R01: desbloquear al R14.
require_once __DIR__ . '/api/permisos.php';
$quien = exigir_pagina('usuarios', ['T', 'L'], ['R01', 'R14']);
$titulo = 'Usuarios';
function e($texto) { return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8'); }
require __DIR__ . '/parciales/pagina_inicio.php';
?>
    <main class="contenido contenido-ancho">
        <p class="miga"><a href="inicio.php">Inicio</a> › Gestión de usuarios</p>
        <h2 id="titulo-usuarios">Gestión de usuarios</h2>
        <div id="mensaje" class="estado" hidden></div>
        <form id="form-nuevo" hidden>
            <fieldset>
                <legend>Nuevo usuario</legend>
                <div class="grilla">
                    <div><label for="nuevo-usuario">Usuario</label><input id="nuevo-usuario" required maxlength="30" autocomplete="off"></div>
                    <div><label for="nuevo-rol">Rol</label><select id="nuevo-rol" required></select></div>
                    <div><label for="nuevo-vence">Vence (opcional, acceso temporal)</label><input type="date" id="nuevo-vence"></div>
                </div>
                <button type="submit">Crear usuario con clave provisoria</button>
            </fieldset>
        </form>
        <div id="usuarios" class="bloque"></div>
    </main>
<?php $script = 'usuarios.js'; require __DIR__ . '/parciales/pagina_fin.php'; ?>
