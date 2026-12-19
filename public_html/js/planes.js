// P05 · Planificador de cruzas. Calcula la consanguinidad y la composición racial esperadas
// de la cría, avisa si supera el umbral o si los dos son portadores del mismo defecto, y
// guarda el plan para que la gerencia lo apruebe (CU-05).

const caja = document.getElementById('mensaje');
let candidatos = [];
let evaluacionActual = null;
let puedeCrear = false;
let puedeDecidir = false;
let umbral = 6.25;

function opcion(select, valor, texto) {
    const o = crear('option', texto);
    o.value = valor;
    select.appendChild(o);
}

async function cargarCandidatos() {
    const datos = await pedirApi('api/planes.php?accion=candidatos');
    if (!datos.ok) {
        mostrarEstado(caja, 'critico', datos.mensaje);
        return;
    }
    candidatos = datos.animales;
    const macho = document.getElementById('macho');
    macho.innerHTML = '';
    opcion(macho, '', 'Elegí…');
    candidatos.filter(function (a) { return a.sexo === 'macho'; }).forEach(function (a) {
        opcion(macho, a._id, a.nombre + (a.origen === 'clon' ? ' (clon)' : '') + ' · ' + a._id);
    });
    llenarHembras();
}

// Solo hembras de la misma especie que el macho (RN-02)
function llenarHembras() {
    const macho = candidatos.find(function (a) { return a._id === document.getElementById('macho').value; });
    const hembra = document.getElementById('hembra');
    hembra.innerHTML = '';
    opcion(hembra, '', 'Elegí…');
    candidatos.filter(function (a) { return a.sexo === 'hembra' && (!macho || a.especie_id === macho.especie_id); })
        .forEach(function (a) { opcion(hembra, a._id, a.nombre + ' · ' + a._id); });
}

function porcentajes(composicion) {
    return composicion.map(function (c) {
        return numeroLindo(c.porcentaje) + ' % ' + (c.raza_id === 'RAZ-01' ? 'Angus' : c.raza_id);
    }).join(' · ');
}

async function calcular(evento) {
    evento.preventDefault();
    caja.hidden = true;
    const url = 'api/planes.php?accion=calcular&macho_id=' + encodeURIComponent(document.getElementById('macho').value)
              + '&hembra_id=' + encodeURIComponent(document.getElementById('hembra').value);
    const datos = await pedirApi(url);
    if (!datos.ok) {
        mostrarEstado(caja, 'critico', datos.mensaje, datos.errores);
        return;
    }
    evaluacionActual = datos.evaluacion;
    umbral = datos.umbral;
    const ev = datos.evaluacion;
    const texto = 'Consanguinidad esperada ' + numeroLindo(ev.consanguinidad_esperada) + ' %';

    // Semáforo: supera el umbral o comparten un defecto -> crítico (RN-05, RF-26)
    const estado = document.getElementById('estado-cruza');
    const avisos = [];
    if (ev.mismo_individuo) {
        avisos.push('Para la genética son el mismo individuo: uno es clon del otro (RN-09).');
    }
    ev.defectos_compartidos.forEach(function (d) {
        avisos.push('Los dos son portadores de ' + textoLindo(d).toLowerCase() + ' (RF-26).');
    });
    if (ev.supera_umbral) {
        mostrarEstado(estado, 'critico', texto + ': supera el umbral de ' + numeroLindo(umbral)
            + ' %. El plan necesita justificación y aprobación de la gerencia (RN-05).', avisos);
    } else if (avisos.length > 0) {
        mostrarEstado(estado, 'critico', texto + ', pero hay riesgo:', avisos);
    } else {
        mostrarEstado(estado, 'correcto', texto + ': dentro del umbral de ' + numeroLindo(umbral) + ' %.');
    }

    const lista = document.getElementById('datos-cruza');
    lista.innerHTML = '';
    [['Cruza', ev.macho.nombre + ' × ' + ev.hembra.nombre],
     ['Consanguinidad esperada', numeroLindo(ev.consanguinidad_esperada) + ' %'],
     ['Composición racial', porcentajes(ev.composicion_esperada)],
     ['Defectos compartidos', ev.defectos_compartidos.length === 0 ? 'Ninguno' : ev.defectos_compartidos.map(textoLindo).join(', ')]]
        .forEach(function (par) {
            lista.appendChild(crear('dt', par[0]));
            lista.appendChild(crear('dd', par[1]));
        });

    document.getElementById('form-plan').hidden = !puedeCrear;
    document.getElementById('justificacion').required = ev.supera_umbral;
    document.getElementById('resultado').hidden = false;
}

async function guardarPlan(evento) {
    evento.preventDefault();
    const resultado = await enviarApi('api/planes.php', {
        accion: 'crear', macho_id: evaluacionActual.macho.id, hembra_id: evaluacionActual.hembra.id,
        justificacion: document.getElementById('justificacion').value,
    });
    if (!resultado.ok) {
        mostrarEstado(caja, 'critico', resultado.mensaje, resultado.errores);
    } else {
        mostrarEstado(caja, 'correcto', 'Se guardó el plan ' + resultado.plan._id + ': queda propuesto hasta que la gerencia lo apruebe.');
        document.getElementById('form-plan').reset();
        cargarPlanes();
    }
    caja.scrollIntoView({ behavior: 'smooth' });
}

const ESTADOS = { propuesto: 'pendiente', aprobado: 'correcto', rechazado: 'critico', realizado: 'correcto' };

async function cargarPlanes() {
    const datos = await pedirApi('api/planes.php?accion=lista');
    const zona = document.getElementById('planes');
    zona.innerHTML = '';
    if (!datos.ok) {
        zona.appendChild(crear('p', datos.mensaje));
        return;
    }
    puedeCrear = datos.puede_crear;
    puedeDecidir = datos.puede_decidir;
    if (!puedeCrear) {
        document.getElementById('form-plan').hidden = true;
    }
    if (datos.planes.length === 0) {
        zona.appendChild(crear('p', 'Todavía no hay planes.'));
        return;
    }
    zona.appendChild(tabla(['Plan', 'Cruza', 'Consanguinidad', 'Justificación', 'Estado', puedeDecidir ? 'Decisión de la gerencia' : ''],
        datos.planes.map(function (p) {
            const semaforo = SEMAFORO[ESTADOS[p.estado]];
            let acciones = '';
            if (puedeDecidir && p.estado === 'propuesto') {
                acciones = crear('div', null, 'acciones-fila');
                [['aprobado', 'Aprobar'], ['rechazado', 'Rechazar']].forEach(function (d) {
                    const b = crear('button', d[1], 'boton-chico' + (d[0] === 'rechazado' ? ' boton-claro' : ''));
                    b.type = 'button';
                    b.addEventListener('click', function () { decidir(p, d[0]); });
                    acciones.appendChild(b);
                });
            }
            return [p._id, p.macho_nombre + ' × ' + p.hembra_nombre,
                    numeroLindo(p.consanguinidad_esperada) + ' %' + (p.consanguinidad_esperada > datos.umbral ? ' ⚠ supera el umbral' : ''),
                    p.justificacion || '—', semaforo.icono + ' ' + textoLindo(p.estado), acciones];
        })));
}

async function decidir(plan, decision) {
    const resultado = await enviarApi('api/planes.php', { accion: 'decidir', id: plan._id, version: plan.version, decision: decision });
    if (!resultado.ok) {
        mostrarEstado(caja, 'critico', resultado.mensaje, resultado.errores);
    } else {
        mostrarEstado(caja, 'correcto', 'El plan ' + plan._id + ' quedó ' + decision + '.');
    }
    cargarPlanes();
}

document.getElementById('macho').addEventListener('change', llenarHembras);
document.getElementById('form-cruza').addEventListener('submit', calcular);
document.getElementById('form-plan').addEventListener('submit', guardarPlan);
cargarPlanes();
cargarCandidatos();
