> Copia en texto del DERS · versión 3.2, 09/11/2026. Los diagramas están en el PDF original, en `docs/pdf/`.

# DERS — SIGEC: Cabaña de Cruzamiento Genético y Clonación

Nov 4, 2026 · @Gonzalo

SIGEC (Sistema Integral de Gestión Genética de Cabaña) guarda la estructura genética de cada bovino, ovino y equino —sexo, padres, herencia y origen: convencional, clon o editado— y la vincula, por su caravana, con su ubicación, su sanidad y su historia comercial. Versión 2.0: parte de la v1.1 del 24/10/2026 y suma lo mejor de los 12 DERS de la clase (ver la pestaña Análisis). La versión 3.0, del 04/11/2026, toma el Prototipo (8º documento) como ideal del sistema: base JSON no relacional, Angus colorado como raza de referencia, diseño con el número de oro, RRHH, instalaciones con temperatura, lado cliente y administrador general de solo lectura (ver la sección 11). La versión 3.1, del 05/11/2026, suma el color de la raza como dato obligatorio y la alimentación como registro repetido de cada animal, y renombra el R15 como administrador general (sección 11.3). La versión 3.2, del 09/11/2026, define quién destraba al administrador del sistema y cómo se recupera el acceso por fuera del sistema (sección 11.4).

## 1. Introducción

### 1.1 Propósito

Este documento dice qué tiene que hacer el SIGEC y bajo qué condiciones: quién lo usa, qué funciones tiene cada rol, a qué datos accede, qué reglas respeta y qué requisitos técnicos cumple. Es la base para el Diccionario de Datos, los Casos de Uso, el Diagrama Entidad-Relación, la Arquitectura, la Estrategia de Pruebas y el Manual de Usuario. Es el documento 1 de 8; el Prototipo es el 8.

### 1.2 Objetivos

Objetivo general: centralizar la información genética, reproductiva, sanitaria y comercial de la cabaña para elegir mejores reproductores y decidir con datos.

1. Guardar la estructura genética de cada animal: sexo, raza, padres, herencia y origen (convencional o clon).
2. Vincular cada animal, por su id, con su padre, su madre, su donante genético y su ubicación.
3. Planificar cruzamientos sin consanguinidad alta.
4. Registrar cada proyecto de clonación de punta a punta, con trazabilidad de muestras y costos.
5. Conservar el material genético con control de tanques e instalaciones.
6. Cumplir la trazabilidad y la sanidad que exige SENASA.
7. Separar el acceso por rol: el personal de finanzas no ve datos genéticos ni de clonación.
8. Dar a la gerencia indicadores de preñez, nacimientos, clonación, ventas y costos.
9. Mostrar a los clientes un catálogo público con la genética verificada de cada reproductor.
10. Ofrecer una interfaz atractiva y ordenada, diseñada con el número de oro.

### 1.3 Alcance

El SIGEC es un sistema web para una cabaña que produce reproductores bovinos, ovinos y equinos por cruzamiento genético y clonación. Cubre:

- identificación de animales según la especie (bovinos: caravana visual + RFID; ovinos: caravana; equinos: microchip y pasaporte);
- genealogía, consanguinidad, composición racial, DEP y verificación de filiación por ADN;
- planes de cruzamiento y servicios: monta natural, inseminación artificial, transferencia embrionaria y fecundación in vitro;
- clonación por transferencia nuclear de células somáticas: donantes, biopsias, líneas celulares, ovocitos, embriones clonados, receptoras, gestaciones, nacimientos y seguimiento neonatal;
- banco genético: semen, embriones y líneas celulares criopreservadas, y las instalaciones físicas donde se conservan (laboratorio, sala de tanques, establos) con su temperatura ambiente;
- sanidad, pesadas, alimentación, potreros, movimientos, novedades y tareas de campo;
- recursos humanos: legajos, asistencia, capacitaciones y tareas del personal;
- ventas, remates, servicio de clonación a terceros, clientes, proveedores y costos, con un catálogo público para el cliente;
- tableros, informes y exportación de los datos a planilla;
- usuarios, roles, permisos, auditoría y acceso de solo lectura para el administrador general (R15).

**Fuera de alcance en esta versión:** edición génica (CRISPR u otras técnicas), producción agrícola, contabilidad completa, liquidación de sueldos, envío automático de datos a SIGSA (se exportan archivos), aplicación móvil nativa e integración con balanzas o sensores. El sistema registra los procedimientos de laboratorio y veterinarios; no los ejecuta ni reemplaza el criterio del profesional.

### 1.4 Referencias

- [Prototipo — SIGEC: Cabaña Angus](8-Prototipo.md) (8º documento), con sus pantallas, la guía de estilo y el logo.
- [Diccionario de Datos](2-Diccionario-de-Datos.md), [Casos de Uso](3-Casos-de-Uso.md), [Diagrama Entidad-Relación](4-Diagrama-Entidad-Relacion.md), [Arquitectura del Software](5-Arquitectura.md), Estrategia de Pruebas y Manual de Usuario — SIGEC.
- Normativa y fuentes de la sección Fuentes. Las siglas están en el Glosario.

## 2. Descripción general

### 2.1 Perspectiva del producto

Es un sistema nuevo, web, que se usa desde el navegador en computadora o celular. Tiene dos formas de trabajo:

- **Oficina y laboratorio:** en línea, con todas las funciones según el rol.
- **Campo y manga:** carga desde el celular con lector RFID; si no hay señal, los datos quedan en el equipo y se sincronizan al volver la conexión.

Se relaciona con sistemas externos mediante archivos de exportación e importación: SENASA (SIGSA), la Sociedad Rural Argentina, las asociaciones de raza y los laboratorios de ADN.

El [Prototipo](8-Prototipo.md) es el ideal del sistema: define la raza de referencia, la identidad visual y las pantallas. Este DERS traduce ese ideal en requisitos, y de él salen los demás documentos, en este orden:

1. Prototipo (el ideal).
2. DERS (los requisitos).
3. Diccionario de Datos (las colecciones JSON y sus campos).
4. Casos de Uso, Diagrama Entidad-Relación y Arquitectura.
5. Estrategia de Pruebas del prototipo.
6. Manual de Usuario, al final, con lo que ve cada rol.

### 2.2 Restricciones técnicas

| Componente | Tecnología | Para qué |
| --- | --- | --- |
| Interfaz | HTML5, CSS3 y JavaScript, diseño responsive; arranca desde `index.html` | Pantallas para PC, tablet y celular |
| Lógica | PHP 8.1 o superior; Java para los cálculos pesados que lo requieran | Reglas de negocio, permisos, validaciones, informes |
| Base de datos | No relacional: documentos JSON agrupados en 21 colecciones (ver la sección 6 y el Diccionario de Datos), guardados en archivos `.json` que lee y escribe PHP | Fuente única y persistente de los datos |
| Intercambio | JSON (los propios documentos) y planillas CSV o XLSX | Exportar e importar a planilla |
| Servidor | Hosting compartido Linux con cPanel y certificado SSL | Publicación y copias de seguridad |

- Los archivos de la base van en una carpeta del hosting fuera de la parte pública, y solo PHP puede escribirlos.
- Los documentos se vinculan en forma indirecta por su id (por ejemplo, `padre.id` apunta a otro animal). Como no hay claves foráneas, la integridad la valida el programa (RN-02, RN-03 y RNF-29).
- El hosting compartido no permite procesos permanentes y limita CPU, memoria y tiempo por script: los cálculos de todo el plantel y los informes grandes corren por tarea programada (cron) de noche.
- Las colecciones y sus campos salen de este DERS y del Diccionario de Datos; una vez aprobados, no se crean colecciones, campos ni permisos sin pasar por el analista.
- Interfaz en español de Argentina, fechas dd/mm/aaaa y decimales con coma.

### 2.3 Restricciones normativas

- **Bovinos:** desde el 1/1/2026 la identificación individual electrónica es obligatoria (caravana visual + RFID) y cada caravana se declara en SIGSA con numeración, sexo, raza y fecha de nacimiento (Res. SENASA 841/2025).
- **Ovinos:** se identifican con caravana; la identificación electrónica es optativa.
- **Equinos:** la trazabilidad es obligatoria; para moverlos se exige Libreta Sanitaria o Pasaporte, AIE e influenza vigentes y DT-e.
- **Pedigrí:** la propiedad de un animal puro se prueba con su certificado de inscripción en el registro genealógico (Res. 188/99).
- **Clones en los registros:** cada asociación decide si inscribe clones y con qué condiciones; el sistema no da por hecho que un clon es inscribible.
- **Edición génica:** un animal editado requiere consulta previa ante la CONABIA (Res. 24/2026); por eso queda fuera de alcance.
- **Datos personales:** los de clientes y empleados se tratan según la Ley 25.326.

### 2.4 Supuestos y dependencias

- "Vacuno" y "bovino" son la misma especie. El sistema arranca con bovinos, ovinos y equinos; la especie es un catálogo con sus razas, su identificación, su plan sanitario y su gestación.
- Los cruzamientos son entre razas de una misma especie, nunca entre especies.
- La clonación se hace en el laboratorio propio o en uno contratado; si es externo, el técnico carga los resultados que entrega.
- Cada usuario tiene un solo rol.
- El personal de campo tiene celular Android y lector RFID compatible.
- Los DEP los calculan las asociaciones de raza y el ADN lo analiza un laboratorio habilitado: el sistema importa y guarda esos resultados.

* Cada animal tiene un **id interno único** que no cambia nunca y es distinto de su caravana, RFID o microchip. Así el sistema sirve para cualquier especie y raza, aunque cada una se identifique distinto.
* El Prototipo usa el **Angus colorado** como raza de referencia; las demás especies y razas se cargan desde el catálogo, sin programar.

## 3. Participantes y tipos de acceso

La cabaña se organiza en las cuatro áreas de la consigna: administrativa, gerencial, técnica e ingeniería. Son 15 roles internos; cada usuario tiene uno solo y ve únicamente lo que su tarea necesita.

### 3.1 Participantes internos

| Código | Rol | Área | Qué hace en el sistema |
| --- | --- | --- | --- |
| R01 | Propietario / Director | Gerencial | Ve tableros e informes de todas las áreas; aprueba ventas, compras de reproductores y proyectos de clonación |
| R02 | Gerente general | Gerencial | Ve todo; aprueba planes de cruzamiento, presupuestos y excepciones de consanguinidad |
| R03 | Administrativo de finanzas | Administrativa | Ingresos, egresos, cuentas corrientes y costos. Sin acceso a datos genéticos ni de clonación |
| R04 | Administrativo comercial | Administrativa | Clientes, ventas, remates, catálogo y contratos de clonación para terceros. Ve solo datos genéticos públicos |
| R05 | Encargado de compras y stock | Administrativa | Proveedores, insumos, vacunas, caravanas, medios de cultivo y nitrógeno |
| R06 | Médico veterinario | Técnica | Sanidad, diagnósticos de preñez, partos, biopsias, receptoras y neonatos clonados |
| R07 | Técnico en reproducción | Técnica | Inseminaciones, transferencias de embriones (también clonados) y uso de dosis del banco |
| R08 | Técnico de laboratorio | Técnica | Líneas celulares, ovocitos, reconstrucción y cultivo de embriones |
| R09 | Encargado de campo (capataz) | Técnica | Potreros, movimientos, pesadas, nacimientos, bajas, tareas y validación de novedades del personal |
| R10 | Operario de campo | Técnica | Lecturas RFID, pesadas, movimientos y novedades desde el celular, solo de su tarea |
| R11 | Genetista | Ingeniería | Genealogía, DEP, consanguinidad, planes de cruzamiento y selección de donantes para clonar |
| R12 | Biotecnólogo responsable de clonación | Ingeniería | Proyectos de clonación, protocolos, líneas celulares, sesiones de transferencia nuclear y eficiencia |
| R13 | Ingeniero agrónomo | Ingeniería | Potreros, pasturas, carga animal y nutrición |
| R14 | Administrador del sistema | Ingeniería | Usuarios, roles, configuración, copias de seguridad y registro de actividad |

**Rol agregado en la versión 2.1**

| Código | Rol | Área | Qué hace en el sistema |
| --- | --- | --- | --- |
| R15 | Administrador general (auditor, solo lectura) | Gerencial | Revisa todo el sistema en solo lectura, incluidos finanzas, clonación y RRHH, y abre la carpeta de documentos del proyecto. No carga, modifica ni aprueba nada. Es el rol con el que entra el docente a evaluar |

**Por qué el R15 está separado del R14.** La cátedra lo llama administrador general, pero no administra el sistema: lee todo, incluidas finanzas, clonación, RRHH y la carpeta de documentos, y no carga, modifica ni aprueba nada. El R14 hace lo contrario: crea usuarios y copias, pero no ve finanzas ni clonación (RN-30). Así ninguna cuenta puede ver todo y además cambiar permisos.

### 3.2 Participantes externos

No inician sesión, salvo los clientes en el catálogo y en el portal de su proyecto.

| Participante | Relación con el sistema |
| --- | --- |
| SENASA (SIGSA) | Recibe la declaración de caravanas, nacimientos y movimientos (DT-e) |
| SRA, asociaciones de raza y registros equinos | Reciben inscripciones de pedigrí; envían número de registro, DEP y su decisión sobre clones |
| Laboratorio de ADN | Recibe muestras; devuelve filiación e identidad genética clon–donante |
| Laboratorio de clonación externo (si se contrata) | Entrega los resultados de cada etapa, que carga R08 |
| Clientes | Consultan el catálogo público; quien encarga una clonación ve el estado de su proyecto |
| Consignatarios y rematadores | Reciben listados de lotes y datos públicos de cada animal |
| Contador o auditor externo | Consulta informes financieros, solo lectura |

### 3.3 Niveles de acceso

El acceso se controla en tres capas: el nivel del rol, el permiso por módulo y el canal por el que entra. El permiso se verifica en el servidor en cada acción, no solo ocultando botones.

| Nivel | Nombre | Qué permite | Roles |
| --- | --- | --- | --- |
| N0 | Público | Ver el catálogo de reproductores en venta, sin iniciar sesión | Clientes |
| N1 | Consulta | Leer informes de su área; no carga ni modifica | Auditor externo; cliente con proyecto de clonación (solo el suyo) |
| N2 | Operador | Cargar datos de su tarea; no corrige registros cerrados | R10 |
| N3 | Especialista | Crear y modificar registros de su módulo; corrige con motivo y queda auditado | R03 a R07, R09, R11, R13 |
| N3-C | Especialista confidencial | Como N3, sobre datos de clonación y líneas celulares | R08, R12 |
| N4 | Gerencial | Leer todo y aprobar operaciones; no edita datos técnicos. Como única excepción, el R01 desbloquea la cuenta del R14 (RN-37) | R01, R02 |
| N5 | Administrador del sistema | Usuarios, roles, configuración y copias de seguridad. No ve finanzas ni datos de clonación en pantalla | R14 |

| Nivel | Nombre | Qué permite | Roles |
| --- | --- | --- | --- |
| N6 | Administrador general (auditor, solo lectura) (v2.1) | Leer todo, incluidos finanzas, clonación, RRHH y la carpeta de documentos. No carga, modifica ni aprueba. Así el R14 sigue sin ver finanzas ni clonación y la separación de permisos no se rompe | R15 |

### 3.4 Matriz de permisos por módulo

**T** = total (crear, modificar, baja lógica) · **E** = cargar y editar, sin baja · **L** = leer, filtrar y exportar lo que ve · **A** = leer y aprobar · **P** = solo datos públicos · **C** = comercial acotado: datos públicos más la parte comercial del módulo (venta, contrato y estado del proyecto), sin datos de laboratorio · **N** = nacimiento: registra la cría o el clon y lo vincula con los progenitores o el donante que ya figuran en el servicio, sin tocar otros vínculos · **—** = sin acceso.

**Módulos 1 a 6**

| Rol | Animales | Genealogía | Reproducción | Clonación | Banco genético | Sanidad |
| --- | --- | --- | --- | --- | --- | --- |
| R01 Propietario | A | A | A | A | L | L |
| R02 Gerente general | A | A | A | A | L | L |
| R03 Adm. finanzas | — | — | — | — | — | — |
| R04 Adm. comercial | C | P | — | C | C | P |
| R05 Compras y stock | — | — | — | — | L | L |
| R06 Veterinario | E | N | E | E | L | T |
| R07 Téc. reproducción | L | L | E | E | E | L |
| R08 Téc. laboratorio | L | L | — | E | E | — |
| R09 Encargado de campo | T | N | E | N | — | L |
| R10 Operario | E | — | — | — | — | — |
| R11 Genetista | E | T | T | L | T | L |
| R12 Biotecnólogo | L | E | L | T | T | L |
| R13 Ing. agrónomo | L | — | — | — | — | — |
| R14 Adm. sistema | L | L | L | — | L | L |

**Módulos 7 a 11**

| Rol | Campo | Comercial | Finanzas | Informes | Usuarios |
| --- | --- | --- | --- | --- | --- |
| R01 Propietario | L | A | A | L | L (registro de actividad) + desbloquea al R14 (RN-37) |
| R02 Gerente general | L | A | A | L | — |
| R03 Adm. finanzas | — | L | T | L | — |
| R04 Adm. comercial | — | T | L | L | — |
| R05 Compras y stock | — | E (solo proveedores) | E | L | — |
| R06 Veterinario | L | — | — | L | — |
| R07 Téc. reproducción | L | — | — | L | — |
| R08 Téc. laboratorio | — | — | — | L | — |
| R09 Encargado de campo | T | — | — | L | — |
| R10 Operario | E | — | — | — | — |
| R11 Genetista | L | — | — | L | — |
| R12 Biotecnólogo | — | — | — | L | — |
| R13 Ing. agrónomo | T | — | — | L | — |
| R14 Adm. sistema | L | L | — | L | T |

**Módulo 12 RRHH y rol R15 (versión 2.1)**

El R15 tiene **L** en los módulos 1 a 12 y en la carpeta de documentos.

| Rol | RRHH |
| --- | --- |
| R01 Propietario | A |
| R02 Gerente general | T |
| R09 Encargado de campo | E (asistencia y tareas de su personal) |
| R14 Adm. sistema | — (crea usuarios, no ve legajos) |
| R15 Administrador general (auditor, solo lectura) | L |
| Resto de los roles | L, solo su propio legajo |

### 3.5 Canales de acceso

| Canal | Para quién | Condiciones |
| --- | --- | --- |
| Web (computadora) | Todos los roles internos | Usuario y clave; doble factor para N3-C, N4, N5 y N6 |
| Celular con carga sin conexión | R06, R07, R09, R10 | Lector RFID; sincroniza al volver la señal |
| Catálogo público | Clientes | Solo animales marcados "en venta" y sus datos públicos |
| Portal del proyecto de clonación | Cliente que encargó una clonación | Solo la etapa y las fechas de su proyecto, sin datos de laboratorio |
| Exportación e intercambio | R11, R12, R14 | Archivos CSV y JSON para SENASA, SRA, asociaciones y laboratorios |

## 4. Requisitos funcionales

Son 99 requisitos en 12 módulos (los RF-88 a RF-96 se suman en la versión 2.1, los RF-97 y RF-98 en la 3.1 y el RF-99 en la 3.2), más los criterios de aceptación de los más críticos. La columna Rol dice quién lo hace; la gerencia (R01, R02) consulta todo según la matriz 3.4. Prioridad Alta = imprescindible para la primera versión.

### 4.1 Acceso y seguridad

| ID | El sistema deberá… | Rol | Prioridad |
| --- | --- | --- | --- |
| RF-01 | Iniciar y cerrar sesión con usuario y contraseña | Todos | Alta |
| RF-02 | Bloquear la cuenta tras 5 intentos fallidos. El administrador del sistema (R14) desbloquea las cuentas, y la cuenta del R14 la desbloquea el propietario (R01) (RN-37) | R14; R01 para el R14 | Alta |
| RF-03 | Permitir cambiar la propia contraseña (mínimo 8 caracteres) y obligar a cambiarla en el primer ingreso cuando es una clave provisoria (RN-39) | Todos | Alta |
| RF-04 | Mostrar el menú según el rol y, al iniciar sesión, llevar a cada usuario directo a su área (por ejemplo, el genetista entra al árbol genealógico y el veterinario al rodeo) | Todos | Alta |
| RF-05 | Crear, editar y desactivar usuarios, y asignarles un rol | R14 | Alta |
| RF-06 | Dar accesos temporales con vencimiento (por ejemplo, un veterinario externo por 30 días) | R14 | Media |
| RF-07 | Mostrar el registro de actividad: quién, qué, cuándo, desde qué IP, valor anterior y nuevo | R14, R01 | Alta |

| ID | El sistema deberá… | Rol | Prioridad |
| --- | --- | --- | --- |
| RF-95 | Dar al administrador general (R15) acceso de solo lectura a todos los módulos y a la carpeta de documentos del proyecto (DERS, Diccionario de Datos, Casos de Uso, Diagrama Entidad-Relación, Arquitectura, Estrategia de Pruebas, Manual de Usuario y Prototipo), sin salir del sistema | R14 lo crea; R15 lo usa | Alta |

**Recuperación de acceso (versión 3.2)**

| ID | El sistema deberá… | Rol | Prioridad |
| --- | --- | --- | --- |
| RF-99 | Recuperar el acceso del R01 o del R14 sin entrar al sistema: un script de mantenimiento, que solo corre el desarrollador desde el hosting con autorización del propietario, desbloquea la cuenta o le asigna una clave provisoria que se cambia en el primer ingreso. Cada uso queda en la auditoría con quién lo pidió, quién lo autorizó y quién lo hizo | Desarrollador (fuera del sistema), con autorización del R01 | Alta |

### 4.2 Animales e identificación

| ID | El sistema deberá… | Rol | Prioridad |
| --- | --- | --- | --- |
| RF-08 | Registrar cada animal con especie (bovino, ovino o equino), raza, color (uno de los que admite su raza; en Angus, colorado o negro), sexo, categoría, fecha de nacimiento, nombre, establecimiento (RENSPA), estado, origen (monta natural, IA, TE, FIV o clon) e identificación según la especie: bovinos, caravana visual + RFID; ovinos, caravana; equinos, microchip | R09, R11 | Alta |
| RF-09 | Guardar la fecha de nacimiento como exacta o estimada, y mostrar siempre cuál es | R09 | Media |
| RF-10 | Avisar posibles duplicados antes de un alta o una importación (misma identificación, o mismo nombre y fecha) | R09, R11 | Alta |
| RF-11 | Leer el RFID con bastón lector y abrir la ficha del animal | R06, R07, R09, R10 | Alta |
| RF-12 | Registrar en equinos el microchip, la Libreta Sanitaria o Pasaporte y la reseña (pelaje y marcas) | R06, R11 | Alta |
| RF-13 | Guardar el historial de identificaciones (caravana, RFID, microchip, tatuaje, número de registro) con fecha de alta y de baja de cada una: si se reidentifica, el animal conserva su historia | R09 | Alta |
| RF-14 | Dar de baja lógica por venta, muerte o descarte, con fecha y motivo | R09; R04 solo por venta | Alta |
| RF-15 | Avisar el plazo para declarar ante SENASA las caravanas aplicadas | R09 | Media |
| RF-16 | Mostrar la ficha completa del animal según los permisos de quien la consulta | Roles con acceso a Animales | Alta |
| RF-17 | Buscar animales por cualquier identificación, nombre, raza, categoría o potrero | Roles con acceso a Animales | Media |

Categorías por especie: bovinos (ternero, vaquillona, novillo, vaca, toro), ovinos (cordero, borrega, oveja, carnero) y equinos (potrillo, potranca, yegua, padrillo). Son un catálogo editable.

### 4.3 Genealogía y genética

| ID | El sistema deberá… | Rol | Prioridad |
| --- | --- | --- | --- |
| RF-18 | Vincular cada animal con su padre y su madre, indicando la certeza del vínculo: verificado por ADN, declarado o desconocido. En TE, la madre genética es la donante, no la receptora | R11 | Alta |
| RF-19 | Vincular cada clon con su donante genético y mostrar como genealogía del clon la del donante | R11, R12 | Alta |
| RF-20 | Mostrar el árbol genealógico hasta 5 generaciones, marcando los clones y los vínculos no verificados | R11, R01 | Alta |
| RF-21 | Calcular el coeficiente de consanguinidad, tratando a un clon y su donante como el mismo individuo genético | R11 | Alta |
| RF-22 | Calcular la composición racial de una cruza a partir de la de sus padres | R11 | Alta |
| RF-23 | Importar DEP y precisión por característica, con fecha y fuente, sin pisar evaluaciones anteriores | R11 | Media |
| RF-24 | Registrar muestras de ADN y su resultado: filiación verificada, declarada o excluida; identidad clon–donante confirmada o rechazada | R11 | Alta |
| RF-25 | Guardar el número de registro genealógico (HBA, Stud Book u otro) y el estado de la inscripción, incluido si ese registro acepta clones | R11 | Alta |
| RF-26 | Marcar portadores de defectos genéticos conocidos y avisar al planificar un cruce entre dos portadores del mismo defecto | R11, R06 | Media |

### 4.4 Reproducción y cruzamientos

| ID | El sistema deberá… | Rol | Prioridad |
| --- | --- | --- | --- |
| RF-27 | Armar planes de cruzamiento macho × hembra con la consanguinidad y la composición racial esperadas de la cría, y advertir si superan el umbral | R11 | Alta |
| RF-28 | Enviar el plan a aprobación de la gerencia | R02, R01 | Media |
| RF-29 | Registrar servicios: monta natural (toro, carnero o padrillo, y fechas), inseminación (pajuela, técnico, fecha y hora), TE (donante, receptora, embrión) y FIV (ovocitos, semen, embriones obtenidos) | R07, R09 | Alta |
| RF-30 | Registrar celos y protocolos de sincronización e IATF | R06, R07 | Media |
| RF-31 | Registrar diagnósticos de preñez y calcular la fecha probable de parto según la gestación de cada especie (aprox. 283 días en bovinos, 150 en ovinos y 340 en equinos) | R06 | Alta |
| RF-32 | Registrar el parto, incluso múltiple, y crear la ficha de cada cría con sus progenitores vinculados; en bovinos, marcar posible freemartinismo en la hembra melliza de un macho | R09, R06 | Alta |
| RF-33 | Registrar el examen de aptitud reproductiva de toros, carneros y padrillos, con su vigencia | R06 | Media |
| RF-34 | Calcular el porcentaje de preñez por reproductor macho, por técnico y por protocolo | R11, R02 | Media |

### 4.5 Clonación

| ID | El sistema deberá… | Rol | Prioridad |
| --- | --- | --- | --- |
| RF-35 | Crear un proyecto de clonación: donante (propio o de un cliente), motivo, cantidad máxima de clones y autorización firmada del titular del donante | R12; R04 para clientes | Alta |
| RF-36 | Enviar el proyecto a aprobación de la gerencia | R01, R02 | Alta |
| RF-37 | Seguir el proyecto por etapas en orden fijo: autorización → biopsia → línea celular → transferencia nuclear → transferencia a receptora → gestación → nacimiento → verificación por ADN → cierre. Cada etapa se habilita solo cuando la anterior está completa | R12 | Alta |
| RF-38 | Registrar la biopsia del donante: fecha, tejido, veterinario y código de muestra | R06 | Alta |
| RF-39 | Registrar la línea celular: código, donante, pasajes, controles de calidad, fecha de criopreservación y posición en el tanque | R08, R12 | Alta |
| RF-40 | Registrar lotes de ovocitos: origen, cantidad, fecha y resultado de la maduración | R08 | Alta |
| RF-41 | Registrar cada sesión de transferencia nuclear: línea celular y lote de ovocitos usados, versión del protocolo aplicado, embriones reconstruidos, activados y blastocistos obtenidos | R08, R12 | Alta |
| RF-42 | Registrar la transferencia de cada embrión clonado a una receptora | R07 | Alta |
| RF-43 | Seguir la gestación de cada receptora: ecografías, pérdidas, signos de cría de tamaño excesivo y fecha probable de parto | R06 | Alta |
| RF-44 | Registrar el nacimiento del clon: crea su ficha con origen "clon", donante, receptora y lote de ovocitos, en estado "pendiente de verificación" | R06, R09 | Alta |
| RF-45 | Registrar el seguimiento neonatal del clon: toma de calostro, controles, tratamientos y peso diario | R06 | Alta |
| RF-46 | Calcular la eficiencia por línea celular, sesión y proyecto: ovocitos → embriones → preñeces → nacidos vivos | R12, R02 | Media |
| RF-47 | Registrar el costo de cada etapa y mostrar a finanzas solo el total del proyecto | R12, R03 | Media |
| RF-48 | Informar al cliente la etapa y las fechas de su proyecto, sin datos de laboratorio | R04 | Media |
| RF-49 | Cerrar el proyecto con su resultado (clones verificados frente a los buscados), costo total y observaciones | R12, R02 | Media |
| RF-50 | Administrar los protocolos de laboratorio con número de versión y fecha de vigencia | R12 | Media |

### 4.6 Banco genético

| ID | El sistema deberá… | Rol | Prioridad |
| --- | --- | --- | --- |
| RF-51 | Llevar el inventario de pajuelas, embriones y líneas celulares por tanque, canastilla y posición, con una etiqueta QR por vial o pajuela | R07, R08 | Alta |
| RF-52 | Descontar la dosis o la alícuota al usarla en un servicio, una TE o una sesión de clonación | R07, R08 | Alta |
| RF-53 | Registrar la recarga de nitrógeno y el control de nivel y temperatura de cada tanque, y avisar a compras cuando toca recargar o hay un desvío | R07, R08 (R05 recibe el aviso) | Alta |
| RF-54 | Registrar compras y ventas de material genético con su certificado | R11; R04 solo ventas | Media |
| RF-55 | Seguir cada lote de semen, embrión o línea celular hasta las hembras servidas y las crías nacidas, y listar los afectados si el donante resulta portador o enfermo | R11 | Media |

**Instalaciones físicas (versión 2.1)**

| ID | El sistema deberá… | Rol | Prioridad |
| --- | --- | --- | --- |
| RF-88 | Registrar las instalaciones donde se trabaja y se conserva el material genético (laboratorio, sala de tanques, establos), cada una con el rango de temperatura ambiente que fija el veterinario | R06, R13 | Alta |
| RF-89 | Registrar las lecturas de temperatura ambiente de cada instalación (carga manual o planilla importada) y avisar con alerta crítica si salen del rango | R07, R08, R09 | Alta |

### 4.7 Sanidad

| ID | El sistema deberá… | Rol | Prioridad |
| --- | --- | --- | --- |
| RF-56 | Armar el plan sanitario anual por especie y categoría, con los controles propios de cada especie (por ejemplo, la revisación de carneros antes del servicio) | R06 | Alta |
| RF-57 | Registrar tratamientos individuales o por lote: producto, dosis, lote del producto, veterinario y período de retiro | R06 | Alta |
| RF-58 | Controlar en equinos el AIE y las vacunas obligatorias, e impedir un traslado si están vencidos | R06 | Alta |
| RF-59 | Avisar vencimientos sanitarios con anticipación configurable | R06, R09 | Alta |
| RF-60 | Adjuntar certificados y documentos a la ficha del animal | R06 | Media |
| RF-61 | Marcar de por vida como "no apto para faena" al equino tratado con un producto excluido del consumo humano | R06 | Media |
| RF-62 | Registrar la cuarentena de los animales que ingresan, con controles y fecha de salida | R06 | Media |
| RF-63 | Registrar la mortandad con causa y necropsia, y resumirla por categoría y período | R06, R09 | Media |

### 4.8 Campo y potreros

| ID | El sistema deberá… | Rol | Prioridad |
| --- | --- | --- | --- |
| RF-64 | Registrar potreros (superficie, pastura, capacidad) y la ubicación actual de cada animal | R13, R09 | Alta |
| RF-65 | Registrar movimientos entre potreros y establecimientos, con el DT-e si sale del campo | R09 | Alta |
| RF-66 | Registrar pesadas y mediciones con fecha | R09, R10 | Alta |
| RF-67 | Cargar sin conexión desde el celular y sincronizar después, avisando los conflictos | R09, R10 | Alta |
| RF-68 | Abrir una sesión de manga: elegir las acciones (pesar, vacunar, diagnosticar) y aplicarlas animal por animal leyendo el RFID | R09, R10 | Media |
| RF-69 | Reportar novedades de campo con foto (animal enfermo, alambrado roto, falta de agua); el encargado las valida o las deriva | R10, R09 | Media |
| RF-70 | Asignar tareas diarias por persona y marcarlas como hechas | R09 | Baja |
| RF-71 | Registrar el mantenimiento de mangas, corrales, aguadas y tanques, con fecha y responsable | R09, R13 | Baja |

**Alimentación (versión 3.1)**

| ID | El sistema deberá… | Rol | Prioridad |
| --- | --- | --- | --- |
| RF-97 | Registrar la alimentación de cada animal: fecha, tipo (pastura, suplemento, balanceado o reserva), alimento, cantidad en kg y potrero. Cada ración es un registro aparte con el id del animal, igual que un traslado | R09, R10, R13 | Alta |
| RF-98 | Mostrar en la ficha de cada animal su historial combinado de traslados y alimentación, ordenado por fecha, buscando su id en cada colección | Roles con acceso a Animales | Alta |

### 4.9 Comercial

| ID | El sistema deberá… | Rol | Prioridad |
| --- | --- | --- | --- |
| RF-72 | Administrar clientes, proveedores, consignatarios y laboratorios | R04; R05 solo proveedores | Alta |
| RF-73 | Publicar un catálogo de reproductores en venta (lado cliente) con datos públicos, fotos, filtros por categoría y color, y un botón de consulta | R04 | Alta |
| RF-74 | Gestionar remates: lotes, precio base y resultado | R04 | Media |
| RF-75 | Registrar ventas: cambia el titular, da de baja el animal y genera el comprobante | R04 | Alta |
| RF-76 | Gestionar el servicio de clonación a terceros: presupuesto, contrato con la cantidad máxima de clones y el uso permitido del material celular, autorización del titular y entrega del clon | R04 | Media |
| RF-77 | Generar la ficha de venta en PDF con pedigrí, DEP y sanidad; no emitirla como definitiva si hay un conflicto de filiación abierto | R04 | Media |

### 4.10 Finanzas

| ID | El sistema deberá… | Rol | Prioridad |
| --- | --- | --- | --- |
| RF-78 | Registrar ingresos y egresos por categoría y centro de costo | R03 | Alta |
| RF-79 | Calcular el costo por animal, por lote y por proyecto de clonación, sin mostrar datos genéticos | R03 | Media |
| RF-80 | Llevar cuentas corrientes de clientes y proveedores | R03 | Alta |
| RF-81 | Exportar movimientos al sistema contable | R03 | Baja |

### 4.11 Informes y datos

| ID | El sistema deberá… | Rol | Prioridad |
| --- | --- | --- | --- |
| RF-82 | Mostrar el tablero gerencial: stock por especie, raza, categoría y origen; preñez; nacimientos; mortandad; proyectos y eficiencia de clonación; ventas y costos | R01, R02 | Alta |
| RF-83 | Exportar informes a PDF y Excel, respetando los permisos de quien exporta | Roles con acceso a Informes | Media |
| RF-84 | Ordenar reproductores por DEP y por desempeño de su progenie | R11, R01 | Media |
| RF-85 | Exportar los archivos para SENASA, SRA y asociaciones | R11, R14 | Alta |
| RF-86 | Ofrecer "Descargar CSV" en cada listado: solo las filas y columnas que el rol puede ver, en UTF-8 con punto y coma; cada descarga queda auditada | Roles con acceso al listado | Media |
| RF-87 | Importar planillas CSV con vista previa y errores por fila, sin duplicar registros si se repite la importación | R11, R14 | Media |

| ID | El sistema deberá… | Rol | Prioridad |
| --- | --- | --- | --- |
| RF-96 | Exportar cualquier colección JSON a planilla (.xlsx o .csv) aplanando los datos anidados: una columna por campo y una fila por cada elemento de una lista (por ejemplo, una fila por DEP), respetando lo que el rol puede ver | Roles con acceso al listado | Alta |

### 4.12 Recursos humanos

| ID | El sistema deberá… | Rol | Prioridad |
| --- | --- | --- | --- |
| RF-90 | Llevar el legajo de cada empleado: rol, área, contacto, fecha de ingreso y usuario del sistema vinculado | R02 | Alta |
| RF-91 | Registrar la asistencia diaria del personal | R02, R09 | Media |
| RF-92 | Asignar tareas por persona y día, y marcarlas como hechas (amplía RF-70) | R02, R09 | Media |
| RF-93 | Registrar las capacitaciones de cada empleado (manejo de nitrógeno, inseminación, uso del sistema) con su vencimiento | R02 | Media |
| RF-94 | Pedir al administrador del sistema el alta o la baja del usuario cuando entra o se va un empleado | R02 (R14 la ejecuta) | Alta |

La liquidación de sueldos sigue fuera de alcance.

### 4.13 Criterios de aceptación

Cada criterio dice cuándo se cumple el requisito y qué caso tiene que rechazar el sistema para aprobar la prueba.

| RF | Se cumple si… | Caso que debe rechazarse |
| --- | --- | --- |
| RF-08 | El animal se guarda solo con los datos obligatorios de su especie (bovino: caravana + RFID; ovino: caravana; equino: microchip) y un color que admita su raza (RN-35), con identificación única (RN-04), y aparece al buscarlo por caravana o RFID | Cargar un bovino con una caravana que ya tiene otro animal activo: no lo guarda y avisa que está registrada |
| RF-13 | Dos animales que usaron la misma caravana en épocas distintas mantienen historiales separados | Reutilizar una caravana dada de baja: no lo permite (RN-04) |
| RF-18 | El animal queda con padre macho y madre hembra de su especie, nacidos antes que él (RN-02), sin ciclos (RN-03); en TE figura la donante | Asignar como padre de un ternero a una vaca o a un carnero: rechaza el vínculo y dice qué regla falla |
| RF-21 | El coeficiente coincide con casos calculados a mano: padres sin ancestros comunes, 0 %; hijo de primos hermanos, 6,25 %; hijo de medios hermanos, 12,5 %; y trata a un clon igual que a su donante (RN-09) | Cruzar un clon macho con una hija de su donante: no puede informar 0 %; debe dar 25 % y frenar el plan hasta que lo apruebe la gerencia (RN-05) |
| RF-37 | Las etapas del proyecto se registran en orden y cada una muestra fecha y responsable | Registrar una sesión de transferencia nuclear en un proyecto sin biopsia aprobada: no la guarda (RN-23) |
| RF-44 | El nacimiento crea la ficha con origen "clon", donante, receptora y lote de ovocitos, en "pendiente de verificación" (RN-12), con el sexo y la especie del donante (RN-08), sin la receptora en la genealogía (RN-10) | Registrar un clon hembra de un donante macho, o un clon sin donante: no guarda el nacimiento |
| RF-58 | El traslado de un equino solo se registra con AIE negativo y vacunas vigentes (RN-17), y el sistema dice qué falta | Trasladar un equino con el AIE vencido: bloquea el traslado y avisa que falta el AIE |
| RF-75 | La venta cambia el titular y da de baja el animal en una sola operación | Vender con destino a faena un animal en período de retiro: no lo permite (RN-18) |
| RF-86 | El CSV trae solo las columnas del rol y abre en Excel con tildes y eñes | Un usuario de finanzas pide el CSV de genealogía, aun escribiendo la dirección a mano: acceso denegado (RN-19) |

**Criterios agregados en la versión 3.0**

| RF | Se cumple si… | Caso que debe rechazarse |
| --- | --- | --- |
| RF-89 | Una lectura fuera del rango de la instalación muestra la alerta crítica con ícono y la palabra "Crítico" | Cargar una temperatura sin instalación o sin fecha: no la guarda |
| RF-90 | El legajo queda con rol, área e ingreso, y se vincula con su usuario | Dar de alta un empleado con un rol que no existe: no lo guarda (RN-33) |
| RF-95 | El administrador general ve todos los módulos y abre los 8 documentos sin salir del sistema | El administrador general intenta modificar un animal o un documento: el sistema no lo permite (RN-34) |
| RF-96 | Exportar `animales` da una hoja por lista (Animales, DEP, Pesadas) con el id del animal en cada fila, en UTF-8 con punto y coma | Un usuario de finanzas exporta animales: la planilla no trae hojas de genética (RN-19) |
| RNF-29 | Guardar un animal con un `padre.id` que no existe se rechaza y dice qué id falla | Cortar la luz en medio de un guardado: el documento queda como estaba antes, nunca a medias |
| RNF-32 | Dos usuarios abren el mismo animal; el segundo que guarda recibe un aviso de que cambió | Que el segundo guardado pise al primero sin avisar |

**Criterios agregados en la versión 3.1**

| RF | Se cumple si… | Caso que debe rechazarse |
| --- | --- | --- |
| RF-08 (color) | El animal se guarda con uno de los colores que admite su raza en el catálogo de especies (RN-35) | Cargar un Angus sin color, o con un color que la raza no admite (por ejemplo, "overo"): no lo guarda y muestra los colores permitidos |
| RF-97 | Tres raciones cargadas a un mismo animal quedan como tres registros, cada uno con su id y el mismo `animal_id` (RN-32, RN-36) | Cargar una ración para un animal que no existe, o con 0 kg: no la guarda y dice qué dato falla (RN-33) |
| RF-98 | El historial de un animal muestra juntos sus traslados y sus raciones, ordenados por fecha | Que el historial de un animal muestre registros de otro animal |

**Criterios agregados en la versión 3.2**

| RF | Se cumple si… | Caso que debe rechazarse |
| --- | --- | --- |
| RF-02 (R14) | Con la cuenta del R14 bloqueada, el R01 la desbloquea desde el sistema y queda en la auditoría (RN-37) | Que el R14 bloqueado se desbloquee solo con el tiempo, o que lo desbloquee otro rol, por ejemplo el R02 |
| RF-99 | Con la autorización del propietario cargada, el script desbloquea la cuenta o le asigna una clave provisoria, y deja en la auditoría quién pidió, quién autorizó y quién hizo (RN-38) | Correr el script sin los datos de la autorización, o sobre la cuenta de un rol que no sea el R01 ni el R14: no cambia nada y avisa |
| RF-03 (clave provisoria) | Al entrar con una clave provisoria, el sistema pide una clave nueva antes de mostrar cualquier pantalla (RN-39) | Llegar a la pantalla de inicio sin haber cambiado la clave provisoria |

## 5. Requisitos no funcionales

Dicen cómo tiene que comportarse el sistema. Los valores son una propuesta a validar con la cabaña.

| ID | Tipo | Requisito |
| --- | --- | --- |
| RNF-01 | Seguridad | Las contraseñas se guardan con hash (`password_hash`), nunca en texto |
| RNF-02 | Seguridad | Doble factor para los niveles N3-C, N4, N5 y N6 |
| RNF-03 | Seguridad | Toda la comunicación va por HTTPS |
| RNF-04 | Seguridad | Todo dato que llega del usuario se valida antes de usarlo para buscar, elegir un documento o armar el nombre de un archivo, para evitar inyecciones y que alguien lea archivos que no le corresponden |
| RNF-05 | Seguridad | Toda validación se repite en el servidor y todo dato mostrado se escapa, para evitar XSS |
| RNF-06 | Seguridad | Los datos genéticos y de clonación no aparecen en exportaciones ni informes de roles sin permiso |
| RNF-07 | Seguridad | La sesión vence a los 30 minutos sin uso |
| RNF-08 | Seguridad | Los errores internos no se muestran al usuario: se guardan en un log del servidor |
| RNF-09 | Seguridad | La carpeta con los archivos JSON de la base queda fuera de la parte pública del hosting, no se sube al repositorio y no se comparte con ninguna IA |
| RNF-10 | Auditoría | Toda alta, cambio, baja y consulta de datos confidenciales queda en el registro de actividad |
| RNF-11 | Privacidad | Los datos personales de clientes y empleados se tratan según la Ley 25.326 |
| RNF-12 | Disponibilidad | El sistema web está disponible el 99 % del tiempo |
| RNF-13 | Conectividad | La carga de campo funciona sin señal al menos 7 días y sincroniza sin perder ni duplicar registros |
| RNF-14 | Rendimiento | Una ficha abre en menos de 2 segundos con 20.000 animales cargados |
| RNF-15 | Rendimiento | El árbol de 5 generaciones y la consanguinidad de un animal se calculan en menos de 3 segundos |
| RNF-16 | Rendimiento | Los listados se paginan; el recálculo de todo el plantel y los informes grandes corren de noche por cron, por los límites del hosting compartido |
| RNF-17 | Usabilidad | Pantallas de campo con botones grandes y pocos pasos, para usar con guantes y al sol |
| RNF-18 | Usabilidad | Interfaz en español de Argentina, responsive para celular, tablet y PC |
| RNF-19 | Usabilidad | Letra ajustable, buen contraste y mensajes de error que dicen qué pasó y qué hacer |
| RNF-20 | Compatibilidad | Funciona en Chrome, Edge, Firefox y Safari actuales, y en celulares Android |
| RNF-21 | Respaldo | Copia diaria fuera del servidor principal: se pierden como máximo 24 horas de datos y se recupera en menos de 8 horas; la restauración se prueba cada mes |
| RNF-22 | Retención | El historial de cada animal se conserva toda su vida y 10 años después |
| RNF-23 | Mantenibilidad | Arquitectura en capas: presentación, lógica, acceso a datos y datos |
| RNF-24 | Mantenibilidad | Código versionado en Git y un entorno de prueba separado del de producción |
| RNF-25 | Escalabilidad | Agregar una especie, raza o técnica reproductiva se hace desde configuración, sin programar |
| RNF-26 | Interoperabilidad | Exporta e importa en CSV (UTF-8, punto y coma) y JSON, con formatos documentados |
| RNF-27 | Seguridad | En los CSV, las celdas que empiezan con = + - @ se neutralizan para que no se ejecuten como fórmula al abrirlas |

**Agregados en las versiones 2.1 y 3.0**

| ID | Tipo | Requisito |
| --- | --- | --- |
| RNF-28 | Usabilidad | Identidad visual del Prototipo: bordó suave (Angus colorado) y crema, tonos suaves y bien distintos entre sí, y logo SIGEC. Cada estado lleva color pastel, ícono y palabra (Correcto, Pendiente, Atención, Crítico), para que se entienda sin depender del color |
| RNF-29 | Integridad | Como la base no tiene claves foráneas, cada escritura valida que los id referidos existan (padre, madre, donante, cliente) y guarda el documento completo de una vez, para no dejar un JSON a medias si se corta |
| RNF-30 | Entrega | El software arranca desde `index.html`, funciona en el navegador y es responsive |
| RNF-31 | Usabilidad | Diseño con el número de oro (1,618): contenido y panel lateral en proporción 1,618 a 1, escala de letra 13, 21, 34 y 55 px, espacios de 8, 13, 21 y 34 px, y fotos en rectángulo áureo |
| RNF-32 | Integridad | Dos usuarios que guardan el mismo documento a la vez no se pisan: el archivo se bloquea mientras se escribe y, si el documento cambió desde que se abrió, el sistema avisa en vez de sobrescribir |
| RNF-33 | Documentación | Cada cambio del sistema en producción queda registrado con quién lo pidió, quién lo aprobó y quién lo hizo, y cada documento del proyecto lleva número de versión |

En una base JSON, RNF-04 se cumple validando todo dato del usuario antes de usarlo en una búsqueda, una ruta de archivo o un id de documento.

## 6. Datos a registrar: colecciones JSON

La base es no relacional: los datos se guardan como **documentos JSON agrupados en colecciones**. El centro es la colección `animales`: cada animal es un documento que lleva adentro sus identificaciones, su ADN, sus DEP, sus pesadas y su sanidad. Las demás colecciones lo apuntan guardando su id. Los campos, sus tipos y sus valores permitidos van en el Diccionario de Datos.

Un documento completo de ejemplo, el de Capitán 512, está en el Prototipo, sección 7.2. Las colecciones se exportan a planilla aplanando los datos (RF-96).

&#91;embedded content: entidades principales del SIGEC y sus relaciones por ID\]

La flecha sobre animales indica que padre, madre y donante genético son otros documentos de la misma colección. Las colecciones de la derecha repiten el id del animal en cada registro, como pidió la cátedra para los movimientos y la alimentación. Las líneas unen cada colección con animales por `animal_id`, y la banda de abajo agrupa las colecciones de gestión.

| Colección | Un documento es… | Lleva adentro (embebido) | Apunta a (por id) |
| --- | --- | --- | --- |
| `especies` | Una especie | Sus razas (con color), días de gestación, identificación obligatoria, categorías | — |
| `establecimientos` | Un campo | RENSPA, localidad y sus potreros (superficie, pastura, capacidad) | — |
| `animales` | Un animal | Identificaciones con alta y baja, muestras de ADN, DEP, pesadas, eventos sanitarios, defectos, registro genealógico | Especie y raza, potrero, padre, madre, donante genético |
| `movimientos` | Un traslado | Fecha, motivo, número de DT-e | Animal, potrero de origen y de destino |
| `alimentacion` | Una ración dada a un animal | Fecha, tipo, alimento y cantidad en kg | Animal, potrero, usuario que la cargó |
| `planes_cruzamiento` | Un plan | Consanguinidad y composición esperadas, estado | Macho, hembra, genetista, aprobador |
| `servicios` | Un servicio | Tipo (natural, IA, TE, FIV), fecha y hora, diagnóstico de preñez y parto | Hembra, macho, receptora, pajuela o embrión, plan, técnico, crías nacidas |
| `proyectos_clonacion` | Un proyecto | Autorización, etapas con costo, sesiones de transferencia nuclear, embriones y resultados | Donante, cliente, protocolo, aprobador |
| `protocolos` | Un protocolo de laboratorio | Nombre, versión, vigente desde | — |
| `tanques` | Un tanque de nitrógeno | Recargas, controles de nivel y su contenido: pajuelas, embriones y líneas celulares por canastilla y posición, con QR y stock | Instalación; animal donante de cada ítem |
| `instalaciones` | Un laboratorio, sala o establo | Rango de temperatura y sus lecturas | — |
| `tareas` | Una tarea o novedad de campo | Tipo, foto, estado, fecha de cumplimiento | Empleado, animal o potrero |
| `clientes` | Un cliente | CUIT, contacto y sus consultas del catálogo | — |
| `proveedores` | Un proveedor | CUIT, contacto, rubro | — |
| `ventas` | Una venta o remate | Ítems vendidos, precios, pagos, comprobante | Cliente, animales o ítems del banco |
| `finanzas` | Un ingreso o egreso | Categoría, centro de costo, importe, comprobante | Venta, compra o proyecto que lo originó |
| `personal` | Un empleado | Legajo, asistencia, capacitaciones | Usuario |
| `usuarios` | Una cuenta | Usuario, contraseña con hash, activo, vencimiento | Rol, empleado |
| `roles` | Un rol | Nivel y permiso por módulo (T, E, L, A, P, C, N) | — |
| `documentos` | Un documento del proyecto | Nombre, versión, fecha, archivo | Usuario que lo publicó |
| `auditoria` | Una acción registrada | Colección, documento, acción, valor anterior y nuevo, fecha y hora, IP | Usuario |

Qué va adentro y qué va aparte: lo que pertenece a un solo animal y se consulta con su ficha va **embebido** (ADN, DEP, pesadas). Lo que se repite en el tiempo y vincula a varios documentos va en su **propia colección**, guardando el id del animal en cada registro (movimientos, alimentación, servicios, ventas).

## 7. Reglas de negocio

Son las condiciones que el sistema hace cumplir siempre, aunque el usuario intente otra cosa.

| ID | Regla |
| --- | --- |
| RN-01 | Cada usuario tiene un solo rol. El permiso se controla en el servidor en cada acción; ocultar un botón no alcanza |
| RN-02 | El padre es macho y la madre es hembra, de la misma especie que la cría y nacidos antes que ella |
| RN-03 | Un animal no puede ser su propio ancestro: se rechaza cualquier vínculo que forme un ciclo en el árbol |
| RN-04 | Cada identificación activa (caravana, RFID, microchip) es única; una caravana dada de baja no se reutiliza |
| RN-05 | Si la consanguinidad esperada de un cruzamiento supera el umbral (propuesta: 6,25 %, la de cruzar primos hermanos), el sistema avisa y el plan necesita aprobación de la gerencia con justificación |
| RN-06 | En TE la madre genética es la donante. La receptora se registra en reproducción, pero no entra en la genealogía |
| RN-07 | Un clon no tiene padre ni madre propios: su genealogía es la de su donante genético, que es obligatorio |
| RN-08 | El clon tiene el mismo sexo, especie y composición racial que su donante; si no coinciden, no se registra |
| RN-09 | Para la consanguinidad, un clon y su donante son el mismo individuo genético: cruzar un clon con una hija de su donante equivale a cruzar padre con hija |
| RN-10 | La receptora y el lote de ovocitos de un clon se registran por trazabilidad, pero no entran en la genealogía |
| RN-11 | No se inicia un proyecto de clonación sin autorización escrita del titular del donante y aprobación de la gerencia |
| RN-12 | Un clon nace "pendiente de verificación" y pasa a "clon verificado" solo cuando el ADN confirma su identidad con el donante; si no coincide, se bloquea y se avisa al biotecnólogo |
| RN-13 | Un clon solo se presenta a un registro genealógico si ese registro acepta clones; el estado se guarda por registro |
| RN-14 | Los datos de laboratorio de clonación son confidenciales: solo los ven los roles con T, E, L o A en Clonación, y cada consulta queda auditada |
| RN-15 | La filiación pasa a "verificada" solo con un ADN compatible; si lo excluye, se desvincula ese progenitor y se avisa al genetista |
| RN-16 | Una dosis, embrión o alícuota descontada del banco no vuelve al stock, salvo anulación auditada |
| RN-17 | No se registra el traslado de un equino sin AIE y vacunas vigentes |
| RN-18 | Un animal en período de retiro por tratamiento no puede venderse con destino a faena |
| RN-19 | Finanzas ve importes y comprobantes, nunca genealogía, DEP, ADN ni datos de clonación |
| RN-20 | Toda cría o clon nace "pendiente de identificar" hasta que se le aplica la caravana o el microchip |
| RN-21 | Ningún registro genético, sanitario o de clonación se borra: solo baja lógica con motivo |
| RN-22 | Un animal que ingresa marcado como "editado genéticamente" no se registra sin la constancia de la consulta ante la CONABIA |
| RN-23 | Una etapa de clonación no se registra si la anterior no está completa |
| RN-24 | Un padre o una madre desconocidos se guardan como "desconocido", nunca como un animal ficticio |
| RN-25 | Una fecha estimada se muestra siempre como estimada y no se usa para validar edades mínimas |
| RN-26 | La ficha de venta no se emite como definitiva si hay un conflicto de filiación abierto |
| RN-27 | Un equino marcado "no apto para faena" conserva la marca toda su vida |
| RN-28 | Modificar un CSV descargado no cambia el sistema; solo una importación validada y confirmada lo hace |
| RN-29 | Un proyecto no supera la cantidad máxima de clones del contrato sin una nueva autorización del titular |
| RN-30 | El administrador del sistema maneja usuarios y copias, pero no ve finanzas ni datos de clonación en pantalla |

**Agregadas en la versión 3.0 (base JSON)**

| ID | Regla |
| --- | --- |
| RN-31 | Cada documento tiene un id único que nunca se repite ni se reutiliza. Un cliente o un animal se carga una sola vez: el sistema rechaza una segunda alta con el mismo CUIT o la misma identificación activa |
| RN-32 | Los registros que se repiten en el tiempo (movimientos, alimentación, servicios, ventas) guardan el id del animal en cada registro; el historial de un animal se arma buscando ese id |
| RN-33 | Antes de guardar un documento que apunta a otro (padre, madre, donante, cliente, potrero), se verifica que ese id exista y esté activo |
| RN-34 | El administrador general (R15) ve los documentos del proyecto, pero no los modifica; solo el analista publica una versión nueva |

**Agregadas en la versión 3.1**

| ID | Regla |
| --- | --- |
| RN-35 | El color de un animal es obligatorio y tiene que ser uno de los colores que su raza admite en el catálogo de especies (en Angus, colorado o negro) |
| RN-36 | Cada registro de alimentación es de un solo animal y guarda su id. Una ración nueva es siempre un registro nuevo y nunca pisa a la anterior; uno mal cargado se da de baja lógica |

**Agregadas en la versión 3.2 (recuperación de acceso)**

| ID | Regla |
| --- | --- |
| RN-37 | La cuenta del R14 bloqueada nunca se desbloquea sola con el tiempo: solo la desbloquea el R01 desde el sistema, y queda en la auditoría |
| RN-38 | La recuperación de acceso por fuera del sistema (RF-99) es solo para las cuentas del R01 y del R14. La hace solo el desarrollador, con acceso al hosting y autorización del propietario, y queda registrada con quién la pidió, quién la autorizó y quién la hizo (RNF-33) |
| RN-39 | Una clave provisoria obliga a cambiarla en el primer ingreso: hasta que el usuario pone una clave nueva, no entra a ninguna pantalla. Así ni el desarrollador conoce la clave final |

## 8. Riesgos

Los dos riesgos mayores son un histórico con genealogías mal cargadas y que el personal de campo no adopte el sistema.

| Riesgo | Impacto | Cómo se mitiga |
| --- | --- | --- |
| Histórico en cuadernos y planillas con errores y duplicados | Genealogías falsas que arruinan la consanguinidad | Importación con vista previa (RF-87), aviso de duplicados (RF-10) y certeza de cada vínculo (RF-18) |
| El personal de campo no usa la app | Datos incompletos y vuelta al papel | Pantallas de manga simples (RF-68, RNF-17), carga sin señal (RF-67) y capacitación corta |
| Pérdida de datos genéticos | Se pierde el activo más valioso de la cabaña | Copia diaria externa con restauración probada (RNF-21) y solo baja lógica (RN-21) |
| Archivos JSON que se cortan a medias o se pisan | Documentos rotos o datos perdidos | Escritura completa de una vez (RNF-29), bloqueo del archivo (RNF-32) y copia diaria (RNF-21) |
| Vínculos rotos entre documentos | Un animal apunta a un padre que no existe | Validación de ids al guardar (RN-33) e informe nocturno de vínculos rotos |
| Hosting compartido lento o caído | El sistema no responde en temporada de servicio | Listados paginados y cálculos nocturnos (RNF-16); migrar a un servidor virtual si crece |
| Confundir clon con hijo del donante | Árbol y consanguinidad erróneos | Relación de donante separada de padre y madre (RN-07, RN-09) y pruebas del criterio de RF-21 |
| Cambios en la normativa de SENASA o de las asociaciones | Trámites o exportaciones inválidos | Reglas configurables por especie (RNF-25) y revisión normativa en cada fase |
| Fuga de datos de clonación o de clientes | Pérdida comercial y legal | Permisos en el servidor (RN-01), doble factor (RNF-02) y auditoría de consultas (RNF-10) |
| Cambios sin registro de quién los pidió | Nadie puede justificar un error ni defender el trabajo hecho | Cada cambio documentado con quién pidió, aprobó e hizo (RNF-33) |
| El R01 o el R14 quedan bloqueados u olvidan su clave | La cabaña se queda sin quién administre los usuarios | El R01 desbloquea al R14 (RN-37) y, como último recurso, el desarrollador recupera el acceso con autorización del propietario y registro en la auditoría (RF-99, RN-38, RN-39) |

## 9. Entrega por fases

El sistema se entrega en cuatro fases, para que el campo tenga datos confiables antes de sumar genética y clonación.

1. **Base:** usuarios y roles, animales e identificación, potreros, movimientos, pesadas, sanidad esencial e importación del histórico (RF-01 a RF-17, RF-56 a RF-67, RF-87, RF-97 a RF-99). Se cumple cuando una jornada de manga se carga sin señal y sincroniza sin perder datos.
2. **Genética y reproducción:** genealogía, consanguinidad, ADN, DEP, servicios, partos y banco genético (RF-18 a RF-34, RF-51 a RF-55, RF-88, RF-89). Se cumple cuando un ciclo de servicio a parto se registra completo y la consanguinidad coincide con los casos de RF-21.
3. **Clonación:** proyectos, etapas, laboratorio, receptoras, nacimientos y verificación (RF-35 a RF-50). Se cumple cuando un proyecto de prueba llega de la autorización al cierre con el clon verificado por ADN.
4. **Gestión:** comercial, finanzas, tablero, novedades, tareas y exportaciones (RF-68 a RF-86, RF-90 a RF-96). Se cumple cuando la gerencia decide con el tablero y se hace una venta con la ficha del sistema.

**Calendario del trabajo práctico**

| Fecha | Entrega |
| --- | --- |
| Martes 17/11/2026 | Los 8 documentos: DERS, Diccionario de Datos, Casos de Uso, Diagrama Entidad-Relación, Arquitectura, Estrategia de Pruebas, Manual de Usuario y Prototipo |
| Miércoles 18/11/2026 | Se sube todo en clase, con el software andando desde `index.html` |
| Semana del 25/11/2026 | Para quien no llegó el 18 |

## 10. Preguntas abiertas para la cabaña

Estos datos solo los puede dar la cabaña y definen valores que hoy son propuestas.

- [ ] ¿Cuántos animales y usuarios tiene hoy, y cuántos espera en tres años? (define el servidor)
- [ ] ¿Qué razas cría y en qué registros las inscribe (HBA, Stud Book, Criollos u otros)?
- [ ] ¿Trabaja con un solo establecimiento o con varios RENSPA?
- [ ] ¿La clonación se hace en un laboratorio propio o contratado?
- [ ] ¿Qué umbral de consanguinidad acepta y quién aprueba las excepciones?
- [ ] ¿Qué lectores RFID y celulares usa el personal, y dónde hay señal en el campo?
- [ ] ¿La declaración ante SENASA se sigue cargando a mano en SIGSA o se busca integrarla?
- [ ] Resuelto en la versión 2.1: el catálogo público y la consulta del cliente van en esta versión; el portal del proyecto de clonación puede quedar para la siguiente.

## 11. Cambios de las versiones 2.1, 3.0, 3.1 y 3.2

La versión 2.1 ajusta el DERS a lo pedido en la clase del prototipo y a las decisiones del [Prototipo](8-Prototipo.md).

| Tema | Versión 2.0 | Versión 2.1 | Dónde |
| --- | --- | --- | --- |
| Base de datos | MySQL relacional; JSON solo para intercambio | Documentos JSON no relacionales vinculados por id | 2.2, 6, RNF-29 |
| Administrador general | R14 sin acceso a finanzas ni clonación | Nuevo rol R15 Administrador general (auditor, solo lectura): lectura de todo más la carpeta de documentos; R14 queda igual | 3.1, 3.3, 3.4, RF-95 |
| Recursos humanos | Solo tareas del personal (RF-70) | Módulo 12: legajos, asistencia, tareas y capacitaciones | 4.12, RF-90 a RF-94 |
| Equipamiento | Tanques y banco genético | Suma instalaciones con temperatura ambiente | 4.6, RF-88 y RF-89 |
| Entrada al sistema | Menú según el rol | Además, cada rol entra directo a su área | RF-04 |
| Lado cliente | Catálogo en prioridad Media, como pregunta abierta | Catálogo obligatorio, prioridad Alta, con filtros y consulta | RF-73, sección 10 |
| Exportación | CSV por listado | Cualquier colección JSON a planilla, aplanada | RF-96 |
| Identidad visual | Sin definir | Paleta suave, semáforo con ícono y palabra, logo | RNF-28 |
| Especies | Bovinos, ovinos y equinos | Sin cambios: el Prototipo arranca mostrando bovinos Angus | 2.4 |

El Anexo A conserva el prompt original de la versión 2.0, que pedía una base SQL.

### 11.1 Por qué no relacional

Una base relacional guarda los datos en tablas fijas unidas por claves y controla sola que los vínculos existan. Una no relacional guarda cada animal como un documento con sus datos adentro, así la ficha se lee de una vez y se exporta fácil a planilla. La contra es que la integridad la controla el programa (RNF-29). Para la versión final se puede volver a una base relacional en finanzas y ventas, donde la integridad pesa más.

### 11.2 Cambios de la versión 3.0

La versión 3.0 hace que todo el DERS hable el mismo idioma que el Prototipo, que pasa a ser el ideal del sistema.

| Tema | Qué cambió | Dónde |
| --- | --- | --- |
| Ideal del sistema | El Prototipo es la base; se fija el orden de los documentos | 2.1 |
| Objetivos | Se suman conservación del material genético, catálogo público e interfaz con el número de oro | 1.2 |
| Identificación | Cada animal tiene un id interno único, distinto de la caravana, para servir a cualquier especie y raza | 2.4 |
| Datos | Las tablas pasan a ser 20 colecciones JSON, con qué va embebido y qué apunta por id; nuevo diagrama | 6 |
| Seguridad | RNF-04 y RNF-09 dejan de hablar de SQL y cuidan los archivos JSON | 5 |
| No funcionales nuevos | Número de oro (RNF-31), archivos que no se pisan (RNF-32) y registro de quién pide cada cambio (RNF-33) | 5 |
| Reglas nuevas | Id único, id del animal en cada registro repetido, validación de ids y documentos solo de lectura para el administrador general | RN-31 a RN-34 |
| Riesgos | Archivos rotos, vínculos rotos y cambios sin registro | 8 |
| Calendario | Fechas de entrega del trabajo práctico | 9 |
| Prompt | Prompt TRAMA para generar el Diccionario de Datos en JSON | Anexo B |

### 11.3 Cambios de la versión 3.1

La versión 3.1, del 05/11/2026, suma tres pedidos de la clase del 04/11 que faltaban en la 3.0.

| Tema | Qué cambió | Dónde |
| --- | --- | --- |
| Color de la raza | El color pasa a ser un dato obligatorio del animal y se valida contra los colores de su raza | RF-08, RN-35, criterios 3.1 |
| Alimentación | Cada ración es un registro aparte con el id del animal, como los traslados, en la colección nueva `alimentacion` | 1.3, 4.8 (RF-97), 6, RN-32, RN-36 |
| Historial combinado | La ficha junta traslados y alimentación buscando el id del animal | RF-98 |
| Colecciones | Pasan de 20 a 21 | 2.2, 6 |
| Entrega por fases | RF-97 y RF-98 entran en la fase 1 | 9 |
| Nombre del R15 | Auditor general pasa a Administrador general (auditor, solo lectura), como lo nombró la cátedra; los permisos no cambian | 3.1, 3.3, 3.4, RF-95, RN-34 |

### 11.4 Cambios de la versión 3.2

La versión 3.2, del 09/11/2026, resuelve qué pasa si se bloquea o se pierde el acceso de las cuentas que administran el sistema. Lo decidió el analista para que la cabaña nunca quede sin administrador y para que toda recuperación quede escrita: quién la pidió, quién la autorizó y quién la hizo.

| Tema | Qué cambió | Dónde |
| --- | --- | --- |
| Bloqueo del R14 | Lo desbloquea el R01 desde el sistema; nunca se desbloquea solo | RF-02, RN-37, 3.3 (N4), 3.4 (columna Usuarios) |
| Recuperación fuera del sistema | Script del desarrollador, con autorización del propietario y auditoría, solo para el R01 y el R14 | RF-99, RN-38 |
| Clave provisoria | Se cambia sí o sí en el primer ingreso | RF-03, RN-39 |
| Criterios y riesgos | Tres criterios nuevos y un riesgo nuevo | 4.13, 8 |
| Números | 99 requisitos funcionales y 39 reglas de negocio | 4, 7 |

## Anexo A. Prompt TRAMA con looping

El documento se armó con la estructura TRAMA (Tema, Rol, Actividad, Meta) vista en clase. El looping va dentro de la Meta: la IA analiza lo que generó contra una lista de control y lo regenera mejorado. Es la forma de trabajar el prompt, no una función del sistema.

```text
T — TEMA
Diseñá el DERS de un sistema web responsive para una cabaña de cruzamiento genético y
clonación de bovinos, ovinos y equinos en Argentina, con carga sin conexión en el campo.
Objetivo central: guardar la estructura genética de cada animal (sexo, padres, herencia,
origen) y relacionar su caravana con su padre, su madre, su donante genético y su ubicación.
Stack: HTML5, PHP y Java, base SQL administrada con phpMyAdmin en hosting compartido.

R — ROL
Actuá como el mejor ingeniero de software y analista de requisitos senior, especialista en
sistemas agropecuarios, genética animal, clonación y trazabilidad ganadera (SENASA, SRA, DEP).

A — ACTIVIDAD
Sectorizá el sistema por las áreas administrativa, gerencial, técnica e ingeniería, con
roles y niveles de permiso (finanzas SIN acceso a genética ni clonación). Definí
participantes, matriz rol × módulo, requisitos funcionales con ID, rol y prioridad,
requisitos no funcionales, datos a cargar con sus relaciones por ID y reglas de negocio.
Agregá lo necesario que no esté en esta lista y generá los vínculos entre módulos.

M — META
Entregá el DERS completo en tablas. Después aplicá LOOPING:
1. Revisá lo generado: ¿están las tres especies y la clonación? ¿cada rol tiene permisos?
   ¿cada requisito tiene un rol? ¿cada tabla se relaciona por ID? ¿hay reglas que impidan
   errores genéticos (ciclos, sexo, especie, clon sin donante, consanguinidad)?
2. Listá lo que falta, sobra o se contradice.
3. Regenerá el documento corregido y marcá qué cambió.
4. Repetí hasta que la lista no encuentre faltantes (máximo 3 vueltas).
5. Terminá con las preguntas que el analista tiene que hacerle a la cabaña.
```

Prompts para seguir iterando en el mismo hilo:

1. "Analizá la matriz de permisos, verificá que ningún rol vea más de lo que su tarea necesita y reconstruila."
2. "Analizá las entidades, verificá que no falte ningún vínculo por ID y reconstruí los campos necesarios."
3. "Regenerá los requisitos considerando estos parámetros nuevos: \[respuestas de la cabaña\]."

## Anexo B. Prompt TRAMA para el Diccionario de Datos (versión 3.0)

Este prompt toma el Prototipo y este DERS para generar el siguiente documento. Mantiene la estructura TRAMA con looping vista en clase.

```text
T — TEMA
Generá el Diccionario de Datos del SIGEC, un sistema web responsive para una
cabaña de cruzamiento genético y clonación (raza de referencia: Angus colorado).
La base es NO relacional: documentos JSON agrupados en colecciones, vinculados
en forma indirecta por id. Te adjunto el Prototipo (el ideal) y el DERS 3.0.

R — ROL
Actuá como el mejor analista de datos y arquitecto de bases no relacionales,
especialista en sistemas agropecuarios, genética animal y trazabilidad (SENASA).

A — ACTIVIDAD
Por cada una de las 20 colecciones de la sección 6 del DERS, definí cada campo
con: nombre, tipo (texto, número, fecha, lógico, lista, objeto), si es
obligatorio, valores permitidos, ejemplo y a qué colección apunta si es un id.
Marcá qué va embebido y qué va aparte. Respetá las reglas RN-01 a RN-34.
Agregá un documento JSON de ejemplo por colección y cómo se aplana a planilla.

M — META
Entregá el diccionario en tablas. Después aplicá LOOPING:
1. Revisá: ¿todas las colecciones tienen _id único? ¿cada id apunta a una
   colección que existe? ¿están los campos que usan las pantallas del Prototipo?
2. Listá lo que falta, sobra o se contradice.
3. Regenerá el diccionario corregido y marcá qué cambió.
4. Repetí hasta que no haya faltantes (máximo 3 vueltas).
```

## Glosario

| Término | Significado |
| --- | --- |
| SIGEC | Sistema Integral de Gestión Genética de Cabaña |
| DERS | Documento de Especificación de Requisitos del Sistema |
| RF / RNF / RN | Requisito funcional / no funcional / regla de negocio |
| Baja lógica | Marcar un registro como inactivo en vez de borrarlo |
| Cabaña | Establecimiento que cría reproductores de pedigrí para vender genética |
| Caravana | Identificación en la oreja del bovino o del ovino; en bovinos, desde 2026 incluye RFID |
| RFID | Identificación por radiofrecuencia: un lector obtiene el código sin tocar al animal |
| RENSPA | Registro Nacional Sanitario de Productores Agropecuarios |
| SIGSA | Sistema Integrado de Gestión de Sanidad Animal de SENASA |
| DT-e | Documento de Tránsito electrónico, para mover animales fuera del campo |
| AIE | Anemia Infecciosa Equina |
| HBA | Herd Book Argentino, registro genealógico de bovinos de pedigrí |
| DEP | Diferencia Esperada entre Progenies: lo que un reproductor transmite a sus crías |
| Consanguinidad | Grado de parentesco entre los padres de un animal |
| Filiación | Relación de un animal con sus progenitores; se verifica por ADN |
| Pajuela | Dosis de semen congelado guardada en nitrógeno líquido |
| IA / IATF | Inseminación artificial / a tiempo fijo, con celo sincronizado |
| TE | Transferencia embrionaria: el embrión de una donante se implanta en una receptora |
| FIV | Fecundación in vitro |
| Clonación (TNCS) | Transferencia nuclear de células somáticas: el núcleo de una célula del donante pasa a un ovocito sin núcleo, y el embrión es genéticamente idéntico al donante |
| Donante genético | Animal del que se toma la biopsia para clonarlo |
| Línea celular | Cultivo de células del donante, criopreservado, que se usa para clonar |
| Receptora | Hembra que gesta el embrión (de TE o de clonación); no aporta genética |
| Período de retiro | Tiempo mínimo después de un tratamiento antes de faenar |
| Freemartinismo | Infertilidad de la ternera melliza de un macho |
| Composición racial | Proporción de cada raza en un animal cruza (por ejemplo, 3/4 Angus · 1/4 Hereford) |

**Términos agregados en la versión 3.0**

| Término | Significado |
| --- | --- |
| Colección | Grupo de documentos del mismo tipo, por ejemplo `animales` |
| Documento JSON | Un registro completo guardado como texto JSON, con sus datos adentro |
| Embebido | Dato que se guarda adentro de otro documento, como los DEP dentro del animal |
| id | Identificador único de un documento; vincula colecciones sin claves foráneas |
| Aplanar | Pasar un JSON con listas a una planilla: una columna por campo y una fila por elemento |
| Número de oro (φ) | 1,618; proporción que el ojo percibe como armoniosa y guía el diseño del sistema |
| Prototipo | Versión de prueba del software que muestra cómo se ve y se navega antes de programarlo |
| Estrategia de pruebas | Documento que dice qué se prueba del prototipo, cómo y qué resultado se espera |
| Clave provisoria | Clave temporal que asigna la recuperación de acceso (RF-99); el usuario la cambia obligatoriamente en su primer ingreso (RN-39) |

## Fuentes

- [Infobae — Identificación electrónica de animales desde 2026](https://www.infobae.com/revista-chacra/2025/11/03/a-partir-de-2026-regira-en-argentina-el-nuevo-sistema-de-identificacion-electronica-de-animales/)
- [DolarHoy — Registro de caravanas en SIGSA (Res. SENASA 841/2025)](https://dolarhoy.com/economia/ganado-con-identificacion-electronica-desde-2026-2025113111357)
- [Bichos de Campo — Dispositivos, SIGSA, RENSPA y trazabilidad de equinos](https://bichosdecampo.com/desde-el-campo-de-cria-al-frigorifico-salio-la-norma-que-explica-como-se-deberan-aplicar-los-dispositivos-de-identificacion-individual-electronica/)
- [ICAR — La identificación animal en Argentina (bovinos y ovinos)](https://www.icar.org/Documents/technical_series/ICAR-Technical-Series-no-15-Santiago-de-Chile/Papotto.pdf)
- [SENASA — Módulo II: Equinos](https://argentina.gob.ar/sites/default/files/modulo_ii-_equinos_actualizado.pdf)
- [SENASA — Documentación para equinos (AIE, LSE, DT-e)](https://www.argentina.gob.ar/sites/default/files/cuadriptico_09-08_0.pdf)
- [Resolución 188/99 — Registros genealógicos de la SRA](https://www.argentina.gob.ar/normativa/nacional/norma-56645/texto)
- [SRA — Verificación de parentesco por ADN](https://www.produccion-animal.com.ar/informacion_tecnica/cabana/10-adn.pdf)
- [INTA / AA Angus — Interpretación y uso de DEP](https://www.produccion-animal.com.ar/informacion_tecnica/raza_angus/60-interpretacion_y_uso_deps.pdf)
- [Manual MSD de Veterinaria — Clonación de animales domésticos](https://www.msdvetmanual.com/es/sistema-reproductivo/clonaci%C3%B3n-de-animales-dom%C3%A9sticos/clonaci%C3%B3n-de-animales-dom%C3%A9sticos)
- [Redalyc — Gestaciones con embriones bovinos clonados por transferencia nuclear](https://www.redalyc.org/pdf/1730/173013330008.pdf)
- [Infocampo — Toros clones: la SRA consulta a las asociaciones sobre su inscripción](https://www.infocampo.com.ar/?p=227774)
- [La Nación — Asociaciones de criadores equinos y la clonación](https://www.lanacion.com.ar/sociedad/el-dato-menos-conocido-y-mas-cuestionado-del-proceso-de-clonacion-de-caballos-nid21052023/)
- [Canal 26 — Caballos editados genéticamente y la postura de la AAP](https://www.canal26.com/planeta/2025/09/09/caballos-del-futuro-revolucionan-el-polo-argentino-animales-modificados-geneticamente-causan-un-gran-debate/)
- [MAGyP — Resolución 24/2026, consulta previa ante la CONABIA](https://www.magyp.gob.ar/sitio/areas/biotecnologia/conabia/_pdf/Resolucion_24-2026.pdf)
- DERS de la clase (carpeta Cabaña): Alvarez, Arregui, Cambre, Casco, Emanuel, Gualtieri, Mesa, Molina, Rosales, Santiago Iglesias y Vera.
