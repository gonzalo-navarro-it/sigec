> Copia en texto del Diccionario de Datos · versión 3.4, 17/11/2026 (la 3.3 sumó `adn.progenitor`, `consultas.codigo_hash`, `documentos.version_documento` y `ventas.items.destino`; la 3.4 suma la acción `ingreso` y el campo `entrada` en `auditoria`). Los diagramas están en el PDF original, en `docs/pdf/`.

# Diccionario de Datos — SIGEC

Nov 4, 2026 · @Gonzalo

El SIGEC guarda sus datos en 21 colecciones de documentos JSON, vinculadas por id. Este diccionario define cada campo: su tipo, si es obligatorio, sus valores permitidos y a qué colección apunta. Sale del Prototipo (el ideal) y del DERS 3.2 (los requisitos). Es el documento 2 de 8.

## 1. Convenciones

Todas las colecciones siguen las mismas reglas de nombres, tipos y formatos, para que cualquier pantalla o programa las lea igual.

### 1.1 Tipos de datos

| Tipo | Qué guarda | Ejemplo |
| --- | --- | --- |
| texto | Letras, números como código, símbolos | `"Capitán 512"` |
| número | Cantidades con o sin decimales (en JSON con punto; en pantalla con coma) | `610`, `0.62` |
| fecha | Texto `aaaa-mm-dd` (en pantalla dd/mm/aaaa) | `"2024-08-14"` |
| fecha y hora | Texto `aaaa-mm-ddThh:mm` | `"2026-11-04T09:30"` |
| lógico | Verdadero o falso | `true` |
| lista | Varios valores o varios objetos | `["colorado", "negro"]` |
| objeto | Un grupo de campos adentro de otro | `{ "fecha": "2024-08-14", "exacta": true }` |
| id | Texto que identifica un documento de otra colección | `"ANI-0103"` |

### 1.2 Reglas

- **Nombres de campos:** en minúscula, sin tildes, con guion bajo (`fecha_probable_parto`).
- **`_id`:** texto con el prefijo de la colección y un número consecutivo (`ANI-0512`). Es único y nunca se reutiliza, aunque el documento se dé de baja (RN-31).
- **Campos que terminan en `_id`:** guardan el id de otro documento y se validan antes de guardar (RN-33).
- **Nada se borra:** los registros se dan de baja lógica con `activo: false` y el motivo (RN-21).
- **Valores permitidos:** se escriben en minúscula y sin tildes (`pendiente_verificacion`); la pantalla los muestra con tildes.

* **Carga sin conexión:** un documento creado en el celular sin señal lleva un id provisorio `TMP-` más la fecha, la hora y el equipo (`TMP-20261104-0915-C02`). Al sincronizar, el servidor le asigna el `_id` definitivo y corrige los vínculos que lo usaban (RF-67, RNF-13). Así dos celulares nunca generan el mismo id.

### 1.3 Campos comunes a todos los documentos

| Campo | Tipo | Oblig. | Descripción |
| --- | --- | --- | --- |
| `_id` | texto | Sí | Identificador único con prefijo (ver sección 2) |
| `activo` | lógico | Sí | `false` cuando se da de baja; nunca se borra |
| `baja` | objeto | No | `{ fecha, motivo, usuario_id }`, solo si `activo` es `false` |
| `creado` | objeto | Sí | `{ fecha_hora, usuario_id }` de quien lo dio de alta |
| `modificado` | objeto | Sí | `{ fecha_hora, usuario_id }` del último cambio |
| `version` | número | Sí | Sube en cada guardado; si al guardar no coincide con la leída, el sistema avisa en vez de pisar (RNF-32) |

En las tablas que siguen, estos campos comunes no se repiten.

## 2. Mapa de colecciones

Son 21 colecciones agrupadas por módulo. El centro es `animales`: el diagrama de cómo se apuntan entre sí está en el DERS 3.2, sección 6.

| Colección | Prefijo del `_id` | Módulo | Sección |
| --- | --- | --- | --- |
| `especies` | ESP | Genética | 3 |
| `establecimientos` | EST | Producción animal | 3 |
| `animales` | ANI | Genética y producción | 3 |
| `movimientos` | MOV | Producción animal | 4 |
| `alimentacion` | ALI | Producción animal | 4 |
| `planes_cruzamiento` | PLA | Genética | 4 |
| `servicios` | SER | Producción animal | 4 |
| `tareas` | TAR | Producción animal y RRHH | 4 |
| `proyectos_clonacion` | PRY | Genética (confidencial) | 5 |
| `protocolos` | PRO | Genética (confidencial) | 5 |
| `tanques` | TAN | Equipamiento | 5 |
| `instalaciones` | INS | Equipamiento | 5 |
| `clientes` | CLI | Ventas | 6 |
| `proveedores` | PRV | Administración | 6 |
| `ventas` | VEN | Ventas | 6 |
| `finanzas` | FIN | Administración | 6 |
| `personal` | EMP | RRHH | 7 |
| `usuarios` | USR | Sistema | 7 |
| `roles` | R | Sistema | 7 |
| `documentos` | DOC | Sistema | 7 |
| `auditoria` | AUD | Sistema | 7 |

Los roles usan los códigos del DERS (R01 a R15) como `_id`.

## 3. Animales y genética

### 3.1 `especies`

Catálogo de especies con sus razas adentro. Agregar una especie o raza se hace acá, sin programar (RNF-25).

| Campo | Tipo | Oblig. | Valores o ejemplo | Apunta a |
| --- | --- | --- | --- | --- |
| `nombre` | texto | Sí | `"Bovino"`, `"Ovino"`, `"Equino"` | — |
| `gestacion_dias` | número | Sí | 283 (bovino), 150 (ovino), 340 (equino) | — |
| `identificacion_obligatoria` | lista de texto | Sí | `caravana_visual`, `rfid`, `microchip`, `pasaporte` | — |
| `categorias` | lista de texto | Sí | `ternero`, `vaquillona`, `novillo`, `vaca`, `toro` | — |
| `razas` | lista de objetos | Sí | Cada raza: `{ id, nombre, colores, registro }` | — |
| `razas[].id` | texto | Sí | `"RAZ-01"`, único dentro de la especie | — |
| `razas[].nombre` | texto | Sí | `"Angus"` | — |
| `razas[].colores` | lista de texto | Sí | `["colorado", "negro"]` | — |
| `razas[].registro` | texto | No | `"HBA"`, `"Stud Book"` | — |

### 3.2 `establecimientos`

Cada campo de la cabaña, con sus potreros adentro.

| Campo | Tipo | Oblig. | Valores o ejemplo | Apunta a |
| --- | --- | --- | --- | --- |
| `nombre` | texto | Sí | `"Campo central"` | — |
| `renspa` | texto | Sí | Número de RENSPA de SENASA | — |
| `localidad` | texto | Sí | `"Chascomús"` | — |
| `potreros` | lista de objetos | Sí | Cada potrero: `{ id, nombre, superficie_ha, pastura, capacidad_cabezas }` | — |
| `potreros[].id` | texto | Sí | `"POT-03"` | — |
| `potreros[].superficie_ha` | número | Sí | `42.5` | — |
| `potreros[].pastura` | texto | No | `"alfalfa"` | — |
| `potreros[].capacidad_cabezas` | número | No | `60` | — |

### 3.3 `animales`

La colección central. Cada documento es un animal con toda su ficha adentro; sus padres y su donante son ids de otros documentos de la misma colección.

**Identidad y ubicación**

| Campo | Tipo | Oblig. | Valores o ejemplo | Apunta a |
| --- | --- | --- | --- | --- |
| `nombre` | texto | Sí | `"Capitán 512"` | — |
| `especie_id` | id | Sí | `"ESP-01"` | `especies` |
| `raza_id` | id | Sí | `"RAZ-01"` | `especies.razas` |
| `color` | texto | Sí | Uno de los `colores` de su raza (RN-35): `colorado` o `negro` en Angus | `especies.razas` |
| `sexo` | texto | Sí | `macho`, `hembra` | — |
| `categoria` | texto | Sí | Una de `especies.categorias` | — |
| `nacimiento` | objeto | Sí | `{ fecha: "2024-08-14", exacta: true }` (RF-09) | — |
| `origen` | texto | Sí | `natural`, `ia`, `te`, `fiv`, `clon` | — |
| `estado` | texto | Sí | `activo`, `pendiente_identificar`, `pendiente_verificacion`, `vendido`, `muerto`, `descarte` | — |
| `en_venta` | lógico | Sí | `true` lo muestra en el catálogo público | — |
| `apto_faena` | lógico | Sí | Un equino `false` lo es de por vida (RN-27) | — |
| `ubicacion` | objeto | Sí | `{ establecimiento_id, potrero_id }` | `establecimientos` |
| `identificaciones` | lista de objetos | Sí | `{ tipo, codigo, alta, baja }`; tipo: `caravana_visual`, `rfid`, `microchip`, `tatuaje` (RF-13, RN-04) | — |

**Genealogía y genética**

| Campo | Tipo | Oblig. | Valores o ejemplo | Apunta a |
| --- | --- | --- | --- | --- |
| `padre` | objeto | Sí | `{ id: "ANI-0103", certeza: "adn" }`; si no se sabe, `{ id: null, certeza: "desconocido" }` (RN-24) | `animales` |
| `madre` | objeto | Sí | Igual que `padre`; en TE es la donante, no la receptora (RN-06) | `animales` |
| `donante_id` | id | Solo clones | Obligatorio si `origen` es `clon`; el clon no tiene padre ni madre propios (RN-07) | `animales` |
| `registro` | objeto | No | `{ asociacion, numero, estado, acepta_clones }` (RF-25) | — |
| `adn` | lista de objetos | No | `{ muestra, laboratorio, tipo, progenitor, fecha, resultado }`; tipo: `filiacion`, `identidad_clon`; resultado: `verificada`, `excluida` (filiación), `confirmada`, `rechazada` (clon) | — |
| `adn[].progenitor` | texto | Solo en filiación | `padre`, `madre` o `ambos`: a qué vínculo se aplica el resultado (RN-15, v3.3) | — |
| `dep` | lista de objetos | No | `{ caracteristica, valor, precision, fecha, fuente, publico }`; una evaluación nueva se suma, nunca pisa (RF-23) | — |
| `consanguinidad` | número | No | Porcentaje calculado, `1.2` (RF-21) | — |
| `composicion_racial` | lista de objetos | No | `{ raza_id, porcentaje }`, `[{ "raza_id": "RAZ-01", "porcentaje": 100 }]` (RF-22) | `especies.razas` |
| `defectos` | lista de texto | No | Defectos genéticos de los que es portador (RF-26) | — |

**Producción y sanidad**

| Campo | Tipo | Oblig. | Valores o ejemplo | Apunta a |
| --- | --- | --- | --- | --- |
| `pesadas` | lista de objetos | No | `{ fecha, kg, usuario_id }` | `usuarios` |
| `sanidad` | lista de objetos | No | `{ tipo, producto, lote, dosis, fecha, retiro_hasta, proximo, veterinario_id }`; tipo: `vacuna`, `tratamiento`, `analisis` | `usuarios` |

**Por qué va embebido:** ADN, DEP, pesadas y sanidad pertenecen a un solo animal y se leen con su ficha. Así la Ficha ADN y DEP (P04) se arma con un solo documento.

## 4. Campo y reproducción

Estas colecciones guardan hechos que se repiten en el tiempo. Cada registro lleva el id del animal, y el historial de un animal se arma buscando ese id (RN-32).

### 4.1 `movimientos`

Un documento por cada traslado de un animal.

| Campo | Tipo | Oblig. | Valores o ejemplo | Apunta a |
| --- | --- | --- | --- | --- |
| `animal_id` | id | Sí | `"ANI-0512"` | `animales` |
| `fecha` | fecha | Sí | `"2026-10-20"` | — |
| `origen` | objeto | Sí | `{ establecimiento_id, potrero_id }` | `establecimientos` |
| `destino` | objeto | Sí | `{ establecimiento_id, potrero_id }` | `establecimientos` |
| `motivo` | texto | Sí | `rotacion`, `venta`, `servicio`, `sanidad`, `remate` | — |
| `dte` | texto | Si sale del campo | Número de DT-e de SENASA (RF-65) | — |
| `usuario_id` | id | Sí | Quien lo cargó | `usuarios` |

Ejemplo: el mismo `animal_id` aparece en cada traslado.

```json
[
  { "_id": "MOV-0201", "animal_id": "ANI-0512", "fecha": "2026-09-02", "motivo": "rotacion",
    "origen": { "establecimiento_id": "EST-01", "potrero_id": "POT-02" },
    "destino": { "establecimiento_id": "EST-01", "potrero_id": "POT-03" } },
  { "_id": "MOV-0248", "animal_id": "ANI-0512", "fecha": "2026-10-20", "motivo": "servicio",
    "origen": { "establecimiento_id": "EST-01", "potrero_id": "POT-03" },
    "destino": { "establecimiento_id": "EST-01", "potrero_id": "POT-05" } }
]
```

### 4.2 `planes_cruzamiento`

| Campo | Tipo | Oblig. | Valores o ejemplo | Apunta a |
| --- | --- | --- | --- | --- |
| `macho_id` | id | Sí | Debe ser macho y de la misma especie que la hembra (RN-02) | `animales` |
| `hembra_id` | id | Sí | `"ANI-0287"` | `animales` |
| `consanguinidad_esperada` | número | Sí | `3.1` (%); si supera 6,25 exige aprobación (RN-05) | — |
| `composicion_esperada` | lista de objetos | Sí | `{ raza_id, porcentaje }` | `especies.razas` |
| `estado` | texto | Sí | `propuesto`, `aprobado`, `rechazado`, `realizado` | — |
| `genetista_id` | id | Sí | Quien lo armó | `usuarios` |
| `aprobador_id` | id | Si se aprueba | Gerencia (R01 o R02) | `usuarios` |
| `justificacion` | texto | Si supera el umbral | Motivo de la excepción | — |

### 4.3 `servicios`

Un documento por cada servicio a una hembra, con la preñez y el parto adentro.

| Campo | Tipo | Oblig. | Valores o ejemplo | Apunta a |
| --- | --- | --- | --- | --- |
| `tipo` | texto | Sí | `natural`, `ia`, `te`, `fiv` | — |
| `fecha_hora` | fecha y hora | Sí | `"2026-10-21T08:15"` | — |
| `hembra_id` | id | Sí | La madre genética (en TE, la donante) | `animales` |
| `macho_id` | id | En natural | El toro que sirvió | `animales` |
| `item_banco` | objeto | En IA, TE y FIV | `{ tanque_id, item_id }` de la pajuela o el embrión usado | `tanques` |
| `receptora_id` | id | En TE | Vaca que gesta; no entra en la genealogía (RN-06) | `animales` |
| `plan_id` | id | No | Plan que originó el servicio | `planes_cruzamiento` |
| `tecnico_id` | id | Sí | Quien lo hizo | `usuarios` |
| `protocolo_sincronizacion` | texto | No | Protocolo de IATF usado (RF-30) | — |
| `prenez` | objeto | No | `{ diagnostico, fecha, fecha_probable_parto }`; diagnostico: `prenada`, `vacia`, `pendiente`; la fecha probable suma `gestacion_dias` de la especie (RF-31) | — |
| `parto` | objeto | No | `{ fecha, facilidad, crias, observaciones }`; facilidad: `normal`, `asistido`, `cesarea` | — |
| `parto.crias` | lista de ids | Si hubo parto | Las crías nacidas; puede ser más de una (RF-32) | `animales` |

### 4.4 `tareas`

Tareas del personal y novedades de campo (RF-69, RF-70, RF-92).

| Campo | Tipo | Oblig. | Valores o ejemplo | Apunta a |
| --- | --- | --- | --- | --- |
| `tipo` | texto | Sí | `tarea`, `novedad` | — |
| `descripcion` | texto | Sí | `"Alambrado roto en el potrero 3"` | — |
| `foto` | texto | No | Nombre del archivo de la foto | — |
| `empleado_id` | id | Sí | A quién se asignó o quién la reportó | `personal` |
| `animal_id` | id | No | Si es sobre un animal | `animales` |
| `potrero_id` | id | No | Si es sobre un potrero | `establecimientos` |
| `fecha` | fecha | Sí | Día de la tarea o de la novedad | — |
| `estado` | texto | Sí | `pendiente`, `hecha`, `validada`, `derivada` | — |
| `validado_por_id` | id | No | Encargado de campo (R09) | `usuarios` |

### 4.5 `alimentacion`

Un documento por cada ración que recibe un animal (RF-97). Como en `movimientos`, el mismo `animal_id` se repite en cada registro y el historial se arma buscando ese id (RN-32, RF-98). Una ración nueva nunca pisa a la anterior (RN-36).

| Campo | Tipo | Oblig. | Valores o ejemplo | Apunta a |
| --- | --- | --- | --- | --- |
| `animal_id` | id | Sí | `"ANI-0512"` | `animales` |
| `fecha` | fecha | Sí | `"2026-11-03"` | — |
| `tipo` | texto | Sí | `pastura`, `suplemento`, `balanceado`, `reserva` (heno o silo) | — |
| `alimento` | texto | Sí | `"Rollo de alfalfa"` | — |
| `cantidad_kg` | número | Sí | `8.5`; tiene que ser mayor que 0 | — |
| `ubicacion` | objeto | Sí | `{ establecimiento_id, potrero_id }` donde comió | `establecimientos` |
| `usuario_id` | id | Sí | Quien la cargó | `usuarios` |
| `observaciones` | texto | No | `"Dejó la mitad"` | — |

Ejemplo: tres raciones de Capitán 512 en tres días; el mismo `animal_id` aparece en las tres.

```json
[
  { "_id": "ALI-0101", "animal_id": "ANI-0512", "fecha": "2026-11-01", "tipo": "reserva",
    "alimento": "Rollo de alfalfa", "cantidad_kg": 8.5, "usuario_id": "USR-0010",
    "ubicacion": { "establecimiento_id": "EST-01", "potrero_id": "POT-05" } },
  { "_id": "ALI-0114", "animal_id": "ANI-0512", "fecha": "2026-11-02", "tipo": "balanceado",
    "alimento": "Balanceado para toros", "cantidad_kg": 3, "usuario_id": "USR-0010",
    "ubicacion": { "establecimiento_id": "EST-01", "potrero_id": "POT-05" } },
  { "_id": "ALI-0127", "animal_id": "ANI-0512", "fecha": "2026-11-03", "tipo": "reserva",
    "alimento": "Silo de maíz", "cantidad_kg": 12, "usuario_id": "USR-0009",
    "ubicacion": { "establecimiento_id": "EST-01", "potrero_id": "POT-05" } }
]
```

## 5. Clonación y equipamiento

### 5.1 `proyectos_clonacion`

Un documento por proyecto, con sus etapas y sesiones de laboratorio adentro. Es confidencial: solo lo ven los roles con permiso en Clonación y cada consulta queda auditada (RN-14).

| Campo | Tipo | Oblig. | Valores o ejemplo | Apunta a |
| --- | --- | --- | --- | --- |
| `donante_id` | id | Sí | Animal que se clona | `animales` |
| `cliente_id` | id | No | Solo si es un servicio a terceros; `null` si es propio | `clientes` |
| `motivo` | texto | Sí | `"Conservar la genética de un toro destacado"` | — |
| `max_clones` | número | Sí | Tope del contrato (RN-29) | — |
| `autorizacion` | objeto | Sí | `{ firmada, fecha, archivo }`; sin firma no arranca (RN-11) | — |
| `aprobador_id` | id | Sí | Gerencia (R01 o R02) | `usuarios` |
| `estado` | texto | Sí | `pendiente_aprobacion`, `en_curso`, `cerrado`, `cancelado` | — |
| `etapa_actual` | texto | Sí | `autorizacion`, `biopsia`, `linea_celular`, `transferencia_nuclear`, `transferencia_receptora`, `gestacion`, `nacimiento`, `verificacion_adn`, `cierre` | — |
| `etapas` | lista de objetos | Sí | `{ tipo, fecha, estado, costo, usuario_id, observaciones }`; una etapa no se carga si la anterior no está completa (RN-23) | `usuarios` |
| `sesiones` | lista de objetos | No | Cada sesión de transferencia nuclear (ver abajo) | — |
| `costo_total` | número | Sí | Suma de los costos de las etapas; finanzas ve solo este total (RF-47) | — |
| `resultado` | objeto | Al cerrar | `{ clones_verificados, observaciones }` (RF-49) | — |

Cada elemento de `sesiones`:

| Campo | Tipo | Oblig. | Valores o ejemplo | Apunta a |
| --- | --- | --- | --- | --- |
| `id` | texto | Sí | `"SES-03"` | — |
| `fecha` | fecha | Sí | `"2026-09-15"` | — |
| `linea` | objeto | Sí | `{ tanque_id, item_id }` de la línea celular usada | `tanques` |
| `lote_ovocitos` | objeto | Sí | `{ origen, cantidad, maduracion_ok }` (RF-40) | — |
| `protocolo_id` | id | Sí | Versión del protocolo aplicado | `protocolos` |
| `reconstruidos`, `activados`, `blastocistos` | número | Sí | Cantidades de la sesión (RF-41) | — |
| `embriones` | lista de objetos | No | `{ id, receptora_id, fecha_transferencia, resultado, clon_id }` | `animales` |

### 5.2 `protocolos`

| Campo | Tipo | Oblig. | Valores o ejemplo | Apunta a |
| --- | --- | --- | --- | --- |
| `nombre` | texto | Sí | `"Transferencia nuclear bovina"` | — |
| `version` | texto | Sí | `"2.1"`; una versión nueva es un documento nuevo | — |
| `vigente_desde` | fecha | Sí | `"2026-03-01"` | — |
| `archivo` | texto | No | PDF del protocolo | — |

### 5.3 `tanques`

Cada tanque de nitrógeno con su contenido adentro: es el banco genético (RF-51 a RF-53).

| Campo | Tipo | Oblig. | Valores o ejemplo | Apunta a |
| --- | --- | --- | --- | --- |
| `nombre` | texto | Sí | `"Tanque 2"` | — |
| `instalacion_id` | id | Sí | Sala donde está | `instalaciones` |
| `capacidad_litros` | número | Sí | `35` | — |
| `nivel_minimo_cm` | número | Sí | Debajo de este nivel, alerta crítica | — |
| `proxima_recarga` | fecha | Sí | Si faltan 7 días o menos, alerta de atención y aviso a Compras | — |
| `recargas` | lista de objetos | No | `{ fecha, litros, proveedor_id }` | `proveedores` |
| `controles` | lista de objetos | No | `{ fecha, nivel_cm, usuario_id }` | `usuarios` |
| `items` | lista de objetos | No | Lo que hay guardado (ver abajo) | — |

Cada elemento de `items`:

| Campo | Tipo | Oblig. | Valores o ejemplo | Apunta a |
| --- | --- | --- | --- | --- |
| `id` | texto | Sí | `"ITM-0091"` | — |
| `tipo` | texto | Sí | `pajuela`, `embrion`, `linea_celular` | — |
| `animal_id` | id | Sí | Donante del material | `animales` |
| `proyecto_id` | id | Solo líneas celulares | Proyecto de clonación | `proyectos_clonacion` |
| `canastilla`, `posicion` | texto | Sí | `"C3"`, `"12"` | — |
| `qr` | texto | Sí | Código de la etiqueta del vial o la pajuela | — |
| `stock` | número | Sí | Dosis disponibles; lo usado no vuelve (RN-16) | — |

### 5.4 `instalaciones`

Los lugares físicos donde se trabaja y se conserva el material genético (RF-88, RF-89).

| Campo | Tipo | Oblig. | Valores o ejemplo | Apunta a |
| --- | --- | --- | --- | --- |
| `nombre` | texto | Sí | `"Sala de tanques"` | — |
| `tipo` | texto | Sí | `laboratorio`, `sala_tanques`, `establo` | — |
| `temp_min`, `temp_max` | número | Sí | Rango en °C que fija el veterinario | — |
| `lecturas` | lista de objetos | No | `{ fecha_hora, temperatura, usuario_id }`; fuera de rango, alerta crítica | `usuarios` |

## 6. Comercial y finanzas

### 6.1 `clientes`

Un cliente se carga una sola vez: el CUIT no puede repetirse (RN-31). Sus consultas del catálogo van adentro.

| Campo | Tipo | Oblig. | Valores o ejemplo | Apunta a |
| --- | --- | --- | --- | --- |
| `nombre` | texto | Sí | Apellido y nombre o razón social | — |
| `cuit` | texto | Sí | Único en la colección | — |
| `contacto` | objeto | Sí | `{ telefono, email, localidad }` | — |
| `consultas` | lista de objetos | No | `{ fecha, animal_id, mensaje, estado, codigo_hash }`; estado: `nueva`, `respondida`, `cerrada` (P12, P14) | `animales` |
| `consultas[].codigo_hash` | texto | Sí | El código que recibe el cliente al consultar, con hash como una contraseña (RNF-01). Con su CUIT y ese código entra a Mi consulta (P14) sin tener usuario (v3.3) | — |

### 6.2 `proveedores`

| Campo | Tipo | Oblig. | Valores o ejemplo | Apunta a |
| --- | --- | --- | --- | --- |
| `nombre` | texto | Sí | Razón social | — |
| `cuit` | texto | Sí | Único en la colección | — |
| `rubro` | texto | Sí | `nitrogeno`, `vacunas`, `caravanas`, `laboratorio`, `semen`, `otro` | — |
| `contacto` | objeto | Sí | `{ telefono, email, localidad }` | — |

### 6.3 `ventas`

Una venta o un lote de remate, con lo vendido y los pagos adentro. Al vender un animal, pasa a baja lógica por venta (RF-75).

| Campo | Tipo | Oblig. | Valores o ejemplo | Apunta a |
| --- | --- | --- | --- | --- |
| `fecha` | fecha | Sí | `"2026-11-10"` | — |
| `canal` | texto | Sí | `directa`, `remate`, `exposicion` | — |
| `cliente_id` | id | Sí | Quien compra | `clientes` |
| `items` | lista de objetos | Sí | `{ tipo, animal_id, item_banco, precio, destino }`; tipo: `animal`, `material_genetico`; destino: `reproduccion` o `faena`, para controlar el período de retiro (RN-18, v3.3) | `animales`, `tanques` |
| `total` | número | Sí | Suma de los precios | — |
| `pagos` | lista de objetos | No | `{ fecha, importe, medio }` | — |
| `comprobante` | texto | Sí | Número de la factura o el recibo | — |
| `estado` | texto | Sí | `reservada`, `confirmada`, `pagada`, `anulada` | — |

### 6.4 `finanzas`

Cada ingreso o egreso de dinero. Finanzas ve importes y comprobantes, nunca datos genéticos (RN-19).

| Campo | Tipo | Oblig. | Valores o ejemplo | Apunta a |
| --- | --- | --- | --- | --- |
| `tipo` | texto | Sí | `ingreso`, `egreso` | — |
| `fecha` | fecha | Sí | `"2026-11-10"` | — |
| `categoria` | texto | Sí | `venta_animal`, `venta_genetica`, `insumos`, `nitrogeno`, `sanidad`, `clonacion`, `sueldos`, `otro` | — |
| `centro_costo` | texto | Sí | `genetica`, `produccion`, `laboratorio`, `administracion` | — |
| `importe` | número | Sí | En pesos | — |
| `comprobante` | texto | Sí | Número de factura o recibo | — |
| `origen` | objeto | No | `{ coleccion, id }` de la venta, compra o proyecto que lo generó | `ventas`, `proyectos_clonacion` |

## 7. Personal y sistema

### 7.1 `personal`

El legajo de cada empleado, con su asistencia y capacitaciones adentro (RF-90 a RF-93).

| Campo | Tipo | Oblig. | Valores o ejemplo | Apunta a |
| --- | --- | --- | --- | --- |
| `nombre` | texto | Sí | Apellido y nombre | — |
| `rol_id` | id | Sí | Su puesto en la cabaña | `roles` |
| `area` | texto | Sí | `administrativa`, `gerencial`, `tecnica`, `ingenieria` | — |
| `contacto` | objeto | Sí | `{ telefono, email }` | — |
| `fecha_ingreso` | fecha | Sí | `"2025-03-01"` | — |
| `usuario_id` | id | No | Su cuenta del sistema, si tiene | `usuarios` |
| `asistencia` | lista de objetos | No | `{ fecha, presente, observaciones }` | — |
| `capacitaciones` | lista de objetos | No | `{ tema, fecha, vence }`; tema: `nitrogeno`, `inseminacion`, `uso_del_sistema`, `otro` | — |

### 7.2 `usuarios`

Las cuentas para entrar al sistema. Cada usuario tiene un solo rol (RN-01).

| Campo | Tipo | Oblig. | Valores o ejemplo | Apunta a |
| --- | --- | --- | --- | --- |
| `usuario` | texto | Sí | Único en la colección | — |
| `clave_hash` | texto | Sí | La contraseña con hash, nunca en texto (RNF-01) | — |
| `rol_id` | id | Sí | `"R11"` | `roles` |
| `empleado_id` | id | No | `null` para el auditor externo | `personal` |
| `doble_factor` | lógico | Sí | `true` en los niveles N3-C, N4, N5 y N6 (RNF-02) | — |
| `intentos_fallidos` | número | Sí | Al llegar a 5 se bloquea (RF-02) | — |
| `bloqueado` | lógico | Sí | Lo desbloquea el R14; al R14 lo desbloquea el R01 (RN-37) | — |
| `debe_cambiar_clave` | lógico | Sí | true cuando la clave es provisoria (RF-99): al entrar, el sistema pide una clave nueva antes de mostrar cualquier pantalla (RN-39) | — |
| `vence` | fecha | No | Para accesos temporales (RF-06); `null` si no vence | — |

### 7.3 `roles`

Los 15 roles del DERS con sus permisos por módulo.

| Campo | Tipo | Oblig. | Valores o ejemplo | Apunta a |
| --- | --- | --- | --- | --- |
| `_id` | texto | Sí | `"R01"` a `"R15"` | — |
| `nombre` | texto | Sí | `"Genetista"` | — |
| `area` | texto | Sí | `administrativa`, `gerencial`, `tecnica`, `ingenieria` | — |
| `nivel` | texto | Sí | `N0` a `N6` (DERS 3.3) | — |
| `permisos` | objeto | Sí | Una letra por módulo: `{ "animales": "E", "genealogia": "T", "finanzas": "-" }` (DERS 3.4) | — |
| `pantalla_inicio` | texto | Sí | A dónde entra al iniciar sesión: `"P03"` para el genetista (RF-04) | — |

### 7.4 `documentos`

La carpeta de documentos del proyecto que ve el administrador general, R15 (RF-95, RN-34).

| Campo | Tipo | Oblig. | Valores o ejemplo | Apunta a |
| --- | --- | --- | --- | --- |
| `numero` | número | Sí | 1 a 8 | — |
| `nombre` | texto | Sí | `"Prototipo"`, `"DERS"`, `"Diccionario de Datos"` | — |
| `version_documento` | texto | Sí | `"3.2"`: la versión del documento. Se llama así para no chocar con el campo común `version`, que cuenta los guardados (RNF-32, v3.3) | — |
| `fecha` | fecha | Sí | `"2026-11-04"` | — |
| `archivo` | texto | Sí | Nombre del PDF | — |
| `publicado_por_id` | id | No | `null`: el analista es un actor externo sin usuario; publica con un script de `herramientas/` que deja en la auditoría `via: script` y `hecho_por` (RN-34, v3.3) | `usuarios` |

### 7.5 `auditoria`

Cada acción sobre datos confidenciales queda registrada (RF-07, RNF-10). Esta colección solo recibe altas: nunca se modifica.

| Campo | Tipo | Oblig. | Valores o ejemplo | Apunta a |
| --- | --- | --- | --- | --- |
| `fecha_hora` | fecha y hora | Sí | `"2026-11-04T19:40"` | — |
| `usuario_id` | id | Sí, salvo con via: script | Quien hizo la acción | `usuarios` |
| `ip` | texto | Sí | Dirección desde donde entró | — |
| `coleccion` | texto | Sí | `"animales"` | — |
| `documento_id` | id | Sí | `"ANI-0512"` | Cualquier colección |
| `accion` | texto | Sí | `alta`, `cambio`, `baja`, `consulta`, `exportacion`, `ingreso` (inicio de sesión, CU-01, v3.4); con `via: script`, `desbloqueo`, `recuperacion` o `publicacion` | — |
| `antes`, `despues` | objeto | No | Los valores anteriores y nuevos de lo que cambió | — |
| `via` | texto | Sí | sistema (desde una pantalla) o script: recuperación de acceso del desarrollador (RF-99), con acción desbloqueo o recuperacion, o publicación de documentos del analista (RN-34), con acción publicacion (v3.3) | — |
| `entrada` | texto | Solo con acción ingreso | `formulario` (usuario y clave) o `demo` (botón "Entrar como…" del modo demostración) (v3.4) | — |
| `pedido_por`, `autorizado_por`, `hecho_por` | texto | Solo con via: script | Quién pidió la recuperación, el propietario que la autorizó y el desarrollador que la hizo (RN-38, RNF-33). Sin autorizado\_por, el script no corre | — |

## 8. Vínculos por id

Como la base no tiene claves foráneas, estos son los campos que el programa valida antes de guardar: el id tiene que existir y estar activo (RN-33, RNF-29). Es la lista que usa la Estrategia de Pruebas para probar la integridad.

| Campo | Está en | Apunta a | Qué más se valida |
| --- | --- | --- | --- |
| `padre.id`, `madre.id` | `animales` | `animales` | Padre macho, madre hembra, misma especie, nacidos antes que la cría y sin formar un ciclo (RN-02, RN-03) |
| `donante_id` | `animales`, `proyectos_clonacion` | `animales` | Mismo sexo, especie y raza que el clon (RN-08) |
| `especie_id`, `raza_id` | `animales` | `especies` | La raza pertenece a esa especie y el `color` es uno de los `colores` de esa raza (RN-35) |
| `ubicacion.potrero_id` | `animales`, `alimentacion` | `establecimientos` | El potrero pertenece a ese establecimiento |
| `animal_id` | `movimientos`, `alimentacion`, `tareas`, `clientes.consultas`, `tanques.items` | `animales` | El animal está activo |
| `macho_id`, `hembra_id` | `planes_cruzamiento`, `servicios` | `animales` | Sexo correcto y misma especie |
| `receptora_id` | `servicios`, `proyectos_clonacion.sesiones.embriones` | `animales` | Es hembra; no entra en la genealogía |
| `parto.crias` | `servicios` | `animales` | Cada cría tiene a esa hembra como madre |
| `item_banco`, `linea` | `servicios`, `ventas`, `proyectos_clonacion` | `tanques.items` | Hay stock disponible (RN-16) |
| `plan_id` | `servicios` | `planes_cruzamiento` | El plan está aprobado |
| `cliente_id` | `ventas`, `proyectos_clonacion` | `clientes` | El cliente está activo |
| `proveedor_id` | `tanques.recargas` | `proveedores` | — |
| `instalacion_id` | `tanques` | `instalaciones` | — |
| `protocolo_id` | `proyectos_clonacion.sesiones` | `protocolos` | El protocolo está vigente en esa fecha |
| `rol_id` | `usuarios`, `personal` | `roles` | — |
| `usuario_id` y similares | Casi todas | `usuarios` | El usuario está activo y su rol permite la acción (RN-01) |
| `empleado_id` | `usuarios`, `tareas` | `personal` | — |
| `origen.id` | `finanzas` | La colección que dice `origen.coleccion` | — |

También se validan `validado_por_id` (en `tareas`) y `publicado_por_id` (en `documentos`), que apuntan a `usuarios`.

Una tarea nocturna recorre estos vínculos y avisa si alguno quedó roto (DERS, sección 8).

## 9. Exportación a planilla

Un documento JSON tiene listas adentro y una planilla solo tiene filas y columnas. Para exportar se **aplana**: cada campo simple es una columna, cada objeto se abre en columnas con su nombre compuesto, y cada lista va a una hoja aparte con una fila por elemento, repitiendo el id del documento (RF-96).

### 9.1 Cómo se aplana `animales`

| Hoja | Una fila por… | Columnas |
| --- | --- | --- |
| Animales | Animal | ID, Nombre, Especie, Raza, Color, Sexo, Categoría, Nacimiento, Exacta, Origen, Estado, En venta, Potrero, ID padre, Certeza padre, ID madre, Certeza madre, Consanguinidad |
| Identificaciones | Identificación | ID animal, Tipo, Código, Alta, Baja |
| ADN | Muestra | ID animal, Muestra, Laboratorio, Tipo, Fecha, Resultado |
| DEP | Evaluación de una característica | ID animal, Característica, DEP, Precisión, Fecha, Fuente, Público |
| Pesadas | Pesada | ID animal, Fecha, Kg |
| Sanidad | Evento sanitario | ID animal, Tipo, Producto, Lote, Dosis, Fecha, Retiro hasta, Próximo |

Así queda la hoja DEP del ejemplo de Capitán 512:

```csv
ID animal;Caracteristica;DEP;Precision;Fecha;Fuente;Publico
ANI-0512;peso_nacer;0,8;0,62;01/06/2026;Asociacion;SI
ANI-0512;peso_destete;12;0,55;01/06/2026;Asociacion;SI
```

Las colecciones de la sección 4 ya tienen una fila por registro: `movimientos` y `alimentacion` se exportan en una hoja cada una, con el ID animal en cada fila, y en la planilla se juntan filtrando por ese ID.

### 9.2 Reglas de la exportación

- **Formato:** .xlsx o .csv en UTF-8, separado por punto y coma, con fechas dd/mm/aaaa y decimales con coma (RNF-26).
- **Permisos:** cada rol exporta solo las filas y columnas que puede ver; finanzas nunca recibe hojas de genética (RN-19, RF-86).
- **Seguridad:** las celdas que empiezan con `=`, `+`, `-` o `@` se neutralizan para que no se ejecuten como fórmula (RNF-27).
- **Auditoría:** cada exportación queda en `auditoria` con la acción `exportacion`.
- **Importar es otra cosa:** modificar una planilla exportada no cambia el sistema; solo una importación validada lo hace (RN-28).
