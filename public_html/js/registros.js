// Pantalla genérica de registros: arma el formulario y la tabla con lo que manda la API.

const clave = document.getElementById('registro').dataset.r;
const filtroAnimal = new URLSearchParams(window.location.search).get('animal_id') || '';

async function cargar() {
    const datos = await pedirApi('api/registros.php?r=' + encodeURIComponent(clave) + (filtroAnimal ? '&animal_id=' + encodeURIComponent(filtroAnimal) : ''));
    if (!datos.ok) {
        mostrarEstado(document.getElementById('mensaje'), 'critico', datos.mensaje);
        return;
    }
    const zonaForm = document.getElementById('formulario');
    if (datos.puede_escribir && zonaForm.childElementCount === 0) {
        construirFormulario(zonaForm, 'Cargar', datos.campos, datos.opciones, 'Guardar', async function (valores) {
            valores.r = clave;
            const r = await enviarApi('api/registros.php', valores);
            if (r.ok) dibujarLista();
            return r;
        });
    }
    dibujarTabla(datos);
}

async function dibujarLista() {
    const datos = await pedirApi('api/registros.php?r=' + encodeURIComponent(clave) + (filtroAnimal ? '&animal_id=' + encodeURIComponent(filtroAnimal) : ''));
    if (datos.ok) dibujarTabla(datos);
}

function dibujarTabla(datos) {
    const zona = document.getElementById('lista');
    zona.innerHTML = '';
    zona.appendChild(crear('h3', 'Registros (' + datos.filas.length + ')'));
    if (datos.filas.length === 0) {
        zona.appendChild(crear('p', 'Todavía no hay registros.'));
        return;
    }
    // Las columnas: el id (si tiene), el documento padre (si es una lista dentro de otro) y los campos
    const columnas = [];
    if (datos.filas[0]._id) columnas.push(['_id', 'Id']);
    if (datos.filas[0]._padre) columnas.push(['_padre', 'De']);
    datos.campos.forEach(function (c) {
        if (datos.filas[0]._padre && datos.filas[0][c[0]] !== undefined && c[0].endsWith('_id') && c[0] !== 'proveedor_id') return;
        columnas.push([c[0], c[1]]);
    });
    zona.appendChild(tabla(columnas.map(function (c) { return c[1]; }), datos.filas.map(function (f) {
        return columnas.map(function (c) {
            const nombre = f['_' + c[0]];
            if (nombre && /^ANI-/.test(f[c[0]])) {
                const a = crear('a', nombre);
                a.href = 'ficha_animal.php?id=' + encodeURIComponent(f[c[0]]);
                return a;
            }
            let valor = f[c[0]];
            if (valor === undefined && c[0] === 'destino') valor = f.destino;
            if (valor === undefined && (c[0] === 'telefono' || c[0] === 'email' || c[0] === 'localidad') && f.contacto) valor = f.contacto[c[0]];
            if (c[0] === 'firmada' && f.autorizacion) valor = f.autorizacion.firmada;
            if (c[0] === 'fecha_autorizacion' && f.autorizacion) valor = f.autorizacion.fecha;
            if (c[0] === 'item_id' && f.item_banco) valor = f.item_banco.item_id;
            return celda(valor);
        });
    })));
}

cargar();
