<?php
// Capa de acceso a datos de la colección animales (Arquitectura §2: un módulo por colección).
// Une las reglas (animales_reglas.php) con el guardado seguro (coleccion.php).

require_once __DIR__ . '/coleccion.php';
require_once __DIR__ . '/../animales_reglas.php';

// Alta de un animal. Devuelve ['ok' => true, 'documento' => ...] o ['ok' => false, 'errores' => [...]].
// $confirmado: quien carga ya vio el aviso de posible duplicado y confirmó que es otro animal (RF-10)
function dar_de_alta_animal($datos, $usuario_id, $hoy, $confirmado = false) {
    $especies         = leer_coleccion('especies');
    $establecimientos = leer_coleccion('establecimientos');

    // 1. Primera revisión, para contestar rápido si falta algo
    $revision = validar_alta_animal($datos, leer_coleccion('animales'), $especies, $establecimientos, $hoy);
    if (count($revision['errores']) > 0) {
        return ['ok' => false, 'errores' => $revision['errores']];
    }
    $duplicados = posibles_duplicados($datos, leer_coleccion('animales'));
    if (count($duplicados) > 0 && !$confirmado) {
        return ['ok' => false, 'duplicados' => $duplicados,
                'errores' => ['Ya hay un animal con el mismo nombre y la misma fecha de nacimiento: ¿es otro animal? (RF-10)']];
    }

    // 2. Guardar. Con el archivo trabado se vuelve a revisar contra los animales recién leídos:
    //    si otro cargó la misma caravana un instante antes, esta alta se rechaza (RN-04, RNF-32)
    return guardar_nuevo('animales', 'ANI', $revision['documento'], $usuario_id,
        function ($animales_actuales) use ($datos, $especies, $establecimientos, $hoy) {
            return validar_alta_animal($datos, $animales_actuales, $especies, $establecimientos, $hoy)['errores'];
        });
}

// Cambio de un animal que ya existe. $aplicar recibe el animal actual y devuelve
// ['errores' => [...], 'animal' => animal cambiado, 'avisos' => [...]].
// $version_leida es la que tenía la pantalla al abrirlo: si otro guardó en el medio, no pisa (RNF-32).
function cambiar_animal($id, $version_leida, $usuario_id, $aplicar) {
    $animal = buscar_por_id(leer_coleccion('animales'), $id);
    if ($animal === null) {
        return ['ok' => false, 'errores' => ["No existe el animal $id."]];
    }
    if ($animal['version'] !== $version_leida) {
        return ['ok' => false, 'errores' => ['Otro usuario cambió este animal mientras lo tenías abierto. Volvé a abrirlo para ver los cambios.']];
    }
    $resultado = $aplicar($animal);
    if (count($resultado['errores']) > 0) {
        return ['ok' => false, 'errores' => $resultado['errores']];
    }
    $guardado = guardar_cambio('animales', $resultado['animal'], $version_leida, $usuario_id);
    $guardado['avisos'] = $resultado['avisos'] ?? [];
    return $guardado;
}
