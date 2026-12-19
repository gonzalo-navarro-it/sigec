<?php
// Pantalla genérica de registros (P06 a P11): registros.php?r=pesadas
// Muestra el formulario de carga (si el rol puede cargar) y la lista. El permiso lo controla la API.
require_once __DIR__ . '/api/permisos.php';
require_once __DIR__ . '/api/registros_reglas.php';
$quien = exigir_pagina(null, []);
$config = configuracion_registros()[$_GET['r'] ?? ''] ?? null;
if ($config === null || !$config['leer']($quien['rol'])) {
    http_response_code($config === null ? 404 : 403);
}
$titulo = $config['titulo'] ?? 'Registro';
function e($texto) { return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8'); }
require __DIR__ . '/parciales/pagina_inicio.php';
?>
    <main class="contenido contenido-ancho" id="registro" data-r="<?= e($_GET['r'] ?? '') ?>">
        <p class="miga"><a href="inicio.php">Inicio</a> › <?php if (isset($config['pantalla'])): ?><a href="centro.php?p=<?= e($config['pantalla']) ?>"><?= e(NOMBRES_CENTRO[$config['pantalla']] ?? '') ?></a> › <?php endif; ?><?= e($titulo) ?></p>
        <h2><?= e($titulo) ?></h2>
        <?php if ($config === null || !$config['leer']($quien['rol'])): ?>
            <div class="estado estado-critico">⚠ Crítico: Sin acceso: tu rol no tiene permiso para esto.</div>
        <?php endif; ?>
        <p class="acciones"><a class="boton-chico boton-claro" href="api/exportar.php?r=<?= e($_GET['r'] ?? '') ?>&amp;formato=xlsx">Descargar .xlsx</a>
            <a class="boton-chico boton-claro" href="api/exportar.php?r=<?= e($_GET['r'] ?? '') ?>">Descargar .csv</a></p>
        <div id="mensaje" class="estado" hidden></div>
        <div id="formulario"></div>
        <div id="lista" class="bloque"></div>
    </main>
<?php $script = 'registros.js'; ?>
    <script src="js/semaforo.js?v=20261219"></script>
    <script src="js/comun.js?v=20261219"></script>
    <script src="js/formularios.js?v=20261219"></script>
    <script src="js/registros.js?v=20261219"></script>
</body>
</html>
