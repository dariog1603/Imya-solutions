<?php

session_start();

// Vaciar todas las variables de sesión
$_SESSION = [];

// Borrar la cookie de sesión del navegador (si existe)
if (ini_get("session.use_cookies")) {

    $parametros = session_get_cookie_params();

    setcookie(
        session_name(),
        "",
        time() - 42000,
        $parametros["path"],
        $parametros["domain"],
        $parametros["secure"],
        $parametros["httponly"]
    );

}

// Destruir la sesión en el servidor
session_destroy();

header("Location: login.php");
exit;

?>
