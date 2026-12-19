<?php
// Encabezado común de las páginas internas. Necesita $titulo, $quien y la función e() definidos.
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIGEC · <?= e($titulo) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&family=Merriweather:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/sigec.css?v=20261219">
</head>
<body>
    <?php require __DIR__ . '/barra.php'; ?>
