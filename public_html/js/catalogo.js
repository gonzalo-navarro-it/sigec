// P12 Catálogo público y P13 Ficha pública (CU-17, RF-73). Sin sesión: solo datos públicos.

const caja = document.getElementById('mensaje');
const parametros = new URLSearchParams(window.location.search);
let animalActual = null;

const NOMBRES_DEP = {
    peso_nacer: ['Peso al nacer', 'kg'], peso_destete: ['Peso al destete', 'kg'], peso_final: ['Peso final', 'kg'],
    circunferencia_escrotal: ['Circunferencia escrotal', 'cm'], area_ojo_bife: ['Área de ojo de bife', 'cm²'],
    grasa_intramuscular: ['Grasa intramuscular', '%'],
};
function textoDep(d) {
    const n = NOMBRES_DEP[d.caracteristica] || [textoLindo(d.caracteristica), ''];
    return n[0] + ' ' + numeroLindo(d.valor, true) + (n[1] ? ' ' + n[1] : '');
}
function plural(categoria) {
    return textoLindo(categoria) + (categoria.endsWith('a') || categoria.endsWith('o') ? 's' : 'es');
}

// ---------- P12 ----------
async function cargarCatalogo() {
    const categoria = document.getElementById('filtro-categoria').value || '';
    const color = document.getElementById('filtro-color').value || '';
    const datos = await fetch('api/catalogo.php?accion=lista&categoria=' + encodeURIComponent(categoria)
                              + '&color=' + encodeURIComponent(color)).then(function (r) { return r.json(); })
        .catch(function () { return { ok: false, mensaje: 'No se pudo conectar con el servidor.' }; });
    if (!datos.ok) {
        mostrarEstado(caja, 'critico', datos.mensaje);
        return;
    }
    llenarFiltro('filtro-categoria', datos.categorias, 'Todas', plural);
    llenarFiltro('filtro-color', datos.colores, 'Todos', textoLindo);

    const zona = document.getElementById('tarjetas');
    zona.innerHTML = '';
    if (datos.animales.length === 0) {
        zona.appendChild(crear('p', 'No hay reproductores en venta con esos filtros.'));
        return;
    }
    datos.animales.forEach(function (a) {
        const tarjeta = crear('a', null, 'tarjeta tarjeta-animal');
        tarjeta.href = 'catalogo.html?id=' + encodeURIComponent(a.id);
        tarjeta.appendChild(crear('div', null, 'foto-aurea'));
        tarjeta.appendChild(crear('h3', a.nombre));
        tarjeta.appendChild(crear('p', textoLindo(a.categoria) + ' · ' + a.edad, 'ayuda'));
        // Raza y color como etiquetas; el ADN con el semáforo (color + ícono + palabra, RNF-28)
        const etiquetas = crear('div', null, 'etiquetas');
        etiquetas.appendChild(crear('span', a.raza, 'etiqueta'));
        etiquetas.appendChild(crear('span', textoLindo(a.color), 'etiqueta etiqueta-' + a.color));
        tarjeta.appendChild(etiquetas);
        const adn = crear('p', null, 'estado estado-chico');
        mostrarEstado(adn, a.adn_verificado ? 'correcto' : 'atencion', a.adn_verificado ? 'ADN verificado' : 'filiación declarada');
        tarjeta.appendChild(adn);
        if (a.dep.length > 0) {
            tarjeta.appendChild(crear('p', a.dep.slice(0, 2).map(textoDep).join(' · '), 'ayuda'));
        }
        tarjeta.appendChild(crear('p', 'Precio: consultá', 'tarjeta-precio'));
        zona.appendChild(tarjeta);
    });
}

// Llena un filtro solo la primera vez, para no perder lo elegido
function llenarFiltro(id, valores, todos, texto) {
    const select = document.getElementById(id);
    if (select.options.length > 0) {
        return;
    }
    const inicial = crear('option', todos);
    inicial.value = '';
    select.appendChild(inicial);
    valores.forEach(function (v) {
        const o = crear('option', texto(v));
        o.value = v;
        select.appendChild(o);
    });
}

// ---------- P13 ----------
async function cargarFicha(id) {
    const datos = await fetch('api/catalogo.php?accion=ficha&id=' + encodeURIComponent(id)).then(function (r) { return r.json(); })
        .catch(function () { return { ok: false, mensaje: 'No se pudo conectar con el servidor.' }; });
    document.getElementById('vista-catalogo').hidden = true;
    if (!datos.ok) {
        mostrarEstado(caja, 'atencion', datos.mensaje + ' Volvé al catálogo para ver los que están en venta.');
        return;
    }
    const a = datos.animal;
    animalActual = a;
    document.title = 'SIGEC · ' + a.nombre;
    document.getElementById('miga-nombre').textContent = a.nombre;
    document.getElementById('ficha-nombre').textContent = a.nombre;
    const lista = document.getElementById('ficha-datos');
    [['Raza y color', a.raza + ' ' + a.color], ['Categoría', textoLindo(a.categoria)], ['Edad', a.edad]].forEach(function (par) {
        lista.appendChild(crear('dt', par[0]));
        lista.appendChild(crear('dd', par[1]));
    });
    mostrarEstado(document.getElementById('ficha-adn'), a.adn_verificado ? 'correcto' : 'atencion',
                  a.adn_verificado ? 'Filiación verificada por ADN.' : 'Filiación declarada, sin ADN.');
    const dep = document.getElementById('ficha-dep');
    dep.appendChild(a.dep.length === 0 ? crear('p', 'Sin DEP publicadas.')
        : tabla(['Característica', 'DEP', 'Precisión'], a.dep.map(function (d) {
            const n = NOMBRES_DEP[d.caracteristica] || [textoLindo(d.caracteristica), ''];
            return [n[0], numeroLindo(d.valor, true) + (n[1] ? ' ' + n[1] : ''), numeroLindo(d.precision)];
        })));
    dibujarPedigri(a.pedigri);
    document.getElementById('vista-ficha').hidden = false;
}

// Pedigrí de 3 generaciones con el mismo dibujo que la P03, sin enlaces internos
function dibujarPedigri(raiz) {
    const zona = document.getElementById('ficha-pedigri');
    zona.style.gridTemplateColumns = 'repeat(3, minmax(120px, 1fr))';
    let generacion = [raiz];
    for (let g = 0; g < 3; g++) {
        const alto = 4 / Math.pow(2, g);
        const siguiente = [];
        generacion.forEach(function (c, i) {
            const certeza = g === 0 ? 'casilla-raiz' : 'certeza-' + ((c && c.certeza) || 'desconocido');
            const div = crear('div', null, 'casilla-arbol ' + certeza);
            div.appendChild(crear('span', c && c.nombre ? c.nombre : 'Desconocido', 'casilla-nombre'));
            if (g > 0) {
                const t = { adn: '✓ ADN', declarado: '⏱ Declarado', desconocido: '? Desconocido' }[(c && c.certeza) || 'desconocido'];
                div.appendChild(crear('span', t, 'casilla-certeza'));
            }
            div.style.gridColumn = String(g + 1);
            div.style.gridRow = (i * alto + 1) + ' / span ' + alto;
            zona.appendChild(div);
            siguiente.push(c && c.padre ? c.padre : null, c && c.madre ? c.madre : null);
        });
        generacion = siguiente;
    }
}

// "Consultar": la consulta llega a Ventas y el cliente recibe un código para P14 (CU-17)
document.getElementById('form-consulta').addEventListener('submit', async function (evento) {
    evento.preventDefault();
    const valor = function (id) { return document.getElementById(id).value.trim(); };
    const resultado = await fetch('api/catalogo.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ accion: 'consultar', animal_id: animalActual.id, nombre: valor('c-nombre'), cuit: valor('c-cuit'),
                               email: valor('c-email'), telefono: valor('c-telefono'), localidad: valor('c-localidad'), mensaje: valor('c-mensaje') }),
    }).then(function (r) { return r.json(); }).catch(function () { return { ok: false, mensaje: 'No se pudo conectar con el servidor.' }; });
    const zona = document.getElementById('codigo-consulta');
    if (!resultado.ok) {
        mostrarEstado(zona, 'critico', resultado.mensaje, resultado.errores);
        return;
    }
    // M-13: el código grande, con botón Copiar y el aviso de guardarlo
    mostrarEstado(zona, 'correcto', 'Recibimos tu consulta.');
    const bloque = crear('div', null, 'codigo-consulta');
    bloque.appendChild(crear('p', 'Tu código de consulta', 'codigo-etiqueta'));
    bloque.appendChild(crear('p', resultado.codigo, 'codigo-grande'));
    const copiar = crear('button', 'Copiar', 'boton-chico');
    copiar.type = 'button';
    copiar.addEventListener('click', function () {
        navigator.clipboard.writeText(resultado.codigo).then(function () { copiar.textContent = 'Copiado ✓'; })
            .catch(function () { copiar.textContent = 'Seleccionalo y copialo a mano'; });
    });
    bloque.appendChild(copiar);
    bloque.appendChild(crear('p', 'Guardalo: con tu CUIT y este código ves el estado en "Mi consulta". No lo vamos a volver a mostrar.', 'codigo-aviso'));
    zona.appendChild(bloque);
    document.getElementById('form-consulta').reset();
});

document.getElementById('filtro-categoria').addEventListener('change', cargarCatalogo);
document.getElementById('filtro-color').addEventListener('change', cargarCatalogo);

if (parametros.get('id')) {
    cargarFicha(parametros.get('id'));
} else {
    cargarCatalogo();
}
