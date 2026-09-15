<?php

session_start();

require_once "../conexion.php";

if (!isset($_SESSION["id"])) {
    header("Location: ../login.php");
    exit;
}

$id_cliente = $_SESSION["id"];


// ==========================================================
// APROBAR / RECHAZAR / NEGOCIAR
// ==========================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id_presupuesto = intval($_POST["id_presupuesto"] ?? 0);
    $accion = $_POST["accion"] ?? "";


    // ======================================================
    // APROBAR O RECHAZAR
    // ======================================================

    if ($accion === "aprobar" || $accion === "rechazar") {

        $nuevo_estado =
            ($accion === "aprobar")
            ? "aprobado"
            : "rechazado";


        $sql = "UPDATE Presupuesto p

                INNER JOIN Reparacion r
                    ON p.id_reparacion = r.id_reparacion

                INNER JOIN Dispositivo d
                    ON r.id_dispositivo = d.id_dispositivo

                SET p.estado = ?

                WHERE p.id_presupuesto = ?

                AND d.id_cliente = ?

                AND p.estado = 'pendiente'";


        $stmt = $conexion->prepare($sql);

        $stmt->bind_param(
            "sii",
            $nuevo_estado,
            $id_presupuesto,
            $id_cliente
        );

        $stmt->execute();


        // ==================================================
        // OBTENER REPARACIÓN Y TÉCNICO
        // ==================================================

        $sql = "SELECT
                    p.id_reparacion,
                    r.id_tecnico

                FROM Presupuesto p

                INNER JOIN Reparacion r
                    ON p.id_reparacion = r.id_reparacion

                INNER JOIN Dispositivo d
                    ON r.id_dispositivo = d.id_dispositivo

                WHERE p.id_presupuesto = ?

                AND d.id_cliente = ?";


        $stmt = $conexion->prepare($sql);

        $stmt->bind_param(
            "ii",
            $id_presupuesto,
            $id_cliente
        );

        $stmt->execute();

        $datos = $stmt
            ->get_result()
            ->fetch_assoc();


        if ($datos) {

            $id_reparacion =
                $datos["id_reparacion"];

            $id_tecnico =
                $datos["id_tecnico"];


            if ($nuevo_estado === "aprobado") {

                $mensaje =
                    "El cliente aprobó el presupuesto.";

            } else {

                $mensaje =
                    "El cliente rechazó el presupuesto.";

            }


            $sql = "INSERT INTO Mensaje
                    (
                        id_reparacion,
                        id_cliente,
                        id_tecnico,
                        contenido,
                        fecha_hora,
                        emisor
                    )

                    VALUES
                    (
                        ?,
                        ?,
                        ?,
                        ?,
                        NOW(),
                        'cliente'
                    )";


            $stmt =
                $conexion->prepare($sql);


            $stmt->bind_param(
                "iiis",
                $id_reparacion,
                $id_cliente,
                $id_tecnico,
                $mensaje
            );


            $stmt->execute();


            // ==============================================
            // ACTUALIZAR REPARACIÓN
            // ==============================================

            if ($nuevo_estado === "aprobado") {

                $estado_reparacion =
                    "aprobado";


                $sql = "UPDATE Reparacion

                        SET estado = ?

                        WHERE id_reparacion = ?";


                $stmt =
                    $conexion->prepare($sql);


                $stmt->bind_param(
                    "si",
                    $estado_reparacion,
                    $id_reparacion
                );


                $stmt->execute();

            }

        }

    }


    // ======================================================
    // NEGOCIAR
    // ======================================================

    elseif ($accion === "negociar") {

        $propuesta =
            trim(
                $_POST["propuesta"] ?? ""
            );


        if ($propuesta === "") {

            die(
                "Tenés que escribir una propuesta."
            );

        }


        $sql = "SELECT
                    p.monto,
                    p.id_reparacion,
                    r.id_tecnico

                FROM Presupuesto p

                INNER JOIN Reparacion r
                    ON p.id_reparacion = r.id_reparacion

                INNER JOIN Dispositivo d
                    ON r.id_dispositivo = d.id_dispositivo

                WHERE p.id_presupuesto = ?

                AND d.id_cliente = ?";


        $stmt =
            $conexion->prepare($sql);


        $stmt->bind_param(
            "ii",
            $id_presupuesto,
            $id_cliente
        );


        $stmt->execute();


        $datos =
            $stmt
            ->get_result()
            ->fetch_assoc();


        if (!$datos) {

            die(
                "Presupuesto no encontrado."
            );

        }


        $monto =
            number_format(
                $datos["monto"],
                2,
                ',',
                '.'
            );


        $id_reparacion =
            $datos["id_reparacion"];


        $id_tecnico =
            $datos["id_tecnico"];


        $mensaje =
            "El cliente solicita negociar el presupuesto."
            . "\nPresupuesto actual: $"
            . $monto
            . "\nPropuesta del cliente: "
            . $propuesta;


        $sql = "INSERT INTO Mensaje
                (
                    id_reparacion,
                    id_cliente,
                    id_tecnico,
                    contenido,
                    fecha_hora,
                    emisor
                )

                VALUES
                (
                    ?,
                    ?,
                    ?,
                    ?,
                    NOW(),
                    'cliente'
                )";


        $stmt =
            $conexion->prepare($sql);


        $stmt->bind_param(
            "iiis",
            $id_reparacion,
            $id_cliente,
            $id_tecnico,
            $mensaje
        );


        $stmt->execute();


        header(
            "Location: presupuesto.php?negociacion=1"
        );

        exit;

    }

}


// ==========================================================
// OBTENER TODOS LOS PRESUPUESTOS DEL CLIENTE
// ==========================================================

$sql = "SELECT

            p.id_presupuesto,
            p.id_reparacion,
            p.monto,
            p.detalle,
            p.estado,
            p.fecha_creacion,

            d.marca,
            d.modelo

        FROM Presupuesto p

        INNER JOIN Reparacion r
            ON p.id_reparacion = r.id_reparacion

        INNER JOIN Dispositivo d
            ON r.id_dispositivo = d.id_dispositivo

        WHERE d.id_cliente = ?

        ORDER BY p.id_presupuesto DESC";


$stmt =
    $conexion->prepare($sql);


$stmt->bind_param(
    "i",
    $id_cliente
);


$stmt->execute();


$resultado =
    $stmt->get_result();

?>

<!DOCTYPE html>

<html lang="es">

<head>

<meta charset="UTF-8">

<title>

Mis presupuestos - IMYA SOLUTIONS

</title>

</head>


<body>


<h1>

IMYA SOLUTIONS

</h1>


<h2>

Mis presupuestos

</h2>


<p>

Cliente:

<strong>

<?php

echo htmlspecialchars(

    ($_SESSION["nombre"] ?? "")
    . " "
    . ($_SESSION["apellido"] ?? "")

);

?>

</strong>

</p>


<hr>


<?php if (isset($_GET["negociacion"])): ?>

<p>

<strong>

Tu propuesta fue enviada al técnico mediante el chat.

</strong>

</p>

<?php endif; ?>


<?php if ($resultado->num_rows > 0): ?>


    <?php while ($presupuesto = $resultado->fetch_assoc()): ?>


        <div>


            <h3>

            Presupuesto #

            <?php

            echo $presupuesto[
                "id_presupuesto"
            ];

            ?>

            </h3>


            <p>

            <strong>

            Dispositivo:

            </strong>

            <?php

            echo htmlspecialchars(

                $presupuesto["marca"]
                . " "
                . $presupuesto["modelo"]

            );

            ?>

            </p>


            <p>

            <strong>

            Monto:

            </strong>

            $

            <?php

            echo number_format(

                $presupuesto["monto"],
                2,
                ',',
                '.'

            );

            ?>

            </p>


            <p>

            <strong>

            Detalle:

            </strong>

            <?php

            echo htmlspecialchars(

                $presupuesto["detalle"]

            );

            ?>

            </p>


            <p>

            <strong>

            Estado:

            </strong>

            <?php

            echo htmlspecialchars(

                $presupuesto["estado"]

            );

            ?>

            </p>


            <p>

            <strong>

            Fecha:

            </strong>

            <?php

            echo htmlspecialchars(

                $presupuesto[
                    "fecha_creacion"
                ]

            );

            ?>

            </p>


            <!-- =========================================
                 BOTONES
                 ========================================= -->


            <?php

            if (
                $presupuesto["estado"]
                === "pendiente"
            ):

            ?>


                <hr>


                <h4>

                ¿Qué querés hacer?

                </h4>


                <!-- APROBAR -->

                <form method="POST">

                    <input

                        type="hidden"

                        name="id_presupuesto"

                        value="<?php

                        echo $presupuesto[
                            "id_presupuesto"
                        ];

                        ?>"

                    >


                    <input

                        type="hidden"

                        name="accion"

                        value="aprobar"

                    >


                    <button type="submit">

                    🟢 Aprobar presupuesto

                    </button>

                </form>


                <br>


                <!-- NEGOCIAR -->

                <form method="POST">

                    <input

                        type="hidden"

                        name="id_presupuesto"

                        value="<?php

                        echo $presupuesto[
                            "id_presupuesto"
                        ];

                        ?>"

                    >


                    <input

                        type="hidden"

                        name="accion"

                        value="negociar"

                    >


                    <input

                        type="text"

                        name="propuesta"

                        placeholder="Ej: ¿Podemos dejarlo en $40000?"

                        required

                    >


                    <button type="submit">

                    🟡 Solicitar negociación

                    </button>

                </form>


                <br>


                <!-- RECHAZAR -->

                <form method="POST">

                    <input

                        type="hidden"

                        name="id_presupuesto"

                        value="<?php

                        echo $presupuesto[
                            "id_presupuesto"
                        ];

                        ?>"

                    >


                    <input

                        type="hidden"

                        name="accion"

                        value="rechazar"

                    >


                    <button type="submit">

                    🔴 Rechazar presupuesto

                    </button>

                </form>


            <?php

            elseif (

                $presupuesto["estado"]
                === "aprobado"

            ):

            ?>


                <p>

                🟢

                <strong>

                Presupuesto aprobado.

                </strong>

                </p>


            <?php

            elseif (

                $presupuesto["estado"]
                === "rechazado"

            ):

            ?>


                <p>

                🔴

                <strong>

                Presupuesto rechazado.

                </strong>

                </p>


            <?php endif; ?>


            <hr>


        </div>


    <?php endwhile; ?>


<?php else: ?>


    <p>

    No tenés presupuestos registrados.

    </p>


<?php endif; ?>


<br>


<a href="/IMYA_SOLUTIONS/cliente.php">

Volver al panel

</a>


</body>

</html>