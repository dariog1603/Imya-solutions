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

    <title>IMYA SOLUTIONS - Login</title>

</head>

<body>

    <h1>IMYA SOLUTIONS</h1>

    <h2>Iniciar sesión</h2>

    <?php if ($error != ""): ?>

        <p style="color:red;">
            <?php echo $error; ?>
        </p>

    <?php endif; ?>

    <form method="POST">

        <label>Tipo de usuario:</label>

        <select name="tipo" required>

            <option value="">Seleccionar</option>
            <option value="cliente">Cliente</option>
            <option value="tecnico">Técnico</option>
            <option value="administrador">Administrador</option>

        </select>

        <br><br>

        <label>DNI:</label>

        <input
            type="text"
            name="dni"
            required
        >

        <br><br>

        <label>Contraseña:</label>

        <input
            type="password"
            name="password"
            required
        >

        <br><br>

        <button type="submit">
            Ingresar
        </button>

    </form>

    <hr>

    <h3>Usuarios de prueba</h3>

    <p>Todos utilizan la contraseña: <strong>123456</strong></p>

    <p>
        Cliente: DNI 35444555
    </p>

    <p>
        Técnico: DNI 31222333
    </p>

    <p>
        Administrador: DNI 30111222
    </p>

</body>

</html>