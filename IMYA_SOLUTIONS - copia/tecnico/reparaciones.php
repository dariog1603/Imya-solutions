<?php

session_start();

require_once "../conexion.php";

if (!isset($_SESSION["tipo"]) || $_SESSION["tipo"] !== "tecnico") {
    header("Location: ../login.php");
    exit;
}

$id_tecnico = intval($_SESSION["id"]);

$sql = "SELECT
            r.id_reparacion,
            r.diagnostico,
            r.estado,
            r.fecha_ingreso,
            r.fecha_estimada_entrega,

            c.nombre AS nombre_cliente,
            c.apellido AS apellido_cliente,
            c.telefono,

            d.tipo_dispositivo,
            d.marca,
            d.modelo,
            d.nro_serie,
            d.descripcion_falla

        FROM Reparacion r

        INNER JOIN Dispositivo d
            ON r.id_dispositivo = d.id_dispositivo

        INNER JOIN Cliente c
            ON d.id_cliente = c.id_cliente

        WHERE r.id_tecnico = ?

        ORDER BY r.fecha_ingreso DESC";

$stmt = $conexion->prepare($sql);

$stmt->bind_param(
    "i",
    $id_tecnico
);

$stmt->execute();

$resultado = $stmt->get_result();

?>

<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <title>Reparaciones - IMYA SOLUTIONS</title>

</head>

<body>

    <h1>IMYA SOLUTIONS</h1>

    <h2>Reparaciones asignadas</h2>

    <p>

        Técnico:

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


    <?php if ($resultado->num_rows > 0): ?>

        <?php while ($reparacion = $resultado->fetch_assoc()): ?>

            <div>

                <h3>

                    Reparación #<?php

                    echo $reparacion["id_reparacion"];

                    ?>

                </h3>


                <p>

                    <strong>Cliente:</strong>

                    <?php

                    echo htmlspecialchars(
                        $reparacion["nombre_cliente"]
                        . " "
                        . $reparacion["apellido_cliente"]
                    );

                    ?>

                </p>


                <p>

                    <strong>Teléfono:</strong>

                    <?php

                    echo htmlspecialchars(
                        $reparacion["telefono"]
                    );

                    ?>

                </p>


                <p>

                    <strong>Dispositivo:</strong>

                    <?php

                    echo htmlspecialchars(
                        $reparacion["marca"]
                        . " "
                        . $reparacion["modelo"]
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

                    <strong>
                        Falla informada por el cliente:
                    </strong>

                    <?php

                    echo htmlspecialchars(
                        $reparacion["descripcion_falla"]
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

                    <strong>Estado:</strong>

                    <?php

                    echo htmlspecialchars(
                        $reparacion["estado"]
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


                <br>


                <!-- ==========================================
                     CHAT DE ESTA REPARACIÓN
                     ========================================== -->

                <a href="../chat/chat.php?id_reparacion=<?php
                    echo $reparacion["id_reparacion"];
                ?>">

                    💬 Abrir chat con este cliente

                </a>


                <br><br>


                <!-- ==========================================
                     EDITAR REPARACIÓN
                     ========================================== -->

                <a href="editar_reparacion.php?id=<?php
                    echo $reparacion["id_reparacion"];
                ?>">

                    Editar reparación

                </a>


                <br><br>


                <!-- ==========================================
                     PRESUPUESTO
                     ========================================== -->

                <a href="presupuesto.php?id=<?php
                    echo $reparacion["id_reparacion"];
                ?>">

                    Crear / modificar presupuesto

                </a>


                <hr>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <p>
            No tenés reparaciones asignadas.
        </p>

    <?php endif; ?>


    <br>


    <a href="../tecnico.php">

        Volver al panel

    </a>

</body>

</html>