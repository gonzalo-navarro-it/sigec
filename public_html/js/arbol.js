// P03 · Árbol genealógico. Dibuja animal -> padres -> abuelos -> ... de izquierda a derecha,
// con el borde de cada casilla según la certeza del vínculo (Prototipo P03, CU-03).

const caja = document.getElementById('mensaje');
const parametros = new URLSearchParams(window.location.search);
let idActual = null;

// Certeza: color + ícono + palabra (RNF-28); el borde punteado es el desconocido
const CERTEZA = {
    adn:         { clase: 'certeza-adn', texto: '✓ Verificado por ADN' },
    declarado:   { clase: 'certeza-declarado', texto: '⏱ Declarado' },
    desconocido: { clase: 'certeza-desconocido', texto: '? Desconocido' },
};

async function cargarArbol(id, generaciones) {
    const datos = await pedirApi('api/arbol.php?id=' + encodeURIComponent(id) + '&generaciones=' + (generaciones || 3));
    if (!datos.ok) {
        mostrarEstado(caja, 'critico', datos.mensaje);
        return;
    }
    caja.hidden = true;
    idActual = id;
    history.replaceState(null, '', 'arbol.php?id=' + encodeURIComponent(id) + '&generaciones=' + datos.generaciones);
    dibujar(datos);
}

function dibujar(datos) {
    const raiz = datos.arbol;
    document.getElementById('titulo-arbol').textContent = 'Árbol de ' + raiz.nombre + ' (' + raiz.id + ')';
    document.getElementById('ver-ficha').href = 'ficha_animal.php?id=' + encodeURIComponent(raiz.id);
    document.querySelectorAll('[data-generaciones]').forEach(function (boton) {
        boton.hidden = datos.nivel === 'publica' && boton.dataset.generaciones !== '3';
        boton.classList.toggle('activo', Number(boton.dataset.generaciones) === datos.generaciones);
    });

    // Grilla: una columna por generación; la casilla i de la generación g ocupa 2^(n-1-g) filas
    const arbol = document.getElementById('arbol');
    arbol.innerHTML = '';
    const n = datos.generaciones;
    const filas = Math.pow(2, n - 1);
    arbol.style.gridTemplateColumns = 'repeat(' + n + ', minmax(144px, 1fr))';
    arbol.style.gridTemplateRows = 'repeat(' + filas + ', auto)';

    let generacion = [raiz];
    for (let g = 0; g < n; g++) {
        const alto = filas / Math.pow(2, g);
        const siguiente = [];
        generacion.forEach(function (casilla, i) {
            const div = dibujarCasilla(casilla, g === 0);
            div.style.gridColumn = String(g + 1);
            div.style.gridRow = (i * alto + 1) + ' / span ' + alto;
            arbol.appendChild(div);
            siguiente.push(casilla && casilla.padre ? casilla.padre : null);
            siguiente.push(casilla && casilla.madre ? casilla.madre : null);
        });
        generacion = siguiente;
    }

    dibujarPanel(datos);
    document.getElementById('leyenda').textContent =
        'Borde verde: vínculo verificado por ADN · amarillo: declarado · punteado: desconocido. '
        + '⧉ marca un clon: su genealogía es la de su donante. En TE, la madre que aparece es la donante.';
    document.getElementById('zona-arbol').hidden = false;
}

function dibujarCasilla(casilla, esRaiz) {
    const certeza = esRaiz ? null : CERTEZA[(casilla && casilla.certeza) || 'desconocido'];
    const div = crear('div', null, 'casilla-arbol ' + (certeza ? certeza.clase : 'casilla-raiz'));
    if (!casilla || casilla.id === null) {
        div.appendChild(crear('span', 'Desconocido', 'casilla-nombre'));
        div.appendChild(crear('span', CERTEZA.desconocido.texto, 'casilla-certeza'));
        return div;
    }
    const nombre = crear('a', casilla.nombre, 'casilla-nombre');
    nombre.href = 'arbol.php?id=' + encodeURIComponent(casilla.id);
    nombre.title = 'Ver el árbol de ' + casilla.nombre;
    div.appendChild(nombre);
    const detalle = [casilla.id];
    if (casilla.rp) {
        detalle.push('RP ' + casilla.rp);
    }
    if (casilla.caravana) {
        detalle.push('Caravana ' + casilla.caravana);
    }
    div.appendChild(crear('span', detalle.join(' · '), 'casilla-detalle'));
    if (casilla.es_clon) {
        div.appendChild(crear('span', '⧉ Clon' + (casilla.donante ? ' de ' + casilla.donante.nombre : ''), 'casilla-clon'));
    }
    if (certeza) {
        div.appendChild(crear('span', certeza.texto, 'casilla-certeza'));
    }
    return div;
}

function dibujarPanel(datos) {
    const panel = document.getElementById('panel');
    panel.innerHTML = '';
    if (datos.nivel !== 'completa') {
        const aviso = crear('div', null, 'estado');
        mostrarEstado(aviso, 'pendiente', 'Vista pública: pedigrí de 3 generaciones.');
        panel.appendChild(aviso);
        return;
    }
    const p = datos.panel;
    panel.appendChild(crear('h3', 'Genética'));
    const lista = crear('dl', null, 'datos');
    lista.appendChild(crear('dt', 'Consanguinidad calculada'));
    lista.appendChild(crear('dd', numeroLindo(p.consanguinidad_calculada) + ' % (con los ancestros cargados, RF-21)'));
    lista.appendChild(crear('dt', 'Consanguinidad registrada'));
    lista.appendChild(crear('dd', p.consanguinidad === null ? '—' : numeroLindo(p.consanguinidad) + ' %'));
    lista.appendChild(crear('dt', 'Composición racial'));
    lista.appendChild(crear('dd', p.composicion_racial.length === 0 ? '—'
        : p.composicion_racial.map(function (c) { return numeroLindo(c.porcentaje) + ' % ' + (c.raza_id === 'RAZ-01' ? 'Angus' : c.raza_id); }).join(' · ')));
    lista.appendChild(crear('dt', 'Defectos genéticos'));
    lista.appendChild(crear('dd', p.defectos.length === 0 ? 'No es portador de defectos conocidos' : p.defectos.join(', ')));
    panel.appendChild(lista);
}

// Buscar por caravana, RFID, nombre o id
document.getElementById('form-buscar-arbol').addEventListener('submit', async function (evento) {
    evento.preventDefault();
    const texto = document.getElementById('buscar-arbol').value.trim();
    if (/^ANI-\d+$/i.test(texto)) {
        cargarArbol(texto.toUpperCase());
        return;
    }
    const datos = await pedirApi('api/animales.php?accion=buscar&texto=' + encodeURIComponent(texto));
    if (!datos.ok) {
        mostrarEstado(caja, 'critico', datos.mensaje);
    } else if (datos.animales.length === 1) {
        cargarArbol(datos.animales[0]._id);
    } else if (datos.animales.length === 0) {
        mostrarEstado(caja, 'atencion', 'No hay animales activos con esa caravana, RFID o nombre.');
    } else {
        mostrarEstado(caja, 'atencion', 'Hay varios animales que coinciden: escribí la caravana o el id.',
            datos.animales.map(function (a) { return a.nombre + ' · ' + a._id; }));
    }
});

document.querySelectorAll('[data-generaciones]').forEach(function (boton) {
    boton.addEventListener('click', function () {
        cargarArbol(idActual, Number(boton.dataset.generaciones));
    });
});
document.getElementById('imprimir').addEventListener('click', function () {
    window.print();
});

if (parametros.get('id')) {
    document.getElementById('buscar-arbol').value = parametros.get('id');
    cargarArbol(parametros.get('id'), Number(parametros.get('generaciones')) || 3);
} else {
    mostrarEstado(caja, 'pendiente', 'Escribí la caravana, el RFID, el nombre o el id del animal. Por ejemplo: 512.');
}
