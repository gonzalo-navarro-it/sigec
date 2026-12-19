// P11 · Ventas y remates: registrar una venta (RF-75). El servidor, en una sola operación, guarda
// la venta, da de baja el animal por venta y suma el ingreso en finanzas. Rechaza vender a faena
// un animal en período de retiro (RN-18).

const rol = document.getElementById('centro').dataset.rol;

async function venta() {
    if (rol !== 'R04') return;
    const clientes = await pedirApi('api/registros.php?r=clientes');
    const zona = panel('Registrar una venta (RF-75)');
    const enlace = crear('a', 'Consultas del catálogo');
    enlace.href = 'consultas.php';
    zona.appendChild(enlace);
    construirFormulario(zona, 'Venta', [
        ['animal', 'Animal (caravana, nombre o id)', 'texto'], ['cliente_id', 'Cliente', 'cliente'], ['fecha', 'Fecha', 'fecha'],
        ['canal', 'Canal', 'opciones', ['directa', 'remate', 'exposicion']], ['destino', 'Destino', 'opciones', ['reproduccion', 'faena']],
        ['precio', 'Precio ($)', 'numero'], ['comprobante', 'Número de comprobante', 'texto'],
    ], { clientes: clientes.ok ? clientes.filas.map(function (c) { return { id: c._id, nombre: c.nombre }; }) : [] },
    'Registrar venta', async function (v) {
        const a = await resolverAnimal(v.animal);
        if (!a.ok) return a;
        const r = await enviarApi('api/acciones.php', { a: 'venta', animal_id: a.id, cliente_id: v.cliente_id, fecha: v.fecha, canal: v.canal,
                                                        destino: v.destino, precio: v.precio, comprobante: v.comprobante });
        if (r.ok) {
            r.avisos = ['Venta ' + r.venta + ': ' + a.ficha.nombre + ' quedó dado de baja por venta y el ingreso pasó a finanzas.'];
        }
        return r;
    }, 'v');
}

venta();
