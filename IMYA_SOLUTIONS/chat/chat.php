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

    </div>

    </body>

    </html>

    <?php

    exit;
}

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

$lista_mensajes = $mensajes->fetch_all(MYSQLI_ASSOC);

$id_ultimo_mensaje = 0;

if (count($lista_mensajes) > 0) {
    $id_ultimo_mensaje = intval(end($lista_mensajes)["id_mensaje"]);
}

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
            background: #060608;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        .neon-bg {
            position: fixed;
            inset: 0;
            z-index: 0;
            overflow: hidden;
            background:
                radial-gradient(ellipse at 50% -10%, rgba(60, 20, 70, 0.55), transparent 45%),
                radial-gradient(ellipse at 50% 115%, rgba(30, 20, 60, 0.5), transparent 55%),
                #060608;
        }

        .tunnel-line {
            position: absolute;
            top: -6%;
            height: 4px;
            width: 75vw;
            max-width: 620px;
            border-radius: 4px;
            transform-origin: top center;
        }

        .tunnel-magenta {
            background: #E8319B;
            box-shadow:
                0 0 8px #E8319B,
                0 0 26px #E8319B,
                0 0 54px rgba(232, 49, 155, 0.55);
        }

        .tunnel-blue {
            background: #2A7BFF;
            box-shadow:
                0 0 8px #2A7BFF,
                0 0 24px #2A7BFF,
                0 0 48px rgba(42, 123, 255, 0.5);
        }

        .tl-left  { left: 50%; transform: rotate(-32deg); transform-origin: top left; }
        .tl-right { right: 50%; transform: rotate(32deg); transform-origin: top right; }

        .tb-left  { left: 50%; width: 62vw; max-width: 500px; transform: rotate(-46deg); transform-origin: top left; }
        .tb-right { right: 50%; width: 62vw; max-width: 500px; transform: rotate(46deg); transform-origin: top right; }

        .tunnel-floor {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            height: 30vh;
            background: linear-gradient(180deg, transparent, rgba(20, 10, 30, 0.65));
        }

        .wa-chat-app {
            position: relative;
            z-index: 1;
            max-width: 500px;
            margin: 0 auto;
            height: 100vh;
            background: rgba(14, 12, 18, 0.86);
            border-left: 1px solid rgba(232, 49, 155, 0.15);
            border-right: 1px solid rgba(42, 123, 255, 0.15);
            box-shadow:
                0 0 60px rgba(232, 49, 155, 0.12),
                0 0 90px rgba(42, 123, 255, 0.1);
            backdrop-filter: blur(8px);
            display: flex;
            flex-direction: column;
        }

        .wa-chat-header {
            flex: 0 0 auto;
            background: linear-gradient(120deg, #1C0F26, #170B29);
            color: #FFFFFF;
            padding: 10px 12px;
            display: flex;
            border-bottom: 1px solid rgba(232, 49, 155, 0.25);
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
            background: rgba(232, 49, 155, 0.15);
            border: 1px solid rgba(42, 123, 255, 0.35);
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
            color: #C79BF5;
        }

        .wa-home {
            color: #FFFFFF;
            text-decoration: none;
            font-size: 19px;
            flex: 0 0 auto;
            opacity: 0.9;
        }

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
            background: linear-gradient(135deg, rgba(232, 49, 155, 0.22), rgba(232, 49, 155, 0.14));
            border: 1px solid rgba(232, 49, 155, 0.35);
            color: #F5EAF2;
            border-top-right-radius: 2px;
        }

        .wa-bubble.theirs {
            background: rgba(42, 123, 255, 0.12);
            border: 1px solid rgba(42, 123, 255, 0.3);
            color: #EAF0FB;
            border-top-left-radius: 2px;
        }

        .wa-bubble.system {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #C79BF5;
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
            color: rgba(255,255,255,0.45);
            text-align: right;
        }

        .wa-bubble-mia {
            cursor: pointer;
        }

        .wa-ctx-menu {
            position: fixed;
            z-index: 50;
            background: #202124;
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 10px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.5);
            overflow: hidden;
            min-width: 160px;
            display: none;
        }

        .wa-ctx-menu.open {
            display: block;
        }

        .wa-ctx-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 11px 14px;
            font-size: 13.5px;
            color: #F2F2F5;
            cursor: pointer;
            background: none;
            border: none;
            width: 100%;
            text-align: left;
            font-family: inherit;
        }

        .wa-ctx-item:hover {
            background: rgba(255,255,255,0.08);
        }

        .wa-ctx-item.danger {
            color: #FF6B6B;
        }

        .wa-ctx-item[disabled] {
            opacity: 0.35;
            cursor: not-allowed;
        }

        .wa-ctx-item[disabled]:hover {
            background: none;
        }

        .wa-edit-banner {
            display: none;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 8px 14px;
            background: rgba(178, 75, 243, 0.12);
            border-top: 1px solid rgba(178, 75, 243, 0.3);
            font-size: 12.5px;
            color: #D9A8FF;
        }

        .wa-edit-banner.open {
            display: flex;
        }

        .wa-edit-cancel {
            background: none;
            border: none;
            color: #D9A8FF;
            font-size: 15px;
            cursor: pointer;
            line-height: 1;
        }

        .wa-negociacion {
            flex: 0 0 auto;
            background: rgba(178, 75, 243, 0.1);
            border-top: 1px solid rgba(178, 75, 243, 0.3);
            padding: 10px 14px;
        }

        .wa-negociacion h4 {
            margin: 0 0 4px;
            font-size: 13px;
            color: #D9A8FF;
        }

        .wa-negociacion p {
            margin: 0 0 8px;
            font-size: 13.5px;
            color: #E8DAF5;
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
            background: linear-gradient(135deg, #2A7BFF, #E8319B);
            color: #FFFFFF;
        }

        .wa-negociacion input[type="number"] {
            width: 90px;
            padding: 6px 8px;
            border-radius: 14px;
            border: 1px solid rgba(178, 75, 243, 0.4);
            background: rgba(255,255,255,0.06);
            color: #F2F0F8;
            font-size: 12.5px;
        }

        .wa-quick-panel {
            flex: 0 0 auto;
            display: none;
            background: rgba(255,255,255,0.03);
            border-top: 1px solid rgba(42, 123, 255, 0.2);
            padding: 10px 12px;
        }

        .wa-quick-panel.open {
            display: block;
        }

        .wa-quick-panel h4 {
            margin: 0 0 8px;
            font-size: 12px;
            color: #6FA8FF;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .wa-quick-item {
            display: flex;
            align-items: center;
            gap: 6px;
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 10px;
            padding: 8px 10px;
            margin-bottom: 8px;
        }

        .wa-quick-item label {
            font-size: 13px;
            color: #EAEAEF;
            white-space: nowrap;
            flex: 0 0 auto;
        }

        .wa-quick-item input {
            flex: 1 1 auto;
            min-width: 0;
            border: 1px solid rgba(255,255,255,0.15);
            background: rgba(0,0,0,0.25);
            color: #F2F0F8;
            border-radius: 8px;
            padding: 6px 8px;
            font-size: 13px;
        }

        .wa-quick-item button {
            flex: 0 0 auto;
            background: linear-gradient(135deg, #2A7BFF, #E8319B);
            color: #FFFFFF;
            border: none;
            border-radius: 16px;
            padding: 6px 12px;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
        }

        .wa-compose-wrap {
            flex: 0 0 auto;
            background: rgba(255,255,255,0.03);
            border-top: 1px solid rgba(232, 49, 155, 0.2);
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
            background: linear-gradient(135deg, #2A7BFF, #E8319B);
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
            border: 1px solid rgba(255,255,255,0.1);
            background: rgba(255,255,255,0.06);
            color: #F2F0F8;
            border-radius: 20px;
            padding: 10px 14px;
            font-size: 14px;
            font-family: inherit;
            max-height: 90px;
        }

        .wa-compose textarea::placeholder {
            color: rgba(255,255,255,0.4);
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

    <div class="neon-bg">
        <div class="tunnel-line tunnel-magenta tl-left"></div>
        <div class="tunnel-line tunnel-magenta tl-right"></div>
        <div class="tunnel-line tunnel-blue tb-left"></div>
        <div class="tunnel-line tunnel-blue tb-right"></div>
        <div class="tunnel-floor"></div>
    </div>

<div class="wa-chat-app">

    <div class="wa-chat-header">

        <div class="wa-chat-avatar">👤</div>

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
            💬
        </a>

    </div>

    <div class="wa-messages" id="waMessages">

        <?php foreach ($lista_mensajes as $mensaje): ?>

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

            $es_editable =
                $es_mio &&
                !$es_sistema &&
                intval($mensaje["id_mensaje"]) === $id_ultimo_mensaje;

            $puede_borrar = $es_mio && !$es_sistema;

            ?>

            <div class="wa-row <?php echo $fila_clase; ?>">

                <div
                    class="wa-bubble <?php echo $fila_clase; ?><?php echo $puede_borrar ? ' wa-bubble-mia' : ''; ?>"
                    <?php if ($puede_borrar): ?>
                        data-id-mensaje="<?php echo intval($mensaje['id_mensaje']); ?>"
                        data-editable="<?php echo $es_editable ? '1' : '0'; ?>"
                        data-contenido="<?php echo htmlspecialchars($contenido_mostrado, ENT_QUOTES); ?>"
                    <?php endif; ?>
                >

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

                </div>

            </div>

        <?php endforeach; ?>

    </div>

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

    <div class="wa-edit-banner" id="waEditBanner">
        <span>✏️ Editando mensaje</span>
        <button type="button" class="wa-edit-cancel" id="waEditCancel" title="Cancelar edición">
            ✕
        </button>
    </div>

    <div class="wa-compose-wrap">

        <div class="wa-compose">

            <?php if ($tipo === "tecnico"): ?>

                <button type="button" class="wa-plus" id="waPlusBtn" title="Respuestas rápidas">
                    +
                </button>

            <?php endif; ?>

            <form method="POST" action="enviar.php" id="waComposeForm">

                <input type="hidden" name="tipo_mensaje" value="libre" id="waTipoMensaje">
                <input type="hidden" name="id_reparacion" value="<?php echo $id_reparacion; ?>">
                <input type="hidden" name="id_mensaje" value="" id="waIdMensajeEditar">

                <textarea
                    name="dato"
                    rows="1"
                    placeholder="Escribí tu mensaje..."
                    required
                    id="waComposeInput"
                ></textarea>

                <button type="submit" class="wa-send" title="Enviar" id="waSendBtn">
                    ➤
                </button>

            </form>

        </div>

    </div>

    <div class="wa-ctx-menu" id="waCtxMenu">

        <button type="button" class="wa-ctx-item" id="waCtxEditar" disabled>
            ✏️ Editar
        </button>

        <form method="POST" action="borrar_mensaje.php" id="waCtxBorrarForm">
            <input type="hidden" name="id_mensaje" value="" id="waCtxBorrarId">
            <input type="hidden" name="id_reparacion" value="<?php echo $id_reparacion; ?>">
            <button type="submit" class="wa-ctx-item danger" id="waCtxBorrar">
                🗑 Borrar
            </button>
        </form>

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

        var ctxMenu = document.getElementById("waCtxMenu");
        var ctxEditar = document.getElementById("waCtxEditar");
        var ctxBorrarId = document.getElementById("waCtxBorrarId");

        var editBanner = document.getElementById("waEditBanner");
        var editCancel = document.getElementById("waEditCancel");
        var composeForm = document.getElementById("waComposeForm");
        var composeInput = document.getElementById("waComposeInput");
        var tipoMensajeInput = document.getElementById("waTipoMensaje");
        var idMensajeEditarInput = document.getElementById("waIdMensajeEditar");

        var mensajeActivo = null;

        function cerrarMenu() {
            ctxMenu.classList.remove("open");
            mensajeActivo = null;
        }

        document.querySelectorAll(".wa-bubble-mia").forEach(function (bubble) {

            bubble.addEventListener("contextmenu", function (e) {

                e.preventDefault();

                mensajeActivo = bubble;

                var idMensaje = bubble.getAttribute("data-id-mensaje");
                var editable = bubble.getAttribute("data-editable") === "1";

                ctxBorrarId.value = idMensaje;

                if (editable) {
                    ctxEditar.removeAttribute("disabled");
                    ctxEditar.title = "";
                } else {
                    ctxEditar.setAttribute("disabled", "disabled");
                    ctxEditar.title = "Solo se puede editar el último mensaje";
                }

                var x = e.clientX;
                var y = e.clientY;

                ctxMenu.style.left = x + "px";
                ctxMenu.style.top = y + "px";
                ctxMenu.classList.add("open");

                // Evitar que el menú se salga de la pantalla por abajo/derecha

                var rect = ctxMenu.getBoundingClientRect();

                if (rect.bottom > window.innerHeight) {
                    ctxMenu.style.top = (y - rect.height) + "px";
                }

                if (rect.right > window.innerWidth) {
                    ctxMenu.style.left = (x - rect.width) + "px";
                }
            });
        });

        document.addEventListener("click", function (e) {

            if (!ctxMenu.contains(e.target)) {
                cerrarMenu();
            }
        });

        ctxEditar.addEventListener("click", function () {

            if (ctxEditar.hasAttribute("disabled") || !mensajeActivo) {
                return;
            }

            var idMensaje = mensajeActivo.getAttribute("data-id-mensaje");
            var contenido = mensajeActivo.getAttribute("data-contenido");

            composeInput.value = contenido;
            tipoMensajeInput.value = "editar";
            idMensajeEditarInput.value = idMensaje;
            composeForm.action = "editar_mensaje.php";

            editBanner.classList.add("open");
            composeInput.focus();

            cerrarMenu();
        });

        editCancel.addEventListener("click", function () {

            composeInput.value = "";
            tipoMensajeInput.value = "libre";
            idMensajeEditarInput.value = "";
            composeForm.action = "enviar.php";

            editBanner.classList.remove("open");
        });

        document.getElementById("waCtxBorrarForm").addEventListener("submit", function (e) {

            if (!confirm("¿Borrar este mensaje?")) {
                e.preventDefault();
            }
        });

    })();

</script>

</body>

</html>
