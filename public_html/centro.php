<?php
// Centro de cada módulo (P06 a P11): centro.php?p=P08
// Muestra los registros del módulo que el rol puede ver y, abajo, las acciones propias del módulo
// (las arma js/centro_p08.js, etc.). Todo permiso lo vuelve a controlar la API (RN-01).
require_once __DIR__ . '/api/permisos.php';
require_once __DIR__ . '/api/registros_reglas.php';
$quien = exigir_pagina(null, []);
$rol = $quien['rol'];
$pantallas = [
    'P06' => 'Proyectos de clonación', 'P07' => 'Banco genético, tanques e instalaciones', 'P08' => 'Rodeo y reproducción',
    'P09' => 'Finanzas y compras', 'P10' => 'Personal y tareas', 'P11' => 'Ventas y remates',
];
$p = $_GET['p'] ?? '';
$titulo = $pantallas[$p] ?? 'Módulo';
$registros = [];
foreach (configuracion_registros() as $clave => $config) {
    if ($config['pantalla'] === $p && $config['leer']($rol)) {
        $registros[] = [$clave, $config['titulo'], $config['escribir']($rol)];
    }
}
if (count($registros) === 0) {
    http_response_code(403);   // ningún registro del módulo es visible para este rol (RN-01)
}
function e($texto) { return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8'); }
require __DIR__ . '/parciales/pagina_inicio.php';
?>
    <main class="contenido contenido-ancho" id="centro" data-p="<?= e($p) ?>" data-rol="<?= e($rol['_id']) ?>">
        <p class="miga"><a href="inicio.php">Inicio</a> › <?= e($titulo) ?></p>
        <h2><?= e($titulo) ?></h2>
        <div id="mensaje" class="estado" hidden></div>
        <?php if (count($registros) === 0): ?>
            <div class="estado estado-critico">⚠ Crítico: Sin acceso: tu rol no tiene permiso en este módulo.</div>
        <?php else: ?>
            <nav class="acciones" aria-label="Registros del módulo">
                <?php foreach ($registros as [$clave, $nombre, $carga]): ?>
                    <a class="boton-enlace" href="registros.php?r=<?= e($clave) ?>"><?= e($nombre) ?><?= e($carga ? '' : ' (ver)') ?></a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
        <div id="paneles"></div>
    </main>
    <script src="js/semaforo.js?v=20261219"></script>
    <script src="js/comun.js?v=20261219"></script>
    <script src="js/formularios.js?v=20261219"></script>
    <?php if (count($registros) > 0 && is_file(__DIR__ . '/js/centro_' . strtolower($p) . '.js')): ?>
        <script src="js/centro_<?= e(strtolower($p)) ?>.js?v=20261219"></script>
    <?php endif; ?>
</body>
</html>
