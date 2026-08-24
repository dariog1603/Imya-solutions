<?php

session_start();

require_once "../conexion.php";

if (!isset($_SESSION["tipo"]) || !isset($_SESSION["id"])) {
    header("Location: ../login.php");
    exit;
}

$tipo = $_SESSION["tipo"];
$id_usuario = intval($_SESSION["id"]);

$id_reparacion = intval($_GET["id_reparacion"] ?? 0);


/*
==========================================================
SI NO SE INDICÓ UNA REPARACIÓN
==========================================================
Mostramos las reparaciones disponibles para que el usuario
elija exactamente qué chat quiere abrir.
*/

if ($id_reparacion <= 0) {

    if ($tipo === "cliente") {

        $sql = "SELECT
                    r.id_reparacion,
                    r.estado,
                    d.marca,
                    d.modelo,
                    d.tipo_dispositivo,
                    t.nombre AS nombre_tecnico,
                    t.apellido AS apellido_tecnico,
                    (
                        SELECT m.contenido
                        FROM Mensaje m
                        WHERE m.id_reparacion = r.id_reparacion
                        ORDER BY m.fecha_hora DESC, m.id_mensaje DESC
                        LIMIT 1
                    ) AS ultimo_mensaje,
                    (
                        SELECT m.fecha_hora
                        FROM Mensaje m
                        WHERE m.id_reparacion = r.id_reparacion
                        ORDER BY m.fecha_hora DESC, m.id_mensaje DESC
                        LIMIT 1
                    ) AS ultima_fecha
                FROM Reparacion r
                INNER JOIN Dispositivo d
                    ON r.id_dispositivo = d.id_dispositivo
                INNER JOIN Tecnico t
                    ON r.id_tecnico = t.id_tecnico
                WHERE d.id_cliente = ?
                AND r.id_tecnico IS NOT NULL
                ORDER BY ultima_fecha DESC, r.id_reparacion DESC";

        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();

        $resultado = $stmt->get_result();

    } elseif ($tipo === "tecnico") {

        $sql = "SELECT
                    r.id_reparacion,
                    r.estado,
                    d.marca,
                    d.modelo,
                    d.tipo_dispositivo,
                    c.nombre,
                    c.apellido,
                    (
                        SELECT m.contenido
                        FROM Mensaje m
                        WHERE m.id_reparacion = r.id_reparacion
                        ORDER BY m.fecha_hora DESC, m.id_mensaje DESC
                        LIMIT 1
                    ) AS ultimo_mensaje,
                    (
                        SELECT m.fecha_hora
                        FROM Mensaje m
                        WHERE m.id_reparacion = r.id_reparacion
                        ORDER BY m.fecha_hora DESC, m.id_mensaje DESC
                        LIMIT 1
                    ) AS ultima_fecha
                FROM Reparacion r
                INNER JOIN Dispositivo d
                    ON r.id_dispositivo = d.id_dispositivo
                INNER JOIN Cliente c
                    ON d.id_cliente = c.id_cliente
                WHERE r.id_tecnico = ?
                ORDER BY ultima_fecha DESC, r.id_reparacion DESC";

        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();

        $resultado = $stmt->get_result();

    } else {

        die("Usuario no autorizado.");

    }


    /*
    ==========================================================
    ICONO SEGÚN TIPO DE DISPOSITIVO (estilo lista de contactos)
    ==========================================================
    */

    function iconoDispositivo($tipo_dispositivo) {

        $tipo = strtolower(trim($tipo_dispositivo ?? ""));

        if (strpos($tipo, "celu") !== false || strpos($tipo, "movil") !== false || strpos($tipo, "phone") !== false) {
            return "📱";
        } elseif (strpos($tipo, "note") !== false || strpos($tipo, "laptop") !== false) {
            return "💻";
        } elseif (strpos($tipo, "pc") !== false || strpos($tipo, "escritorio") !== false || strpos($tipo, "computadora") !== false) {
            return "🖥️";
        } elseif (strpos($tipo, "tablet") !== false) {
            return "📲";
        } elseif (strpos($tipo, "consola") !== false) {
            return "🎮";
        }

        return "🔧";
    }


    /*
    ==========================================================
    FORMATEAR HORA / FECHA DEL ÚLTIMO MENSAJE (estilo WhatsApp)
    ==========================================================
    */

    function formatoUltimaFecha($fecha_hora) {

        if (empty($fecha_hora)) {
            return "";
        }

        $timestamp = strtotime($fecha_hora);

        if (date("Y-m-d", $timestamp) === date("Y-m-d")) {
            return date("H:i", $timestamp);
        }

        return date("d/m/Y", $timestamp);
    }

    ?>

    <!DOCTYPE html>
    <html lang="es">

    <head>

        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <title>Chats - IMYA SOLUTIONS</title>

        <style>

            * {
                box-sizing: border-box;
            }

            body {
                margin: 0;
                font-family: "Segoe UI", Helvetica, Arial, sans-serif;
                background: #ECE5DD;
            }

            .wa-app {
                max-width: 500px;
                margin: 0 auto;
                min-height: 100vh;
                background: #FFFFFF;
                box-shadow: 0 0 12px rgba(0,0,0,0.15);
            }

            .wa-header {
                background: #075E54;
                color: #FFFFFF;
                padding: 18px 16px;
            }

            .wa-header h1 {
                margin: 0;
                font-size: 18px;
                font-weight: 600;
            }

            .wa-header p {
                margin: 4px 0 0;
                font-size: 13px;
                color: #D2EFE9;
            }

            .wa-list {
                list-style: none;
                margin: 0;
                padding: 0;
            }

            .wa-item {
                display: flex;
                align-items: center;
                gap: 12px;
                padding: 12px 16px;
                text-decoration: none;
                color: inherit;
                border-bottom: 1px solid #F0F0F0;
            }

            .wa-item:active,
            .wa-item:hover {
                background: #F5F5F5;
            }

            .wa-avatar {
                flex: 0 0 auto;
                width: 48px;
                height: 48px;
                border-radius: 50%;
                background: #DFE5E7;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 24px;
            }

            .wa-info {
                flex: 1 1 auto;
                min-width: 0;
            }

            .wa-top-row {
                display: flex;
                justify-content: space-between;
                align-items: baseline;
                gap: 8px;
            }

            .wa-name {
                font-size: 16px;
                font-weight: 600;
                color: #111B21;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            .wa-time {
                flex: 0 0 auto;
                font-size: 12px;
                color: #667781;
            }

            .wa-bottom-row {
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 8px;
                margin-top: 2px;
            }

            .wa-preview {
                font-size: 14px;
                color: #667781;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            .wa-badge {
                flex: 0 0 auto;
                font-size: 11px;
                padding: 2px 8px;
                border-radius: 10px;
                background: #25D366;
                color: #FFFFFF;
                white-space: nowrap;
            }

            .wa-empty {
                padding: 40px 20px;
                text-align: center;
                color: #667781;
            }

            .wa-footer {
                padding: 16px;
                text-align: center;
            }

            .wa-footer a {
                color: #075E54;
                text-decoration: none;
                font-weight: 600;
                font-size: 14px;
            }

        </style>

    </head>

    <body>

    <div class="wa-app">

        <div class="wa-header">

            <h1>IMYA SOLUTIONS</h1>

            <?php if ($tipo === "cliente"): ?>

                <p>Mis chats</p>

            <?php else: ?>

                <p>Chats con clientes</p>

            <?php endif; ?>

        </div>

        <?php if ($resultado->num_rows > 0): ?>

            <ul class="wa-list">

                <?php while ($fila = $resultado->fetch_assoc()): ?>

                    <?php

                    if ($tipo === "cliente") {

                        $nombre_contacto =
                            "T. " .
                            $fila["marca"] . " " .
                            $fila["modelo"];

                    } else {

                        $nombre_contacto =
                            $fila["nombre"] . " " .
                            $fila["apellido"] .
                            " · " .
                            $fila["marca"] . " " .
                            $fila["modelo"];

                    }

                    $preview = $fila["ultimo_mensaje"] ?? "";

                    $preview = preg_replace(
                        '/^\[.*?\]\s*/',
                        '',
                        $preview
                    );

                    if ($preview === "") {
                        $preview = "Todavía no hay mensajes";
                    }

                    if (mb_strlen($preview) > 45) {
                        $preview = mb_substr($preview, 0, 45) . "…";
                    }

                    ?>

                    <li>

                        <a
                            class="wa-item"
                            href="chat.php?id_reparacion=<?php
                                echo intval($fila["id_reparacion"]);
                            ?>"
                        >

                            <div class="wa-avatar">
                                <?php echo iconoDispositivo($fila["tipo_dispositivo"]); ?>
                            </div>

                            <div class="wa-info">

                                <div class="wa-top-row">

                                    <span class="wa-name">
                                        <?php
                                        echo htmlspecialchars($nombre_contacto);
                                        ?>
                                    </span>

                                    <span class="wa-time">
                                        <?php
                                        echo htmlspecialchars(
                                            formatoUltimaFecha($fila["ultima_fecha"] ?? null)
                                        );
                                        ?>
                                    </span>

                                </div>

                                <div class="wa-bottom-row">

                                    <span class="wa-preview">
                                        <?php
                                        echo htmlspecialchars($preview);
                                        ?>
                                    </span>

                                    <span class="wa-badge">
                                        <?php
                                        echo htmlspecialchars($fila["estado"]);
                                        ?>
                                    </span>

                                </div>

                            </div>

                        </a>

                    </li>

                <?php endwhile; ?>

            </ul>

        <?php else: ?>

            <p class="wa-empty">
                No tenés reparaciones con técnico asignado.
            </p>

        <?php endif; ?>

        <div class="wa-footer">

            <?php if ($tipo === "cliente"): ?>

                <a href="../cliente.php">
                    ← Volver al panel del cliente
                </a>

            <?php else: ?>

                <a href="../tecnico.php">
                    ← Volver al panel del técnico
                </a>

            <?php endif; ?>

        </div>

    </div>

    </body>

    </html>

    <?php

    exit;
}


/*
==========================================================
VERIFICAR QUE LA REPARACIÓN PERTENEZCA AL USUARIO
==========================================================
*/

if ($tipo === "cliente") {

    $sql = "SELECT
                r.id_reparacion,
                r.id_tecnico,
                d.id_cliente,
                d.marca,
                d.modelo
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
        die("No tenés permiso para acceder a esta reparación.");
    }

    $id_cliente = $id_usuario;
    $id_tecnico = intval($reparacion["id_tecnico"]);

} elseif ($tipo === "tecnico") {

    $sql = "SELECT
                r.id_reparacion,
                r.id_tecnico,
                d.id_cliente,
                d.marca,
                d.modelo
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
        die("No tenés permiso para acceder a esta reparación.");
    }

    $id_tecnico = $id_usuario;
    $id_cliente = intval($reparacion["id_cliente"]);

} else {

    die("Usuario no autorizado.");

}


/*
==========================================================
OBTENER MENSAJES
==========================================================
*/

$sql = "SELECT
            m.id_mensaje,
            m.contenido,
            m.fecha_hora,
            m.emisor,

            c.nombre AS nombre_cliente,
            c.apellido AS apellido_cliente,

            t.nombre AS nombre_tecnico,
            t.apellido AS apellido_tecnico

        FROM Mensaje m

        LEFT JOIN Cliente c
            ON m.id_cliente = c.id_cliente

        LEFT JOIN Tecnico t
            ON m.id_tecnico = t.id_tecnico

        WHERE m.id_reparacion = ?
        AND m.id_cliente = ?
        AND m.id_tecnico = ?

        ORDER BY m.fecha_hora ASC,
                 m.id_mensaje ASC";

$stmt = $conexion->prepare($sql);

$stmt->bind_param(
    "iii",
    $id_reparacion,
    $id_cliente,
    $id_tecnico
);

$stmt->execute();

$mensajes = $stmt->get_result();


/*
==========================================================
ÚLTIMA NEGOCIACIÓN
==========================================================
*/

$negociacion = null;
$negociacion_activa = false;
$puede_responder = false;

$sql = "SELECT
            m.id_mensaje,
            m.contenido,
            m.emisor,
            m.id_cliente,
            m.id_tecnico

        FROM Mensaje m

        WHERE m.id_reparacion = ?
        AND m.id_cliente = ?
        AND m.id_tecnico = ?

        AND (
            m.contenido LIKE '[NEGOCIACION]%'
            OR m.contenido LIKE '[NEGOCIACION_CERRADA]%'
            OR m.contenido LIKE 'El cliente solicita negociar el presupuesto.%'
        )

        ORDER BY m.id_mensaje DESC

        LIMIT 1";

$stmt = $conexion->prepare($sql);

$stmt->bind_param(
    "iii",
    $id_reparacion,
    $id_cliente,
    $id_tecnico
);

$stmt->execute();

$negociacion = $stmt->get_result()->fetch_assoc();


if ($negociacion) {

    $contenido = $negociacion["contenido"];
    $emisor_negociacion = $negociacion["emisor"];

    if (
        strpos(
            $contenido,
            "[NEGOCIACION_CERRADA]"
        ) === 0
    ) {

        $negociacion_activa = false;

    } elseif (
        strpos(
            $contenido,
            "[NEGOCIACION]"
        ) === 0
        ||
        strpos(
            $contenido,
            "El cliente solicita negociar el presupuesto."
        ) === 0
    ) {

        $negociacion_activa = true;

        if (
            $emisor_negociacion !== $tipo
        ) {
            $puede_responder = true;
        }
    }
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        Chat Reparación #<?php echo $id_reparacion; ?> - IMYA SOLUTIONS
    </title>

    <style>

        * {
            box-sizing: border-box;
        }

        html, body {
            height: 100%;
        }

        body {
            margin: 0;
            font-family: "Segoe UI", Helvetica, Arial, sans-serif;
            background: #ECE5DD;
        }

        .wa-chat-app {
            max-width: 500px;
            margin: 0 auto;
            height: 100vh;
            background: #ECE5DD;
            box-shadow: 0 0 12px rgba(0,0,0,0.15);
            display: flex;
            flex-direction: column;
        }

        /* ================= HEADER ================= */

        .wa-chat-header {
            flex: 0 0 auto;
            background: #075E54;
            color: #FFFFFF;
            padding: 10px 12px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .wa-back {
            display: flex;
            align-items: center;
            gap: 6px;
            color: #FFFFFF;
            text-decoration: none;
            font-size: 22px;
            flex: 0 0 auto;
        }

        .wa-back-label {
            font-size: 12px;
            font-weight: 600;
        }

        .wa-chat-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: #DFE5E7;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
            flex: 0 0 auto;
        }

        .wa-chat-title {
            flex: 1 1 auto;
            min-width: 0;
        }

        .wa-chat-title strong {
            display: block;
            font-size: 15px;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .wa-chat-title span {
            font-size: 12px;
            color: #D2EFE9;
        }

        .wa-home {
            color: #FFFFFF;
            text-decoration: none;
            font-size: 19px;
            flex: 0 0 auto;
            opacity: 0.9;
        }

        /* ================= MENSAJES ================= */

        .wa-messages {
            flex: 1 1 auto;
            overflow-y: auto;
            padding: 14px 10px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .wa-row {
            display: flex;
        }

        .wa-row.mine {
            justify-content: flex-end;
        }

        .wa-row.theirs {
            justify-content: flex-start;
        }

        .wa-row.system {
            justify-content: center;
        }

        .wa-bubble {
            max-width: 78%;
            padding: 7px 10px 8px;
            border-radius: 8px;
            font-size: 14px;
            line-height: 1.35;
            box-shadow: 0 1px 1px rgba(0,0,0,0.1);
            position: relative;
        }

        .wa-bubble.mine {
            background: #DCF8C6;
            color: #111B21;
            border-top-right-radius: 2px;
        }

        .wa-bubble.theirs {
            background: #FFFFFF;
            color: #111B21;
            border-top-left-radius: 2px;
        }

        .wa-bubble.system {
            background: #E1F0FB;
            color: #075E54;
            font-size: 12.5px;
            text-align: center;
            border-radius: 10px;
            max-width: 90%;
        }

        .wa-bubble p {
            margin: 0;
            white-space: pre-line;
            word-wrap: break-word;
        }

        .wa-bubble time {
            display: block;
            margin-top: 3px;
            font-size: 10.5px;
            color: #667781;
            text-align: right;
        }

        .wa-delete-form {
            position: absolute;
            top: 2px;
            right: -6px;
            transform: translateX(100%);
        }

        .wa-delete-btn {
            border: none;
            background: rgba(0,0,0,0.06);
            color: #667781;
            font-size: 12px;
            width: 22px;
            height: 22px;
            border-radius: 50%;
            cursor: pointer;
            line-height: 1;
        }

        .wa-delete-btn:hover {
            background: rgba(231, 76, 60, 0.15);
            color: #E74C3C;
        }

        /* ================= NEGOCIACIÓN ================= */

        .wa-negociacion {
            flex: 0 0 auto;
            background: #FFF7DA;
            border-top: 1px solid #F0E2A6;
            padding: 10px 14px;
        }

        .wa-negociacion h4 {
            margin: 0 0 4px;
            font-size: 13px;
            color: #7A6000;
        }

        .wa-negociacion p {
            margin: 0 0 8px;
            font-size: 13.5px;
            color: #4A3C00;
            white-space: pre-line;
        }

        .wa-negociacion-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }

        .wa-negociacion form {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .wa-btn {
            border: none;
            border-radius: 18px;
            padding: 7px 12px;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
        }

        .wa-btn-accept {
            background: #25D366;
            color: #FFFFFF;
        }

        .wa-btn-reject {
            background: #E74C3C;
            color: #FFFFFF;
        }

        .wa-btn-counter {
            background: #075E54;
            color: #FFFFFF;
        }

        .wa-negociacion input[type="number"] {
            width: 90px;
            padding: 6px 8px;
            border-radius: 14px;
            border: 1px solid #D8CB88;
            font-size: 12.5px;
        }

        /* ================= RESPUESTAS RÁPIDAS ================= */

        .wa-quick-panel {
            flex: 0 0 auto;
            display: none;
            background: #F7F7F7;
            border-top: 1px solid #E5E5E5;
            padding: 10px 12px;
        }

        .wa-quick-panel.open {
            display: block;
        }

        .wa-quick-panel h4 {
            margin: 0 0 8px;
            font-size: 12px;
            color: #075E54;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .wa-quick-item {
            display: flex;
            align-items: center;
            gap: 6px;
            background: #FFFFFF;
            border: 1px solid #E5E5E5;
            border-radius: 10px;
            padding: 8px 10px;
            margin-bottom: 8px;
        }

        .wa-quick-item label {
            font-size: 13px;
            color: #111B21;
            white-space: nowrap;
            flex: 0 0 auto;
        }

        .wa-quick-item input {
            flex: 1 1 auto;
            min-width: 0;
            border: 1px solid #DDD;
            border-radius: 8px;
            padding: 6px 8px;
            font-size: 13px;
        }

        .wa-quick-item button {
            flex: 0 0 auto;
            background: #075E54;
            color: #FFFFFF;
            border: none;
            border-radius: 16px;
            padding: 6px 12px;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
        }

        /* ================= COMPOSE BAR ================= */

        .wa-compose-wrap {
            flex: 0 0 auto;
            background: #F0F0F0;
            border-top: 1px solid #E5E5E5;
            padding: 8px 10px;
        }

        .wa-compose {
            display: flex;
            align-items: flex-end;
            gap: 8px;
        }

        .wa-plus {
            flex: 0 0 auto;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #075E54;
            color: #FFFFFF;
            border: none;
            font-size: 22px;
            line-height: 1;
            cursor: pointer;
        }

        .wa-compose textarea {
            flex: 1 1 auto;
            min-width: 0;
            resize: none;
            border: none;
            border-radius: 20px;
            padding: 10px 14px;
            font-size: 14px;
            font-family: inherit;
            max-height: 90px;
        }

        .wa-send {
            flex: 0 0 auto;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #25D366;
            color: #FFFFFF;
            border: none;
            font-size: 18px;
            cursor: pointer;
        }

        .wa-compose form {
            display: flex;
            align-items: flex-end;
            gap: 8px;
            flex: 1 1 auto;
        }

    </style>

</head>

<body>

<div class="wa-chat-app">

    <!-- ================= HEADER ================= -->

    <div class="wa-chat-header">

        <div class="wa-chat-avatar">🔧</div>

        <div class="wa-chat-title">

            <strong>
                <?php

                if ($tipo === "cliente") {

                    echo htmlspecialchars(
                        "T. " . $reparacion["marca"] . " " . $reparacion["modelo"]
                    );

                } else {

                    echo htmlspecialchars(
                        $reparacion["marca"] . " " . $reparacion["modelo"]
                    );

                }

                ?>
            </strong>

            <span>Reparación #<?php echo $id_reparacion; ?></span>

        </div>

        <a
            class="wa-home"
            href="<?php echo $tipo === 'cliente' ? '../cliente.php' : '../tecnico.php'; ?>"
            title="Ir al panel"
        >
            🗨️
        </a>

    </div>

    <!-- ================= MENSAJES ================= -->

    <div class="wa-messages" id="waMessages">

        <?php while ($mensaje = $mensajes->fetch_assoc()): ?>

            <?php

            $es_mio = ($mensaje["emisor"] === $tipo);

            $es_sistema =
                strpos($mensaje["contenido"], "[NEGOCIACION]") === 0 ||
                strpos($mensaje["contenido"], "[NEGOCIACION_CERRADA]") === 0;

            $contenido_mostrado = preg_replace(
                '/^\[.*?\]\s*/',
                '',
                $mensaje["contenido"]
            );

            $fila_clase = $es_sistema ? "system" : ($es_mio ? "mine" : "theirs");

            ?>

            <div class="wa-row <?php echo $fila_clase; ?>">

                <div class="wa-bubble <?php echo $fila_clase; ?>">

                    <p>
                        <?php
                        echo nl2br(htmlspecialchars($contenido_mostrado));
                        ?>
                    </p>

                    <?php if (!$es_sistema): ?>

                        <time>
                            <?php
                            echo htmlspecialchars(
                                date("H:i", strtotime($mensaje["fecha_hora"]))
                            );
                            ?>
                        </time>

                    <?php endif; ?>

                    <?php if ($es_mio && !$es_sistema): ?>

                        <form method="POST" action="borrar_mensaje.php" class="wa-delete-form">

                            <input type="hidden" name="id_mensaje" value="<?php echo intval($mensaje['id_mensaje']); ?>">
                            <input type="hidden" name="id_reparacion" value="<?php echo $id_reparacion; ?>">

                            <button
                                type="submit"
                                class="wa-delete-btn"
                                title="Borrar mensaje"
                                onclick="return confirm('¿Borrar este mensaje?');"
                            >
                                🗑
                            </button>

                        </form>

                    <?php endif; ?>

                </div>

            </div>

        <?php endwhile; ?>

    </div>

    <!-- ================= NEGOCIACIÓN ================= -->

    <?php if ($negociacion_activa && $puede_responder && $negociacion): ?>

    <div class="wa-negociacion">

        <h4>
            🟡
            <?php echo $negociacion["emisor"] === "cliente" ? "El cliente propuso un nuevo monto" : "El técnico propuso un nuevo monto"; ?>
        </h4>

        <p>
            <?php
            echo nl2br(htmlspecialchars($negociacion["contenido"]));
            ?>
        </p>

        <div class="wa-negociacion-actions">

            <form method="POST" action="enviar.php">

                <input type="hidden" name="tipo_mensaje" value="aceptar_negociacion">
                <input type="hidden" name="id_reparacion" value="<?php echo $id_reparacion; ?>">
                <input type="hidden" name="id_mensaje_negociacion" value="<?php echo $negociacion["id_mensaje"]; ?>">

                <button type="submit" class="wa-btn wa-btn-accept">
                    🟢 Aceptar
                </button>

            </form>

            <form method="POST" action="enviar.php">

                <input type="hidden" name="tipo_mensaje" value="contraoferta">
                <input type="hidden" name="id_reparacion" value="<?php echo $id_reparacion; ?>">
                <input type="hidden" name="id_mensaje_negociacion" value="<?php echo $negociacion["id_mensaje"]; ?>">

                <input type="number" name="dato" min="1" step="0.01" placeholder="Nuevo monto" required>

                <button type="submit" class="wa-btn wa-btn-counter">
                    🔄 Contraoferta
                </button>

            </form>

            <form method="POST" action="enviar.php">

                <input type="hidden" name="tipo_mensaje" value="rechazar_negociacion">
                <input type="hidden" name="id_reparacion" value="<?php echo $id_reparacion; ?>">
                <input type="hidden" name="id_mensaje_negociacion" value="<?php echo $negociacion["id_mensaje"]; ?>">

                <button type="submit" class="wa-btn wa-btn-reject">
                    🔴 Rechazar
                </button>

            </form>

        </div>

    </div>

    <?php endif; ?>

    <!-- ================= RESPUESTAS RÁPIDAS (SOLO TÉCNICO) ================= -->

    <?php if ($tipo === "tecnico"): ?>

    <div class="wa-quick-panel" id="waQuickPanel">

        <h4>Respuestas rápidas</h4>

        <form method="POST" action="enviar.php" class="wa-quick-item">

            <input type="hidden" name="tipo_mensaje" value="presupuesto">
            <input type="hidden" name="id_reparacion" value="<?php echo $id_reparacion; ?>">

            <label>El presupuesto será de: $</label>

            <input type="number" name="dato" placeholder="45000" required>

            <button type="submit">Enviar</button>

        </form>

        <form method="POST" action="enviar.php" class="wa-quick-item">

            <input type="hidden" name="tipo_mensaje" value="error">
            <input type="hidden" name="id_reparacion" value="<?php echo $id_reparacion; ?>">

            <label>El fallo fue:</label>

            <input type="text" name="dato" placeholder="Fuente dañada" required>

            <button type="submit">Enviar</button>

        </form>

        <form method="POST" action="enviar.php" class="wa-quick-item">

            <input type="hidden" name="tipo_mensaje" value="fecha">
            <input type="hidden" name="id_reparacion" value="<?php echo $id_reparacion; ?>">

            <label>Estará listo para el:</label>

            <input type="date" name="dato" required>

            <button type="submit">Enviar</button>

        </form>

    </div>

    <?php endif; ?>

    <!-- ================= COMPOSE BAR ================= -->

    <div class="wa-compose-wrap">

        <div class="wa-compose">

            <?php if ($tipo === "tecnico"): ?>

                <button type="button" class="wa-plus" id="waPlusBtn" title="Respuestas rápidas">
                    +
                </button>

            <?php endif; ?>

            <form method="POST" action="enviar.php">

                <input type="hidden" name="tipo_mensaje" value="libre">
                <input type="hidden" name="id_reparacion" value="<?php echo $id_reparacion; ?>">

                <textarea
                    name="dato"
                    rows="1"
                    placeholder="Escribí tu mensaje..."
                    required
                ></textarea>

                <button type="submit" class="wa-send" title="Enviar">
                    ➤
                </button>

            </form>

        </div>

    </div>

</div>

<script>

    (function () {

        var plusBtn = document.getElementById("waPlusBtn");
        var quickPanel = document.getElementById("waQuickPanel");

        if (plusBtn && quickPanel) {
            plusBtn.addEventListener("click", function () {
                quickPanel.classList.toggle("open");
            });
        }

        var messages = document.getElementById("waMessages");

        if (messages) {
            messages.scrollTop = messages.scrollHeight;
        }

    })();

</script>

</body>

</html>
