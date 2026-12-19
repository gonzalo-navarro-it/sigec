// M-5: botones ← y → (Atrás y Adelante) al lado del camino de arriba (.miga), con el historial del navegador.
// Lo carga parciales/barra.php en todas las pantallas internas; no cambia rutas ni permisos.
document.addEventListener('DOMContentLoaded', function () {
    const miga = document.querySelector('.miga');
    if (!miga) {
        return;
    }
    const fila = document.createElement('div');
    fila.className = 'miga-fila';
    miga.parentNode.insertBefore(fila, miga);

    const botones = document.createElement('nav');
    botones.className = 'historial';
    botones.setAttribute('aria-label', 'Navegación');
    // Solo flechas, con nombre para lectores de pantalla.
    [['←', 'Atrás', function () { history.back(); }], ['→', 'Adelante', function () { history.forward(); }]].forEach(function (par) {
        const boton = document.createElement('button');
        boton.type = 'button';
        boton.className = 'boton-historial';
        boton.textContent = par[0];
        boton.title = par[1];
        boton.setAttribute('aria-label', par[1]);
        boton.addEventListener('click', par[2]);
        botones.appendChild(boton);
    });
    const atras = botones.children[0], adelante = botones.children[1];
    // Chrome, Edge y Opera saben si hay a dónde ir (Navigation API).
    // En otros navegadores, Atrás según el historial y Adelante queda habilitado.
    function actualizar() {
        if (window.navigation && 'canGoForward' in window.navigation) {
            atras.disabled = !window.navigation.canGoBack;
            adelante.disabled = !window.navigation.canGoForward;
        } else {
            atras.disabled = history.length <= 1;
        }
    }
    actualizar();
    window.addEventListener('pageshow', actualizar);
    if (window.navigation) { window.navigation.addEventListener('currententrychange', actualizar); }
    fila.appendChild(botones);
    fila.appendChild(miga);
});
