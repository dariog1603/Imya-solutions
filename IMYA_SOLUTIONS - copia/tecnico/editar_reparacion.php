<?php

session_start();

require_once "../conexion.php";

if (!isset($_SESSION["tipo"]) || $_SESSION["tipo"] !== "tecnico") {
    header("Location: ../login.php");
    exit;
}

$id_tecnico = $_SESSION["id"];

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    die("Reparación no válida.");
}

$id_reparacion = intval($_GET["id"]);


// ==========================================================
// GUARDAR CAMBIOS
// ==========================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $diagnostico = trim($_POST["diagnostico"]);
    $estado = $_POST["estado"];
    $fecha_estimada = $_POST["fecha_estimada_entrega"];

    $sql = "UPDATE Reparacion
            SET diagnostico = ?,
                estado = ?,
                fecha_estimada_entrega = ?
            WHERE id_reparacion = ?
            AND id_tecnico = ?";

    $stmt = $conexion->prepare($sql);

    $stmt->bind_param(
        "sssii",
        $diagnostico,
        $estado,
        $fecha_estimada,
        $id_reparacion,
        $id_tecnico
    );

    if ($stmt->execute()) {

        header(
            "Location: reparaciones.php?actualizado=1"
        );

        exit;

    } else {

        $error = "No se pudieron guardar los cambios.";

    }
}


// ==========================================================
// OBTENER REPARACION
// ==========================================================

$sql = "SELECT
            r.*,
            c.nombre AS nombre_cliente,
            c.apellido AS apellido_cliente,
            d.marca,
            d.modelo,
            d.tipo_dispositivo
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

    die("No se encontró la reparación.");

}

?>

<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <title>Editar reparación</title>

</head>

<body>

<h1>IMYA SOLUTIONS</h1>

<h2>Editar reparación #<?php echo $id_reparacion; ?></h2>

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


<?php if (isset($error)): ?>

<p style="color:red;">

<?php echo $error; ?>

</p>

<?php endif; ?>


<form method="POST">


<label>

<strong>Diagnóstico:</strong>

</label>

<br>

<textarea
    name="diagnostico"
    rows="5"
    cols="50"
    required
><?php echo htmlspecialchars($reparacion["diagnostico"]); ?></textarea>


<br><br>


<label>

<strong>Estado:</strong>

</label>

<br>

<select name="estado" required>

<option value="ingresado"
<?php
if ($reparacion["estado"] === "ingresado")
    echo "selected";
?>
>
Ingresado
</option>

<option value="en_diagnostico"
<?php
if ($reparacion["estado"] === "en_diagnostico")
    echo "selected";
?>
>
En diagnóstico
</option>

<option value="presupuestado"
<?php
if ($reparacion["estado"] === "presupuestado")
    echo "selected";
?>
>
Presupuestado
</option>

<option value="aprobado"
<?php
if ($reparacion["estado"] === "aprobado")
    echo "selected";
?>
>
Aprobado
</option>

<option value="en_reparacion"
<?php
if ($reparacion["estado"] === "en_reparacion")
    echo "selected";
?>
>
En reparación
</option>

<option value="finalizado"
<?php
if ($reparacion["estado"] === "finalizado")
    echo "selected";
?>
>
Finalizado
</option>

<option value="entregado"
<?php
if ($reparacion["estado"] === "entregado")
    echo "selected";
?>
>
Entregado
</option>

</select>


<br><br>


<label>

<strong>Fecha estimada de entrega:</strong>

</label>

<br>

<input
    type="date"
    name="fecha_estimada_entrega"
    value="<?php echo $reparacion["fecha_estimada_entrega"]; ?>"
    required
>


<br><br>


<button type="submit">

Guardar cambios

</button>


</form>


<br>

<a href="reparaciones.php">

Volver a reparaciones

</a>

</body>

</html>