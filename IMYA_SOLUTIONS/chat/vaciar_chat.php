<?php

session_start();

require_once "../conexion.php";

if (!isset($_SESSION["tipo"]) || !isset($_SESSION["id"])) {
    header("Location: ../login.php");
    exit;
}

$tipo = $_SESSION["tipo"];
$id_usuario = intval($_SESSION["id"]);

$id_reparacion = intval($_POST["id_reparacion"] ?? 0);

if ($id_reparacion <= 0) {
    die("Solicitud inválida.");
}


/*
==========================================================
VERIFICAR PERMISOS SOBRE LA REPARACIÓN
==========================================================
Mismo chequeo que ya se usa en borrar_mensaje.php / editar_mensaje.php:
el cliente solo puede vaciar chats de sus propias reparaciones,
el técnico solo los de las reparaciones que tiene asignadas.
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

} else {

    die("Usuario no autorizado.");

}


/*
==========================================================
BORRAR SOLO LOS MENSAJES PROPIOS
==========================================================
Cada usuario puede vaciar únicamente lo que él mismo mandó
(mismo criterio que ya usa borrar_mensaje.php) — no se tocan
los mensajes de la otra parte. Ya no se excluyen los mensajes
de negociación: ahora también se pueden borrar.
*/

$sql = "DELETE FROM Mensaje
        WHERE id_reparacion = ?
        AND emisor = ?";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("is", $id_reparacion, $tipo);
$stmt->execute();

header("Location: chat.php?id_reparacion=" . $id_reparacion);

exit;

?>