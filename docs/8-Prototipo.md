> Copia en texto del Prototipo · versión 3.1, 05/11/2026. Los diagramas están en el PDF original, en `docs/pdf/`.

# Prototipo — SIGEC: Cabaña Angus

Nov 4, 2026 · @Gonzalo

## 1. Introducción

Este prototipo muestra cómo se ve y cómo se navega el SIGEC para una cabaña de bovinos Angus, con énfasis en el módulo de Genética. Es el documento 8 de 8 y el ideal del sistema: de él salen el DERS 3.1 y el resto de los documentos.

### 1.1 Propósito

Enseñar las pantallas antes de programar, para que el cabañero, el genetista y los clientes digan si el sistema les sirve. Es más barato corregir un dibujo que corregir código.

### 1.2 Tipo de prototipo

- **Prototipo de interfaz, desechable:** pantallas de media fidelidad (colores, textos y datos de ejemplo reales en forma), sin lógica de negocio completa.
- **Navegable:** se puede pasar de una pantalla a otra siguiendo el mapa de la sección 5.
- **Datos de ejemplo:** todos los animales, nombres y números que aparecen son ficticios, armados para la demostración.

### 1.3 Alcance

| Incluye | Queda para la versión completa |
| --- | --- |
| Bovinos raza Angus (negro y colorado) | Ovinos y equinos (la especie sigue siendo un catálogo, se suman después) |
| Módulos: Genética, Equipamiento y conservación, Producción animal, Administración, RRHH, Ventas | Clonación en detalle, informes avanzados |
| Lado cliente: catálogo público, ficha pública del toro y consulta | Pagos en línea |
| Base de datos JSON no relacional, exportable a planilla | Conexión real con SENASA y la asociación de raza |

## 2. Contexto del negocio

Una cabaña es como un criadero de perros de raza, pero de vacas: cría animales puros con papeles para venderlos como reproductores, no para carne.

### 2.1 Cómo funciona una cabaña

1. **Elige a los mejores padres** mirando su genealogía, su ADN y sus DEP (los números que predicen cómo saldrán los hijos).
2. **Los cruza** por monta natural, inseminación artificial con pajuelas o transferencia de embriones.
3. **Guarda la genética** de sus mejores toros en pajuelas de semen congeladas en tanques de nitrógeno líquido a −196 °C. Es el backup: aunque el toro muera, sigue teniendo hijos.
4. **Cría y controla** a los terneros: pesadas, sanidad y registro en la asociación de raza.
5. **Vende** toros, vaquillonas, pajuelas y embriones en remates, exposiciones o venta directa.

### 2.2 Quién compra

El cliente es el productor de un campo comercial que vende carne. Compra un toro de cabaña para que sus terneros salgan más pesados y mejores. Antes de pagar mira quiénes son los padres del toro y cómo salieron sus hijos.

### 2.3 Por qué Angus

| Criterio | Bovinos Angus | Caballos de polo |
| --- | --- | --- |
| Volumen de mercado | El más grande: unos 50,9 millones de bovinos en el país al cierre de 2025 ([Bichos de Campo](https://bichosdecampo.com/segun-datos-oficiales-el-stock-bovino-nacional-volvio-a-caer-no-supera-los-51-millones-de-cabezas-y-no-crece-desde-2021/)) | Chico: unos 2.400 caballos de polo exportados en un año ([InfoMoney/Reuters](https://www.infomoney.com.br/?p=3005723)) |
| Peso de la raza | Según su asociación, la mitad del stock es Angus y con sus cruzas llega al 75% ([Bichos de Campo](https://bichosdecampo.com/angus-esta-de-festejo-con-la-inauguracion-de-su-propio-centro-de-remates-en-el-mercado-agroganadero-de-canuelas)) | Argentina es líder mundial en caballos de polo y su clonación |
| Precio por animal | En un remate se vendieron 104 toros Angus a unos $3,7 millones cada uno ([Agrofy](https://news.agrofy.com.ar/tags/remate-ganadero?page=3)) | Un potrillo clonado se vende en promedio a US$ 40.000 ([InfoMoney/Reuters](https://www.infomoney.com.br/?p=3005723)) |

**Decisión:** el prototipo usa Angus porque es la raza que más se comercializa en Argentina. El caballo de polo deja más plata por animal, pero vende muchas menos unidades.

## 3. Decisiones de diseño

Las cuatro decisiones las tomó el analista después de investigar el negocio.

| Decisión | Elección | Por qué |
| --- | --- | --- |
| Especie y raza | Bovinos Angus | Es la raza más comercializada del país (sección 2.3) |
| Módulo con énfasis | Genética | Es el producto real de una cabaña: lo que el cliente mira antes de comprar |
| Paleta de colores | Bordó suave y crema, con semáforo pastel | Identifica a la raza: el bordó es el color del Angus colorado, la variedad rojiza de la raza. El crema da un fondo claro y fácil de leer |
| Pantallas de genética en detalle | Árbol genealógico y Ficha ADN y DEP | Son las dos pruebas que pide el comprador: quiénes son los padres y cómo salen los hijos |

## 4. Guía de estilo

Todo el sistema usa bordó, el color del Angus colorado, para la identidad y crema de fondo, con un semáforo pastel para los estados. Todos los tonos son suaves y bien distintos entre sí, para que no se mezclen: es el estilo propio del analista.

### 4.1 Paleta

| Uso | Color | Código |
| --- | --- | --- |
| Principal: barra superior, botones, títulos | Bordó suave | #8E3B46 |
| Menú lateral y botón presionado | Bordó oscuro | #5E2530 |
| Fondo general | Crema | #F5EBDD |
| Tarjetas y formularios | Crema claro | #FBF6EE |
| Texto | Carbón cálido | #3A3330 |
| Detalles y premios (solo íconos y líneas, nunca de fondo, para no mezclarse con el amarillo de Atención) | Dorado suave | #C9A66B |

### 4.2 Semáforo de estados

Son cuatro estados en tonos pastel, cada uno de un color distinto para que no se mezclen entre sí ni con el bordó. Cada estado lleva siempre su ícono y su palabra al inicio del mensaje.

| Estado | Color | Fondo | Borde | Texto | Ícono | Ejemplo |
| --- | --- | --- | --- | --- | --- | --- |
| Correcto | Verde salvia | #DCEBDD | #A9CBB0 | #2F5E3A | Círculo con tilde | Filiación verificada por ADN, tanque con nivel normal |
| Pendiente | Azul niebla | #DCE6EF | #A8BFD3 | #2F4E6B | "i" de información | ADN esperando resultado, clon pendiente de verificación |
| Atención | Amarillo manteca | #F7EBC6 | #E3CB82 | #7A5A12 | Reloj | Recarga de nitrógeno en 7 días, vínculo declarado sin ADN |
| Crítico | Coral suave | #F6D5D0 | #E8A49A | #8E2A20 | Triángulo ⚠ | Tanque bajo el mínimo, cruza con consanguinidad alta |

La alerta crítica usa un coral suave en vez de un rojo fuerte, para no confundirse con el bordó de los botones y mantener el estilo de colores suaves. Se distingue por tres cosas a la vez, no solo por el color:

- **Fondo claro** coral, distinto del bordó sólido de los botones.
- **Ícono** de advertencia ⚠ a la izquierda.
- **Palabra "Crítico:"** al inicio del mensaje, para que la entienda también una persona daltónica.

El bordó nunca se usa para mostrar estados: queda solo para la identidad del sistema.

### 4.3 Tipografía y forma

- **Títulos:** Merriweather (letra con serifa, estilo tradicional).
- **Datos y tablas:** Inter (letra simple, fácil de leer en celular).
- Esquinas redondeadas de 8 px, íconos de línea y diseño responsive para PC y celular.

### 4.4 Logo

El logo junta en una sola imagen las dos ideas del sistema: la cabaña Angus y la genética.

&#91;image: Logo SIGEC: vaca Angus de perfil con una hélice de ADN sobre el lomo\]

- **La vaca:** un Angus de perfil y sin cuernos, porque la raza es mocha, en bordó suave por el Angus colorado.
- **La hélice de ADN sobre el lomo:** representa la genética, el módulo con énfasis. Una hebra va en bordó y la otra en dorado suave.
- **El nombre:** solo "SIGEC", en Merriweather, la misma letra de los títulos del sistema.
- **Versiones:** principal sobre crema, una sobre fondo bordó para la barra superior y un ícono cuadrado para el navegador y el celular ([ver el lienzo del logo](#)).

Es un diseño propio, hecho para este prototipo.

### 4.5 Diseño con el número de oro

La primera versión del SIGEC se diseña con el **número de oro (φ ≈ 1,618)**, la proporción que el ojo humano percibe como armoniosa. Busca que el software sea atractivo y ordenado a primera vista.

&#91;embedded content: número de oro · reparto de la pantalla y escala de letra\]

| Dónde se aplica | Cómo | Ejemplo en el prototipo |
| --- | --- | --- |
| Reparto de la pantalla | Contenido principal y panel lateral en proporción 1,618 : 1 (61,8 % y 38,2 %) | P03: árbol genealógico a la izquierda, consanguinidad y defectos a la derecha |
| Escala de letra | Cada nivel es el anterior × 1,618: 13 → 21 → 34 → 55 px | Títulos 34 px, subtítulos 21 px, logo 55 px |
| Espacios | Márgenes y separaciones de la serie 8, 13, 21, 34 px | Separación entre tarjetas y secciones |
| Rectángulos | Ancho = alto × 1,618 (rectángulo áureo) | Fotos del catálogo P12 |
| Botones | Alto 44 px; ancho mínimo 71 px (44 × 1,618) | Consultar, Ver ficha, Exportar |

Los valores 8, 13, 21, 34 y 55 son de la serie de Fibonacci: cada número dividido por el anterior se acerca a 1,618. Las tres pantallas dibujadas ya usan estas medidas.

## 5. Mapa de navegación

Hay dos entradas: el cliente llega al catálogo público sin iniciar sesión, y el personal entra por el inicio de sesión a un panel que solo muestra los módulos de su rol.

&#91;embedded content: mapa de navegación · 15 pantallas, 2 entradas\]

Cuando el cliente aprieta "Consultar" en la ficha de un toro, la consulta le aparece en Mi consulta y llega al módulo de Ventas.

## 6. Pantallas

Son 15 pantallas: dos de acceso, cuatro de Genética (dos en detalle), una por cada módulo obligatorio, tres del lado cliente y una de exportación. Todas comparten la barra superior bordó con el logo, el buscador por caravana o RFID y el usuario conectado.

Las tres pantallas más representativas están dibujadas y se pueden navegar en el [lienzo del prototipo](#): **P03 Árbol genealógico** y **P04 Ficha ADN y DEP** (el énfasis en Genética) y **P12 Catálogo público** (el lado cliente, con filtros que funcionan). El resto se describe en esta sección.

### 6.1 Acceso

| Código | Pantalla | Quién la usa | Qué muestra |
| --- | --- | --- | --- |
| P01 | Inicio de sesión | Todos los roles internos | Usuario, contraseña, "olvidé mi clave" y aviso de bloqueo tras 5 intentos |
| P02 | Panel de inicio | Todos, según su rol | Tarjetas con lo pendiente: tanques a recargar, partos próximos, ventas abiertas, tareas del día. Para el administrador del sistema muestra la gestión de usuarios, y para el administrador general (R15) la carpeta de documentos |

Al iniciar sesión, el sistema deriva a cada usuario a su área según el rol, sin pasar por menús:

| Rol | Entra directo a |
| --- | --- |
| Genetista (R11) | P03 Árbol genealógico |
| Técnico de laboratorio y biotecnólogo (R08, R12) | P06 Proyectos de clonación y P07 Banco genético |
| Veterinario y técnico en reproducción (R06, R07) | P08 Rodeo y reproducción |
| Encargado, operario de campo e ingeniero agrónomo (R09, R10, R13) | P08 Rodeo y reproducción |
| Administrativos de finanzas y de compras (R03, R05) | P09 Finanzas y compras |
| Administrativo comercial (R04) | P11 Ventas y remates |
| Propietario y gerente (R01, R02) | P02 Panel de inicio con todos los indicadores |
| Administrador del sistema (R14) | P02 Panel, vista de gestión de usuarios |
| Administrador general (auditor, solo lectura), R15 | P02 Panel, vista de todos los módulos en lectura y la carpeta con los 8 documentos: DERS, Diccionario de Datos, Casos de Uso, Diagrama Entidad-Relación, Arquitectura, Estrategia de Pruebas, Manual de Usuario y Prototipo |

### 6.2 Genética (módulo con énfasis)

#### P03 · Árbol genealógico (detalle)

Muestra en una sola vista de quién viene el toro, para que el genetista y el comprador confíen en su origen.

- **Arriba:** ficha corta del animal: foto, nombre (ej.: *Capitán 512*), RP, caravana RFID, raza Angus colorado, fecha de nacimiento y origen (inseminación).
- **Centro:** el árbol de izquierda a derecha: animal → padres → abuelos → bisabuelos. Botón "ver más" para llegar a 5 generaciones.
- **Cada casilla:** nombre, RP y un borde de color según la certeza del vínculo: verde = verificado por ADN, amarillo = declarado, borde punteado = desconocido. Un ícono marca si el ancestro es un clon.
- **Panel derecho:** coeficiente de consanguinidad del animal, composición racial (100% Angus) y defectos genéticos de los que es portador.
- **Acciones:** abrir la ficha de cualquier ancestro con un toque, imprimir el pedigrí y exportar a planilla.
- **Regla:** en una transferencia de embriones, la madre que aparece es la donante, nunca la receptora.

#### P04 · Ficha ADN y DEP (detalle)

Muestra con números cómo se espera que salgan los hijos del toro y si su filiación está confirmada.

- **Arriba:** estado del ADN con semáforo: *Filiación verificada* (verde), *Declarada* (amarillo, atención) o *Excluida* (coral, crítico), con laboratorio, código de muestra y fecha.
- **Centro:** tabla de DEP con valor y precisión de cada característica (datos de ejemplo):

| Característica | DEP | Precisión | Qué significa para el cliente |
| --- | --- | --- | --- |
| Peso al nacer | +0,8 kg | 0,62 | Terneros livianos al nacer, partos más fáciles |
| Peso al destete | +12 kg | 0,55 | Terneros más pesados al destete |
| Peso final | +20 kg | 0,48 | Más kilos para vender |
| Circunferencia escrotal | +0,9 cm | 0,51 | Hijos más fértiles |
| Área de ojo de bife | +1,5 cm² | 0,40 | Más carne en el corte |
| Grasa intramuscular | +0,15 % | 0,38 | Carne más marmolada |

- **Abajo:** historial de evaluaciones con fecha y fuente; una evaluación nueva nunca pisa la anterior.
- **Acciones:** importar DEP de la asociación, cargar resultado de ADN, marcar qué DEP se publican en el catálogo, exportar a planilla.

#### P05 · Planificador de cruzas y P06 · Proyectos de clonación (resumen)

- **P05:** se elige un toro y una vaca; el sistema muestra la consanguinidad esperada de la cría y muestra una alerta crítica si supera el umbral o si los dos son portadores del mismo defecto.
- **P06:** lista de proyectos con su etapa actual (biopsia, línea celular, transferencia, gestación, nacimiento, verificación) en una barra de avance.

### 6.3 Otros módulos

| Código | Módulo | Pantalla | Qué muestra y qué se hace |
| --- | --- | --- | --- |
| P07 | Equipamiento y conservación | Banco genético, tanques e instalaciones | Cada tanque con su nivel de nitrógeno en semáforo, fecha de última recarga y próxima. Inventario de pajuelas y embriones por tanque, canastilla y posición, con QR. Alerta crítica (coral) y aviso a Compras cuando toca recargar. Además muestra las instalaciones físicas (laboratorio, sala de tanques y establos) con su temperatura ambiente registrada y una alerta si sale del rango definido por el veterinario |
| P08 | Producción animal | Rodeo y reproducción | Lista del rodeo con filtros por categoría y potrero. Carga de pesadas, servicios, diagnóstico de preñez con fecha probable de parto (283 días), partos y vacunas |
| P09 | Administración | Finanzas y compras | Ingresos y egresos del mes, cuentas corrientes de clientes, stock de insumos (nitrógeno, vacunas, caravanas). Finanzas no ve datos genéticos |
| P10 | RRHH | Personal y tareas | Legajo de cada empleado (rol, área, contacto, fecha de ingreso), tareas asignadas por día, asistencia y capacitaciones. Desde acá se pide al administrador el alta del usuario |
| P11 | Ventas | Ventas y remates | Animales marcados "en venta", lotes de remate, reservas y consultas de clientes, contratos. Al vender, el animal pasa a baja lógica por venta |

### 6.4 Lado cliente (sin iniciar sesión o con cuenta de cliente)

| Código | Pantalla | Qué muestra |
| --- | --- | --- |
| P12 | Catálogo público | Tarjetas de toros y vaquillonas en venta con foto, nombre, edad, DEP destacados y precio o fecha de remate. Filtros por categoría y color (negro o colorado) |
| P13 | Ficha pública del toro | Pedigrí de 3 generaciones, DEP públicos, estado de ADN verificado y botón "Consultar" |
| P14 | Mi consulta | El cliente ve el estado de su consulta o reserva y sus compras. Nunca ve datos internos ni de laboratorio |

### 6.5 Exportación

**P15 · Exportar a planilla:** se elige la colección (animales, DEP, pajuelas, ventas, personal), se filtran los datos y se descarga un archivo .xlsx o .csv. Cada usuario exporta solo lo que su rol puede ver.

## 7. Base de datos JSON no relacional

Los datos se guardan como documentos JSON agrupados en colecciones: cada animal es un documento que trae adentro su ADN, sus DEP y sus pesadas, así la ficha se lee de una sola vez.

### 7.1 Colecciones

Son 21 colecciones. Las principales para las pantallas del prototipo son estas; la lista completa, campo por campo, está en el [Diccionario de Datos](2-Diccionario-de-Datos.md).

| Colección | Un documento es… | Lleva adentro (embebido) | Apunta a (por id) | Pantalla |
| --- | --- | --- | --- | --- |
| `animales` | Un animal | Identificaciones, ADN, DEP, pesadas, sanidad | Especie y raza, potrero, padre, madre, donante | P03, P04, P08, P12 |
| `tanques` | Un tanque de nitrógeno | Recargas, controles y pajuelas por posición | Instalación; donante de cada pajuela | P07 |
| `instalaciones` | Un laboratorio, sala o establo | Lecturas de temperatura | — | P07 |
| `servicios` | Un servicio a una hembra | Preñez y parto | Hembra, macho, pajuela, crías | P08 |
| `clientes` | Un comprador | Contacto y consultas del catálogo | — | P12, P14 |
| `ventas` | Una venta o remate | Ítems y pagos | Cliente, animales | P11 |
| `alimentacion` | Una ración dada a un animal | — | Animal, potrero | P08 |
| `personal` | Un empleado | Asistencia y capacitaciones | Rol, usuario | P10 |
| `documentos` | Un documento del proyecto | Versión y archivo | — | P02 (administrador general) |

### 7.2 Ejemplo: un documento de la colección animales

```json
{
  "_id": "ANI-0512",
  "nombre": "Capitán 512",
  "especie_id": "ESP-01",
  "raza_id": "RAZ-01",
  "color": "colorado",
  "sexo": "macho",
  "categoria": "toro",
  "nacimiento": { "fecha": "2024-08-14", "exacta": true },
  "origen": "ia",
  "estado": "activo",
  "en_venta": true,
  "apto_faena": true,
  "ubicacion": { "establecimiento_id": "EST-01", "potrero_id": "POT-05" },
  "identificaciones": [
    { "tipo": "caravana_visual", "codigo": "512", "alta": "2024-08-20", "baja": null },
    { "tipo": "rfid", "codigo": "032000000512", "alta": "2024-08-20", "baja": null }
  ],
  "padre": { "id": "ANI-0103", "certeza": "adn" },
  "madre": { "id": "ANI-0287", "certeza": "declarado" },
  "donante_id": null,
  "adn": [
    { "muestra": "ADN-0512", "laboratorio": "Laboratorio de ejemplo", "tipo": "filiacion",
      "fecha": "2025-02-10", "resultado": "verificada" }
  ],
  "dep": [
    { "caracteristica": "peso_nacer", "valor": 0.8, "precision": 0.62,
      "fecha": "2026-06-01", "fuente": "Asociacion", "publico": true },
    { "caracteristica": "peso_destete", "valor": 12, "precision": 0.55,
      "fecha": "2026-06-01", "fuente": "Asociacion", "publico": true }
  ],
  "consanguinidad": 1.2,
  "pesadas": [ { "fecha": "2026-10-01", "kg": 610, "usuario_id": "USR-0009" } ],
  "activo": true,
  "version": 7
}
```

Los datos son de ejemplo y siguen exactamente los nombres del Diccionario de Datos; se omiten los campos comunes `creado` y `modificado`. El árbol genealógico se arma siguiendo los `id` de padre y madre, de documento en documento.

### 7.3 Exportación a planilla

Un documento JSON tiene listas adentro; una planilla tiene filas y columnas. Para exportar se **aplana**: cada dato anidado pasa a ser una columna y cada elemento de una lista, una fila aparte.

| Campo en JSON | En la planilla |
| --- | --- |
| `_id` | Columna ID animal |
| `nombre`, `sexo`, `categoria` | Una columna cada uno |
| `nacimiento.fecha` | Columna Nacimiento |
| `padre.id`, `padre.certeza` | Columnas ID padre y Certeza padre |
| `adn[ ]` | Hoja ADN: una fila por muestra |
| `dep[ ]` | Hoja DEP: una fila por evaluación |
| `pesadas[ ]` | Hoja Pesadas: una fila por pesada |

Así queda la hoja DEP exportada (UTF-8, punto y coma, fechas dd/mm/aaaa y decimales con coma):

```csv
ID animal;Caracteristica;DEP;Precision;Fecha;Fuente;Publico
ANI-0512;peso_nacer;0,8;0,62;01/06/2026;Asociacion;SI
ANI-0512;peso_destete;12;0,55;01/06/2026;Asociacion;SI
```

Los archivos .json viven en una carpeta del hosting fuera de la parte pública y solo los lee PHP (ver Arquitectura); la pantalla P15 genera el .xlsx o el .csv con las reglas del Diccionario de Datos, sección 9.

## 8. Cambios respecto del DERS

El prototipo cambió tres cosas del DERS v2.0. Las tres ya están incorporadas en el DERS 3.0 (sección 11).

| Tema | DERS v2.0 | Prototipo | Motivo |
| --- | --- | --- | --- |
| Especies | Bovinos, ovinos y equinos | Solo bovinos Angus | Mostrar primero la raza más comercializada; las otras se suman por catálogo |
| RRHH | No era un módulo (sueldos fuera de alcance) | Módulo nuevo: legajos, tareas, asistencia y capacitaciones | Lo pide la consigna del prototipo; la liquidación de sueldos sigue afuera |
| Base de datos | MySQL relacional; JSON solo para intercambio | Base documental JSON no relacional | Ver 8.1 |

### 8.1 Relacional vs. no relacional

Una base **relacional** guarda los datos en tablas con columnas fijas que se unen por claves. Una base **no relacional** (documental) guarda cada cosa como un documento JSON que puede traer sus datos adentro.

| Aspecto | Relacional (MySQL) | No relacional (documentos JSON) |
| --- | --- | --- |
| Cómo guarda | Tablas: animales, dep, pesadas, cada una aparte | Un documento por animal con sus DEP y pesadas adentro |
| Estructura | Fija: se define antes con columnas y tipos | Flexible: un documento puede tener campos que otro no |
| Leer una ficha | Junta varias tablas con JOIN | Lee un solo documento |
| Agregar un dato nuevo | Hay que modificar la tabla | Se agrega el campo en los documentos que lo usen |
| Integridad | La base controla las claves foráneas | La controla el programa |
| Mejor para | Dinero, stock, datos que no pueden quedar inconsistentes | Fichas variadas, prototipos, datos que cambian de forma |

**Por qué no relacional en el prototipo:** la ficha del animal se muestra completa de una vez, las DEP cambian según la raza y la evaluación, y exportar un documento a planilla es directo. Como contra, el sistema tiene que validar por código que un `padre.id` apunte a un animal que exista. Para la versión final se puede volver a MySQL en finanzas y ventas, donde la integridad pesa más.

## 9. Trazabilidad y fuentes

### 9.1 Pantalla → requisito del DERS

| Pantalla | Requisitos del DERS 3.1 | Casos de uso |
| --- | --- | --- |
| P01 Inicio de sesión | RF-01 a RF-03 | CU-01 |
| P02 Panel de inicio | RF-04, RF-05, RF-82, RF-95 | CU-02, CU-14, CU-15 |
| P03 Árbol genealógico | RF-18 a RF-22, RF-26 | CU-03 |
| P04 Ficha ADN y DEP | RF-23 a RF-25 | CU-04 |
| P05 Planificador de cruzas | RF-26 a RF-28 | CU-05 |
| P06 Proyectos de clonación | RF-35 a RF-50 | CU-06 |
| P07 Banco genético, tanques e instalaciones | RF-51 a RF-53, RF-55, RF-88, RF-89 | CU-07, CU-08 |
| P08 Rodeo y reproducción | RF-08 a RF-17, RF-29 a RF-34, RF-56 a RF-67, RF-97, RF-98 | CU-09, CU-10, CU-11 |
| P09 Finanzas y compras | RF-78 a RF-81 | CU-16 |
| P10 Personal y tareas | RF-70, RF-90 a RF-94 | CU-12, CU-13 |
| P11 Ventas y remates | RF-14, RF-72, RF-74 a RF-77 | CU-18 |
| P12 a P14 Lado cliente | RF-73; niveles N0 y N1 | CU-17 |
| P15 Exportar a planilla | RF-83, RF-86, RF-96 | CU-19 |

### 9.2 Fuentes

- [Bichos de Campo — stock bovino oficial al cierre de 2025](https://bichosdecampo.com/segun-datos-oficiales-el-stock-bovino-nacional-volvio-a-caer-no-supera-los-51-millones-de-cabezas-y-no-crece-desde-2021/)
- [Bichos de Campo — Angus inaugura su centro de remates en Cañuelas](https://bichosdecampo.com/angus-esta-de-festejo-con-la-inauguracion-de-su-propio-centro-de-remates-en-el-mercado-agroganadero-de-canuelas)
- [Agrofy News — precios de remates ganaderos](https://news.agrofy.com.ar/tags/remate-ganadero?page=3)
- [InfoMoney/Reuters — caballos clonados y editados en Argentina](https://www.infomoney.com.br/?p=3005723)
- Documentos del proyecto: [DERS 3.1](1-DERS.md), [Diccionario de Datos](2-Diccionario-de-Datos.md), [Casos de Uso](3-Casos-de-Uso.md), [Diagrama Entidad-Relación](4-Diagrama-Entidad-Relacion.md) y [Arquitectura](5-Arquitectura.md)

## Anexo · Preguntas al dueño de la cabaña

Estas son las preguntas para el relevamiento con el cabañero, como si fuera el cliente que pide el software. Las preguntas del negocio (qué es una cabaña, cómo funciona, cuál deja más plata y cuál se comercializa más) ya están respondidas en la sección 2.

### Genética

1. ¿Cómo elige hoy qué toro cruza con qué vaca?
2. ¿Con qué laboratorio verifica el ADN y cuánto tarda en llegar el resultado?
3. ¿Cada cuánto le manda la asociación de raza las DEP nuevas y en qué formato?
4. ¿Qué nivel de consanguinidad considera demasiado alto?
5. ¿Hace o piensa hacer clonación? ¿Con laboratorio propio o contratado?

### Equipamiento y conservación

1. ¿Cuántos tanques de nitrógeno tiene y cada cuánto los recarga?
2. ¿Cómo sabe hoy dónde está guardada cada pajuela o embrión?
3. ¿Qué pasa si un tanque se queda sin nitrógeno? ¿A quién hay que avisar?
4. ¿Los establos y la sala de tanques tienen control de temperatura? ¿Qué rango es el correcto?

### Producción animal

1. ¿Cuántos animales tiene y en cuántos potreros?
2. ¿Cada cuánto pesa a los animales y quién lo carga?
3. ¿Cómo registra hoy los servicios, las preñeces y los partos?
4. ¿Hay señal de celular en la manga y en los potreros?

### Administración y RRHH

1. ¿Quiénes trabajan en la cabaña y qué hace cada uno?
2. ¿Quién tiene que ver los números de plata y quién no?
3. ¿Cómo asigna hoy las tareas del día al personal de campo?
4. ¿Qué datos de cada empleado necesita guardar?

### Ventas y cliente

1. ¿Dónde vende más: remates, exposiciones o venta directa?
2. ¿Qué mira primero un comprador antes de pagar un toro?
3. ¿Qué datos del animal quiere mostrar en el catálogo y cuáles no?
4. ¿Cómo le llegan hoy las consultas de los clientes?

### El sistema

1. ¿Desde qué equipos lo van a usar: computadora, celular o los dos?
2. ¿Qué planillas usa hoy y qué información tienen?
3. ¿Qué informe le gustaría ver todas las mañanas al entrar?
