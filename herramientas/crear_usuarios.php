<?php
// Crea sigec_datos/colecciones/usuarios.json con un usuario de prueba por rol.
// Se corre desde la terminal: C:\xampp\php\php.exe herramientas\crear_usuarios.php
// Si se vuelve a correr, recrea el archivo desde cero (sirve para reiniciar las pruebas).

require __DIR__ . '/../public_html/api/datos/coleccion.php';   // escritura segura y carpeta de datos
$clave_de_prueba = 'CabanaDemo26';   // la misma para todos; se cambia antes de subir al hosting

// usuario => rol, según la Estrategia de Pruebas, sección 5
$usuarios_por_rol = [
    'propietario'  => 'R01',
    'gerente'      => 'R02',
    'finanzas'     => 'R03',
    'comercial'    => 'R04',
    'compras'      => 'R05',
    'veterinario'  => 'R06',
    'reproduccion' => 'R07',
    'laboratorio'  => 'R08',
    'capataz'      => 'R09',
    'operario'     => 'R10',
    'genetista'    => 'R11',
    'biotecnologo' => 'R12',
    'agronomo'     => 'R13',
    'admin'        => 'R14',
    'auditor'      => 'R15',
];

// Roles que piden doble factor: niveles N3-C, N4, N5 y N6 (RNF-02)
$con_doble_factor = ['R01', 'R02', 'R08', 'R12', 'R14', 'R15'];

$usuarios = [];
$numero = 1;
foreach ($usuarios_por_rol as $usuario => $rol) {
    $usuarios[] = [
        '_id'               => sprintf('USR-%04d', $numero),
        'usuario'           => $usuario,
        'clave_hash'        => password_hash($clave_de_prueba, PASSWORD_DEFAULT),
        'rol_id'            => $rol,
        'empleado_id'       => null,
        'doble_factor'      => in_array($rol, $con_doble_factor),
        'intentos_fallidos' => 0,
        'bloqueado'         => false,
        'debe_cambiar_clave' => false,   // RN-39 (Diccionario 7.2)
        'vence'             => null,
        'activo'            => true,
        'creado'            => ['fecha_hora' => date('Y-m-d\TH:i'), 'usuario_id' => null],   // campos comunes (Diccionario 1.3)
        'modificado'        => ['fecha_hora' => date('Y-m-d\TH:i'), 'usuario_id' => null],
        'version'           => 1,
    ];
    $numero++;
}

con_bloqueo('usuarios', fn() => escribir_coleccion('usuarios', $usuarios));
$ruta = ruta_coleccion('usuarios');

echo "Listo: se crearon " . count($usuarios) . " usuarios en $ruta\n";