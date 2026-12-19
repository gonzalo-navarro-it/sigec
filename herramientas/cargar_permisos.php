<?php
// Completa el campo "permisos" de cada rol en sigec_datos/colecciones/roles.json
// con la matriz de permisos del DERS 3.4. No toca los demás campos de los roles.
// Se corre desde la terminal: C:\xampp\php\php.exe herramientas\cargar_permisos.php
// Letras: T total, E cargar y editar, L leer, A leer y aprobar, P públicos,
//         C comercial acotado, N nacimiento, - sin acceso (Diccionario 7.3).

require __DIR__ . '/../public_html/api/datos/coleccion.php';   // escritura segura y carpeta de datos

// Los 12 módulos, en el mismo orden que las columnas de la matriz
$modulos = ['animales', 'genealogia', 'reproduccion', 'clonacion', 'banco_genetico', 'sanidad',
            'campo', 'comercial', 'finanzas', 'informes', 'usuarios', 'rrhh'];

// Una fila por rol: una letra por módulo, en el orden de $modulos
$matriz = [
    //        anim gene repr clon banc sani  camp come fina info usua rrhh
    'R01' => ['A', 'A', 'A', 'A', 'L', 'L',  'L', 'A', 'A', 'L', 'L', 'A'], // usuarios: registro de actividad + desbloquea al R14 (RN-37)
    'R02' => ['A', 'A', 'A', 'A', 'L', 'L',  'L', 'A', 'A', 'L', '-', 'T'],
    'R03' => ['-', '-', '-', '-', '-', '-',  '-', 'L', 'T', 'L', '-', 'L'],
    'R04' => ['C', 'P', '-', 'C', 'C', 'P',  '-', 'T', 'L', 'L', '-', 'L'],
    'R05' => ['-', '-', '-', '-', 'L', 'L',  '-', 'E', 'E', 'L', '-', 'L'], // comercial: solo proveedores
    'R06' => ['E', 'N', 'E', 'E', 'L', 'T',  'L', '-', '-', 'L', '-', 'L'],
    'R07' => ['L', 'L', 'E', 'E', 'E', 'L',  'L', '-', '-', 'L', '-', 'L'],
    'R08' => ['L', 'L', '-', 'E', 'E', '-',  '-', '-', '-', 'L', '-', 'L'],
    'R09' => ['T', 'N', 'E', 'N', '-', 'L',  'T', '-', '-', 'L', '-', 'E'], // rrhh: asistencia y tareas de su personal
    'R10' => ['E', '-', '-', '-', '-', '-',  'E', '-', '-', '-', '-', 'L'],
    'R11' => ['E', 'T', 'T', 'L', 'T', 'L',  'L', '-', '-', 'L', '-', 'L'],
    'R12' => ['L', 'E', 'L', 'T', 'T', 'L',  '-', '-', '-', 'L', '-', 'L'],
    'R13' => ['L', '-', '-', '-', '-', '-',  'T', '-', '-', 'L', '-', 'L'],
    'R14' => ['L', 'L', 'L', '-', 'L', 'L',  'L', 'L', '-', 'L', 'T', '-'], // rrhh: crea usuarios, no ve legajos
    'R15' => ['L', 'L', 'L', 'L', 'L', 'L',  'L', 'L', 'L', 'L', 'L', 'L'], // solo lectura en todo
];
// En rrhh, la "L" de los roles comunes es "solo su propio legajo" (DERS 3.4, módulo 12)

$ruta  = ruta_coleccion('roles');
$roles = leer_coleccion('roles');

$cambiados = 0;
foreach ($roles as $i => $rol) {
    $id = $rol['_id'];
    if (!isset($matriz[$id])) {
        echo "Aviso: el rol $id no está en la matriz, quedó sin cambios\n";
        continue;
    }
    // Junta cada módulo con su letra: ['animales' => 'T', 'genealogia' => 'N', ...]
    $permisos = array_combine($modulos, $matriz[$id]);

    // Solo guarda y sube la versión si los permisos cambiaron (RNF-32)
    if ($rol['permisos'] !== $permisos) {
        $roles[$i]['permisos'] = $permisos;
        $roles[$i]['version']++;
        $cambiados++;
    }
}

con_bloqueo('roles', fn() => escribir_coleccion('roles', $roles));

echo "Listo: se actualizaron los permisos de $cambiados roles en $ruta\n";
