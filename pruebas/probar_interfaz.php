<?php
// Revisión de la interfaz leyendo el código (no hace falta Apache):
// semáforo con color + ícono + palabra (RNF-28), botones de 44 px y celular (RNF-18, RNF-30),
// número de oro (RNF-31) y escape de todo lo que se muestra (RNF-05).
// Se corre desde la terminal: C:\xampp\php\php.exe pruebas\probar_interfaz.php
// Lo que solo se ve mirando la pantalla (por ejemplo, 360 px sin desplazamiento) lo prueba Gonzalo.

require __DIR__ . '/ayudantes.php';
$publico = __DIR__ . '/../public_html/';
$css = file_get_contents($publico . 'css/sigec.css');
$paginas = array_merge(glob($publico . '*.php'), glob($publico . '*.html'), glob($publico . 'parciales/*.php'), [$publico . 'api/permisos.php']);
$scripts = glob($publico . 'js/*.js');

// 1. Los 4 estados del semáforo con los colores del Prototipo §4.2
$colores = ['correcto' => ['#DCEBDD', '#A9CBB0', '#2F5E3A'], 'pendiente' => ['#DCE6EF', '#A8BFD3', '#2F4E6B'],
            'atencion' => ['#F7EBC6', '#E3CB82', '#7A5A12'], 'critico' => ['#F6D5D0', '#E8A49A', '#8E2A20']];
$ok = true;
foreach ($colores as $estado => [$fondo, $borde, $texto]) {
    $ok = $ok && str_contains($css, ".estado-$estado") && stripos($css, "--$estado-fondo: $fondo") !== false
        && stripos($css, "--$estado-borde: $borde") !== false && stripos($css, "--$estado-texto: $texto") !== false;
}
revisar(1, 'Los 4 estados del semáforo tienen su clase y los colores pastel del Prototipo §4.2', $ok);

// 2. Todo aviso escrito en una página lleva su ícono y su palabra (RNF-28)
$iconos = ['correcto' => '✓ Correcto', 'pendiente' => 'ℹ Pendiente', 'atencion' => '⏱ Atención', 'critico' => '⚠ Crítico'];
$malos = [];
foreach ($paginas as $p) {
    preg_match_all('/class="estado estado-(\w+)"[^>]*>([^<]{0,40})/u', file_get_contents($p), $m, PREG_SET_ORDER);
    foreach ($m as [, $estado, $texto]) {
        if (!str_starts_with(trim($texto), $iconos[$estado] ?? '?') && !str_contains($texto, '$mensaje')) {
            $malos[] = basename($p) . ": $estado";
        }
    }
}
$js_semaforo = file_get_contents($publico . 'js/semaforo.js');
revisar(2, 'Cada aviso escrito en una página empieza con su ícono y su palabra, y mostrarEstado() siempre los pone'
    . (count($malos) ? ': ' . implode(', ', $malos) : ''),
    count($malos) === 0 && str_contains($js_semaforo, "estado.icono + ' ' + estado.palabra + ': '"));

// 3. Botones y campos de al menos 44 px de alto (RNF-18) y diseño para celular (RNF-30)
$alto44 = ['button {', 'input {', 'select {', '.boton-enlace {', '.boton-chico {', '.boton-salir {'];
// (una clase puede aparecer en varias reglas: alcanza con que alguna fije los 44 px)
$sin44 = array_filter($alto44, function ($regla) use ($css) {
    preg_match_all('/' . preg_quote($regla, '/') . '([^}]*)}/', $css, $m);
    return count(array_filter($m[1], fn($cuerpo) => str_contains($cuerpo, 'height: 44px'))) === 0;
});
revisar(3, 'Botones, campos y enlaces con forma de botón miden 44 px de alto; hay diseño para celular (max-width: 720px)'
    . (count($sin44) ? ': falta en ' . implode(', ', $sin44) : ''),
    count($sin44) === 0 && substr_count($css, '@media (max-width: 720px)') >= 3 && str_contains($css, 'box-sizing: border-box'));

// 4. Número de oro (RNF-31)
revisar(4, 'Número de oro: reparto 1,618 : 1 (61,8 % y 38,2 %), fotos 1,618 : 1, títulos de 34 px y medidas de Fibonacci',
    str_contains($css, '.reparto-principal { flex: 1.618;') && str_contains($css, '.reparto-lateral { flex: 1;')
    && str_contains($css, 'aspect-ratio: 1.618 / 1') && str_contains($css, '--letra-grande: 34px')
    && str_contains($css, '--espacio-1: 8px; --espacio-2: 13px; --espacio-3: 21px; --espacio-4: 34px'));

// 5. Todo lo que PHP imprime en una página pasa por e() / htmlspecialchars (RNF-05)
$sin_escapar = [];
foreach ($paginas as $p) {
    preg_match_all('/<\?=\s*(.+?)\s*\?>/', file_get_contents($p), $m);
    foreach ($m[1] as $expresion) {
        if (!preg_match('/^(e\(|htmlspecialchars\(|\$es_gerencia \?)/', $expresion)) {
            $sin_escapar[] = basename($p) . ": $expresion";
        }
    }
}
revisar(5, 'Todo lo que PHP imprime en las páginas pasa por e() (RNF-05)' . (count($sin_escapar) ? ': ' . implode(' | ', $sin_escapar) : ''),
    count($sin_escapar) === 0);

// 6. El JavaScript escribe como texto: innerHTML solo para vaciar o con el HTML ya escapado por el servidor (RNF-05)
$riesgo = [];
foreach ($scripts as $s) {
    foreach (file($s) as $n => $linea) {
        if (preg_match('/innerHTML\s*=(?!=)/', $linea) && !preg_match("/innerHTML = '';/", $linea) && !str_contains($linea, 'ya viene escapado')) {
            $riesgo[] = basename($s) . ':' . ($n + 1);
        }
    }
}
revisar(6, 'El JavaScript no arma HTML con datos: usa textContent (crear(), tabla(), mostrarEstado())' . (count($riesgo) ? ': ' . implode(', ', $riesgo) : ''),
    count($riesgo) === 0);

// 7. M-1: ningún código de los documentos (P01 a P15, RF, RNF, RN, CU) en el texto visible de las páginas;
//    lo que manda el servidor pasa por sinCodigos() antes de mostrarse (mostrarEstado y crear)
$codigo = '/\b(?:(?:RF|RNF|RN|CU)-\d+|P(?:0[1-9]|1[0-5]))\b/';
$con_codigo = [];
foreach (array_merge(glob(__DIR__ . '/../public_html/*.php'), glob(__DIR__ . '/../public_html/*.html'), glob(__DIR__ . '/../public_html/parciales/*.php')) as $p) {
    $en_script = false;
    foreach (file($p) as $n => $linea) {
        $t = ltrim($linea);
        if (str_starts_with($t, '<script')) {
            $en_script = !str_contains($t, '</script>');
        }
        if ($en_script || !str_starts_with($t, '<') || str_starts_with($t, '<?php') || str_starts_with($t, '<!--')) {
            continue;
        }
        $visible = preg_replace('/<\?=.*?\?' . '>|<[^>]*>/', ' ', $linea);   // sin etiquetas ni PHP
        if (preg_match($codigo, $visible)) {
            $con_codigo[] = basename($p) . ':' . ($n + 1);
        }
    }
}
$semaforo = file_get_contents(__DIR__ . '/../public_html/js/semaforo.js');
$comun = file_get_contents(__DIR__ . '/../public_html/js/comun.js');
revisar(7, 'M-1: las páginas no muestran códigos P0x, RF, RN ni CU, y los mensajes del servidor pasan por sinCodigos()'
    . (count($con_codigo) ? ': ' . implode(', ', $con_codigo) : ''),
    count($con_codigo) === 0 && str_contains($semaforo, 'sinCodigos(texto)') && str_contains($semaforo, 'sinCodigos(detalle)')
    && str_contains($comun, 'sinCodigos(String(texto))'));

terminar();
