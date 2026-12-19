<?php
// Cerrar sesión: borra los datos de la sesión y vuelve al login.
session_start();

$_SESSION = [];
session_destroy();

header('Location: ../index.html');
exit;
