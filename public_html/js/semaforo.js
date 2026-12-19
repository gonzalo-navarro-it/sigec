// Semáforo del Prototipo §4.2: cada aviso lleva color + ícono + palabra (RNF-28).
// Lo usan todas las pantallas. Escribe con textContent: nada de lo que llega se ejecuta (RNF-05).

const SEMAFORO = {
    correcto:  { clase: 'estado-correcto',  icono: '✓', palabra: 'Correcto' },
    pendiente: { clase: 'estado-pendiente', icono: 'ℹ', palabra: 'Pendiente' },
    atencion:  { clase: 'estado-atencion',  icono: '⏱', palabra: 'Atención' },
    critico:   { clase: 'estado-critico',   icono: '⚠', palabra: 'Crítico' },
};

// M-1: los códigos de los documentos (P01 a P15, RF, RNF, RN, CU) quedan en el código y en docs/, no en pantalla.
// Los mensajes del servidor los traen para el desarrollador; acá se sacan antes de mostrar cualquier texto.
const CODIGO_DOC = String.raw`(?:(?:RF|RNF|RN|CU)-\d+|P(?:0[1-9]|1[0-5])\b)`;
const LISTA_CODIGOS = CODIGO_DOC + String.raw`(?:\s*(?:a|y|,)\s*` + CODIGO_DOC + ')*';
const QUITAR_CODIGOS = [
    [new RegExp(String.raw`\s*\(` + LISTA_CODIGOS + String.raw`\)`, 'g'), ''],              // "(RN-33)", "(RF-08, RN-01)", "(P12)"
    [new RegExp(String.raw`[,;:]?\s*` + LISTA_CODIGOS + String.raw`(?=\))`, 'g'), ''],      // "(queda así, RN-27)" -> "(queda así)"
    [new RegExp(String.raw`\(` + LISTA_CODIGOS + String.raw`[:,]\s*`, 'g'), '('],           // "(RF-44: nace…)" -> "(nace…)"
    [new RegExp(LISTA_CODIGOS + String.raw`\s*·\s*`, 'g'), ''],                              // "P08 · Rodeo" -> "Rodeo"
    [new RegExp(String.raw`[:,]?\s*\b` + LISTA_CODIGOS, 'g'), ''],                           // lo que quede suelto
    [/\s+([.,;:)])/g, '$1'],
    [/\(\s*\)/g, ''],
    [/\s{2,}/g, ' '],
];
function sinCodigos(texto) {
    if (typeof texto !== 'string') {
        return texto;
    }
    return QUITAR_CODIGOS.reduce(function (t, par) { return t.replace(par[0], par[1]); }, texto).trim();
}

// Muestra un aviso en la caja. "detalles" es una lista opcional (por ejemplo, los errores).
function mostrarEstado(caja, nivel, texto, detalles) {
    const estado = SEMAFORO[nivel];
    caja.className = 'estado ' + estado.clase;
    caja.textContent = estado.icono + ' ' + estado.palabra + ': ' + sinCodigos(texto);

    if (detalles && detalles.length > 0) {
        const lista = document.createElement('ul');
        detalles.forEach(function (detalle) {
            const item = document.createElement('li');
            item.textContent = sinCodigos(detalle);
            lista.appendChild(item);
        });
        caja.appendChild(lista);
    }
    caja.hidden = false;
}

// Pasa un valor guardado (minúscula, sin tildes, con guion bajo) a texto para mostrar
function textoLindo(valor) {
    const especiales = { rfid: 'RFID', caravana_visual: 'Caravana visual', capon: 'Capón', zaino: 'Zaino' };
    if (especiales[valor]) {
        return especiales[valor];
    }
    const texto = valor.replace(/_/g, ' ');
    return texto.charAt(0).toUpperCase() + texto.slice(1);
}
