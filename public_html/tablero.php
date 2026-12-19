<?php
// P02 · Tablero gerencial (CU-14; RF-82) y ranking por DEP (RF-84). R01, R02 (el ranking también R11).
require_once __DIR__ . '/api/permisos.php';
$quien = exigir_pagina('informes', ['L'], ['R01', 'R02', 'R11']);
$es_gerencia = in_array($quien['rol']['_id'], ['R01', 'R02'], true);
$titulo = $es_gerencia ? 'Tablero gerencial' : 'Ranking por DEP';
function e($texto) { return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8'); }
require __DIR__ . '/parciales/pagina_inicio.php';
?>
    <main class="contenido contenido-ancho" id="tablero" data-gerencia="<?= $es_gerencia ? '1' : '0' ?>">
        <p class="miga"><a href="inicio.php">Inicio</a> › <?= e($titulo) ?></p>
        <h2><?= e($titulo) ?></h2>
        <div id="mensaje" class="estado" hidden></div>
        <section id="indicadores" class="tarjetas"></section>
        <section class="bloque">
            <h3>Reproductores ordenados por DEP</h3>
            <div class="filtros">
                <div><label for="caracteristica">Característica</label>
                    <select id="caracteristica">
                        <option value="peso_destete">Peso al destete</option>
                        <option value="peso_nacer">Peso al nacer</option>
                        <option value="peso_final">Peso final</option>
                        <option value="circunferencia_escrotal">Circunferencia escrotal</option>
                        <option value="area_ojo_bife">Área de ojo de bife</option>
                        <option value="grasa_intramuscular">Grasa intramuscular</option>
                    </select></div>
            </div>
            <div id="ranking"></div>
        </section>
    </main>
<?php $script = 'tablero.js'; require __DIR__ . '/parciales/pagina_fin.php'; ?>
