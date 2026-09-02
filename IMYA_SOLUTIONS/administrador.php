<?php

session_start();

require_once "conexion.php";

if (!isset($_SESSION["tipo"]) || $_SESSION["tipo"] !== "administrador") {
    header("Location: login.php");
    exit;
}

$sql = "SELECT
            t.id_tecnico,
            t.nombre,
            t.apellido,
            COUNT(r.id_reparacion) AS total_reparaciones,
            SUM(
                CASE
                    WHEN r.estado IN ('finalizado', 'entregado')
                    THEN 1 ELSE 0
                END
            ) AS reparaciones_completadas
        FROM Tecnico t
        LEFT JOIN Reparacion r
            ON r.id_tecnico = t.id_tecnico
        GROUP BY t.id_tecnico, t.nombre, t.apellido
        ORDER BY total_reparaciones DESC";

$stmt = $conexion->prepare($sql);
$stmt->execute();
$tecnicos = $stmt->get_result();

$sql = "SELECT
            r.id_reparacion,
            r.estado,
            c.nombre AS nombre_cliente,
            c.apellido AS apellido_cliente,
            t.nombre AS nombre_tecnico,
            t.apellido AS apellido_tecnico,
            d.marca,
            d.modelo,
            (
                SELECT m.contenido
                FROM Mensaje m
                WHERE m.id_reparacion = r.id_reparacion
                ORDER BY m.fecha_hora DESC, m.id_mensaje DESC
                LIMIT 1
            ) AS ultimo_mensaje
        FROM Reparacion r
        INNER JOIN Dispositivo d
            ON r.id_dispositivo = d.id_dispositivo
        INNER JOIN Cliente c
            ON d.id_cliente = c.id_cliente
        INNER JOIN Tecnico t
            ON r.id_tecnico = t.id_tecnico
        WHERE r.id_tecnico IS NOT NULL
        ORDER BY r.id_reparacion DESC";

$stmt = $conexion->prepare($sql);
$stmt->execute();
$chats = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Panel administrador - IMYA SOLUTIONS</title>

    <style>

        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: "Segoe UI", Helvetica, Arial, sans-serif;
            background: #0A0A0C;
            color: #F2F2F5;
            padding: 24px 16px 60px;
        }

        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 900px;
            margin: 0 auto 24px;
        }

        h1 {
            margin: 0;
            font-size: 22px;
            background: linear-gradient(90deg, #29B6F6, #B24BF3);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .logout {
            color: #6FE0FF;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
        }

        .contenedor {
            max-width: 900px;
            margin: 0 auto;
        }

        .panel {
            background: rgba(20, 20, 24, 0.72);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 22px;
            margin-bottom: 26px;
        }

        .panel h2 {
            margin: 0 0 16px;
            font-size: 16px;
            color: #D9A8FF;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13.5px;
        }

        th, td {
            text-align: left;
            padding: 10px 8px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        th {
            color: #8A8A93;
            font-weight: 600;
            font-size: 12px;
            text-transform: uppercase;
        }

        .btn-nuevo {
            display: inline-block;
            padding: 8px 14px;
            border-radius: 8px;
            background: linear-gradient(90deg, #29B6F6, #B24BF3);
            color: #FFFFFF;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 16px;
        }

        .chat-item {
            display: block;
            padding: 12px 10px;
            border-radius: 10px;
            text-decoration: none;
            color: inherit;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        }

        .chat-item:hover {
            background: rgba(255, 255, 255, 0.04);
        }

        .chat-top {
            display: flex;
            justify-content: space-between;
            font-size: 14px;
            font-weight: 600;
        }

        .chat-preview {
            font-size: 13px;
            color: #A6A6AF;
            margin-top: 4px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .badge {
            font-size: 11px;
            padding: 2px 8px;
            border-radius: 10px;
            background: #2FB6FF;
            color: #051018;
            font-weight: 700;
        }

        .vacio {
            color: #8A8A93;
            font-size: 13.5px;
        }

    </style>

</head>

<body>

    <div class="top-bar">
        <h1>Panel administrador</h1>
        <a class="logout" href="logout.php">Cerrar sesión</a>
    </div>

    <div class="contenedor">

        <div class="panel">

            <h2>Técnicos</h2>

            <a class="btn-nuevo" href="crear_tecnico.php">
                + Crear técnico
            </a>

            <table>
                <thead>
                    <tr>
                        <th>Técnico</th>
                        <th>Reparaciones asignadas</th>
                        <th>Reparaciones completadas</th>
                    </tr>
                </thead>
                <tbody>

                    <?php if ($tecnicos->num_rows > 0): ?>

                        <?php while ($t = $tecnicos->fetch_assoc()): ?>

                            <tr>
                                <td>
                                    <?php
                                    echo htmlspecialchars(
                                        $t["nombre"] . " " . $t["apellido"]
                                    );
                                    ?>
                                </td>
                                <td><?php echo intval($t["total_reparaciones"]); ?></td>
                                <td><?php echo intval($t["reparaciones_completadas"]); ?></td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="3" class="vacio">
                                Todavía no hay técnicos registrados.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>
            </table>

        </div>

        <div class="panel">

            <h2>Chats cliente ↔ tecnico</h2>

            <?php if ($chats->num_rows > 0): ?>

                <?php while ($c = $chats->fetch_assoc()): ?>

                    <a class="chat-item" href="ver_chat_admin.php?id_reparacion=<?php echo $c['id_reparacion']; ?>">

                        <div class="chat-top">
                            <span>
                                <?php
                                echo htmlspecialchars(
                                    $c["nombre_cliente"] . " " . $c["apellido_cliente"]
                                );
                                ?>
                                ↔
                                <?php
                                echo htmlspecialchars(
                                    $c["nombre_tecnico"] . " " . $c["apellido_tecnico"]
                                );
                                ?>
                            </span>
                            <span class="badge"><?php echo htmlspecialchars($c["estado"]); ?></span>
                        </div>

                        <div class="chat-preview">
                            <?php
                            echo htmlspecialchars(
                                ($c["marca"] ?? "") . " " . ($c["modelo"] ?? "")
                                . " — "
                                . ($c["ultimo_mensaje"] ?? "Sin mensajes todavía")
                            );
                            ?>
                        </div>

                    </a>

                <?php endwhile; ?>

            <?php else: ?>

                <p class="vacio">
                    Todavía no hay reparaciones con técnico asignado.
                </p>

            <?php endif; ?>

        </div>

    </div>

</body>

</html>
