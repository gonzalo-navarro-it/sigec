<?php
// Capa de acceso a datos de la colección clientes (Arquitectura §2).

require_once __DIR__ . '/coleccion.php';
require_once __DIR__ . '/../catalogo_reglas.php';

// Guarda la consulta de un cliente del catálogo y devuelve el código que se le muestra UNA vez.
// Si el CUIT ya existe, suma la consulta a ese cliente; si no, da de alta al cliente.
// Un CUIT no se repite (RN-31): se controla con el archivo trabado.
function registrar_consulta_cliente($limpio, $hoy) {
    $codigo = generar_codigo();
    $consulta = nueva_consulta($limpio, $codigo, $hoy);

    for ($intento = 0; $intento < 3; $intento++) {
        $existente = null;
        foreach (leer_coleccion('clientes') as $cliente) {
            if ($cliente['cuit'] === $limpio['cuit'] && $cliente['activo']) {
                $existente = $cliente;
            }
        }
        if ($existente !== null) {
            // El cliente ya está: no se pisan su nombre ni su contacto, solo se suma la consulta
            $cambiado = $existente;
            $cambiado['consultas'] = array_merge($existente['consultas'] ?? [], [$consulta]);
            $r = guardar_cambio('clientes', $cambiado, $existente['version'], null);
        } else {
            $nuevo = ['nombre' => $limpio['nombre'], 'cuit' => $limpio['cuit'],
                      'contacto' => ['telefono' => $limpio['telefono'], 'email' => $limpio['email'], 'localidad' => $limpio['localidad']],
                      'consultas' => [$consulta]];
            $cuit = $limpio['cuit'];
            $r = guardar_nuevo('clientes', 'CLI', $nuevo, null, function ($clientes) use ($cuit) {
                foreach ($clientes as $c) {
                    if ($c['cuit'] === $cuit) {
                        return ['otro'];   // alguien lo dio de alta recién: se reintenta como existente
                    }
                }
                return [];
            });
        }
        if ($r['ok']) {
            return ['ok' => true, 'codigo' => $codigo];
        }
    }
    return ['ok' => false, 'errores' => ['No se pudo guardar la consulta. Probá de nuevo.']];
}
