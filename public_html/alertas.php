<?php
// Lista de alertas críticas (M-7): a dónde lleva el indicador "alertas críticas" del panel de inicio.
// Cada rol ve solo las alertas de los módulos que puede ver (api/datos/alertas.php); solo lectura.
require_once __DIR__ . '/api/permisos.php';
require_once __DIR__ . '/api/datos/alertas.php';
$quien = exigir_pagina(null, []);
$titulo = 'Alertas críticas';
function e($texto) { return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8'); }
$puede = ve_alertas($quien['rol']);
if (!$puede) {
    http_response_code(403);
}
$alertas = $puede ? alertas_criticas($quien['rol']) : [];
require __DIR__ . '/parciales/pagina_inicio.php';
?>
    <main class="contenido">
        <p class="miga"><a href="inicio.php">Inicio</a> › Alertas críticas</p>
        <h2>Alertas críticas</h2>
        <?php if (!$puede): ?>
            <div class="estado estado-critico">⚠ Crítico: Sin acceso: tu rol no ve tanques, temperaturas ni sanidad.</div>
        <?php elseif (count($alertas) === 0): ?>
            <div class="estado estado-correcto">✓ Correcto: No hay alertas críticas.</div>
        <?php else: ?>
            <p class="ayuda">Tocá cada una para ir a donde se resuelve.</p>
            <ul class="lista-alertas">
                <?php foreach ($alertas as $a): ?>
                    <li>
                        <a class="estado estado-critico alerta-item" href="<?= e($a['enlace']) ?>">
                            <strong>⚠ <?= e($a['tipo']) ?></strong>
                            <span><?= e($a['texto']) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </main>
<?php require __DIR__ . '/parciales/pagina_fin.php'; ?>
