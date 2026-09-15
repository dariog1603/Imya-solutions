<?php

session_start();

require_once "conexion.php";

if (!isset($_SESSION["tipo"]) || !isset($_SESSION["id"])) {
    header("Location: login.php");
    exit;
}

$tipo = $_SESSION["tipo"];
$id_usuario = intval($_SESSION["id"]);

$id_reparacion = intval($_GET["id"] ?? 0);

if ($id_reparacion <= 0) {
    die("Reparación no válida.");
}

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

    if (!$stmt->get_result()->fetch_assoc()) {
        die("No tenés permiso para ver esta reparación.");
    }

    $volver_href = "cliente.php?tab=en_reparacion";

} elseif ($tipo === "tecnico") {

    $sql = "SELECT id_reparacion
            FROM Reparacion
            WHERE id_reparacion = ?
            AND id_tecnico = ?
            LIMIT 1";

    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("ii", $id_reparacion, $id_usuario);
    $stmt->execute();

    if (!$stmt->get_result()->fetch_assoc()) {
        die("No tenés permiso para ver esta reparación.");
    }

    $volver_href = "tecnico.php?tab=dispositivos";

} elseif ($tipo === "administrador") {

    $volver_href = "ver_chat_admin.php?id_reparacion=" . $id_reparacion;

} else {

    die("Usuario no autorizado.");

}

$sql = "SELECT
            r.id_reparacion,
            r.estado,
            r.fecha_ingreso,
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
        LEFT JOIN Tecnico t
            ON r.id_tecnico = t.id_tecnico
        WHERE r.id_reparacion = ?";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id_reparacion);
$stmt->execute();

$reparacion = $stmt->get_result()->fetch_assoc();

if (!$reparacion) {
    die("No se encontró esa reparación.");
}

$sql = "SELECT estado_anterior, estado_nuevo, fecha_cambio
        FROM HistorialReparacion
        WHERE id_reparacion = ?
        ORDER BY id_historial ASC";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id_reparacion);
$stmt->execute();

$historial = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$sql = "SELECT monto, detalle, estado, fecha_creacion
        FROM Presupuesto
        WHERE id_reparacion = ?
        ORDER BY id_presupuesto DESC";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id_reparacion);
$stmt->execute();

$presupuestos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);


function colorPresupuesto($estado) {
    switch ($estado) {
        case "pendiente":  return "#FFC24B";
        case "aprobado":   return "#6EE7A8";
        case "rechazado":  return "#FF8A80";
        default:           return "#8A8A93";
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

function colorEstado($estado) {
    switch ($estado) {
        case "ingresado":       return "#8A8A93";
        case "en_diagnostico":  return "#2FB6FF";
        case "presupuestado":   return "#FFC24B";
        case "aprobado":        return "#6EE7A8";
        case "en_reparacion":   return "#B24BF3";
        case "finalizado":      return "#29B6F6";
        case "entregado":       return "#25D366";
        default:                return "#8A8A93";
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

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Historial · Reparación #<?php echo $id_reparacion; ?> - IMYA SOLUTIONS</title>

    <style>

        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: "Segoe UI", Helvetica, Arial, sans-serif;
            background: #050507;
            color: #F2F2F5;
            padding: 24px 16px 60px;
            position: relative;
            overflow-x: hidden;
        }

        <?php $color_beam1 = $tipo === "cliente" ? "#7C4DFF" : "#2FB6FF"; ?>
        <?php $color_beam1_rgb = $tipo === "cliente" ? "124, 77, 255" : "47, 182, 255"; ?>

        .neon-bg {
            position: fixed;
            inset: 0;
            z-index: 0;
            overflow: hidden;
            background:
                radial-gradient(ellipse at 50% 0%, rgba(<?php echo $color_beam1_rgb; ?>, 0.15), transparent 40%),
                #050507;
        }

        .corridor-beam {
            position: absolute;
            top: 0;
            width: 5px;
            height: 62vh;
            border-radius: 4px;
        }

        .beam-blue {
            background: <?php echo $color_beam1; ?>;
            box-shadow:
                0 0 10px <?php echo $color_beam1; ?>,
                0 0 30px <?php echo $color_beam1; ?>,
                0 0 60px rgba(<?php echo $color_beam1_rgb; ?>, 0.5);
        }

        .beam-purple {
            background: #B24BF3;
            box-shadow:
                0 0 10px #B24BF3,
                0 0 26px #B24BF3,
                0 0 50px rgba(178, 75, 243, 0.45);
        }

        .beam-left-blue  { left: 14%; }
        .beam-left-purple { left: 20%; height: 50vh; opacity: 0.8; }
        .beam-right-blue { right: 14%; }
        .beam-right-purple { right: 20%; height: 50vh; opacity: 0.8; }

        .corridor-floor {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            height: 38vh;
            background: linear-gradient(180deg, transparent, rgba(20, 10, 40, 0.5));
            overflow: hidden;
        }

        .floor-line {
            position: absolute;
            bottom: 6%;
            height: 3px;
            border-radius: 3px;
        }

        .floor-line.blue {
            background: <?php echo $color_beam1; ?>;
            box-shadow: 0 0 10px <?php echo $color_beam1; ?>, 0 0 22px rgba(<?php echo $color_beam1_rgb; ?>, 0.5);
        }

        .floor-line.purple {
            background: #B24BF3;
            box-shadow: 0 0 10px #B24BF3, 0 0 22px rgba(178, 75, 243, 0.5);
        }

        .fl1 { left: 2%;  width: 40%; transform: rotate(-8deg); }
        .fl2 { right: 2%; width: 40%; transform: rotate(8deg); }
        .fl3 { left: 18%; width: 28%; bottom: 14%; transform: rotate(-14deg); opacity: 0.7; }
        .fl4 { right: 18%; width: 28%; bottom: 14%; transform: rotate(14deg); opacity: 0.7; }

        .contenedor {
            position: relative;
            z-index: 1;
            max-width: 560px;
            margin: 0 auto;
        }

        .top-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 22px;
        }

        .back-link {
            color: <?php echo $tipo === "cliente" ? "#C9A9FF" : "#6FE0FF"; ?>;
            text-decoration: none;
            font-size: 13.5px;
            font-weight: 600;
        }

        h1 {
            margin: 0 0 4px;
            font-size: 19px;
            background: linear-gradient(90deg, <?php echo $color_beam1; ?>, #B24BF3);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .info-line {
            font-size: 13px;
            color: #A6A6AF;
            margin: 2px 0;
        }

        .info-line strong {
            color: #E8E8EC;
        }

        .estado-actual {
            display: inline-block;
            margin-top: 10px;
            padding: 5px 14px;
            border-radius: 20px;
            font-size: 12.5px;
            font-weight: 700;
            color: #051018;
        }

        .panel {
            background: rgba(20, 20, 24, 0.72);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 22px 22px 6px;
            margin-top: 22px;
        }

        .timeline {
            position: relative;
            padding-left: 26px;
        }

        .timeline::before {
            content: "";
            position: absolute;
            left: 7px;
            top: 6px;
            bottom: 6px;
            width: 2px;
            background: rgba(255, 255, 255, 0.12);
        }

        .paso {
            position: relative;
            padding-bottom: 24px;
        }

        .paso:last-child {
            padding-bottom: 4px;
        }

        .paso-punto {
            position: absolute;
            left: -26px;
            top: 2px;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            border: 3px solid #0A0A0C;
        }

        .paso-cambio {
            font-size: 14px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }

        .paso-badge {
            font-size: 11px;
            font-weight: 700;
            padding: 2px 9px;
            border-radius: 10px;
            color: #051018;
        }

        .paso-flecha {
            color: #6A6A73;
            font-size: 12px;
        }

        .paso-fecha {
            margin-top: 4px;
            font-size: 12px;
            color: #8A8A93;
        }

        .vacio {
            padding: 20px 0 26px;
            color: #8A8A93;
            font-size: 13.5px;
            text-align: center;
        }

        .panel-titulo {
            margin: 22px 4px 8px;
            font-size: 13px;
            color: #8A8A93;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .presu-card {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            padding: 12px 14px;
            margin-bottom: 10px;
        }

        .presu-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 6px;
        }

        .presu-fecha {
            font-size: 12px;
            color: #8A8A93;
        }

        .presu-badge {
            font-size: 11px;
            font-weight: 700;
            padding: 2px 9px;
            border-radius: 10px;
            color: #051018;
        }

        .presu-monto {
            font-size: 16px;
            font-weight: 700;
            color: #F2F2F5;
        }

        .presu-detalle {
            font-size: 12.5px;
            color: #A6A6AF;
            margin-top: 2px;
        }

    </style>

</head>

<body>

    <div class="neon-bg">

        <div class="corridor-beam beam-blue beam-left-blue"></div>
        <div class="corridor-beam beam-purple beam-left-purple"></div>
        <div class="corridor-beam beam-blue beam-right-blue"></div>
        <div class="corridor-beam beam-purple beam-right-purple"></div>

        <div class="corridor-floor">
            <div class="floor-line blue fl1"></div>
            <div class="floor-line purple fl2"></div>
            <div class="floor-line purple fl3"></div>
            <div class="floor-line blue fl4"></div>
        </div>

    </div>

    <div class="contenedor">

        <div class="top-bar">
            <h1>Historial de la reparación</h1>
            <a class="back-link" href="<?php echo htmlspecialchars($volver_href); ?>">← Volver</a>
        </div>

        <p class="info-line">
            <strong>Dispositivo:</strong>
            <?php echo htmlspecialchars($reparacion["marca"] . " " . $reparacion["modelo"]); ?>
            · Reparación #<?php echo $id_reparacion; ?>
        </p>

        <p class="info-line">
            <strong>Cliente:</strong>
            <?php echo htmlspecialchars($reparacion["nombre_cliente"] . " " . $reparacion["apellido_cliente"]); ?>
        </p>

        <?php if (!empty($reparacion["nombre_tecnico"])): ?>
            <p class="info-line">
                <strong>Técnico:</strong>
                <?php echo htmlspecialchars($reparacion["nombre_tecnico"] . " " . $reparacion["apellido_tecnico"]); ?>
            </p>
        <?php endif; ?>

        <span class="estado-actual" style="background: <?php echo colorEstado($reparacion['estado']); ?>;">
            Estado actual: <?php echo textoEstado($reparacion["estado"]); ?>
        </span>

        <div class="panel">

            <?php if (count($historial) > 0): ?>

                <div class="timeline">

                    <?php foreach ($historial as $paso): ?>

                        <div class="paso">

                            <div class="paso-punto" style="background: <?php echo colorEstado($paso['estado_nuevo']); ?>;"></div>

                            <div class="paso-cambio">

                                <?php if (!empty($paso["estado_anterior"])): ?>

                                    <span class="paso-badge" style="background: <?php echo colorEstado($paso['estado_anterior']); ?>;">
                                        <?php echo textoEstado($paso["estado_anterior"]); ?>
                                    </span>

                                    <span class="paso-flecha">→</span>

                                <?php endif; ?>

                                <span class="paso-badge" style="background: <?php echo colorEstado($paso['estado_nuevo']); ?>;">
                                    <?php echo textoEstado($paso["estado_nuevo"]); ?>
                                </span>

                            </div>

                            <div class="paso-fecha">
                                <?php echo htmlspecialchars(date("d/m/Y H:i", strtotime($paso["fecha_cambio"]))); ?>
                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <p class="vacio">
                    Todavía no hay cambios de estado registrados para esta reparación.
                </p>

            <?php endif; ?>

        </div>

        <p class="panel-titulo">
            Historial de presupuestos
            <?php if (count($presupuestos) > 0): ?>
                (<?php echo count($presupuestos); ?>)
            <?php endif; ?>
        </p>

        <div class="panel">

            <?php if (count($presupuestos) > 0): ?>

                <?php foreach ($presupuestos as $p): ?>

                    <div class="presu-card">

                        <div class="presu-top">

                            <span class="presu-fecha">
                                <?php echo htmlspecialchars(date("d/m/Y", strtotime($p["fecha_creacion"]))); ?>
                            </span>

                            <span
                                class="presu-badge"
                                style="background: <?php echo colorPresupuesto($p['estado']); ?>;"
                            >
                                <?php echo textoPresupuesto($p["estado"]); ?>
                            </span>

                        </div>

                        <div class="presu-monto">
                            $<?php echo number_format((float) $p["monto"], 2, ',', '.'); ?>
                        </div>

                        <div class="presu-detalle">
                            <?php echo htmlspecialchars($p["detalle"]); ?>
                        </div>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <p class="vacio">
                    Todavía no se cargó ningún presupuesto para esta reparación.
                </p>

            <?php endif; ?>

        </div>

    </div>

</body>

</html>