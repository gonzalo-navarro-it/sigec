> Copia en texto del Diagrama Entidad-Relación · versión 3.1, 05/11/2026. Los diagramas están en el PDF original, en `docs/pdf/`.

# Diagrama Entidad-Relación — SIGEC

Nov 4, 2026 · @Gonzalo

Este documento esquematiza las entidades del SIGEC y cómo se vinculan. Aunque la base es no relacional, las entidades se relacionan igual: en lugar de claves foráneas, cada documento guarda el id del otro, y el programa valida ese vínculo. Es el documento 4 de 8.

## 1. Cómo leer el diagrama

| Símbolo | Qué significa | Ejemplo |
| --- | --- | --- |
| Caja | Una entidad, que en el SIGEC es una colección de documentos JSON | `animales` |
| **PK** | Clave principal: el `_id` único de cada documento | `_id` = `ANI-0512` |
| **FK** | Campo que guarda el id de otra entidad. No es una clave foránea real de la base: la valida el programa al guardar (RN-33) | `padre.id` |
| `[ ]` | Lista embebida: datos que viven adentro del documento | `dep[ ]` dentro de `animales` |
| 1 — N | Uno a muchos: un documento de un lado se vincula con muchos del otro | Un animal tiene muchos movimientos |
| N — M | Muchos a muchos: se resuelve con una lista de ids | Una venta lleva varios animales |

## 2. Diagrama entidad-relación

&#91;embedded content: diagrama entidad-relación · 15 entidades y sus cardinalidades\]

`animales` es el centro: se relaciona consigo misma (padre, madre y donante) y con casi todas las demás. Las listas `[ ]` viven adentro de su entidad; las flechas `→ animal_id` dentro de una lista son vínculos N — M que no se dibujan como línea (R11 y R16 de la tabla).

## 3. Relaciones

Son 23 relaciones; el diagrama dibuja las principales y las R19 a R22 quedan solo en la tabla. La columna "Se guarda en" dice qué campo lleva el vínculo; sus validaciones están en el Diccionario de Datos, sección 8.

| # | Entidad A | Cardinalidad | Entidad B | Se lee así | Se guarda en |
| --- | --- | --- | --- | --- | --- |
| R1 | `especies` | 1 — N | `animales` | Una raza tiene muchos animales | `animales.raza_id` |
| R2 | `establecimientos` | 1 — N | `animales` | Un potrero aloja muchos animales | `animales.ubicacion.potrero_id` |
| R3 | `animales` | 1 — N | `animales` | Un padre o una madre tiene muchas crías | `animales.padre.id`, `animales.madre.id` |
| R4 | `animales` | 1 — N | `animales` | Un donante tiene muchos clones | `animales.donante_id` |
| R5 | `animales` | 1 — N | `movimientos` | Un animal tiene muchos traslados | `movimientos.animal_id` |
| R6 | `animales` | 1 — N | `servicios` | Una hembra recibe muchos servicios | `servicios.hembra_id` |
| R7 | `servicios` | 1 — N | `animales` | Un parto da una o más crías | `servicios.parto.crias[ ]` |
| R8 | `animales` | 1 — N | `planes_cruzamiento` | Un animal entra en muchos planes | `planes_cruzamiento.macho_id`, `.hembra_id` |
| R9 | `planes_cruzamiento` | 1 — N | `servicios` | Un plan origina servicios | `servicios.plan_id` |
| R10 | `tanques` | 1 — N | `servicios` | Una pajuela del tanque se usa en un servicio | `servicios.item_banco` |
| R11 | `animales` | 1 — N | `tanques` | Un donante tiene muchas pajuelas guardadas | `tanques.items[ ].animal_id` |
| R12 | `instalaciones` | 1 — N | `tanques` | Una sala tiene varios tanques | `tanques.instalacion_id` |
| R13 | `animales` | 1 — N | `proyectos_clonacion` | Un donante puede tener varios proyectos | `proyectos_clonacion.donante_id` |
| R14 | `clientes` | 1 — N | `proyectos_clonacion` | Un cliente encarga clonaciones | `proyectos_clonacion.cliente_id` |
| R15 | `clientes` | 1 — N | `ventas` | Un cliente hace muchas compras | `ventas.cliente_id` |
| R16 | `ventas` | N — M | `animales` | Una venta lleva varios animales; un animal puede venderse en distintas ventas de material genético | `ventas.items[ ].animal_id` |
| R17 | `roles` | 1 — N | `usuarios` | Un rol lo tienen muchos usuarios; cada usuario tiene uno solo | `usuarios.rol_id` |
| R18 | `personal` | 1 — 1 | `usuarios` | Un empleado tiene, como mucho, una cuenta | `usuarios.empleado_id` |
| R23 | `animales` | 1 — N | `alimentacion` | Un animal recibe muchas raciones (versión 3.1) | `alimentacion.animal_id` |

| # | Entidad A | Cardinalidad | Entidad B | Se lee así | Se guarda en |
| --- | --- | --- | --- | --- | --- |
| R19 | `tanques` | 1 — N | `ventas` | Las pajuelas o embriones de un tanque se venden en distintas ventas | `ventas.items[ ].item_banco` |
| R20 | `proveedores` | 1 — N | `tanques` | Un proveedor hace muchas recargas de nitrógeno | `tanques.recargas[ ].proveedor_id` |
| R21 | `personal` | 1 — N | `tareas` | Un empleado tiene muchas tareas y novedades | `tareas.empleado_id` |
| R22 | `protocolos` | 1 — N | `proyectos_clonacion` | Una versión de protocolo se usa en muchas sesiones | `proyectos_clonacion.sesiones[ ].protocolo_id` |

Casi todas las colecciones guardan también el `usuario_id` de quien cargó el dato, que apunta a `usuarios`. No se dibuja para que el diagrama se lea.

## 4. Del modelo relacional al JSON

El diagrama se piensa igual que uno relacional; lo que cambia es cómo se guarda cada relación. Hay tres formas:

| Tipo de relación | En una base relacional | En el SIGEC (JSON) | Ejemplo |
| --- | --- | --- | --- |
| 1 — N que se lee siempre junta | Una tabla aparte con FK | **Lista embebida** adentro del documento | Las DEP adentro del animal |
| 1 — N que crece con el tiempo | Una tabla aparte con FK | **Colección aparte** que repite el id en cada registro | Los movimientos, cada uno con `animal_id` |
| N — M | Una tabla intermedia | **Lista de ids** adentro de un documento | `ventas.items[ ]` con un `animal_id` por ítem |

**Lo que se gana:** la ficha de un animal se lee de una sola vez y se exporta fácil a planilla.

**Lo que se pierde:** la base no controla sola que el id exista. Por eso el programa lo valida antes de guardar (RN-33) y una tarea nocturna avisa si quedó algún vínculo roto.
