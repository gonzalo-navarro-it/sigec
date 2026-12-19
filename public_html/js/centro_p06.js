// P06 · Proyectos de clonación: cada proyecto con su barra de avance (Prototipo P06), la aprobación
// de la gerencia (RF-36), las etapas en orden (RF-37, RN-23) y el nacimiento del clon (RF-44).

const rol = document.getElementById('centro').dataset.rol;
const ETAPAS = ['autorizacion', 'biopsia', 'linea_celular', 'transferencia_nuclear', 'transferencia_receptora',
                'gestacion', 'nacimiento', 'verificacion_adn', 'cierre'];
const NOMBRE_ETAPA = { autorizacion: 'Autorización', biopsia: 'Biopsia', linea_celular: 'Línea celular',
    transferencia_nuclear: 'Transferencia nuclear', transferencia_receptora: 'Transferencia a receptora', gestacion: 'Gestación',
    nacimiento: 'Nacimiento', verificacion_adn: 'Verificación por ADN', cierre: 'Cierre' };
const ESTADO = { pendiente_aprobacion: ['pendiente', 'Pendiente de aprobación'], en_curso: ['atencion', 'En curso'],
                 cerrado: ['correcto', 'Cerrado'], cancelado: ['critico', 'Cancelado'] };

async function proyectos() {
    const d = await pedirApi('api/registros.php?r=proyectos');
    if (!d.ok) return;
    const zona = panel('Proyectos');
    if (d.filas.length === 0) {
        zona.appendChild(crear('p', 'Todavía no hay proyectos.'));
        return;
    }
    const formularios = crear('div');
    d.filas.forEach(function (p) {
        const tarjeta = crear('div', null, 'tarjeta proyecto');
        tarjeta.appendChild(crear('h4', p._id + ' · clon de ' + (p._donante_id || p.donante_id)));
        const e = ESTADO[p.estado];
        tarjeta.appendChild(crear('p', SEMAFORO[e[0]].icono + ' ' + e[1] + ' · etapa: ' + NOMBRE_ETAPA[p.etapa_actual]
            + ' · clones ' + p.etapas.filter(function (x) { return x.tipo === 'nacimiento'; }).length + ' de ' + p.max_clones
            + ' · costo $ ' + Number(p.costo_total).toLocaleString('es-AR')));
        // Barra de avance: una casilla por etapa
        const barra = crear('ol', null, 'barra-avance');
        const actual = ETAPAS.indexOf(p.etapa_actual);
        ETAPAS.forEach(function (et, i) {
            barra.appendChild(crear('li', NOMBRE_ETAPA[et], i <= actual ? 'hecha' : ''));
        });
        tarjeta.appendChild(barra);
        const acciones = crear('div', null, 'acciones-fila');
        const boton = function (texto, fn, claro) {
            const b = crear('button', texto, 'boton-chico' + (claro ? ' boton-claro' : ''));
            b.type = 'button';
            b.addEventListener('click', fn);
            acciones.appendChild(b);
        };
        if (p.estado === 'pendiente_aprobacion' && (rol === 'R01' || rol === 'R02')) {
            boton('Aprobar', function () { decidir(p, 'aprobar'); });
            boton('Rechazar', function () { decidir(p, 'rechazar'); }, true);
        }
        const siguiente = ETAPAS[actual + 1];
        if (p.estado === 'en_curso' && siguiente && siguiente !== 'nacimiento' && ['R06', 'R07', 'R08', 'R12'].indexOf(rol) >= 0) {
            boton('Registrar ' + NOMBRE_ETAPA[siguiente].toLowerCase(), function () { formEtapa(formularios, p, siguiente); });
        }
        if (p.estado === 'en_curso' && (p.etapa_actual === 'gestacion' || p.etapa_actual === 'nacimiento') && (rol === 'R06' || rol === 'R09')) {
            boton('Registrar nacimiento del clon', function () { formClon(formularios, p); });
        }
        tarjeta.appendChild(acciones);
        zona.appendChild(tarjeta);
    });
    zona.appendChild(formularios);
}

async function decidir(p, decision) {
    const r = await enviarApi('api/acciones.php', { a: 'decidir_proyecto', id: p._id, version: p.version, decision: decision });
    const caja = document.getElementById('mensaje');
    if (r.ok) {
        mostrarEstado(caja, 'correcto', 'El proyecto ' + p._id + (decision === 'aprobar' ? ' quedó aprobado y en curso.' : ' quedó cancelado.'));
        setTimeout(function () { location.reload(); }, 1200);
    } else {
        mostrarEstado(caja, 'critico', r.mensaje, r.errores);
    }
}

function formEtapa(zona, p, etapa) {
    zona.innerHTML = '';
    construirFormulario(zona, NOMBRE_ETAPA[etapa] + ' del proyecto ' + p._id + ' (RF-37)',
        [['fecha', 'Fecha', 'fecha'], ['costo', 'Costo ($)', 'numero'], ['observaciones', 'Observaciones (tejido, código, protocolo, resultado…)', 'texto']],
        {}, 'Registrar etapa', async function (v) {
            const r = await enviarApi('api/acciones.php', { a: 'etapa', id: p._id, version: p.version, tipo: etapa,
                                                            fecha: v.fecha, costo: v.costo || 0, observaciones: v.observaciones });
            if (r.ok) setTimeout(function () { location.reload(); }, 1200);
            return r;
        }, 'e');
}

function formClon(zona, p) {
    zona.innerHTML = '';
    construirFormulario(zona, 'Nacimiento de un clon del proyecto ' + p._id + ' (RF-44): nace pendiente de verificación (RN-12)',
        [['fecha', 'Fecha de nacimiento', 'fecha'], ['nombre', 'Nombre', 'texto'], ['sexo', 'Sexo (el del donante, RN-08)', 'opciones', ['macho', 'hembra']],
         ['color', 'Color', 'texto'], ['receptora_id', 'Receptora (id, por ejemplo ANI-0527)', 'texto'], ['lote_ovocitos', 'Lote de ovocitos', 'texto'],
         ['costo', 'Costo ($)', 'numero'], ['caravana', 'Caravana (si ya la tiene)', 'texto'], ['rfid', 'RFID (si ya lo tiene)', 'texto']],
        {}, 'Registrar nacimiento', async function (v) {
            const r = await enviarApi('api/acciones.php', { a: 'nacimiento_clon', id: p._id, version: p.version, fecha: v.fecha, nombre: v.nombre,
                sexo: v.sexo, color: v.color, receptora_id: v.receptora_id.trim().toUpperCase(), lote_ovocitos: v.lote_ovocitos, costo: v.costo || 0,
                identificaciones: { caravana_visual: v.caravana, rfid: v.rfid } });
            if (r.ok) {
                r.avisos = ['Se dio de alta el clon ' + r.clon + ', pendiente de verificación por ADN.'];
                setTimeout(function () { location.reload(); }, 2000);
            }
            return r;
        }, 'cl');
}

proyectos();
