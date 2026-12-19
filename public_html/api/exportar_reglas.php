<?php
// Exportación a planilla (P15, CU-19; RF-86, RF-96, RNF-26, RNF-27, RN-19; Diccionario §9).
// Funciones "puras": arman las hojas y el CSV; no leen ni escriben archivos.

require_once __DIR__ . '/genetica_reglas.php';
require_once __DIR__ . '/consanguinidad_reglas.php';

// RNF-27: un texto que empieza con = + - @ se neutraliza con un apóstrofo, así Excel no lo ejecuta como fórmula
function neutralizar($texto) {
    return preg_match('/^[=+\-@]/', $texto) ? "'" . $texto : $texto;
}

// Un valor a celda: fechas dd/mm/aaaa, decimales con coma, lógicos SI/NO (RNF-26, Diccionario §9)
function celda_csv($valor) {
    if ($valor === null) {
        return '';
    }
    if (is_bool($valor)) {
        return $valor ? 'SI' : 'NO';
    }
    if (is_int($valor) || is_float($valor)) {
        return str_replace('.', ',', (string) $valor);   // un número nunca se neutraliza: -0,5 es un DEP válido
    }
    $texto = (string) $valor;
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})(T(\d{2}:\d{2}))?$/', $texto, $m)) {
        return "$m[3]/$m[2]/$m[1]" . (isset($m[5]) ? " $m[5]" : '');
    }
    return neutralizar($texto);
}

// Arma el CSV: UTF-8 con BOM (para que Excel lea tildes y eñes), punto y coma, comillas si hace falta
function a_csv($encabezados, $filas) {
    $linea = function ($valores) {
        return implode(';', array_map(function ($v) {
            $t = (string) $v;
            return preg_match('/[;"\r\n]/', $t) ? '"' . str_replace('"', '""', $t) . '"' : $t;
        }, $valores));
    };
    $salida = "\xEF\xBB\xBF" . $linea($encabezados) . "\r\n";
    foreach ($filas as $fila) {
        $salida .= $linea(array_map('celda_csv', $fila)) . "\r\n";
    }
    return $salida;
}

// ---------- animales, aplanado como dice el Diccionario §9.1 ----------
// $nivel: lo que el rol ve de la genética (nivel_genetica de la P04). Sin nivel "completa",
// no salen las hojas ADN ni DEP ni las columnas de padres y consanguinidad (RN-19, RF-86).
function hojas_animales($nivel) {
    $hojas = ['Animales', 'Identificaciones', 'Pesadas', 'Sanidad'];
    return $nivel === 'completa' ? array_merge($hojas, ['ADN', 'DEP']) : $hojas;
}

function hoja_animales($hoja, $animales, $especies, $nivel) {
    $completa = $nivel === 'completa';
    $nombre_especie = array_column($especies, 'nombre', '_id');
    $raza = function ($a) use ($especies) {
        foreach ($especies as $e) {
            foreach ($e['razas'] as $r) {
                if ($e['_id'] === $a['especie_id'] && $r['id'] === $a['raza_id']) {
                    return $r['nombre'];
                }
            }
        }
        return $a['raza_id'];
    };
    $filas = [];
    switch ($hoja) {
        case 'Animales':
            $encabezados = ['ID', 'Nombre', 'Especie', 'Raza', 'Color', 'Sexo', 'Categoria', 'Nacimiento', 'Exacta', 'Origen', 'Estado', 'En venta', 'Potrero'];
            if ($completa) {
                array_push($encabezados, 'ID padre', 'Certeza padre', 'ID madre', 'Certeza madre', 'Consanguinidad');
            }
            foreach ($animales as $a) {
                $fila = [$a['_id'], $a['nombre'], $nombre_especie[$a['especie_id']] ?? '', $raza($a), $a['color'], $a['sexo'], $a['categoria'],
                         $a['nacimiento']['fecha'], $a['nacimiento']['exacta'], $a['origen'], $a['estado'], $a['en_venta'], $a['ubicacion']['potrero_id']];
                if ($completa) {
                    array_push($fila, $a['padre']['id'], $a['padre']['certeza'], $a['madre']['id'], $a['madre']['certeza'],
                               $a['consanguinidad'] ?? consanguinidad_animal($a['_id'], $animales));
                }
                $filas[] = $fila;
            }
            return [$encabezados, $filas];
        case 'Identificaciones':
            foreach ($animales as $a) {
                foreach ($a['identificaciones'] as $i) {
                    $filas[] = [$a['_id'], $i['tipo'], $i['codigo'], $i['alta'], $i['baja']];
                }
            }
            return [['ID animal', 'Tipo', 'Codigo', 'Alta', 'Baja'], $filas];
        case 'Pesadas':
            foreach ($animales as $a) {
                foreach ($a['pesadas'] ?? [] as $p) {
                    $filas[] = [$a['_id'], $p['fecha'], $p['kg']];
                }
            }
            return [['ID animal', 'Fecha', 'Kg'], $filas];
        case 'Sanidad':
            foreach ($animales as $a) {
                foreach ($a['sanidad'] ?? [] as $s) {
                    $filas[] = [$a['_id'], $s['tipo'], $s['producto'], $s['lote'], $s['dosis'], $s['fecha'], $s['retiro_hasta'], $s['proximo']];
                }
            }
            return [['ID animal', 'Tipo', 'Producto', 'Lote', 'Dosis', 'Fecha', 'Retiro hasta', 'Proximo'], $filas];
        case 'ADN':
            if (!$completa) {
                return null;
            }
            foreach ($animales as $a) {
                foreach ($a['adn'] ?? [] as $m) {
                    $filas[] = [$a['_id'], $m['muestra'], $m['laboratorio'], $m['tipo'], $m['fecha'], $m['resultado']];
                }
            }
            return [['ID animal', 'Muestra', 'Laboratorio', 'Tipo', 'Fecha', 'Resultado'], $filas];
        case 'DEP':
            if (!$completa) {
                return null;
            }
            foreach ($animales as $a) {
                foreach ($a['dep'] ?? [] as $d) {
                    $filas[] = [$a['_id'], $d['caracteristica'], $d['valor'], $d['precision'], $d['fecha'], $d['fuente'], $d['publico']];
                }
            }
            return [['ID animal', 'Caracteristica', 'DEP', 'Precision', 'Fecha', 'Fuente', 'Publico'], $filas];
    }
    return null;
}

// ---------- Cualquier otra colección (RF-96) ----------
// Cada campo simple es una columna, cada objeto se abre en columnas con nombre compuesto
// (contacto.email) y cada lista va a su propia hoja, repitiendo el id del documento.
function aplanar($documento, $prefijo = '') {
    $columnas = [];
    $listas = [];
    foreach ($documento as $clave => $valor) {
        if (str_starts_with((string) $clave, '_') && $clave !== '_id' || str_ends_with((string) $clave, '_hash')) {
            continue;   // auxiliares de pantalla y secretos: nunca se exportan
        }
        $nombre = $prefijo === '' ? $clave : "$prefijo.$clave";
        if (is_array($valor) && array_is_list($valor) && count($valor) > 0 && is_array($valor[0])) {
            $listas[$nombre] = $valor;
        } elseif (is_array($valor) && !array_is_list($valor)) {
            [$sub, $sub_listas] = aplanar($valor, $nombre);
            $columnas += $sub;
            $listas += $sub_listas;
        } elseif (is_array($valor)) {
            $columnas[$nombre] = implode(', ', array_map('strval', $valor));
        } else {
            $columnas[$nombre] = $valor;
        }
    }
    return [$columnas, $listas];
}

// Las hojas de una colección: 'principal' y una por cada lista encontrada
function hojas_genericas($documentos) {
    $hojas = ['principal' => [[], []]];
    $todas_columnas = [];
    $filas = [];
    foreach ($documentos as $doc) {
        [$columnas, $listas] = aplanar($doc);
        $filas[] = $columnas;
        $todas_columnas += array_flip(array_keys($columnas));
        foreach ($listas as $nombre => $lista) {
            foreach ($lista as $item) {
                [$cols] = aplanar($item);
                $hojas[$nombre][] = ['ID' => $doc['_id'] ?? ''] + $cols;
            }
        }
    }
    $encabezados = array_keys($todas_columnas);
    $resultado = ['principal' => [$encabezados, array_map(fn($f) => array_map(fn($c) => $f[$c] ?? null, $encabezados), $filas)]];
    foreach ($hojas as $nombre => $items) {
        if ($nombre === 'principal' || count($items) === 0) {
            continue;
        }
        $enc = array_keys(array_merge(...array_map(fn($i) => array_fill_keys(array_keys($i), true), $items)));
        $resultado[$nombre] = [$enc, array_map(fn($i) => array_map(fn($c) => $i[$c] ?? null, $enc), $items)];
    }
    return $resultado;
}

// ---------- M-8: la misma hoja en .xlsx (RF-96) ----------
// Un .xlsx es un ZIP con archivos XML. XAMPP y muchos hostings no traen la extensión zip, así que
// el ZIP se arma acá a mano, sin comprimir ("stored"): Excel y LibreOffice lo abren igual.
// Las celdas van como texto en línea o como número: nunca como fórmula (no hace falta neutralizar).

// Una celda: números como número, fechas dd/mm/aaaa, lógicos SI/NO, el resto como texto
function celda_xlsx($valor, $referencia) {
    if ($valor === null || $valor === '') {
        return '';
    }
    if (is_int($valor) || is_float($valor)) {
        return '<c r="' . $referencia . '"><v>' . $valor . '</v></c>';
    }
    $texto = is_bool($valor) ? ($valor ? 'SI' : 'NO') : (string) $valor;
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})(T(\d{2}:\d{2}))?$/', $texto, $m)) {
        $texto = "$m[3]/$m[2]/$m[1]" . (isset($m[5]) ? " $m[5]" : '');
    }
    $texto = htmlspecialchars($texto, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    return '<c r="' . $referencia . '" t="inlineStr"><is><t xml:space="preserve">' . $texto . '</t></is></c>';
}

// La letra de una columna: 0 -> A, 25 -> Z, 26 -> AA
function columna_xlsx($n) {
    $letras = '';
    for ($n++; $n > 0; $n = intdiv($n - 1, 26)) {
        $letras = chr(65 + ($n - 1) % 26) . $letras;
    }
    return $letras;
}

// Arma el ZIP con los archivos dados (nombre => contenido), sin comprimir
function zip_sin_comprimir($archivos) {
    $datos = '';
    $central = '';
    foreach ($archivos as $nombre => $contenido) {
        $crc = crc32($contenido);
        $largo = strlen($contenido);
        $encabezado = pack('VvvvvvVVVvv', 0x04034b50, 20, 0x0800, 0, 0, 0x21, $crc, $largo, $largo, strlen($nombre), 0);
        $central .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0x0800, 0, 0, 0x21, $crc, $largo, $largo,
                         strlen($nombre), 0, 0, 0, 0, 0, strlen($datos)) . $nombre;
        $datos .= $encabezado . $nombre . $contenido;
    }
    return $datos . $central . pack('VvvvvVVv', 0x06054b50, 0, 0, count($archivos), count($archivos), strlen($central), strlen($datos), 0);
}

// La planilla entera: una hoja con los encabezados en negrita y las filas
function a_xlsx($encabezados, $filas, $nombre_hoja = 'Hoja1') {
    $xml_fila = function ($valores, $numero, $negrita) {
        $celdas = '';
        foreach (array_values($valores) as $i => $v) {
            $celda = celda_xlsx($v, columna_xlsx($i) . $numero);
            $celdas .= $negrita ? str_replace('<c r=', '<c s="1" r=', $celda) : $celda;
        }
        return '<row r="' . $numero . '">' . $celdas . '</row>';
    };
    $filas_xml = $xml_fila($encabezados, 1, true);
    foreach (array_values($filas) as $i => $fila) {
        $filas_xml .= $xml_fila($fila, $i + 2, false);
    }
    $hoja = htmlspecialchars(mb_substr(preg_replace('/[\[\]\*\?\/\\:]/', ' ', $nombre_hoja), 0, 31), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
    return zip_sin_comprimir([
        '[Content_Types].xml' => $xml . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>',
        '_rels/.rels' => $xml . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>',
        'xl/workbook.xml' => $xml . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>'
            . '<sheet name="' . $hoja . '" sheetId="1" r:id="rId1"/></sheets></workbook>',
        'xl/_rels/workbook.xml.rels' => $xml . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>',
        'xl/styles.xml' => $xml . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            . '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
            . '<borders count="1"><border/></borders><cellStyleXfs count="1"><xf/></cellStyleXfs>'
            . '<cellXfs count="2"><xf fontId="0"/><xf fontId="1" applyFont="1"/></cellXfs></styleSheet>',
        'xl/worksheets/sheet1.xml' => $xml . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetData>' . $filas_xml . '</sheetData></worksheet>',
    ]);
}
