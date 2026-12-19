> Copia en texto del Casos de Uso · versión 3.3, 13/11/2026 (suma el CU-23 Registrar animal). Los diagramas están en el PDF original, en `docs/pdf/`.

# Casos de Uso — SIGEC

Nov 4, 2026 · @Gonzalo

Este documento muestra cómo interactúa cada usuario con el SIGEC: quién hace qué, en qué módulo y con qué requisito del DERS 3.2. Cada rol entra directo a su área y solo ve lo que su tarea necesita. Es el documento 3 de 8.

## 1. Actores

Los 15 roles del DERS se agrupan en 9 actores para que el diagrama se lea de un vistazo. Todos los actores internos inician sesión; el cliente no necesita cuenta para ver el catálogo.

| Actor | Roles del DERS | Entra directo a |
| --- | --- | --- |
| Genetista | R11 | P03 Árbol genealógico |
| Laboratorio | R08 Técnico de laboratorio, R12 Biotecnólogo | P06 Clonación y P07 Banco genético |
| Veterinario y técnicos | R06 Veterinario, R07 Técnico en reproducción | P08 Rodeo y reproducción |
| Personal de campo | R09 Encargado de campo, R10 Operario, R13 Ingeniero agrónomo | P08 Rodeo y reproducción |
| Administrativos | R03 Finanzas, R04 Comercial, R05 Compras y stock | P09 Finanzas o P11 Ventas, según el rol |
| Gerencia | R01 Propietario, R02 Gerente general | P02 Panel de inicio |
| Administrador del sistema | R14 | P02 Panel, vista de gestión de usuarios |
| Administrador general (auditor, solo lectura) | R15 (el docente) | P02 Panel, vista de todos los módulos en lectura y la carpeta de documentos |
| Cliente | Externo, sin cuenta o con cuenta de cliente | P12 Catálogo público |

## 2. Diagrama de casos de uso

Los actores quedan afuera del sistema y cada línea los une con el módulo donde trabajan. Cada óvalo es un caso de uso.

&#91;embedded content: diagrama de casos de uso · 9 actores, 19 casos en 8 módulos\]

Todos los actores internos usan Iniciar sesión; para no cruzar líneas, el dibujo no repite esa línea. La Gerencia también aprueba planes de cruza, clonaciones y ventas: esas aprobaciones están en la tabla de la sección 3.

## 3. Lista de casos de uso

Son 23 casos. El diagrama muestra los 19 de uso diario; CU-20, CU-21 y CU-22 son casos de soporte que usan varios actores. El CU-23 se suma en la versión 3.3 y ya está dibujado en el diagrama, entre los de uso diario. La última columna dice qué requisitos del DERS cubre cada uno.

| ID | Caso de uso | Actor principal | Otros actores | Módulo | Requisitos |
| --- | --- | --- | --- | --- | --- |
| CU-01 | Iniciar sesión | Todos los actores internos | — | Acceso | RF-01 a RF-04 |
| CU-02 | Gestionar usuarios y roles | Administrador del sistema | Gerencia pide altas y bajas; el propietario desbloquea al administrador del sistema | Acceso | RF-02, RF-05, RF-06, RF-94 |
| CU-03 | Ver árbol genealógico | Genetista | Gerencia consulta | Genética | RF-18 a RF-22 |
| CU-04 | Registrar ADN y DEP | Genetista | — | Genética | RF-23 a RF-25 |
| CU-05 | Planificar cruzamiento | Genetista | Gerencia aprueba | Genética | RF-26 a RF-28 |
| CU-06 | Seguir proyecto de clonación | Laboratorio | Veterinario y técnicos, Gerencia aprueba | Genética | RF-35 a RF-50 |
| CU-07 | Controlar tanques y banco genético | Laboratorio | Veterinario y técnicos; Administrativos reciben el aviso | Equipamiento | RF-51 a RF-53 |
| CU-08 | Medir temperatura de instalaciones | Laboratorio | Personal de campo | Equipamiento | RF-88, RF-89 |
| CU-09 | Registrar servicio y parto | Veterinario y técnicos | Personal de campo | Producción animal | RF-29 a RF-32 |
| CU-10 | Cargar pesadas y sanidad | Veterinario y técnicos | Personal de campo | Producción animal | RF-56 a RF-63, RF-66 |
| CU-11 | Registrar movimiento de potrero y alimentación | Personal de campo | — | Producción animal | RF-64, RF-65, RF-97, RF-98 |
| CU-12 | Cargar legajo y asistencia | Gerencia | Personal de campo carga asistencia | RRHH | RF-90, RF-91, RF-93 |
| CU-13 | Asignar tareas | Gerencia | Personal de campo las cumple | RRHH | RF-70, RF-92 |
| CU-14 | Ver tablero gerencial | Gerencia | — | Supervisión | RF-82, RF-84 |
| CU-15 | Revisar documentos del proyecto | Administrador general (auditor, solo lectura) | — | Supervisión | RF-95 |
| CU-16 | Registrar ingresos y egresos | Administrativos | — | Administración | RF-78 a RF-80 |
| CU-17 | Consultar catálogo | Cliente | Administrativos responden | Ventas | RF-73 |
| CU-18 | Registrar venta | Administrativos | Gerencia aprueba | Ventas | RF-74, RF-75, RF-77 |
| CU-19 | Exportar a planilla | Cualquier actor con acceso al listado | — | Todos | RF-86, RF-96 |
| CU-23 | Registrar animal (v3.3) | Encargado de campo (R09) y genetista (R11) | Roles con acceso a Animales consultan la ficha y buscan | Producción animal y Genética | RF-08 a RF-17 |

**Casos de soporte**

| ID | Caso de uso | Actor principal | Otros actores | Módulo | Requisitos |
| --- | --- | --- | --- | --- | --- |
| CU-20 | Cargar datos sin conexión y sincronizar | Personal de campo | Veterinario y técnicos | Producción animal | RF-11, RF-67, RNF-13 |
| CU-21 | Intercambiar archivos con SENASA, asociaciones y laboratorios | Genetista | Administrador del sistema | Informes y datos | RF-23, RF-85, RF-87 |
| CU-22 | Recuperar acceso por fuera del sistema | Desarrollador (actor externo, con acceso al hosting) | El propietario autoriza | Acceso | RF-99, RN-38, RN-39 |

**CU-20 en breve:** sin señal, el celular guarda las pesadas, servicios y movimientos con un id provisorio. Al volver la señal los envía; el servidor asigna los ids definitivos, valida cada registro y, si dos personas cambiaron lo mismo, avisa al encargado de campo en vez de pisar.

**CU-22 en breve:** si el propietario o el administrador del sistema no pueden entrar (bloqueados los dos u olvidaron la clave), el desarrollador corre un script desde el hosting, con la autorización del propietario. El script solo actúa sobre el R01 o el R14, desbloquea la cuenta o asigna una clave provisoria que se cambia en el primer ingreso, y deja en la auditoría quién lo pidió, quién lo autorizó y quién lo hizo.

**Relaciones entre casos:**

- **Incluye** (siempre pasa): CU-05 incluye calcular la consanguinidad; CU-18 incluye dar de baja al animal por venta.
- **Extiende** (pasa a veces): CU-07 se extiende con "avisar a compras" cuando toca recargar; CU-17 se extiende con "enviar consulta" si al cliente le interesa un animal; CU-19 extiende a cualquier listado.

## 4. Detalle de los casos principales

Se detallan cinco casos: el acceso, los dos de genética (el énfasis del prototipo), la conservación del material genético y el lado cliente.

### CU-01 · Iniciar sesión

- **Actor:** cualquier actor interno.
- **Precondición:** el usuario existe, está activo y no está bloqueado.
- **Flujo normal:**
  1. El usuario escribe su usuario y su contraseña.
  2. El sistema compara la contraseña con el hash guardado.
  3. Si su nivel es N3-C, N4, N5 o N6, pide el segundo factor.
  4. El sistema lo lleva directo a la pantalla de su rol (`roles.pantalla_inicio`).
- **Flujo alternativo:** si la contraseña es incorrecta, suma un intento; al quinto, bloquea la cuenta. La desbloquea el administrador del sistema y, si el bloqueado es él, el propietario (RN-37). Si la clave es provisoria, antes de llevarlo a su pantalla le pide una clave nueva (RN-39).
- **Postcondición:** queda una sesión que vence a los 30 minutos sin uso, y el ingreso queda en `auditoria`.

### CU-03 · Ver árbol genealógico

- **Actor:** genetista. **Pantalla:** P03.
- **Precondición:** el animal existe en `animales`.
- **Flujo normal:**
  1. El genetista busca el animal por caravana, RFID o nombre.
  2. El sistema lee el documento y sigue los ids de `padre` y `madre`, generación por generación, hasta 5 generaciones.
  3. Muestra cada ancestro con su borde según la certeza: verde si está verificado por ADN, amarillo si es declarado y punteado si es desconocido.
  4. Muestra al costado la consanguinidad, la composición racial y los defectos.
- **Flujo alternativo:** si el animal es un clon, muestra como genealogía la de su donante (RN-07).
- **Postcondición:** el genetista puede abrir la ficha ADN y DEP o exportar el pedigrí.

### CU-04 · Registrar ADN y DEP

- **Actor:** genetista. **Pantalla:** P04.
- **Flujo normal:**
  1. El genetista carga el resultado del laboratorio: muestra, laboratorio, fecha y resultado.
  2. El sistema lo suma a la lista `adn` del animal.
  3. Si el resultado es compatible, marca la filiación como verificada (RN-15).
  4. Importa las DEP de la asociación y las suma como una evaluación nueva, sin pisar las anteriores.
  5. El genetista marca qué DEP se publican en el catálogo.
- **Flujo alternativo:** si el ADN excluye al progenitor, el sistema lo desvincula y avisa al genetista.

### CU-23 · Registrar animal (v3.3)

- **Actores:** encargado de campo (R09) y genetista (R11), los únicos que dan de alta (RF-08). **Pantalla:** P08, alta de animal.
- **Precondición:** sesión iniciada con un rol habilitado; la especie, la raza y el potrero existen en los catálogos.
- **Flujo normal:**
  1. Elige la especie; el sistema muestra sus razas, categorías y las identificaciones obligatorias (bovino: caravana y RFID; ovino: caravana; equino: microchip).
  2. Elige la raza; el sistema ofrece solo los colores que esa raza admite (RN-35).
  3. Carga nombre, sexo, categoría, nacimiento (exacto o estimado, RF-09), origen, ubicación e identificaciones.
  4. Elige padre y madre entre los animales de la especie, con su certeza (ADN o declarado), o los deja como desconocidos (RN-24).
  5. El sistema valida todo en el servidor y guarda el animal con el id siguiente, activo, no a la venta y apto para faena; la acción queda en la auditoría.
- **Flujos alternativos:**
  - Una identificación ya usada, aunque esté dada de baja, se rechaza y el sistema dice de qué animal es (RN-04).
  - Un padre hembra, de otra especie, nacido después o que forme un ciclo se rechaza (RN-02, RN-03).
  - Si el origen es clon, pide el donante en vez de padres y controla mismo sexo, especie y raza (RN-07, RN-08).
- **Postcondición:** el animal aparece al buscarlo por caravana, RFID o nombre (RF-17) y su ficha se ve según los permisos de quien la consulta (RF-16).

### CU-07 · Controlar tanques y banco genético

- **Actor:** laboratorio. **Otros:** administrativos (compras). **Pantalla:** P07.
- **Flujo normal:**
  1. El técnico registra el nivel de nitrógeno de cada tanque.
  2. El sistema compara el nivel con el mínimo y la fecha con la próxima recarga.
  3. Muestra cada tanque con su semáforo: Correcto, Atención o Crítico.
- **Flujo alternativo (extiende):** si faltan 7 días o menos para recargar, o el nivel está bajo el mínimo, el sistema muestra la alerta y avisa a Compras.
- **Postcondición:** la recarga queda registrada con fecha, litros y proveedor.

### CU-17 · Consultar catálogo

- **Actor:** cliente. **Pantalla:** P12.
- **Precondición:** ninguna; no necesita cuenta.
- **Flujo normal:**
  1. El cliente abre el catálogo y ve solo los animales con `en_venta: true`.
  2. Filtra por categoría (toros o vaquillonas) y por color (colorado o negro).
  3. Abre la ficha pública: pedigrí de 3 generaciones, DEP publicados y si el ADN está verificado.
- **Flujo alternativo (extiende):** si le interesa, aprieta "Consultar"; la consulta se guarda en `clientes.consultas` y le llega a Ventas.
- **Regla:** nunca ve datos internos, de laboratorio ni de clonación.
