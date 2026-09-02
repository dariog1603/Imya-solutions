<?php

session_start();

require_once "conexion.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $tipo = $_POST["tipo"];
    $dni = trim($_POST["dni"]);
    $password = $_POST["password"];

    if ($tipo === "cliente") {

        $sql = "SELECT * FROM Cliente WHERE dni = ?";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("s", $dni);
        $stmt->execute();

        $resultado = $stmt->get_result();
        $usuario = $resultado->fetch_assoc();

        if ($usuario && password_verify($password, $usuario["password"])) {

            $_SESSION["tipo"] = "cliente";
            $_SESSION["id"] = $usuario["id_cliente"];
            $_SESSION["nombre"] = $usuario["nombre"];
            $_SESSION["apellido"] = $usuario["apellido"];

            header("Location: cliente.php");
            exit;
        }

    } elseif ($tipo === "tecnico") {

        $sql = "SELECT * FROM Tecnico WHERE dni = ?";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("s", $dni);
        $stmt->execute();

        $resultado = $stmt->get_result();
        $usuario = $resultado->fetch_assoc();

        if ($usuario && password_verify($password, $usuario["password"])) {

            $_SESSION["tipo"] = "tecnico";
            $_SESSION["id"] = $usuario["id_tecnico"];
            $_SESSION["nombre"] = $usuario["nombre"];
            $_SESSION["apellido"] = $usuario["apellido"];

            header("Location: tecnico.php");
            exit;
        }

    } elseif ($tipo === "administrador") {

        $sql = "SELECT * FROM Administrador WHERE dni = ?";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("s", $dni);
        $stmt->execute();

        $resultado = $stmt->get_result();
        $usuario = $resultado->fetch_assoc();

        if ($usuario && password_verify($password, $usuario["password"])) {

            $_SESSION["tipo"] = "administrador";
            $_SESSION["id"] = $usuario["id_administrador"];
            $_SESSION["nombre"] = $usuario["nombre"];
            $_SESSION["apellido"] = $usuario["apellido"];

            header("Location: administrador.php");
            exit;
        }
    }

    $error = "DNI o contraseña incorrectos.";
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>IMYA SOLUTIONS - Login</title>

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

        /* ============================================
           FONDO OSCURO CON LÍNEAS NEÓN DIAGONALES
           ============================================ */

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

        /* ============================================
           TARJETA DE LOGIN
           ============================================ */

        .login-card {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 380px;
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
            margin-bottom: 16px;
        }

        .field label {
            display: block;
            font-size: 12.5px;
            color: #B6B6BF;
            margin-bottom: 6px;
            font-weight: 600;
        }

        .field select,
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

        .field select:focus,
        .field input:focus {
            border-color: #29B6F6;
            box-shadow: 0 0 0 3px rgba(41, 182, 246, 0.15);
        }

        .field select option {
            background: #17171B;
            color: #F2F2F5;
        }

        .btn-ingresar {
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

        .btn-ingresar:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 26px rgba(178, 75, 243, 0.5);
        }

        .btn-ingresar:active {
            transform: translateY(0);
        }

        .crear-cuenta {
            display: block;
            text-align: center;
            margin-top: 18px;
            font-size: 13px;
            color: #6FE0FF;
            text-decoration: none;
        }

        .crear-cuenta:hover {
            text-decoration: underline;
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

        .test-users {
            margin-top: 24px;
            padding-top: 18px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
        }

        .test-users summary {
            cursor: pointer;
            font-size: 12.5px;
            color: #8A8A93;
            font-weight: 600;
            list-style: none;
        }

        .test-users summary::-webkit-details-marker {
            display: none;
        }

        .test-users summary::before {
            content: "▸ ";
            color: #29B6F6;
        }

        .test-users[open] summary::before {
            content: "▾ ";
        }

        .test-users-list {
            margin-top: 10px;
            font-size: 12.5px;
            color: #A6A6AF;
            line-height: 1.9;
        }

        .test-users-list strong {
            color: #E8E8EC;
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
            <p>Iniciá sesión para continuar</p>
        </div>

        <?php if ($error != ""): ?>

            <div class="error-box">
                <?php echo htmlspecialchars($error); ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <div class="field">
                <label>Tipo de usuario</label>
                <select name="tipo" required>
                    <option value="">Seleccionar</option>
                    <option value="cliente">Cliente</option>
                    <option value="tecnico">Técnico</option>
                    <option value="administrador">Administrador</option>
                </select>
            </div>

            <div class="field">
                <label>DNI</label>
                <input type="text" name="dni" placeholder="Ej: 35444555" required>
            </div>

            <div class="field">
                <label>Contraseña</label>
                <input type="password" name="password" placeholder="••••••••" required>
            </div>

            <button type="submit" class="btn-ingresar">
                Ingresar
            </button>

        </form>

        <a class="crear-cuenta" href="registro.php">¿No tenés cuenta? Creá una</a>

        <details class="test-users">
            <summary>Usuarios de prueba</summary>
            <div class="test-users-list">
                Todos usan la contraseña: <strong>123456</strong><br>
                Cliente: DNI <strong>35444555</strong><br>
                Técnico: DNI <strong>31222333</strong><br>
                Administrador: DNI <strong>30111222</strong>
            </div>
        </details>

    </div>

</body>

</html>
