// Pantalla de inicio de sesión (P01, CU-01): manda usuario y clave a api/login.php
// y muestra el resultado sin recargar la página.

const formulario = document.getElementById('form-login');
const cajaMensaje = document.getElementById('mensaje');

// Muestra un aviso con color + ícono + palabra (RNF-28)
function mostrarMensaje(nivel, texto) {
    if (nivel === 'critico') {
        cajaMensaje.className = 'estado estado-critico';
        cajaMensaje.textContent = '⚠ Crítico: ' + texto;
    } else {
        cajaMensaje.className = 'estado estado-atencion';
        cajaMensaje.textContent = '⏱ Atención: ' + texto;
    }
    cajaMensaje.hidden = false;
}

// Si inicio.php nos mandó acá por 30 minutos sin uso, avisarlo (RNF-07)
const parametros = new URLSearchParams(window.location.search);
if (parametros.get('sesion') === 'vencida') {
    mostrarMensaje('atencion', 'Tu sesión venció por 30 minutos sin uso. Iniciá sesión de nuevo.');
}

// Manda los datos a api/login.php y muestra el resultado. La usan el formulario y los botones del modo demo.
async function entrar(datos) {
    try {
        const respuesta = await fetch('api/login.php', { method: 'POST', body: datos });
        const resultado = await respuesta.json();

        if (resultado.ok) {
            window.location.href = resultado.ir_a;
            return;
        }

        // Si el mensaje habla de cuenta bloqueada es Crítico; si no, Atención
        if (resultado.mensaje.toLowerCase().includes('bloqueada')) {
            mostrarMensaje('critico', resultado.mensaje);
        } else {
            mostrarMensaje('atencion', resultado.mensaje);
        }
    } catch (error) {
        mostrarMensaje('critico', 'No se pudo conectar con el servidor. Revisá que Apache esté encendido en XAMPP.');
    }
}

formulario.addEventListener('submit', function (evento) {
    evento.preventDefault(); // que el formulario no recargue la página

    const datos = new FormData();
    datos.append('usuario', document.getElementById('usuario').value);
    datos.append('clave', document.getElementById('clave').value);
    entrar(datos);
});

// ---------- Modo demo: "Entrar como…" ----------
// Solo aparece si el servidor dice que MODO_DEMO está en true. El botón manda únicamente el id del rol:
// el servidor pone el usuario de prueba y la clave, y entra por el mismo login.
const ICONOS_ROL = {
    R01: 'tablero', R02: 'tablero', R03: 'finanzas', R04: 'ventas', R05: 'exportar',
    R06: 'rodeo', R07: 'cruza', R08: 'tanque', R09: 'alta', R10: 'rodeo',
    R11: 'adn', R12: 'clonacion', R13: 'personal', R14: 'usuarios', R15: 'documentos',
};

async function cargarDemo() {
    let resultado;
    try {
        const respuesta = await fetch('api/login.php?accion=demo');
        resultado = await respuesta.json();
    } catch (error) {
        return; // sin servidor no hay modo demo; el formulario ya avisa si falla
    }
    if (!resultado.ok) {
        return; // MODO_DEMO en false: la sección queda escondida
    }
    const zona = document.getElementById('demo-roles');
    resultado.roles.forEach(function (rol) {
        const boton = document.createElement('button');
        boton.type = 'button';
        boton.className = 'demo-boton';
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('class', 'icono');
        svg.setAttribute('aria-hidden', 'true');
        const uso = document.createElementNS('http://www.w3.org/2000/svg', 'use');
        uso.setAttribute('href', 'img/iconos.svg#' + (ICONOS_ROL[rol._id] || 'usuarios'));
        svg.appendChild(uso);
        const nombre = document.createElement('span');
        nombre.textContent = rol.nombre;
        boton.appendChild(svg);
        boton.appendChild(nombre);
        boton.addEventListener('click', function () {
            const datos = new FormData();
            datos.append('demo_rol', rol._id);
            entrar(datos);
        });
        zona.appendChild(boton);
    });
    document.getElementById('demo').hidden = false;
}
cargarDemo();
