<?php
// P15 · Exportar a planilla (CU-19; RF-96, RF-86). Muestra solo lo que el rol puede exportar.
require_once __DIR__ . '/api/permisos.php';
require_once __DIR__ . '/api/registros_reglas.php';
require_once __DIR__ . '/api/exportar_reglas.php';
$quien = exigir_pagina(null, []);
$rol = $quien['rol'];
$puede_animales = in_array($rol['permisos']['animales'] ?? '-', ['T', 'E', 'L', 'A', 'C'], true);
$nivel = nivel_genetica($rol['permisos']['genealogia'] ?? '-');
$listados = [];
foreach (configuracion_registros() as $clave => $config) {
    if ($config['leer']($rol)) {
        $listados[] = [$clave, $config['pantalla'] . ' · ' . $config['titulo']];
    }
}
$titulo = 'Exportar a planilla';
function e($texto) { return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8'); }
require __DIR__ . '/parciales/pagina_inicio.php';
?>
    <main class="contenido contenido-ancho">
        <p class="miga"><a href="inicio.php">Inicio</a> › Exportar a planilla</p>
        <h2>Exportar a planilla</h2>
        <p class="ayuda">Cada lista se baja en .xlsx (Excel) o en .csv (UTF-8, separado por punto y coma, con fechas dd/mm/aaaa y decimales con coma).
            Cada lista va en un archivo aparte con el id del documento en cada fila. Modificar la planilla no cambia el sistema.</p>
        <?php if ($puede_animales): ?>
            <section class="bloque">
                <h3>Animales</h3>
                <nav class="acciones">
                    <?php foreach (hojas_animales($nivel) as $hoja): ?>
                        <span class="par-descarga">
                            <a class="boton-enlace" href="api/exportar.php?c=animales&amp;hoja=<?= e($hoja) ?>&amp;formato=xlsx">Hoja <?= e($hoja) ?> · .xlsx</a>
                            <a class="boton-chico boton-claro" href="api/exportar.php?c=animales&amp;hoja=<?= e($hoja) ?>">.csv</a>
                        </span>
                    <?php endforeach; ?>
                </nav>
                <?php if ($nivel !== 'completa'): ?>
                    <p class="ayuda">Tu rol no exporta las hojas de genética (ADN y DEP) ni las columnas de padres y consanguinidad.</p>
                <?php endif; ?>
            </section>
        <?php endif; ?>
        <section class="bloque">
            <h3>Otros listados</h3>
            <?php if (count($listados) === 0): ?>
                <p>Tu rol no tiene otros listados para exportar.</p>
            <?php else: ?>
                <nav class="acciones">
                    <?php foreach ($listados as [$clave, $nombre]): ?>
                        <span class="par-descarga">
                            <a class="boton-enlace boton-claro" href="api/exportar.php?r=<?= e($clave) ?>&amp;formato=xlsx"><?= e($nombre) ?> · .xlsx</a>
                            <a class="boton-chico boton-claro" href="api/exportar.php?r=<?= e($clave) ?>">.csv</a>
                        </span>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>
        </section>
    </main>
<?php require __DIR__ . '/parciales/pagina_fin.php'; ?>
