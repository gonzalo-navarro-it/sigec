<?php
// Revisa los animales de ejemplo cargados en sigec_datos/ (solo los LEE, no escribe nada).
// Controla los vínculos del Diccionario §8 y lo que pide la Estrategia de Pruebas (sección 5).
// Se corre con Apache encendido: C:\xampp\php\php.exe pruebas\probar_datos_ejemplo.php

require __DIR__ . '/ayudantes.php';
require __DIR__ . '/../public_html/api/animales_reglas.php';   // usa la carpeta real, solo para leer

$animales = leer_coleccion('animales');
$especies = leer_coleccion('especies');
$capitan  = buscar_por_id($animales, 'ANI-0512');

// 1. Están los tres animales de la sección 5 con sus ids fijos
revisar(1, 'Están Capitán 512 (ANI-0512), su padre ANI-0103 y su madre ANI-0287',
    $capitan !== null && $capitan['nombre'] === 'Capitán 512'
    && buscar_por_id($animales, 'ANI-0103') !== null && buscar_por_id($animales, 'ANI-0287') !== null);

// 2. Capitán: padre con ADN y madre declarada (Prototipo §7.2, P03)
revisar(2, 'Capitán: padre ANI-0103 con certeza "adn" y madre ANI-0287 "declarado"',
    $capitan['padre'] === ['id' => 'ANI-0103', 'certeza' => 'adn']
    && $capitan['madre'] === ['id' => 'ANI-0287', 'certeza' => 'declarado']);

// 3. Capitán con los datos del Prototipo §7.2
revisar(3, 'Capitán: toro Angus colorado, nacido el 14/08/2024 por IA, caravana 512 y RFID 032000000512, en POT-05',
    $capitan['raza_id'] === 'RAZ-01' && $capitan['color'] === 'colorado' && $capitan['categoria'] === 'toro'
    && $capitan['nacimiento'] === ['fecha' => '2024-08-14', 'exacta' => true] && $capitan['origen'] === 'ia'
    && resumen_animal($capitan)['identificaciones'] === ['caravana_visual' => '512', 'rfid' => '032000000512']
    && $capitan['ubicacion']['potrero_id'] === 'POT-05');

// 4. Capitán con ADN verificado y las 6 DEP de la P04
revisar(4, 'Capitán: filiación verificada por ADN y 6 DEP con valor y precisión',
    $capitan['adn'][0]['resultado'] === 'verificada' && count($capitan['dep']) === 6
    && $capitan['dep'][0] === ['caracteristica' => 'peso_nacer', 'valor' => 0.8, 'precision' => 0.62,
                               'fecha' => '2026-06-01', 'fuente' => 'Asociacion', 'publico' => true]);

// 5. Tres generaciones: Capitán -> padres -> 4 abuelos (CP-15 las necesita)
$abuelos = [];
foreach (['padre', 'madre'] as $lado) {
    $progenitor = buscar_por_id($animales, $capitan[$lado]['id']);
    foreach (['padre', 'madre'] as $lado_abuelo) {
        $abuelos[] = $progenitor[$lado_abuelo]['id'];
    }
}
revisar(5, 'Tres generaciones: los 4 abuelos existen (' . implode(', ', $abuelos) . ')',
    count(array_filter($abuelos, fn($id) => $id !== null && buscar_por_id($animales, $id) !== null)) === 4);

// 6. Todos los vínculos cumplen RN-02, RN-03 y RN-33 (Diccionario §8)
$errores = [];
foreach ($animales as $animal) {
    foreach (['padre', 'madre'] as $lado) {
        if ($animal[$lado]['id'] === null) {
            continue;
        }
        [$e] = validar_progenitor($lado, $animal[$lado], $animal['especie_id'], $animal['nacimiento']['fecha'], $animales, $animal['_id'], $animal[$lado]);   // el vínculo guardado: el ADN que ya tiene se conserva (RN-15)
        $errores = array_merge($errores, $e);
    }
}
revisar(6, 'Todos los padres y madres existen, están activos, tienen el sexo y la especie correctos, nacieron antes y no hay ciclos'
    . (count($errores) ? ': ' . implode(' | ', $errores) : ''), count($errores) === 0);

// 7. Ninguna identificación se repite y todos los colores son de su raza (RN-04, RN-35)
$codigos = [];
$colores_ok = true;
foreach ($animales as $animal) {
    foreach ($animal['identificaciones'] as $identificacion) {
        $codigos[] = $identificacion['tipo'] . ':' . $identificacion['codigo'];
    }
    $raza = array_values(array_filter(buscar_por_id($especies, $animal['especie_id'])['razas'], fn($r) => $r['id'] === $animal['raza_id']))[0];
    $colores_ok = $colores_ok && in_array($animal['color'], $raza['colores'], true);
}
revisar(7, 'Las ' . count($codigos) . ' identificaciones son únicas y cada color es de su raza',
    count($codigos) === count(array_unique($codigos)) && $colores_ok);

// 8. Campos comunes y próximo id (RN-31)
$comunes = array_filter($animales, fn($a) => isset($a['activo'], $a['version'], $a['creado'], $a['modificado']));
// (después de los 7 de ejemplo se pueden haber sumado otros: las familias de consanguinidad o altas a mano)
$mayor = max(array_map(fn($a) => (int) substr($a['_id'], 4), $animales));
revisar(8, 'Todos tienen los campos comunes y la próxima alta recibiría el número siguiente al más alto (' . siguiente_id($animales, 'ANI') . ')',
    count($animales) >= 7 && count($comunes) === count($animales) && siguiente_id($animales, 'ANI') === sprintf('ANI-%04d', $mayor + 1));

// 9. A través de Apache: el genetista encuentra a Capitán por caravana y por RFID (RF-17)
$cookies = sys_get_temp_dir() . '/sigec_prueba_ejemplo.txt';
@unlink($cookies);
$pedir = function ($ruta, $post = null) use ($cookies) {
    $curl = curl_init('http://localhost/genetica_soft/public_html/' . $ruta);
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => $cookies, CURLOPT_COOKIEJAR => $cookies]);
    if ($post !== null) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, $post);
    }
    $respuesta = json_decode((string) curl_exec($curl), true);
    curl_close($curl);
    return $respuesta;
};
$pedir('api/login.php', ['usuario' => 'genetista', 'clave' => 'CabanaDemo26']);
$por_caravana = $pedir('api/animales.php?accion=buscar&texto=512');
$por_rfid     = $pedir('api/animales.php?accion=buscar&texto=032000000512');
$pedir('api/logout.php');
@unlink($cookies);
revisar(9, 'Genetista, por la API: buscar "512" y "032000000512" devuelve a Capitán 512',
    ($por_caravana['animales'][0]['_id'] ?? '') === 'ANI-0512' && ($por_rfid['animales'][0]['_id'] ?? '') === 'ANI-0512');

terminar();
