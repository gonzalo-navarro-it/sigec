<?php
// Pantalla de entrada después del login (RF-04, CU-01): cada rol ve su pantalla de inicio
// y un menú con lo que puede hacer. El portero controla sesión, 30 minutos sin uso (RNF-07),
// usuario activo y clave provisoria; el menú lo decide la matriz de permisos (RN-01).
require_once __DIR__ . '/api/permisos.php';
$quien = exigir_pagina(null, []);
$rol   = $quien['rol'];

function e($texto) {
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');   // RNF-05
}
function letra($rol, $modulo) {
    return $rol['permisos'][$modulo] ?? '-';
}
function tiene($rol, $modulo, $letras) {
    return in_array(letra($rol, $modulo), $letras, true);
}

// Nombres de las pantallas de inicio (Prototipo §6)
$pantallas = [
    'P02' => 'Panel de inicio',
    'P03' => 'Árbol genealógico',
    'P06' => 'Proyectos de clonación',
    'P08' => 'Rodeo y reproducción',
    'P09' => 'Finanzas y compras',
    'P11' => 'Ventas y remates',
];
$pantalla = $rol['pantalla_inicio'];
$titulo   = $pantallas[$pantalla] ?? 'Pantalla sin definir';

// Menú: lo arma parciales/menu.php con las mismas reglas que la barra lateral (RN-01)
require_once __DIR__ . '/parciales/menu.php';
$menu = opciones_del_rol($quien);
$principal = tarea_principal($quien, $menu);

// Saludo según la hora (zona horaria de configuracion.php)
$hora = (int) date('G');
$saludo = $hora < 12 ? 'Buenos días' : ($hora < 20 ? 'Buenas tardes' : 'Buenas noches');

// Franja con 3 datos reales de la base. Cada uno aparece solo si el rol puede ver ese módulo.
require_once __DIR__ . '/api/datos/acciones.php';
$datos_franja = [];
$hoy = date('Y-m-d');
if (tiene($rol, 'animales', ['T', 'E', 'L', 'A'])) {
    $activos = count(array_filter(leer_coleccion('animales'), fn($a) => $a['activo']));
    $datos_franja[] = [$activos, 'animales activos', 'pendiente', 'ficha_animal.php'];
} elseif (tiene($rol, 'animales', ['C'])) {
    $en_venta = count(array_filter(leer_coleccion('animales'), fn($a) => $a['activo'] && $a['en_venta']));
    $datos_franja[] = [$en_venta, 'reproductores en venta', 'pendiente', 'catalogo.html'];
}
if (tiene($rol, 'comercial', ['T', 'L', 'A'])) {
    $nuevas = 0;
    foreach (leer_coleccion('clientes') as $cliente) {
        $nuevas += count(array_filter($cliente['consultas'] ?? [], fn($c) => $c['estado'] === 'nueva'));
    }
    $datos_franja[] = [$nuevas, $nuevas === 1 ? 'consulta nueva' : 'consultas nuevas', $nuevas > 0 ? 'atencion' : 'correcto', 'consultas.php'];
}
// Alertas críticas (api/datos/alertas.php): la misma lista que muestra alertas.php (M-7)
require_once __DIR__ . '/api/datos/alertas.php';
if (ve_alertas($rol)) {
    $criticas = count(alertas_criticas($rol));
    $datos_franja[] = [$criticas, $criticas === 1 ? 'alerta crítica' : 'alertas críticas', $criticas > 0 ? 'critico' : 'correcto', 'alertas.php'];
}
$iconos_semaforo = ['correcto' => '✓', 'pendiente' => 'ℹ', 'atencion' => '⏱', 'critico' => '⚠'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIGEC · <?= e($titulo) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&family=Merriweather:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/sigec.css?v=20261219">
</head>
<body>
    <?php require __DIR__ . '/parciales/barra.php'; ?>

    <main class="contenido contenido-ancho panel-inicio">
        <h1 class="saludo"><?= e($saludo) ?>, <?= e($rol['nombre']) ?></h1>

        <?php if (count($datos_franja) > 0): ?>
            <section class="indicadores" aria-label="La cabaña hoy">
                <?php foreach ($datos_franja as [$numero, $etiqueta, $estado, $destino]): ?>
                    <a class="indicador indicador-<?= e($estado) ?>" href="<?= e($destino) ?>">
                        <span aria-hidden="true"><?= e($iconos_semaforo[$estado]) ?></span>
                        <strong><?= e((string) $numero) ?></strong> <?= e($etiqueta) ?>
                    </a>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

        <?php if (count($menu) > 0): ?>
            <nav class="mosaicos" aria-label="Qué podés hacer">
                <?php foreach ($menu as $o): ?>
                    <a class="mosaico<?= e($o['enlace'] === $principal ? ' mosaico-principal' : '') ?>" href="<?= e($o['enlace']) ?>">
                        <svg class="icono" aria-hidden="true"><use href="img/iconos.svg#<?= e($o['icono']) ?>"></use></svg>
                        <span class="mosaico-nombre"><?= e($o['nombre']) ?></span>
                        <span class="mosaico-texto"><?= e($o['descripcion']) ?></span>
                        <?php if ($o['enlace'] === $principal): ?><span class="mosaico-etiqueta">Tu tarea principal</span><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
    </main>
</body>
</html>
