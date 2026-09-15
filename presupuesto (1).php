<?php

session_start();

require_once "../conexion.php";

if (!isset($_SESSION["tipo"]) || $_SESSION["tipo"] !== "tecnico") {
    header("Location: ../login.php");
    exit;
}

$id_tecnico = $_SESSION["id"];


// ==========================================================
// VERIFICAR REPARACIÓN
// ==========================================================

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    die("Reparación no válida.");
}

$id_reparacion = intval($_GET["id"]);


// ==========================================================
// COMPROBAR QUE LA REPARACIÓN PERTENECE AL TÉCNICO
// ==========================================================

$sql = "SELECT
            r.id_reparacion,
            r.id_tecnico,
            c.nombre AS nombre_cliente,
            c.apellido AS apellido_cliente,
            d.marca,
            d.modelo
        FROM Reparacion r

        INNER JOIN Dispositivo d
            ON r.id_dispositivo = d.id_dispositivo

        INNER JOIN Cliente c
            ON d.id_cliente = c.id_cliente

        WHERE r.id_reparacion = ?
        AND r.id_tecnico = ?";

$stmt = $conexion->prepare($sql);

$stmt->bind_param(
    "ii",
    $id_reparacion,
    $id_tecnico
);

$stmt->execute();

$resultado = $stmt->get_result();

$reparacion = $resultado->fetch_assoc();

if (!$reparacion) {
    die("No tenés acceso a esta reparación.");
}


// ==========================================================
// GUARDAR PRESUPUESTO
// ==========================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $monto = floatval($_POST["monto"]);
    $detalle = trim($_POST["detalle"]);

    if ($monto <= 0) {
        $error = "El monto debe ser mayor a 0.";
    } else {

        // Verificar si ya existe presupuesto

        $sql = "SELECT id_presupuesto
                FROM Presupuesto
                WHERE id_reparacion = ?";

        $stmt = $conexion->prepare($sql);

        $stmt->bind_param(
            "i",
            $id_reparacion
        );

        $stmt->execute();

        $resultado = $stmt->get_result();

        $presupuesto = $resultado->fetch_assoc();


        // ==================================================
        // ACTUALIZAR
        // ==================================================

        if ($presupuesto) {

            $sql = "UPDATE Presupuesto

                    SET monto = ?,
                        detalle = ?,
                        estado = 'pendiente'

                    WHERE id_presupuesto = ?";

            $stmt = $conexion->prepare($sql);

            $stmt->bind_param(
                "dsi",
                $monto,
                $detalle,
                $presupuesto["id_presupuesto"]
            );

            $stmt->execute();


        // ==================================================
        // CREAR
        // ==================================================

        } else {

            $sql = "INSERT INTO Presupuesto
                    (
                        id_reparacion,
                        monto,
                        detalle,
                        estado,
                        fecha_creacion
                    )

                    VALUES
                    (
                        ?,
                        ?,
                        ?,
                        'pendiente',
                        CURDATE()
                    )";

            $stmt = $conexion->prepare($sql);

            $stmt->bind_param(
                "ids",
                $id_reparacion,
                $monto,
                $detalle
            );

            $stmt->execute();

        }


        // ==================================================
        // MENSAJE AUTOMÁTICO EN EL CHAT
        // ==================================================

        $mensaje =
            "El presupuesto es: $" .
            number_format(
                $monto,
                2,
                ',',
                '.'
            );

        $mensaje .= "\nDetalle: " . $detalle;


        $id_cliente_sql = "SELECT d.id_cliente
                          FROM Reparacion r
                          INNER JOIN Dispositivo d
                          ON r.id_dispositivo = d.id_dispositivo
                          WHERE r.id_reparacion = ?";

        $stmt = $conexion->prepare($id_cliente_sql);

        $stmt->bind_param(
            "i",
            $id_reparacion
        );

        $stmt->execute();

        $resultado = $stmt->get_result();

        $datos = $resultado->fetch_assoc();

        $id_cliente = $datos["id_cliente"];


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
                    'tecnico'
                )";

        $stmt = $conexion->prepare($sql);

        $stmt->bind_param(
            "iiis",
            $id_reparacion,
            $id_cliente,
            $id_tecnico,
            $mensaje
        );

        $stmt->execute();


        header(
            "Location: presupuesto.php?id="
            . $id_reparacion
            . "&ok=1"
        );

        exit;
    }
}


// ==========================================================
// OBTENER PRESUPUESTO ACTUAL
// ==========================================================

$sql = "SELECT *

        FROM Presupuesto

        WHERE id_reparacion = ?";

$stmt = $conexion->prepare($sql);

$stmt->bind_param(
    "i",
    $id_reparacion
);

$stmt->execute();

$resultado = $stmt->get_result();

$presupuesto = $resultado->fetch_assoc();

?>

<!DOCTYPE html>

<html lang="es">

<head>

<meta charset="UTF-8">

<title>Presupuesto</title>

</head>

<body>

<h1>IMYA SOLUTIONS</h1>

<h2>Presupuesto de reparación</h2>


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

<strong>Dispositivo:</strong>

<?php

echo htmlspecialchars(
    $reparacion["marca"]
    . " "
    . $reparacion["modelo"]
);

?>

</p>


<hr>


<?php if (isset($_GET["ok"])): ?>

<p>

<strong>

Presupuesto guardado correctamente.

</strong>

</p>

<?php endif; ?>


<?php if (isset($error)): ?>

<p>

<strong>

<?php echo htmlspecialchars($error); ?>

</strong>

</p>

<?php endif; ?>


<h3>

<?php

echo $presupuesto
    ? "Modificar presupuesto"
    : "Crear presupuesto";

?>

</h3>


<form method="POST">


<label>

Monto:

</label>

<br>

<input

type="number"

name="monto"

step="0.01"

min="0"

value="<?php

echo $presupuesto
    ? $presupuesto["monto"]
    : "";

?>"

required

>


<br><br>


<label>

Detalle:

</label>

<br>

<textarea

name="detalle"

rows="5"

cols="50"

required

><?php

echo $presupuesto
    ? htmlspecialchars(
        $presupuesto["detalle"]
      )
    : "";

?></textarea>


<br><br>


<button type="submit">

Guardar presupuesto

</button>


</form>


<br>


<a href="reparaciones.php">

Volver a reparaciones

</a>


</body>

</html>