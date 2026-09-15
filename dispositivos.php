<?php

session_start();

require_once "../conexion.php";

if (!isset($_SESSION["tipo"]) || $_SESSION["tipo"] !== "cliente") {
    header("Location: ../login.php");
    exit;
}

$id_cliente = $_SESSION["id"];

$sql = "SELECT *
        FROM Dispositivo
        WHERE id_cliente = ?";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id_cliente);
$stmt->execute();

$resultado = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <title>Mis dispositivos - IMYA SOLUTIONS</title>

</head>

<body>

    <h1>IMYA SOLUTIONS</h1>

    <h2>Mis dispositivos</h2>

    <p>
        Cliente:
        <strong>
            <?php echo $_SESSION["nombre"] . " " . $_SESSION["apellido"]; ?>
        </strong>
    </p>

    <hr>

    <?php if ($resultado->num_rows > 0): ?>

        <?php while ($dispositivo = $resultado->fetch_assoc()): ?>

            <div>

                <h3>
                    <?php
                    echo $dispositivo["marca"] . " "
                       . $dispositivo["modelo"];
                    ?>
                </h3>

                <p>
                    <strong>Tipo:</strong>
                    <?php echo $dispositivo["tipo_dispositivo"]; ?>
                </p>

                <p>
                    <strong>Número de serie:</strong>
                    <?php echo $dispositivo["nro_serie"]; ?>
                </p>

                <p>
                    <strong>Estado físico:</strong>
                    <?php echo $dispositivo["estado_fisico"]; ?>
                </p>

                <p>
                    <strong>Falla informada:</strong>
                    <?php echo $dispositivo["descripcion_falla"]; ?>
                </p>

                <p>
                    <strong>Fecha de registro:</strong>
                    <?php echo $dispositivo["fecha_registro"]; ?>
                </p>

            </div>

            <hr>

        <?php endwhile; ?>

    <?php else: ?>

        <p>No tenés dispositivos registrados.</p>

    <?php endif; ?>

    <br>

    <a href="../cliente.php">
        Volver al panel
    </a>

</body>

</html>