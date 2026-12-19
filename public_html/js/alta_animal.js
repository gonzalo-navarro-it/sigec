// P08 · Alta de animal (RF-08). Llena los menús desde los catálogos y manda el alta a la API.
// Ayuda a cargar bien, pero quien decide es el servidor: vuelve a validar todo.

const caja = document.getElementById('mensaje');
const campo = function (id) { return document.getElementById(id); };

let especies = [];
let establecimientos = [];
let candidatos = [];   // animales activos de la especie elegida (para padre, madre y donante)

// Llena un <select> con opciones { valor, texto }
function llenar(select, opciones, primera) {
    select.innerHTML = '';
    const inicial = document.createElement('option');
    inicial.value = '';
    inicial.textContent = primera || 'Elegí…';
    select.appendChild(inicial);
    opciones.forEach(function (opcion) {
        const elemento = document.createElement('option');
        elemento.value = opcion.valor;
        elemento.textContent = opcion.texto;
        select.appendChild(elemento);
    });
}

function especieElegida() {
    return especies.find(function (e) { return e._id === campo('especie').value; });
}

// Texto de un animal en los menús: "Capitán 512 · caravana 512 · nac. 14/08/2024"
function textoAnimal(animal) {
    const caravana = animal.identificaciones.caravana_visual || animal.identificaciones.microchip || '';
    const fecha = animal.nacimiento.fecha.split('-').reverse().join('/');
    return animal.nombre + (caravana ? ' · ' + caravana : '') + ' · nac. ' + fecha + ' · ' + animal._id;
}

// 1. Al abrir la pantalla: traer los catálogos
async function cargarCatalogos() {
    try {
        const respuesta = await fetch('api/catalogos.php');
        const datos = await respuesta.json();
        if (!datos.ok) {
            mostrarEstado(caja, 'critico', datos.mensaje);
            return;
        }
        especies = datos.especies;
        establecimientos = datos.establecimientos;
        llenar(campo('especie'), especies.map(function (e) { return { valor: e._id, texto: e.nombre }; }));
        llenar(campo('establecimiento'), establecimientos.map(function (e) { return { valor: e._id, texto: e.nombre }; }));
        if (establecimientos.length === 1) {
            campo('establecimiento').value = establecimientos[0]._id;
            alCambiarEstablecimiento();
        }
        alCambiarEspecie();
    } catch (error) {
        mostrarEstado(caja, 'critico', 'No se pudo conectar con el servidor.');
    }
}

// 2. Al elegir la especie: razas, categorías, identificaciones obligatorias y posibles padres
async function alCambiarEspecie() {
    const especie = especieElegida();
    llenar(campo('raza'), especie ? especie.razas.map(function (r) { return { valor: r.id, texto: r.nombre }; }) : []);
    llenar(campo('categoria'), especie ? especie.categorias.map(function (c) { return { valor: c, texto: textoLindo(c) }; }) : []);
    if (especie && especie.razas.length === 1) {
        campo('raza').value = especie.razas[0].id;
    }
    alCambiarRaza();

    // Identificaciones obligatorias de la especie (RF-08)
    const contenedor = campo('identificaciones');
    contenedor.innerHTML = '';
    if (especie) {
        campo('ayuda-identificacion').textContent = 'Obligatorias en ' + especie.nombre + ': '
            + especie.identificacion_obligatoria.map(textoLindo).join(' y ') + '.';
        especie.identificacion_obligatoria.forEach(function (tipo) {
            const div = document.createElement('div');
            const etiqueta = document.createElement('label');
            etiqueta.htmlFor = 'id-' + tipo;
            etiqueta.textContent = textoLindo(tipo);
            const entrada = document.createElement('input');
            entrada.id = 'id-' + tipo;
            entrada.dataset.tipo = tipo;
            entrada.required = true;
            div.appendChild(etiqueta);
            div.appendChild(entrada);
            contenedor.appendChild(div);
        });
    }

    campo('bloque-faena').hidden = !(especie && especie.nombre === 'Equino');   // RN-27

    // Posibles padres, madres y donantes: animales activos de la misma especie
    candidatos = [];
    if (especie) {
        try {
            const respuesta = await fetch('api/animales.php?accion=candidatos&especie_id=' + encodeURIComponent(especie._id));
            const datos = await respuesta.json();
            candidatos = datos.ok ? datos.animales : [];
        } catch (error) {
            candidatos = [];
        }
    }
    llenarProgenitores();
}

function llenarProgenitores() {
    const machos  = candidatos.filter(function (a) { return a.sexo === 'macho'; });
    const hembras = candidatos.filter(function (a) { return a.sexo === 'hembra'; });
    const opcion  = function (a) { return { valor: a._id, texto: textoAnimal(a) }; };
    llenar(campo('padre'), machos.map(opcion), 'Desconocido');
    llenar(campo('madre'), hembras.map(opcion), 'Desconocida');
    llenar(campo('donante'), candidatos.map(opcion));
}

function alCambiarRaza() {
    const especie = especieElegida();
    const raza = especie ? especie.razas.find(function (r) { return r.id === campo('raza').value; }) : null;
    llenar(campo('color'), raza ? raza.colores.map(function (c) { return { valor: c, texto: textoLindo(c) }; }) : []);   // RN-35
}

function alCambiarEstablecimiento() {
    const establecimiento = establecimientos.find(function (e) { return e._id === campo('establecimiento').value; });
    llenar(campo('potrero'), establecimiento ? establecimiento.potreros.map(function (p) {
        return { valor: p.id, texto: p.nombre + ' (' + p.id + ')' };
    }) : []);
}

// Clon: sin padre ni madre, con donante (RN-07). TE: la madre es la donante del embrión (RN-06)
function alCambiarOrigen() {
    const origen = campo('origen').value;
    campo('bloque-padres').hidden = origen === 'clon';
    campo('bloque-donante').hidden = origen !== 'clon';
    campo('ayuda-madre').textContent = origen === 'te' ? '(la donante del embrión, no la receptora)' : '';
}

// 3. Enviar el alta
async function enviar(evento) {
    evento.preventDefault();
    caja.hidden = true;

    const identificaciones = {};
    document.querySelectorAll('#identificaciones input').forEach(function (entrada) {
        identificaciones[entrada.dataset.tipo] = entrada.value.trim();
    });
    const esClon = campo('origen').value === 'clon';

    const datos = {
        nombre: campo('nombre').value.trim(),
        especie_id: campo('especie').value,
        raza_id: campo('raza').value,
        color: campo('color').value,
        sexo: campo('sexo').value,
        categoria: campo('categoria').value,
        nacimiento: { fecha: campo('nacimiento').value, exacta: !campo('estimada').checked },
        origen: campo('origen').value,
        ubicacion: { establecimiento_id: campo('establecimiento').value, potrero_id: campo('potrero').value },
        identificaciones: identificaciones,
        padre: esClon ? {} : { id: campo('padre').value, certeza: campo('padre-certeza').value },
        madre: esClon ? {} : { id: campo('madre').value, certeza: campo('madre-certeza').value },
        donante_id: esClon ? campo('donante').value : '',
        apto_faena: !campo('no-apto-faena').checked,
    };
    enviarDatos(datos);
}

let ultimoEnvio = null;
async function enviarDatos(datos) {
    ultimoEnvio = datos;
    caja.hidden = true;
    try {
        const respuesta = await fetch('api/animales.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(datos),
        });
        const resultado = await respuesta.json();
        if (resultado.ok) {
            mostrarEstado(caja, 'correcto', 'Se dio de alta ' + resultado.animal.nombre + ' con el id ' + resultado.animal._id + '.');
            campo('form-alta').reset();
            if (establecimientos.length === 1) {
                campo('establecimiento').value = establecimientos[0]._id;
            }
            alCambiarEstablecimiento();
            alCambiarEspecie();
            alCambiarOrigen();
        } else if (resultado.duplicados) {
            // RF-10: posible duplicado. No es un error: si es otro animal, se guarda igual.
            mostrarEstado(caja, 'atencion', resultado.mensaje, resultado.duplicados);
            const boton = crear('button', 'Es otro animal: guardar igual', 'boton-chico');
            boton.type = 'button';
            boton.addEventListener('click', function () {
                ultimoEnvio.confirmar_duplicado = true;
                enviarDatos(ultimoEnvio);
            });
            caja.appendChild(boton);
        } else {
            mostrarEstado(caja, 'critico', resultado.mensaje, resultado.errores);
        }
    } catch (error) {
        mostrarEstado(caja, 'critico', 'No se pudo conectar con el servidor. El animal no se guardó.');
    }
    caja.scrollIntoView({ behavior: 'smooth' });
}

campo('especie').addEventListener('change', alCambiarEspecie);
campo('raza').addEventListener('change', alCambiarRaza);
campo('establecimiento').addEventListener('change', alCambiarEstablecimiento);
campo('origen').addEventListener('change', alCambiarOrigen);
campo('form-alta').addEventListener('submit', enviar);
cargarCatalogos();
