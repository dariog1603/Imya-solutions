<?php

session_start();

require_once "conexion.php";

if (!isset($_SESSION["tipo"]) || $_SESSION["tipo"] !== "administrador") {
    header("Location: login.php");
    exit;
}

$id_reparacion = intval($_GET["id_reparacion"] ?? 0);

if ($id_reparacion <= 0) {
    die("Reparación no válida.");
}


/*
==========================================================
DATOS DE LA REPARACIÓN (verifica que exista y tenga técnico)
==========================================================
*/

$sql = "SELECT
            r.id_reparacion,
            r.estado,
            c.nombre AS nombre_cliente,
            c.apellido AS apellido_cliente,
            t.nombre AS nombre_tecnico,
            t.apellido AS apellido_tecnico,
            d.marca,
            d.modelo
        FROM Reparacion r
        INNER JOIN Dispositivo d
            ON r.id_dispositivo = d.id_dispositivo
        INNER JOIN Cliente c
            ON d.id_cliente = c.id_cliente
        INNER JOIN Tecnico t
            ON r.id_tecnico = t.id_tecnico
        WHERE r.id_reparacion = ?";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id_reparacion);
$stmt->execute();

$reparacion = $stmt->get_result()->fetch_assoc();

if (!$reparacion) {
    die("No se encontró esa conversación.");
}


/*
==========================================================
MENSAJES
==========================================================
*/

$sql = "SELECT contenido, emisor, fecha_hora
        FROM Mensaje
        WHERE id_reparacion = ?
        ORDER BY fecha_hora ASC, id_mensaje ASC";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id_reparacion);
$stmt->execute();

$lista_mensajes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Chat Reparación #<?php echo $id_reparacion; ?> - IMYA SOLUTIONS</title>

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
            font-size: 14px;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .wa-chat-title span {
            font-size: 12px;
            color: #C79BF5;
        }

        .wa-readonly-badge {
            flex: 0 0 auto;
            font-size: 10.5px;
            font-weight: 700;
            color: #FFC24B;
            background: rgba(255, 194, 75, 0.12);
            border: 1px solid rgba(255, 194, 75, 0.35);
            padding: 4px 8px;
            border-radius: 10px;
            white-space: nowrap;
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

        .wa-bubble .autor {
            display: block;
            font-size: 10.5px;
            font-weight: 700;
            opacity: 0.7;
            margin-bottom: 2px;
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

        .wa-empty {
            padding: 40px 20px;
            text-align: center;
            color: #8A8A93;
            font-size: 13.5px;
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

            <a class="wa-back" href="administrador.php" title="Volver al panel">←</a>

            <div class="wa-chat-avatar">👁️</div>

            <div class="wa-chat-title">

                <strong>
                    <?php
                    echo htmlspecialchars(
                        $reparacion["nombre_cliente"] . " " . $reparacion["apellido_cliente"]
                        . " ↔ "
                        . $reparacion["nombre_tecnico"] . " " . $reparacion["apellido_tecnico"]
                    );
                    ?>
                </strong>

                <span>
                    <?php
                    echo htmlspecialchars(
                        $reparacion["marca"] . " " . $reparacion["modelo"]
                        . " · Reparación #" . $id_reparacion
                    );
                    ?>
                </span>

            </div>

            <a
                class="wa-back"
                href="historial.php?id=<?php echo $id_reparacion; ?>"
                title="Ver historial de estados"
                style="font-size: 15px;"
            >
                📜
            </a>

            <span class="wa-readonly-badge">SOLO LECTURA</span>

        </div>

        <div class="wa-messages">

            <?php if (count($lista_mensajes) > 0): ?>

                <?php foreach ($lista_mensajes as $mensaje): ?>

                    <?php

                    $es_sistema =
                        strpos($mensaje["contenido"], "[NEGOCIACION]") === 0 ||
                        strpos($mensaje["contenido"], "[NEGOCIACION_CERRADA]") === 0;

                    $contenido_mostrado = preg_replace(
                        '/^\[.*?\]\s*/',
                        '',
                        $mensaje["contenido"]
                    );

                    // Para el admin: técnico a la derecha (mine), cliente a la izquierda (theirs)
                    $fila_clase = $es_sistema ? "system" : ($mensaje["emisor"] === "tecnico" ? "mine" : "theirs");

                    ?>

                    <div class="wa-row <?php echo $fila_clase; ?>">

                        <div class="wa-bubble <?php echo $fila_clase; ?>">

                            <?php if (!$es_sistema): ?>
                                <span class="autor">
                                    <?php echo $mensaje["emisor"] === "tecnico" ? "Técnico" : "Cliente"; ?>
                                </span>
                            <?php endif; ?>

                            <p>
                                <?php echo nl2br(htmlspecialchars($contenido_mostrado)); ?>
                            </p>

                            <?php if (!$es_sistema): ?>

                                <time>
                                    <?php echo htmlspecialchars(date("H:i", strtotime($mensaje["fecha_hora"]))); ?>
                                </time>

                            <?php endif; ?>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <p class="wa-empty">Todavía no hay mensajes en esta conversación.</p>

            <?php endif; ?>

        </div>

    </div>

</body>

</html>