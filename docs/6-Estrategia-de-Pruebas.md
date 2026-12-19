# Estrategia de Pruebas — SIGEC: Cabaña de Cruzamiento Genético y Clonación

Documento 6 de 8 · Versión 0.7 · 17/11/2026 · Gonzalo Navarro

> Se completa durante la construcción del software. Claude Code agrega los casos de cada etapa y registra los que prueba él; Gonzalo prueba los manuales y completa "Obtenido", "Estado" y "Probó".
>
> Versión 0.7: Gonzalo pasó las 20 pruebas manuales; se corrigieron los defectos D-12 a D-14 (CP-108 a CP-110) y se suman las mejoras del 17/11: datos de ejemplo en todas las colecciones (CP-111), pantallas sin códigos (CP-112), exportación .xlsx (CP-113), alertas clickeables (CP-114) y el recorrido de las mejoras visuales (CP-115). Las pruebas automáticas son 20 archivos.
>
> Versión 0.6: los casos del alta pasan al CU-23 Registrar animal; se suman la auditoría (CP-80), los casos de cada módulo nuevo (CP-81 a CP-103), el aviso de duplicados (CP-104, RF-10), los potreros (CP-105, RF-64) y la recreación de los datos de ejemplo (CP-106). Lo que no se construye en esta versión (RF-12, RF-56, RF-67, RNF-02) queda en la sección 2. Las pruebas automáticas están en `pruebas/` (19 archivos; se corren todos con `pruebas/correr_todas.php`). El CP-107 prueba el modo demo del login.
>
> Versión 0.5: se suman los CP-70 a CP-72 (capa de datos) y los CP-73 a CP-79 (sesión, permisos, alta de animales y animales de ejemplo). El alta de animales pasa de la P04 a la P08 en los CP-08 a CP-11 y CP-59.
>
> Versión 0.4: se suman los CP-65 a CP-69 (desbloqueo del R14, recuperación de acceso y clave provisoria), según el DERS 3.2.
>
> Versión 0.3: el R15 pasa a llamarse Administrador general (auditor, solo lectura), sin cambios de permisos.
>
> Versión 0.2: se ajusta el CP-08 y se suman el CP-59 (color de la raza) y los CP-60 a CP-62 (alimentación), según el DERS 3.1.

## 1. Propósito

Este documento dice **qué se prueba** del software SIGEC, **cómo**, **con qué datos** y **qué resultado se espera**. También registra el **período de prueba**: qué se probó, quién lo probó, qué falló y cómo se corrigió.

Como dijo la cátedra, siempre va a haber errores; por eso se prueba y se documenta. Este registro muestra que cada requisito se verificó y quién lo hizo.

## 2. Alcance

| Se prueba | No se prueba en esta versión |
| --- | --- |
| Las 15 pantallas del Prototipo (P01 a P15) | La conexión real con SENASA, SRA y laboratorios (se prueba con archivos de ejemplo) |
| Los permisos de los 15 roles (matriz 3.4 del DERS) | La disponibilidad del 99 % (RNF-12), que depende del hosting |
| Los criterios de aceptación del DERS, sección 4.13 | El rendimiento con 20.000 animales (RNF-14), que necesita datos masivos |
| Las reglas de negocio RN-01 a RN-39 que tocan las pantallas | El lector RFID físico (se simula escribiendo el código) |
| La base JSON: ids, vínculos, bloqueo y versión | La carga sin conexión desde el celular (RF-67, RNF-13, CU-20): no se construye en esta versión; necesita un modo offline en el navegador (IndexedDB) y la sincronización con ids `TMP-`, que no entran en el plazo de entrega. El CP-36 queda como "No aplica" |
| La exportación a planilla y el lado cliente | El doble factor al iniciar sesión (RNF-02): no se construye; el campo `doble_factor` se guarda según el nivel del rol, pero el segundo paso necesita un canal (correo o app) que el hosting de prueba no tiene |
| El diseño: paleta, semáforo, número de oro y responsive | El plan sanitario anual por especie y categoría (RF-56): no se construye; los tratamientos y vencimientos sí (RF-57, RF-59) |
| | El pasaporte y la reseña de equinos (RF-12): no se construye; necesita campos nuevos en el Diccionario. El microchip de los equinos sí se controla (RF-08) |

## 3. Tipos de prueba

| Tipo | Qué controla | Cómo se hace | Quién |
| --- | --- | --- | --- |
| **Funcional** | Que cada caso de uso haga lo que dice | Seguir los pasos del caso en la pantalla | Gonzalo |
| **De rechazo** | Que el sistema frene lo que no debe pasar (columna "Caso que debe rechazarse" de 4.13) | Cargar el dato prohibido y ver que no se guarde y que avise | Gonzalo y Claude Code |
| **De permisos** | Que cada rol vea y haga solo lo suyo, aun escribiendo la dirección a mano | Entrar con cada usuario de prueba y pedir lo prohibido por la pantalla y por la dirección de la API | Gonzalo y Claude Code |
| **De datos** | Ids únicos, vínculos válidos, guardado completo y control de versión | Pruebas automáticas en `pruebas/` | Claude Code |
| **De cálculo** | Consanguinidad y fecha probable de parto contra casos hechos a mano | Pruebas automáticas en `pruebas/` | Claude Code |
| **De interfaz** | Paleta, semáforo con ícono y palabra, número de oro, responsive | Mirar cada pantalla en PC y en celular (360 px) | Gonzalo |
| **De seguridad** | Datos fuera de lo público, escape de lo que se muestra, CSV sin fórmulas | Intentar abrir los JSON desde el navegador, cargar texto con `<script>` | Gonzalo y Claude Code |

## 4. Entorno de prueba

| Elemento | Detalle |
| --- | --- |
| Equipo | La computadora de Gonzalo |
| Servidor | PHP 8.1 o superior: `php -S localhost:8000 -t public_html` |
| Navegadores | Chrome y Firefox actuales; celular Android o el modo celular de Chrome a 360 px (RNF-20) |
| Datos | Los de ejemplo, que crea `herramientas/crear_datos_ejemplo.php`. Antes de cada ronda de pruebas se vuelven a crear, para arrancar siempre igual |
| Pruebas automáticas | `php pruebas/correr.php` |
| Después | La misma ronda se repite en el hosting antes del 18/11 |

## 5. Datos de prueba

Todos los datos son inventados. Ningún nombre corresponde a una cabaña real.

**Usuarios de prueba (uno por rol).** La clave de prueba es `CabanaDemo26`, la misma para todos (`herramientas/crear_usuarios.php`). Antes de subir al hosting se cambian todas.

| Usuario | Rol | Entra a |
| --- | --- | --- |
| `propietario` | R01 Propietario / Director | P02 con todos los indicadores |
| `gerente` | R02 Gerente general | P02 con todos los indicadores |
| `finanzas` | R03 Administrativo de finanzas | P09 |
| `comercial` | R04 Administrativo comercial | P11 |
| `compras` | R05 Encargado de compras y stock | P09 |
| `veterinario` | R06 Médico veterinario | P08 |
| `reproduccion` | R07 Técnico en reproducción | P08 |
| `laboratorio` | R08 Técnico de laboratorio | P06 y P07 |
| `capataz` | R09 Encargado de campo | P08 |
| `operario` | R10 Operario de campo | P08 |
| `genetista` | R11 Genetista (Lucía Méndez) | P03 |
| `biotecnologo` | R12 Biotecnólogo | P06 y P07 |
| `agronomo` | R13 Ingeniero agrónomo | P08 |
| `admin` | R14 Administrador del sistema | P02, vista de usuarios |
| `auditor` | R15 Administrador general (auditor, solo lectura) | P02, vista de módulos y documentos |

**Animales de prueba.**

| Id | Animal | Para qué sirve |
| --- | --- | --- |
| `ANI-0512` | Capitán 512, toro Angus colorado | Ficha completa del Prototipo 7.2; raciones e historial combinado (CP-60, CP-61) |
| `ANI-0103` | Padre de Capitán 512, ADN verificado | Árbol genealógico con certeza "adn" |
| `ANI-0287` | Madre de Capitán 512, declarada | Árbol genealógico con certeza "declarado" |
| `ANI-0021`, `ANI-0034`, `ANI-0045`, `ANI-0058` | Abuelos de Capitán 512 (Gaucho 21, Estrella 34, Lucero 45 y Paloma 58) | Tercera generación del árbol (CP-15) |
| `ANI-0526`; `ANI-0519` y `ANI-0520`; `ANI-0524` y `ANI-0525` | Vaquillona Sin Parentesco (con Capitán 512); Primo Toro y Prima Vaquillona; Medio Hermano y Media Hermana (portadores de artrogriposis múltiple), con sus padres y abuelos `ANI-0513` a `ANI-0523` | Consanguinidad 0 %, 6,25 % y 12,5 % (RF-21) y aviso de defecto compartido (RF-26). Los carga `herramientas/crear_animales_consanguinidad.php` |
| `ANI-0529`, `ANI-0103` y `ANI-0528` | Clon de Don Ramón, su donante Don Ramón 103 y la Hija de Don Ramón (madre `ANI-0527`) | Consanguinidad del clon × la hija: 25 % (RN-09) |
| `ANI-0530` a `ANI-0533` y `ANI-0512` | Brasero 701 y Carbón 702 (toros colorado y negro), Amapola 703 y Noche 704 (vaquillonas colorada y negra), más Capitán 512 | Catálogo P12. Los carga `herramientas/crear_animales_catalogo.php` |
| (Etapa 1) | Un equino con el AIE vencido | Traslado bloqueado (RN-17) |
| (Etapa 1) | Un animal en período de retiro | Venta a faena bloqueada (RN-18) |

## 6. Criterio de aprobación

El software se da por probado cuando:

1. **Todos** los casos de los requisitos de prioridad Alta están en "Pasó".
2. **Todos** los casos de rechazo de la sección 4.13 del DERS rechazan lo que tienen que rechazar.
3. Ningún rol puede ver ni hacer algo que la matriz 3.4 no le permite, ni por pantalla ni por la dirección de la API.
4. No queda ningún defecto de severidad **Crítica** o **Alta** abierto.
5. Las pruebas automáticas de `pruebas/` pasan todas.

Un caso que falla se corrige, se anota en el registro de defectos y **se vuelve a probar**; recién ahí pasa a "Pasó".

## 7. Período de prueba

| Período | Qué se hace |
| --- | --- |
| Del 05/11 al 16/11/2026 | Cada etapa del software se prueba al terminarla |
| 16/11/2026 | Ronda completa: todos los casos, con los datos de ejemplo recreados |
| 16/11/2026 (hecho) | Datos de ejemplo recreados con `herramientas/recrear_datos_de_prueba.php --confirmar`: los anteriores quedaron en `sigec_datos/respaldos/20261116-190559/`, y se crearon 15 roles, 15 usuarios, 3 especies, 1 establecimiento, 28 animales y 8 documentos. Las 18 pruebas automáticas pasaron (una falló primero, D-11, y se corrigió). Quedan para Gonzalo los casos manuales en pantalla |
| 16 y 17/11/2026 (hecho) | Gonzalo pasó las 20 pruebas manuales (CP-04 a CP-92) y encontró los defectos D-12 a D-14, corregidos y vueltos a probar |
| 17/11/2026 (hecho) | Mejoras M-1 a M-14 y datos de ejemplo recreados con los módulos completos; las 20 pruebas automáticas pasaron |
| 17/11/2026 | Entrega de este documento con los resultados |
| 18/11/2026 | Ronda rápida en el hosting y demostración en clase |

## 8. Casos de prueba

**Estados:** Pendiente · Pasó · Falló · No aplica. **Probó:** quién ejecutó el caso y la fecha.

### 8.1 Acceso y permisos (CU-01, CU-02)

| ID | CU | RF / RN | Pantalla | Rol | Pasos | Datos | Resultado esperado | Obtenido | Estado | Probó |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| CP-01 | CU-01 | RF-01, RF-04 | P01 | R11 | Abrir `index.html`, ir a Iniciar sesión, escribir usuario y clave | `genetista` y su clave | Entra directo a P03 Árbol genealógico | Entró directo a P03 Árbol genealógico | Pasó | Gonzalo, 08/11/2026 |
| CP-02 | CU-01 | RF-04 | P01 | Los 15 | Entrar con cada usuario de prueba | Tabla de la sección 5 | Cada rol llega a la pantalla de la columna "Entra a" | Probado con genetista (P03), propietario y gerente (P02, todos los indicadores) y comercial (P11): cada uno llegó a su pantalla | Pasó | Gonzalo, 08/11/2026 |
| CP-03 | CU-01 | RF-02 | P01 | R07 | Escribir 5 veces una clave incorrecta y después la correcta | `reproduccion` | Al 5.º intento la cuenta se bloquea y avisa; con la clave correcta tampoco entra hasta que el administrador la desbloquee | Al 5.º intento se bloqueó con aviso Crítico; con la clave correcta siguió bloqueada | Pasó | Gonzalo, 08/11/2026 |
| CP-04 | CU-01 | RNF-07 | Todas | R11 | Entrar y no tocar nada durante el tiempo de sesión | `genetista` | Al volver, pide iniciar sesión de nuevo | Así fue | Pasó | Gonzalo, 17/11/2026 |
| CP-05 | CU-01 | RN-01, RN-19 | API | R03 | Con sesión de finanzas, escribir a mano la dirección de la API de animales | `finanzas` | Acceso denegado; no recibe datos genéticos | 403 sin datos al buscar animales y al pedir catálogos (`pruebas/probar_http_alta.php`, prueba 3) | Pasó | Claude Code, 10/11/2026 |
| CP-06 | CU-02 | RF-05 | P02 | R14 | Crear un usuario con rol R07 | Usuario nuevo inventado | El usuario queda creado con su rol y puede entrar | Así fue | Pasó | Gonzalo, 17/11/2026 |
| CP-07 | CU-02 | RN-30 | P02 | R14 | Intentar abrir Finanzas y Clonación | `admin` | No ve finanzas ni datos de clonación | Por la API, el R14 recibió 403 en finanzas y en proyectos de clonación (`pruebas/probar_modulos.php`, prueba 27) | Pasó | Claude Code, 14/11/2026 |
| CP-63 | CU-01 | RN-01 | inicio.php | — | Abrir `inicio.php` sin haber iniciado sesión | — | Vuelve a `index.html` | Volvió a `index.html` | Pasó | Gonzalo, 08/11/2026 |
| CP-64 | CU-01 | RF-01 | inicio.php | — | Tocar "Cerrar sesión" | — | Vuelve al login y `inicio.php` ya no abre sin entrar de nuevo | Volvió al login y `inicio.php` ya no abrió sin entrar de nuevo | Pasó | Gonzalo, 08/11/2026 |
| CP-65 | CU-02 | RF-02, RN-37 | P02 | R01 | Con la cuenta del R14 bloqueada, entrar como propietario y desbloquearla | `admin` bloqueado, `propietario` | El R14 queda desbloqueado y la acción queda en la auditoría | Así fue | Pasó | Gonzalo, 17/11/2026 |
| CP-66 | CU-02 | RN-37 | P02, API | R02 | Con el R14 bloqueado, intentar desbloquearlo como gerente, también por la dirección de la API, y esperar más de 15 minutos | `admin` bloqueado, `gerente` | **Rechaza:** solo el R01 lo desbloquea; con el tiempo no se desbloquea solo  | Por la API, el gerente recibió 403 al desbloquear al R14 (`probar_administracion.php`, prueba 13) y la regla solo deja al R01 (prueba 4). El login no tiene ningún desbloqueo por tiempo: la cuenta queda bloqueada hasta que la desbloquee el R01 | Pasó | Claude Code, 13/11/2026 |
| CP-67 | CU-22 | RF-99, RN-38 | Script | Desarrollador | Correr el script de recuperación sin los datos de la autorización | Cuenta `propietario` | **Rechaza:** no cambia nada y avisa qué falta  | No cambió nada y avisó que falta --autorizado_por (`probar_administracion.php`, prueba 7) | Pasó | Claude Code, 13/11/2026 |
| CP-68 | CU-22 | RF-99, RN-38 | Script | Desarrollador | Correr el script con autorización sobre la cuenta de un rol que no es R01 ni R14 | Cuenta `genetista` | **Rechaza:** solo recupera al R01 y al R14  | No cambió nada: "solo para el propietario (R01) y el administrador del sistema (R14)" (`probar_administracion.php`, prueba 8) | Pasó | Claude Code, 13/11/2026 |
| CP-69 | CU-22 | RF-99, RN-38, RN-39 | Script, P01 | Desarrollador, R01 | Con autorización, asignar una clave provisoria al R01 y entrar con ella | Cuenta `propietario` | La auditoría registra quién pidió, quién autorizó y quién hizo; al entrar, el sistema pide una clave nueva antes de mostrar P02  | El script asignó la clave provisoria con `debe_cambiar_clave` y la auditoría guardó via script con quién pidió, autorizó e hizo (`probar_administracion.php`, prueba 9). En pantalla, al entrar pidió la clave nueva antes de mostrar P02 | Pasó | Gonzalo, 17/11/2026 |
| CP-73 | CU-01 | RNF-07 | API | R11 | Pedir algo con 30 minutos justos sin uso y después con 30 minutos y 1 segundo (prueba automática) | Sesión de `genetista` | Con 30 minutos deja pasar; con un segundo más **la sesión vence**, se cierra y responde 401 | Así fue (`pruebas/probar_permisos.php`, pruebas 1 a 3) | Pasó | Claude Code, 10/11/2026 |
| CP-74 | CU-01 | RF-03, RN-39 | API | R11 | Pedir algo con un usuario que tiene `debe_cambiar_clave: true` (prueba automática) | Usuario con clave provisoria | **Rechaza** con 403 y pide cambiar la clave provisoria | Así fue (`pruebas/probar_permisos.php`, prueba 7) | Pasó | Claude Code, 10/11/2026 |
| CP-75 | CU-01 | RN-01 | API | R03, R11, R15 | Pedir el módulo animales con un rol sin letra, con uno que tiene E y con uno de solo lectura, y con una sesión que dice otro rol (prueba automática) | Roles con las letras de la matriz 3.4 | R03 recibe "sin acceso" (403); R11 pasa con E; R15 no puede editar; **manda el rol del archivo**, no el de la sesión | Así fue (`pruebas/probar_permisos.php`, pruebas 9 a 12 y 18) | Pasó | Claude Code, 10/11/2026 |
| CP-76 | CU-01 | RF-08, RN-01 | API | Los 15 | Preguntar quién puede dar de alta un animal, con la matriz real de `roles.json` (prueba automática) | `roles.json` (solo lectura) | **Solo R09 y R11**; R06 y R10 tienen E pero no dan de alta, y R01 tampoco | Solo R09 y R11 (`pruebas/probar_permisos.php`, pruebas 13 a 17 y 19) | Pasó | Claude Code, 10/11/2026 |
| CP-77 | CU-01 | RF-02, RF-06 | API | R11 | Pedir algo con un usuario bloqueado, otro dado de baja y otro con acceso temporal vencido (prueba automática) | Usuarios de prueba | **Rechaza** los tres en el pedido siguiente, sin esperar a que vuelvan a entrar | Así fue (`pruebas/probar_permisos.php`, pruebas 4 a 6) | Pasó | Claude Code, 10/11/2026 |
| CP-107 | CU-01 | RF-01, RF-02, RNF-01, RN-01 | P01, API | Los 15 | Modo demo: con `MODO_DEMO` en false, pedir la lista de roles y una entrada demo por la dirección de la API; con `MODO_DEMO` en true, entrar con el botón de un rol, con uno bloqueado y con uno que ya cambió su clave (prueba automática, `login.php` corrido en una carpeta de prueba) | Usuarios inventados en `pruebas/datos_prueba/` | **Rechaza:** con `MODO_DEMO` en false responde 403 y no cambia nada. Con true, entra por el mismo login (misma verificación con hash, mismos intentos y misma sesión); la cuenta bloqueada da el mismo aviso que el login normal, y la clave de prueba no aparece en el HTML ni en el JS | Así fue (`pruebas/probar_demo.php`, pruebas 1 a 8) | Pasó | Claude Code, 16/11/2026 |
| CP-108 | CU-23 | RF-08, RF-18, RN-15 | P08, P04, API | R11 | En el alta y al editar padre y madre en la ficha, mandar la certeza "adn" elegida a mano, y "desconocido" con un padre elegido (prueba automática) | Datos de prueba | **Rechaza** "adn" a mano; "desconocido" guarda el padre sin cargar; si el vínculo ya estaba verificado por ADN y no cambia, se conserva. Las pantallas solo ofrecen Declarado y Desconocido | Así fue (`probar_alta_animal.php`, prueba 19; `probar_agregados.php`, prueba 7) | Pasó | Claude Code, 17/11/2026 |
| CP-109 | CU-01 | RN-01, Matriz 3.4 | Todas, API | Los 15 | Con cada uno de los 15 usuarios, pedir los 17 registros por la API y comparar con la matriz copiada del DERS; revisar el panel de inicio y la barra lateral (prueba automática) | Usuarios de prueba | Ningún rol lee un registro donde la matriz le da "—"; todo rol con T, E, L o A lo lee; el inicio muestra un centro solo si el servidor deja leer algo de él; la barra lateral no muestra módulos sin permiso | Así fue (`probar_matriz.php`, pruebas 1 a 5) | Pasó | Claude Code, 17/11/2026 |
| CP-110 | CU-01 | RF-01, RF-07, RNF-10 | P01, API | R11 | Entrar con el formulario, entrar con el botón demo y fallar una entrada (prueba automática) | `genetista` en carpeta de prueba | Cada ingreso queda en `auditoria` con la acción `ingreso` y `entrada` formulario o demo; los intentos rechazados no son ingresos | Así fue (`probar_demo.php`, prueba 9) | Pasó | Claude Code, 17/11/2026 |
| CP-111 | — | RNF-21, Estrategia §5 | Todas, script | R15 | Recrear los datos de ejemplo y entrar con el administrador general a cada registro (prueba automática) | `recrear_datos_de_prueba.php --confirmar` en carpeta aparte; `auditor` | Ninguna colección de los módulos queda vacía: proveedores, clientes con consultas, instalaciones, tanques con pajuelas, pesadas, sanidad, traslados, alimentación, servicios con preñez y parto, planes, clonación, ventas, finanzas, legajos con asistencia y tareas; el R15 no ve ningún registro vacío | Así fue (`probar_recrear.php`, prueba 9; `probar_matriz.php`, prueba 6) | Pasó | Claude Code, 17/11/2026 |
| CP-112 | — | RNF-30 | Todas | Todos | Revisar que las páginas no muestren códigos de los documentos y que los avisos del servidor lleguen sin ellos (prueba automática) | Páginas de `public_html/` | Ningún P0x, RF, RN ni CU en títulos, camino de arriba, etiquetas ni avisos; quedan solo en el código y en `docs/` | Así fue (`probar_interfaz.php`, prueba 7; `probar_exportar.php`, prueba 13) | Pasó | Claude Code, 17/11/2026 |
| CP-113 | CU-19 | RF-96, RN-19 | P15, API | R11, R03 | Bajar una hoja en .xlsx y pedir .xlsx con un rol sin permiso (prueba automática) | `genetista`, `finanzas` | Baja una planilla .xlsx válida (los números como número; "=SUMA" como texto, nunca fórmula); el rol sin permiso recibe 403 igual que con .csv | Así fue (`probar_exportar.php`, pruebas 15 y 16) | Pasó | Claude Code, 17/11/2026 |
| CP-114 | CU-01 | RF-53, RF-59, RF-89 | Inicio, alertas | R08, R06 | Tocar el indicador "alertas críticas" del inicio y después cada alerta | `laboratorio`, `veterinario` con los datos de ejemplo | Lleva a la lista de alertas de lo que el rol ve (el tanque 2 bajo el mínimo y la sala de tanques fuera de rango); cada una lleva a donde se resuelve. "Consultas nuevas" lleva a las consultas | Así fue | Pasó | Gonzalo, 18/11/2026 |
| CP-115 | — | RNF-18, RNF-30, RNF-31 | Varias | Varios | Recorrer las mejoras del 17/11: "Tu tarea principal" en el mosaico destacado, ← Atrás y Adelante → en el camino de arriba, Ingresar en el catálogo y Mi consulta, el buscador propio de "Buscar animal", la carga de DEP por característica, "Antes → Después" en el Registro de actividad, el catálogo compacto, el código grande con Copiar, y el árbol y los documentos a 360 px | Usuarios de prueba y el catálogo | Todo se ve y funciona en computadora y a 360 px, sin desplazamiento horizontal y con botones de 44 px | Así fue | Pasó | Gonzalo, 18/11/2026 |
| CP-96 | CU-01 | RF-03, RN-39, RNF-01 | P02, API | Todos | Cambiar la propia clave con la actual equivocada, una nueva corta, dos distintas y repitiendo la actual; y sin sesión (prueba automática) | `genetista` | **Rechaza** los cuatro y dice por qué; sin sesión responde 401; una clave buena se guarda con hash y quita la marca de provisoria | Así fue (`pruebas/probar_administracion.php`, pruebas 1 y 18) | Pasó | Claude Code, 13/11/2026 |
| CP-97 | CU-02 | RF-05, RF-06, RN-37, RNF-02 | P02, API | R14, R01, R02 | Crear usuarios, cambiar rol, dar de baja, restablecer clave y desbloquear con distintos roles (prueba automática) | Usuarios de prueba | El usuario nuevo recibe clave provisoria (con hash, a cambiar) y doble factor según su nivel; usuario repetido, rol inexistente o vencimiento pasado se **rechazan**; al R14 solo lo desbloquea el R01; el R14 no cambia su propio rol | Así fue (`pruebas/probar_administracion.php`, pruebas 2 a 5, 12 y 13) | Pasó | Claude Code, 13/11/2026 |
| CP-98 | CU-02 | RF-07, RNF-01, RN-30 | P02, API | R14, R01, R11 | Abrir el registro de actividad filtrado y cambiar una clave (prueba automática) | `admin`, `propietario`, `genetista` | R14 y R01 ven quién, qué, cuándo, IP, antes y después; el genetista **no** (403); la auditoría guarda "(oculto)" en vez del hash de la clave | Así fue (`pruebas/probar_administracion.php`, pruebas 6 y 14) | Pasó | Claude Code, 13/11/2026 |
| CP-99 | CU-14 | RF-82, RF-84 | P02, API | R01, R02, R11, R03 | Pedir el tablero gerencial y el ranking por DEP con distintos roles | Animales de ejemplo | Propietario y gerente ven stock por especie, raza, categoría y origen, reproducción, clonación, ventas y costos; el genetista ve solo el ranking, ordenado de mayor a menor; finanzas **no** | Así fue (`pruebas/probar_administracion.php`, prueba 15) | Pasó | Claude Code, 13/11/2026 |
| CP-100 | CU-15 | RF-95, RN-34, RNF-05 | P02, API | R15, R14 | Publicar los documentos con el script del analista, leerlos como administrador general y pedirlos como R14 | `auditor`, `admin` | Se publican 7 (el Manual va al final), cada publicación queda en la auditoría por script; el R15 los lee dentro del sistema con el texto escapado; el R14 **no** (403) | Así fue (`pruebas/probar_administracion.php`, pruebas 10, 11 y 16) | Pasó | Claude Code, 13/11/2026 |
| CP-78 | — | RF-08, RN-01 | P08, API | R10, R15, R11 | Entrar como operario y como administrador general e intentar dar de alta por la página y por la dirección de la API; después entrar como genetista | `operario`, `auditor`, `genetista` | Operario y administrador general reciben **sin acceso** (403) y el inicio del operario no muestra el botón; el genetista ve la página y el botón | Así fue, a través de Apache (`pruebas/probar_http_alta.php`, pruebas 2, 4 y 5) | Pasó | Claude Code, 10/11/2026 |

### 8.2 Animales y genética (CU-03, CU-04, CU-05)

| ID | CU | RF / RN | Pantalla | Rol | Pasos | Datos | Resultado esperado | Obtenido | Estado | Probó |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| CP-08 | CU-23 | RF-08, RN-35 | P08 | R11 | Dar de alta un bovino Angus con caravana, RFID y color, y buscarlo | Caravana y RFID nuevas, color `colorado` | Se guarda con su color y aparece al buscarlo por caravana o por RFID | Así fue | Pasó | Gonzalo, 17/11/2026 |
| CP-09 | CU-23 | RF-08, RN-04 | P08 | R11 | Dar de alta un bovino con la caravana de otro animal activo | Caravana de Capitán 512 | **Rechaza:** no lo guarda y avisa que la caravana está registrada | Rechazó y dijo de qué animal es la caravana (`pruebas/probar_alta_animal.php`, prueba 3) | Pasó | Claude Code, 10/11/2026 |
| CP-10 | CU-23 | RF-13, RN-04 | P08 | R11 | Dar de alta un animal con una caravana dada de baja | Caravana de un animal dado de baja | **Rechaza:** no permite reutilizarla | Rechazó: "está dada de baja: no se reutiliza" (`pruebas/probar_alta_animal.php`, prueba 4) | Pasó | Claude Code, 10/11/2026 |
| CP-11 | CU-23 | RN-31 | P08 | R11 | Cargar dos veces el mismo animal | Mismos datos de identificación | **Rechaza** la segunda carga; el animal existe una sola vez | Rechazó la segunda carga y la cantidad no cambió; con 4 altas simultáneas de la misma caravana se guardó una sola (`pruebas/probar_alta_animal.php`, pruebas 5 y 17) | Pasó | Claude Code, 10/11/2026 |
| CP-59 | CU-23 | RF-08, RN-35 | P08 | R11 | Dar de alta un Angus sin color y después con un color que la raza no admite | Animal nuevo; color vacío y color `overo` | **Rechaza** las dos cargas: no lo guarda y muestra los colores permitidos (colorado o negro) | Rechazó las dos y mostró "colorado, negro", también por la API con 422 (`probar_alta_animal.php` prueba 6, `probar_http_alta.php` prueba 7) | Pasó | Claude Code, 10/11/2026 |
| CP-81 | CU-04 | RF-16, RN-19 | P04, API | R11, R04, R13, R03 | Abrir la ficha de Capitán 512 con genetista, comercial, agrónomo y finanzas | `ANI-0512` | Genetista: ficha completa (ADN, DEP, historial, registro); comercial: solo DEP publicadas, sin ADN; agrónomo: sin genealogía ni DEP; finanzas: **sin acceso** (403) | Así fue (`pruebas/probar_ficha.php`, pruebas 1 a 4, 13 y 14) | Pasó | Claude Code, 13/11/2026 |
| CP-82 | CU-04 | RF-24, RN-15 | P04 | R11 | Cargar un ADN de filiación verificada de la madre y otro que excluye al padre | Capitán 512 (copia de prueba) | Verificada: la madre pasa a "adn" y la muestra se suma; excluida: el padre se desvincula, queda desconocido y el sistema avisa | Así fue (`pruebas/probar_ficha.php`, pruebas 5 y 6) | Pasó | Claude Code, 13/11/2026 |
| CP-83 | CU-04 | RF-24 | P04 | R11 | Cargar ADN de una madre que no está, identidad de clon en un animal que no es clon, resultado de otro tipo y fecha futura | Capitán 512 (copia de prueba) | **Rechaza** los cuatro y dice qué falla | Así fue (`pruebas/probar_ficha.php`, prueba 7) | Pasó | Claude Code, 13/11/2026 |
| CP-84 | CU-04 | RF-23 | P04 | R11 | Cargar una evaluación nueva de DEP, una con precisión 1,5 y marcar una DEP como no pública | Capitán 512 (copia de prueba) | La nueva se suma y **no pisa** la anterior; la actual es la más nueva; la precisión fuera de 0 a 1 se rechaza; la DEP no pública deja de verse en el catálogo | Así fue (`pruebas/probar_ficha.php`, pruebas 8 a 10) | Pasó | Claude Code, 13/11/2026 |
| CP-85 | CU-04 | RF-25 | P04 | R11 | Guardar el registro HBA de Capitán y el de un clon en un registro que no acepta clones | Capitán 512 y un clon (copias de prueba) | Queda guardado con asociación, número, estado y si acepta clones; en el clon avisa | Así fue (`pruebas/probar_ficha.php`, prueba 11) | Pasó | Claude Code, 13/11/2026 |
| CP-86 | CU-04 | RF-23 a RF-25, RN-01 | P04, API | R06, R15 | Intentar cargar datos genéticos como veterinario y como administrador general, por la dirección de la API | `veterinario`, `auditor` | **Rechaza** con 403: solo el genetista carga ADN, DEP y registro | Así fue (`pruebas/probar_ficha.php`, prueba 15) | Pasó | Claude Code, 13/11/2026 |
| CP-87 | CU-04 | RF-16, RNF-28 | P04 | R11 | Abrir Capitán 512 en la pantalla: mirar el semáforo del ADN, la tabla de DEP y cargar una DEP nueva | `genetista` | Semáforo verde "Filiación verificada" con ícono y palabra; las 6 DEP con coma decimal y qué significan; la nueva se suma al historial | Así fue | Pasó | Gonzalo, 17/11/2026 |
| CP-12 | CU-03 | RF-18 | P04 | R11 | Asignar padre macho y madre hembra, bovinos y nacidos antes | Animal nuevo, `ANI-0103` y `ANI-0287` | Se guarda el vínculo | Así fue: se guardó el vínculo (probado con padres Gaucho 21 y Estrella 34) | Pasó | Gonzalo, 17/11/2026 |
| CP-13 | CU-03 | RF-18, RN-02 | P04 | R11 | Asignar una vaca como padre de un ternero | Una hembra | **Rechaza** el vínculo y dice qué regla falla | Rechazó: "tiene que ser macho … (RN-02)" (`pruebas/probar_alta_animal.php`, prueba 8) | Pasó | Claude Code, 10/11/2026 |
| CP-14 | CU-03 | RN-03 | P04 | R11 | Asignar a un animal un hijo suyo como padre | Capitán 512 y una cría suya | **Rechaza:** formaría un ciclo en el árbol | Rechazó poner a Capitán 512 (su hijo) como padre de Don Ramón 103: formaría un ciclo, también por la API (422) (`pruebas/probar_agregados.php`, pruebas 5 y 10) | Pasó | Claude Code, 14/11/2026 |
| CP-15 | CU-03 | RF-18 a RF-22 | P03 | R11 | Abrir el árbol de Capitán 512 | `ANI-0512` | Muestra 3 generaciones; el padre con ADN verificado y la madre declarada, cada uno con su estado del semáforo | Así fue | Pasó | Gonzalo, 17/11/2026 |
| CP-88 | CU-03 | RF-18, RF-20, RN-24 | P03, API | R11, R04, R03, R13, R01 | Pedir el árbol de Capitán 512 con 3, 4 y 5 generaciones y con distintos roles (prueba automática) | `ANI-0512` | 3 generaciones con padre "adn" y madre "declarado"; hasta 5 con los ancestros que faltan como **desconocido**, sin inventar animales; comercial recibe solo 3 y sin panel; finanzas y agrónomo, **sin acceso** (403) | Así fue (`pruebas/probar_arbol.php`, pruebas 1 a 3 y 5 a 8) | Pasó | Claude Code, 13/11/2026 |
| CP-89 | CU-03 | RF-19, RN-07 | P03 | R11 | Pedir el árbol de un clon de Don Ramón 103 (prueba automática) | Clon de prueba con donante `ANI-0103` | Se marca como clon y muestra como padres a los del donante (Gaucho 21 y Estrella 34) | Así fue (`pruebas/probar_arbol.php`, prueba 4) | Pasó | Claude Code, 13/11/2026 |
| CP-16 | CU-05 | RF-21 | P05 | R11 | Calcular la consanguinidad de una cruza | Padres sin ancestros comunes | 0 % | 0 % con Capitán 512 × Vaquillona Sin Parentesco (`pruebas/probar_cruzas.php`, prueba 1) | Pasó | Claude Code, 13/11/2026 |
| CP-17 | CU-05 | RF-21 | P05 | R11 | Calcular la consanguinidad de una cruza | Primos hermanos | 6,25 % | 6,25 % con Primo Toro × Prima Vaquillona (`pruebas/probar_cruzas.php`, prueba 2) | Pasó | Claude Code, 13/11/2026 |
| CP-18 | CU-05 | RF-21 | P05 | R11 | Calcular la consanguinidad de una cruza | Medios hermanos | 12,5 % | 12,5 % con Medio Hermano × Media Hermana (`pruebas/probar_cruzas.php`, prueba 3) | Pasó | Claude Code, 13/11/2026 |
| CP-19 | CU-05 | RF-21, RN-05, RN-09 | P05 | R11 | Planificar la cruza de un clon macho con una hija de su donante | Clon, donante e hija de prueba | **Rechaza informar 0 %:** da 25 %, muestra alerta crítica y el plan queda frenado hasta que lo apruebe la gerencia | Dio 25 % (igual que Don Ramón × su hija) y supera el umbral; sin justificación no se guarda (422) y con justificación queda "propuesto" hasta que decide la gerencia (`pruebas/probar_cruzas.php`, pruebas 4, 8 a 11) | Pasó | Claude Code, 13/11/2026 |
| CP-90 | CU-05 | RF-22, RF-26 | P05 | R11 | Calcular la composición de una cruza 50/50 × Angus puro y la cruza de dos portadores del mismo defecto (prueba automática) | Medio Hermano y Media Hermana, portadores de artrogriposis múltiple | 75 % Angus · 25 % la otra raza; la cruza de portadores **avisa** el defecto | Así fue (`pruebas/probar_cruzas.php`, pruebas 5 y 6) | Pasó | Claude Code, 13/11/2026 |
| CP-91 | CU-05 | RF-27, RF-28, RN-01, RN-02 | P05, API | R11, R01, R06, R03, R04 | Cruzar una hembra como macho y un bovino con un ovino; armar un plan como propietario; aprobarlo como genetista; ver los planes como veterinario, finanzas y comercial | Usuarios de prueba | **Rechaza** las cruzas imposibles; solo el genetista arma planes y solo la gerencia los aprueba (403 para los demás); un plan no se decide dos veces | Así fue (`pruebas/probar_cruzas.php`, pruebas 7, 9, 12 y 13) | Pasó | Claude Code, 13/11/2026 |
| CP-92 | CU-05 | RF-27, RF-28, RNF-28 | P05 | R11, R02 | En la pantalla, calcular Clon de Don Ramón × Hija de Don Ramón, guardar el plan con justificación y aprobarlo entrando como gerente | `genetista`, `gerente` | Alerta crítica con ícono y palabra; el plan aparece "propuesto" y el gerente lo aprueba con un botón | Así fue | Pasó | Gonzalo, 17/11/2026 |

### 8.3 Base de datos JSON (RNF-29, RNF-32, RN-31, RN-33)

| ID | CU | RF / RN | Pantalla | Rol | Pasos | Datos | Resultado esperado | Obtenido | Estado | Probó |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| CP-20 | — | RNF-29, RN-33 | P04 | R11 | Guardar un animal con un `padre.id` que no existe | `ANI-9999` | **Rechaza** y dice qué id falla | Rechazó: "El padre ANI-9999 no existe o no está activo (RN-33)" (`pruebas/probar_alta_animal.php`, prueba 11) | Pasó | Claude Code, 10/11/2026 |
| CP-21 | — | RNF-29 | — | — | Cortar el proceso en medio de un guardado (prueba automática) | `animales.json` | **El documento queda como estaba antes**, nunca a medias | Con un temporal cortado (como si el proceso muriera antes de reemplazar el original), el archivo quedó intacto y el guardado siguiente funcionó. El corte forzado de un proceso real llegó cuando la escritura ya terminaba: quedó el archivo nuevo completo, nunca uno a medias (`pruebas/probar_corte.php`, pruebas 1 a 3) | Pasó | Claude Code, 14/11/2026 |
| CP-22 | — | RNF-32 | P04 | R11 | Abrir Capitán 512 en dos pestañas, guardar en una y después en la otra | `ANI-0512` | El segundo guardado **recibe un aviso** de que el animal cambió y no pisa al primero | En la lógica: el primero guardó (versión 2) y el segundo recibió el aviso; por la API, una versión vieja recibe 409 sin cambios (`pruebas/probar_ficha.php`, pruebas 12 y 16) | Pasó | Claude Code, 13/11/2026 |
| CP-23 | — | RN-31 | — | — | Dar de baja un animal y crear uno nuevo (prueba automática) | Colección `animales` | El nuevo recibe el id siguiente; el id dado de baja nunca se reutiliza | Después de dar de baja `ANI-0002`, el alta nueva recibió `ANI-0003` (`pruebas/probar_coleccion.php`, prueba 5) | Pasó | Claude Code, 10/11/2026 |
| CP-24 | — | RN-21 | P04 | R11 | Dar de baja un animal | Un animal de prueba | Queda con `activo: false`, fecha, motivo y usuario; no se borra del archivo | La melliza quedó con activo false, estado muerto y baja con fecha, motivo y usuario; sigue en el archivo (`pruebas/probar_modulos.php`, prueba 15) | Pasó | Claude Code, 14/11/2026 |
| CP-70 | — | RNF-32, RN-31 | — | — | Tres programas dan 25 altas cada uno al mismo tiempo (prueba automática) | Colección `animales` de prueba | Quedan 75 animales con 75 ids distintos y consecutivos; ninguno se repite ni se pierde | 75 altas con ids del `ANI-0001` al `ANI-0075`, sin repetidos (`pruebas/probar_coleccion.php`, prueba 6) | Pasó | Claude Code, 10/11/2026 |
| CP-71 | — | RNF-04 | — | — | Pedir una colección con un nombre inventado (prueba automática) | `../usuarios` | **Rechaza:** no arma la ruta ni abre ningún archivo | Rechazó `../usuarios` con "La colección no existe" (`pruebas/probar_coleccion.php`, prueba 4) | Pasó | Claude Code, 10/11/2026 |
| CP-72 | — | RNF-32 | — | — | En la capa de datos, dos usuarios abren la versión 1 de un documento y guardan uno después del otro (prueba automática) | Colección `animales` de prueba | El primero guarda y sube a versión 2; **el segundo se rechaza** con aviso y no pisa. El CP-22 prueba lo mismo desde la pantalla | El primero quedó en versión 2 y el segundo se rechazó (`pruebas/probar_coleccion.php`, prueba 3) | Pasó | Claude Code, 10/11/2026 |
| CP-79 | — | RN-02, RN-03, RN-04, RN-33, RN-35 | — | — | Cargar los animales de ejemplo de la sección 5 y revisar sus vínculos (prueba automática) | `herramientas/crear_animales_ejemplo.php` | Capitán 512 queda con padre ANI-0103 (ADN), madre ANI-0287 (declarada) y 4 abuelos; todos los vínculos, identificaciones y colores cumplen las reglas; correr el script otra vez **no pisa** nada | Así fue (`pruebas/probar_datos_ejemplo.php`, pruebas 1 a 9) | Pasó | Claude Code, 10/11/2026 |
| CP-80 | — | RF-07, RNF-10, RN-21 | — | — | Dar de alta, cambiar y dar de baja un documento, registrar una consulta e intentar modificar la auditoría (prueba automática) | Colección `animales` de prueba | Cada acción queda con quién, cuándo, IP, colección, documento y acción; el cambio guarda solo lo que cambió (antes y después); la baja figura como "baja"; lo rechazado no se registra; **la auditoría no se puede modificar** | Así fue (`pruebas/probar_auditoria.php`, pruebas 1 a 7) | Pasó | Claude Code, 13/11/2026 |

### 8.4 Clonación y equipamiento (CU-06, CU-07, CU-08)

| ID | CU | RF / RN | Pantalla | Rol | Pasos | Datos | Resultado esperado | Obtenido | Estado | Probó |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| CP-25 | CU-06 | RF-37 | P06 | R12 | Registrar las etapas de un proyecto en orden | Proyecto de prueba | Cada etapa queda con fecha y responsable y se ve en la barra de avance | Así fue | Pasó | Gonzalo, 17/11/2026 |
| CP-26 | CU-06 | RF-37, RN-23 | P06 | R12 | Registrar una transferencia nuclear sin biopsia aprobada | Proyecto sin biopsia | **Rechaza:** no la guarda | Rechazó la línea celular antes de la biopsia: "la etapa que sigue es biopsia (RN-23)" (`pruebas/probar_modulos.php`, prueba 16) | Pasó | Claude Code, 14/11/2026 |
| CP-27 | CU-06 | RF-44, RN-08 | P06 | R06 | Registrar el nacimiento de un clon hembra de un donante macho | Proyecto con donante macho | **Rechaza:** no guarda el nacimiento | Rechazó el clon hembra de Don Ramón 103 (macho) por RN-08 (`pruebas/probar_modulos.php`, prueba 18) | Pasó | Claude Code, 14/11/2026 |
| CP-28 | CU-06 | RF-44, RN-12 | P06 | R06 | Registrar el nacimiento de un clon correcto | Proyecto completo | Crea la ficha con origen "clon", donante, receptora y lote, en "pendiente de verificación", sin la receptora en la genealogía | Creó el clon con origen clon, donante ANI-0103, pendiente de verificación y sin padres; la receptora y el lote quedan en la etapa del proyecto (`pruebas/probar_modulos.php`, prueba 18) | Pasó | Claude Code, 14/11/2026 |
| CP-29 | CU-07 | RF-53 | P07 | R08 | Cargar un control de nivel bajo en un tanque | Tanque de prueba | El tanque pasa a Crítico (color, ícono y palabra) y Compras recibe el aviso | Así fue | Pasó | Gonzalo, 17/11/2026 |
| CP-30 | CU-08 | RF-89 | P07 | R08 | Cargar una temperatura fuera del rango de la instalación | Sala de tanques | Alerta crítica con ícono y la palabra "Crítico" | Así fue | Pasó | Gonzalo, 17/11/2026 |
| CP-31 | CU-08 | RF-89 | P07 | R08 | Cargar una temperatura sin instalación o sin fecha | Lectura incompleta | **Rechaza:** no la guarda | No guardó la lectura sin instalación ni la lectura sin fecha (`pruebas/probar_modulos.php`, prueba 9) | Pasó | Claude Code, 14/11/2026 |

### 8.5 Producción animal y alimentación (CU-09, CU-10, CU-11, CU-20)

| ID | CU | RF / RN | Pantalla | Rol | Pasos | Datos | Resultado esperado | Obtenido | Estado | Probó |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| CP-32 | CU-09 | RF-31 | P08 | R06 | Registrar un servicio y su diagnóstico de preñez positivo | Vaca de prueba | Fecha probable de parto = fecha del servicio + 283 días | Fecha probable = fecha del servicio + 283 días (`pruebas/probar_modulos.php`, prueba 12) | Pasó | Claude Code, 14/11/2026 |
| CP-33 | CU-10 | RF-56 a RF-63 | P08 | R10 | Cargar una pesada | Capitán 512 | La pesada queda en la ficha con fecha, kg y usuario | La pesada quedó en la ficha con fecha, kg y usuario (`pruebas/probar_modulos.php`, prueba 1) | Pasó | Claude Code, 14/11/2026 |
| CP-34 | CU-11 | RN-32 | P08 | R09 | Mover un animal de potrero dos veces y ver su historial | Animal de prueba | El historial muestra los dos movimientos, cada uno con el id del animal | Dos traslados, cada uno con el id del animal, y el animal quedó en el último potrero (`pruebas/probar_modulos.php`, prueba 3) | Pasó | Claude Code, 14/11/2026 |
| CP-35 | CU-11 | RF-58, RN-17 | P08 | R09 | Trasladar un equino con el AIE vencido | Equino de prueba | **Rechaza:** bloquea el traslado y avisa que falta el AIE | Bloqueó el traslado del equino sin AIE vigente y avisó; con el AIE vigente, pasó (`pruebas/probar_modulos.php`, prueba 4) | Pasó | Claude Code, 14/11/2026 |
| CP-36 | CU-20 | RF-67, RNF-13 | P08 | R10 | En el celular, cortar la conexión, cargar una pesada y volver a conectar | Animal de prueba | Se guarda con id `TMP-` y, al volver la señal, recibe el id definitivo sin duplicarse | No se construye en esta versión (ver sección 2, Alcance) | No aplica | Claude Code, 14/11/2026 |
| CP-60 | CU-11 | RF-97, RN-32, RN-36 | P08 | R10 | Cargar tres raciones a Capitán 512 en tres días distintos | `ANI-0512`, potrero `POT-05` | Quedan 3 registros en `alimentacion`, cada uno con su propio id `ALI-` y el mismo `animal_id`; ninguno pisa al anterior | Quedaron ALI-0001, ALI-0002 y ALI-0003 con el mismo animal (`pruebas/probar_modulos.php`, prueba 5) | Pasó | Claude Code, 14/11/2026 |
| CP-61 | CU-11 | RF-98, RN-32 | P08 | R09 | Mover a Capitán 512 de potrero y abrir su historial | `ANI-0512` con las raciones del CP-60 | Muestra juntos el traslado y las 3 raciones, ordenados por fecha, sin registros de otro animal | El historial mostró los 2 traslados y las 3 raciones ordenados por fecha (`pruebas/probar_modulos.php`, prueba 7) | Pasó | Claude Code, 14/11/2026 |
| CP-62 | CU-11 | RF-97, RN-33 | P08 | R10 | Cargar una ración para un animal que no existe y otra con 0 kg | `ANI-9999`; cantidad 0 | **Rechaza** las dos: no las guarda y dice qué dato falla | Rechazó la ración de ANI-9999 y la de 0 kg y no guardó ninguna (`pruebas/probar_modulos.php`, prueba 6) | Pasó | Claude Code, 14/11/2026 |

### 8.6 RRHH y administración (CU-12, CU-13, CU-16)

| ID | CU | RF / RN | Pantalla | Rol | Pasos | Datos | Resultado esperado | Obtenido | Estado | Probó |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| CP-37 | CU-12 | RF-90 | P10 | R02 | Dar de alta un legajo | Empleado inventado | Queda con rol, área y fecha de ingreso, vinculado a su usuario | El legajo quedó con rol, área, fecha de ingreso y usuario vinculado (`pruebas/probar_modulos.php`, prueba 24) | Pasó | Claude Code, 14/11/2026 |
| CP-38 | CU-12 | RF-90, RN-33 | P10 | R02 | Dar de alta un empleado con un rol que no existe | `R99` | **Rechaza:** no lo guarda | No guardó el empleado con el rol R99 (`pruebas/probar_modulos.php`, prueba 24) | Pasó | Claude Code, 14/11/2026 |
| CP-39 | CU-12 | Matriz 3.4 | P10 | R10 | Abrir el legajo de otro empleado | `operario` | Solo ve su propio legajo | El operario ve solo su legajo; el gerente ve los dos (`pruebas/probar_modulos.php`, prueba 25) | Pasó | Claude Code, 14/11/2026 |
| CP-40 | CU-16 | RF-78 a RF-80, RN-19 | P09 | R03 | Cargar un ingreso y recorrer la pantalla | `finanzas` | Se guarda; la pantalla no muestra genealogía, DEP, ADN ni clonación | Se guardó el egreso; finanzas no ve clonación (403) y la pantalla P09 no menciona genealogía (`pruebas/probar_modulos.php`, pruebas 20 y 28) | Pasó | Claude Code, 14/11/2026 |

### 8.7 Lado cliente y ventas (CU-17, CU-18)

| ID | CU | RF / RN | Pantalla | Rol | Pasos | Datos | Resultado esperado | Obtenido | Estado | Probó |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| CP-41 | CU-17 | RF-73 | P12 | Cliente | Sin iniciar sesión, abrir el catálogo y filtrar Toros + Colorado | Animales en venta | Solo aparecen toros colorados en venta, con foto áurea, DEP públicos y estado de ADN | Así fue | Pasó | Gonzalo, 17/11/2026 |
| CP-42 | CU-17 | RF-73 | P12, P13 | Cliente | Pedir por la dirección la ficha de un animal que no está en venta | Id de un animal no en venta | **Rechaza:** no muestra el animal ni datos internos | Don Ramón 103 (`ANI-0103`, no en venta) respondió 404 sin datos (`pruebas/probar_catalogo.php`, pruebas 4 y 11) | Pasó | Claude Code, 13/11/2026 |
| CP-43 | CU-17 | RF-73 | P13, P14 | Cliente | Abrir la ficha de un toro y tocar Consultar | Capitán 512 | La consulta llega a Ventas (P11) y el cliente ve su estado en P14 | Así fue | Pasó | Gonzalo, 17/11/2026 |
| CP-44 | CU-18 | RF-75 | P11 | R04 | Vender un animal | Toro en venta y cliente de prueba | Cambia el titular y el animal queda de baja por venta, en una sola operación | La venta de Carbón 702 guardó cliente, dio de baja al animal por venta y sumó el ingreso, en una sola operación (`pruebas/probar_modulos.php`, prueba 22) | Pasó | Claude Code, 14/11/2026 |
| CP-45 | CU-18 | RF-75, RN-18 | P11 | R04 | Vender con destino a faena un animal en período de retiro | Animal en retiro | **Rechaza:** no lo permite | Rechazó vender a faena a Brasero 701, en retiro (RN-18) (`pruebas/probar_modulos.php`, prueba 21) | Pasó | Claude Code, 14/11/2026 |
| CP-93 | CU-17 | RF-73, RNF-06 | P12, P13, API | Cliente | Sin sesión, pedir el catálogo filtrado y la ficha de Capitán 512, y revisar todo lo que devuelve la API (prueba automática) | `ANI-0512` y los animales en venta | Solo animales activos en venta; DEP solo las publicadas; pedigrí de 3 generaciones con nombres y certeza; **ningún dato interno** (identificación, ubicación, ADN de laboratorio, registro, ids) | Así fue (`pruebas/probar_catalogo.php`, pruebas 1 a 5 y 11) | Pasó | Claude Code, 13/11/2026 |
| CP-94 | CU-17 | RF-73, RN-31, RNF-01 | P13, P14 | Cliente | Consultar dos veces con el mismo CUIT, entrar a Mi consulta con el código y con datos equivocados (prueba automática) | CUIT de prueba | Se da de alta un cliente y la segunda consulta se suma al mismo (el CUIT no se repite); el código se guarda con hash; con CUIT y código se ven las consultas, con otro código o CUIT **no** | Así fue (`pruebas/probar_catalogo.php`, pruebas 6 a 10 y 12) | Pasó | Claude Code, 13/11/2026 |
| CP-95 | CU-17 | RF-72, RN-01 | P11, API | R04, R03, R10 | Abrir las consultas del catálogo como comercial, finanzas y operario, y cambiar un estado como finanzas | Usuarios de prueba | Comercial las ve y las responde; finanzas las ve pero **no** las cambia (403); el operario no las ve (403) | Así fue (`pruebas/probar_catalogo.php`, prueba 13) | Pasó | Claude Code, 13/11/2026 |

### 8.8 Exportación (CU-19)

| ID | CU | RF / RN | Pantalla | Rol | Pasos | Datos | Resultado esperado | Obtenido | Estado | Probó |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| CP-46 | CU-19 | RF-86 | P15 | R11 | Exportar la genealogía y abrirla en Excel | `genetista` | Trae solo las columnas del rol y se ven bien las tildes y las eñes | Así fue: se abre bien en Excel en español; en Excel en inglés hay que importarlo con punto y coma como separador | Pasó | Gonzalo, 17/11/2026 |
| CP-47 | CU-19 | RF-86, RN-19 | P15 | R03 | Pedir el CSV de genealogía escribiendo la dirección a mano | `finanzas` | **Rechaza:** acceso denegado | Finanzas recibió 403 al pedir animales y la hoja DEP por la dirección, sin datos (`pruebas/probar_exportar.php`, prueba 9) | Pasó | Claude Code, 14/11/2026 |
| CP-48 | CU-19 | RF-96 | P15 | R11 | Exportar `animales` | Datos de ejemplo | Un archivo por hoja (Animales, Identificaciones, ADN, DEP, Pesadas, Sanidad) con el id del animal en cada fila, UTF-8, punto y coma, fechas dd/mm/aaaa y coma decimal | Hojas Animales, Identificaciones, ADN, DEP, Pesadas y Sanidad con el id del animal en cada fila; la de DEP coincide con el ejemplo del Diccionario §9.1 (`pruebas/probar_exportar.php`, pruebas 4, 5 y 8) | Pasó | Claude Code, 14/11/2026 |
| CP-49 | CU-19 | RF-96, RN-19 | P15 | R03 | Exportar `animales` con el usuario de finanzas | `finanzas` | **Rechaza** las hojas de genética: no las entrega | Finanzas no recibe ninguna hoja de animales (403); el comercial recibe 4 sin ADN ni DEP (`pruebas/probar_exportar.php`, pruebas 9 y 10) | Pasó | Claude Code, 14/11/2026 |
| CP-50 | CU-19 | RNF-27 | P15 | R11 | Exportar un animal cuyo nombre empieza con `=` | Nombre `=1+1` | La celda se exporta neutralizada y Excel no la calcula | El nombre "=1+1" se exportó como texto: '=1+1 (`pruebas/probar_exportar.php`, pruebas 1 y 7) | Pasó | Claude Code, 14/11/2026 |
| CP-101 | CU-19 | RF-86, RF-96, RNF-26 | Listados, API | R06, R03, R10 | Tocar "Descargar CSV" en listados de registros con distintos roles (prueba automática) | Sanidad y finanzas | El veterinario baja sanidad y finanzas baja sus movimientos, en .csv UTF-8 con punto y coma; el operario **no** baja finanzas (403); cada descarga queda en la auditoría como exportación | Así fue (`pruebas/probar_exportar.php`, pruebas 11 y 12) | Pasó | Claude Code, 14/11/2026 |

### 8.9 Administrador general, solo lectura (CU-15)

| ID | CU | RF / RN | Pantalla | Rol | Pasos | Datos | Resultado esperado | Obtenido | Estado | Probó |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| CP-51 | CU-15 | RF-95 | P02 | R15 | Entrar como administrador general, recorrer los módulos y abrir los 8 documentos | `auditor` | Ve todos los módulos en lectura y abre los documentos sin salir del sistema | Así fue | Pasó | Gonzalo, 17/11/2026 |
| CP-52 | CU-15 | RF-95, RN-34 | P04, API | R15 | Intentar modificar un animal y un documento, también por la dirección de la API | `auditor` | **Rechaza:** no permite modificar nada  | Por la API, el administrador general recibió 403 al modificar un animal (ficha y alta) y 405 al modificar un documento; la ficha no le muestra formularios (`probar_administracion.php`, pruebas 16 y 17) | Pasó | Claude Code, 13/11/2026 |

### 8.10 Interfaz y seguridad (RNF-05, RNF-09, RNF-28, RNF-30, RNF-31)

| ID | CU | RF / RN | Pantalla | Rol | Pasos | Datos | Resultado esperado | Obtenido | Estado | Probó |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| CP-53 | — | RNF-30 | Inicio | — | Abrir la dirección del sitio sin nada más | `http://localhost:8000` | Arranca desde `index.html` | La dirección del sitio muestra el inicio de sesión (`pruebas/probar_revision.php`, prueba 8) | Pasó | Claude Code, 14/11/2026 |
| CP-54 | — | RNF-18, RNF-30 | Todas | Varios | Recorrer las pantallas a 360 px de ancho | Modo celular | Sin desplazamiento horizontal; botones de al menos 44 px | Así fue | Pasó | Gonzalo, 17/11/2026 |
| CP-55 | — | RNF-28 | Todas | Varios | Mirar cada estado del semáforo | Pantallas con estados | Cada estado tiene color pastel, ícono y palabra; se entiende sin ver el color | Así fue | Pasó | Gonzalo, 17/11/2026 |
| CP-56 | — | RNF-31 | P03, P12 | R11 | Medir el reparto de P03 y las fotos de P12 con las herramientas del navegador | — | Contenido y panel en 61,8 % y 38,2 %; títulos de 34 px; fotos en 1,618 : 1 | Así fue | Pasó | Gonzalo, 17/11/2026 |
| CP-57 | — | RNF-09 | — | — | Intentar abrir un archivo `.json` de la base desde el navegador | `/sigec_datos/colecciones/animales.json` | **Rechaza:** el archivo no es accesible | Forbidden (403): Apache no deja abrir el archivo | Pasó | Gonzalo, 07/11/2026 |
| CP-58 | — | RNF-05 | P04 | R11 | Cargar un animal con el nombre `<script>alert(1)</script>` | Nombre de prueba | Se muestra como texto; no se ejecuta nada | Así fue | Pasó | Gonzalo, 17/11/2026 |
| CP-102 | — | RN-01, RN-19, RN-30, Matriz 3.4 | Todas, API | Los 15 | Entrar con cada usuario, abrir las 40 páginas y 35 APIs de lectura, y pedir por la dirección de la API cada registro y cada escritura con datos vacíos (prueba automática) | Usuarios de prueba | Ninguna respuesta muestra un error de PHP ni da 500; cada registro deja leer y cargar solo a quien corresponde; cada escritura la hace **solo** el rol que nombra su RF y el resto recibe 403; nada real cambia; los .json, herramientas, pruebas y documentos dan 403 desde el navegador | Así fue con los 14 usuarios que pueden entrar; `reproduccion` está bloqueado desde el CP-03 y no entra (`pruebas/probar_revision.php`, pruebas 1 a 9) | Pasó | Claude Code, 14/11/2026 |
| CP-103 | — | RNF-05, RNF-18, RNF-28, RNF-31 | Todas | — | Revisar el código de las pantallas (prueba automática) | CSS, PHP y JavaScript | Semáforo con los colores del Prototipo, ícono y palabra; botones de 44 px; número de oro; todo lo que se muestra, escapado | Así fue (`pruebas/probar_interfaz.php`, pruebas 1 a 6) | Pasó | Claude Code, 14/11/2026 |
| CP-104 | CU-23 | RF-10 | P08, API | R11 | Dar de alta otro "capitán 512" nacido el mismo día que Capitán 512, y después confirmarlo | Animal de prueba | Avisa el **posible duplicado** con el animal parecido y no guarda; si se confirma que es otro animal, lo guarda; con otro nombre no pregunta | Así fue, también por la API (409) (`pruebas/probar_agregados.php`, pruebas 1, 2 y 11) | Pasó | Claude Code, 14/11/2026 |
| CP-105 | CU-11 | RF-64, RN-31, RNF-32 | P08, API | R13, R10 | Crear un potrero, cambiar uno existente y probarlo con el operario | `EST-01` (copia de prueba) | El nuevo recibe POT-06; el cambio queda guardado; superficie 0, potrero de otro campo o versión vieja se **rechazan**; el operario no puede (403) | Así fue (`pruebas/probar_agregados.php`, pruebas 3, 4 y 9) | Pasó | Claude Code, 14/11/2026 |
| CP-106 | — | RN-31, RNF-21, Estrategia §5 y §7 | Script | Desarrollador | Correr `herramientas/recrear_datos_de_prueba.php` sin y con `--confirmar`, en una carpeta de prueba aparte (prueba automática) | Copia de `sigec_datos/colecciones/` | Sin `--confirmar` no hace nada; con `--confirmar` **no borra**: mueve los datos anteriores a `respaldos/` y recrea 15 roles con su matriz, 15 usuarios sin bloquear con la clave de prueba, 3 especies, el establecimiento, los 28 animales de la sección 5 (`ANI-0512` y sus ancestros, `ANI-0513` a `ANI-0533`), los documentos y la auditoría con sus publicaciones | Así fue; los datos reales no se tocaron (`pruebas/probar_recrear.php`, pruebas 1 a 9) | Pasó | Claude Code, 15/11/2026 |

## 9. Registro de defectos

**Severidad:** Crítica (bloquea el uso o pierde datos) · Alta (falla una regla del negocio) · Media (funciona con un rodeo) · Baja (visual).

| ID | Caso | Qué pasó | Severidad | Encontró | Corrección | Volvió a probarse | Estado |
| --- | --- | --- | --- | --- | --- | --- | --- |
| D-01 | CP-78 | Con Apache apagado, `pruebas/probar_http_alta.php` avisaba que no respondía pero terminaba con código 0, como si las pruebas hubieran pasado | Media | Claude Code, 10/11/2026 | Ahora termina con código 1; se encendió Apache | Sí, 10/11/2026: las 9 pruebas pasaron | Cerrado |
| D-02 | CP-83 | Al cargar el ADN de una madre que no estaba, el aviso decía "No hay madre cargado" (mal la concordancia) | Baja | Claude Code, 13/11/2026 | El mensaje se arma distinto para padre y madre | Sí, 13/11/2026: la prueba 7 pasó | Cerrado |
| D-03 | CP-97 | Cambiar un usuario daba un aviso de PHP: los usuarios y roles se cargaron antes de los campos comunes y no tienen `creado` | Media | Claude Code, 13/11/2026 | `guardar_cambio()` tolera que falte; `crear_usuarios.php` ahora crea `creado` y `modificado` (el `usuarios.json` actual se completa al recrearlo) | Sí, 13/11/2026: sin avisos | Cerrado |
| D-04 | CP-99 | La prueba 15 esperaba al menos 33 animales, pero la suma de los de ejemplo es 28 (7 + 17 + 4): el error era de la prueba, no del tablero | Baja | Claude Code, 13/11/2026 | Se corrigió el número en la prueba | Sí, 13/11/2026: pasó | Cerrado |
| D-05 | CP-07 | `centro.php` respondía 200 con un aviso "Sin acceso" a un rol que no ve ningún registro del módulo (por ejemplo, comercial en P07); lo correcto es 403 como en el resto | Baja | Claude Code, 14/11/2026 | Responde 403 y no carga el JavaScript del módulo | Sí, 14/11/2026: comercial en P07 da 403 | Cerrado |
| D-06 | CP-49 | La página P15 (`exportar.php`) daba un error fatal de PHP al mostrar las hojas de animales: no cargaba `exportar_reglas.php`. Respondía 200, por eso no lo vio la prueba de códigos | Alta | Claude Code, 14/11/2026 | Se carga el archivo de reglas que faltaba; la revisión final busca errores de PHP en el texto de todas las páginas | Sí, 14/11/2026: la prueba 13 pasó | Cerrado |
| D-07 | CP-101 | La prueba 12 esperaba 6 exportaciones en la auditoría, pero se hacen 5 descargas: el error era de la prueba | Baja | Claude Code, 14/11/2026 | Se corrigió el número en la prueba | Sí, 14/11/2026: pasó | Cerrado |
| D-08 | CP-103 | La prueba 3 buscaba el alto de `.boton-chico` solo en la primera regla que la nombra, que no lo fija; el alto de 44 px está en la segunda: el error era de la prueba | Baja | Claude Code, 14/11/2026 | La prueba mira todas las reglas de cada clase | Sí, 14/11/2026: pasó | Cerrado |
| D-09 | CP-103 | `centro.php` imprimía " (ver)" sin pasar por e(). Era un texto fijo, sin riesgo, pero rompía la regla de escapar todo (RNF-05) | Baja | Claude Code, 14/11/2026 | Se imprime con e() | Sí, 14/11/2026: la prueba 5 pasó | Cerrado |
| D-10 | CP-09 | Al sumar el aviso de duplicados (RF-10), tres pruebas de `probar_alta_animal.php` fallaron: cargaban varias altas con el mismo nombre y la misma fecha, y ahora el sistema (con razón) pide confirmar. El error era de la prueba | Baja | Claude Code, 15/11/2026 | Las altas que tienen que guardarse llevan nombres distintos | Sí, 15/11/2026: las 18 pruebas pasan juntas | Cerrado |
| D-11 | CP-98 | Con los datos recién recreados, la prueba 14 de `probar_administracion.php` no encontraba ninguna "consulta" en la auditoría: dependía de las que dejaban otras pruebas antes. El error era de la prueba | Baja | Claude Code, 16/11/2026 | La prueba deja su propia consulta (el genetista abre la ficha de Capitán) antes de filtrar | Sí, 16/11/2026: las 18 pruebas pasan | Cerrado |
| D-12 | CP-108 | El alta (P08) dejaba elegir "Verificado por ADN" para padre y madre sin muestra de ADN: la ficha quedaba contradictoria. Por RN-15 esa certeza la pone solo el sistema al registrar un ADN compatible. Pasaba igual al editar padre y madre en la ficha | Alta | Gonzalo, 17/11/2026 | El alta y la ficha ofrecen solo "Declarado" o "Desconocido"; el servidor rechaza "adn" elegido a mano y solo conserva el ADN que el vínculo ya tenía si no se cambia el progenitor | Sí, 17/11/2026: `probar_alta_animal.php` prueba 19 y `probar_agregados.php` prueba 7 pasaron | Cerrado |
| D-13 | CP-109 | El R08 veía el mosaico "Finanzas y compras" y abría Proveedores (ver), aunque la matriz 3.4 le da "—" en Comercial. El registro de proveedores dejaba leer también a quien tuviera T o E en Banco genético. Además, el R15 veía en Personal solo su propio legajo, cuando lee todo | Alta | Gonzalo, 17/11/2026 | Proveedores lo lee solo la columna Comercial; el R15 ve todos los legajos. Se sumó `pruebas/probar_matriz.php`, que copia la matriz del DERS y la compara con el servidor, el inicio y la barra lateral para los 15 roles | Sí, 17/11/2026: `probar_matriz.php` pruebas 2 a 5 pasaron | Cerrado |
| D-14 | CP-110 | El inicio de sesión no quedaba en la auditoría (postcondición del CU-01) | Media | Gonzalo, 17/11/2026 | `login.php` deja en `auditoria` la acción `ingreso` con `entrada`: formulario o demo (Diccionario 3.4). Los intentos que no entran no son ingresos | Sí, 17/11/2026: `probar_demo.php` prueba 9 pasó | Cerrado |

## 10. Resumen del período de prueba

Se completa al final del período.

| Total de casos | Pasó | Falló | No aplica | Defectos encontrados | Defectos corregidos |
| --- | --- | --- | --- | --- | --- |
| 115 | 114 | 0 | 1 | 14 | 14 |

## 11. Aprobación

| Rol | Nombre | Fecha |
| --- | --- | --- |
| Probó | Gonzalo Navarro | |
| Revisó | | |
| Aprobó | | |
