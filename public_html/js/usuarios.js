// P02 · Gestión de usuarios (RF-05, RF-06, RN-37). El servidor decide qué puede hacer cada rol:
// el R14 administra todo; el R01 solo ve las cuentas del R14 para desbloquearlas.

const caja = document.getElementById('mensaje');
let roles = [];

async function cargar() {
    const datos = await pedirApi('api/usuarios.php');
    if (!datos.ok) {
        mostrarEstado(caja, 'critico', datos.mensaje);
        return;
    }
    roles = datos.roles;
    if (datos.es_admin) {
        const select = document.getElementById('nuevo-rol');
        if (select.options.length === 0) {
            roles.forEach(function (r) {
                const o = crear('option', r._id + ' · ' + r.nombre);
                o.value = r._id;
                select.appendChild(o);
            });
        }
        document.getElementById('form-nuevo').hidden = false;
    } else {
        document.getElementById('titulo-usuarios').textContent = 'Desbloquear al administrador del sistema';
    }
    dibujar(datos.usuarios, datos.es_admin);
}

function estadoCuenta(u) {
    if (!u.activo) return SEMAFORO.critico.icono + ' Dado de baja';
    if (u.bloqueado) return SEMAFORO.critico.icono + ' Bloqueado (' + u.intentos_fallidos + ' intentos)';
    if (u.debe_cambiar_clave) return SEMAFORO.atencion.icono + ' Clave provisoria';
    return SEMAFORO.correcto.icono + ' Activo';
}

function boton(texto, accion, claro) {
    const b = crear('button', texto, 'boton-chico' + (claro ? ' boton-claro' : ''));
    b.type = 'button';
    b.addEventListener('click', accion);
    return b;
}

function dibujar(usuarios, esAdmin) {
    const zona = document.getElementById('usuarios');
    zona.innerHTML = '';
    zona.appendChild(tabla(['Usuario', 'Rol', 'Estado', 'Vence', 'Doble factor', 'Acciones'], usuarios.map(function (u) {
        const acciones = crear('div', null, 'acciones-fila');
        if (u.bloqueado) {
            acciones.appendChild(boton('Desbloquear', function () { cambiar(u, { cambio: 'desbloquear' }); }));
        }
        let rol = u.rol;
        if (esAdmin) {
            rol = crear('select');
            rol.setAttribute('aria-label', 'Rol de ' + u.usuario);
            roles.forEach(function (r) {
                const o = crear('option', r._id + ' · ' + r.nombre);
                o.value = r._id;
                o.selected = r._id === u.rol_id;
                rol.appendChild(o);
            });
            rol.addEventListener('change', function () { cambiar(u, { cambio: 'rol', rol_id: rol.value }); });
            acciones.appendChild(boton(u.activo ? 'Dar de baja' : 'Reactivar', function () { cambiar(u, { cambio: 'activo', activo: !u.activo }); }, true));
            acciones.appendChild(boton('Nueva clave provisoria', function () { cambiar(u, { cambio: 'restablecer_clave' }); }, true));
            acciones.appendChild(boton('Vencimiento', function () {
                const vence = prompt('Fecha de vencimiento (aaaa-mm-dd), o vacío para que no venza:', u.vence || '');
                if (vence !== null) cambiar(u, { cambio: 'vence', vence: vence });
            }, true));
        }
        return [u.usuario, rol, estadoCuenta(u), u.vence ? fechaLinda(u.vence) : '—', u.doble_factor ? 'Sí' : 'No', acciones];
    })));
}

async function cambiar(usuario, datos) {
    datos.accion = 'cambiar';
    datos.id = usuario._id;
    datos.version = usuario.version;
    const r = await enviarApi('api/usuarios.php', datos);
    if (!r.ok) {
        mostrarEstado(caja, 'critico', r.mensaje, r.errores);
    } else if (r.clave_provisoria) {
        mostrarEstado(caja, 'atencion', 'Clave provisoria de ' + usuario.usuario + ': ' + r.clave_provisoria
            + '. Entregásela en persona; no se vuelve a mostrar y se cambia en el primer ingreso (RN-39).');
    } else {
        mostrarEstado(caja, 'correcto', 'Se guardó el cambio de ' + usuario.usuario + '.');
    }
    cargar();
}

document.getElementById('form-nuevo').addEventListener('submit', async function (evento) {
    evento.preventDefault();
    const r = await enviarApi('api/usuarios.php', {
        accion: 'crear', usuario: document.getElementById('nuevo-usuario').value,
        rol_id: document.getElementById('nuevo-rol').value, vence: document.getElementById('nuevo-vence').value,
    });
    if (!r.ok) {
        mostrarEstado(caja, 'critico', r.mensaje, r.errores);
        return;
    }
    mostrarEstado(caja, 'atencion', 'Se creó ' + r.usuario.usuario + ' (' + r.usuario.rol + '). Clave provisoria: ' + r.clave_provisoria
        + '. Entregásela en persona; no se vuelve a mostrar y se cambia en el primer ingreso (RN-39).');
    document.getElementById('form-nuevo').reset();
    cargar();
});

cargar();
