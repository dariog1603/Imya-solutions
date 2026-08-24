<?php

session_start();

require_once "conexion.php";

if (!isset($_SESSION["tipo"]) || $_SESSION["tipo"] !== "tecnico") {
    header("Location: login.php");
    exit;
}

$id_tecnico = intval($_SESSION["id"]);


/*
==========================================================
CHATS (igual criterio que chat.php del técnico)
==========================================================
*/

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
$stmt->bind_param("i", $id_tecnico);
$stmt->execute();

$chats = $stmt->get_result();


/*
==========================================================
DISPOSITIVOS
==========================================================
Todos los dispositivos asignados al técnico, sin importar
el estado (pendiente, en reparación, ya reparado, etc.).
*/

$sql = "SELECT
            r.id_reparacion,
            r.estado,
            r.fecha_ingreso,
            r.fecha_estimada_entrega,
            r.fecha_entrega_real,
            d.marca,
            d.modelo,
            d.tipo_dispositivo,
            d.nro_serie,
            c.nombre,
            c.apellido,
            c.telefono,
            (
                SELECT p.monto
                FROM Presupuesto p
                WHERE p.id_reparacion = r.id_reparacion
                ORDER BY p.id_presupuesto DESC
                LIMIT 1
            ) AS monto_presupuesto
        FROM Reparacion r
        INNER JOIN Dispositivo d
            ON r.id_dispositivo = d.id_dispositivo
        INNER JOIN Cliente c
            ON d.id_cliente = c.id_cliente
        WHERE r.id_tecnico = ?
        ORDER BY r.fecha_ingreso DESC";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id_tecnico);
$stmt->execute();

$dispositivos = $stmt->get_result();


/*
==========================================================
HELPERS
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
            return "#8696A0";

        case "en_diagnostico":
            return "#1FA2E0";

        case "presupuestado":
            return "#A98CE0";

        case "aprobado":
            return "#25D366";

        case "en_reparacion":
            return "#F2A93B";

        case "finalizado":
            return "#128C7E";

        case "entregado":
            return "#4A4A4A";

        default:
            return "#8696A0";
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

$total_dispositivos = $dispositivos->num_rows;

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Panel Técnico - IMYA SOLUTIONS</title>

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
            background: #0B0B0F;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        /* ============================================
           FONDO HEXAGONAL OSCURO + CHEVRONES NEÓN
           ============================================ */

        .neon-bg {
            position: fixed;
            inset: 0;
            z-index: 0;
            overflow: hidden;
            background-color: #0B0B0F;
            background-image:
                linear-gradient(30deg, #16161c 12%, transparent 12.5%, transparent 87%, #16161c 87.5%, #16161c),
                linear-gradient(150deg, #16161c 12%, transparent 12.5%, transparent 87%, #16161c 87.5%, #16161c),
                linear-gradient(30deg, #16161c 12%, transparent 12.5%, transparent 87%, #16161c 87.5%, #16161c),
                linear-gradient(150deg, #16161c 12%, transparent 12.5%, transparent 87%, #16161c 87.5%, #16161c),
                linear-gradient(60deg, #1c1c24 25%, transparent 25.5%, transparent 75%, #1c1c24 75%, #1c1c24),
                linear-gradient(60deg, #1c1c24 25%, transparent 25.5%, transparent 75%, #1c1c24 75%, #1c1c24);
            background-size: 40px 70px;
            background-position: 0 0, 0 0, 20px 35px, 20px 35px, 0 0, 20px 35px;
        }

        .chevron-pair {
            position: absolute;
            top: 50%;
        }

        .chevron-pair.left {
            left: -20vw;
        }

        .chevron-pair.right {
            right: -20vw;
        }

        .chevron {
            position: absolute;
            top: 50%;
            width: 40vw;
            max-width: 300px;
            height: 120vh;
            border: 3px solid transparent;
            border-left: none;
            border-bottom: none;
        }

        .chevron.outer {
            border-color: rgba(178, 75, 243, 0.55);
            box-shadow:
                0 0 12px rgba(178, 75, 243, 0.5),
                0 0 34px rgba(178, 75, 243, 0.22);
            opacity: 0.55;
        }

        .chevron.inner {
            width: 33vw;
            max-width: 250px;
            border-color: rgba(38, 217, 201, 0.6);
            box-shadow:
                0 0 12px rgba(38, 217, 201, 0.55),
                0 0 30px rgba(38, 217, 201, 0.25);
            opacity: 0.6;
        }

        .chevron-pair.left .chevron {
            left: 0;
            transform: translateY(-50%) rotate(45deg);
        }

        .chevron-pair.right .chevron {
            right: 0;
            transform: translateY(-50%) rotate(-135deg);
        }

        /* ============================================
           APP SHELL
           ============================================ */

        .wa-app {
            position: relative;
            z-index: 1;
            max-width: 500px;
            width: 100%;
            margin: 0 auto;
            height: 100vh;
            background: rgba(16, 16, 20, 0.82);
            border: 1px solid rgba(178, 75, 243, 0.18);
            box-shadow:
                0 0 0 1px rgba(255,255,255,0.02),
                0 24px 70px rgba(0,0,0,0.6),
                0 0 50px rgba(38, 217, 201, 0.08);
            backdrop-filter: blur(10px);
            display: flex;
            flex-direction: column;
        }

        .wa-header {
            background: linear-gradient(120deg, #1C1024, #24101F);
            color: #F2F0F8;
            padding: 16px 16px 0;
            border-bottom: 1px solid rgba(38, 217, 201, 0.2);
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
            background: linear-gradient(135deg, #26D9C9, #B24BF3);
            color: #0B0B0F;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 15px;
            flex: 0 0 auto;
            box-shadow: 0 0 14px rgba(38, 217, 201, 0.5);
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
            color: #B7ADC6;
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
            color: #8F87A0;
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
            border-bottom: 3px solid #26D9C9;
            text-shadow: 0 0 10px rgba(38, 217, 201, 0.8);
        }

        .wa-tab-count {
            background: linear-gradient(135deg, #26D9C9, #B24BF3);
            color: #0B0B0F;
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

        .wa-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            text-decoration: none;
            color: inherit;
            border-bottom: 1px solid rgba(178, 75, 243, 0.1);
            width: 100%;
            background: none;
            border-left: none;
            border-right: none;
            border-top: none;
            font-family: inherit;
            text-align: left;
            cursor: pointer;
        }

        .wa-chevron-toggle {
            flex: 0 0 auto;
            color: #6FE5D8;
            font-size: 13px;
            transition: transform 0.2s ease;
        }

        .wa-item-toggle.open .wa-chevron-toggle {
            transform: rotate(180deg);
        }

        .wa-detail {
            max-height: 0;
            overflow: hidden;
            background: rgba(38, 217, 201, 0.05);
            border-bottom: 1px solid rgba(178, 75, 243, 0.1);
            transition: max-height 0.3s ease;
        }

        .wa-detail.open {
            max-height: 480px;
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
            color: #8F87A0;
            flex: 0 0 auto;
        }

        .wa-detail-value {
            color: #F2F0F8;
            text-align: right;
            font-weight: 600;
        }

        .wa-detail-actions {
            display: flex;
            gap: 8px;
            padding: 12px 16px;
            flex-wrap: wrap;
        }

        .wa-detail-btn {
            flex: 1 1 auto;
            text-align: center;
            text-decoration: none;
            font-size: 12.5px;
            font-weight: 700;
            padding: 8px 10px;
            border-radius: 16px;
            background: linear-gradient(135deg, #26D9C9, #B24BF3);
            color: #0B0B0F;
            min-width: 90px;
        }

        .wa-item:active,
        .wa-item:hover {
            background: rgba(38, 217, 201, 0.06);
        }

        .wa-avatar {
            flex: 0 0 auto;
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: rgba(178, 75, 243, 0.15);
            border: 1px solid rgba(38, 217, 201, 0.3);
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
            color: #8F87A0;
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
            font-weight: 700;
            white-space: nowrap;
        }

        .wa-sub {
            font-size: 13px;
            color: #A99BC4;
        }

        .wa-empty {
            padding: 40px 20px;
            text-align: center;
            color: #8F87A0;
            font-size: 14px;
        }

        .wa-section-title {
            padding: 10px 16px 4px;
            font-size: 12px;
            font-weight: 700;
            color: #6FE5D8;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .wa-footer {
            padding: 14px 16px;
            text-align: center;
            border-top: 1px solid rgba(38, 217, 201, 0.15);
        }

        .wa-footer a {
            color: #6FE5D8;
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
        }

    </style>

</head>

<body>

    <div class="neon-bg">

        <div class="chevron-pair left">
            <div class="chevron outer"></div>
            <div class="chevron inner"></div>
        </div>

        <div class="chevron-pair right">
            <div class="chevron outer"></div>
            <div class="chevron inner"></div>
        </div>

    </div>

<div class="wa-app">

    <div class="wa-header">

        <div class="wa-header-top">

            <div class="wa-header-title">

                <div class="wa-avatar-user">
                    <?php
                    echo htmlspecialchars(
                        mb_substr($_SESSION["nombre"] ?? "T", 0, 1)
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
                🔧 DISPOSITIVOS
                <?php if ($total_dispositivos > 0): ?>
                    <span class="wa-tab-count">
                        <?php echo $total_dispositivos; ?>
                    </span>
                <?php endif; ?>
            </button>

        </div>

    </div>

    <div class="wa-viewport">

        <div class="wa-track">

            <!-- ==================================================
                 PANEL: CHATS
                 ================================================== -->

            <div class="wa-panel">

                <?php if ($chats->num_rows > 0): ?>

                    <ul class="wa-list">

                        <?php while ($fila = $chats->fetch_assoc()): ?>

                            <?php

                            $nombre_contacto =
                                $fila["nombre"] . " " .
                                $fila["apellido"] .
                                " · " .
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
                        Todavía no tenés chats con clientes.
                    </p>

                <?php endif; ?>

            </div>

            <!-- ==================================================
                 PANEL: DISPOSITIVOS
                 ================================================== -->

            <div class="wa-panel">

                <?php if ($total_dispositivos > 0): ?>

                    <p class="wa-section-title">
                        Dispositivos (<?php echo $total_dispositivos; ?>)
                    </p>

                    <ul class="wa-list">

                        <?php $n = 0; while ($fila = $dispositivos->fetch_assoc()): $n++; ?>

                            <li>

                                <button
                                    type="button"
                                    class="wa-item wa-item-toggle"
                                    data-target="detalle-<?php echo $n; ?>"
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
                                                <?php
                                                echo htmlspecialchars(
                                                    $fila["nombre"] . " " . $fila["apellido"]
                                                );
                                                ?>
                                                · Ingresó el
                                                <?php
                                                echo htmlspecialchars(
                                                    date("d/m/Y", strtotime($fila["fecha_ingreso"]))
                                                );
                                                ?>
                                            </span>

                                        </div>

                                    </div>

                                    <span class="wa-chevron-toggle">▾</span>

                                </button>

                                <div class="wa-detail" id="detalle-<?php echo $n; ?>">

                                    <div class="wa-detail-row">
                                        <span class="wa-detail-label">Cliente</span>
                                        <span class="wa-detail-value">
                                            <?php
                                            echo htmlspecialchars(
                                                $fila["nombre"] . " " . $fila["apellido"]
                                            );
                                            ?>
                                        </span>
                                    </div>

                                    <div class="wa-detail-row">
                                        <span class="wa-detail-label">Número del cliente</span>
                                        <span class="wa-detail-value">
                                            <?php
                                            echo htmlspecialchars($fila["telefono"] ?: "No informado");
                                            ?>
                                        </span>
                                    </div>

                                    <div class="wa-detail-row">
                                        <span class="wa-detail-label">Modelo</span>
                                        <span class="wa-detail-value">
                                            <?php
                                            echo htmlspecialchars(
                                                $fila["marca"] . " " . $fila["modelo"]
                                            );
                                            ?>
                                        </span>
                                    </div>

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

                                    <div class="wa-detail-row">
                                        <span class="wa-detail-label">Costo de la reparación</span>
                                        <span class="wa-detail-value">
                                            <?php

                                            if (isset($fila["monto_presupuesto"]) && $fila["monto_presupuesto"] !== null) {

                                                echo "$" . htmlspecialchars(
                                                    number_format(
                                                        (float) $fila["monto_presupuesto"],
                                                        2,
                                                        ',',
                                                        '.'
                                                    )
                                                );

                                            } else {

                                                echo "Todavía sin presupuesto";

                                            }

                                            ?>
                                        </span>
                                    </div>

                                    <div class="wa-detail-row">
                                        <span class="wa-detail-label">Se retiró el</span>
                                        <span class="wa-detail-value">
                                            <?php

                                            if (!empty($fila["fecha_entrega_real"])) {

                                                echo htmlspecialchars(
                                                    date("d/m/Y", strtotime($fila["fecha_entrega_real"]))
                                                );

                                            } else {

                                                echo "Todavía no fue retirado";

                                            }

                                            ?>
                                        </span>
                                    </div>

                                    <div class="wa-detail-actions">

                                        <a
                                            class="wa-detail-btn"
                                            href="chat/chat.php?id_reparacion=<?php echo intval($fila['id_reparacion']); ?>"
                                        >
                                            💬 Chat
                                        </a>

                                        <a
                                            class="wa-detail-btn"
                                            href="tecnico/editar_reparacion.php?id=<?php echo intval($fila['id_reparacion']); ?>"
                                        >
                                            ✏️ Editar
                                        </a>

                                        <a
                                            class="wa-detail-btn"
                                            href="tecnico/presupuesto.php?id=<?php echo intval($fila['id_reparacion']); ?>"
                                        >
                                            💰 Presupuesto
                                        </a>

                                    </div>

                                </div>

                            </li>

                        <?php endwhile; ?>

                    </ul>

                <?php else: ?>

                    <p class="wa-empty">
                        Todavía no tenés dispositivos asignados.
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

            track.style.transform = "translateX(-" + (index * 50) + "%)";

            tabs.forEach(function (tab, i) {
                tab.classList.toggle("active", i === index);
            });
        }

        tabs.forEach(function (tab, i) {
            tab.addEventListener("click", function () {
                setTab(i);
            });
        });

        // Desplegar / colapsar la ficha de cada dispositivo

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

        // Deslizar con el dedo (swipe) en mobile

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
