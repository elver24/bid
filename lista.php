<?php
require_once "auth.php";
require_once "conexion.php";
require_once "cargos_lib.php";

$sql = "SELECT id, apellido_paterno, apellido_materno, nombres, dni
        FROM integrantes
        ORDER BY " . sql_orden_integrantes();

$resultado = $conexion->query($sql);

if (!$resultado) {
    die("Error al consultar integrantes.");
}

function limpiar($dato) {
    return htmlspecialchars($dato ?? "", ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lista de Integrantes</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>

<div class="pagina">

    <a href="index.php" class="volver">← Volver al inicio</a>

    <h1>Lista de Integrantes</h1>
    <span class="solo-lectura">Solo consulta</span>

    <input type="text" id="buscador"
           placeholder="Buscar por apellidos, nombres o DNI...">

    <p>Total de integrantes:
        <strong><?php echo $resultado->num_rows; ?></strong>
    </p>

    <div class="lista" id="lista">

        <?php while ($persona = $resultado->fetch_assoc()) { ?>

            <a class="persona"
               href="ver.php?id=<?php echo (int) $persona['id']; ?>">

                <div class="avatar">
                    <?php echo limpiar(mb_strtoupper(mb_substr($persona['nombres'], 0, 1))); ?>
                </div>

                <div>
                    <strong>
                        <?php echo limpiar(
                            $persona['apellido_paterno'] . " " .
                            $persona['apellido_materno'] . ", " .
                            $persona['nombres']
                        ); ?>
                    </strong>

                    <small>
                        <?php echo etiqueta_cargo(cargo_de($persona)); ?>
                        DNI: <?php echo limpiar($persona['dni'] ?: "Sin registrar"); ?>
                    </small>
                </div>

                <span class="flecha">›</span>

            </a>

        <?php } ?>

    </div>

</div>

<script>
const buscador = document.getElementById("buscador");

buscador.addEventListener("input", function() {
    const texto = this.value.toLowerCase();

    document.querySelectorAll(".persona").forEach(persona => {
        persona.style.display =
            persona.textContent.toLowerCase().includes(texto)
            ? "flex" : "none";
    });
});
</script>

</body>
</html>
