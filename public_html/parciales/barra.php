<?php
// Layout común de todas las pantallas internas (Prototipo §6): barra superior bordó + barra lateral.
// El contenido de cada página (<main>) va a la derecha de la barra lateral; lo acomoda el CSS (sección 18).
// Necesita $quien (lo que devuelve exigir_pagina) y la función e() de la página.
require_once __DIR__ . '/menu.php';
$opciones_menu = opciones_del_rol($quien);
$actual = enlace_actual();
$modulo_actual = '';
foreach ($opciones_menu as $opcion) {
    if ($opcion['enlace'] === $actual) {
        $modulo_actual = $opcion['modulo'];
    }
}
?>
<script src="js/navegacion.js?v=20261219" defer></script>
<input type="checkbox" id="abrir-lateral" class="lateral-interruptor" aria-label="Abrir el menú">
<header class="barra">
    <label for="abrir-lateral" class="boton-menu" title="Menú">
        <svg class="icono" aria-hidden="true"><use href="img/iconos.svg#menu"></use></svg>
        <span class="solo-lectores">Menú</span>
    </label>
    <a class="barra-logo" href="inicio.php" aria-label="SIGEC, volver al inicio">
        <img src="img/logo-claro.svg" alt="" width="42" height="26">
        <span>SIGEC</span>
    </a>
    <?php if (in_array($quien['rol']['permisos']['animales'] ?? '-', ['T', 'E', 'L', 'A', 'C'], true)): ?>
        <form class="barra-buscador" action="ficha_animal.php" method="get" role="search">
            <label for="buscar-barra" class="solo-lectores">Buscar animal</label>
            <input id="buscar-barra" name="buscar" placeholder="Caravana, RFID o nombre" autocomplete="off">
        </form>
    <?php endif; ?>
    <details class="menu-usuario">
        <summary>
            <span class="menu-usuario-nombre"><?= e($quien['usuario']['usuario']) ?></span>
            <span class="menu-usuario-rol"><?= e($quien['rol']['nombre']) ?></span>
        </summary>
        <div class="menu-usuario-lista">
            <a href="cambiar_clave.php">Cambiar mi clave</a>
            <a href="api/logout.php">Cerrar sesión</a>
        </div>
    </details>
</header>

<nav class="lateral" aria-label="Módulos">
    <a class="lateral-item<?= e($actual === 'inicio.php' ? ' activo' : '') ?>" href="inicio.php"<?php if ($actual === 'inicio.php'): ?> aria-current="page"<?php endif; ?>>
        <svg class="icono" aria-hidden="true"><use href="img/iconos.svg#inicio"></use></svg>
        <span>Inicio</span>
    </a>
    <?php foreach (MODULOS_MENU as $clave => [$nombre, $icono, $permisos]): ?>
        <?php $del_modulo = array_values(array_filter($opciones_menu, fn($o) => $o['modulo'] === $clave)); ?>
        <?php if (count($del_modulo) === 0 || !modulo_permitido($quien, $permisos)) { continue; } ?>
        <?php $activo = $clave === $modulo_actual; ?>
        <a class="lateral-item<?= e($activo ? ' activo' : '') ?>" href="<?= e($del_modulo[0]['enlace']) ?>">
            <svg class="icono" aria-hidden="true"><use href="img/iconos.svg#<?= e($icono) ?>"></use></svg>
            <span><?= e($nombre) ?></span>
        </a>
        <?php if ($activo && count($del_modulo) > 1): ?>
            <div class="lateral-sub">
                <?php foreach ($del_modulo as $o): ?>
                    <a href="<?= e($o['enlace']) ?>"<?php if ($o['enlace'] === $actual): ?> class="activo" aria-current="page"<?php endif; ?>><?= e($o['nombre']) ?></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
</nav>
