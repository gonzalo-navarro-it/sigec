<?php
// Qué opciones ve cada rol. Lo usan la barra lateral (parciales/barra.php) y el panel de inicio,
// así las dos muestran siempre lo mismo. Cada opción aparece solo si el juez la permite (RN-01):
// las reglas son las mismas que tenía inicio.php; acá solo se juntaron en un lugar.
require_once __DIR__ . '/../api/permisos.php';
require_once __DIR__ . '/../api/registros_reglas.php';

// Nombre de cada centro de módulo (para el camino de arriba de registros.php; los códigos no se muestran, M-1)
const NOMBRES_CENTRO = ['P06' => 'Proyectos de clonación', 'P07' => 'Banco genético, tanques e instalaciones',
    'P08' => 'Rodeo y reproducción', 'P09' => 'Finanzas y compras', 'P10' => 'Personal y tareas', 'P11' => 'Ventas y remates'];

// Los módulos de la barra lateral, en orden, con su ícono y los permisos de roles.permisos que los abren
const MODULOS_MENU = [
    'genetica'       => ['Genética', 'adn', ['animales', 'genealogia', 'clonacion']],
    'produccion'     => ['Producción animal', 'rodeo', ['reproduccion', 'sanidad', 'campo']],
    'equipamiento'   => ['Equipamiento', 'tanque', ['banco_genetico']],
    'comercial'      => ['Comercial', 'ventas', ['comercial']],
    'administracion' => ['Administración y RRHH', 'personal', ['finanzas', 'rrhh', 'usuarios']],
    'datos'          => ['Datos', 'tablero', ['informes']],
];

// Un módulo va en la barra lateral solo si el rol tiene permiso (distinto de "-") en alguno de sus permisos
function modulo_permitido($quien, $permisos) {
    foreach ($permisos as $p) {
        if (($quien['rol']['permisos'][$p] ?? '-') !== '-') {
            return true;
        }
    }
    return false;
}

// Devuelve la lista de opciones: cada una con nombre, enlace, ícono, descripción corta y módulo
function opciones_del_rol($quien) {
    static $guardadas = null;
    if ($guardadas !== null) {
        return $guardadas;
    }
    $rol = $quien['rol'];
    $letra = fn($modulo) => $rol['permisos'][$modulo] ?? '-';
    $tiene = fn($modulo, $letras) => in_array($letra($modulo), $letras, true);
    $es = fn($ids) => in_array($rol['_id'], $ids, true);

    $o = [];
    $sumar = function ($nombre, $enlace, $icono, $descripcion, $modulo) use (&$o) {
        $o[] = ['nombre' => $nombre, 'enlace' => $enlace, 'icono' => $icono, 'descripcion' => $descripcion, 'modulo' => $modulo];
    };
    if (juzgar_alta_animal($_SESSION, leer_coleccion('usuarios'), leer_coleccion('roles'), time())['ok']) {
        $sumar('Dar de alta un animal', 'alta_animal.php', 'alta', 'Registrar animal nuevo', 'produccion');
    }
    if ($tiene('animales', ['T', 'E', 'L', 'A', 'C'])) {
        $sumar('Buscar animal', 'ficha_animal.php', 'buscar', 'Ficha, ADN y DEP', 'genetica');
    }
    if ($tiene('genealogia', ['T', 'E', 'L', 'A', 'N', 'P', 'C'])) {
        $sumar('Árbol genealógico', 'arbol.php', 'arbol', 'Tres generaciones con certeza', 'genetica');
    }
    if ($tiene('genealogia', ['T', 'E', 'L', 'A'])) {
        $sumar('Planificador de cruzas', 'planes.php', 'cruza', 'Consanguinidad antes de cruzar', 'genetica');
    }
    if ($tiene('comercial', ['T', 'L', 'A'])) {
        $sumar('Consultas del catálogo', 'consultas.php', 'consulta', 'Preguntas de clientes', 'comercial');
    }
    if ($es(['R01', 'R02']) && $tiene('informes', ['L'])) {
        $sumar('Tablero gerencial', 'tablero.php', 'tablero', 'Indicadores de la cabaña', 'datos');       // RF-82
    } elseif ($es(['R11']) && $tiene('informes', ['L'])) {
        $sumar('Ranking por DEP', 'tablero.php', 'tablero', 'Reproductores ordenados por DEP', 'genetica'); // RF-84
    }
    if ($es(['R14']) && $tiene('usuarios', ['T'])) {
        $sumar('Gestión de usuarios', 'usuarios.php', 'usuarios', 'Altas, roles y bloqueos', 'administracion');  // RF-05
    } elseif ($es(['R01']) && $tiene('usuarios', ['L'])) {
        $sumar('Desbloquear al administrador', 'usuarios.php', 'usuarios', 'Destrabar su cuenta', 'administracion'); // RN-37
    }
    if ($es(['R01', 'R14']) && $tiene('usuarios', ['T', 'L'])) {
        $sumar('Registro de actividad', 'actividad.php', 'actividad', 'Quién hizo qué', 'administracion');     // RF-07
    }
    if ($es(['R15'])) {
        $sumar('Documentos del proyecto', 'documentos.php', 'documentos', 'Leer los documentos', 'administracion'); // RF-95
    }
    // Centros P06 a P11: aparecen si el rol puede ver al menos un registro de ese módulo
    $visibles = [];
    foreach (configuracion_registros() as $config) {
        if ($config['leer']($rol)) {
            $visibles[$config['pantalla']] = true;
        }
    }
    $centros = [
        'P06' => ['Clonación', 'clonacion', 'Proyectos y etapas', 'genetica'],
        'P07' => ['Banco y tanques', 'tanque', 'Nitrógeno, pajuelas, temperaturas', 'equipamiento'],
        'P08' => ['Rodeo y reproducción', 'rodeo', 'Pesadas, sanidad y servicios', 'produccion'],
        'P09' => ['Finanzas y compras', 'finanzas', 'Ingresos, egresos, proveedores', 'administracion'],
        'P10' => ['Personal y tareas', 'personal', 'Legajos, asistencia, tareas', 'administracion'],
        'P11' => ['Ventas y remates', 'ventas', 'Clientes, ventas y remates', 'comercial'],
    ];
    foreach ($centros as $codigo => [$nombre, $icono, $descripcion, $modulo]) {
        if (isset($visibles[$codigo])) {
            $sumar($nombre, "centro.php?p=$codigo", $icono, $descripcion, $modulo);
        }
    }
    $sumar('Exportar a planilla', 'exportar.php', 'exportar', 'Todo en CSV', 'datos');
    $sumar('Catálogo público', 'catalogo.html', 'catalogo', 'Lo que ve el cliente', 'comercial');
    $guardadas = $o;
    return $o;
}

// La tarea principal del rol: sale de su pantalla de inicio (roles.pantalla_inicio, Prototipo §6)
function tarea_principal($quien, $opciones) {
    $rol = $quien['rol'];
    $por_pantalla = ['P03' => 'arbol.php', 'P06' => 'centro.php?p=P06', 'P09' => 'centro.php?p=P09', 'P11' => 'centro.php?p=P11',
                     'P08' => 'centro.php?p=P08'];
    $por_rol = ['R01' => 'tablero.php', 'R02' => 'tablero.php', 'R14' => 'usuarios.php', 'R15' => 'documentos.php'];
    $buscada = $rol['pantalla_inicio'] === 'P02' ? ($por_rol[$rol['_id']] ?? '') : ($por_pantalla[$rol['pantalla_inicio']] ?? '');
    $enlaces = array_column($opciones, 'enlace');
    if ($rol['pantalla_inicio'] === 'P08' && in_array('alta_animal.php', $enlaces, true)) {
        $buscada = 'alta_animal.php';   // encargado de campo: lo primero es registrar animales (CU-23)
    }
    return in_array($buscada, $enlaces, true) ? $buscada : '';
}

// La página que se está mirando, en el mismo formato que los enlaces del menú
function enlace_actual() {
    $archivo = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if ($archivo === 'centro.php') {
        return 'centro.php?p=' . ($_GET['p'] ?? '');
    }
    if ($archivo === 'registros.php') {
        $config = configuracion_registros()[$_GET['r'] ?? ''] ?? null;
        return $config ? 'centro.php?p=' . $config['pantalla'] : '';
    }
    return $archivo;
}
