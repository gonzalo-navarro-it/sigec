<?php
// P08 · Rodeo y reproducción: alta de un animal (RF-08).
// El servidor controla el permiso antes de mostrar nada: solo R09 y R11 (RN-01, RF-08).
require_once __DIR__ . '/api/permisos.php';
$quien = exigir_pagina('animales', ['T', 'E'], SIGEC_ROLES_ALTA_ANIMAL);

function e($texto) {
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');   // RNF-05
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIGEC · Alta de animal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&family=Merriweather:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/sigec.css?v=20261219">
</head>
<body>
    <?php require __DIR__ . '/parciales/barra.php'; ?>

    <main class="contenido">
        <p class="miga"><a href="inicio.php">Inicio</a> › Rodeo y reproducción › Alta de animal</p>
        <h2>Alta de animal</h2>

        <div id="mensaje" class="estado" hidden></div>

        <form id="form-alta" novalidate>
            <fieldset>
                <legend>Identidad</legend>
                <div class="grilla">
                    <div><label for="nombre">Nombre</label><input id="nombre" required maxlength="80"></div>
                    <div><label for="especie">Especie</label><select id="especie" required></select></div>
                    <div><label for="raza">Raza</label><select id="raza" required></select></div>
                    <div><label for="color">Color</label><select id="color" required></select></div>
                    <div><label for="sexo">Sexo</label>
                        <select id="sexo" required>
                            <option value="">Elegí…</option>
                            <option value="macho">Macho</option>
                            <option value="hembra">Hembra</option>
                        </select>
                    </div>
                    <div><label for="categoria">Categoría</label><select id="categoria" required></select></div>
                </div>
            </fieldset>

            <fieldset>
                <legend>Nacimiento</legend>
                <div class="grilla">
                    <div><label for="nacimiento">Fecha</label><input type="date" id="nacimiento" required></div>
                    <div class="casilla"><label><input type="checkbox" id="estimada"> La fecha es estimada</label></div>
                </div>
            </fieldset>

            <fieldset>
                <legend>Identificación</legend>
                <p class="ayuda" id="ayuda-identificacion">Elegí la especie para ver qué identificación pide.</p>
                <div class="grilla" id="identificaciones"></div>
            </fieldset>

            <fieldset>
                <legend>Origen y genealogía</legend>
                <div class="grilla">
                    <div><label for="origen">Origen</label>
                        <select id="origen" required>
                            <option value="">Elegí…</option>
                            <option value="natural">Monta natural</option>
                            <option value="ia">Inseminación artificial (IA)</option>
                            <option value="te">Transferencia embrionaria (TE)</option>
                            <option value="fiv">Fecundación in vitro (FIV)</option>
                            <option value="clon">Clon</option>
                        </select>
                    </div>
                </div>
                <div class="grilla" id="bloque-padres">
                    <div><label for="padre">Padre</label><select id="padre"></select></div>
                    <div><label for="padre-certeza">Certeza del padre</label>
                        <select id="padre-certeza"><option value="declarado">Declarado</option><option value="desconocido">Desconocido</option></select>
                    </div>
                    <div><label for="madre">Madre <span class="ayuda" id="ayuda-madre"></span></label><select id="madre"></select></div>
                    <div><label for="madre-certeza">Certeza de la madre</label>
                        <select id="madre-certeza"><option value="declarado">Declarado</option><option value="desconocido">Desconocido</option></select>
                    </div>
                </div>
                <div class="grilla" id="bloque-donante" hidden>
                    <div><label for="donante">Donante genético</label><select id="donante"></select></div>
                </div>
            </fieldset>

            <fieldset>
                <legend>Ubicación</legend>
                <div class="grilla">
                    <div><label for="establecimiento">Establecimiento</label><select id="establecimiento" required></select></div>
                    <div><label for="potrero">Potrero</label><select id="potrero" required></select></div>
                </div>
                <div class="casilla" id="bloque-faena" hidden>
                    <label><input type="checkbox" id="no-apto-faena"> No apto para faena (queda así toda su vida)</label>
                </div>
            </fieldset>

            <button type="submit">Dar de alta</button>
        </form>
    </main>
    <script src="js/semaforo.js?v=20261219"></script>
    <script src="js/comun.js?v=20261219"></script>
    <script src="js/alta_animal.js?v=20261219"></script>
</body>
</html>
