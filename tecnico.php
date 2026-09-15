<?php

session_start();

if (!isset($_SESSION["tipo"]) || $_SESSION["tipo"] !== "tecnico") {
    header("Location: login.php");
    exit;
}

?>

<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <title>Panel Técnico - IMYA SOLUTIONS</title>

</head>

<body>

    <h1>IMYA SOLUTIONS</h1>

    <h2>Panel del Técnico</h2>

    <p>

        Bienvenido,

        <strong>

            <?php

            echo htmlspecialchars(
                $_SESSION["nombre"]
                . " "
                . $_SESSION["apellido"]
            );

            ?>

        </strong>

    </p>

    <hr>

    <h3>Opciones</h3>

    <ul>

        <!-- REPARACIONES -->

        <li>

            <a href="tecnico/reparaciones.php">

                🔧 Reparaciones pendientes

            </a>

        </li>


        <!-- CHAT -->

        <li>

            <a href="chat/chat.php">

                💬 Chat con clientes

            </a>

        </li>

    </ul>

    <br>

    <a href="logout.php">

        🚪 Cerrar sesión

    </a>

</body>

</html>