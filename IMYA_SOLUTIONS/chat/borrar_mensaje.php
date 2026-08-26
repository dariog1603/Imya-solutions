<?php

session_start();

require_once "../conexion.php";

if (!isset($_SESSION["tipo"]) || !isset($_SESSION["id"])) {
    header("Location: ../login.php");
    exit;
}

$tipo = $_SESSION["tipo"];
$id_usuario = intval($_SESSION["id"]);

$id_mensaje = intval($_POST["id_mensaje"] ?? 0);
$id_reparacion = intval($_POST["id_reparacion"] ?? 0);

if ($id_mensaje <= 0 || $id_reparacion <= 0) {
    die("Solicitud inválida.");
}


/*
==========================================================
VERIFICAR PERMISOS SOBRE LA REPARACIÓN
==========================================================
*/

if ($tipo === "cliente") {

    $sql = "SELECT r.id_reparacion
            FROM Reparacion r
            INNER JOIN Dispositivo d
                ON r.id_dispositivo = d.id_dispositivo
            WHERE r.id_reparacion = ?
            AND d.id_cliente = ?
            LIMIT 1";

    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("ii", $id_reparacion, $id_usuario);
    $stmt->execute();

    $reparacion = $stmt->get_result()->fetch_assoc();

    if (!$reparacion) {
        die("No tenés permiso para esta reparación.");
    }

    $emisor = "cliente";

} elseif ($tipo === "tecnico") {

    $sql = "SELECT id_reparacion
            FROM Reparacion
            WHERE id_reparacion = ?
            AND id_tecnico = ?
            LIMIT 1";

    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("ii", $id_reparacion, $id_usuario);
    $stmt->execute();

    $reparacion = $stmt->get_result()->fetch_assoc();

    if (!$reparacion) {
        die("No tenés permiso para esta reparación.");
    }

    $emisor = "tecnico";

} else {

    die("Usuario no autorizado.");

}


/*
==========================================================
BORRAR SOLO SI EL MENSAJE ES PROPIO
==========================================================
No se permite borrar mensajes de negociación, para no
romper el historial de presupuestos acordados.
*/

$sql = "DELETE FROM Mensaje
        WHERE id_mensaje = ?
        AND id_reparacion = ?
        AND emisor = ?
        AND contenido NOT LIKE '[NEGOCIACION%'";

$stmt = $conexion->prepare($sql);

$stmt->bind_param(
    "iis",
    $id_mensaje,
    $id_reparacion,
    $emisor
);

$stmt->execute();

header("Location: chat.php?id_reparacion=" . $id_reparacion);

exit;

?>
