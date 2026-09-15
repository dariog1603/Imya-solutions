<?php

session_start();

require_once "conexion.php";

if (!isset($_SESSION["tipo"]) || $_SESSION["tipo"] !== "administrador") {
    header("Location: login.php");
    exit;
}

$error = "";
$exito = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id_cliente      = intval($_POST["id_cliente"] ?? 0);
    $tipo_dispositivo = trim($_POST["tipo_dispositivo"] ?? "");
    $marca           = trim($_POST["marca"] ?? "");
    $modelo          = trim($_POST["modelo"] ?? "");
    $diagnostico     = trim($_POST["diagnostico"] ?? "");
    $id_tecnico      = intval($_POST["id_tecnico"] ?? 0);

    if ($id_cliente <= 0 || $tipo_dispositivo === "" || $marca === "" || $modelo === "") {

        $error = "Completá cliente, tipo de dispositivo, marca y modelo.";

    } else {

        // Crear el dispositivo

        $sql = "INSERT INTO Dispositivo (id_cliente, tipo_dispositivo, marca, modelo)
                VALUES (?, ?, ?, ?)";

        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("isss", $id_cliente, $tipo_dispositivo, $marca, $modelo);

        if ($stmt->execute()) {

            $id_dispositivo = $conexion->insert_id;

            // Crear la reparación — id_tecnico puede quedar NULL (sin asignar)

            if ($id_tecnico > 0) {

                $sql = "INSERT INTO Reparacion (id_dispositivo, id_tecnico, diagnostico, estado, fecha_ingreso)
                        VALUES (?, ?, ?, 'ingresado', NOW())";

                $stmt = $conexion->prepare($sql);
                $stmt->bind_param("iis", $id_dispositivo, $id_tecnico, $diagnostico);

            } else {

                $sql = "INSERT INTO Reparacion (id_dispositivo, id_tecnico, diagnostico, estado, fecha_ingreso)
                        VALUES (?, NULL, ?, 'ingresado', NOW())";

                $stmt = $conexion->prepare($sql);
                $stmt->bind_param("is", $id_dispositivo, $diagnostico);

            }

            if ($stmt->execute()) {

                header("Location: administrador.php");
                exit;

            } else {

                $error = "El dispositivo se creó, pero no se pudo crear la reparación.";

            }

        } else {

            $error = "No se pudo registrar el dispositivo. Intentá de nuevo.";

        }
    }
}


// ==========================================================
// LISTAS PARA LOS SELECTORES
// ==========================================================

$sql = "SELECT id_cliente, nombre, apellido, dni FROM Cliente WHERE activo = 1 ORDER BY nombre";
$stmt = $conexion->prepare($sql);
$stmt->execute();
$clientes = $stmt->get_result();

$sql = "SELECT id_tecnico, nombre, apellido FROM Tecnico WHERE activo = 1 ORDER BY nombre";
$stmt = $conexion->prepare($sql);
$stmt->execute();
$tecnicos = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Nueva reparación - IMYA SOLUTIONS</title>

    <style>

        * { box-sizing: border-box; }

        html, body { height: 100%; }

        body {
            margin: 0;
            font-family: "Segoe UI", Helvetica, Arial, sans-serif;
            background: #0A0A0C;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .card {
            width: 100%;
            max-width: 460px;
            background: rgba(20, 20, 24, 0.72);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 18px;
            padding: 30px;
            color: #F2F2F5;
        }

        .top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 18px;
        }

        .top a {
            color: #6FE0FF;
            text-decoration: none;
            font-size: 13px;
        }

        h1 {
            margin: 0 0 20px;
            font-size: 19px;
            background: linear-gradient(90deg, #29B6F6, #B24BF3);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .field {
            margin-bottom: 14px;
        }

        .field label {
            display: block;
            font-size: 12.5px;
            color: #B6B6BF;
            margin-bottom: 6px;
            font-weight: 600;
        }

        .field input,
        .field select,
        .field textarea {
            width: 100%;
            padding: 12px 14px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(255, 255, 255, 0.04);
            color: #F2F2F5;
            font-size: 14px;
            font-family: inherit;
            outline: none;
        }

        .field select option {
            background: #17171B;
            color: #F2F2F5;
        }

        .field input:focus,
        .field select:focus,
        .field textarea:focus {
            border-color: #29B6F6;
            box-shadow: 0 0 0 3px rgba(41, 182, 246, 0.15);
        }

        .field small {
            display: block;
            margin-top: 6px;
            font-size: 11.5px;
            color: #8A8A93;
        }

        .btn {
            width: 100%;
            padding: 13px;
            margin-top: 6px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(90deg, #29B6F6, #B24BF3);
            color: #FFFFFF;
            font-size: 14.5px;
            font-weight: 700;
            cursor: pointer;
        }

        .error-box {
            background: rgba(231, 76, 60, 0.12);
            border: 1px solid rgba(231, 76, 60, 0.4);
            color: #FF8A80;
            font-size: 13px;
            padding: 10px 12px;
            border-radius: 10px;
            margin-bottom: 16px;
        }

    </style>

</head>

<body>

    <div class="card">

        <div class="top">
            <h1>Nueva reparación</h1>
            <a href="administrador.php">← Panel</a>
        </div>

        <?php if ($error != ""): ?>
            <div class="error-box"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST">

            <div class="field">
                <label>Cliente</label>
                <select name="id_cliente" required>
                    <option value="">Seleccionar...</option>
                    <?php while ($c = $clientes->fetch_assoc()): ?>
                        <option value="<?php echo intval($c['id_cliente']); ?>">
                            <?php echo htmlspecialchars($c["nombre"] . " " . $c["apellido"] . " (DNI " . $c["dni"] . ")"); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <small>El cliente tiene que estar registrado (login.php → Crear cuenta).</small>
            </div>

            <div class="field">
                <label>Tipo de dispositivo</label>
                <input type="text" name="tipo_dispositivo" placeholder="Celular, Notebook, Tablet..." required>
            </div>

            <div class="field">
                <label>Marca</label>
                <input type="text" name="marca" required>
            </div>

            <div class="field">
                <label>Modelo</label>
                <input type="text" name="modelo" required>
            </div>

            <div class="field">
                <label>Diagnóstico inicial (opcional)</label>
                <textarea name="diagnostico" rows="3" placeholder="Lo que cuenta el cliente que le pasa al equipo"></textarea>
            </div>

            <div class="field">
                <label>Técnico (opcional)</label>
                <select name="id_tecnico">
                    <option value="">Sin asignar por ahora</option>
                    <?php while ($t = $tecnicos->fetch_assoc()): ?>
                        <option value="<?php echo intval($t['id_tecnico']); ?>">
                            <?php echo htmlspecialchars($t["nombre"] . " " . $t["apellido"]); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <small>Si lo dejás sin asignar, va a aparecer en "Reparaciones sin técnico" en el panel.</small>
            </div>

            <button type="submit" class="btn">Registrar reparación</button>

        </form>

    </div>

</body>

</html>