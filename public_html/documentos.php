<?php
// P02 · Carpeta de documentos del proyecto (CU-15; RF-95, RN-34): solo el administrador general (R15), solo lectura.
require_once __DIR__ . '/api/permisos.php';
$quien = exigir_pagina('informes', ['L'], ['R15']);
$titulo = 'Documentos del proyecto';
function e($texto) { return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8'); }
require __DIR__ . '/parciales/pagina_inicio.php';
?>
    <main class="contenido contenido-ancho">
        <p class="miga"><a href="inicio.php">Inicio</a> › Documentos del proyecto</p>
        <h2>Documentos del proyecto</h2>
        <div class="estado estado-pendiente">ℹ Pendiente: solo lectura. Las versiones nuevas las publica el analista.</div>
        <div id="mensaje" class="estado" hidden></div>
        <div class="reparto-oro">
            <article class="reparto-principal documento" id="documento"></article>
            <nav class="reparto-lateral" id="lista-documentos" aria-label="Documentos"></nav>
        </div>
    </main>
<?php $script = 'documentos.js'; require __DIR__ . '/parciales/pagina_fin.php'; ?>
