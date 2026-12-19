// P02 · Registro de actividad (RF-07): quién, qué, cuándo, desde qué IP, antes y después.

// M-11: el cambio se lee como "Campo: antes → después", sin JSON
const CAMPOS_TECNICOS = ['_id', 'creado', 'modificado', 'version', 'clave_hash', 'codigo_hash'];
function valorTexto(v) {
    if (v === null || v === undefined || v === '') return '—';
    if (v === true) return 'Sí';
    if (v === false) return 'No';
    if (typeof v === 'number') return numeroLindo(v);
    if (typeof v === 'string') return /^\d{4}-\d{2}-\d{2}/.test(v) ? fechaLinda(v) : (v.length > 60 ? v.slice(0, 60) + '…' : v);
    if (Array.isArray(v)) return v.length === 0 ? 'ninguno' : v.length + (v.length === 1 ? ' registro' : ' registros');
    const partes = Object.keys(v).filter(function (k) { return v[k] !== null && typeof v[k] !== 'object'; })
        .slice(0, 3).map(function (k) { return textoLindo(k) + ' ' + valorTexto(v[k]); });
    return partes.length ? partes.join(', ') : '…';
}
function cambioLegible(r) {
    if (r.oculto) return 'Sin acceso a este módulo';
    if (r.accion === 'ingreso') return r.entrada === 'demo' ? 'Entró con el botón del modo demostración' : 'Entró con usuario y clave';
    const antes = r.antes || {};
    const despues = r.despues || {};
    const claves = Array.from(new Set(Object.keys(antes).concat(Object.keys(despues))))
        .filter(function (k) { return CAMPOS_TECNICOS.indexOf(k) === -1; });
    if (claves.length === 0) return '—';
    const lista = crear('ul', null, 'cambios');
    claves.slice(0, 6).forEach(function (k) {
        const texto = r.antes === null
            ? textoLindo(k) + ': ' + valorTexto(despues[k])
            : textoLindo(k) + ': ' + valorTexto(antes[k]) + ' → ' + valorTexto(despues[k]);
        lista.appendChild(crear('li', texto));
    });
    if (claves.length > 6) lista.appendChild(crear('li', 'y ' + (claves.length - 6) + ' datos más', 'ayuda'));
    return lista;
}

async function cargar(evento) {
    if (evento) {
        evento.preventDefault();
    }
    const parametros = new URLSearchParams();
    [['usuario', 'f-usuario'], ['coleccion', 'f-coleccion'], ['accion', 'f-accion'], ['desde', 'f-desde'], ['hasta', 'f-hasta']]
        .forEach(function (par) { parametros.set(par[0], document.getElementById(par[1]).value.trim()); });
    const datos = await pedirApi('api/actividad.php?' + parametros.toString());
    const zona = document.getElementById('registros');
    zona.innerHTML = '';
    if (!datos.ok) {
        mostrarEstado(document.getElementById('mensaje'), 'critico', datos.mensaje);
        return;
    }
    if (datos.registros.length === 0) {
        zona.appendChild(crear('p', 'No hay registros con esos filtros.'));
        return;
    }
    zona.appendChild(tabla(['Fecha y hora', 'Quién', 'IP', 'Qué', 'Documento', 'Antes → Después'], datos.registros.map(function (r) {
        return [fechaLinda(r.fecha_hora), r.usuario + (r.via === 'script' ? ' (script)' : ''), r.ip,
                textoLindo(r.accion) + ' en ' + textoLindo(r.coleccion).toLowerCase(), r.documento_id, cambioLegible(r)];
    })));
}

document.getElementById('filtros').addEventListener('submit', cargar);
cargar();
