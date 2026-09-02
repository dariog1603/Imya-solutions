<?php

require_once "conexion.php";

$hash = password_hash("123456", PASSWORD_DEFAULT);

$sql1 = "UPDATE Cliente SET password = '$hash' WHERE id_cliente = 1";
$sql2 = "UPDATE Tecnico SET password = '$hash' WHERE id_tecnico = 1";
$sql3 = "UPDATE Administrador SET password = '$hash' WHERE id_administrador = 1";

if (
    $conexion->query($sql1) &&
    $conexion->query($sql2) &&
    $conexion->query($sql3)
) {
    echo "USUARIOS CONFIGURADOS CORRECTAMENTE";
} else {
    echo "ERROR: " . $conexion->error;
}

?>