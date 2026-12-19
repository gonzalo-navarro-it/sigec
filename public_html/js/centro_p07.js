// P07 · Banco genético, tanques e instalaciones: el estado de cada tanque con el semáforo (RF-53)
// y la última temperatura de cada instalación (RF-89). Compras (R05) ve acá el aviso de recarga.

function diasHasta(fecha) {
    return Math.round((new Date(fecha + 'T00:00:00') - new Date(new Date().toDateString())) / 86400000);
}

async function tanques() {
    const d = await pedirApi('api/registros.php?r=tanques');
    if (!d.ok) return;
    const zona = panel('Estado de los tanques de nitrógeno (RF-53)');
    if (d.filas.length === 0) {
        zona.appendChild(crear('p', 'Todavía no hay tanques cargados.'));
        return;
    }
    zona.appendChild(tabla(['Tanque', 'Último nivel', 'Recarga', 'Material guardado', 'Estado'], d.filas.map(function (t) {
        const control = (t.controles || []).slice(-1)[0];
        const dias = diasHasta(t.proxima_recarga);
        let estado = ['correcto', 'Nivel normal'];
        if (control && control.nivel_cm < t.nivel_minimo_cm) {
            estado = ['critico', 'Nivel bajo el mínimo: avisar a Compras'];
        } else if (dias < 0) {
            estado = ['critico', 'Recarga vencida: avisar a Compras'];
        } else if (dias <= 7) {
            estado = ['atencion', 'Recarga en ' + dias + ' días: avisar a Compras'];
        }
        const dosis = (t.items || []).reduce(function (suma, i) { return suma + i.stock; }, 0);
        return [t.nombre + ' · ' + t._id,
                control ? numeroLindo(control.nivel_cm) + ' cm (mínimo ' + numeroLindo(t.nivel_minimo_cm) + ')' : 'Sin controles',
                fechaLinda(t.proxima_recarga), (t.items || []).length + ' ítems · ' + dosis + ' dosis',
                SEMAFORO[estado[0]].icono + ' ' + SEMAFORO[estado[0]].palabra + ': ' + estado[1]];
    })));
}

async function instalaciones() {
    const d = await pedirApi('api/registros.php?r=instalaciones');
    if (!d.ok) return;
    const zona = panel('Temperatura de las instalaciones (RF-89)');
    if (d.filas.length === 0) {
        zona.appendChild(crear('p', 'Todavía no hay instalaciones cargadas.'));
        return;
    }
    zona.appendChild(tabla(['Instalación', 'Rango', 'Última lectura', 'Estado'], d.filas.map(function (i) {
        const ultima = (i.lecturas || []).slice(-1)[0];
        const fuera = ultima && (ultima.temperatura < i.temp_min || ultima.temperatura > i.temp_max);
        const estado = !ultima ? ['pendiente', 'Sin lecturas'] : fuera ? ['critico', 'Fuera de rango'] : ['correcto', 'Dentro del rango'];
        return [i.nombre + ' · ' + nombreOpcion(i.tipo), numeroLindo(i.temp_min) + ' a ' + numeroLindo(i.temp_max) + ' °C',
                ultima ? numeroLindo(ultima.temperatura) + ' °C · ' + fechaLinda(ultima.fecha_hora) : '—',
                SEMAFORO[estado[0]].icono + ' ' + SEMAFORO[estado[0]].palabra + ': ' + estado[1]];
    })));
}

tanques();
instalaciones();
