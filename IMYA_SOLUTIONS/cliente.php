<?php

session_start();

require_once "conexion.php";

if (!isset($_SESSION["tipo"]) || $_SESSION["tipo"] !== "cliente") {
    header("Location: login.php");
    exit;
}

$id_cliente = intval($_SESSION["id"]);

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["accion"])) {

    $id_presupuesto = intval($_POST["id_presupuesto"] ?? 0);
    $accion = $_POST["accion"] ?? "";

    if ($accion === "aprobar" || $accion === "rechazar") {

        $nuevo_estado = ($accion === "aprobar") ? "aprobado" : "rechazado";

        // Verificación de permiso (solo lectura, no toca Reparacion en un UPDATE)
        $sql = "SELECT p.estado, p.id_reparacion, r.id_tecnico
                FROM Presupuesto p
                INNER JOIN Reparacion r
                    ON p.id_reparacion = r.id_reparacion
                INNER JOIN Dispositivo d
                    ON r.id_dispositivo = d.id_dispositivo
                WHERE p.id_presupuesto = ?
                AND d.id_cliente = ?";

        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("ii", $id_presupuesto, $id_cliente);
        $stmt->execute();

        $datos = $stmt->get_result()->fetch_assoc();

        if ($datos && $datos["estado"] === "pendiente") {

            $id_reparacion_p = $datos["id_reparacion"];
            $id_tecnico_p = $datos["id_tecnico"];

            // UPDATE de una sola tabla: así el trigger puede
            // actualizar Reparacion sin que MySQL lo bloquee.
            $sql = "UPDATE Presupuesto
                    SET estado = ?
                    WHERE id_presupuesto = ?
                    AND estado = 'pendiente'";

            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("si", $nuevo_estado, $id_presupuesto);
            $stmt->execute();

            $mensaje = ($nuevo_estado === "aprobado")
                ? "El cliente aprobó el presupuesto."
                : "El cliente rechazó el presupuesto.";

            $sql = "INSERT INTO Mensaje
                    (id_reparacion, id_cliente, id_tecnico, contenido, fecha_hora, emisor)
                    VALUES (?, ?, ?, ?, NOW(), 'cliente')";

            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("iiis", $id_reparacion_p, $id_cliente, $id_tecnico_p, $mensaje);
            $stmt->execute();

            // Ya no hace falta actualizar Reparacion acá a mano:
            // el trigger trg_presupuesto_update_actualiza_reparacion
            // se encarga de pasarla a 'aprobado' cuando corresponde.
        }

        header("Location: cliente.php?tab=en_reparacion");
        exit;

    }

    elseif ($accion === "negociar") {

        $propuesta = trim($_POST["propuesta"] ?? "");

        if ($propuesta !== "") {

            $sql = "SELECT p.monto, p.id_reparacion, r.id_tecnico
                    FROM Presupuesto p
                    INNER JOIN Reparacion r
                        ON p.id_reparacion = r.id_reparacion
                    INNER JOIN Dispositivo d
                        ON r.id_dispositivo = d.id_dispositivo
                    WHERE p.id_presupuesto = ?
                    AND d.id_cliente = ?";

            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("ii", $id_presupuesto, $id_cliente);
            $stmt->execute();

            $datos = $stmt->get_result()->fetch_assoc();

            if ($datos) {

                $monto = number_format($datos["monto"], 2, ',', '.');
                $id_reparacion_p = $datos["id_reparacion"];
                $id_tecnico_p = $datos["id_tecnico"];

                $mensaje =
                    "El cliente solicita negociar el presupuesto."
                    . "\nPresupuesto actual: $" . $monto
                    . "\nPropuesta del cliente: " . $propuesta;

                $sql = "INSERT INTO Mensaje
                        (id_reparacion, id_cliente, id_tecnico, contenido, fecha_hora, emisor)
                        VALUES (?, ?, ?, ?, NOW(), 'cliente')";

                $stmt = $conexion->prepare($sql);
                $stmt->bind_param("iiis", $id_reparacion_p, $id_cliente, $id_tecnico_p, $mensaje);
                $stmt->execute();

            }
        }

        header("Location: cliente.php?tab=en_reparacion&negociacion=1");
        exit;

    }
}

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
$stmt->bind_param("i", $id_cliente);
$stmt->execute();

$chats = $stmt->get_result();

$sql = "SELECT
            r.id_reparacion,
            r.estado,
            r.fecha_ingreso,
            r.fecha_estimada_entrega,
            r.id_tecnico,
            d.marca,
            d.modelo,
            d.tipo_dispositivo,
            t.nombre AS nombre_tecnico,
            t.apellido AS apellido_tecnico
        FROM Reparacion r
        INNER JOIN Dispositivo d
            ON r.id_dispositivo = d.id_dispositivo
        LEFT JOIN Tecnico t
            ON r.id_tecnico = t.id_tecnico
        WHERE d.id_cliente = ?
        ORDER BY r.fecha_ingreso DESC";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id_cliente);
$stmt->execute();

$pendientes = $stmt->get_result();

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

function colorEstado($estado) {

    switch ($estado) {

        case "ingresado":
            return "#8B8B99";

        case "en_diagnostico":
            return "#4FC3F7";

        case "presupuestado":
            return "#B24BF3";

        case "aprobado":
            return "#25D366";

        case "en_reparacion":
            return "#F2A93B";

        case "finalizado":
            return "#7C4DFF";

        case "entregado":
            return "#5E5E6E";

        default:
            return "#8B8B99";
    }
}

function textoEstado($estado) {

    $mapa = [
        "ingresado"      => "Ingresado",
        "en_diagnostico" => "En diagnóstico",
        "presupuestado"  => "Presupuestado",
        "aprobado"       => "Aprobado",
        "en_reparacion"  => "En reparación",
        "finalizado"     => "Finalizado",
        "entregado"      => "Entregado",
    ];

    return $mapa[$estado] ?? htmlspecialchars($estado);
}

function colorPresupuesto($estado) {

    switch ($estado) {

        case "pendiente":
            return "#F2A93B";

        case "aprobado":
            return "#25D366";

        case "rechazado":
            return "#E74C3C";

        default:
            return "#8B8B99";
    }
}

function textoPresupuesto($estado) {

    $mapa = [
        "pendiente" => "Pendiente",
        "aprobado"  => "Aprobado",
        "rechazado" => "Rechazado",
    ];

    return $mapa[$estado] ?? htmlspecialchars($estado);
}

$total_pendientes = $pendientes->num_rows;

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Panel Cliente - IMYA SOLUTIONS</title>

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
            background: #14101F;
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
                radial-gradient(circle at 8% 50%, rgba(178, 75, 243, 0.18), transparent 30%),
                radial-gradient(circle at 92% 50%, rgba(178, 75, 243, 0.18), transparent 30%),
                linear-gradient(180deg, #1B1330, #14101F 60%);
        }

        .chevron {
            position: absolute;
            top: 50%;
            width: 46vw;
            max-width: 340px;
            height: 130vh;
            border: 3px solid rgba(178, 75, 243, 0.55);
            border-left: none;
            border-bottom: none;
            box-shadow:
                0 0 14px rgba(178, 75, 243, 0.55),
                0 0 40px rgba(178, 75, 243, 0.25);
            opacity: 0.55;
        }

        .chevron-left {
            left: -22vw;
            transform: translateY(-50%) rotate(45deg);
        }

        .chevron-right {
            right: -22vw;
            transform: translateY(-50%) rotate(-135deg);
        }

        .wa-app {
            position: relative;
            z-index: 1;
            max-width: 500px;
            width: 100%;
            margin: 0 auto;
            height: 100vh;
            background: rgba(22, 17, 34, 0.78);
            border: 1px solid rgba(178, 75, 243, 0.18);
            box-shadow:
                0 0 0 1px rgba(255,255,255,0.02),
                0 24px 70px rgba(0,0,0,0.55),
                0 0 50px rgba(124, 77, 255, 0.12);
            backdrop-filter: blur(10px);
            display: flex;
            flex-direction: column;
        }

        .wa-header {
            background: linear-gradient(120deg, #2A1B45, #431B63);
            color: #F2F0F8;
            padding: 16px 16px 0;
            border-bottom: 1px solid rgba(178, 75, 243, 0.25);
        }

        .wa-header-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .wa-header-title {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .wa-avatar-user {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, #7C4DFF, #B24BF3);
            color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 15px;
            flex: 0 0 auto;
            box-shadow: 0 0 14px rgba(178, 75, 243, 0.55);
        }

        .wa-header h1 {
            margin: 0;
            font-size: 17px;
            font-weight: 700;
            letter-spacing: 0.3px;
        }

        .wa-header p {
            margin: 1px 0 0;
            font-size: 12px;
            color: #C6B8E0;
        }

        .wa-logout {
            color: #F2F0F8;
            text-decoration: none;
            font-size: 20px;
            padding: 6px;
            opacity: 0.9;
        }

        .wa-tabbar {
            display: flex;
            margin-top: 14px;
        }

        .wa-tab {
            flex: 1;
            text-align: center;
            padding: 10px 4px;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.3px;
            color: #9C8CB8;
            background: none;
            border: none;
            border-bottom: 3px solid transparent;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .wa-tab.active {
            color: #FFFFFF;
            border-bottom: 3px solid #B24BF3;
            text-shadow: 0 0 10px rgba(178, 75, 243, 0.8);
        }

        .wa-tab-count {
            background: linear-gradient(135deg, #7C4DFF, #B24BF3);
            color: #FFFFFF;
            font-size: 11px;
            font-weight: 700;
            padding: 1px 7px;
            border-radius: 10px;
            min-width: 18px;
        }

        .wa-viewport {
            flex: 1;
            overflow: hidden;
        }

        .wa-track {
            display: flex;
            width: 200%;
            height: 100%;
            transition: transform 0.25s ease;
        }

        .wa-panel {
            width: 50%;
            overflow-y: auto;
        }

        .wa-list {
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .wa-item,
        .wa-item-static {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            text-decoration: none;
            color: inherit;
            border-bottom: 1px solid rgba(178, 75, 243, 0.1);
        }

        .wa-item:active,
        .wa-item:hover {
            background: rgba(178, 75, 243, 0.08);
        }

        .wa-avatar {
            flex: 0 0 auto;
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: rgba(178, 75, 243, 0.15);
            border: 1px solid rgba(178, 75, 243, 0.3);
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
            color: #F2F0F8;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .wa-time {
            flex: 0 0 auto;
            font-size: 12px;
            color: #9C8CB8;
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
            color: #A99BC4;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .wa-badge {
            flex: 0 0 auto;
            font-size: 11px;
            padding: 2px 8px;
            border-radius: 10px;
            color: #FFFFFF;
            white-space: nowrap;
        }

        .wa-sub {
            font-size: 13px;
            color: #A99BC4;
        }

        .wa-empty {
            padding: 40px 20px;
            text-align: center;
            color: #9C8CB8;
            font-size: 14px;
        }

        .wa-section-title {
            padding: 10px 16px 4px;
            font-size: 12px;
            font-weight: 700;
            color: #C79BF5;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .wa-footer {
            padding: 14px 16px;
            text-align: center;
            border-top: 1px solid rgba(178, 75, 243, 0.15);
        }

        .wa-footer a {
            display: block;
            color: #C79BF5;
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
            margin: 4px 0;
        }

        .presu-card {
            margin: 12px 14px;
            background: rgba(178, 75, 243, 0.07);
            border: 1px solid rgba(178, 75, 243, 0.2);
            border-radius: 14px;
            padding: 14px 16px;
        }

        .presu-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 8px;
            margin-bottom: 6px;
        }

        .presu-device {
            font-size: 13px;
            color: #C79BF5;
            font-weight: 600;
        }

        .presu-badge {
            flex: 0 0 auto;
            font-size: 11px;
            font-weight: 700;
            padding: 2px 9px;
            border-radius: 10px;
            color: #FFFFFF;
            white-space: nowrap;
        }

        .presu-monto {
            font-size: 22px;
            font-weight: 700;
            color: #F2F0F8;
            margin: 2px 0 4px;
        }

        .presu-detalle {
            font-size: 13.5px;
            color: #C6BBDA;
            margin-bottom: 6px;
            white-space: pre-line;
        }

        .presu-fecha {
            font-size: 11.5px;
            color: #8F87A0;
            margin-bottom: 10px;
        }

        .presu-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .presu-btn {
            border: none;
            border-radius: 18px;
            padding: 8px 14px;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
            color: #FFFFFF;
        }

        .presu-btn-aprobar {
            background: #25D366;
        }

        .presu-btn-rechazar {
            background: #E74C3C;
        }

        .presu-btn-negociar {
            background: linear-gradient(135deg, #7C4DFF, #B24BF3);
        }

        .presu-negociar-form {
            display: none;
            gap: 8px;
            margin-top: 10px;
        }

        .presu-negociar-form.open {
            display: flex;
        }

        .presu-negociar-form input[type="text"] {
            flex: 1 1 auto;
            min-width: 0;
            padding: 9px 12px;
            border-radius: 16px;
            border: 1px solid rgba(178, 75, 243, 0.35);
            background: rgba(255,255,255,0.05);
            color: #F2F0F8;
            font-size: 13px;
        }

        .presu-negociar-form button {
            flex: 0 0 auto;
            border: none;
            border-radius: 16px;
            padding: 9px 14px;
            background: linear-gradient(135deg, #7C4DFF, #B24BF3);
            color: #FFFFFF;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
        }

        .presu-note {
            margin: 10px 14px;
            padding: 10px 12px;
            background: rgba(37, 211, 102, 0.12);
            border: 1px solid rgba(37, 211, 102, 0.35);
            border-radius: 10px;
            font-size: 12.5px;
            color: #6EE7A8;
        }

        .wa-item-toggle {
            width: 100%;
            background: none;
            border: none;
            border-left: none;
            border-right: none;
            border-top: none;
            font-family: inherit;
            text-align: left;
            cursor: pointer;
        }

        .wa-chevron-toggle {
            flex: 0 0 auto;
            color: #C79BF5;
            font-size: 13px;
            transition: transform 0.2s ease;
        }

        .wa-item-toggle.open .wa-chevron-toggle {
            transform: rotate(180deg);
        }

        .wa-detail {
            max-height: 0;
            overflow: hidden;
            background: rgba(178, 75, 243, 0.05);
            border-bottom: 1px solid rgba(178, 75, 243, 0.1);
            transition: max-height 0.35s ease;
        }

        .wa-detail.open {
            max-height: 2400px;
        }

        .wa-detail-row {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            padding: 8px 16px;
            border-bottom: 1px solid rgba(255,255,255,0.04);
            font-size: 13px;
        }

        .wa-detail-label {
            color: #9C8CB8;
            flex: 0 0 auto;
        }

        .wa-detail-value {
            color: #F2F0F8;
            text-align: right;
            font-weight: 600;
        }

        .wa-detail-actions {
            padding: 12px 16px 4px;
            display: flex;
            gap: 8px;
        }

        .wa-detail-btn {
            flex: 1 1 0;
            display: block;
            text-align: center;
            text-decoration: none;
            font-size: 12.5px;
            font-weight: 700;
            padding: 9px 10px;
            border-radius: 16px;
            background: linear-gradient(135deg, #7C4DFF, #B24BF3);
            color: #FFFFFF;
        }

        .wa-detail-btn-secundario {
            background: rgba(178, 75, 243, 0.12);
            border: 1px solid rgba(178, 75, 243, 0.4);
            color: #D9A8FF;
        }

        .wa-detail-presu {
            margin: 4px 14px 14px;
            padding: 12px 14px;
            background: rgba(178, 75, 243, 0.08);
            border: 1px solid rgba(178, 75, 243, 0.2);
            border-radius: 12px;
        }

        .wa-detail-presu-vacio {
            padding: 14px 16px 18px;
            font-size: 13px;
            color: #9C8CB8;
        }

    </style>

</head>

<body>

    <div class="neon-bg">
        <div class="chevron chevron-left"></div>
        <div class="chevron chevron-right"></div>
    </div>

<div class="wa-app">

    <div class="wa-header">

        <div class="wa-header-top">

            <div class="wa-header-title">

                <div class="wa-avatar-user">
                    <?php
                    echo htmlspecialchars(
                        mb_substr($_SESSION["nombre"] ?? "C", 0, 1)
                    );
                    ?>
                </div>

                <div>
                    <h1>IMYA SOLUTIONS</h1>
                    <p>
                        <?php
                        echo htmlspecialchars(
                            $_SESSION["nombre"] . " " . $_SESSION["apellido"]
                        );
                        ?>
                    </p>
                </div>

            </div>

            <a class="wa-logout" href="logout.php" title="Cerrar sesión">
                ⏻
            </a>

        </div>

        <div class="wa-tabbar">

            <button class="wa-tab active" data-tab="0" type="button">
                💬 CHATS
            </button>

            <button class="wa-tab" data-tab="1" type="button">
                🔧 EN REPARACIÓN
                <?php if ($total_pendientes > 0): ?>
                    <span class="wa-tab-count">
                        <?php echo $total_pendientes; ?>
                    </span>
                <?php endif; ?>
            </button>

        </div>

    </div>

    <div class="wa-viewport">

        <div class="wa-track">

            <div class="wa-panel">

                <?php if ($chats->num_rows > 0): ?>

                    <ul class="wa-list">

                        <?php while ($fila = $chats->fetch_assoc()): ?>

                            <?php

                            $nombre_contacto =
                                "T. " .
                                $fila["marca"] . " " .
                                $fila["modelo"];

                            $preview = $fila["ultimo_mensaje"] ?? "";

                            $preview = preg_replace(
                                '/^\[.*?\]\s*/',
                                '',
                                $preview
                            );

                            if ($preview === "") {
                                $preview = "Todavía no hay mensajes";
                            }

                            if (mb_strlen($preview) > 40) {
                                $preview = mb_substr($preview, 0, 40) . "…";
                            }

                            ?>

                            <li>

                                <a
                                    class="wa-item"
                                    href="chat/chat.php?id_reparacion=<?php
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

                                            <span
                                                class="wa-badge"
                                                style="background: <?php echo colorEstado($fila['estado']); ?>;"
                                            >
                                                <?php
                                                echo textoEstado($fila["estado"]);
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
                        Todavía no tenés chats. Cuando un técnico<br>
                        tome tu reparación, va a aparecer acá.
                    </p>

                <?php endif; ?>

            </div>

            <div class="wa-panel">

                <?php if (isset($_GET["negociacion"])): ?>

                    <div class="presu-note">
                        Tu propuesta fue enviada al técnico por el chat.
                    </div>

                <?php endif; ?>

                <?php if ($total_pendientes > 0): ?>

                    <p class="wa-section-title">
                        Mis dispositivos (<?php echo $total_pendientes; ?>)
                    </p>

                    <ul class="wa-list">

                        <?php $nd = 0; while ($fila = $pendientes->fetch_assoc()): $nd++; ?>

                            <?php
                            $tiene_tecnico = !empty($fila["id_tecnico"]);
                            $target_id = "detalle-disp-" . $nd;

                            $sql_ultimo = "SELECT id_presupuesto, monto, detalle, estado, fecha_creacion
                                           FROM Presupuesto
                                           WHERE id_reparacion = ?
                                           ORDER BY id_presupuesto DESC
                                           LIMIT 1";

                            $stmt_ultimo = $conexion->prepare($sql_ultimo);
                            $stmt_ultimo->bind_param("i", $fila["id_reparacion"]);
                            $stmt_ultimo->execute();

                            $ultimo_presupuesto = $stmt_ultimo->get_result()->fetch_assoc();
                            ?>

                            <li>

                                <button
                                    type="button"
                                    class="wa-item wa-item-toggle"
                                    data-target="<?php echo $target_id; ?>"
                                >

                                    <div class="wa-avatar">
                                        <?php echo iconoDispositivo($fila["tipo_dispositivo"]); ?>
                                    </div>

                                    <div class="wa-info">

                                        <div class="wa-top-row">

                                            <span class="wa-name">
                                                <?php
                                                echo htmlspecialchars(
                                                    $fila["marca"] . " " . $fila["modelo"]
                                                );
                                                ?>
                                            </span>

                                            <span
                                                class="wa-badge"
                                                style="background: <?php echo colorEstado($fila['estado']); ?>;"
                                            >
                                                <?php
                                                echo textoEstado($fila["estado"]);
                                                ?>
                                            </span>

                                        </div>

                                        <div class="wa-bottom-row">

                                            <span class="wa-sub">
                                                <?php if ($tiene_tecnico): ?>

                                                    Técnico:
                                                    <?php
                                                    echo htmlspecialchars(
                                                        $fila["nombre_tecnico"] . " " . $fila["apellido_tecnico"]
                                                    );
                                                    ?>

                                                <?php else: ?>

                                                    Todavía sin técnico asignado

                                                <?php endif; ?>
                                            </span>

                                        </div>

                                    </div>

                                    <span class="wa-chevron-toggle">▼</span>

                                </button>

                                <div class="wa-detail" id="<?php echo $target_id; ?>">

                                    <div class="wa-detail-row">
                                        <span class="wa-detail-label">Ingresó el</span>
                                        <span class="wa-detail-value">
                                            <?php
                                            echo htmlspecialchars(
                                                date("d/m/Y", strtotime($fila["fecha_ingreso"]))
                                            );
                                            ?>
                                        </span>
                                    </div>

                                    <?php if (!empty($fila["fecha_estimada_entrega"])): ?>
                                        <div class="wa-detail-row">
                                            <span class="wa-detail-label">Entrega estimada</span>
                                            <span class="wa-detail-value">
                                                <?php
                                                echo htmlspecialchars(
                                                    date("d/m/Y", strtotime($fila["fecha_estimada_entrega"]))
                                                );
                                                ?>
                                            </span>
                                        </div>
                                    <?php endif; ?>

                                    <div class="wa-detail-actions">

                                        <?php if ($tiene_tecnico): ?>
                                            <a
                                                class="wa-detail-btn"
                                                href="chat/chat.php?id_reparacion=<?php echo intval($fila['id_reparacion']); ?>"
                                            >
                                                💬 Ir al chat
                                            </a>
                                        <?php endif; ?>

                                        <a
                                            class="wa-detail-btn wa-detail-btn-secundario"
                                            href="historial.php?id=<?php echo intval($fila['id_reparacion']); ?>"
                                        >
                                            📜 Historial
                                        </a>

                                    </div>

                                    <?php if ($ultimo_presupuesto): ?>

                                        <p class="wa-section-title">
                                            Presupuesto
                                        </p>

                                        <div class="wa-detail-presu">

                                            <div class="presu-top">

                                                <span class="presu-device">
                                                    <?php echo htmlspecialchars(date("d/m/Y", strtotime($ultimo_presupuesto["fecha_creacion"]))); ?>
                                                </span>

                                                <span
                                                    class="presu-badge"
                                                    style="background: <?php echo colorPresupuesto($ultimo_presupuesto['estado']); ?>;"
                                                >
                                                    <?php echo textoPresupuesto($ultimo_presupuesto["estado"]); ?>
                                                </span>

                                            </div>

                                            <div class="presu-monto">
                                                $<?php echo number_format((float) $ultimo_presupuesto["monto"], 2, ',', '.'); ?>
                                            </div>

                                            <div class="presu-detalle">
                                                <?php echo htmlspecialchars($ultimo_presupuesto["detalle"]); ?>
                                            </div>

                                            <?php if ($ultimo_presupuesto["estado"] === "pendiente"): ?>

                                                <div class="presu-actions">

                                                    <form method="POST">
                                                        <input type="hidden" name="id_presupuesto" value="<?php echo intval($ultimo_presupuesto['id_presupuesto']); ?>">
                                                        <input type="hidden" name="accion" value="aprobar">
                                                        <button type="submit" class="presu-btn presu-btn-aprobar">
                                                            🟢 Aprobar
                                                        </button>
                                                    </form>

                                                    <button
                                                        type="button"
                                                        class="presu-btn presu-btn-negociar"
                                                        data-negociar-target="negociar-disp-<?php echo $nd; ?>"
                                                    >
                                                        🟡 Negociar
                                                    </button>

                                                    <form method="POST">
                                                        <input type="hidden" name="id_presupuesto" value="<?php echo intval($ultimo_presupuesto['id_presupuesto']); ?>">
                                                        <input type="hidden" name="accion" value="rechazar">
                                                        <button
                                                            type="submit"
                                                            class="presu-btn presu-btn-rechazar"
                                                            onclick="return confirm('¿Rechazar este presupuesto?');"
                                                        >
                                                            🔴 Rechazar
                                                        </button>
                                                    </form>

                                                </div>

                                                <form method="POST" class="presu-negociar-form" id="negociar-disp-<?php echo $nd; ?>">
                                                    <input type="hidden" name="id_presupuesto" value="<?php echo intval($ultimo_presupuesto['id_presupuesto']); ?>">
                                                    <input type="hidden" name="accion" value="negociar">
                                                    <input type="text" name="propuesta" placeholder="Ej: ¿$40000?" required>
                                                    <button type="submit">Enviar</button>
                                                </form>

                                            <?php endif; ?>

                                        </div>

                                    <?php else: ?>

                                        <p class="wa-detail-presu-vacio">
                                            Todavía no hay presupuesto para este dispositivo.
                                        </p>

                                    <?php endif; ?>

                                </div>

                            </li>

                        <?php endwhile; ?>

                    </ul>

                <?php else: ?>

                    <p class="wa-empty">
                        Todavía no registraste ningún dispositivo<br>
                        para reparación.
                    </p>

                <?php endif; ?>

            </div>

        </div>

    </div>

</div>

<script>

    (function () {

        var tabs = document.querySelectorAll(".wa-tab");
        var track = document.querySelector(".wa-track");
        var viewport = document.querySelector(".wa-viewport");
        var current = 0;

        function setTab(index) {

            current = index;

            track.style.transform = "translateX(-" + (index * (100 / tabs.length)) + "%)";

            tabs.forEach(function (tab, i) {
                tab.classList.toggle("active", i === index);
            });
        }

        tabs.forEach(function (tab, i) {
            tab.addEventListener("click", function () {
                setTab(i);
            });
        });

        var params = new URLSearchParams(window.location.search);
        var tabParam = params.get("tab");

        var indiceInicial = 0;

        if (tabParam === "en_reparacion") {
            indiceInicial = 1;
        }

        setTab(indiceInicial);

        document.querySelectorAll("[data-negociar-target]").forEach(function (btn) {

            btn.addEventListener("click", function () {

                var targetId = btn.getAttribute("data-negociar-target");
                var form = document.getElementById(targetId);

                if (form) {
                    form.classList.toggle("open");
                }
            });
        });

        var toggles = document.querySelectorAll(".wa-item-toggle");

        toggles.forEach(function (btn) {

            btn.addEventListener("click", function () {

                var targetId = btn.getAttribute("data-target");
                var detail = document.getElementById(targetId);

                if (!detail) {
                    return;
                }

                var yaAbierto = detail.classList.contains("open");

                // Cerrar todos los demás antes de abrir este

                document.querySelectorAll(".wa-detail.open").forEach(function (d) {
                    d.classList.remove("open");
                });

                document.querySelectorAll(".wa-item-toggle.open").forEach(function (b) {
                    b.classList.remove("open");
                });

                if (!yaAbierto) {
                    detail.classList.add("open");
                    btn.classList.add("open");
                }
            });
        });

        var startX = 0;
        var isTouching = false;

        viewport.addEventListener("touchstart", function (e) {
            startX = e.touches[0].clientX;
            isTouching = true;
        }, { passive: true });

        viewport.addEventListener("touchend", function (e) {

            if (!isTouching) {
                return;
            }

            isTouching = false;

            var endX = e.changedTouches[0].clientX;
            var diff = endX - startX;

            if (Math.abs(diff) < 50) {
                return;
            }

            if (diff < 0 && current < tabs.length - 1) {
                setTab(current + 1);
            } else if (diff > 0 && current > 0) {
                setTab(current - 1);
            }
        }, { passive: true });

    })();

</script>

</body>

</html>