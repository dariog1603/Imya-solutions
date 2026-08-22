<?php

session_start();

require_once "../conexion.php";

if (!isset($_SESSION["tipo"]) || !isset($_SESSION["id"])) {
    header("Location: ../login.php");
    exit;
}

$tipo = $_SESSION["tipo"];
$id_usuario = intval($_SESSION["id"]);

$id_reparacion = intval($_GET["id_reparacion"] ?? 0);


/*
==========================================================
SI NO SE INDICÓ UNA REPARACIÓN
==========================================================
Mostramos las reparaciones disponibles para que el usuario
elija exactamente qué chat quiere abrir.
*/

if ($id_reparacion <= 0) {

    if ($tipo === "cliente") {

        $sql = "SELECT
                    r.id_reparacion,
                    r.estado,
                    d.marca,
                    d.modelo
                FROM Reparacion r
                INNER JOIN Dispositivo d
                    ON r.id_dispositivo = d.id_dispositivo
                WHERE d.id_cliente = ?
                AND r.id_tecnico IS NOT NULL
                ORDER BY r.id_reparacion DESC";

        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();

        $resultado = $stmt->get_result();

    } elseif ($tipo === "tecnico") {

        $sql = "SELECT
                    r.id_reparacion,
                    r.estado,
                    d.marca,
                    d.modelo,
                    c.nombre,
                    c.apellido
                FROM Reparacion r
                INNER JOIN Dispositivo d
                    ON r.id_dispositivo = d.id_dispositivo
                INNER JOIN Cliente c
                    ON d.id_cliente = c.id_cliente
                WHERE r.id_tecnico = ?
                ORDER BY r.id_reparacion DESC";

        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();

        $resultado = $stmt->get_result();

    } else {

        die("Usuario no autorizado.");

    }

    ?>

    <!DOCTYPE html>
    <html lang="es">

    <head>

        <meta charset="UTF-8">

        <title>Chats - IMYA SOLUTIONS</title>

    </head>

    <body>

    <h1>IMYA SOLUTIONS</h1>

    <?php if ($tipo === "cliente"): ?>

        <h2>Mis chats</h2>

    <?php else: ?>

        <h2>Chats con clientes</h2>

    <?php endif; ?>

    <hr>

    <?php if ($resultado->num_rows > 0): ?>

        <?php while ($fila = $resultado->fetch_assoc()): ?>

            <div>

                <h3>
                    Reparación #<?php
                    echo intval($fila["id_reparacion"]);
                    ?>
                </h3>

                <p>
                    <strong>Dispositivo:</strong>
                    <?php
                    echo htmlspecialchars(
                        $fila["marca"] . " " .
                        $fila["modelo"]
                    );
                    ?>
                </p>

                <?php if ($tipo === "tecnico"): ?>

                    <p>
                        <strong>Cliente:</strong>
                        <?php
                        echo htmlspecialchars(
                            $fila["nombre"] . " " .
                            $fila["apellido"]
                        );
                        ?>
                    </p>

                <?php endif; ?>

                <p>
                    <strong>Estado:</strong>
                    <?php
                    echo htmlspecialchars($fila["estado"]);
                    ?>
                </p>

                <a href="chat.php?id_reparacion=<?php
                    echo intval($fila["id_reparacion"]);
                ?>">
                    💬 Abrir chat
                </a>

                <hr>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <p>
            No tenés reparaciones con técnico asignado.
        </p>

    <?php endif; ?>

    <br>

    <?php if ($tipo === "cliente"): ?>

        <a href="../cliente.php">
            Volver al panel del cliente
        </a>

    <?php else: ?>

        <a href="../tecnico.php">
            Volver al panel del técnico
        </a>

    <?php endif; ?>

    </body>

    </html>

    <?php

    exit;
}


/*
==========================================================
VERIFICAR QUE LA REPARACIÓN PERTENEZCA AL USUARIO
==========================================================
*/

if ($tipo === "cliente") {

    $sql = "SELECT
                r.id_reparacion,
                r.id_tecnico,
                d.id_cliente,
                d.marca,
                d.modelo
            FROM Reparacion r
            INNER JOIN Dispositivo d
                ON r.id_dispositivo = d.id_dispositivo
            WHERE r.id_reparacion = ?
            AND d.id_cliente = ?
            AND r.id_tecnico IS NOT NULL
            LIMIT 1";

    $stmt = $conexion->prepare($sql);

    $stmt->bind_param(
        "ii",
        $id_reparacion,
        $id_usuario
    );

    $stmt->execute();

    $reparacion = $stmt->get_result()->fetch_assoc();

    if (!$reparacion) {
        die("No tenés permiso para acceder a esta reparación.");
    }

    $id_cliente = $id_usuario;
    $id_tecnico = intval($reparacion["id_tecnico"]);

} elseif ($tipo === "tecnico") {

    $sql = "SELECT
                r.id_reparacion,
                r.id_tecnico,
                d.id_cliente,
                d.marca,
                d.modelo
            FROM Reparacion r
            INNER JOIN Dispositivo d
                ON r.id_dispositivo = d.id_dispositivo
            WHERE r.id_reparacion = ?
            AND r.id_tecnico = ?
            LIMIT 1";

    $stmt = $conexion->prepare($sql);

    $stmt->bind_param(
        "ii",
        $id_reparacion,
        $id_usuario
    );

    $stmt->execute();

    $reparacion = $stmt->get_result()->fetch_assoc();

    if (!$reparacion) {
        die("No tenés permiso para acceder a esta reparación.");
    }

    $id_tecnico = $id_usuario;
    $id_cliente = intval($reparacion["id_cliente"]);

} else {

    die("Usuario no autorizado.");

}


/*
==========================================================
OBTENER MENSAJES
==========================================================
*/

$sql = "SELECT
            m.id_mensaje,
            m.contenido,
            m.fecha_hora,
            m.emisor,

            c.nombre AS nombre_cliente,
            c.apellido AS apellido_cliente,

            t.nombre AS nombre_tecnico,
            t.apellido AS apellido_tecnico

        FROM Mensaje m

        LEFT JOIN Cliente c
            ON m.id_cliente = c.id_cliente

        LEFT JOIN Tecnico t
            ON m.id_tecnico = t.id_tecnico

        WHERE m.id_reparacion = ?
        AND m.id_cliente = ?
        AND m.id_tecnico = ?

        ORDER BY m.fecha_hora ASC,
                 m.id_mensaje ASC";

$stmt = $conexion->prepare($sql);

$stmt->bind_param(
    "iii",
    $id_reparacion,
    $id_cliente,
    $id_tecnico
);

$stmt->execute();

$mensajes = $stmt->get_result();


/*
==========================================================
ÚLTIMA NEGOCIACIÓN
==========================================================
*/

$negociacion = null;
$negociacion_activa = false;
$puede_responder = false;

$sql = "SELECT
            m.id_mensaje,
            m.contenido,
            m.emisor,
            m.id_cliente,
            m.id_tecnico

        FROM Mensaje m

        WHERE m.id_reparacion = ?
        AND m.id_cliente = ?
        AND m.id_tecnico = ?

        AND (
            m.contenido LIKE '[NEGOCIACION]%'
            OR m.contenido LIKE '[NEGOCIACION_CERRADA]%'
            OR m.contenido LIKE 'El cliente solicita negociar el presupuesto.%'
        )

        ORDER BY m.id_mensaje DESC

        LIMIT 1";

$stmt = $conexion->prepare($sql);

$stmt->bind_param(
    "iii",
    $id_reparacion,
    $id_cliente,
    $id_tecnico
);

$stmt->execute();

$negociacion = $stmt->get_result()->fetch_assoc();


if ($negociacion) {

    $contenido = $negociacion["contenido"];
    $emisor_negociacion = $negociacion["emisor"];

    if (
        strpos(
            $contenido,
            "[NEGOCIACION_CERRADA]"
        ) === 0
    ) {

        $negociacion_activa = false;

    } elseif (
        strpos(
            $contenido,
            "[NEGOCIACION]"
        ) === 0
        ||
        strpos(
            $contenido,
            "El cliente solicita negociar el presupuesto."
        ) === 0
    ) {

        $negociacion_activa = true;

        if (
            $emisor_negociacion !== $tipo
        ) {
            $puede_responder = true;
        }
    }
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <title>
        Chat Reparación #<?php
        echo $id_reparacion;
        ?> - IMYA SOLUTIONS
    </title>

</head>

<body>

<h1>IMYA SOLUTIONS</h1>

<h2>Chat de reparación</h2>

<p>

<strong>Reparación:</strong>

#<?php echo $id_reparacion; ?>

</p>

<p>

<strong>Dispositivo:</strong>

<?php

echo htmlspecialchars(
    $reparacion["marca"] . " " .
    $reparacion["modelo"]
);

?>

</p>

<hr>


<!-- MENSAJES -->

<div>

<?php while ($mensaje = $mensajes->fetch_assoc()): ?>

    <div>

        <strong>

        <?php

        if ($mensaje["emisor"] === "cliente") {

            echo htmlspecialchars(
                $mensaje["nombre_cliente"] . " " .
                $mensaje["apellido_cliente"]
            );

        } else {

            echo htmlspecialchars(
                $mensaje["nombre_tecnico"] . " " .
                $mensaje["apellido_tecnico"]
            );

        }

        ?>

        </strong>

        <small>

        <?php

        echo htmlspecialchars(
            $mensaje["fecha_hora"]
        );

        ?>

        </small>

        <p>

        <?php

        echo nl2br(
            htmlspecialchars(
                $mensaje["contenido"]
            )
        );

        ?>

        </p>

        <hr>

    </div>

<?php endwhile; ?>

</div>


<!-- NEGOCIACIÓN -->

<?php if (
    $negociacion_activa &&
    $puede_responder &&
    $negociacion
): ?>

<hr>

<h3>
    🟡 Negociación de presupuesto
</h3>

<p>

<strong>

<?php if ($negociacion["emisor"] === "cliente"): ?>

    El cliente realizó una nueva propuesta.

<?php else: ?>

    El técnico realizó una nueva propuesta.

<?php endif; ?>

</strong>

</p>

<p>

<?php

echo nl2br(
    htmlspecialchars(
        $negociacion["contenido"]
    )
);

?>

</p>


<!-- ACEPTAR -->

<form method="POST" action="enviar.php">

    <input
        type="hidden"
        name="tipo_mensaje"
        value="aceptar_negociacion"
    >

    <input
        type="hidden"
        name="id_reparacion"
        value="<?php echo $id_reparacion; ?>"
    >

    <input
        type="hidden"
        name="id_mensaje_negociacion"
        value="<?php echo $negociacion["id_mensaje"]; ?>"
    >

    <button type="submit">
        🟢 Aceptar propuesta
    </button>

</form>

<br>


<!-- CONTRAOFERTA -->

<form method="POST" action="enviar.php">

    <input
        type="hidden"
        name="tipo_mensaje"
        value="contraoferta"
    >

    <input
        type="hidden"
        name="id_reparacion"
        value="<?php echo $id_reparacion; ?>"
    >

    <input
        type="hidden"
        name="id_mensaje_negociacion"
        value="<?php echo $negociacion["id_mensaje"]; ?>"
    >

    <label>
        🔄 Nueva propuesta:
    </label>

    <input
        type="number"
        name="dato"
        min="1"
        step="0.01"
        placeholder="42000"
        required
    >

    <button type="submit">
        Enviar contraoferta
    </button>

</form>

<br>


<!-- RECHAZAR -->

<form method="POST" action="enviar.php">

    <input
        type="hidden"
        name="tipo_mensaje"
        value="rechazar_negociacion"
    >

    <input
        type="hidden"
        name="id_reparacion"
        value="<?php echo $id_reparacion; ?>"
    >

    <input
        type="hidden"
        name="id_mensaje_negociacion"
        value="<?php echo $negociacion["id_mensaje"]; ?>"
    >

    <button type="submit">
        🔴 Rechazar negociación
    </button>

</form>

<?php endif; ?>


<!-- RESPUESTAS RÁPIDAS DEL TÉCNICO -->

<?php if ($tipo === "tecnico"): ?>

<hr>

<h3>
    Respuestas rápidas
</h3>

<form method="POST" action="enviar.php">

    <input
        type="hidden"
        name="tipo_mensaje"
        value="presupuesto"
    >

    <input
        type="hidden"
        name="id_reparacion"
        value="<?php echo $id_reparacion; ?>"
    >

    <label>
        El presupuesto es:
    </label>

    <input
        type="number"
        name="dato"
        placeholder="45000"
        required
    >

    <button type="submit">
        Enviar
    </button>

</form>

<br>

<form method="POST" action="enviar.php">

    <input
        type="hidden"
        name="tipo_mensaje"
        value="error"
    >

    <input
        type="hidden"
        name="id_reparacion"
        value="<?php echo $id_reparacion; ?>"
    >

    <label>
        El error encontrado fue:
    </label>

    <input
        type="text"
        name="dato"
        placeholder="Fuente dañada"
        required
    >

    <button type="submit">
        Enviar
    </button>

</form>

<br>

<form method="POST" action="enviar.php">

    <input
        type="hidden"
        name="tipo_mensaje"
        value="fecha"
    >

    <input
        type="hidden"
        name="id_reparacion"
        value="<?php echo $id_reparacion; ?>"
    >

    <label>
        Estará listo para el:
    </label>

    <input
        type="date"
        name="dato"
        required
    >

    <button type="submit">
        Enviar
    </button>

</form>

<?php endif; ?>


<!-- CHAT LIBRE -->

<hr>

<h3>
    Escribir mensaje
</h3>

<form method="POST" action="enviar.php">

    <input
        type="hidden"
        name="tipo_mensaje"
        value="libre"
    >

    <input
        type="hidden"
        name="id_reparacion"
        value="<?php echo $id_reparacion; ?>"
    >

    <textarea
        name="dato"
        rows="4"
        cols="50"
        placeholder="Escribí tu mensaje..."
        required
    ></textarea>

    <br><br>

    <button type="submit">
        Enviar mensaje
    </button>

</form>

<br>

<a href="chat.php">
    ← Volver a mis chats
</a>

<br><br>

<?php if ($tipo === "cliente"): ?>

    <a href="../cliente.php">
        Volver al panel del cliente
    </a>

<?php else: ?>

    <a href="../tecnico.php">
        Volver al panel del técnico
    </a>

<?php endif; ?>

</body>

</html>