// P02 · Carpeta de documentos del proyecto (RF-95): el R15 los lee sin salir del sistema.
// El HTML del documento lo arma el servidor escapando todo el texto (api/markdown.php, RNF-05).

async function cargarLista() {
    const datos = await pedirApi('api/documentos.php');
    const lista = document.getElementById('lista-documentos');
    if (!datos.ok) {
        mostrarEstado(document.getElementById('mensaje'), 'critico', datos.mensaje);
        return;
    }
    lista.appendChild(crear('h3', 'Documentos'));
    const ul = crear('ul', null, 'lista-documentos');
    datos.documentos.forEach(function (d) {
        const li = crear('li');
        const a = crear('a', d.numero + '. ' + d.nombre + ' · v' + d.version_documento);
        a.href = '#doc-' + d.numero;
        a.addEventListener('click', function (evento) {
            evento.preventDefault();
            abrir(d.numero);
        });
        li.appendChild(a);
        ul.appendChild(li);
    });
    if (!datos.documentos.some(function (d) { return d.numero === 7; })) {
        ul.appendChild(crear('li', '7. Manual de Usuario · va al final, con el software probado', 'ayuda'));
    }
    lista.appendChild(ul);
    if (datos.documentos.length > 0) {
        abrir(datos.documentos[0].numero);
    }
}

async function abrir(numero) {
    const datos = await pedirApi('api/documentos.php?numero=' + numero);
    const zona = document.getElementById('documento');
    if (!datos.ok) {
        mostrarEstado(document.getElementById('mensaje'), 'critico', datos.mensaje);
        return;
    }
    const d = datos.documento;
    zona.innerHTML = '';
    zona.appendChild(crear('p', 'Documento ' + d.numero + ' de 8 · versión ' + d.version_documento + ' · ' + fechaLinda(d.fecha), 'ayuda'));
    const cuerpo = crear('div');
    cuerpo.innerHTML = d.html;   // ya viene escapado por el servidor
    zona.appendChild(cuerpo);
    zona.scrollIntoView({ behavior: 'smooth' });
}

cargarLista();
