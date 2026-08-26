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

    $nombre    = trim($_POST["nombre"] ?? "");
    $apellido  = trim($_POST["apellido"] ?? "");
    $dni       = trim($_POST["dni"] ?? "");
    $email     = trim($_POST["email"] ?? "");
    $telefono  = trim($_POST["telefono"] ?? "");
    $password  = $_POST["password"] ?? "";
    $password2 = $_POST["password2"] ?? "";

    if ($nombre === "" || $apellido === "" || $dni === "" || $password === "") {

        $error = "Completá todos los campos obligatorios.";

    } elseif (!ctype_digit($dni)) {

        $error = "El DNI debe contener solo números.";

    } elseif (strlen($password) < 6) {

        $error = "La contraseña debe tener al menos 6 caracteres.";

    } elseif ($password !== $password2) {

        $error = "Las contraseñas no coinciden.";

    } else {

        $sql = "SELECT id_tecnico FROM Tecnico WHERE dni = ?";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("s", $dni);
        $stmt->execute();

        $existe = $stmt->get_result()->fetch_assoc();

        if ($existe) {

            $error = "Ya existe un técnico registrado con ese DNI.";

        } else {

            $hash = password_hash($password, PASSWORD_DEFAULT);

            $sql = "INSERT INTO Tecnico
                    (nombre, apellido, dni, email, telefono, password)
                    VALUES (?, ?, ?, ?, ?, ?)";

            $stmt = $conexion->prepare($sql);

            $stmt->bind_param(
                "ssssss",
                $nombre,
                $apellido,
                $dni,
                $email,
                $telefono,
                $hash
            );

            if ($stmt->execute()) {

                $exito = "Técnico creado correctamente.";

            } else {

                $error = "No se pudo crear el técnico. Intentá de nuevo.";

            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Crear técnico - IMYA SOLUTIONS</title>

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
            max-width: 400px;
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

        .field input {
            width: 100%;
            padding: 12px 14px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(255, 255, 255, 0.04);
            color: #F2F2F5;
            font-size: 14px;
            outline: none;
        }

        .field input:focus {
            border-color: #29B6F6;
            box-shadow: 0 0 0 3px rgba(41, 182, 246, 0.15);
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

        .ok-box {
            background: rgba(37, 211, 102, 0.12);
            border: 1px solid rgba(37, 211, 102, 0.4);
            color: #6EE7A8;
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
            <h1>Crear técnico</h1>
            <a class="back-link" href="administrador.php">🗨️ Panel</a>
        </div>

        <?php if ($error != ""): ?>
            <div class="error-box"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($exito != ""): ?>
            <div class="ok-box"><?php echo htmlspecialchars($exito); ?></div>
        <?php endif; ?>

        <form method="POST">

            <div class="field">
                <label>Nombre</label>
                <input type="text" name="nombre" required
                    value="<?php echo htmlspecialchars($_POST["nombre"] ?? ""); ?>">
            </div>

            <div class="field">
                <label>Apellido</label>
                <input type="text" name="apellido" required
                    value="<?php echo htmlspecialchars($_POST["apellido"] ?? ""); ?>">
            </div>

            <div class="field">
                <label>DNI</label>
                <input type="text" name="dni" required
                    value="<?php echo htmlspecialchars($_POST["dni"] ?? ""); ?>">
            </div>

            <div class="field">
                <label>Email</label>
                <input type="email" name="email"
                    value="<?php echo htmlspecialchars($_POST["email"] ?? ""); ?>">
            </div>

            <div class="field">
                <label>Teléfono</label>
                <input type="text" name="telefono"
                    value="<?php echo htmlspecialchars($_POST["telefono"] ?? ""); ?>">
            </div>

            <div class="field">
                <label>Contraseña</label>
                <input type="password" name="password" required>
            </div>

            <div class="field">
                <label>Repetir contraseña</label>
                <input type="password" name="password2" required>
            </div>

            <button type="submit" class="btn">Crear técnico</button>

        </form>

    </div>

</body>

</html>
