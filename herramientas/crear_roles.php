<?php
// Crea sigec_datos/colecciones/roles.json con los 15 roles del DERS (sección 3.1 y 3.3): nombre,
// área, nivel y pantalla de inicio (Prototipo §6). Los permisos los completa después
// cargar_permisos.php con la matriz 3.4.
// Se corre desde la terminal: C:\xampp\php\php.exe herramientas\crear_roles.php
// Si se vuelve a correr, recrea el archivo desde cero.

require __DIR__ . '/../public_html/api/datos/coleccion.php';

// [id, nombre, área, nivel, pantalla de inicio]
$roles = [
    ['R01', 'Propietario / Director', 'gerencial', 'N4', 'P02'],
    ['R02', 'Gerente general', 'gerencial', 'N4', 'P02'],
    ['R03', 'Administrativo de finanzas', 'administrativa', 'N3', 'P09'],
    ['R04', 'Administrativo comercial', 'administrativa', 'N3', 'P11'],
    ['R05', 'Encargado de compras y stock', 'administrativa', 'N3', 'P09'],
    ['R06', 'Médico veterinario', 'tecnica', 'N3', 'P08'],
    ['R07', 'Técnico en reproducción', 'tecnica', 'N3', 'P08'],
    ['R08', 'Técnico de laboratorio', 'tecnica', 'N3-C', 'P06'],
    ['R09', 'Encargado de campo', 'tecnica', 'N3', 'P08'],
    ['R10', 'Operario de campo', 'tecnica', 'N2', 'P08'],
    ['R11', 'Genetista', 'ingenieria', 'N3', 'P03'],
    ['R12', 'Biotecnólogo responsable de clonación', 'ingenieria', 'N3-C', 'P06'],
    ['R13', 'Ingeniero agrónomo', 'ingenieria', 'N3', 'P08'],
    ['R14', 'Administrador del sistema', 'ingenieria', 'N5', 'P02'],
    ['R15', 'Administrador general (auditor, solo lectura)', 'gerencial', 'N6', 'P02'],
];

$sello = ['fecha_hora' => ahora(), 'usuario_id' => null];   // lo carga un script, no un usuario
$documentos = [];
foreach ($roles as [$id, $nombre, $area, $nivel, $pantalla]) {
    $documentos[] = ['_id' => $id, 'nombre' => $nombre, 'area' => $area, 'nivel' => $nivel, 'permisos' => [],
                     'pantalla_inicio' => $pantalla, 'activo' => true, 'creado' => $sello, 'modificado' => $sello, 'version' => 1];
}
con_bloqueo('roles', fn() => escribir_coleccion('roles', $documentos));
echo "Listo: se crearon " . count($documentos) . " roles. Ahora corré cargar_permisos.php.\n";
