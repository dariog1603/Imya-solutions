<?php

session_start();

require_once "conexion.php";

$error = "";
$exito = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nombre   = trim($_POST["nombre"] ?? "");
    $apellido = trim($_POST["apellido"] ?? "");
    $dni      = trim($_POST["dni"] ?? "");
    $email    = trim($_POST["email"] ?? "");
    $telefono = trim($_POST["telefono"] ?? "");
    $password = $_POST["password"] ?? "";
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

        // Verificar que el DNI no esté ya registrado

        $sql = "SELECT id_cliente FROM Cliente WHERE dni = ?";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("s", $dni);
        $stmt->execute();

        $existe = $stmt->get_result()->fetch_assoc();

        if ($existe) {

            $error = "Ya existe un cliente registrado con ese DNI.";

        } else {

            $hash = password_hash($password, PASSWORD_DEFAULT);

            $sql = "INSERT INTO Cliente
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

                $exito = "Cuenta creada correctamente. Ya podés iniciar sesión.";

            } else {

                $error = "No se pudo crear la cuenta. Intentá de nuevo.";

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

    <title>IMYA SOLUTIONS - Crear cuenta</title>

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
            background: #0A0A0C;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow-x: hidden;
            overflow-y: auto;
            padding: 20px;
        }

        .neon-bg {
            position: fixed;
            inset: 0;
            z-index: 0;
            overflow: hidden;
            background:
                radial-gradient(circle at 80% 15%, rgba(155, 48, 255, 0.08), transparent 45%),
                radial-gradient(circle at 60% 40%, rgba(0, 212, 255, 0.08), transparent 45%),
                #0A0A0C;
        }

        .neon-line {
            position: absolute;
            height: 3px;
            border-radius: 3px;
            transform-origin: left center;
        }

        .neon-blue {
            background: #29B6F6;
            box-shadow:
                0 0 6px #29B6F6,
                0 0 20px #29B6F6,
                0 0 40px rgba(41, 182, 246, 0.6);
        }

        .neon-purple {
            background: #B24BF3;
            box-shadow:
                0 0 6px #B24BF3,
                0 0 20px #B24BF3,
                0 0 40px rgba(178, 75, 243, 0.6);
        }

        .l1 { width: 60%; top: 8%;  right: -5%; transform: rotate(35deg); }
        .l2 { width: 48%; top: 22%; right: -8%; transform: rotate(35deg); }
        .l3 { width: 70%; top: 40%; right: -10%; transform: rotate(-35deg); }
        .l4 { width: 55%; top: 62%; right: -6%; transform: rotate(-35deg); }
        .l5 { width: 40%; top: 78%; right: -4%; transform: rotate(35deg); }

        .login-card {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 400px;
            background: rgba(20, 20, 24, 0.72);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 18px;
            padding: 34px 30px;
            backdrop-filter: blur(14px);
            box-shadow:
                0 0 0 1px rgba(255, 255, 255, 0.03),
                0 20px 60px rgba(0, 0, 0, 0.6),
                0 0 40px rgba(41, 182, 246, 0.08);
        }

        .brand {
            text-align: center;
            margin-bottom: 26px;
        }

        .brand-logo {
            width: 56px;
            height: 56px;
            margin: 0 auto 14px;
            border-radius: 16px;
            background: linear-gradient(135deg, #29B6F6, #B24BF3);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            box-shadow: 0 0 24px rgba(178, 75, 243, 0.5);
        }

        .brand h1 {
            margin: 0;
            font-size: 20px;
            font-weight: 700;
            letter-spacing: 0.5px;
            background: linear-gradient(90deg, #29B6F6, #B24BF3);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .brand p {
            margin: 4px 0 0;
            font-size: 12.5px;
            color: #8A8A93;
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
            transition: border-color 0.15s, box-shadow 0.15s;
        }

        .field input:focus {
            border-color: #29B6F6;
            box-shadow: 0 0 0 3px rgba(41, 182, 246, 0.15);
        }

        .btn-registrar {
            width: 100%;
            padding: 13px;
            margin-top: 6px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(90deg, #29B6F6, #B24BF3);
            color: #FFFFFF;
            font-size: 14.5px;
            font-weight: 700;
            letter-spacing: 0.3px;
            cursor: pointer;
            box-shadow: 0 6px 20px rgba(178, 75, 243, 0.35);
            transition: transform 0.1s, box-shadow 0.15s;
        }

        .btn-registrar:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 26px rgba(178, 75, 243, 0.5);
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

        .volver {
            display: block;
            text-align: center;
            margin-top: 18px;
            font-size: 13px;
            color: #6FE0FF;
            text-decoration: none;
        }

    </style>

</head>

<body>

    <div class="neon-bg">
        <div class="neon-line neon-blue l1"></div>
        <div class="neon-line neon-blue l2"></div>
        <div class="neon-line neon-purple l3"></div>
        <div class="neon-line neon-blue l4"></div>
        <div class="neon-line neon-purple l5"></div>
    </div>

    <div class="login-card">

        <div class="brand">
            <div class="brand-logo">🔧</div>
            <h1>IMYA SOLUTIONS</h1>
            <p>Creá tu cuenta de cliente</p>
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

            <button type="submit" class="btn-registrar">
                Crear cuenta
            </button>

        </form>

        <a class="volver" href="login.php">← Volver al login</a>

    </div>

</body>

</html>
