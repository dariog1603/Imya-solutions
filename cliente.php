<?php

session_start();

if (!isset($_SESSION["tipo"]) || $_SESSION["tipo"] !== "cliente") {
    header("Location: login.php");
    exit;
}

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Panel del Cliente - IMYA SOLUTIONS</title>
</head>

<body>

    <h1>IMYA SOLUTIONS</h1>

    <h2>Panel del Cliente</h2>

    <p>
        Bienvenido,
        <strong>
            <?php
            echo htmlspecialchars(
                $_SESSION["nombre"] . " " . $_SESSION["apellido"]
            );
            ?>
        </strong>
    </p>

    <hr>

    <h3>Opciones</h3>

    <ul>

        <li>
            <a href="cliente/dispositivos.php">
                Mis dispositivos
            </a>
        </li>

        <li>
            <a href="cliente/reparaciones.php">
                Mis reparaciones
            </a>
        </li>

        <li>
            <a href="chat/chat.php">
                Chat con el técnico
            </a>
        </li>

    </ul>

    <br>

    <a href="logout.php">
        Cerrar sesión
    </a>

</body>

</html>