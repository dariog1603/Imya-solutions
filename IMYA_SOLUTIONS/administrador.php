<?php

session_start();

require_once "conexion.php";

if (!isset($_SESSION["tipo"]) || $_SESSION["tipo"] !== "administrador") {
    header("Location: login.php");
    exit;
}


// ==========================================================
// ASIGNAR TÉCNICO A UNA REPARACIÓN SIN ASIGNAR
// ==========================================================

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["accion"] ?? "") === "asignar_tecnico") {

    $id_reparacion = intval($_POST["id_reparacion"] ?? 0);
    $id_tecnico = intval($_POST["id_tecnico"] ?? 0);

    if ($id_reparacion > 0 && $id_tecnico > 0) {

        $sql = "UPDATE Reparacion
                SET id_tecnico = ?
                WHERE id_reparacion = ?
                AND id_tecnico IS NULL";

        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("ii", $id_tecnico, $id_reparacion);
        $stmt->execute();

    }

    header("Location: administrador.php");
    exit;

}


// ==========================================================
// DESACTIVAR / REACTIVAR CUENTAS
// ==========================================================
// No se borra la fila (eso rompería el chat por el ON DELETE
// CASCADE de Mensaje) — solo se marca activo = 0/1. La cuenta
// desactivada no puede loguearse ni aparece en los selectores,
// pero todo su historial (chats, reparaciones, presupuestos)
// queda intacto.

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["accion"] ?? "") === "desactivar_tecnico") {

    $id_tecnico = intval($_POST["id_tecnico"] ?? 0);

    if ($id_tecnico > 0) {
        $sql = "UPDATE Tecnico SET activo = 0 WHERE id_tecnico = ?";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("i", $id_tecnico);
        $stmt->execute();
    }

    header("Location: administrador.php");
    exit;

}

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["accion"] ?? "") === "reactivar_tecnico") {

    $id_tecnico = intval($_POST["id_tecnico"] ?? 0);

    if ($id_tecnico > 0) {
        $sql = "UPDATE Tecnico SET activo = 1 WHERE id_tecnico = ?";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("i", $id_tecnico);
        $stmt->execute();
    }

    header("Location: administrador.php");
    exit;

}

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["accion"] ?? "") === "desactivar_cliente") {

    $id_cliente = intval($_POST["id_cliente"] ?? 0);

    if ($id_cliente > 0) {
        $sql = "UPDATE Cliente SET activo = 0 WHERE id_cliente = ?";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("i", $id_cliente);
        $stmt->execute();
    }

    header("Location: administrador.php");
    exit;

}

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["accion"] ?? "") === "reactivar_cliente") {

    $id_cliente = intval($_POST["id_cliente"] ?? 0);

    if ($id_cliente > 0) {
        $sql = "UPDATE Cliente SET activo = 1 WHERE id_cliente = ?";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("i", $id_cliente);
        $stmt->execute();
    }

    header("Location: administrador.php");
    exit;

}

$sql = "SELECT
            t.id_tecnico,
            t.nombre,
            t.apellido,
            t.activo,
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
        GROUP BY t.id_tecnico, t.nombre, t.apellido, t.activo
        ORDER BY t.activo DESC, total_reparaciones DESC";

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


// ==========================================================
// REPARACIONES SIN TÉCNICO ASIGNADO
// ==========================================================

$sql = "SELECT
            r.id_reparacion,
            r.fecha_ingreso,
            c.nombre AS nombre_cliente,
            c.apellido AS apellido_cliente,
            d.marca,
            d.modelo,
            d.tipo_dispositivo
        FROM Reparacion r
        INNER JOIN Dispositivo d
            ON r.id_dispositivo = d.id_dispositivo
        INNER JOIN Cliente c
            ON d.id_cliente = c.id_cliente
        WHERE r.id_tecnico IS NULL
        ORDER BY r.id_reparacion ASC";

$stmt = $conexion->prepare($sql);
$stmt->execute();
$sin_tecnico = $stmt->get_result();


// Lista de técnicos para los selectores (se reusa $tecnicos de arriba,
// pero ya se recorrió su resultado más abajo, así que traemos una copia aparte).
// Solo activos: no tiene sentido asignar una reparación a alguien
// que ya no trabaja más ahí.

$sql = "SELECT id_tecnico, nombre, apellido FROM Tecnico WHERE activo = 1 ORDER BY nombre";
$stmt = $conexion->prepare($sql);
$stmt->execute();
$lista_tecnicos = $stmt->get_result();


// ==========================================================
// CLIENTES (para poder desactivar cuentas)
// ==========================================================

$sql = "SELECT
            c.id_cliente,
            c.nombre,
            c.apellido,
            c.dni,
            c.activo,
            COUNT(DISTINCT d.id_dispositivo) AS total_dispositivos
        FROM Cliente c
        LEFT JOIN Dispositivo d
            ON d.id_cliente = c.id_cliente
        GROUP BY c.id_cliente, c.nombre, c.apellido, c.dni, c.activo
        ORDER BY c.activo DESC, c.nombre";

$stmt = $conexion->prepare($sql);
$stmt->execute();
$clientes = $stmt->get_result();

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

        .form-asignar {
            display: flex;
            gap: 6px;
            align-items: center;
        }

        .form-asignar select {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.15);
            color: #F2F2F5;
            border-radius: 8px;
            padding: 6px 8px;
            font-size: 12.5px;
        }

        .badge-activo {
            display: inline-block;
            font-size: 11px;
            font-weight: 700;
            padding: 2px 9px;
            border-radius: 10px;
            background: rgba(37, 211, 102, 0.15);
            color: #6EE7A8;
        }

        .badge-inactivo {
            display: inline-block;
            font-size: 11px;
            font-weight: 700;
            padding: 2px 9px;
            border-radius: 10px;
            background: rgba(255, 138, 128, 0.15);
            color: #FF8A80;
        }

        .btn-eliminar {
            background: rgba(231, 76, 60, 0.15);
            border: 1px solid rgba(231, 76, 60, 0.4);
            color: #FF8A80;
            border-radius: 8px;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }

        .btn-reactivar {
            background: rgba(37, 211, 102, 0.15);
            border: 1px solid rgba(37, 211, 102, 0.4);
            color: #6EE7A8;
            border-radius: 8px;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }

        .form-asignar select option {
            background: #17171B;
            color: #F2F2F5;
        }

        .form-asignar button {
            background: linear-gradient(90deg, #29B6F6, #B24BF3);
            border: none;
            color: #FFFFFF;
            border-radius: 8px;
            padding: 6px 12px;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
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
                        <th>Estado</th>
                        <th></th>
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
                                <td>
                                    <?php if ($t["activo"]): ?>
                                        <span class="badge-activo">Activo</span>
                                    <?php else: ?>
                                        <span class="badge-inactivo">Inactivo</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($t["activo"]): ?>

                                        <form method="POST" onsubmit="return confirm('¿Desactivar a este técnico? No va a poder loguearse más, pero su chat e historial se conservan.');">
                                            <input type="hidden" name="accion" value="desactivar_tecnico">
                                            <input type="hidden" name="id_tecnico" value="<?php echo intval($t['id_tecnico']); ?>">
                                            <button type="submit" class="btn-eliminar">Desactivar</button>
                                        </form>

                                    <?php else: ?>

                                        <form method="POST">
                                            <input type="hidden" name="accion" value="reactivar_tecnico">
                                            <input type="hidden" name="id_tecnico" value="<?php echo intval($t['id_tecnico']); ?>">
                                            <button type="submit" class="btn-reactivar">Reactivar</button>
                                        </form>

                                    <?php endif; ?>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="vacio">
                                Todavía no hay técnicos registrados.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>
            </table>

        </div>

        <div class="panel">

            <h2>Clientes</h2>

            <table>
                <thead>
                    <tr>
                        <th>Cliente</th>
                        <th>DNI</th>
                        <th>Dispositivos</th>
                        <th>Estado</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>

                    <?php if ($clientes->num_rows > 0): ?>

                        <?php while ($cl = $clientes->fetch_assoc()): ?>

                            <tr>
                                <td>
                                    <?php echo htmlspecialchars($cl["nombre"] . " " . $cl["apellido"]); ?>
                                </td>
                                <td><?php echo htmlspecialchars($cl["dni"]); ?></td>
                                <td><?php echo intval($cl["total_dispositivos"]); ?></td>
                                <td>
                                    <?php if ($cl["activo"]): ?>
                                        <span class="badge-activo">Activo</span>
                                    <?php else: ?>
                                        <span class="badge-inactivo">Inactivo</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($cl["activo"]): ?>

                                        <form method="POST" onsubmit="return confirm('¿Desactivar esta cuenta de cliente? No va a poder loguearse más, pero sus reparaciones y chats se conservan.');">
                                            <input type="hidden" name="accion" value="desactivar_cliente">
                                            <input type="hidden" name="id_cliente" value="<?php echo intval($cl['id_cliente']); ?>">
                                            <button type="submit" class="btn-eliminar">Desactivar</button>
                                        </form>

                                    <?php else: ?>

                                        <form method="POST">
                                            <input type="hidden" name="accion" value="reactivar_cliente">
                                            <input type="hidden" name="id_cliente" value="<?php echo intval($cl['id_cliente']); ?>">
                                            <button type="submit" class="btn-reactivar">Reactivar</button>
                                        </form>

                                    <?php endif; ?>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="vacio">
                                Todavía no hay clientes registrados.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>
            </table>

        </div>

        <div class="panel">

            <h2>Reparaciones sin técnico</h2>

            <a class="btn-nuevo" href="nueva_reparacion.php">
                + Nueva reparación
            </a>

            <?php if ($sin_tecnico->num_rows > 0): ?>

                <table>
                    <thead>
                        <tr>
                            <th>Cliente</th>
                            <th>Dispositivo</th>
                            <th>Ingresó</th>
                            <th>Asignar técnico</th>
                        </tr>
                    </thead>
                    <tbody>

                        <?php while ($sr = $sin_tecnico->fetch_assoc()): ?>

                            <tr>
                                <td>
                                    <?php
                                    echo htmlspecialchars(
                                        $sr["nombre_cliente"] . " " . $sr["apellido_cliente"]
                                    );
                                    ?>
                                </td>
                                <td>
                                    <?php
                                    echo htmlspecialchars(
                                        $sr["marca"] . " " . $sr["modelo"]
                                    );
                                    ?>
                                </td>
                                <td>
                                    <?php
                                    echo htmlspecialchars(
                                        date("d/m/Y", strtotime($sr["fecha_ingreso"]))
                                    );
                                    ?>
                                </td>
                                <td>
                                    <form method="POST" class="form-asignar">

                                        <input type="hidden" name="accion" value="asignar_tecnico">
                                        <input type="hidden" name="id_reparacion" value="<?php echo intval($sr['id_reparacion']); ?>">

                                        <select name="id_tecnico" required>
                                            <option value="">Elegir...</option>
                                            <?php
                                            $lista_tecnicos->data_seek(0);
                                            while ($lt = $lista_tecnicos->fetch_assoc()):
                                            ?>
                                                <option value="<?php echo intval($lt['id_tecnico']); ?>">
                                                    <?php echo htmlspecialchars($lt["nombre"] . " " . $lt["apellido"]); ?>
                                                </option>
                                            <?php endwhile; ?>
                                        </select>

                                        <button type="submit">Asignar</button>

                                    </form>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    </tbody>
                </table>

            <?php else: ?>

                <p class="vacio">
                    Todas las reparaciones tienen técnico asignado.
                </p>

            <?php endif; ?>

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