# SIGEC · Sistema Integral de Gestión Genética de Cabaña

| Inicio de sesión | Árbol genealógico |
| --- | --- |
| ![Pantalla de inicio de sesión de SIGEC](docs/capturas/login.png) | ![Árbol genealógico de tres generaciones de Capitán 512](docs/capturas/arbol.png) |

Software para una cabaña de **Angus colorado** que hace cruzamiento genético y clonación, con énfasis en la genética: genealogía con la certeza de cada vínculo, ADN, DEP, planificación de cruzas con cálculo de consanguinidad, banco genético, rodeo, ventas y un catálogo público para los clientes.

Trabajo práctico de la materia Algoritmos (Gonzalo Navarro, 2026). **Todos los datos son ficticios.**

## Qué hace

- **Genética:** ficha de cada animal con ADN y DEP, árbol genealógico de 3 a 5 generaciones (verde = verificado por ADN, amarillo = declarado), planificador de cruzas con la consanguinidad esperada (coeficiente de Wright) y un aviso cuando supera el 6,25 %.
- **Clonación:** proyectos por etapas en orden fijo, desde la autorización firmada hasta el cierre.
- **Producción animal:** pesadas, sanidad con vencimientos, servicios, preñez con fecha probable de parto, partos, traslados entre potreros y alimentación.
- **Equipamiento:** tanques de nitrógeno con alerta de nivel y recarga, pajuelas y embriones, y temperatura de las instalaciones.
- **Comercial y administración:** clientes, ventas con cuenta corriente, proveedores, ingresos y egresos, legajos con asistencia y tareas.
- **Lado cliente, sin iniciar sesión:** catálogo de reproductores en venta, ficha pública con pedigrí y un formulario de consulta que da un código para seguirla en "Mi consulta".
- **Para todos:** exportación a Excel (.xlsx y .csv) de lo que cada rol puede ver, y registro de actividad con "antes → después".

## Qué hace cada rol

El permiso se controla en el servidor según una matriz de 15 roles: si un rol no tiene acceso, la API responde 403, no alcanza con ocultar el botón. Hay un usuario de prueba por rol.

| Rol | Usuario de prueba | Qué hace |
| --- | --- | --- |
| R01 Propietario / Director | `propietario` | Ve todos los indicadores, aprueba planes de cruza y proyectos de clonación, y desbloquea al administrador del sistema. |
| R02 Gerente general | `gerente` | Lo mismo que el propietario para leer y aprobar, y además maneja los legajos del personal. |
| R03 Administrativo de finanzas | `finanzas` | Carga ingresos y egresos y cobra ventas. Nunca ve genealogía, ADN ni DEP. |
| R04 Administrativo comercial | `comercial` | Responde las consultas del catálogo, registra ventas y carga clientes y proveedores. |
| R05 Encargado de compras y stock | `compras` | Ve qué tanque hay que recargar y carga proveedores. |
| R06 Médico veterinario | `veterinario` | Carga sanidad, diagnostica preñeces y registra partos. |
| R07 Técnico en reproducción | `reproduccion` | Registra servicios, carga el banco genético y las etapas de clonación. |
| R08 Técnico de laboratorio | `laboratorio` | Controla el nivel de los tanques, carga temperaturas y etapas de clonación. |
| R09 Encargado de campo | `capataz` | Da de alta animales y registra traslados, alimentación, bajas y potreros. |
| R10 Operario de campo | `operario` | Carga pesadas, traslados y alimentación. |
| R11 Genetista | `genetista` | Árbol genealógico, alta de animales, ADN, DEP, registros y planes de cruza. |
| R12 Biotecnólogo de clonación | `biotecnologo` | Crea los proyectos de clonación y los sigue por etapas. |
| R13 Ingeniero agrónomo | `agronomo` | Maneja potreros, traslados, alimentación e instalaciones. |
| R14 Administrador del sistema | `admin` | Crea usuarios, los bloquea o desbloquea y ve el registro de actividad. No ve finanzas ni clonación. |
| R15 Administrador general (auditor) | `auditor` | Lee todos los módulos sin poder cambiar nada y lee los documentos del proyecto. |

Todos los usuarios de prueba usan la clave **`CabanaDemo26`**. Con el modo demostración prendido, la pantalla de inicio de sesión muestra además un botón por rol ("Entrar como…"), que pasa por el mismo login.

## Tecnologías

- **PHP 8.1 o más nuevo**, sin frameworks ni librerías externas.
- **Base de datos no relacional en archivos JSON:** 21 colecciones vinculadas por id, con escritura atómica, bloqueo de archivo y control de versión para que dos personas no se pisen.
- **HTML, CSS y JavaScript sin librerías.** Los datos se muestran siempre como texto, nunca como HTML.
- **Apache** (XAMPP en la computadora, cPanel en el hosting), con `.htaccess` para que la carpeta de datos no se pueda abrir desde el navegador.
- **Seguridad:** contraseñas con `password_hash` y `password_verify`, sesión que vence a los 30 minutos sin uso, bloqueo a los 5 intentos y auditoría de cada cambio y de cada ingreso.
- **Pruebas automáticas en PHP:** 20 archivos que se corren desde la terminal y trabajan en una carpeta aparte.
- Fuentes Inter y Merriweather (Google Fonts). Íconos y logo propios en SVG.

## Instalarlo en XAMPP

1. Instalar [XAMPP](https://www.apachefriends.org/) con PHP 8.1 o más nuevo.
2. Copiar o clonar el repositorio en `C:\xampp\htdocs\genetica_soft`. El nombre de la carpeta importa: las pruebas usan esa dirección.
   ```text
   cd C:\xampp\htdocs
   git clone <dirección-del-repositorio> genetica_soft
   ```
3. Abrir el XAMPP Control Panel y tocar **Start** en Apache. MySQL no hace falta.
4. Crear los datos de ejemplo. El repositorio no trae datos: se generan con un comando, con las fechas calculadas desde el día en que se corre.
   ```text
   cd C:\xampp\htdocs\genetica_soft
   C:\xampp\php\php.exe herramientas\recrear_datos_de_prueba.php --confirmar
   ```
5. Abrir `http://localhost/genetica_soft/public_html/` y entrar con cualquier usuario de la tabla y la clave `CabanaDemo26`.

**Correr las pruebas automáticas** (con Apache encendido):

```text
C:\xampp\php\php.exe pruebas\correr_todas.php
```

Al final tiene que decir "Las 20 pruebas automáticas pasaron".

**En un hosting**, antes de mostrarlo:

- poner `const MODO_DEMO = false;` en `public_html/api/configuracion.php`;
- cambiar la clave de prueba desde el mismo sistema.

Los pasos completos para cPanel están en la [Guía de instalación](docs/Guia-de-instalacion.md).

## Estructura

```text
genetica_soft/
├── public_html/      lo único que ve el navegador: páginas, CSS, JS, imágenes
│   ├── api/          la lógica en PHP (permisos, reglas, acceso a datos)
│   └── parciales/    pedazos de página comunes (barra superior y lateral)
├── sigec_datos/      las colecciones JSON; bloqueada para el navegador
├── herramientas/     scripts de una sola vez (crear o recrear los datos de ejemplo)
├── pruebas/          las 20 pruebas automáticas
└── docs/             la documentación del proyecto
```

## Documentación

| N.º | Documento | Para qué |
| --- | --- | --- |
| 0 | [Índice](docs/0-Indice.md) | Las versiones de cada documento |
| 1 | [DERS](docs/1-DERS.md) | Requisitos: 99 funcionales, 39 reglas de negocio y la matriz de permisos |
| 2 | [Diccionario de Datos](docs/2-Diccionario-de-Datos.md) | Cada colección y cada campo |
| 3 | [Casos de Uso](docs/3-Casos-de-Uso.md) | 23 casos de uso |
| 4 | [Diagrama Entidad-Relación](docs/4-Diagrama-Entidad-Relacion.md) | Cómo se vinculan las colecciones |
| 5 | [Arquitectura](docs/5-Arquitectura.md) | Las capas y dónde va cada cosa |
| 6 | [Estrategia de Pruebas](docs/6-Estrategia-de-Pruebas.md) | 115 casos de prueba y el registro de defectos |
| 7 | [Manual de Usuario](docs/7-Manual-de-Usuario.md) | Qué hace cada rol, paso a paso |
| 8 | [Prototipo](docs/8-Prototipo.md) | El ideal: pantallas, guía de estilo y logo |
| — | [Guía de instalación](docs/Guia-de-instalacion.md) | XAMPP y hosting con cPanel |

Los documentos de arriba son la versión en texto. Los originales en PDF, con todos los diagramas, están en [`docs/pdf/`](docs/pdf/): [DERS](docs/pdf/1-DERS.pdf), [Diccionario de Datos](docs/pdf/2-Diccionario-de-Datos.pdf), [Casos de Uso](docs/pdf/3-Casos-de-Uso.pdf), [Entidad-Relación](docs/pdf/4-Diagrama-Entidad-Relacion.pdf), [Arquitectura](docs/pdf/5-Arquitectura.pdf), [Prototipo](docs/pdf/8-Prototipo.pdf) y el [diagrama de flujo del sistema](docs/pdf/9-Diagrama-de-flujo.pdf).
