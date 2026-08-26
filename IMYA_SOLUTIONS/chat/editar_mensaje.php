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
$dato = trim($_POST["dato"] ?? "");

if ($id_mensaje <= 0 || $id_reparacion <= 0) {
    die("Solicitud inválida.");
}

if ($dato === "") {
    die("El mensaje no puede quedar vacío.");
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
VERIFICAR QUE SEA EL ÚLTIMO MENSAJE DE LA CONVERSACIÓN
==========================================================
Solo se puede editar el mensaje más reciente del chat,
y solo si es propio y no es un mensaje de negociación.
*/

$sql = "SELECT id_mensaje, emisor, contenido
        FROM Mensaje
        WHERE id_reparacion = ?
        ORDER BY fecha_hora DESC, id_mensaje DESC
        LIMIT 1";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id_reparacion);
$stmt->execute();

$ultimo = $stmt->get_result()->fetch_assoc();

if (!$ultimo) {
    die("No se encontró el mensaje.");
}

if (intval($ultimo["id_mensaje"]) !== $id_mensaje) {
    die("Solo se puede editar el último mensaje del chat.");
}

if ($ultimo["emisor"] !== $emisor) {
    die("Solo podés editar tus propios mensajes.");
}

if (strpos($ultimo["contenido"], "[NEGOCIACION") === 0) {
    die("No se puede editar un mensaje de negociación.");
}


/*
==========================================================
ACTUALIZAR MENSAJE
==========================================================
*/

$sql = "UPDATE Mensaje
        SET contenido = ?
        WHERE id_mensaje = ?
        AND id_reparacion = ?
        AND emisor = ?";

$stmt = $conexion->prepare($sql);

$stmt->bind_param(
    "siis",
    $dato,
    $id_mensaje,
    $id_reparacion,
    $emisor
);

$stmt->execute();

header("Location: chat.php?id_reparacion=" . $id_reparacion);

exit;

?>
