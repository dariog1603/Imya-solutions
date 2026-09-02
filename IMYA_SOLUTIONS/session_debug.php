<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

$ya_habia_salida = headers_sent($archivo, $linea);

session_start();

if (!isset($_SESSION["contador"])) {
    $_SESSION["contador"] = 0;
}
$_SESSION["contador"]++;

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Diagnóstico de sesión</title>
    <style>
        body { font-family: monospace; background: #111; color: #eee; padding: 30px; }
        h2 { color: #6FE0FF; }
        .ok { color: #6EE7A8; }
        .bad { color: #FF8A80; }
        pre { background: #1c1c22; padding: 14px; border-radius: 8px; }
    </style>
</head>
<body>

    <h2>Diagnóstico de sesión — IMYA SOLUTIONS</h2>

    <p>Recargá esta página varias veces (F5) y fijate qué cambia.</p>

    <h3>1) ¿Hubo salida antes de session_start()?</h3>
    <p class="<?php echo $ya_habia_salida ? 'bad' : 'ok'; ?>">
        <?php
        if ($ya_habia_salida) {
            echo "SÍ — en archivo: $archivo, línea: $linea. Esto rompe las cookies de sesión.";
        } else {
            echo "No, todo bien.";
        }
        ?>
    </p>

    <h3>2) session_id() actual</h3>
    <pre><?php echo session_id(); ?></pre>
    <p>⚠️ Si este valor CAMBIA cada vez que recargás, ahí está el problema: se está creando una sesión nueva en cada request.</p>

    <h3>3) Contador de recargas (guardado en la sesión)</h3>
    <pre><?php echo $_SESSION["contador"]; ?></pre>
    <p>⚠️ Si este número vuelve a 1 en cada recarga, la sesión no está persistiendo.</p>

    <h3>4) session.save_path</h3>
    <pre><?php
        $ruta = session_save_path();
        echo $ruta === "" ? "(vacío — usa el temporal del sistema)" : $ruta;
    ?></pre>

    <h3>5) ¿Esa carpeta es escribible por PHP?</h3>
    <p class="<?php
        $ruta_real = session_save_path() ?: sys_get_temp_dir();
        echo is_writable($ruta_real) ? 'ok' : 'bad';
    ?>">
        <?php
        echo is_writable($ruta_real) ? "Sí, puede escribir en: $ruta_real" : "NO puede escribir en: $ruta_real — este es el problema.";
        ?>
    </p>

    <h3>6) $_SESSION completo</h3>
    <pre><?php print_r($_SESSION); ?></pre>

    <h3>7) Cookies que llegaron en este request</h3>
    <pre><?php print_r($_COOKIE); ?></pre>

    <hr>
    <p><a href="cliente.php" style="color:#29B6F6;">Ir a cliente.php</a></p>

</body>
</html>
