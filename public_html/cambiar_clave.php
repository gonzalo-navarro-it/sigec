<?php
// Cambiar la propia clave (RF-03). Con clave provisoria, es la única pantalla a la que se entra (RN-39).
require_once __DIR__ . '/api/permisos.php';
$quien = exigir_pagina(null, [], null, true);
$provisoria = !empty($quien['usuario']['debe_cambiar_clave']);
$titulo = 'Cambiar clave';
function e($texto) { return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8'); }
require __DIR__ . '/parciales/pagina_inicio.php';
?>
    <main class="contenido">
        <h2>Cambiar mi clave</h2>
        <?php if ($provisoria): ?>
            <div class="estado estado-atencion">⏱ Atención: tu clave es provisoria. Antes de seguir, elegí una clave nueva.</div>
        <?php endif; ?>
        <div id="mensaje" class="estado" hidden></div>
        <form id="form-clave">
            <fieldset>
                <legend>Clave nueva (al menos 8 caracteres)</legend>
                <label for="actual">Clave actual</label><input type="password" id="actual" required autocomplete="current-password">
                <label for="nueva">Clave nueva</label><input type="password" id="nueva" required minlength="8" autocomplete="new-password">
                <label for="repetida">Repetí la clave nueva</label><input type="password" id="repetida" required minlength="8" autocomplete="new-password">
                <button type="submit">Cambiar clave</button>
            </fieldset>
        </form>
    </main>
<?php $script = 'cambiar_clave.js'; require __DIR__ . '/parciales/pagina_fin.php'; ?>
