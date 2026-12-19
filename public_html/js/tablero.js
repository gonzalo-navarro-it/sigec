// P02 · Tablero gerencial (RF-82) y ranking por DEP (RF-84).

const ORIGEN = { natural: 'Monta natural', ia: 'IA', te: 'TE', fiv: 'FIV', clon: 'Clon' };

function tarjeta(titulo, valor, detalle) {
    const t = crear('div', null, 'tarjeta');
    t.appendChild(crear('p', titulo, 'ayuda'));
    t.appendChild(crear('h3', String(valor)));
    if (detalle) {
        t.appendChild(crear('p', detalle));
    }
    return t;
}
function reparto(objeto, nombres) {
    return Object.keys(objeto).map(function (k) { return (nombres && nombres[k] ? nombres[k] : textoLindo(k)) + ': ' + objeto[k]; }).join(' · ');
}
function pesos(numero) {
    return '$ ' + Number(numero).toLocaleString('es-AR');
}

async function cargarTablero() {
    const datos = await pedirApi('api/tablero.php');
    if (!datos.ok) {
        mostrarEstado(document.getElementById('mensaje'), 'critico', datos.mensaje);
        return;
    }
    const i = datos.indicadores;
    const zona = document.getElementById('indicadores');
    zona.appendChild(tarjeta('Stock activo', i.stock_total, reparto(i.por_especie)));
    zona.appendChild(tarjeta('Por raza', Object.keys(i.por_raza).length + ' razas', reparto(i.por_raza)));
    zona.appendChild(tarjeta('Por categoría', i.en_venta + ' en venta', reparto(i.por_categoria)));
    zona.appendChild(tarjeta('Por origen', i.por_origen.clon ? i.por_origen.clon + ' clones' : 'Sin clones', reparto(i.por_origen, ORIGEN)));
    zona.appendChild(tarjeta('Reproducción (último año)', i.prenadas + ' preñadas', i.servicios + ' servicios · ' + i.nacimientos + ' nacimientos'));
    zona.appendChild(tarjeta('Mortandad (último año)', i.mortandad));
    zona.appendChild(tarjeta('Clonación', i.clonacion.proyectos + ' proyectos',
        i.clonacion.en_curso + ' en curso · ' + i.clonacion.clones_verificados + ' clones verificados'));
    zona.appendChild(tarjeta('Ventas y costos (último año)', pesos(i.ventas.total), i.ventas.cantidad + ' ventas · costos ' + pesos(i.costos)));
}

async function cargarRanking() {
    const caracteristica = document.getElementById('caracteristica').value;
    const datos = await pedirApi('api/tablero.php?accion=ranking&caracteristica=' + encodeURIComponent(caracteristica));
    const zona = document.getElementById('ranking');
    zona.innerHTML = '';
    if (!datos.ok) {
        zona.appendChild(crear('p', datos.mensaje));
        return;
    }
    if (datos.ranking.length === 0) {
        zona.appendChild(crear('p', 'Ningún animal tiene DEP de esa característica.'));
        return;
    }
    zona.appendChild(tabla(['Puesto', 'Animal', 'Categoría', 'DEP', 'Precisión', 'Evaluación'], datos.ranking.map(function (r, n) {
        const enlace = crear('a', r.nombre);
        enlace.href = 'ficha_animal.php?id=' + encodeURIComponent(r.id);
        return [String(n + 1), enlace, textoLindo(r.categoria), numeroLindo(r.valor, true), numeroLindo(r.precision), fechaLinda(r.fecha)];
    })));
}

if (document.getElementById('tablero').dataset.gerencia === '1') {
    cargarTablero();
}
document.getElementById('caracteristica').addEventListener('change', cargarRanking);
cargarRanking();
