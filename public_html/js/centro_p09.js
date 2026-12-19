// P09 · Finanzas y compras: cuentas corrientes de clientes (RF-80) y pagos. Nunca muestra
// genealogía, DEP, ADN ni clonación (RN-19): solo importes y comprobantes.

async function cuentas() {
    const d = await pedirApi('api/acciones.php?a=cuentas');
    if (!d.ok) return;
    const zona = panel('Cuentas corrientes de clientes (RF-80)');
    if (d.cuentas.length === 0) {
        zona.appendChild(crear('p', 'Todavía no hay ventas.'));
        return;
    }
    const pesos = function (n) { return '$ ' + Number(n).toLocaleString('es-AR'); };
    const formularios = crear('div');
    zona.appendChild(tabla(['Cliente', 'Vendido', 'Pagado', 'Saldo', 'Ventas'], d.cuentas.map(function (c) {
        const ventas = crear('div', null, 'acciones-fila');
        c.ventas.forEach(function (v) {
            const texto = v.id + ' · ' + pesos(v.total) + ' · ' + textoLindo(v.estado);
            if (d.puede_cobrar && v.estado !== 'pagada' && v.estado !== 'anulada') {
                const b = crear('button', 'Cobrar ' + texto, 'boton-chico boton-claro');
                b.type = 'button';
                b.addEventListener('click', function () { formPago(formularios, v); });
                ventas.appendChild(b);
            } else {
                ventas.appendChild(crear('span', texto));
            }
        });
        const saldo = (c.saldo > 0 ? SEMAFORO.atencion.icono + ' ' : SEMAFORO.correcto.icono + ' ') + pesos(c.saldo);
        return [c.cliente, pesos(c.vendido), pesos(c.pagado), saldo, ventas];
    })));
    zona.appendChild(formularios);
}

function formPago(zona, venta) {
    zona.innerHTML = '';
    construirFormulario(zona, 'Pago de la venta ' + venta.id,
        [['fecha', 'Fecha', 'fecha'], ['importe', 'Importe ($)', 'numero'], ['medio', 'Medio', 'opciones', ['efectivo', 'transferencia', 'cheque']]],
        {}, 'Registrar pago', async function (v) {
            const r = await enviarApi('api/acciones.php', { a: 'pago', id: venta.id, version: venta.version, fecha: v.fecha, importe: v.importe, medio: v.medio });
            if (r.ok) setTimeout(function () { location.reload(); }, 1200);
            return r;
        }, 'pg');
}

cuentas();
