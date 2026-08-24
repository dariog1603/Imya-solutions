<?php

session_start();

require_once "../conexion.php";

if (!isset($_SESSION["tipo"]) || !isset($_SESSION["id"])) {
    header("Location: ../login.php");
    exit;
}

$tipo = $_SESSION["tipo"];
$id_usuario = intval($_SESSION["id"]);

$tipo_mensaje = $_POST["tipo_mensaje"] ?? "";
$dato = trim($_POST["dato"] ?? "");

$id_reparacion = intval(
    $_POST["id_reparacion"] ?? 0
);

if ($id_reparacion <= 0) {
    die("No se indicó una reparación válida.");
}


/*
==========================================================
VERIFICAR REPARACIÓN
==========================================================
*/

if ($tipo === "cliente") {

    $sql = "SELECT
                r.id_reparacion,
                r.id_tecnico,
                d.id_cliente
            FROM Reparacion r
            INNER JOIN Dispositivo d
                ON r.id_dispositivo = d.id_dispositivo
            WHERE r.id_reparacion = ?
            AND d.id_cliente = ?
            AND r.id_tecnico IS NOT NULL
            LIMIT 1";

    $stmt = $conexion->prepare($sql);

    $stmt->bind_param(
        "ii",
        $id_reparacion,
        $id_usuario
    );

    $stmt->execute();

    $reparacion = $stmt->get_result()->fetch_assoc();

    if (!$reparacion) {
        die("No tenés permiso para esta reparación.");
    }

    $id_cliente = $id_usuario;
    $id_tecnico = intval($reparacion["id_tecnico"]);
    $emisor = "cliente";

} elseif ($tipo === "tecnico") {

    $sql = "SELECT
                r.id_reparacion,
                r.id_tecnico,
                d.id_cliente
            FROM Reparacion r
            INNER JOIN Dispositivo d
                ON r.id_dispositivo = d.id_dispositivo
            WHERE r.id_reparacion = ?
            AND r.id_tecnico = ?
            LIMIT 1";

    $stmt = $conexion->prepare($sql);

    $stmt->bind_param(
        "ii",
        $id_reparacion,
        $id_usuario
    );

    $stmt->execute();

    $reparacion = $stmt->get_result()->fetch_assoc();

    if (!$reparacion) {
        die("No tenés permiso para esta reparación.");
    }

    $id_tecnico = $id_usuario;
    $id_cliente = intval($reparacion["id_cliente"]);
    $emisor = "tecnico";

} else {

    die("Usuario no autorizado.");

}


/*
==========================================================
ACEPTAR NEGOCIACIÓN
==========================================================
*/

if ($tipo_mensaje === "aceptar_negociacion") {

    $id_mensaje = intval(
        $_POST["id_mensaje_negociacion"] ?? 0
    );

    if ($id_mensaje <= 0) {
        die("Negociación no válida.");
    }


    $sql = "SELECT
                contenido,
                emisor
            FROM Mensaje
            WHERE id_mensaje = ?
            AND id_reparacion = ?
            AND id_cliente = ?
            AND id_tecnico = ?
            AND emisor <> ?";

    $stmt = $conexion->prepare($sql);

    $stmt->bind_param(
        "iiiis",
        $id_mensaje,
        $id_reparacion,
        $id_cliente,
        $id_tecnico,
        $emisor
    );

    $stmt->execute();

    $mensaje_negociacion =
        $stmt->get_result()->fetch_assoc();

    if (!$mensaje_negociacion) {
        die("No se encontró la negociación.");
    }


    /*
    Extraer monto
    */

    preg_match(
        '/\$\s*([0-9.,]+)/',
        $mensaje_negociacion["contenido"],
        $coincidencia
    );

    if (!isset($coincidencia[1])) {
        die("No se pudo obtener el monto propuesto.");
    }

    $monto_texto = $coincidencia[1];

    if (strpos($monto_texto, ",") !== false) {

        $monto_texto = str_replace(
            ".",
            "",
            $monto_texto
        );

        $monto_texto = str_replace(
            ",",
            ".",
            $monto_texto
        );

    } else {

        $monto_texto = str_replace(
            ",",
            "",
            $monto_texto
        );

    }

    $monto = floatval($monto_texto);

    if ($monto <= 0) {
        die("Monto inválido.");
    }


    /*
    Obtener detalle anterior
    */

    $sql = "SELECT detalle
            FROM Presupuesto
            WHERE id_reparacion = ?
            ORDER BY id_presupuesto DESC
            LIMIT 1";

    $stmt = $conexion->prepare($sql);

    $stmt->bind_param(
        "i",
        $id_reparacion
    );

    $stmt->execute();

    $presupuesto =
        $stmt->get_result()->fetch_assoc();

    $detalle =
        $presupuesto["detalle"]
        ?? "Presupuesto acordado";


    /*
    Crear presupuesto aceptado
    */

    $sql = "INSERT INTO Presupuesto
            (
                id_reparacion,
                monto,
                detalle,
                estado,
                fecha_creacion
            )
            VALUES (?, ?, ?, 'pendiente', CURDATE())";

    $stmt = $conexion->prepare($sql);

    $stmt->bind_param(
        "ids",
        $id_reparacion,
        $monto,
        $detalle
    );

    $stmt->execute();


    /*
    Mensaje de cierre
    */

    $contenido =
        "[NEGOCIACION_CERRADA] " .
        "La propuesta fue aceptada por $" .
        number_format(
            $monto,
            2,
            ',',
            '.'
        ) .
        ". La negociación ha finalizado.";

    $sql = "INSERT INTO Mensaje
            (
                id_reparacion,
                id_cliente,
                id_tecnico,
                contenido,
                fecha_hora,
                emisor
            )
            VALUES (?, ?, ?, ?, NOW(), ?)";

    $stmt = $conexion->prepare($sql);

    $stmt->bind_param(
        "iiiss",
        $id_reparacion,
        $id_cliente,
        $id_tecnico,
        $contenido,
        $emisor
    );

    $stmt->execute();

    header(
        "Location: chat.php?id_reparacion=" .
        $id_reparacion
    );

    exit;
}


/*
==========================================================
CONTRAOFERTA
==========================================================
*/

if ($tipo_mensaje === "contraoferta") {

    if ($dato === "") {
        die("Tenés que indicar un monto.");
    }

    $monto = floatval($dato);

    if ($monto <= 0) {
        die("El monto debe ser mayor a 0.");
    }


    $sql = "SELECT detalle
            FROM Presupuesto
            WHERE id_reparacion = ?
            ORDER BY id_presupuesto DESC
            LIMIT 1";

    $stmt = $conexion->prepare($sql);

    $stmt->bind_param(
        "i",
        $id_reparacion
    );

    $stmt->execute();

    $presupuesto =
        $stmt->get_result()->fetch_assoc();

    $detalle =
        $presupuesto["detalle"]
        ?? "Presupuesto negociado";


    /*
    Crear nuevo presupuesto
    */

    $sql = "INSERT INTO Presupuesto
            (
                id_reparacion,
                monto,
                detalle,
                estado,
                fecha_creacion
            )
            VALUES (?, ?, ?, 'pendiente', CURDATE())";

    $stmt = $conexion->prepare($sql);

    $stmt->bind_param(
        "ids",
        $id_reparacion,
        $monto,
        $detalle
    );

    $stmt->execute();


    /*
    Mensaje
    */

    if ($emisor === "tecnico") {

        $contenido =
            "[NEGOCIACION] " .
            "El técnico realizó una nueva propuesta: $" .
            number_format(
                $monto,
                2,
                ',',
                '.'
            );

    } else {

        $contenido =
            "[NEGOCIACION] " .
            "El cliente realizó una nueva propuesta: $" .
            number_format(
                $monto,
                2,
                ',',
                '.'
            );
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
            VALUES (?, ?, ?, ?, NOW(), ?)";

    $stmt = $conexion->prepare($sql);

    $stmt->bind_param(
        "iiiss",
        $id_reparacion,
        $id_cliente,
        $id_tecnico,
        $contenido,
        $emisor
    );

    $stmt->execute();

    header(
        "Location: chat.php?id_reparacion=" .
        $id_reparacion
    );

    exit;
}


/*
==========================================================
RECHAZAR NEGOCIACIÓN
==========================================================
*/

if ($tipo_mensaje === "rechazar_negociacion") {

    $contenido =
        "[NEGOCIACION_CERRADA] " .
        "La negociación fue rechazada. " .
        "El presupuesto actual se mantiene.";


    $sql = "INSERT INTO Mensaje
            (
                id_reparacion,
                id_cliente,
                id_tecnico,
                contenido,
                fecha_hora,
                emisor
            )
            VALUES (?, ?, ?, ?, NOW(), ?)";

    $stmt = $conexion->prepare($sql);

    $stmt->bind_param(
        "iiiss",
        $id_reparacion,
        $id_cliente,
        $id_tecnico,
        $contenido,
        $emisor
    );

    $stmt->execute();

    header(
        "Location: chat.php?id_reparacion=" .
        $id_reparacion
    );

    exit;
}


/*
==========================================================
MENSAJES NORMALES
==========================================================
*/

if ($dato === "") {
    die("El mensaje no puede estar vacío.");
}


if ($tipo_mensaje === "presupuesto") {

    $contenido =
        "El presupuesto es: $" .
        number_format(
            (float)$dato,
            2,
            ',',
            '.'
        );

} elseif ($tipo_mensaje === "error") {

    $contenido =
        "El error encontrado fue: " .
        $dato;

} elseif ($tipo_mensaje === "fecha") {

    $fecha = date(
        "d/m/Y",
        strtotime($dato)
    );

    $contenido =
        "Estará listo para el: " .
        $fecha;

} else {

    $contenido = $dato;

}


/*
==========================================================
GUARDAR MENSAJE
==========================================================
*/

$sql = "INSERT INTO Mensaje
        (
            id_reparacion,
            id_cliente,
            id_tecnico,
            contenido,
            fecha_hora,
            emisor
        )
        VALUES (?, ?, ?, ?, NOW(), ?)";

$stmt = $conexion->prepare($sql);

$stmt->bind_param(
    "iiiss",
    $id_reparacion,
    $id_cliente,
    $id_tecnico,
    $contenido,
    $emisor
);

$stmt->execute();


/*
==========================================================
VOLVER AL MISMO CHAT
==========================================================
*/

header(
    "Location: chat.php?id_reparacion=" .
    $id_reparacion
);

exit;

?>