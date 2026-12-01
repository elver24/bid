<?php require_once "auth.php"; ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Gestión</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>

    <main class="contenedor">
        <a href="logout.php" class="salir">Cerrar sesión</a>

        <h1>Sistema de Gestión</h1>
        <p>Seleccione el módulo al que desea ingresar</p>

        <div class="menu">
            <a href="registrar.php" class="boton boton-azul">
                <span>👥</span>
                <strong>INTEGRANTES</strong>
                <small>Registrar un nuevo integrante</small>
            </a>

            <a href="lista.php" class="boton boton-morado">
                <span>🗂️</span>
                <strong>LISTA DE INTEGRANTES</strong>
                <small>Solo consulta, sin modificar</small>
            </a>

                        <a href="obligaciones.php" class="boton boton-naranja">
                <span>🍻</span>
                <strong>OBLIGACIONES</strong>
                <small>Control anual de aportes por integrante</small>
            </a>

            <a href="asistencias.php" class="boton boton-verde">
                <span>📋</span>
                <strong>ASISTENCIAS</strong>
                <small>Registro y control de asistencias</small>
            </a>
        </div>
    </main>

</body>
</html>
