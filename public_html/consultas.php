<?php
// P11 · Ventas: consultas que llegan del catálogo (CU-17, flujo alternativo; RF-72).
require_once __DIR__ . '/api/permisos.php';
$quien = exigir_pagina('comercial', ['T', 'L', 'A']);

function e($texto) {
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');   // RNF-05
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIGEC · Consultas de clientes</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&family=Merriweather:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/sigec.css?v=20261219">
</head>
<body>
    <?php require __DIR__ . '/parciales/barra.php'; ?>
    <main class="contenido contenido-ancho">
        <p class="miga"><a href="inicio.php">Inicio</a> › Ventas y remates › Consultas del catálogo</p>
        <h2>Consultas del catálogo</h2>
        <div id="mensaje" class="estado" hidden></div>
        <div id="consultas" class="bloque"></div>
    </main>
    <script src="js/semaforo.js?v=20261219"></script>
    <script src="js/comun.js?v=20261219"></script>
    <script>
        const caja = document.getElementById('mensaje');
        const ESTADO = { nueva: 'pendiente', respondida: 'correcto', cerrada: 'correcto' };

        async function cargar() {
            const datos = await pedirApi('api/consultas.php');
            const zona = document.getElementById('consultas');
            zona.innerHTML = '';
            if (!datos.ok) {
                mostrarEstado(caja, 'critico', datos.mensaje);
                return;
            }
            if (datos.consultas.length === 0) {
                zona.appendChild(crear('p', 'Todavía no llegaron consultas.'));
                return;
            }
            zona.appendChild(tabla(['Fecha', 'Cliente', 'Contacto', 'Animal', 'Consulta', 'Estado'], datos.consultas.map(function (c) {
                const contacto = c.contacto.email + ' · ' + c.contacto.telefono + ' · ' + c.contacto.localidad;
                let estado = SEMAFORO[ESTADO[c.estado]].icono + ' ' + textoLindo(c.estado);
                if (datos.puede_responder) {
                    estado = crear('select');
                    ['nueva', 'respondida', 'cerrada'].forEach(function (v) {
                        const o = crear('option', textoLindo(v));
                        o.value = v;
                        o.selected = v === c.estado;
                        estado.appendChild(o);
                    });
                    estado.setAttribute('aria-label', 'Estado de la consulta de ' + c.cliente);
                    estado.addEventListener('change', async function () {
                        const r = await enviarApi('api/consultas.php', { cliente_id: c.cliente_id, version: c.version, indice: c.indice, estado: estado.value });
                        if (r.ok) {
                            mostrarEstado(caja, 'correcto', 'Se cambió el estado de la consulta de ' + c.cliente + '.');
                        } else {
                            mostrarEstado(caja, 'critico', r.mensaje, r.errores);
                        }
                        cargar();
                    });
                }
                const animal = crear('a', c.animal);
                animal.href = 'ficha_animal.php?id=' + encodeURIComponent(c.animal_id);
                return [fechaLinda(c.fecha), c.cliente, contacto, animal, c.mensaje, estado];
            })));
        }
        cargar();
    </script>
</body>
</html>
