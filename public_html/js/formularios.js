// Arma formularios a partir de una lista de campos [clave, etiqueta, tipo, opciones] (la misma que
// usa el servidor en registros_reglas.php). Lo usan la pantalla de registros y los centros de cada módulo.

// Texto de un valor guardado (minúscula, sin tildes) para mostrar
const NOMBRES_OPCIONES = { ia: 'IA', te: 'TE', fiv: 'FIV', natural: 'Monta natural', prenada: 'Preñada', vacia: 'Vacía',
    sala_tanques: 'Sala de tanques', linea_celular: 'Línea celular', embrion: 'Embrión', nitrogeno: 'Nitrógeno',
    analisis: 'Análisis', rotacion: 'Rotación', exposicion: 'Exposición', reproduccion: 'Reproducción', genetica: 'Genética',
    produccion: 'Producción', administracion: 'Administración', clonacion: 'Clonación', cesarea: 'Cesárea' };
function nombreOpcion(valor) {
    return NOMBRES_OPCIONES[valor] || textoLindo(String(valor));
}

// Crea un campo; devuelve { div, leer() } para poder leer su valor al enviar
function crearCampo(campo, opciones, prefijo) {
    const [clave, etiqueta, tipo, lista] = campo;
    const div = crear('div');
    const id = (prefijo || 'c') + '-' + clave;
    let entrada;
    const select = function (items, vacio) {
        const s = crear('select');
        const inicial = crear('option', vacio || 'Elegí…');
        inicial.value = '';
        s.appendChild(inicial);
        (items || []).forEach(function (i) {
            const o = crear('option', i.nombre !== undefined ? i.nombre + (i.id && i.nombre !== i.id && !String(i.nombre).includes(i.id) ? ' · ' + i.id : '') : nombreOpcion(i));
            o.value = i.id !== undefined ? i.id : i;
            s.appendChild(o);
        });
        return s;
    };
    if (tipo === 'si_no') {
        div.className = 'casilla';
        const label = crear('label');
        entrada = crear('input');
        entrada.type = 'checkbox';
        entrada.id = id;
        label.appendChild(entrada);
        label.appendChild(document.createTextNode(' ' + etiqueta));
        div.appendChild(label);
        return { div: div, leer: function () { return entrada.checked; }, entrada: entrada };
    }
    const animales = opciones.animales || [];
    if (tipo === 'animal') entrada = select(animales);
    else if (tipo === 'macho') entrada = select(animales.filter(function (a) { return a.sexo === 'macho'; }));
    else if (tipo === 'hembra') entrada = select(animales.filter(function (a) { return a.sexo === 'hembra'; }));
    else if (tipo === 'potrero') entrada = select(opciones.potreros);
    else if (tipo === 'rol') entrada = select(opciones.roles);
    else if (tipo === 'usuario') entrada = select(opciones.usuarios, 'Ninguno');
    else if (tipo === 'proveedor') entrada = select(opciones.proveedores);
    else if (tipo === 'instalacion') entrada = select(opciones.instalaciones);
    else if (tipo === 'tanque') entrada = select(opciones.tanques);
    else if (tipo === 'item') entrada = select(opciones.items, 'Ninguno (monta natural)');
    else if (tipo === 'cliente') entrada = select(opciones.clientes, 'Propio (sin cliente)');
    else if (tipo === 'opciones') entrada = select(lista);
    else {
        entrada = crear('input');
        entrada.type = { numero: 'number', fecha: 'date', fecha_futura: 'date', fecha_hora: 'datetime-local' }[tipo] || 'text';
        if (tipo === 'numero') entrada.step = 'any';
    }
    entrada.id = id;
    const label = crear('label', etiqueta);
    label.htmlFor = id;
    div.appendChild(label);
    div.appendChild(entrada);
    return {
        div: div, entrada: entrada,
        leer: function () { return tipo === 'numero' ? (entrada.value === '' ? null : Number(entrada.value)) : entrada.value; },
    };
}

// Arma el formulario completo. alEnviar(datos) devuelve la respuesta de la API.
function construirFormulario(contenedor, titulo, campos, opciones, textoBoton, alEnviar, prefijo) {
    const form = crear('form');
    const fieldset = crear('fieldset');
    fieldset.appendChild(crear('legend', titulo));
    const grilla = crear('div', null, 'grilla');
    const lectores = {};
    campos.forEach(function (campo) {
        const c = crearCampo(campo, opciones, prefijo);
        lectores[campo[0]] = c;
        grilla.appendChild(c.div);
    });
    const boton = crear('button', textoBoton);
    boton.type = 'submit';
    grilla.appendChild(boton);
    fieldset.appendChild(grilla);
    form.appendChild(fieldset);
    form.addEventListener('submit', async function (evento) {
        evento.preventDefault();
        const datos = {};
        Object.keys(lectores).forEach(function (k) { datos[k] = lectores[k].leer(); });
        const caja = document.getElementById('mensaje');
        const r = await alEnviar(datos);
        if (!r.ok) {
            mostrarEstado(caja, 'critico', r.mensaje, r.errores);
        } else {
            const avisos = r.avisos || [];
            const criticos = avisos.filter(function (a) { return a.indexOf('Crítico') === 0; });
            if (criticos.length > 0) {
                mostrarEstado(caja, 'critico', 'Se guardó, pero hay una alerta:', avisos.map(function (a) { return a.replace(/^Crítico: /, ''); }));
            } else if (avisos.length > 0) {
                mostrarEstado(caja, 'atencion', 'Se guardó, con avisos:', avisos);
            } else {
                mostrarEstado(caja, 'correcto', 'Se guardó.');
            }
            form.reset();
        }
        caja.scrollIntoView({ behavior: 'smooth' });
    });
    contenedor.appendChild(form);
    return lectores;
}

// Valor de una celda para las tablas de registros
function celda(valor) {
    if (valor === null || valor === undefined || valor === '') return '—';
    if (typeof valor === 'boolean') return valor ? 'Sí' : 'No';
    if (typeof valor === 'object') {
        if (valor.potrero_id) return valor.potrero_id;
        return Object.values(valor).filter(function (v) { return v !== null && typeof v !== 'object'; }).join(' · ');
    }
    if (/^\d{4}-\d{2}-\d{2}/.test(String(valor))) return fechaLinda(String(valor));
    if (typeof valor === 'number') return numeroLindo(valor);
    return NOMBRES_OPCIONES[valor] ? NOMBRES_OPCIONES[valor] : String(valor);
}

// Un panel con título dentro de #paneles
function panel(titulo) {
    const s = crear('section', null, 'bloque');
    s.appendChild(crear('h3', titulo));
    document.getElementById('paneles').appendChild(s);
    return s;
}
// De "512", "ANI-0512" o un nombre, al animal con su versión (para cambiarlo sin pisar: RNF-32)
async function resolverAnimal(texto) {
    texto = String(texto || '').trim();
    let id = /^ANI-\d+$/i.test(texto) ? texto.toUpperCase() : null;
    if (!id) {
        const b = await pedirApi('api/animales.php?accion=buscar&texto=' + encodeURIComponent(texto));
        if (!b.ok || b.animales.length !== 1) {
            return { ok: false, mensaje: 'No se encontró un único animal con "' + texto + '". Escribí la caravana o el id.' };
        }
        id = b.animales[0]._id;
    }
    const f = await pedirApi('api/ficha.php?id=' + encodeURIComponent(id));
    return f.ok ? { ok: true, id: id, version: f.ficha.version, ficha: f.ficha } : f;
}
