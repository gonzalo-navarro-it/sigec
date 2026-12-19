// Utilidades que comparten todas las pantallas.

// "2024-08-14" -> "14/08/2024" (Diccionario 1.1: en pantalla dd/mm/aaaa)
function fechaLinda(fecha) {
    if (!fecha) {
        return '—';
    }
    const [anio, mes, dia] = fecha.slice(0, 10).split('-');
    return dia + '/' + mes + '/' + anio + (fecha.length > 10 ? ' ' + fecha.slice(11, 16) : '');
}

// 0.62 -> "0,62"; con signo: 12 -> "+12" (Diccionario 1.1: en pantalla con coma)
function numeroLindo(numero, conSigno) {
    if (numero === null || numero === undefined || numero === '') {
        return '—';
    }
    const texto = String(numero).replace('.', ',');
    return (conSigno && numero > 0 ? '+' : '') + texto;
}

// Crea un elemento con texto (siempre como texto, nunca como HTML: RNF-05)
function crear(etiqueta, texto, clase) {
    const elemento = document.createElement(etiqueta);
    if (texto !== undefined && texto !== null) {
        elemento.textContent = typeof sinCodigos === 'function' ? sinCodigos(String(texto)) : texto;   // M-1
    }
    if (clase) {
        elemento.className = clase;
    }
    return elemento;
}

// Arma una tabla: encabezados y filas (cada celda es texto o un elemento ya creado)
function tabla(encabezados, filas) {
    const t = crear('table', null, 'tabla');
    const cabeza = t.createTHead().insertRow();
    encabezados.forEach(function (titulo) {
        cabeza.appendChild(crear('th', titulo));
    });
    const cuerpo = t.createTBody();
    filas.forEach(function (fila) {
        const tr = cuerpo.insertRow();
        fila.forEach(function (celda) {
            const td = tr.insertCell();
            if (celda instanceof Node) {
                td.appendChild(celda);
            } else {
                td.textContent = celda;
            }
        });
    });
    return t;
}

// Pide algo a la API y devuelve el JSON; si falla la conexión, devuelve un error parecido
async function pedirApi(url, opciones) {
    try {
        const respuesta = await fetch(url, opciones);
        if (respuesta.status === 401) {
            window.location.href = 'index.html?sesion=vencida';
            return { ok: false, mensaje: 'Tu sesión venció.' };
        }
        return await respuesta.json();
    } catch (error) {
        return { ok: false, mensaje: 'No se pudo conectar con el servidor.' };
    }
}

function enviarApi(url, datos) {
    return pedirApi(url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(datos) });
}
