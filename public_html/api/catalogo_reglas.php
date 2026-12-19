<?php
// Reglas del lado cliente (P12 catálogo, P13 ficha pública, P14 mi consulta; CU-17, RF-73).
// Funciones "puras". Regla de oro: el cliente nunca ve datos internos, de laboratorio ni de
// clonación (CU-17). Por eso se arma cada dato público a mano, campo por campo.

require_once __DIR__ . '/genetica_reglas.php';
require_once __DIR__ . '/arbol_reglas.php';

const SIGEC_LARGO_CODIGO = 8;
const SIGEC_LETRAS_CODIGO = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';   // sin 0/O ni 1/I, que se confunden

// ¿Se puede mostrar en el catálogo? Solo activo y en venta (CU-17, paso 1)
function esta_en_venta($animal) {
    return $animal !== null && $animal['activo'] && $animal['en_venta'] === true;
}

// Edad en años y meses; si la fecha es estimada, se dice (RN-25)
function edad_texto($nacimiento, $hoy) {
    $desde = new DateTime($nacimiento['fecha']);
    $diferencia = $desde->diff(new DateTime($hoy));
    $partes = [];
    if ($diferencia->y > 0) {
        $partes[] = $diferencia->y . ($diferencia->y === 1 ? ' año' : ' años');
    }
    if ($diferencia->m > 0 || $diferencia->y === 0) {
        $partes[] = $diferencia->m . ($diferencia->m === 1 ? ' mes' : ' meses');
    }
    return implode(' y ', $partes) . ($nacimiento['exacta'] ? '' : ' (aprox.)');
}

// La tarjeta del catálogo (P12): sin ubicación, identificaciones, ADN ni datos internos
function tarjeta_publica($animal, $especies, $hoy) {
    $especie = buscar_por_id($especies, $animal['especie_id']);
    $raza = '';
    foreach ($especie['razas'] ?? [] as $una) {
        if ($una['id'] === $animal['raza_id']) {
            $raza = $una['nombre'];
        }
    }
    return [
        'id'               => $animal['_id'],
        'nombre'           => $animal['nombre'],
        'especie'          => $especie['nombre'] ?? '',
        'raza'             => $raza,
        'color'            => $animal['color'],
        'sexo'             => $animal['sexo'],
        'categoria'        => $animal['categoria'],
        'edad'             => edad_texto($animal['nacimiento'], $hoy),
        'adn_verificado'   => estado_filiacion($animal) === 'verificada',
        'dep'              => array_map(fn($d) => ['caracteristica' => $d['caracteristica'], 'valor' => $d['valor'], 'precision' => $d['precision']],
                                        dep_actuales($animal['dep'] ?? [], true)),   // solo las publicadas
    ];
}

// El pedigrí público de 3 generaciones: solo nombres y certeza, sin ids internos
function pedigri_publico($casilla) {
    $publica = ['nombre' => $casilla['nombre'] ?? null, 'certeza' => $casilla['certeza'] ?? null, 'es_clon' => $casilla['es_clon'] ?? false];
    foreach (['padre', 'madre'] as $lado) {
        if (isset($casilla[$lado])) {
            $publica[$lado] = pedigri_publico($casilla[$lado]);
        }
    }
    return $publica;
}

// La ficha pública (P13): la tarjeta más el pedigrí de 3 generaciones
function ficha_publica($animal, $animales, $especies, $hoy) {
    return tarjeta_publica($animal, $especies, $hoy)
         + ['pedigri' => pedigri_publico(armar_arbol($animales, $animal['_id'], SIGEC_GENERACIONES_MIN))];
}

// Filtros del catálogo: categoría y color (RF-73); vacío = todos
function filtrar_catalogo($animales, $categoria, $color) {
    return array_values(array_filter($animales, function ($animal) use ($categoria, $color) {
        return esta_en_venta($animal)
            && ($categoria === '' || $animal['categoria'] === $categoria)
            && ($color === '' || $animal['color'] === $color);
    }));
}

// CUIT: 11 números, con o sin guiones. Devuelve solo los números, o null si no sirve
function normalizar_cuit($cuit) {
    $numeros = preg_replace('/[\s-]/', '', is_string($cuit) ? $cuit : '');
    return preg_match('/^\d{11}$/', $numeros) ? $numeros : null;
}

function generar_codigo() {
    $codigo = '';
    for ($i = 0; $i < SIGEC_LARGO_CODIGO; $i++) {
        $codigo .= SIGEC_LETRAS_CODIGO[random_int(0, strlen(SIGEC_LETRAS_CODIGO) - 1)];
    }
    return $codigo;
}

// Valida lo que manda el cliente al tocar "Consultar". Devuelve [errores, datos limpios]
function validar_consulta($datos, $animales) {
    $errores = [];
    $animal = buscar_por_id($animales, texto_limpio($datos['animal_id'] ?? ''));
    if (!esta_en_venta($animal)) {
        $errores[] = 'Ese animal no está en venta.';
    }
    $limpio = [
        'nombre'    => texto_limpio($datos['nombre'] ?? ''),
        'cuit'      => normalizar_cuit($datos['cuit'] ?? ''),
        'telefono'  => texto_limpio($datos['telefono'] ?? ''),
        'email'     => texto_limpio($datos['email'] ?? ''),
        'localidad' => texto_limpio($datos['localidad'] ?? ''),
        'mensaje'   => texto_limpio($datos['mensaje'] ?? ''),
        'animal_id' => $animal['_id'] ?? null,
    ];
    if ($limpio['nombre'] === '') {
        $errores[] = 'Escribí tu nombre o el de tu empresa.';
    }
    if ($limpio['cuit'] === null) {
        $errores[] = 'El CUIT tiene que tener 11 números.';
    }
    if (!filter_var($limpio['email'], FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'Escribí un email válido.';
    }
    if ($limpio['telefono'] === '' || $limpio['localidad'] === '') {
        $errores[] = 'Escribí tu teléfono y tu localidad.';
    }
    if ($limpio['mensaje'] === '' || mb_strlen($limpio['mensaje']) > 1000) {
        $errores[] = 'Escribí tu consulta (hasta 1000 letras).';
    }
    return [$errores, $limpio];
}

// La consulta que se guarda en clientes.consultas (Diccionario 6.1)
function nueva_consulta($limpio, $codigo, $hoy) {
    return ['fecha' => $hoy, 'animal_id' => $limpio['animal_id'], 'mensaje' => $limpio['mensaje'],
            'estado' => 'nueva', 'codigo_hash' => password_hash($codigo, PASSWORD_DEFAULT)];
}

// P14: con el CUIT y el código, busca al cliente. Devuelve el cliente o null
function cliente_por_codigo($clientes, $cuit, $codigo) {
    $cuit = normalizar_cuit($cuit);
    $codigo = strtoupper(trim(is_string($codigo) ? $codigo : ''));
    if ($cuit === null || $codigo === '') {
        return null;
    }
    foreach ($clientes as $cliente) {
        if ($cliente['activo'] && $cliente['cuit'] === $cuit) {
            foreach ($cliente['consultas'] ?? [] as $consulta) {
                if (password_verify($codigo, $consulta['codigo_hash'])) {
                    return $cliente;
                }
            }
        }
    }
    return null;
}

// Lo que ve el cliente de sus consultas: nunca el hash ni datos internos
function consultas_publicas($cliente, $animales) {
    return array_map(fn($c) => [
        'fecha' => $c['fecha'], 'animal' => buscar_por_id($animales, $c['animal_id'])['nombre'] ?? '—',
        'mensaje' => $c['mensaje'], 'estado' => $c['estado'],
    ], $cliente['consultas'] ?? []);
}
