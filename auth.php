<?php
/* Protección de acceso. Se incluye al inicio de cada página.
   login.php y logout.php definen SIN_LOGIN antes de incluirlo. */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        "lifetime" => 0,
        "path"     => "/",
        "httponly" => true,
        "samesite" => "Lax",
        "secure"   => !empty($_SERVER["HTTPS"])
    ]);
    session_start();
}

if (!defined("SIN_LOGIN")) {
    $vigente = !empty($_SESSION["autenticado"])
        && (time() - (int) ($_SESSION["ultimo"] ?? 0)) <= 7200; /* 2 h de inactividad */

    if (!$vigente) {
        $_SESSION = [];
        header("Location: login.php");
        exit;
    }

    $_SESSION["ultimo"] = time();

    /* Evita que el navegador muestre datos al volver atrás tras cerrar sesión */
    header("Cache-Control: no-store, no-cache, must-revalidate");
}
