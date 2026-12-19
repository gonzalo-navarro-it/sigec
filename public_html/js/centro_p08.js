// P08 · Rodeo y reproducción: vencimientos sanitarios (RF-59), servicios con su diagnóstico de preñez
// (RF-31) y parto (RF-32), baja (RF-14), identificar (RF-13, RN-20) e historial (RF-98).

const rol = document.getElementById('centro').dataset.rol;
const caja = document.getElementById('mensaje');

function avisar(r, textoBien) {
    if (!r.ok) {
        mostrarEstado(caja, r.errores && r.errores[0] && r.errores[0].indexOf('cambió') >= 0 ? 'atencion' : 'critico', r.mensaje, r.errores);
    } else if (r.avisos && r.avisos.length > 0) {
        mostrarEstado(caja, 'atencion', textoBien, r.avisos);
    } else {
        mostrarEstado(caja, 'correcto', textoBien);
    }
    caja.scrollIntoView({ behavior: 'smooth' });
}

// ---------- Vencimientos sanitarios (RF-59) ----------
async function vencimientos(zona, dias) {
    const d = await pedirApi('api/acciones.php?a=vencimientos&dias=' + dias);
    if (!d.ok) { zona.remove(); return; }
    const lista = zona.querySelector('.contenido-panel') || zona.appendChild(crear('div', null, 'contenido-panel'));
    lista.innerHTML = '';
    if (d.vencimientos.length === 0) {
        const ok = crear('div', null, 'estado');
        mostrarEstado(ok, 'correcto', 'Nada vence en los próximos ' + dias + ' días.');
        lista.appendChild(ok);
        return;
    }
    lista.appendChild(tabla(['Estado', 'Animal', 'Tipo', 'Producto', 'Vence'], d.vencimientos.map(function (v) {
        return [v.vencido ? SEMAFORO.critico.icono + ' Crítico: vencido' : SEMAFORO.atencion.icono + ' Atención: por vencer',
                v.animal + ' · ' + v.animal_id, textoLindo(v.tipo), v.producto, fechaLinda(v.vence)];
    })));
}
const zonaVenc = panel('Vencimientos sanitarios (RF-59)');
const selDias = crear('select');
[7, 30, 60, 90].forEach(function (n) { const o = crear('option', 'Próximos ' + n + ' días'); o.value = n; o.selected = n === 30; selDias.appendChild(o); });
selDias.setAttribute('aria-label', 'Anticipación');
selDias.addEventListener('change', function () { vencimientos(zonaVenc, selDias.value); });
zonaVenc.appendChild(selDias);
vencimientos(zonaVenc, 30);

// ---------- Servicios, preñez y parto ----------
async function servicios() {
    const d = await pedirApi('api/registros.php?r=servicios');
    if (!d.ok) return;
    const zona = panel('Servicios: diagnóstico de preñez y parto');
    const formularios = crear('div');
    zona.appendChild(tabla(['Servicio', 'Tipo', 'Fecha', 'Hembra', 'Preñez', 'Parto probable', 'Parto', 'Acción'], d.filas.map(function (s) {
        const accion = crear('div', null, 'acciones-fila');
        const sinDiag = !s.prenez || s.prenez.diagnostico === 'pendiente';
        if (sinDiag && rol === 'R06') {
            const b = crear('button', 'Diagnóstico', 'boton-chico');
            b.type = 'button';
            b.addEventListener('click', function () { formPrenez(formularios, s); });
            accion.appendChild(b);
        }
        if (s.prenez && s.prenez.diagnostico === 'prenada' && !s.parto && (rol === 'R06' || rol === 'R09')) {
            const b = crear('button', 'Registrar parto', 'boton-chico');
            b.type = 'button';
            b.addEventListener('click', function () { formParto(formularios, s); });
            accion.appendChild(b);
        }
        return [s._id, nombreOpcion(s.tipo), fechaLinda(s.fecha_hora), s._hembra_id || s.hembra_id,
                s.prenez ? nombreOpcion(s.prenez.diagnostico) : 'Sin diagnóstico',
                s.prenez && s.prenez.fecha_probable_parto ? fechaLinda(s.prenez.fecha_probable_parto) : '—',
                s.parto ? fechaLinda(s.parto.fecha) + ' · ' + s.parto.crias.join(', ') : '—', accion];
    })));
    zona.appendChild(formularios);
}
function formPrenez(zona, s) {
    zona.innerHTML = '';
    construirFormulario(zona, 'Diagnóstico de preñez de ' + s._id, [['diagnostico', 'Diagnóstico', 'opciones', ['prenada', 'vacia', 'pendiente']],
        ['fecha', 'Fecha', 'fecha']], {}, 'Guardar diagnóstico', async function (v) {
        const r = await enviarApi('api/acciones.php', { a: 'prenez', id: s._id, version: s.version, diagnostico: v.diagnostico, fecha: v.fecha });
        if (r.ok) setTimeout(function () { location.reload(); }, 1200);
        return r;
    }, 'p');
}
function formParto(zona, s) {
    zona.innerHTML = '';
    const campos = [['fecha', 'Fecha del parto', 'fecha'], ['facilidad', 'Facilidad', 'opciones', ['normal', 'asistido', 'cesarea']],
                    ['observaciones', 'Observaciones', 'texto']];
    [1, 2].forEach(function (n) {
        const extra = n === 2 ? ' (solo si hubo mellizos)' : '';
        campos.push(['nombre' + n, 'Cría ' + n + ': nombre' + extra, 'texto'], ['sexo' + n, 'Cría ' + n + ': sexo', 'opciones', ['macho', 'hembra']],
                    ['color' + n, 'Cría ' + n + ': color', 'texto'], ['caravana' + n, 'Cría ' + n + ': caravana (si ya la tiene)', 'texto'],
                    ['rfid' + n, 'Cría ' + n + ': RFID (si ya lo tiene)', 'texto']);
    });
    construirFormulario(zona, 'Parto del servicio ' + s._id + ' (sin caravana, la cría queda pendiente de identificar: RN-20)', campos, {}, 'Registrar parto',
        async function (v) {
            const crias = [1, 2].filter(function (n) { return v['nombre' + n]; }).map(function (n) {
                return { nombre: v['nombre' + n], sexo: v['sexo' + n], color: v['color' + n],
                         identificaciones: { caravana_visual: v['caravana' + n], rfid: v['rfid' + n] } };
            });
            const r = await enviarApi('api/acciones.php', { a: 'parto', id: s._id, version: s.version, fecha: v.fecha,
                                                            facilidad: v.facilidad, observaciones: v.observaciones, crias: crias });
            if (r.ok) {
                r.avisos = ['Crías dadas de alta: ' + r.crias.join(', ') + '.'].concat(r.avisos || []);
                setTimeout(function () { location.reload(); }, 2500);
            }
            return r;
        }, 'pa');
}
servicios();

// ---------- Baja e identificación (encargado de campo) ----------
if (rol === 'R09') {
    const zona = panel('Dar de baja o identificar un animal');
    construirFormulario(zona, 'Baja por muerte o descarte (RF-14). La venta se hace en Ventas y remates.',
        [['animal', 'Animal (caravana, nombre o id)', 'texto'], ['motivo', 'Motivo', 'opciones', ['muerte', 'descarte']], ['fecha', 'Fecha', 'fecha']],
        {}, 'Dar de baja', async function (v) {
            const a = await resolverAnimal(v.animal);
            if (!a.ok) return a;
            const r = await enviarApi('api/acciones.php', { a: 'baja', id: a.id, version: a.version, motivo: v.motivo, fecha: v.fecha });
            if (r.ok) r.avisos = [a.ficha.nombre + ' quedó dado de baja (no se borra: RN-21).'];
            return r;
        }, 'b');
    construirFormulario(zona, 'Aplicar caravana, RFID o microchip a un animal pendiente de identificar (RF-13, RN-20)',
        [['animal', 'Animal (nombre o id)', 'texto'], ['caravana_visual', 'Caravana', 'texto'], ['rfid', 'RFID', 'texto'], ['microchip', 'Microchip', 'texto']],
        {}, 'Identificar', async function (v) {
            const a = await resolverAnimal(v.animal);
            if (!a.ok) return a;
            return enviarApi('api/acciones.php', { a: 'identificar', id: a.id, version: a.version,
                identificaciones: { caravana_visual: v.caravana_visual, rfid: v.rfid, microchip: v.microchip } });
        }, 'i');
}

// ---------- Potreros (RF-64): el ingeniero agrónomo y el encargado de campo ----------
async function potreros() {
    if (rol !== 'R09' && rol !== 'R13') return;
    const datos = await pedirApi('api/catalogos.php');
    if (!datos.ok) return;
    const zona = panel('Potreros (RF-64)');
    datos.establecimientos.forEach(function (est) {
        zona.appendChild(crear('h4', est.nombre + ' · ' + est._id));
        zona.appendChild(tabla(['Potrero', 'Superficie', 'Pastura', 'Capacidad'], est.potreros.map(function (p) {
            return [p.nombre + ' · ' + p.id, numeroLindo(p.superficie_ha) + ' ha', p.pastura || '—', p.capacidad_cabezas === null ? '—' : p.capacidad_cabezas + ' cabezas'];
        })));
        construirFormulario(zona, 'Nuevo potrero o cambios en uno (para cambiar, elegí cuál)', [
            ['potrero_id', 'Potrero a cambiar (vacío = nuevo)', 'opciones', est.potreros.map(function (p) { return p.id; })],
            ['nombre', 'Nombre', 'texto'], ['superficie_ha', 'Superficie (ha)', 'numero'], ['pastura', 'Pastura', 'texto'],
            ['capacidad_cabezas', 'Capacidad (cabezas)', 'numero'],
        ], {}, 'Guardar potrero', async function (v) {
            const r = await enviarApi('api/acciones.php', { a: 'potrero', id: est._id, version: est.version, potrero_id: v.potrero_id,
                nombre: v.nombre, superficie_ha: v.superficie_ha, pastura: v.pastura, capacidad_cabezas: v.capacidad_cabezas });
            if (r.ok) setTimeout(function () { location.reload(); }, 1200);
            return r;
        }, 'pot-' + est._id);
    });
}
potreros();

// ---------- Historial combinado de traslados y alimentación (RF-98) ----------
const zonaHist = panel('Historial de traslados y alimentación de un animal (RF-98)');
const resultadoHist = crear('div');
construirFormulario(zonaHist, 'Buscar', [['animal', 'Animal (caravana, nombre o id)', 'texto']], {}, 'Ver historial', async function (v) {
    const a = await resolverAnimal(v.animal);
    if (!a.ok) return a;
    const h = await pedirApi('api/acciones.php?a=historial&animal_id=' + encodeURIComponent(a.id));
    resultadoHist.innerHTML = '';
    resultadoHist.appendChild(crear('h4', 'Historial de ' + a.ficha.nombre));
    resultadoHist.appendChild(h.historial.length === 0 ? crear('p', 'Sin traslados ni raciones.')
        : tabla(['Fecha', 'Tipo', 'Registro', 'Detalle'], h.historial.map(function (l) {
            return [fechaLinda(l.fecha), l.tipo === 'traslado' ? 'Traslado' : 'Alimentación', l.id, l.detalle];
        })));
    return { ok: true, avisos: [] };
}, 'h');
zonaHist.appendChild(resultadoHist);
