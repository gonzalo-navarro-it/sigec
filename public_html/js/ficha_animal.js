// P04 · Ficha ADN y DEP. Muestra lo que el servidor deja ver según el rol (RF-16) y,
// si quien la abre es el genetista, deja cargar ADN, DEP y registro (CU-04).

const caja = document.getElementById('mensaje');
const zonaFicha = document.getElementById('ficha');
const zonaResultados = document.getElementById('resultados');
const parametros = new URLSearchParams(window.location.search);
let fichaActual = null;

// Las características de la P04 (Prototipo §6.2), con su unidad y qué significan para el cliente
const DEP_CONOCIDAS = {
    peso_nacer:              { nombre: 'Peso al nacer', unidad: 'kg', significa: 'Terneros livianos al nacer, partos más fáciles' },
    peso_destete:            { nombre: 'Peso al destete', unidad: 'kg', significa: 'Terneros más pesados al destete' },
    peso_final:              { nombre: 'Peso final', unidad: 'kg', significa: 'Más kilos para vender' },
    circunferencia_escrotal: { nombre: 'Circunferencia escrotal', unidad: 'cm', significa: 'Hijos más fértiles' },
    area_ojo_bife:           { nombre: 'Área de ojo de bife', unidad: 'cm²', significa: 'Más carne en el corte' },
    grasa_intramuscular:     { nombre: 'Grasa intramuscular', unidad: '%', significa: 'Carne más marmolada' },
};
const ORIGENES = { natural: 'Monta natural', ia: 'Inseminación artificial', te: 'Transferencia embrionaria', fiv: 'Fecundación in vitro', clon: 'Clon' };
const CERTEZAS = { adn: 'Verificado por ADN', declarado: 'Declarado', desconocido: 'Desconocido' };

function nombreDep(clave) {
    return DEP_CONOCIDAS[clave] ? DEP_CONOCIDAS[clave].nombre : textoLindo(clave);
}
function valorDep(evaluacion) {
    const unidad = DEP_CONOCIDAS[evaluacion.caracteristica] ? ' ' + DEP_CONOCIDAS[evaluacion.caracteristica].unidad : '';
    return numeroLindo(evaluacion.valor, true) + unidad;
}
function enlaceAnimal(id, nombre) {
    const a = crear('a', nombre ? nombre + ' (' + id + ')' : id);
    a.href = 'ficha_animal.php?id=' + encodeURIComponent(id);
    return a;
}
function seccion(titulo) {
    const s = crear('section', null, 'bloque');
    s.appendChild(crear('h3', titulo));
    zonaFicha.appendChild(s);
    return s;
}
function datoEnLinea(lista, etiqueta, valor) {
    lista.appendChild(crear('dt', etiqueta));
    const dd = crear('dd');
    if (valor instanceof Node) {
        dd.appendChild(valor);
    } else {
        dd.textContent = valor;
    }
    lista.appendChild(dd);
}

// ---------- Buscar (RF-17) ----------
async function buscar(texto) {
    const datos = await pedirApi('api/animales.php?accion=buscar&texto=' + encodeURIComponent(texto));
    if (!datos.ok) {
        mostrarEstado(caja, 'critico', datos.mensaje);
        return;
    }
    caja.hidden = true;
    zonaResultados.innerHTML = '';
    zonaResultados.hidden = false;
    zonaResultados.appendChild(crear('h3', datos.animales.length + (datos.animales.length === 1 ? ' resultado' : ' resultados')
        + ' para "' + texto + '"'));
    if (datos.animales.length === 0) {
        mostrarEstado(caja, 'atencion', 'No hay animales activos con esa caravana, RFID o nombre.');
        return;
    }
    zonaResultados.appendChild(tabla(['Animal', 'Categoría', 'Caravana', 'RFID / microchip', 'Potrero'],
        datos.animales.map(function (a) {
            return [enlaceAnimal(a._id, a.nombre), textoLindo(a.categoria), a.identificaciones.caravana_visual || '—',
                    a.identificaciones.rfid || a.identificaciones.microchip || '—', a.potrero_id];
        })));
    zonaResultados.hidden = false;
}

// ---------- Mostrar la ficha ----------
async function cargarFicha(id) {
    const datos = await pedirApi('api/ficha.php?id=' + encodeURIComponent(id));
    if (!datos.ok) {
        mostrarEstado(caja, 'critico', datos.mensaje);
        return;
    }
    fichaActual = datos.ficha;
    dibujarFicha(datos.ficha);
}

function dibujarFicha(f) {
    zonaFicha.innerHTML = '';
    document.title = 'SIGEC · ' + f.nombre;
    zonaFicha.appendChild(crear('h2', f.nombre));
    document.getElementById('miga-animal').textContent = ' › ' + f.nombre;

    // Ficha corta
    const corta = crear('dl', null, 'datos');
    datoEnLinea(corta, 'Id', f._id);
    datoEnLinea(corta, 'Especie y raza', f.especie + ' · ' + f.raza + ' ' + textoLindo(f.color).toLowerCase());
    datoEnLinea(corta, 'Sexo y categoría', textoLindo(f.sexo) + ' · ' + textoLindo(f.categoria));
    datoEnLinea(corta, 'Nacimiento', fechaLinda(f.nacimiento.fecha) + (f.nacimiento.exacta ? '' : ' (estimada)'));
    datoEnLinea(corta, 'Origen', ORIGENES[f.origen] || f.origen);
    datoEnLinea(corta, 'Estado', textoLindo(f.estado) + (f.en_venta ? ' · en venta' : ''));
    datoEnLinea(corta, 'Ubicación', f.ubicacion.establecimiento + ' · ' + f.ubicacion.potrero);
    const vigentes = f.identificaciones.filter(function (i) { return i.baja === null; })
        .map(function (i) { return textoLindo(i.tipo) + ' ' + i.codigo; }).join(' · ');
    datoEnLinea(corta, 'Identificación', vigentes || '—');
    zonaFicha.appendChild(corta);

    if (f.nivel_genetica === 'ninguna') {
        const aviso = crear('div', null, 'estado');
        mostrarEstado(aviso, 'pendiente', 'Tu rol no ve genealogía, ADN ni DEP (RN-19).');
        zonaFicha.appendChild(aviso);
        zonaFicha.hidden = false;
        return;
    }

    // Estado del ADN con el semáforo (Prototipo P04)
    const estadoAdn = crear('div', null, 'estado');
    if (f.estado_filiacion === 'verificada') {
        mostrarEstado(estadoAdn, 'correcto', 'Filiación verificada por ADN.');
    } else if (f.estado_filiacion === 'excluida') {
        mostrarEstado(estadoAdn, 'critico', 'Filiación excluida por ADN.');
    } else {
        mostrarEstado(estadoAdn, 'atencion', 'Filiación declarada: no hay ADN que la confirme.');
    }
    zonaFicha.appendChild(estadoAdn);

    // Genealogía
    const genealogia = seccion('Genealogía');
    const padres = crear('dl', null, 'datos');
    if (f.donante) {
        datoEnLinea(padres, 'Donante genético (clon)', enlaceAnimal(f.donante.id, f.donante.nombre));
    }
    ['padre', 'madre'].forEach(function (lado) {
        const p = f[lado];
        datoEnLinea(padres, textoLindo(lado), p.id ? enlaceAnimal(p.id, p.nombre) : 'Desconocido');
        datoEnLinea(padres, 'Certeza', CERTEZAS[p.certeza] || p.certeza);
    });
    genealogia.appendChild(padres);
    const verArbol = crear('a', 'Ver árbol genealógico');
    verArbol.href = 'arbol.php?id=' + encodeURIComponent(f._id);
    genealogia.appendChild(verArbol);

    // DEP actuales
    const dep = seccion('DEP (diferencias esperadas en la progenie)');
    if (f.dep_actuales.length === 0) {
        dep.appendChild(crear('p', f.nivel_genetica === 'publica' ? 'No tiene DEP publicadas.' : 'Todavía no tiene DEP cargadas.'));
    } else {
        dep.appendChild(tabla(['Característica', 'DEP', 'Precisión', 'Qué significa para el cliente', 'Fecha y fuente'],
            f.dep_actuales.map(function (d) {
                return [nombreDep(d.caracteristica), valorDep(d), numeroLindo(d.precision),
                        DEP_CONOCIDAS[d.caracteristica] ? DEP_CONOCIDAS[d.caracteristica].significa : '—',
                        fechaLinda(d.fecha) + ' · ' + d.fuente];
            })));
    }

    if (f.nivel_genetica === 'completa') {
        dibujarCompleta(f);
    }
    if (f.puede_editar) {
        dibujarFormularios(f);
    }
    zonaFicha.hidden = false;
}

function dibujarCompleta(f) {
    // Historial de DEP: una evaluación nueva nunca pisa la anterior (RF-23)
    if (f.dep_historial.length > 0) {
        const historial = seccion('Historial de evaluaciones de DEP');
        historial.appendChild(tabla(['Fecha', 'Fuente', 'Característica', 'DEP', 'Precisión', 'Se publica en el catálogo'],
            f.dep_historial.map(function (d, indice) {
                let publica = d.publico ? 'Sí' : 'No';
                if (f.puede_editar) {
                    publica = crear('input');
                    publica.type = 'checkbox';
                    publica.checked = d.publico;
                    publica.setAttribute('aria-label', 'Publicar ' + nombreDep(d.caracteristica) + ' del ' + fechaLinda(d.fecha));
                    publica.addEventListener('change', function () {
                        guardar({ accion: 'publicar', indice: indice, publico: publica.checked });
                    });
                }
                return [fechaLinda(d.fecha), d.fuente, nombreDep(d.caracteristica), valorDep(d), numeroLindo(d.precision), publica];
            })));
    }

    // ADN (RF-24)
    const adn = seccion('Muestras de ADN');
    if (f.adn.length === 0) {
        adn.appendChild(crear('p', 'No tiene muestras de ADN.'));
    } else {
        adn.appendChild(tabla(['Fecha', 'Muestra', 'Laboratorio', 'Tipo', 'Progenitor', 'Resultado'],
            f.adn.map(function (m) {
                return [fechaLinda(m.fecha), m.muestra, m.laboratorio, m.tipo === 'filiacion' ? 'Filiación' : 'Identidad clon–donante',
                        m.progenitor ? textoLindo(m.progenitor) : '—', textoLindo(m.resultado)];
            })));
    }

    // Registro, consanguinidad, composición racial y defectos
    const otros = seccion('Registro y genética');
    const lista = crear('dl', null, 'datos');
    const r = f.registro;
    datoEnLinea(lista, 'Registro genealógico', r ? r.asociacion + ' N.º ' + r.numero + ' · ' + r.estado
        + (r.acepta_clones ? ' · acepta clones' : ' · no acepta clones') : 'Sin inscribir');
    datoEnLinea(lista, 'Consanguinidad calculada', numeroLindo(f.consanguinidad_calculada) + ' % (con los ancestros cargados)');
    datoEnLinea(lista, 'Consanguinidad registrada', f.consanguinidad === null ? '—' : numeroLindo(f.consanguinidad) + ' %');
    datoEnLinea(lista, 'Composición racial', f.composicion_racial.length === 0 ? '—'
        : f.composicion_racial.map(function (c) { return numeroLindo(c.porcentaje) + ' % ' + (c.raza_id === 'RAZ-01' ? f.raza : c.raza_id); }).join(' · '));
    datoEnLinea(lista, 'Portador de defectos', f.defectos.length === 0 ? 'Ninguno conocido' : f.defectos.join(', '));
    otros.appendChild(lista);

    // Historial de identificaciones (RF-13)
    const ids = seccion('Historial de identificaciones');
    ids.appendChild(tabla(['Tipo', 'Código', 'Alta', 'Baja'], f.identificaciones.map(function (i) {
        return [textoLindo(i.tipo), i.codigo, fechaLinda(i.alta), i.baja ? fechaLinda(i.baja) : 'Vigente'];
    })));
}

// ---------- Formularios del genetista (CU-04) ----------
function campoForm(form, etiqueta, nombre, tipo, opciones) {
    const div = crear('div');
    const label = crear('label', etiqueta);
    label.htmlFor = 'f-' + nombre;
    let entrada;
    if (opciones) {
        entrada = crear('select');
        opciones.forEach(function (o) {
            const op = crear('option', o[1]);
            op.value = o[0];
            entrada.appendChild(op);
        });
    } else {
        entrada = crear('input');
        entrada.type = tipo || 'text';
        if (tipo === 'number') {
            entrada.step = 'any';
        }
    }
    entrada.id = 'f-' + nombre;
    entrada.name = nombre;
    div.appendChild(label);
    div.appendChild(entrada);
    form.appendChild(div);
    return entrada;
}

function dibujarFormularios(f) {
    const zona = seccion('Cargar datos genéticos (genetista)');

    // ADN
    const formAdn = crear('form', null, 'grilla');
    formAdn.appendChild(crear('h4', 'Resultado de ADN', 'ancho-total'));
    const tipo = campoForm(formAdn, 'Tipo', 'tipo', null, f.origen === 'clon'
        ? [['filiacion', 'Filiación'], ['identidad_clon', 'Identidad clon–donante']] : [['filiacion', 'Filiación']]);
    const progenitor = campoForm(formAdn, 'Progenitor', 'progenitor', null, [['padre', 'Padre'], ['madre', 'Madre'], ['ambos', 'Ambos']]);
    const resultado = campoForm(formAdn, 'Resultado', 'resultado', null, [['verificada', 'Verificada'], ['excluida', 'Excluida']]);
    tipo.addEventListener('change', function () {
        const clon = tipo.value === 'identidad_clon';
        progenitor.parentElement.hidden = clon;
        resultado.innerHTML = '';
        (clon ? [['confirmada', 'Confirmada'], ['rechazada', 'Rechazada']] : [['verificada', 'Verificada'], ['excluida', 'Excluida']])
            .forEach(function (o) { const op = crear('option', o[1]); op.value = o[0]; resultado.appendChild(op); });
    });
    const muestra = campoForm(formAdn, 'Código de muestra', 'muestra');
    const laboratorio = campoForm(formAdn, 'Laboratorio', 'laboratorio');
    const fechaAdn = campoForm(formAdn, 'Fecha del resultado', 'fecha', 'date');
    const botonAdn = crear('button', 'Guardar resultado de ADN');
    botonAdn.type = 'submit';
    formAdn.appendChild(botonAdn);
    formAdn.addEventListener('submit', function (evento) {
        evento.preventDefault();
        guardar({ accion: 'adn', tipo: tipo.value, progenitor: progenitor.value, resultado: resultado.value,
                  muestra: muestra.value, laboratorio: laboratorio.value, fecha: fechaAdn.value });
    });
    zona.appendChild(formAdn);

    // DEP: una fila por característica; las vacías no se cargan
    const formDep = crear('form', null, 'grilla');
    formDep.appendChild(crear('h4', 'Nueva evaluación de DEP (se suma, no pisa: RF-23)', 'ancho-total'));
    const fechaDep = campoForm(formDep, 'Fecha', 'fecha_dep', 'date');
    const fuente = campoForm(formDep, 'Fuente', 'fuente');
    // M-3: se elige la característica de una lista y se carga valor + precisión; se pueden sumar varias
    const caracteristica = campoForm(formDep, 'Característica', 'dep_caracteristica', null, Object.keys(DEP_CONOCIDAS).map(function (clave) {
        return [clave, DEP_CONOCIDAS[clave].nombre + ' (' + DEP_CONOCIDAS[clave].unidad + ')'];
    }));
    const valorDep = campoForm(formDep, 'Valor', 'dep_valor', 'number');
    const precisionDep = campoForm(formDep, 'Precisión (0 a 1)', 'dep_precision', 'number');
    const agregar = crear('button', 'Agregar a la evaluación', 'boton-claro');
    agregar.type = 'button';
    formDep.appendChild(agregar);
    const cargadas = crear('ul', null, 'dep-cargadas ancho-total');
    formDep.appendChild(cargadas);
    const valores = [];
    function dibujarCargadas() {
        cargadas.innerHTML = '';
        if (valores.length === 0) {
            cargadas.appendChild(crear('li', 'Todavía no agregaste ninguna característica.', 'ayuda'));
        }
        valores.forEach(function (v, i) {
            const item = crear('li', DEP_CONOCIDAS[v.caracteristica].nombre + ': ' + numeroLindo(v.valor, true) + ' '
                + DEP_CONOCIDAS[v.caracteristica].unidad + (v.precision === null ? '' : ' · precisión ' + numeroLindo(v.precision)));
            const quitar = crear('button', 'Quitar', 'boton-chico boton-claro');
            quitar.type = 'button';
            quitar.addEventListener('click', function () { valores.splice(i, 1); dibujarCargadas(); });
            item.appendChild(quitar);
            cargadas.appendChild(item);
        });
    }
    dibujarCargadas();
    agregar.addEventListener('click', function () {
        if (valorDep.value === '') {
            mostrarEstado(caja, 'atencion', 'Escribí el valor de la DEP antes de agregarla.');
            return;
        }
        const nueva = { caracteristica: caracteristica.value, valor: Number(valorDep.value),
                        precision: precisionDep.value === '' ? null : Number(precisionDep.value) };
        const ya = valores.findIndex(function (v) { return v.caracteristica === nueva.caracteristica; });
        if (ya >= 0) {
            valores[ya] = nueva;   // la misma característica dos veces: queda la última
        } else {
            valores.push(nueva);
        }
        valorDep.value = '';
        precisionDep.value = '';
        dibujarCargadas();
    });
    const botonDep = crear('button', 'Guardar evaluación');
    botonDep.type = 'submit';
    formDep.appendChild(botonDep);
    formDep.addEventListener('submit', function (evento) {
        evento.preventDefault();
        if (valores.length === 0) {
            mostrarEstado(caja, 'atencion', 'Agregá al menos una característica con su valor.');
            return;
        }
        guardar({ accion: 'dep', fecha: fechaDep.value, fuente: fuente.value, valores: valores });
    });
    zona.appendChild(formDep);

    // Certezas que se pueden elegir: "Verificado por ADN" solo aparece si ya lo está; lo pone el sistema con el ADN (RN-15)
    function opcionesCerteza(v) {
        const lista = [['declarado', 'Declarado'], ['desconocido', 'Desconocido']];
        if (v.certeza === 'adn') {
            lista.unshift(['adn', 'Verificado por ADN (se mantiene si no lo cambiás)']);
        }
        return lista;
    }
    // Padre y madre (RF-18): el servidor controla sexo, especie, que nacieron antes y que no se forme un ciclo (RN-02, RN-03)
    if (f.origen !== 'clon') {
        const formVin = crear('form', null, 'grilla');
        formVin.appendChild(crear('h4', 'Padre y madre (vacío = desconocido)', 'ancho-total'));
        const padreId = campoForm(formVin, 'Id del padre (por ejemplo ANI-0103)', 'v_padre');
        padreId.value = f.padre.id || '';
        const padreCerteza = campoForm(formVin, 'Certeza del padre', 'v_padre_certeza', null, opcionesCerteza(f.padre));
        padreCerteza.value = f.padre.certeza || 'declarado';
        const madreId = campoForm(formVin, 'Id de la madre', 'v_madre');
        madreId.value = f.madre.id || '';
        const madreCerteza = campoForm(formVin, 'Certeza de la madre', 'v_madre_certeza', null, opcionesCerteza(f.madre));
        madreCerteza.value = f.madre.certeza || 'declarado';
        const botonVin = crear('button', 'Guardar padre y madre');
        botonVin.type = 'submit';
        formVin.appendChild(botonVin);
        formVin.addEventListener('submit', function (evento) {
            evento.preventDefault();
            guardar({ accion: 'vinculos',
                padre: { id: padreId.value.trim().toUpperCase(), certeza: padreCerteza.value },
                madre: { id: madreId.value.trim().toUpperCase(), certeza: madreCerteza.value } });
        });
        zona.appendChild(formVin);
    }

    // Registro genealógico (RF-25)
    const formReg = crear('form', null, 'grilla');
    formReg.appendChild(crear('h4', 'Registro genealógico', 'ancho-total'));
    const r = f.registro || {};
    const asociacion = campoForm(formReg, 'Asociación o registro', 'asociacion');
    asociacion.value = r.asociacion || '';
    const numero = campoForm(formReg, 'Número', 'numero');
    numero.value = r.numero || '';
    const estado = campoForm(formReg, 'Estado de la inscripción', 'estado_registro');
    estado.value = r.estado || '';
    const casilla = crear('div', null, 'casilla');
    const etiquetaAcepta = crear('label');
    const acepta = crear('input');
    acepta.type = 'checkbox';
    acepta.checked = r.acepta_clones === true;
    etiquetaAcepta.appendChild(acepta);
    etiquetaAcepta.appendChild(document.createTextNode(' Ese registro acepta clones'));
    casilla.appendChild(etiquetaAcepta);
    formReg.appendChild(casilla);
    const botonReg = crear('button', 'Guardar registro');
    botonReg.type = 'submit';
    formReg.appendChild(botonReg);
    formReg.addEventListener('submit', function (evento) {
        evento.preventDefault();
        guardar({ accion: 'registro', asociacion: asociacion.value, numero: numero.value, estado: estado.value, acepta_clones: acepta.checked });
    });
    zona.appendChild(formReg);
}

// Manda un cambio con la versión que se abrió (RNF-32) y vuelve a dibujar la ficha
async function guardar(datos) {
    datos.id = fichaActual._id;
    datos.version = fichaActual.version;
    const resultado = await enviarApi('api/ficha.php', datos);
    if (!resultado.ok) {
        mostrarEstado(caja, resultado.errores && resultado.errores[0].indexOf('Otro usuario') === 0 ? 'atencion' : 'critico',
                      resultado.mensaje, resultado.errores);
        caja.scrollIntoView({ behavior: 'smooth' });
        return;
    }
    await cargarFicha(fichaActual._id);
    if (resultado.avisos.length > 0) {
        mostrarEstado(caja, 'atencion', 'Se guardó, con avisos:', resultado.avisos);
    } else {
        mostrarEstado(caja, 'correcto', 'Se guardó el cambio.');
    }
    caja.scrollIntoView({ behavior: 'smooth' });
}

// Arranque: ficha por id, o el buscador propio con sus resultados (M-2)
const formBuscar = document.getElementById('form-buscar');
const textoBuscar = document.getElementById('texto-buscar');
formBuscar.addEventListener('submit', function (evento) {
    evento.preventDefault();
    const texto = textoBuscar.value.trim();
    if (texto === '') {
        mostrarEstado(caja, 'atencion', 'Escribí una caravana, RFID, microchip o nombre.');
        return;
    }
    history.replaceState(null, '', 'ficha_animal.php?buscar=' + encodeURIComponent(texto));
    buscar(texto);
});
if (parametros.get('id')) {
    cargarFicha(parametros.get('id'));
} else {
    formBuscar.hidden = false;
    textoBuscar.value = parametros.get('buscar') || '';
    if (textoBuscar.value) {
        buscar(textoBuscar.value);
    } else {
        textoBuscar.focus();
    }
}
