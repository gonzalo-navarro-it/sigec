// Cambiar la propia clave (RF-03, RN-39). Al terminar, vuelve al inicio.
document.getElementById('form-clave').addEventListener('submit', async function (evento) {
    evento.preventDefault();
    const caja = document.getElementById('mensaje');
    const resultado = await enviarApi('api/clave.php', {
        actual: document.getElementById('actual').value,
        nueva: document.getElementById('nueva').value,
        repetida: document.getElementById('repetida').value,
    });
    if (!resultado.ok) {
        mostrarEstado(caja, 'critico', resultado.mensaje, resultado.errores);
        return;
    }
    mostrarEstado(caja, 'correcto', 'Listo, cambiaste tu clave. Te llevamos al inicio…');
    setTimeout(function () { window.location.href = 'inicio.php'; }, 1500);
});
