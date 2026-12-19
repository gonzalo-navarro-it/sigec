<?php
// Convierte el Markdown de los documentos del proyecto a HTML para leerlos dentro del sistema
// (RF-95). Primero escapa TODO el texto (RNF-05) y después arma títulos, listas, tablas,
// citas, código, negrita, cursiva y enlaces. Los enlaces solo pueden ser http o https.

function md_en_linea($texto) {
    $t = htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
    $t = preg_replace('/`([^`]+)`/', '<code>$1</code>', $t);
    $t = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $t);
    $t = preg_replace('/(?<![\w*])\*([^*\n]+)\*(?![\w*])/', '<em>$1</em>', $t);
    $t = preg_replace('/\[([^\]]+)\]\((https?:\/\/[^)\s]+)\)/', '<a href="$2" target="_blank" rel="noopener noreferrer">$1</a>', $t);
    return $t;
}

function markdown_a_html($markdown) {
    $lineas = preg_split('/\r?\n/', $markdown);
    $html = [];
    $parrafo = [];
    $lista = null;   // 'ul' u 'ol'
    $en_codigo = false;
    $tabla = [];

    $cerrar_parrafo = function () use (&$parrafo, &$html) {
        if (count($parrafo) > 0) {
            $html[] = '<p>' . implode(' ', array_map('md_en_linea', $parrafo)) . '</p>';
            $parrafo = [];
        }
    };
    $cerrar_lista = function () use (&$lista, &$html) {
        if ($lista !== null) {
            $html[] = "</$lista>";
            $lista = null;
        }
    };
    $cerrar_tabla = function () use (&$tabla, &$html) {
        if (count($tabla) === 0) {
            return;
        }
        $celdas = fn($fila) => array_map('trim', explode('|', trim(trim($fila), '|')));
        $salida = '<div class="bloque"><table class="tabla"><thead><tr>';
        foreach ($celdas($tabla[0]) as $c) {
            $salida .= '<th>' . md_en_linea($c) . '</th>';
        }
        $salida .= '</tr></thead><tbody>';
        foreach (array_slice($tabla, 2) as $fila) {
            $salida .= '<tr>';
            foreach ($celdas($fila) as $c) {
                $salida .= '<td>' . md_en_linea($c) . '</td>';
            }
            $salida .= '</tr>';
        }
        $html[] = $salida . '</tbody></table></div>';
        $tabla = [];
    };

    foreach ($lineas as $linea) {
        if (str_starts_with(trim($linea), '```')) {
            $cerrar_parrafo(); $cerrar_lista(); $cerrar_tabla();
            $html[] = $en_codigo ? '</code></pre>' : '<pre><code>';
            $en_codigo = !$en_codigo;
            continue;
        }
        if ($en_codigo) {
            $html[] = htmlspecialchars($linea, ENT_QUOTES, 'UTF-8');
            continue;
        }
        if (preg_match('/^\s*\|.*\|\s*$/', $linea)) {
            $cerrar_parrafo(); $cerrar_lista();
            $tabla[] = $linea;
            continue;
        }
        $cerrar_tabla();
        if (trim($linea) === '' || trim($linea) === '---') {
            $cerrar_parrafo(); $cerrar_lista();
            continue;
        }
        if (preg_match('/^(#{1,4})\s+(.*)$/', $linea, $m)) {
            $cerrar_parrafo(); $cerrar_lista();
            $nivel = min(strlen($m[1]) + 1, 5);   // # -> h2 (el h1 es el título de la página)
            $html[] = "<h$nivel>" . md_en_linea($m[2]) . "</h$nivel>";
            continue;
        }
        if (preg_match('/^\s*>\s?(.*)$/', $linea, $m)) {
            $cerrar_parrafo(); $cerrar_lista();
            $html[] = '<blockquote>' . md_en_linea($m[1]) . '</blockquote>';
            continue;
        }
        if (preg_match('/^\s*([-*]|\d+\.)\s+(.*)$/', $linea, $m)) {
            $cerrar_parrafo();
            $tipo = ctype_digit($m[1][0]) ? 'ol' : 'ul';
            if ($lista !== $tipo) {
                $cerrar_lista();
                $html[] = "<$tipo>";
                $lista = $tipo;
            }
            $html[] = '<li>' . md_en_linea(preg_replace('/^\[[ x]\]\s*/', '', $m[2])) . '</li>';
            continue;
        }
        $cerrar_lista();
        $parrafo[] = trim($linea);
    }
    $cerrar_parrafo(); $cerrar_lista(); $cerrar_tabla();
    if ($en_codigo) {
        $html[] = '</code></pre>';
    }
    return implode("\n", $html);
}
