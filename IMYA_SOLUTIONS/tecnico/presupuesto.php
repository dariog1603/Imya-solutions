<?php

session_start();

require_once "../conexion.php";

if (!isset($_SESSION["tipo"]) || $_SESSION["tipo"] !== "tecnico") {
    header("Location: ../login.php");
    exit;
}

$id_tecnico = $_SESSION["id"];

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    die("Reparación no válida.");
}

$id_reparacion = intval($_GET["id"]);

$sql = "SELECT
            r.id_reparacion,
            r.id_tecnico,
            c.nombre AS nombre_cliente,
            c.apellido AS apellido_cliente,
            d.marca,
            d.modelo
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

$resultado = $stmt->get_result();

$reparacion = $resultado->fetch_assoc();

if (!$reparacion) {
    die("No tenés acceso a esta reparación.");
}


// ==========================================================
// VERIFICAR SI YA HAY UN PRESUPUESTO ACORDADO (APROBADO)
// ==========================================================
// Una vez que cliente y técnico llegaron a un acuerdo, no se
// puede cargar ni editar el presupuesto de esta reparación.

$sql = "SELECT id_presupuesto, monto, detalle, estado, fecha_creacion
        FROM Presupuesto
        WHERE id_reparacion = ?
        ORDER BY id_presupuesto DESC
        LIMIT 1";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id_reparacion);
$stmt->execute();

$ultimo_presupuesto = $stmt->get_result()->fetch_assoc();

$presupuesto_acordado =
    $ultimo_presupuesto && $ultimo_presupuesto["estado"] === "aprobado";


if ($_SERVER["REQUEST_METHOD"] === "POST" && $presupuesto_acordado) {
    die("Ya se llegó a un acuerdo sobre el presupuesto de esta reparación. No se puede modificar.");
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && !$presupuesto_acordado) {

    $monto = floatval($_POST["monto"]);
    $detalle = trim($_POST["detalle"]);

    if ($monto <= 0) {
        $error = "El monto debe ser mayor a 0.";
    } else {

        // Verificar si ya existe presupuesto

        $sql = "SELECT id_presupuesto
                FROM Presupuesto
                WHERE id_reparacion = ?";

        $stmt = $conexion->prepare($sql);

        $stmt->bind_param(
            "i",
            $id_reparacion
        );

        $stmt->execute();

        $resultado = $stmt->get_result();

        $presupuesto = $resultado->fetch_assoc();

        if ($presupuesto) {

            $sql = "UPDATE Presupuesto

                    SET monto = ?,
                        detalle = ?,
                        estado = 'pendiente'

                    WHERE id_presupuesto = ?";

            $stmt = $conexion->prepare($sql);

            $stmt->bind_param(
                "dsi",
                $monto,
                $detalle,
                $presupuesto["id_presupuesto"]
            );

            $stmt->execute();

        } else {

            $sql = "INSERT INTO Presupuesto
                    (
                        id_reparacion,
                        monto,
                        detalle,
                        estado,
                        fecha_creacion
                    )

                    VALUES
                    (
                        ?,
                        ?,
                        ?,
                        'pendiente',
                        CURDATE()
                    )";

            $stmt = $conexion->prepare($sql);

            $stmt->bind_param(
                "ids",
                $id_reparacion,
                $monto,
                $detalle
            );

            $stmt->execute();

        }

        $mensaje =
            "El presupuesto es: $" .
            number_format(
                $monto,
                2,
                ',',
                '.'
            );

        $mensaje .= "\nDetalle: " . $detalle;


        $id_cliente_sql = "SELECT d.id_cliente
                          FROM Reparacion r
                          INNER JOIN Dispositivo d
                          ON r.id_dispositivo = d.id_dispositivo
                          WHERE r.id_reparacion = ?";

        $stmt = $conexion->prepare($id_cliente_sql);

        $stmt->bind_param(
            "i",
            $id_reparacion
        );

        $stmt->execute();

        $resultado = $stmt->get_result();

        $datos = $resultado->fetch_assoc();

        $id_cliente = $datos["id_cliente"];


        $sql = "INSERT INTO Mensaje
                (
                    id_reparacion,
                    id_cliente,
                    id_tecnico,
                    contenido,
                    fecha_hora,
                    emisor
                )

                VALUES
                (
                    ?,
                    ?,
                    ?,
                    ?,
                    NOW(),
                    'tecnico'
                )";

        $stmt = $conexion->prepare($sql);

        $stmt->bind_param(
            "iiis",
            $id_reparacion,
            $id_cliente,
            $id_tecnico,
            $mensaje
        );

        $stmt->execute();


        header(
            "Location: presupuesto.php?id="
            . $id_reparacion
            . "&ok=1"
        );

        exit;
    }
}

// Volvemos a traer el último presupuesto por si el POST de arriba
// acaba de crear uno nuevo (así el formulario muestra los datos
// recién guardados).

$sql = "SELECT id_presupuesto, monto, detalle, estado, fecha_creacion
        FROM Presupuesto
        WHERE id_reparacion = ?
        ORDER BY id_presupuesto DESC
        LIMIT 1";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id_reparacion);
$stmt->execute();

$presupuesto = $stmt->get_result()->fetch_assoc();

$presupuesto_acordado =
    $presupuesto && $presupuesto["estado"] === "aprobado";

?>

<!DOCTYPE html>

<html lang="es">

<head>

<meta charset="UTF-8">

<title>Presupuesto</title>

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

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
            background: #050507;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow-x: hidden;
            padding: 24px 12px;
        }

        .neon-bg {
            position: fixed;
            inset: 0;
            z-index: 0;
            overflow: hidden;
            background:
                radial-gradient(ellipse at 50% 0%, rgba(42, 123, 255, 0.15), transparent 40%),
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
            background: #2FB6FF;
            box-shadow:
                0 0 10px #2FB6FF,
                0 0 30px #2FB6FF,
                0 0 60px rgba(47, 182, 255, 0.5);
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
            background: #2FB6FF;
            box-shadow: 0 0 10px #2FB6FF, 0 0 22px rgba(47, 182, 255, 0.5);
        }

        .floor-line.purple {
            background: #B24BF3;
            box-shadow: 0 0 10px #B24BF3, 0 0 22px rgba(178, 75, 243, 0.5);
        }

        .fl1 { left: 2%;  width: 40%; transform: rotate(-8deg); }
        .fl2 { right: 2%; width: 40%; transform: rotate(8deg); }
        .fl3 { left: 18%; width: 28%; bottom: 14%; transform: rotate(-14deg); opacity: 0.7; }
        .fl4 { right: 18%; width: 28%; bottom: 14%; transform: rotate(14deg); opacity: 0.7; }

        .form-card {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 560px;
            background: rgba(12, 12, 18, 0.82);
            border: 1px solid rgba(47, 182, 255, 0.2);
            border-radius: 18px;
            padding: 28px 26px;
            backdrop-filter: blur(10px);
            box-shadow:
                0 24px 70px rgba(0,0,0,0.6),
                0 0 50px rgba(178, 75, 243, 0.1);
        }

        .top-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 18px;
        }

        .back-link {
            color: #6FE0FF;
            text-decoration: none;
            font-size: 13.5px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        h1 {
            margin: 0 0 4px;
            font-size: 19px;
            font-weight: 700;
            color: #F2F0F8;
            letter-spacing: 0.3px;
        }

        h1 span {
            background: linear-gradient(90deg, #2FB6FF, #B24BF3);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        h3 {
            margin: 4px 0 14px;
            font-size: 15px;
            color: #D9A8FF;
        }

        .info-line {
            font-size: 13px;
            color: #A99BC4;
            margin: 2px 0;
        }

        .info-line strong {
            color: #E8E8EC;
        }

        hr {
            border: none;
            border-top: 1px solid rgba(255,255,255,0.08);
            margin: 16px 0;
        }

        .ok-box {
            background: rgba(37, 211, 102, 0.12);
            border: 1px solid rgba(37, 211, 102, 0.4);
            color: #6EE7A8;
            font-size: 13px;
            padding: 10px 12px;
            border-radius: 10px;
            margin-bottom: 16px;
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

        .field {
            margin-bottom: 16px;
        }

        .field label {
            display: block;
            font-size: 12.5px;
            color: #B6B6BF;
            margin-bottom: 6px;
            font-weight: 600;
        }

        .field textarea,
        .field input {
            width: 100%;
            padding: 11px 13px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(255, 255, 255, 0.04);
            color: #F2F2F5;
            font-size: 14px;
            font-family: inherit;
            outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
        }

        .field textarea {
            resize: vertical;
        }

        .field textarea:focus,
        .field input:focus {
            border-color: #2FB6FF;
            box-shadow: 0 0 0 3px rgba(47, 182, 255, 0.15);
        }

        .btn-guardar {
            width: 100%;
            padding: 13px;
            margin-top: 6px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(90deg, #2FB6FF, #B24BF3);
            color: #FFFFFF;
            font-size: 14.5px;
            font-weight: 700;
            letter-spacing: 0.3px;
            cursor: pointer;
            box-shadow: 0 6px 20px rgba(178, 75, 243, 0.35);
            transition: transform 0.1s, box-shadow 0.15s;
        }

        .btn-guardar:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 26px rgba(178, 75, 243, 0.5);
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

    <div class="form-card">

        <div class="top-bar">

            <a class="back-link" href="../tecnico.php?tab=dispositivos">
                ← Volver a dispositivos
            </a>

        </div>

        <h1><span>IMYA SOLUTIONS</span></h1>

        <p class="info-line">
            <strong>Cliente:</strong>
            <?php
            echo htmlspecialchars(
                $reparacion["nombre_cliente"]
                . " "
                . $reparacion["apellido_cliente"]
            );
            ?>
        </p>

        <p class="info-line">
            <strong>Dispositivo:</strong>
            <?php
            echo htmlspecialchars(
                $reparacion["marca"]
                . " "
                . $reparacion["modelo"]
            );
            ?>
        </p>

        <hr>

        <?php if (isset($_GET["ok"])): ?>

            <div class="ok-box">
                Presupuesto guardado correctamente.
            </div>

        <?php endif; ?>

        <?php if (isset($error)): ?>

            <div class="error-box">
                <?php echo htmlspecialchars($error); ?>
            </div>

        <?php endif; ?>

        <h3>
            <?php
            echo $presupuesto
                ? "Modificar presupuesto"
                : "Crear presupuesto";
            ?>
        </h3>

        <?php if ($presupuesto_acordado): ?>

            <div class="ok-box">
                ✅ Cliente y técnico ya llegaron a un acuerdo por
                <strong>$<?php echo number_format($presupuesto["monto"], 2, ',', '.'); ?></strong>.
                El presupuesto de esta reparación no se puede modificar.
            </div>

            <p class="info-line">
                <strong>Detalle acordado:</strong>
                <?php echo htmlspecialchars($presupuesto["detalle"]); ?>
            </p>

        <?php else: ?>

            <form method="POST">

                <div class="field">
                    <label>Monto</label>
                    <input
                        type="number"
                        name="monto"
                        step="0.01"
                        min="0"
                        value="<?php echo $presupuesto ? $presupuesto["monto"] : ""; ?>"
                        required
                    >
                </div>

                <div class="field">
                    <label>Detalle</label>
                    <textarea
                        name="detalle"
                        rows="5"
                        required
                    ><?php echo $presupuesto ? htmlspecialchars($presupuesto["detalle"]) : ""; ?></textarea>
                </div>

                <button type="submit" class="btn-guardar">
                    Guardar presupuesto
                </button>

            </form>

        <?php endif; ?>

    </div>

</body>

</html>
