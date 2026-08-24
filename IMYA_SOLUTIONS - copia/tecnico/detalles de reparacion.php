<?php

session_start();

require_once "../conexion.php";

if (!isset($_SESSION["tipo"]) || $_SESSION["tipo"] !== "tecnico") {
    header("Location: ../login.php");
    exit;
}

$id_tecnico = intval($_SESSION["id"]);

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    die("Reparación no válida.");
}

$id_reparacion = intval($_GET["id"]);


/*
==========================================================
OBTENER REPARACIÓN (solo si pertenece al técnico)
==========================================================
*/

$sql = "SELECT
            r.id_reparacion,
            r.diagnostico,
            r.estado,
            r.fecha_ingreso,
            r.fecha_estimada_entrega,
            r.fecha_entrega_real,

            c.nombre AS nombre_cliente,
            c.apellido AS apellido_cliente,
            c.telefono,

            d.tipo_dispositivo,
            d.marca,
            d.modelo,
            d.nro_serie,
            d.descripcion_falla

        FROM Reparacion r

        INNER JOIN Dispositivo d
            ON r.id_dispositivo = d.id_dispositivo

        INNER JOIN Cliente c
            ON d.id_cliente = c.id_cliente

        WHERE r.id_reparacion = ?
        AND r.id_tecnico = ?";

$stmt = $conexion->prepare($sql);

$stmt->bind_param(
    "ii",
    $id_reparacion,
    $id_tecnico
);

$stmt->execute();

$reparacion = $stmt->get_result()->fetch_assoc();

if (!$reparacion) {
    die("No tenés acceso a esta reparación.");
}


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

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Ficha del dispositivo - IMYA SOLUTIONS</title>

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
            padding: 14px 16px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .wa-back {
            color: #FFFFFF;
            text-decoration: none;
            font-size: 22px;
            flex: 0 0 auto;
        }

        .wa-header h1 {
            margin: 0;
            font-size: 16px;
            font-weight: 600;
        }

        .wa-profile {
            text-align: center;
            padding: 26px 16px 18px;
            border-bottom: 8px solid #ECE5DD;
        }

        .wa-profile-avatar {
            width: 84px;
            height: 84px;
            border-radius: 50%;
            background: #DFE5E7;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 42px;
            margin: 0 auto 12px;
        }

        .wa-profile h2 {
            margin: 0 0 8px;
            font-size: 19px;
            color: #111B21;
        }

        .wa-profile-badge {
            display: inline-block;
            font-size: 12px;
            font-weight: 600;
            color: #FFFFFF;
            padding: 4px 12px;
            border-radius: 12px;
        }

        .wa-info-list {
            padding: 4px 0;
        }

        .wa-info-row {
            display: flex;
            gap: 14px;
            padding: 13px 18px;
            border-bottom: 1px solid #F0F0F0;
        }

        .wa-info-icon {
            flex: 0 0 auto;
            font-size: 18px;
            width: 22px;
            text-align: center;
        }

        .wa-info-text {
            flex: 1 1 auto;
            min-width: 0;
        }

        .wa-info-label {
            font-size: 12px;
            color: #667781;
            margin-bottom: 2px;
        }

        .wa-info-value {
            font-size: 15px;
            color: #111B21;
            white-space: pre-line;
            word-wrap: break-word;
        }

        .wa-actions {
            display: flex;
            gap: 10px;
            padding: 16px 18px;
            flex-wrap: wrap;
        }

        .wa-action-btn {
            flex: 1 1 auto;
            text-align: center;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            padding: 11px 10px;
            border-radius: 20px;
            color: #FFFFFF;
            min-width: 140px;
        }

        .wa-action-chat {
            background: #25D366;
        }

        .wa-action-editar {
            background: #075E54;
        }

        .wa-action-presupuesto {
            background: #A98CE0;
        }

        .wa-footer {
            padding: 14px 16px;
            text-align: center;
        }

        .wa-footer a {
            color: #075E54;
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
        }

    </style>

</head>

<body>

<div class="wa-app">

    <div class="wa-header">

        <a class="wa-back" href="../tecnico.php" title="Volver">
            ←
        </a>

        <h1>Ficha del dispositivo</h1>

    </div>

    <div class="wa-profile">

        <div class="wa-profile-avatar">
            <?php echo iconoDispositivo($reparacion["tipo_dispositivo"]); ?>
        </div>

        <h2>
            <?php
            echo htmlspecialchars(
                $reparacion["marca"] . " " . $reparacion["modelo"]
            );
            ?>
        </h2>

        <span
            class="wa-profile-badge"
            style="background: <?php echo colorEstado($reparacion['estado']); ?>;"
        >
            <?php echo textoEstado($reparacion["estado"]); ?>
        </span>

    </div>

    <div class="wa-info-list">

        <div class="wa-info-row">
            <div class="wa-info-icon">👤</div>
            <div class="wa-info-text">
                <div class="wa-info-label">Cliente</div>
                <div class="wa-info-value">
                    <?php
                    echo htmlspecialchars(
                        $reparacion["nombre_cliente"] . " " . $reparacion["apellido_cliente"]
                    );
                    ?>
                </div>
            </div>
        </div>

        <div class="wa-info-row">
            <div class="wa-info-icon">📞</div>
            <div class="wa-info-text">
                <div class="wa-info-label">Teléfono</div>
                <div class="wa-info-value">
                    <?php
                    echo htmlspecialchars($reparacion["telefono"] ?: "No informado");
                    ?>
                </div>
            </div>
        </div>

        <div class="wa-info-row">
            <div class="wa-info-icon"><?php echo iconoDispositivo($reparacion["tipo_dispositivo"]); ?></div>
            <div class="wa-info-text">
                <div class="wa-info-label">Dispositivo</div>
                <div class="wa-info-value">
                    <?php
                    echo htmlspecialchars(
                        $reparacion["marca"] . " " . $reparacion["modelo"]
                    );
                    ?>
                </div>
            </div>
        </div>

        <div class="wa-info-row">
            <div class="wa-info-icon">🔢</div>
            <div class="wa-info-text">
                <div class="wa-info-label">Número de serie</div>
                <div class="wa-info-value">
                    <?php
                    echo htmlspecialchars($reparacion["nro_serie"] ?: "No informado");
                    ?>
                </div>
            </div>
        </div>

        <div class="wa-info-row">
            <div class="wa-info-icon">⚠️</div>
            <div class="wa-info-text">
                <div class="wa-info-label">Falla informada por el cliente</div>
                <div class="wa-info-value">
                    <?php
                    echo htmlspecialchars($reparacion["descripcion_falla"] ?: "No informada");
                    ?>
                </div>
            </div>
        </div>

        <div class="wa-info-row">
            <div class="wa-info-icon">🩺</div>
            <div class="wa-info-text">
                <div class="wa-info-label">Diagnóstico</div>
                <div class="wa-info-value">
                    <?php
                    echo htmlspecialchars($reparacion["diagnostico"] ?: "Todavía sin diagnóstico");
                    ?>
                </div>
            </div>
        </div>

        <div class="wa-info-row">
            <div class="wa-info-icon">📌</div>
            <div class="wa-info-text">
                <div class="wa-info-label">Estado</div>
                <div class="wa-info-value">
                    <?php echo textoEstado($reparacion["estado"]); ?>
                </div>
            </div>
        </div>

        <div class="wa-info-row">
            <div class="wa-info-icon">📅</div>
            <div class="wa-info-text">
                <div class="wa-info-label">Fecha de ingreso</div>
                <div class="wa-info-value">
                    <?php
                    echo htmlspecialchars(
                        date("d/m/Y", strtotime($reparacion["fecha_ingreso"]))
                    );
                    ?>
                </div>
            </div>
        </div>

        <?php if (!empty($reparacion["fecha_estimada_entrega"])): ?>

            <div class="wa-info-row">
                <div class="wa-info-icon">🚚</div>
                <div class="wa-info-text">
                    <div class="wa-info-label">Entrega estimada</div>
                    <div class="wa-info-value">
                        <?php
                        echo htmlspecialchars(
                            date("d/m/Y", strtotime($reparacion["fecha_estimada_entrega"]))
                        );
                        ?>
                    </div>
                </div>
            </div>

        <?php endif; ?>

        <?php if (!empty($reparacion["fecha_entrega_real"])): ?>

            <div class="wa-info-row">
                <div class="wa-info-icon">✅</div>
                <div class="wa-info-text">
                    <div class="wa-info-label">Entrega realizada</div>
                    <div class="wa-info-value">
                        <?php
                        echo htmlspecialchars(
                            date("d/m/Y", strtotime($reparacion["fecha_entrega_real"]))
                        );
                        ?>
                    </div>
                </div>
            </div>

        <?php endif; ?>

    </div>

    <div class="wa-actions">

        <a
            class="wa-action-btn wa-action-chat"
            href="../chat/chat.php?id_reparacion=<?php echo $id_reparacion; ?>"
        >
            💬 Abrir chat
        </a>

        <a
            class="wa-action-btn wa-action-editar"
            href="editar_reparacion.php?id=<?php echo $id_reparacion; ?>"
        >
            ✏️ Editar reparación
        </a>

        <a
            class="wa-action-btn wa-action-presupuesto"
            href="presupuesto.php?id=<?php echo $id_reparacion; ?>"
        >
            💰 Presupuesto
        </a>

    </div>

    <div class="wa-footer">
        <a href="../tecnico.php">
            ← Volver al panel
        </a>
    </div>

</div>

</body>

</html>
