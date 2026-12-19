<?php
// Configuración de SIGEC: el ÚNICO archivo que hay que tocar al cambiar de computadora o de hosting.
// Lo cargan todas las api/ (a través de datos/coleccion.php) y el login.
//
// Las rutas son relativas a esta carpeta (public_html/api/). Sirven igual en XAMPP y en un hosting
// con cPanel, mientras sigec_datos/ y docs/ estén al lado de public_html/, nunca adentro:
//   XAMPP:   C:\xampp\htdocs\genetica_soft\public_html\   y   C:\xampp\htdocs\genetica_soft\sigec_datos\
//   cPanel:  /home/usuario/public_html/                   y   /home/usuario/sigec_datos/
// Si el hosting los pone en otro lugar, se cambian SOLO estas dos líneas.

define('SIGEC_RAIZ_DATOS', __DIR__ . '/../../sigec_datos/');   // datos: fuera de lo público (RNF-09)
define('SIGEC_CARPETA_DOCUMENTOS', __DIR__ . '/../../docs/');   // los documentos que lee el R15 (RF-95)

date_default_timezone_set('America/Argentina/Buenos_Aires');

// La carpeta de las colecciones. Desde la terminal se puede cambiar con la variable de entorno
// SIGEC_CARPETA_DATOS, para que las pruebas y los scripts trabajen en otra carpeta (Apache no la usa).
if (!defined('SIGEC_CARPETA_DATOS')) {
    $carpeta_entorno = PHP_SAPI === 'cli' ? getenv('SIGEC_CARPETA_DATOS') : false;
    define('SIGEC_CARPETA_DATOS', $carpeta_entorno ?: SIGEC_RAIZ_DATOS . 'colecciones/');
}

// Modo demo para la presentación: el login muestra "Entrar como…" con un botón por rol.
// Se apaga cambiando esta línea a false. En el hosting, MODO_DEMO = false.
const MODO_DEMO = true;
// Clave de los usuarios de prueba. La usa solo login.php y solo si MODO_DEMO es true: nunca llega al navegador.
const CLAVE_DEMO = 'CabanaDemo26';
