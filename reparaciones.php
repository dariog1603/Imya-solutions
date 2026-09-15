<?php

session_start();

require_once "../conexion.php";

if (!isset($_SESSION["tipo"]) || $_SESSION["tipo"] !== "cliente") {
    header("Location: ../login.php");
    exit;
}

$id_cliente = intval($_SESSION["id"]);

$sql = "SELECT
            r.id_reparacion,
            r.diagnostico,
            r.estado,
            r.fecha_ingreso,
            r.fecha_estimada_entrega,
            r.fecha_entrega_real,
            r.id_tecnico,
            d.tipo_dispositivo,
            d.marca,
            d.modelo,
            d.nro_serie
        FROM Reparacion r
        INNER JOIN Dispositivo d
            ON r.id_dispositivo = d.id_dispositivo
        WHERE d.id_cliente = ?
        ORDER BY r.fecha_ingreso DESC";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id_cliente);
$stmt->execute();

$resultado = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <title>Mis reparaciones - IMYA SOLUTIONS</title>

</head>

<body>

    <h1>IMYA SOLUTIONS</h1>

    <h2>Mis reparaciones</h2>

    <p>
        Cliente:
        <strong>
            <?php
            echo htmlspecialchars(
                $_SESSION["nombre"] . " " .
                $_SESSION["apellido"]
            );
            ?>
        </strong>
    </p>

    <hr>

    <?php if ($resultado->num_rows > 0): ?>

        <?php while ($reparacion = $resultado->fetch_assoc()): ?>

            <div>

                <h3>
                    Reparación #<?php
                    echo intval($reparacion["id_reparacion"]);
                    ?>
                </h3>

                <p>
                    <strong>Dispositivo:</strong>
                    <?php
                    echo htmlspecialchars(
                        $reparacion["marca"] . " " .
                        $reparacion["modelo"]
                    );
                    ?>
                </p>

                <p>
                    <strong>Tipo:</strong>
                    <?php
                    echo htmlspecialchars(
                        $reparacion["tipo_dispositivo"]
                    );
                    ?>
                </p>

                <p>
                    <strong>Número de serie:</strong>
                    <?php
                    echo htmlspecialchars(
                        $reparacion["nro_serie"]
                    );
                    ?>
                </p>

                <p>
                    <strong>Estado:</strong>
                    <?php
                    echo htmlspecialchars(
                        $reparacion["estado"]
                    );
                    ?>
                </p>

                <p>
                    <strong>Diagnóstico:</strong>
                    <?php
                    echo htmlspecialchars(
                        $reparacion["diagnostico"]
                    );
                    ?>
                </p>

                <p>
                    <strong>Fecha de ingreso:</strong>
                    <?php
                    echo htmlspecialchars(
                        $reparacion["fecha_ingreso"]
                    );
                    ?>
                </p>

                <p>
                    <strong>Entrega estimada:</strong>
                    <?php
                    echo htmlspecialchars(
                        $reparacion["fecha_estimada_entrega"]
                    );
                    ?>
                </p>

                <?php if (!empty($reparacion["fecha_entrega_real"])): ?>

                    <p>
                        <strong>Entrega realizada:</strong>
                        <?php
                        echo htmlspecialchars(
                            $reparacion["fecha_entrega_real"]
                        );
                        ?>
                    </p>

                <?php endif; ?>

                <br>

                <?php if (!empty($reparacion["id_tecnico"])): ?>

                    <a href="../chat/chat.php?id_reparacion=<?php
                        echo intval($reparacion["id_reparacion"]);
                    ?>">
                        💬 Abrir chat de esta reparación
                    </a>

                <?php else: ?>

                    <p>
                        <strong>
                            Todavía no hay un técnico asignado.
                        </strong>
                    </p>

                <?php endif; ?>

                <hr>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <p>
            No tenés reparaciones registradas.
        </p>

    <?php endif; ?>

    <br>

    <a href="../cliente.php">
        Volver al panel
    </a>

</body>

</html>