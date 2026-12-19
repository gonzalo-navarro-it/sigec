<?php
// El analista publica los documentos del proyecto en la carpeta que ve el administrador general
// (RF-95, RN-34). El analista es un actor externo sin usuario (Diccionario 7.4, v3.3): por eso
// publica con este script y la auditoría guarda via "script" y quién lo hizo.
// Se corre desde la terminal: C:\xampp\php\php.exe herramientas\publicar_documentos.php
// Lee número, nombre y versión de docs/0-Indice.md. Si un documento ya está publicado con la
// misma versión, no lo toca; si cambió la versión, lo actualiza (y sube su "version" de guardado).

require __DIR__ . '/../public_html/api/datos/coleccion.php';

const ANALISTA = 'Gonzalo Navarro (analista)';
$docs = __DIR__ . '/../docs/';

// Archivo de cada documento (el 7, Manual de Usuario, va al final: se publica cuando exista)
$archivos = [
    1 => '1-DERS.md', 2 => '2-Diccionario-de-Datos.md', 3 => '3-Casos-de-Uso.md', 4 => '4-Diagrama-Entidad-Relacion.md',
    5 => '5-Arquitectura.md', 6 => '6-Estrategia-de-Pruebas.md', 7 => '7-Manual-de-Usuario.md', 8 => '8-Prototipo.md',
];

// Las filas del índice: | N.º | Documento | Versión | Estado | Original |
preg_match_all('/^\| (\d) \| ([^|]+) \| ([^|]+) \|/m', file_get_contents($docs . '0-Indice.md'), $filas, PREG_SET_ORDER);

$informe = con_bloqueo('documentos', function () use ($filas, $archivos, $docs) {
    $documentos = leer_coleccion('documentos');
    $lineas = [];
    $auditar = [];
    foreach ($filas as [, $numero, $nombre, $version]) {
        $numero = (int) $numero;
        $nombre = trim($nombre);
        $version = trim($version);
        $archivo = $archivos[$numero] ?? null;
        if ($archivo === null || !is_file($docs . $archivo) || $version === '—') {
            $lineas[] = "  $numero. $nombre: todavía no existe, no se publica";
            continue;
        }
        $fecha = date('Y-m-d', filemtime($docs . $archivo));
        $ahora = ahora();
        $sello = ['fecha_hora' => $ahora, 'usuario_id' => null];
        $existente = null;
        foreach ($documentos as $i => $d) {
            if ($d['numero'] === $numero) {
                $existente = $i;
            }
        }
        if ($existente !== null && $documentos[$existente]['version_documento'] === $version) {
            $lineas[] = "  $numero. $nombre $version: ya estaba publicado";
            continue;
        }
        if ($existente === null) {
            $nuevo = ['_id' => siguiente_id($documentos, 'DOC'), 'numero' => $numero, 'nombre' => $nombre,
                      'version_documento' => $version, 'fecha' => $fecha, 'archivo' => $archivo, 'publicado_por_id' => null,
                      'activo' => true, 'creado' => $sello, 'modificado' => $sello, 'version' => 1];
            $documentos[] = $nuevo;
            $auditar[] = [$nuevo['_id'], null, ['version_documento' => $version]];
        } else {
            $antes = $documentos[$existente]['version_documento'];
            $documentos[$existente]['version_documento'] = $version;
            $documentos[$existente]['fecha'] = $fecha;
            $documentos[$existente]['modificado'] = $sello;
            $documentos[$existente]['version']++;
            $auditar[] = [$documentos[$existente]['_id'], ['version_documento' => $antes], ['version_documento' => $version]];
        }
        $lineas[] = "  $numero. $nombre $version: publicado";
    }
    escribir_coleccion('documentos', $documentos);
    return [$lineas, $auditar];
});

// Cada publicación queda en la auditoría, hecha por script (Diccionario 7.5, v3.3)
foreach ($informe[1] as [$id, $antes, $despues]) {
    registrar_auditoria('documentos', $id, 'publicacion', null, $antes, $despues, ['via' => 'script', 'hecho_por' => ANALISTA]);
}
echo "Documentos del proyecto:\n" . implode("\n", $informe[0]) . "\n";
