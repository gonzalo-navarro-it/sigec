# Manual de Usuario — SIGEC

Documento 7 de 8 · Versión 1.1 · 17/11/2026 · Gonzalo Navarro

> SIGEC (Sistema Integral de Gestión Genética de Cabaña) es el software de una cabaña Angus colorado de cruzamiento genético y clonación. Este manual explica cómo entrar, qué ve cada uno de los 15 roles y cómo hace sus tareas principales, y cómo usa el catálogo un cliente. Todos los datos son de ejemplo.

## 1. Cómo entrar

1. Abrir en el navegador la dirección de SIGEC. En la computadora con XAMPP es `http://localhost/genetica_soft/public_html/`; cómo instalarlo está en `docs/Guia-de-instalacion.md`.
2. En **Iniciar sesión**, escribir el **Usuario** y la **Contraseña**, y tocar **Ingresar**.
3. Cada rol entra a su **Panel de inicio** (RF-04): el saludo con su rol, 2 o 3 indicadores (animales activos, consultas nuevas, alertas críticas) y los mosaicos con **solo** lo que su rol puede hacer. La tarea principal del rol tiene borde bordó y la etiqueta **Tu tarea principal**.

**Usuarios de prueba.** Hay uno por rol, y todos usan la clave `CabanaDemo26`.

| Usuario | Rol | Pantalla de inicio |
| --- | --- | --- |
| `propietario` | R01 Propietario / Director | P02 · Panel de inicio |
| `gerente` | R02 Gerente general | P02 · Panel de inicio |
| `finanzas` | R03 Administrativo de finanzas | P09 · Finanzas y compras |
| `comercial` | R04 Administrativo comercial | P11 · Ventas y remates |
| `compras` | R05 Encargado de compras y stock | P09 · Finanzas y compras |
| `veterinario` | R06 Médico veterinario | P08 · Rodeo y reproducción |
| `reproduccion` | R07 Técnico en reproducción | P08 · Rodeo y reproducción |
| `laboratorio` | R08 Técnico de laboratorio | P06 · Proyectos de clonación |
| `capataz` | R09 Encargado de campo | P08 · Rodeo y reproducción |
| `operario` | R10 Operario de campo | P08 · Rodeo y reproducción |
| `genetista` | R11 Genetista | P03 · Árbol genealógico |
| `biotecnologo` | R12 Biotecnólogo responsable de clonación | P06 · Proyectos de clonación |
| `agronomo` | R13 Ingeniero agrónomo | P08 · Rodeo y reproducción |
| `admin` | R14 Administrador del sistema | P02 · Panel de inicio |
| `auditor` | R15 Administrador general (auditor, solo lectura) | P02 · Panel de inicio |

**Cosas para saber al entrar:**

- **Modo demo (solo para la presentación):** si está prendido, abajo del formulario aparece **Entrar como…** con un botón por rol y el aviso "ℹ Modo demostración". Cada botón entra con el usuario de prueba de ese rol por el mismo login, con los mismos permisos; si esa cuenta está bloqueada, muestra el mismo aviso. En el sistema instalado de verdad está apagado.
- **5 claves mal escritas bloquean la cuenta** (RF-02). Aparece "⚠ Crítico: Cuenta bloqueada". La desbloquea el administrador del sistema; al administrador lo desbloquea el propietario (RN-37).
- **Clave provisoria:** cuando el administrador crea un usuario o le da una clave nueva, esa clave es provisoria. Al entrar, el sistema lleva directo a **Cambiar mi clave** y no deja ver nada más hasta elegir una propia, de al menos 8 caracteres (RN-39).
- **30 minutos sin usar el sistema cierran la sesión** (RNF-07). Al volver aparece "⏱ Atención: Tu sesión venció por 30 minutos sin uso" y hay que entrar de nuevo.
- **Para salir**, tocar el nombre de usuario arriba a la derecha y elegir **Cerrar sesión**.
- **Cambiar la propia clave:** cualquiera puede hacerlo desde **Cambiar mi clave**, en el menú de usuario (arriba a la derecha). Hay que escribir la clave actual y dos veces la nueva.

## 2. Lo que tienen todas las pantallas

- **La barra bordó de arriba:** el logo **SIGEC**, que vuelve al inicio; el buscador **Caravana, RFID o nombre**, para los roles que ven animales; y el menú de usuario (nombre y rol) con **Cambiar mi clave** y **Cerrar sesión**.
- **La barra lateral** (a la izquierda): **Inicio** y los módulos que el rol tiene permitidos: Genética, Producción animal, Equipamiento, Comercial, Administración y RRHH, y Datos. El módulo abierto se ve en bordó y muestra sus pantallas debajo. En el celular se abre con el botón de menú (☰).
- **← Atrás y Adelante →:** al lado del camino de arriba (Inicio › …), para moverse por las pantallas ya visitadas.
- **Los indicadores del inicio se tocan:** **alertas críticas** abre la lista de alertas (tanques bajo el mínimo o con la recarga vencida, temperaturas fuera de rango y vacunas vencidas), y cada alerta lleva a donde se resuelve; **consultas nuevas** abre las consultas del catálogo.
- **Buscar animal:** desde la barra de arriba o desde el mosaico **Buscar animal**, que tiene su propio buscador. Escribir una caravana (por ejemplo `512`), un RFID (`032000000512`) o parte del nombre y tocar **Buscar**: aparece la lista de resultados y cada nombre abre la ficha.
- **El semáforo:** todo aviso tiene color, ícono y palabra, así se entiende aunque no se distinga el color (RNF-28). En pantalla no aparecen los códigos de los documentos (RF, RN, P0x): quedan solo en este manual y en los demás documentos.

| Aviso | Qué significa | Ejemplo |
| --- | --- | --- |
| ✓ Correcto (verde) | Salió bien | "Se guardó.", "Filiación verificada por ADN." |
| ℹ Pendiente (azul) | Falta algo, sin urgencia | "Vista pública: pedigrí de 3 generaciones." |
| ⏱ Atención (amarillo) | Hay que mirarlo | "Filiación declarada", recarga de nitrógeno en 7 días |
| ⚠ Crítico (coral) | Error o riesgo | Datos rechazados, tanque bajo el mínimo, cruza con consanguinidad alta |

- **Cuando algo se rechaza**, el aviso Crítico lista qué dato falla y por qué (por ejemplo, "El color tiene que ser uno de los que admite Angus: colorado, negro"; la regla es la RN-35). No se guarda nada hasta corregirlo.
- **"Otro usuario cambió este registro"** aparece si dos personas tenían abierto lo mismo: el segundo que guarda no pisa al primero (RNF-32). Hay que volver a abrirlo para ver los cambios.
- **Los centros de módulo** son los mosaicos **Clonación** (P06), **Banco y tanques** (P07), **Rodeo y reproducción** (P08), **Finanzas y compras** (P09), **Personal y tareas** (P10) y **Ventas y remates** (P11). Muestran un botón por cada registro del módulo; si dice **(ver)**, el rol solo lo puede leer. Abajo están los paneles con las tareas propias del módulo. En **Personal y tareas** también se ven la asistencia y las tareas de campo (solo lectura en esta versión).
- **Los registros:** al abrir uno (por ejemplo **Pesadas**) aparecen el formulario **Cargar**, si el rol puede cargar, con el botón **Guardar**, y la lista de los registros. Arriba están **Descargar .xlsx** y **Descargar .csv**, que bajan esa lista para abrirla en Excel (RF-86).
- **Exportar a planilla** (P15) baja en .xlsx o en .csv todo lo que el rol puede ver, con una hoja por cada lista: animales, identificaciones, pesadas, sanidad y, si el rol ve genética, ADN y DEP (RF-96). Cambiar la planilla no cambia el sistema (RN-28).
- **Nada se borra:** dar de baja deja el registro con el motivo, y toda alta, cambio, baja o consulta de datos confidenciales queda en el registro de actividad (RNF-10), igual que cada ingreso al sistema (por formulario o por el modo demostración). El **Registro de actividad** muestra cada cambio como "Dato: antes → después".

## 3. Lo que hace cada rol

### R01 · Propietario / Director (`propietario`)

**Ve:** el panel de inicio con todos los indicadores, todos los módulos para leer, y aprueba lo que necesita la gerencia. Además es el único que desbloquea al administrador del sistema.

**Mirar el tablero de la cabaña (RF-82)**
1. En el inicio, tocar **Tablero gerencial**.
2. Las tarjetas muestran el stock activo por especie, raza, categoría y origen, la reproducción del último año, la mortandad, los proyectos de clonación, y las ventas y costos.
3. Abajo, en **Reproductores ordenados por DEP**, elegir la característica (por ejemplo **Peso al destete**) para ver el ranking (RF-84).

**Aprobar un plan de cruza o un proyecto de clonación (RF-28, RF-36)**
1. Plan de cruza: **Planificador de cruzas** → en **Planes de cruzamiento**, el plan "Propuesto" → **Aprobar** o **Rechazar**. Los que superan el 6,25 % de consanguinidad muestran ⚠ y la justificación del genetista.
2. Proyecto de clonación: **Clonación** → en el proyecto "Pendiente de aprobación" → **Aprobar** o **Rechazar**. Sin aprobación, el proyecto no avanza (RN-11).

**Desbloquear al administrador del sistema (RN-37)**
1. Tocar **Desbloquear al administrador (RN-37)**. Aparece solo la cuenta del R14.
2. Si dice "⚠ Bloqueado", tocar **Desbloquear**.
3. La acción queda en **Registro de actividad (RF-07)**, donde también se puede ver quién hizo qué, cuándo y desde qué IP.

### R02 · Gerente general (`gerente`)

**Ve:** lo mismo que el propietario para leer y aprobar, y además maneja los legajos del personal. No desbloquea al administrador.

**Mirar el tablero y aprobar:** igual que el R01, con **Tablero gerencial**, **Planificador de cruzas** y **Clonación**.

**Cargar el legajo de un empleado (RF-90)**
1. **Personal y tareas** → **Legajos del personal**.
2. En **Cargar**, completar apellido y nombre, **Puesto (rol)**, teléfono, email, **Fecha de ingreso** y, si tiene cuenta, el **Usuario del sistema**.
3. **Guardar**. El área se completa sola según el rol. Un rol que no existe se rechaza (RN-33).

### R03 · Administrativo de finanzas (`finanzas`)

**Ve:** ingresos y egresos, cuentas corrientes, clientes y ventas para leer. **Nunca** ve genealogía, DEP, ADN ni clonación (RN-19): ni en pantalla, ni al exportar, ni escribiendo la dirección a mano.

**Cargar un ingreso o un egreso (RF-78)**
1. **Finanzas y compras** → **Ingresos y egresos**.
2. Elegir **Tipo** (ingreso o egreso), **Fecha**, **Categoría**, **Centro de costo**, **Importe ($)** y **Comprobante**.
3. **Guardar**. Un importe de 0 se rechaza. Las ventas suman su ingreso solas.

**Cobrar una venta (RF-80)**
1. **Finanzas y compras**: el panel **Cuentas corrientes de clientes** muestra, por cliente, lo vendido, lo pagado y el saldo.
2. Tocar **Cobrar VEN-…** en la venta.
3. Completar **Fecha**, **Importe ($)** y **Medio**, y tocar **Registrar pago**. No se puede cobrar más de lo que falta; al completar el total, la venta pasa a "Pagada".

### R04 · Administrativo comercial (`comercial`)

**Ve:** ventas, clientes, proveedores y las consultas del catálogo. De los animales ve solo lo público (C): las fichas con las DEP publicadas y el pedigrí de 3 generaciones, sin ADN de laboratorio.

**Responder una consulta del catálogo**
1. Tocar **Consultas del catálogo**. Aparecen primero las **Nuevas**, con el cliente, su contacto, el animal y lo que pregunta.
2. Contactar al cliente y cambiar el **Estado** a **Respondida** o **Cerrada**. El cliente lo ve en Mi consulta.

**Registrar una venta (RF-75)**
1. Si el comprador es nuevo: **Ventas y remates** → **Clientes** → cargar nombre, **CUIT** (11 números; no se puede repetir), teléfono, email y localidad → **Guardar**.
2. Volver a **Ventas y remates** y, en **Registrar una venta**, completar **Animal** (caravana, nombre o id), **Cliente**, **Fecha**, **Canal**, **Destino** (reproducción o faena), **Precio ($)** y **Número de comprobante**.
3. **Registrar venta**. En una sola operación se guarda la venta, el animal queda dado de baja "por venta" y el ingreso pasa a finanzas. Vender **a faena** un animal en período de retiro sanitario se rechaza (RN-18).

**Cargar un proveedor (RF-72):** **Finanzas y compras** → **Proveedores** → razón social, CUIT, rubro y contacto → **Guardar**.

### R05 · Encargado de compras y stock (`compras`)

**Ve:** los proveedores, el estado de los tanques de nitrógeno y lo sanitario para leer.

**Ver qué tanque hay que recargar (RF-53)**
1. **Banco y tanques**: el panel **Estado de los tanques de nitrógeno** muestra cada tanque.
2. "⏱ Atención: Recarga en N días" (7 o menos) o "⚠ Crítico: Nivel bajo el mínimo" / "Recarga vencida" es el aviso para comprar nitrógeno.

**Cargar un proveedor (RF-72):** **Finanzas y compras** → **Proveedores** → **Guardar**. Un CUIT repetido se rechaza (RN-31).

### R06 · Médico veterinario (`veterinario`)

**Ve:** todo lo de rodeo y sanidad. Diagnostica preñeces, registra partos y nacimientos de clones, y define las instalaciones con su rango de temperatura.

**Cargar una vacuna, un tratamiento o un análisis (RF-57, RF-58)**
1. **Rodeo y reproducción** → **Sanidad: vacunas, tratamientos y análisis**.
2. Elegir el **Animal**, el **Tipo** y el **Producto**. Para el análisis de anemia de los equinos, escribir "AIE". Completar lote, dosis y **Fecha**.
3. Si corresponde, **Período de retiro hasta**, que bloquea vender a faena (RN-18), y **Próxima dosis o vencimiento**. Después, **Guardar**.
4. En **Rodeo y reproducción**, el panel **Vencimientos sanitarios** avisa lo que vence en los próximos 7, 30, 60 o 90 días (RF-59). Un equino sin AIE vigente no se puede trasladar (RN-17).

**Diagnosticar una preñez (RF-31)**
1. **Rodeo y reproducción** → panel **Servicios: diagnóstico de preñez y parto** → en el servicio, **Diagnóstico**.
2. Elegir **Preñada**, **Vacía** o **Pendiente**, poner la **Fecha** y tocar **Guardar diagnóstico**.
3. Si está preñada, la tabla muestra la **fecha probable de parto**: 283 días en bovinos, 150 en ovinos y 340 en equinos.

**Registrar un parto (RF-32)**
1. En el mismo panel, en un servicio preñado, tocar **Registrar parto**.
2. Completar fecha, facilidad y, por cada cría, nombre, sexo y color. Si hubo mellizos, completar también la cría 2. Si todavía no tiene caravana, dejar ese campo vacío.
3. Tocar **Registrar parto**. Las crías se dan de alta con su madre y su padre, como "pendiente de identificar" si no tienen caravana (RN-20). Si son mellizos macho y hembra, avisa posible freemartinismo.

### R07 · Técnico en reproducción (`reproduccion`)


**Ve:** los servicios, el banco genético y las etapas de clonación en las que trabaja.

**Registrar un servicio (RF-29, RF-52)**
1. **Rodeo y reproducción** → **Servicios**.
2. Elegir **Tipo** (monta natural, IA, TE o FIV), **Fecha y hora** y la **Hembra**.
3. En monta natural, elegir el **Macho**. En IA, TE o FIV, elegir la **Pajuela o embrión** del banco; se descuenta una dosis y no vuelve (RN-16). En TE, elegir también la **Receptora**, que no entra en la genealogía (RN-06).
4. **Guardar**.

**Cargar material en el banco genético (RF-51):** **Banco y tanques** → **Banco genético: pajuelas, embriones y líneas celulares** → tanque, tipo, donante, canastilla, posición, código QR (no se repite) y dosis → **Guardar**.

**Registrar una etapa de clonación (RF-42):** **Clonación** → en el proyecto en curso, el botón **Registrar …** de la etapa que sigue → fecha, costo y observaciones → **Registrar etapa**.

### R08 · Técnico de laboratorio (`laboratorio`)

**Ve:** los proyectos de clonación, el banco genético, los tanques y las temperaturas.

**Controlar el nivel de un tanque (RF-53)**
1. **Banco y tanques** → **Controles de nivel de nitrógeno** → elegir el **Tanque**, la **Fecha** y el **Nivel (cm)** → **Guardar**.
2. Si queda debajo del mínimo, aparece "⚠ Crítico: … Compras ve el aviso en Tanques", y en el panel del tanque se ve el estado crítico.
3. La recarga se carga en **Recargas de nitrógeno**, con litros, proveedor y la fecha de la próxima recarga.

**Cargar una temperatura (RF-89)**
1. **Banco y tanques** → **Lecturas de temperatura** → **Instalación**, **Fecha y hora** y **Temperatura (°C)** → **Guardar**.
2. Si está fuera del rango que fijó el veterinario, aparece la alerta "⚠ Crítico". Sin instalación o sin fecha no se guarda.

**Registrar etapas de clonación (RF-39 a RF-41):** igual que el R07, en **Clonación**. Las etapas van en orden fijo: no se puede registrar la línea celular sin la biopsia (RN-23).

### R09 · Encargado de campo (`capataz`)

**Ve:** todo el rodeo. Es uno de los dos roles que dan de alta animales; también registra traslados, alimentación, partos, identificaciones y bajas, y maneja los potreros.

**Dar de alta un animal (RF-08, CU-23)**
1. Tocar **Dar de alta un animal** (Tu tarea principal).
2. **Identidad:** nombre, especie, raza, color (solo aparecen los que admite la raza: en Angus, colorado o negro), sexo y categoría.
3. **Nacimiento:** la fecha, y marcar **La fecha es estimada** si no se conoce exacta.
4. **Identificación:** aparecen solo las obligatorias de la especie. Bovino: caravana visual y RFID; ovino: caravana; equino: microchip. No se puede repetir ninguna, ni siquiera una dada de baja (RN-04).
5. **Origen y genealogía:** el origen, y el padre y la madre con su certeza: **Declarado** o **Desconocido**. Si no se conocen, quedan como **Desconocido** (RN-24). "Verificado por ADN" no se elige: lo pone el sistema cuando el genetista carga un ADN compatible en la ficha (RN-15). Si es un clon, se elige el **Donante genético**.
6. **Ubicación:** establecimiento y potrero. Tocar **Dar de alta**.
7. Si ya hay un animal con el mismo nombre y la misma fecha, aparece "⏱ Atención" con el parecido (RF-10). Si es otro animal, tocar **Es otro animal: guardar igual**.

**Trasladar un animal y cargar su alimentación (RF-65, RF-97)**
1. **Rodeo y reproducción** → **Traslados entre potreros** → animal, fecha, **Potrero de destino** y motivo → **Guardar**. Si sale del establecimiento, pide el DT-e. El animal queda en el potrero nuevo.
2. **Alimentación** → animal, fecha, tipo, alimento, **Cantidad (kg)** (mayor que 0) y potrero → **Guardar**. Cada ración es un registro aparte.
3. En **Rodeo y reproducción**, el panel **Historial de traslados y alimentación** → escribir la caravana → **Ver historial** muestra todo junto, por fecha (RF-98).

**Identificar, dar de baja y manejar potreros**
1. En **Rodeo y reproducción**, panel **Dar de baja o identificar un animal**:
   - **Identificar:** para una cría "pendiente de identificar", escribir el animal, la caravana y el RFID y tocar **Identificar** (RF-13, RN-20).
   - **Dar de baja:** escribir el animal, elegir el motivo (muerte o descarte) y la fecha, y tocar **Dar de baja**. La venta se hace en Ventas y remates (RF-14).
2. En el panel **Potreros**, completar los datos y tocar **Guardar potrero**. Con el primer campo vacío se crea un potrero nuevo; eligiendo uno, se cambian sus datos (RF-64).

### R10 · Operario de campo (`operario`)

**Ve:** las pesadas, los traslados y la alimentación, y solo su propio legajo.

**Cargar una pesada (RF-66)**
1. **Rodeo y reproducción** → **Pesadas**.
2. Elegir el **Animal**, la **Fecha** y el **Peso (kg)** → **Guardar**. Queda en la ficha del animal con su usuario.

**Cargar alimentación y traslados:** igual que el R09, en **Alimentación** y **Traslados entre potreros**.

### R11 · Genetista (`genetista`)

**Ve:** la genética completa. Entra al árbol genealógico, da de alta animales, carga ADN, DEP y registros, corrige padres y madres, y arma los planes de cruza.

**Ver el árbol de un animal (RF-20, CU-03)**
1. En el inicio (**Árbol genealógico**), tocar **Árbol genealógico**, escribir `512` y tocar **Ver árbol**.
2. Cada casilla tiene el borde según la certeza del vínculo:
   - **✓ Verificado por ADN:** verde;
   - **⏱ Declarado:** amarillo;
   - **? Desconocido:** punteado.

   Un clon lleva ⧉ y muestra la genealogía de su donante (RN-07).
3. Con **3 generaciones**, **4 generaciones** y **5 generaciones** se cambia la profundidad. **Imprimir pedigrí** lo imprime y **Abrir ficha ADN y DEP** va a la ficha. El panel derecho muestra la consanguinidad calculada y la registrada, la composición racial y los defectos.

**Cargar ADN, DEP y registro (RF-23 a RF-25, CU-04)**
1. Buscar el animal en la barra. Se abre la **Ficha ADN y DEP**, con el semáforo del ADN, la tabla de DEP y el historial.
2. Al final, en **Cargar datos genéticos (genetista)**:
   - **Resultado de ADN:** tipo, **Progenitor** (padre, madre o ambos), resultado, muestra, laboratorio y fecha → **Guardar resultado de ADN**. Si el ADN excluye al progenitor, se desvincula y avisa (RN-15).
   - **Nueva evaluación de DEP:** fecha y fuente; después elegir la **Característica** de la lista, escribir **Valor** y **Precisión** y tocar **Agregar a la evaluación** (se repite por cada característica; **Quitar** saca una) → **Guardar evaluación**. Se suma y no pisa la anterior (RF-23).
   - **Registro genealógico** → **Guardar registro**.
   - **Padre y madre** → **Guardar padre y madre**. Rechaza un padre hembra, de otra especie, nacido después o que forme un ciclo (RN-02, RN-03).
3. En **Historial de evaluaciones de DEP**, la casilla **Se publica en el catálogo** decide qué DEP ve el cliente.

**Planificar una cruza (RF-27, CU-05)**
1. **Planificador de cruzas** → elegir **Macho** y **Hembra** → **Calcular la cruza**.
2. Aparece la consanguinidad esperada, la composición racial y los defectos compartidos. Si supera el 6,25 %, o los dos son portadores del mismo defecto, el aviso es "⚠ Crítico" (RN-05, RF-26). Un clon cuenta como su donante (RN-09).
3. Tocar **Guardar plan y enviarlo a la gerencia**. Si supera el umbral, la **Justificación** es obligatoria. El plan queda "Propuesto" hasta que lo aprueba la gerencia.

### R12 · Biotecnólogo responsable de clonación (`biotecnologo`)

**Ve:** los proyectos de clonación, que crea y sigue, y el banco genético para leer.

**Crear un proyecto de clonación (RF-35)**
1. **Clonación** → **Proyectos de clonación**.
2. Elegir el **Donante**, el cliente si es para un tercero, el motivo y la **Cantidad máxima de clones**. Marcar **La autorización del titular está firmada** y poner su fecha. Después, **Guardar**.
3. Sin la autorización firmada no se crea (RN-11). El proyecto queda "Pendiente de aprobación" hasta que lo aprueba la gerencia.

**Seguir el proyecto por etapas (RF-37)**
1. **Clonación**: cada proyecto tiene la **barra de avance** con las 9 etapas.
2. Tocar **Registrar …** de la etapa que sigue: biopsia, línea celular, transferencia nuclear, transferencia a receptora, gestación, verificación por ADN o cierre. Completar fecha, costo y observaciones y tocar **Registrar etapa**.
3. El nacimiento del clon lo registran el veterinario o el encargado de campo con **Registrar nacimiento del clon**. El clon nace "pendiente de verificación", con el mismo sexo que el donante, y no se pasa del máximo del contrato (RN-08, RN-12, RN-29).

### R13 · Ingeniero agrónomo (`agronomo`)

**Ve:** los potreros, los traslados, la alimentación y las instalaciones.

**Manejar los potreros (RF-64):** **Rodeo y reproducción** → panel **Potreros** → nombre, superficie, pastura y capacidad → **Guardar potrero**.

**Registrar una instalación (RF-88):** **Banco y tanques** → **Instalaciones** → nombre, tipo (laboratorio, sala de tanques o establo) y el rango de temperatura → **Guardar**.

**Traslados y alimentación:** igual que el R09.

### R14 · Administrador del sistema (`admin`)

**Ve:** los usuarios, el registro de actividad y los módulos para leer. **No** ve finanzas ni clonación (RN-30).

**Crear un usuario (RF-05, RF-06)**
1. **Gestión de usuarios** → **Nuevo usuario**: usuario, rol y, si es un acceso temporal, **Vence** → **Crear usuario con clave provisoria**.
2. Aparece la clave provisoria **una sola vez**: anotarla y entregársela a la persona. Al entrar, va a tener que cambiarla (RN-39).

**Desbloquear, cambiar rol, dar de baja o dar una clave nueva**
1. En la lista de **Gestión de usuarios**, cada cuenta tiene:
   - **Desbloquear**, si está bloqueada;
   - el menú del rol;
   - **Dar de baja** o **Reactivar**;
   - **Nueva clave provisoria**;
   - **Vencimiento**.
2. A su propia cuenta no le puede cambiar el rol ni darla de baja. Si queda bloqueado, lo desbloquea el propietario (RN-37).

**Ver el registro de actividad (RF-07):** **Registro de actividad (RF-07)** → filtrar por usuario, colección, acción y fechas → **Filtrar**. Se ve quién, qué, cuándo, desde qué IP, y lo de antes y después. Lo de finanzas y clonación aparece sin detalle (RN-30), y las claves nunca se muestran.

### R15 · Administrador general, auditor de solo lectura (`auditor`)

**Ve:** todos los módulos, pero solo para leer; ningún formulario le deja cargar nada. Además tiene la carpeta de documentos del proyecto.

**Leer los documentos del proyecto (RF-95)**
1. Tocar **Documentos del proyecto (RF-95)**.
2. A la derecha está la lista: DERS, Diccionario de Datos, Casos de Uso, Diagrama Entidad-Relación, Arquitectura, Estrategia de Pruebas, Manual de Usuario y Prototipo, con su versión. Tocar uno para leerlo sin salir del sistema. No se pueden modificar (RN-34).

**Recorrer los módulos:** todos los centros (**P06** a **P11**) y las pantallas **Buscar animal**, **Árbol genealógico** y **Planificador de cruzas** se abren en modo lectura. **Exportar a planilla** baja todo en CSV.

## 4. La vista del cliente (sin usuario)

El catálogo es público: no hace falta iniciar sesión (nivel N0). Se llega desde **Ver el catálogo de reproductores en venta**, en la pantalla de inicio de sesión, o directo en `…/catalogo.html`.

**Buscar un reproductor (P12, RF-73)**
1. Aparecen las tarjetas de los toros y vaquillonas en venta. Cada una tiene foto, nombre, raza y color, edad, las DEP destacadas, si el ADN está verificado y "Precio: consultá".
2. Con los filtros **Categoría** (Toros, Vaquillonas) y **Color** (colorado, negro) se achica la lista.

**Ver la ficha y consultar**
1. Tocar una tarjeta. La **ficha pública** muestra raza, color, categoría, edad, el estado del ADN, las DEP publicadas y el pedigrí de 3 generaciones. Nunca muestra datos internos, de laboratorio ni de clonación.
2. En **Consultar por este animal**, completar nombre o empresa, **CUIT**, email, teléfono, localidad y la consulta. Después, tocar **Consultar**.
3. Aparece "✓ Correcto: Recibimos tu consulta." y, debajo, el **código de consulta** en letra grande, con el botón **Copiar**. **Guardarlo**: no se vuelve a mostrar.

**Ver el estado de la consulta**
1. Tocar **Mi consulta**, arriba a la derecha. (El botón **Ingresar**, al lado, lleva al inicio de sesión del personal de la cabaña.)
2. Escribir el **CUIT** y el **Código de la consulta** y tocar **Ver mis consultas**.
3. Se ven todas las consultas de ese CUIT, con el animal y el estado:
   - **ℹ Nueva:** todavía no la respondieron;
   - **✓ Respondida**;
   - **✓ Cerrada**.

## 5. Si algo no anda

| Qué aparece | Qué hacer |
| --- | --- |
| "⚠ Crítico: Usuario o clave incorrectos. Intentos que te quedan: N." | Revisar la clave (distingue mayúsculas). Al quinto intento se bloquea |
| "⚠ Crítico: Cuenta bloqueada…" | Pedirle al administrador del sistema (`admin`) que la desbloquee. Si el bloqueado es `admin`, la desbloquea `propietario` |
| "⏱ Atención: Tu sesión venció por 30 minutos sin uso." | Entrar de nuevo |
| "⚠ Crítico: Sin acceso: tu rol no tiene permiso para esto." | Esa tarea no es de tu rol; el menú de inicio muestra lo que sí podés hacer |
| "⏱ Atención: Otro usuario cambió este registro…" | Volver a abrir la pantalla para ver la versión nueva y cargar de nuevo el cambio |
| "No se pudo conectar con el servidor." | El servidor está apagado (en XAMPP, encender Apache) |
