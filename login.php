<?php
define("SIN_LOGIN", true);
require_once "auth.php";
require_once "config_acceso.php";

if (!empty($_SESSION["autenticado"])) {
    header("Location: index.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (time() < (int) ($_SESSION["bloqueo_hasta"] ?? 0)) {
        $error = "Demasiados intentos fallidos. Espera 5 minutos e inténtalo de nuevo.";
    } else {
        $usuario = trim($_POST["usuario"] ?? "");
        $clave = $_POST["clave"] ?? "";

        $okUsuario = hash_equals(ACCESO_USUARIO, $usuario);
        $okClave = password_verify($clave, ACCESO_HASH);

        if ($okUsuario && $okClave) {
            session_regenerate_id(true);
            $_SESSION["autenticado"] = true;
            $_SESSION["ultimo"] = time();
            unset($_SESSION["intentos"], $_SESSION["bloqueo_hasta"]);
            header("Location: index.php");
            exit;
        }

        $_SESSION["intentos"] = (int) ($_SESSION["intentos"] ?? 0) + 1;

        if ($_SESSION["intentos"] >= 5) {
            $_SESSION["bloqueo_hasta"] = time() + 300;
            $_SESSION["intentos"] = 0;
        }

        sleep(1);
        $error = "Usuario o contraseña incorrectos.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>

<div class="pagina login">

    <h1>🔒 Sistema de Gestión</h1>
    <p>Ingrese sus credenciales para continuar</p>

    <?php if ($error !== "") { ?>
        <div class="mensaje-error"><?php echo htmlspecialchars($error, ENT_QUOTES, "UTF-8"); ?></div>
    <?php } ?>

    <form method="POST" action="login.php">

        <label>Usuario</label>
        <input type="text" name="usuario" autocomplete="username" required autofocus>

        <label>Contraseña</label>
        <input type="password" name="clave" autocomplete="current-password" required>

        <button type="submit" class="guardar">Ingresar</button>

    </form>

</div>

</body>
</html>
