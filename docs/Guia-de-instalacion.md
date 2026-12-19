# Guía de instalación — SIGEC

Cómo poner a andar SIGEC en una computadora con XAMPP (para revisarlo) y cómo subirlo a un hosting compartido con cPanel.

## Qué hay en la carpeta

```text
genetica_soft/
├── public_html/     lo único que ve el navegador (pantallas, estilos y la API en PHP)
│   └── api/configuracion.php   ← el ÚNICO archivo con rutas: dónde están los datos y los documentos
├── sigec_datos/     los datos (archivos .json). Nunca se abre desde el navegador
├── docs/            los documentos del proyecto (los lee el administrador general dentro del sistema)
├── herramientas/    scripts que se corren una vez desde la terminal (crear los datos de ejemplo, etc.)
└── pruebas/         las pruebas automáticas
```

`sigec_datos/`, `docs/`, `herramientas/` y `pruebas/` tienen cada una un archivo `.htaccess` que las bloquea para el navegador.

## Parte 1 · En una computadora con XAMPP

### Lo que hace falta

- **XAMPP** con PHP 8.1 o más nuevo (se baja de apachefriends.org).
- Un navegador actualizado (Chrome, Firefox o Edge).

### Paso a paso

1. **Copiar la carpeta.** Copiar `genetica_soft` completa dentro de `C:\xampp\htdocs\`. Tiene que quedar `C:\xampp\htdocs\genetica_soft\public_html\index.html`.
2. **Encender Apache.** Abrir el XAMPP Control Panel y tocar **Start** en la fila de Apache. Se tiene que poner verde. MySQL no hace falta: SIGEC guarda todo en archivos JSON.
3. **Abrir SIGEC.** En el navegador, ir a `http://localhost/genetica_soft/public_html/`. Aparece la pantalla **Iniciar sesión**.
4. **Entrar.** Con cualquiera de los usuarios de prueba. Todos usan la clave `CabanaDemo26`. Para la presentación también está **Entrar como…**, abajo del formulario: un botón por rol que entra por el mismo login (modo demo, se prende y se apaga con la línea `const MODO_DEMO = true;` de `public_html/api/configuracion.php`).

| Usuario | Rol | Entra a |
| --- | --- | --- |
| `propietario` | R01 Propietario / Director | Panel de inicio (tablero gerencial) |
| `gerente` | R02 Gerente general | Panel de inicio (tablero gerencial) |
| `finanzas` | R03 Administrativo de finanzas | Finanzas y compras |
| `comercial` | R04 Administrativo comercial | Ventas y remates |
| `compras` | R05 Encargado de compras y stock | Finanzas y compras |
| `veterinario` | R06 Médico veterinario | Rodeo y reproducción |
| `reproduccion` | R07 Técnico en reproducción | Rodeo y reproducción |
| `laboratorio` | R08 Técnico de laboratorio | Proyectos de clonación |
| `capataz` | R09 Encargado de campo | Rodeo y reproducción |
| `operario` | R10 Operario de campo | Rodeo y reproducción |
| `genetista` | R11 Genetista | Árbol genealógico |
| `biotecnologo` | R12 Biotecnólogo | Proyectos de clonación |
| `agronomo` | R13 Ingeniero agrónomo | Rodeo y reproducción |
| `admin` | R14 Administrador del sistema | Panel de inicio (gestión de usuarios) |
| `auditor` | R15 Administrador general (solo lectura) | Panel de inicio (documentos del proyecto) |

El **catálogo público** no necesita usuario: `http://localhost/genetica_soft/public_html/catalogo.html`.

### Volver a los datos de ejemplo

Si los datos quedaron cambiados por pruebas anteriores, se recrean con un solo comando. Con Apache encendido, abrir una terminal (en el XAMPP Control Panel, botón **Shell**) y escribir:

```text
cd C:\xampp\htdocs\genetica_soft
C:\xampp\php\php.exe herramientas\recrear_datos_de_prueba.php --confirmar
```

El script **no borra** nada: mueve los datos actuales a `sigec_datos\respaldos\<fecha-hora>\` y crea de nuevo:

- los 15 roles con sus permisos;
- los 15 usuarios con la clave `CabanaDemo26`, ninguno bloqueado;
- las especies y el establecimiento;
- los 28 animales de ejemplo (Capitán 512 y su familia, las familias de consanguinidad y los reproductores en venta), más una cría nacida en un parto de ejemplo y ya vendida;
- los documentos del proyecto;
- datos de ejemplo en todos los módulos, para que ninguna pantalla quede vacía: proveedores, clientes con consultas del catálogo, instalaciones con temperaturas, tanques con pajuelas y embriones, pesadas, sanidad, traslados, alimentación, servicios con preñez y parto, planes de cruza, un proyecto de clonación en curso, una venta con un pago, ingresos y egresos, legajos con asistencia y tareas de campo. Las fechas se calculan desde el día en que se corre el script.

### Correr las pruebas automáticas

Con Apache encendido:

```text
C:\xampp\php\php.exe pruebas\correr_todas.php
```

Al final tiene que decir **"Las 20 pruebas automáticas pasaron."** Las pruebas trabajan en `pruebas\datos_prueba\` y no cambian los datos de `sigec_datos\`.

### Si algo no anda

| Qué pasa | Qué hacer |
| --- | --- |
| Apache no se pone verde | Otro programa usa el puerto 80 (por ejemplo, Skype o IIS). Cerrarlo, o cambiar el puerto en **Config → httpd.conf** (`Listen 8080`) y entrar a `http://localhost:8080/genetica_soft/public_html/` |
| "No se pudo conectar con el servidor" | Apache está apagado: tocar **Start** |
| Se ve el contenido de un .json al abrir `http://localhost/genetica_soft/sigec_datos/colecciones/usuarios.json` | Apache no está leyendo los `.htaccess`. En `httpd.conf`, el bloque de `htdocs` tiene que tener `AllowOverride All` (XAMPP ya lo trae así) |
| Una cuenta está bloqueada | Entrar como `admin`, ir a **Gestión de usuarios (P02)** y tocar **Desbloquear**. A la cuenta `admin` la desbloquea `propietario` |

## Parte 2 · En un hosting compartido con cPanel

### 1. Dónde va cada carpeta

En cPanel, lo que se ve desde internet es la carpeta `public_html` de la cuenta. Los datos van **afuera**, al lado, donde el navegador no llega (RNF-09):

```text
/home/tu_usuario/
├── public_html/       ← el CONTENIDO de genetica_soft/public_html (index.html, css/, js/, api/, ...)
├── sigec_datos/       ← la carpeta sigec_datos completa
└── docs/              ← la carpeta docs completa
```

`herramientas/` y `pruebas/` **no se suben**: se usan en la computadora, antes de subir. Hay una sola excepción: para la recuperación de acceso por fuera del sistema (CU-22, RF-99), el desarrollador puede subir `herramientas/` a `/home/tu_usuario/herramientas/`, al lado de `sigec_datos/` y nunca dentro de `public_html`, y correr `recuperar_acceso.php` desde la **Terminal** de cPanel, con la autorización del propietario.

Con esta ubicación, `public_html/api/configuracion.php` no se toca: busca los datos dos carpetas arriba de `api/`, que es justo `/home/tu_usuario/`. Si el hosting usa otra ubicación, se cambian solo las dos líneas `SIGEC_RAIZ_DATOS` y `SIGEC_CARPETA_DOCUMENTOS` de ese archivo.

### 2. Preparar en la computadora, antes de subir

1. Recrear los datos de ejemplo, como en la Parte 1. Así se sube un estado limpio.
2. **Apagar el modo demo: en el hosting, `MODO_DEMO = false`.** En `public_html/api/configuracion.php`, cambiar la línea a `const MODO_DEMO = false;`. Así el login no muestra **Entrar como…** y el servidor rechaza con 403 cualquier entrada demo.
3. Comprimir por separado:
   - el **contenido** de `public_html` (no la carpeta), por ejemplo en `web.zip`;
   - `sigec_datos` en `datos.zip`;
   - `docs` en `docs.zip`.

### 3. Subir con el Administrador de archivos de cPanel

1. Entrar a cPanel → **Administrador de archivos**.
2. Abrir `public_html`, tocar **Cargar**, subir `web.zip`, y después clic derecho → **Extraer**. Borrar el .zip.
3. Volver a la carpeta de inicio (`/home/tu_usuario/`), subir `datos.zip` y `docs.zip`, y extraerlos ahí. Tienen que quedar `/home/tu_usuario/sigec_datos/` y `/home/tu_usuario/docs/`.
4. Activar **Mostrar archivos ocultos** (botón **Configuración**) y revisar que estén los `.htaccess`: en `public_html/`, en `public_html/parciales/` y en `sigec_datos/`.

### 4. Versión de PHP y errores

1. cPanel → **MultiPHP Manager** (o **Seleccionar versión de PHP**): elegir **PHP 8.1** o más nuevo para el dominio.
2. cPanel → **MultiPHP INI Editor**: poner `display_errors` en **Off** y `log_errors` en **On**. Así un error de PHP nunca muestra rutas del servidor en la pantalla.

El `.htaccess` de `public_html` ya intenta apagarlos, pero solo funciona si el hosting usa PHP como módulo de Apache. Por eso conviene hacerlo también desde cPanel.

### 5. Permisos de las carpetas

PHP tiene que poder **escribir** en `sigec_datos/colecciones/`: ahí guarda los datos, los archivos de bloqueo `.lock` y los temporales `.tmp`.

| Qué | Permiso |
| --- | --- |
| Carpetas (`public_html` y todo lo de adentro, `docs`) | 755 |
| Archivos (`.php`, `.html`, `.css`, `.js`, `.md`) | 644 |
| `sigec_datos/`, `sigec_datos/colecciones/` y `sigec_datos/respaldos/` | 755 (si al guardar aparece un error de escritura, 775) |
| Archivos `.json` de `sigec_datos/colecciones/` | 644 (si no se pueden guardar cambios, 664) |

Nunca usar 777: deja la carpeta abierta a cualquier proceso del servidor.

### 6. HTTPS (RNF-03)

1. cPanel → **Estado de SSL/TLS** (o **SSL/TLS Status**): activar **AutoSSL** para el dominio. La mayoría de los hostings lo da gratis con Let's Encrypt.
2. cPanel → **Dominios**: activar **Forzar redireccionamiento HTTPS**. Si no aparece esa opción, agregar al principio de `public_html/.htaccess`:

```apache
RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

3. Abrir `http://tu-dominio/`: tiene que pasar solo a `https://` con el candado.

### 7. Cambiar la clave de prueba `CabanaDemo26` (obligatorio)

Todos los usuarios de ejemplo tienen la misma clave, y está escrita en esta guía. Antes de mostrar el sistema hay que cambiarla, desde el mismo SIGEC:

1. Entrar como `admin` con `CabanaDemo26` → **Cambiar mi clave** y elegir una clave nueva, de al menos 8 caracteres.
2. Entrar a **Gestión de usuarios (P02)** y, en cada usuario, tocar **Nueva clave provisoria**. El sistema la muestra una sola vez: anotarla y entregársela a la persona.
3. Cada persona entra con su clave provisoria, y el sistema la obliga a elegir una nueva antes de mostrarle cualquier pantalla (RN-39).

Para la cuenta `propietario` vale lo mismo; si queda bloqueada, la desbloquea el R14 (RN-37).

### 8. Probar que quedó bien

| Qué | Cómo | Tiene que pasar |
| --- | --- | --- |
| El sitio abre | `https://tu-dominio/` | Pantalla **Iniciar sesión** |
| Los datos no se ven | Los datos están fuera de `public_html`, así que no tienen dirección web | No hay forma de abrirlos desde el navegador |
| El modo demo está apagado | `https://tu-dominio/api/login.php?accion=demo` | Error 403 y el login sin **Entrar como…** |
| Los pedazos de página no se abren | `https://tu-dominio/parciales/barra.php` | Error 403 (prohibido) |
| Se puede guardar | Entrar como `capataz` → **P08 · Rodeo y reproducción** → **Pesadas** → cargar una pesada | Aviso verde "✓ Correcto: Se guardó." |
| El catálogo es público | `https://tu-dominio/catalogo.html` sin iniciar sesión | Se ven los reproductores en venta |

### 9. Copias de seguridad (RNF-21)

Activar en cPanel → **Copias de seguridad** (o **JetBackup**, según el hosting) la copia diaria de la cuenta, y bajar de vez en cuando `sigec_datos/` a otra computadora. Restaurar es volver a subir esa carpeta.
