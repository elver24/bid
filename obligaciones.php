<?php
require_once "auth.php";
require_once "conexion.php";
require_once "cargos_lib.php";
require_once "funciones.php";

$anioActual = (int) date("Y");

/* ---------- Datos ---------- */
$res = $conexion->query(
    "SELECT id, apellido_paterno, apellido_materno, nombres, fecha_ingreso
     FROM integrantes
     ORDER BY " . sql_orden_integrantes()
);
if (!$res) {
    die("Error al consultar integrantes.");
}

$integrantes = [];
while ($f = $res->fetch_assoc()) {
    $integrantes[(int) $f["id"]] = $f;
}

$res = $conexion->query("SELECT * FROM obligaciones");
if (!$res) {
    die("Falta la tabla 'obligaciones'. Ejecuta primero crear_tabla_obligaciones.sql en phpMyAdmin.");
}

$registros = [];
while ($f = $res->fetch_assoc()) {
    $registros[(int) $f["integrante_id"]][(int) $f["anio"]] = $f;
}

/* ---------- Filtros ---------- */
$fAnio = $_GET["anio"] ?? (string) $anioActual;
$todosAnios = ($fAnio === "todos");
$anioSel = (int) $fAnio;
$fInt = (int) ($_GET["integrante"] ?? 0);
$fTipo = trim($_GET["tipo"] ?? "");
$fEstado = $_GET["estado"] ?? "todos";
if (!in_array($fEstado, ["todos", "cumplido", "pendiente"], true)) {
    $fEstado = "todos";
}

/* Años disponibles para el selector: los que tienen registros + el actual */
$aniosActivos = [$anioActual];
foreach ($registros as $porAnio) {
    foreach (array_keys($porAnio) as $a) {
        $aniosActivos[] = $a;
    }
}
$aniosActivos = array_unique($aniosActivos);
rsort($aniosActivos);

/* ---------- Construir filas (persona x año) ---------- */
$base = [];

foreach ($integrantes as $id => $p) {
    if ($fInt > 0 && $id !== $fInt) {
        continue;
    }

    $propios = $registros[$id] ?? [];

    foreach (anios_de($p, $propios, $anioActual) as $anio) {
        if (!$todosAnios && $anio !== $anioSel) {
            continue;
        }

        $ob = $propios[$anio] ?? null;

        if ($fTipo !== "" && (!$ob || $ob["tipo"] !== $fTipo)) {
            continue;
        }

        $base[] = [
            "p"    => $p,
            "anio" => $anio,
            "ob"   => $ob,
            "ok"   => ($ob && (int) $ob["cumplido"] === 1)
        ];
    }
}

/* Totales (antes de filtrar por estado) y totales por año */
$total = count($base);
$cumplidos = 0;
$porAnioStats = [];

foreach ($base as $fila) {
    $a = $fila["anio"];
    $porAnioStats[$a] = $porAnioStats[$a] ?? ["ok" => 0, "tot" => 0];
    $porAnioStats[$a]["tot"]++;
    if ($fila["ok"]) {
        $cumplidos++;
        $porAnioStats[$a]["ok"]++;
    }
}

$pendientes = $total - $cumplidos;
$porcentaje = $total > 0 ? round($cumplidos * 100 / $total) : 0;

/* Filtro por estado y agrupación por año */
$grupos = [];
foreach ($base as $fila) {
    if ($fEstado === "cumplido" && !$fila["ok"]) continue;
    if ($fEstado === "pendiente" && $fila["ok"]) continue;
    $grupos[$fila["anio"]][] = $fila;
}
krsort($grupos);

function url_con($cambios) {
    $q = array_merge($_GET, $cambios);
    unset($q["ok"]);
    return "obligaciones.php?" . http_build_query($q);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Obligaciones</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>

<div class="pagina pagina-ancha">

    <a href="registrar.php" class="volver">← Volver a integrantes</a>

    <div class="cabecera-modulo">
        <h1>Obligaciones</h1>
        <a href="obligacion_form.php" class="nuevo">+ Nueva obligación</a>
    </div>

    <?php if (isset($_GET["ok"])) { ?>
        <div class="mensaje-exito">✔ Obligación guardada correctamente.</div>
    <?php } ?>

    <!-- Resumen -->
    <div class="stats">
        <div class="stat">
            <span>Total</span>
            <strong><?php echo $total; ?></strong>
        </div>
        <div class="stat stat-verde">
            <span>✔ Cumplidos</span>
            <strong><?php echo $cumplidos; ?></strong>
        </div>
        <div class="stat stat-rojo">
            <span>✘ Pendientes</span>
            <strong><?php echo $pendientes; ?></strong>
        </div>
        <div class="stat">
            <span>Cumplimiento</span>
            <strong><?php echo $porcentaje; ?>%</strong>
            <div class="barra"><div style="width:<?php echo $porcentaje; ?>%"></div></div>
        </div>
    </div>

    <!-- Filtros -->
    <form method="GET" action="obligaciones.php" class="filtros" id="filtros">
        <input type="hidden" name="estado" value="<?php echo limpiar($fEstado); ?>">

        <div>
            <label>Año</label>
            <select name="anio">
                <option value="todos" <?php echo $todosAnios ? "selected" : ""; ?>>Todos los años</option>
                <?php foreach ($aniosActivos as $a) { ?>
                    <option value="<?php echo $a; ?>" <?php echo (!$todosAnios && $a === $anioSel) ? "selected" : ""; ?>>
                        <?php echo $a; ?>
                    </option>
                <?php } ?>
            </select>
        </div>

        <div>
            <label>Integrante</label>
            <select name="integrante">
                <option value="0">Todos los integrantes</option>
                <?php foreach ($integrantes as $id => $p) { ?>
                    <option value="<?php echo $id; ?>" <?php echo ($id === $fInt) ? "selected" : ""; ?>>
                        <?php echo limpiar(nombre_completo($p)); ?>
                    </option>
                <?php } ?>
            </select>
        </div>

        <div>
            <label>Tipo de aporte</label>
            <select name="tipo">
                <option value="">Todos</option>
                <?php foreach (TIPOS as $t) { ?>
                    <option value="<?php echo limpiar($t); ?>" <?php echo ($t === $fTipo) ? "selected" : ""; ?>>
                        <?php echo limpiar($t); ?>
                    </option>
                <?php } ?>
            </select>
        </div>
    </form>

    <!-- Estado -->
    <div class="pills">
        <a class="pill <?php echo $fEstado === "todos" ? "activo" : ""; ?>"
           href="<?php echo limpiar(url_con(["estado" => "todos"])); ?>">
            Todos (<?php echo $total; ?>)
        </a>
        <a class="pill pill-verde <?php echo $fEstado === "cumplido" ? "activo" : ""; ?>"
           href="<?php echo limpiar(url_con(["estado" => "cumplido"])); ?>">
            ✔ Ya pusieron (<?php echo $cumplidos; ?>)
        </a>
        <a class="pill pill-rojo <?php echo $fEstado === "pendiente" ? "activo" : ""; ?>"
           href="<?php echo limpiar(url_con(["estado" => "pendiente"])); ?>">
            ✘ Falta poner (<?php echo $pendientes; ?>)
        </a>
        <a class="pill" href="obligaciones.php">Limpiar filtros</a>
    </div>

    <!-- Lista agrupada por año -->
    <?php if (empty($grupos)) { ?>
        <div class="vacio">No hay obligaciones con los filtros seleccionados.</div>
    <?php } ?>

    <?php foreach ($grupos as $anio => $filas) { ?>
        <section class="grupo-anio">
            <h2>
                <?php echo (int) $anio; ?>
                <small>
                    <?php echo $porAnioStats[$anio]["ok"]; ?> de
                    <?php echo $porAnioStats[$anio]["tot"]; ?> cumplidos
                </small>
            </h2>

            <?php foreach ($filas as $fila) {
                $ob = $fila["ob"];
                $enlace = $ob
                    ? "obligacion_form.php?id=" . (int) $ob["id"]
                    : "obligacion_form.php?integrante=" . (int) $fila["p"]["id"] . "&anio=" . (int) $anio;
            ?>
                <div class="fila">
                    <div class="estado <?php echo $fila["ok"] ? "ok" : "falta"; ?>">
                        <?php echo $fila["ok"] ? "✔" : "✘"; ?>
                    </div>

                    <div class="fila-info">
                        <strong><?php echo limpiar(nombre_completo($fila["p"])); ?></strong>
                        <small><?php echo detalle_obligacion($ob); ?></small>
                    </div>

                    <span class="estado-texto <?php echo $fila["ok"] ? "ok" : "falta"; ?>">
                        <?php echo $fila["ok"] ? "Cumplido" : "Pendiente"; ?>
                    </span>

                    <a class="editar-link" href="<?php echo limpiar($enlace); ?>">
                        <?php echo $ob ? "Editar" : "Registrar"; ?>
                    </a>
                </div>
            <?php } ?>
        </section>
    <?php } ?>

</div>

<script>
document.querySelectorAll("#filtros select").forEach(s =>
    s.addEventListener("change", () => document.getElementById("filtros").submit())
);
</script>

</body>
</html>
