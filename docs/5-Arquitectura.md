> Copia en texto del Arquitectura · versión 3.1, 05/11/2026. Los diagramas están en el PDF original, en `docs/pdf/`.

# Arquitectura del Software — SIGEC

Nov 4, 2026 · @Gonzalo

El SIGEC se organiza en cuatro capas: presentación, lógica, acceso a datos y datos. Cada capa solo habla con la de al lado, así un cambio en una no rompe las otras (RNF-23). Es el documento 5 de 8.

## 1. Las capas

&#91;embedded content: arquitectura en 4 capas · lado cliente y lado servidor\]

La línea punteada separa el lado cliente (lo que corre en el navegador) del lado servidor. Los externos están punteados porque no son parte del sistema: solo intercambian archivos con la capa de lógica.

## 2. Qué hace cada capa

| Capa | Qué hace | Tecnología | Lado |
| --- | --- | --- | --- |
| 1. Presentación | Muestra las 15 pantallas, toma lo que carga el usuario y valida los formularios antes de enviarlos. Aplica la identidad visual: bordó suave, crema, semáforo pastel y número de oro | HTML5, CSS3 y JavaScript; responsive; arranca en `index.html` | Cliente (navegador) |
| 2. Lógica | Recibe cada pedido, controla la sesión y el permiso del rol, aplica las reglas de negocio (RN-01 a RN-36), calcula consanguinidad y fechas de parto, y arma las exportaciones | PHP 8.1; Java para cálculos pesados; tareas nocturnas por cron | Servidor |
| 3. Acceso a datos | Es la única capa que toca los archivos. Lee y escribe documentos JSON, valida los ids referidos, bloquea el archivo mientras escribe y controla la `version` para que dos usuarios no se pisen | PHP (un módulo por colección) | Servidor |
| 4. Datos | Guarda las 21 colecciones como archivos JSON, los documentos del proyecto y las copias de seguridad | Archivos `.json` en una carpeta fuera de la parte pública del hosting | Servidor |

Los sistemas externos (SENASA, asociaciones de raza, laboratorios de ADN) no entran al SIGEC: intercambian archivos CSV o JSON que pasan por la capa de lógica, que los valida antes de guardarlos.

## 3. Recorrido de un pedido

Ejemplo: la genetista Lucía abre la ficha ADN y DEP de Capitán 512 (P04). El pedido baja capa por capa y la respuesta vuelve por el mismo camino.

1. **Presentación:** Lucía busca "512". La pantalla manda un pedido por HTTPS con el texto buscado y su sesión.
2. **Lógica:** verifica que la sesión esté vigente y que el rol R11 tenga permiso en Genética. Si no lo tiene, corta acá y responde "sin acceso".
3. **Acceso a datos:** busca en `animales.json` el documento cuya identificación es 512 y lo devuelve completo, con su ADN y sus DEP adentro.
4. **Datos:** el archivo se lee del disco; no hace falta juntar varias tablas.
5. **Lógica, de vuelta:** filtra lo que el rol no puede ver, deja registro en `auditoria` y arma la respuesta en JSON.
6. **Presentación, de vuelta:** dibuja la ficha con el semáforo: ADN verificado en verde y la madre declarada en amarillo.

Cuando Lucía **guarda** un cambio, en el paso 3 la capa de acceso a datos además valida que los ids existan (RN-33), compara la `version` y bloquea el archivo mientras escribe (RNF-32).

## 4. Carpetas del proyecto en el hosting

Lo público va en la carpeta raíz del hosting (`public_html` en cPanel); los datos van afuera, donde el navegador no llega.

```text
public_html/                 ← lo que se ve desde internet
├── index.html               ← entrada del sistema
├── catalogo.html            ← lado cliente, sin sesión
├── css/                     ← estilos: paleta y número de oro
├── js/                      ← comportamiento de las pantallas
├── img/                     ← logo y fotos
└── api/                     ← capa de lógica (PHP)
    ├── sesion.php
    ├── animales.php
    ├── exportar.php
    └── datos/               ← capa de acceso a datos (PHP)

sigec_datos/                 ← fuera de lo público (capa de datos)
├── colecciones/             ← animales.json, servicios.json, ...
├── documentos/              ← los 8 documentos del proyecto (PDF)
└── respaldos/               ← copia diaria (RNF-21)
```

## 5. Seguridad por capa

| Capa | Cómo se protege | Requisitos |
| --- | --- | --- |
| Presentación | Todo viaja por HTTPS; los datos que se muestran se escapan para evitar XSS; el catálogo solo recibe datos públicos | RNF-03, RNF-05 |
| Lógica | El permiso se controla en el servidor en cada acción, no solo ocultando botones; contraseñas con hash; doble factor para los niveles altos; la sesión vence a los 30 minutos | RN-01, RNF-01, RNF-02, RNF-07 |
| Acceso a datos | Valida todo dato antes de usarlo para buscar o armar un nombre de archivo; valida los ids; bloquea el archivo al escribir | RNF-04, RNF-29, RNF-32 |
| Datos | La carpeta está fuera de lo público, no se sube al repositorio ni se pasa a ninguna IA; copia diaria fuera del servidor | RNF-09, RNF-21 |

Como dijo la cátedra, no se crea una inseguridad para después solucionarla: cada capa se protege desde el diseño.

## 6. Carga sin conexión en el campo

En la manga no siempre hay señal, así que el celular trabaja solo y después sincroniza (RF-67, RNF-13, CU-20).

1. **Sin señal:** la capa de presentación guarda cada pesada, servicio o movimiento en el almacenamiento del navegador del celular (IndexedDB), con un id provisorio `TMP-`.
2. **Vuelve la señal:** el celular envía la lista de registros pendientes a la capa de lógica.
3. **El servidor valida** cada registro como si se cargara en línea: permisos, reglas e ids.
4. **Asigna los ids definitivos** y devuelve la equivalencia (`TMP-` → `MOV-0249`), para que el celular corrija los vínculos.
5. **Si hay conflicto** (otro usuario cambió el mismo animal), no pisa: guarda el registro como pendiente y avisa al encargado de campo.

## 7. Tareas programadas

El hosting compartido no permite procesos que corran todo el tiempo, así que las tareas pesadas corren de noche por cron (RNF-16).

| Tarea | Cuándo | Qué hace |
| --- | --- | --- |
| Copia de seguridad | Todas las noches | Copia la carpeta de colecciones fuera del servidor principal (RNF-21) |
| Revisión de vínculos | Todas las noches | Recorre los ids del Diccionario, sección 8, y avisa si alguno quedó roto |
| Recálculo genético | Todas las noches | Recalcula consanguinidad y composición racial de todo el plantel (Java) |
| Alertas de vencimiento | Todas las mañanas | Revisa recargas de nitrógeno, vacunas y accesos temporales por vencer, y deja los avisos en el panel |
