<?php
require_once "auth.php";
require_once "conexion.php";
require_once "cargos_lib.php";
require_once "funciones.php";
require_once "asistencias_lib.php";

$anioActual = (int) date("Y");

/* ---------- Años disponibles ---------- */
$res = $conexion->query("SELECT DISTINCT YEAR(fecha) AS a FROM reuniones ORDER BY a DESC");
if (!$res) {
    die("Faltan las tablas de asistencias. Ejecuta primero crear_tablas_asistencias.sql en phpMyAdmin.");
}

$anios = [$anioActual];
while ($f = $res->fetch_assoc()) {
    $anios[] = (int) $f["a"];
}
$anios = array_unique($anios);
rsort($anios);

$fAnio = $_GET["anio"] ?? (string) $anioActual;
$todos = ($fAnio === "todos");
$anioSel = (int) $fAnio;

/* ---------- Reuniones (columnas) ---------- */
if ($todos) {
    $res = $conexion->query("SELECT id, fecha, titulo, tipo FROM reuniones ORDER BY fecha, id");
} else {
    $desde = sprintf("%04d-01-01", $anioSel);
    $hasta = sprintf("%04d-12-31", $anioSel);
    $stmt = $conexion->prepare(
        "SELECT id, fecha, titulo, tipo FROM reuniones
         WHERE fecha BETWEEN ? AND ? ORDER BY fecha, id"
    );
    $stmt->bind_param("ss", $desde, $hasta);
    $stmt->execute();
    $res = $stmt->get_result();
}

$reuniones = [];
while ($f = $res->fetch_assoc()) {
    $reuniones[(int) $f["id"]] = $f;
}

/* ---------- Asistencias ---------- */
$matriz = [];   /* [integrante][reunion] = estado */
if (!empty($reuniones)) {
    $ids = implode(",", array_map("intval", array_keys($reuniones)));
    $res = $conexion->query(
        "SELECT reunion_id, integrante_id, estado FROM asistencias WHERE reunion_id IN ($ids)"
    );
    while ($f = $res->fetch_assoc()) {
        $matriz[(int) $f["integrante_id"]][(int) $f["reunion_id"]] = $f["estado"];
    }
}

/* ---------- Integrantes (filas) ---------- */
$res = $conexion->query(
    "SELECT id, apellido_paterno, apellido_materno, nombres, fecha_ingreso
     FROM integrantes
     ORDER BY " . sql_orden_integrantes()
);

$filas = [];
$totReunion = [];   /* por reunión: p, t, f, pm */
foreach ($reuniones as $rid => $_) {
    $totReunion[$rid] = ["presente" => 0, "tardanza" => 0, "falta" => 0, "permiso" => 0];
}

while ($p = $res->fetch_assoc()) {
    $pid = (int) $p["id"];
    $propias = $matriz[$pid] ?? [];

    /* Quien ingresó después del período y no tiene registros, no aparece */
    $ing = anio_ingreso($p, $anioActual);
    if (!$todos && empty($propias) && $ing !== null && $ing > $anioSel) {
        continue;
    }

    $c = ["presente" => 0, "tardanza" => 0, "falta" => 0, "permiso" => 0];
    foreach ($propias as $rid => $estado) {
        if (isset($c[$estado])) {
            $c[$estado]++;
            $totReunion[$rid][$estado]++;
        }
    }

    $filas[] = [
        "p" => $p,
        "est" => $propias,
        "c" => $c,
        "pct" => asist_porcentaje($c["presente"], $c["tardanza"], $c["falta"])
    ];
}

/* ---------- Exportar a CSV (se abre en Excel) ---------- */
if (isset($_GET["exportar"])) {
    $nombreArchivo = "asistencias_" . ($todos ? "todos" : $anioSel) . ".csv";

    if (ob_get_level()) {
        ob_end_clean();
    }
    header("Content-Type: text/csv; charset=utf-8");
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');

    echo "\xEF\xBB\xBF";   /* para que Excel respete las tildes y la ñ */
    $out = fopen("php://output", "w");

    $cab = ["N.º", "Apellidos y nombres"];
    foreach ($reuniones as $r) {
        $cab[] = asist_fecha($r["fecha"]);
    }
    array_push($cab, "Presentes", "Tardanzas", "Faltas", "Permisos", "% Asistencia");
    fputcsv($out, $cab);

    $n = 0;
    foreach ($filas as $fila) {
        $n++;
        $linea = [$n, nombre_completo($fila["p"])];
        foreach ($reuniones as $rid => $_) {
            $e = $fila["est"][$rid] ?? null;
            $linea[] = $e ? ASIST_ESTADOS[$e]["corto"] : "-";
        }
        $linea[] = $fila["c"]["presente"];
        $linea[] = $fila["c"]["tardanza"];
        $linea[] = $fila["c"]["falta"];
        $linea[] = $fila["c"]["permiso"];
        $linea[] = $fila["pct"] === null ? "" : $fila["pct"] . "%";
        fputcsv($out, $linea);
    }

    fclose($out);
    exit;
}

function url_anio($a) {
    return "historico_asistencias.php?anio=" . urlencode((string) $a);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Histórico de asistencias</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>

<div class="pagina pagina-xl">

    <a href="asistencias.php" class="volver">← Volver a asistencias</a>

    <div class="cabecera-modulo">
        <h1>Histórico de asistencias</h1>
        <a href="reunion_form.php" class="nuevo">+ Nueva reunión</a>
    </div>

    <p class="subtitulo">
        <?php echo count($reuniones); ?> <?php echo count($reuniones) === 1 ? "reunión" : "reuniones"; ?>
        · <?php echo count($filas); ?> integrantes
        · Toca una fecha para editar esa reunión y un nombre para ver su historial.
    </p>

    <div class="pills">
        <?php foreach ($anios as $a) { ?>
            <a class="pill <?php echo (!$todos && $a === $anioSel) ? "activo" : ""; ?>"
               href="<?php echo limpiar(url_anio($a)); ?>"><?php echo $a; ?></a>
        <?php } ?>
        <a class="pill <?php echo $todos ? "activo" : ""; ?>"
           href="<?php echo limpiar(url_anio("todos")); ?>">Todos los años</a>

        <?php if (!empty($reuniones)) { ?>
            <a class="pill" href="<?php echo limpiar(url_anio($todos ? "todos" : $anioSel) . "&exportar=1"); ?>">⬇ Exportar a Excel</a>
        <?php } ?>
    </div>

    <div class="leyenda">
        <span class="chip-as as-presente">P Presente</span>
        <span class="chip-as as-tardanza">T Tardanza</span>
        <span class="chip-as as-falta">F Falta</span>
        <span class="chip-as as-permiso">Pm Permiso</span>
        <span class="leyenda-nota">El % cuenta presentes y tardanzas; los permisos no se descuentan.</span>
    </div>

    <?php if (empty($reuniones)) { ?>
        <div class="vacio">No hay reuniones registradas en este período.</div>
    <?php } else { ?>

        <input type="text" id="buscador" placeholder="Buscar integrante...">

        <div class="tabla-scroll">
            <table class="matriz" id="matriz">
                <thead>
                    <tr>
                        <th class="col-n">N.º</th>
                        <th class="col-nombre">Apellidos y nombres</th>

                        <?php foreach ($reuniones as $rid => $r) { ?>
                            <th class="col-fecha">
                                <a href="reunion_form.php?id=<?php echo (int) $rid; ?>"
                                   title="<?php echo limpiar(asist_titulo($r) . " · " . $r["tipo"]); ?>">
                                    <?php echo date("d/m", strtotime($r["fecha"])); ?>
                                    <small><?php echo date("Y", strtotime($r["fecha"])); ?></small>
                                </a>
                            </th>
                        <?php } ?>

                        <th class="col-tot">P</th>
                        <th class="col-tot">T</th>
                        <th class="col-tot">F</th>
                        <th class="col-tot">Pm</th>
                        <th class="col-tot">%</th>
                    </tr>
                </thead>

                <tbody>
                    <?php $n = 0; foreach ($filas as $fila) { $n++; ?>
                        <tr>
                            <td class="col-n"><?php echo $n; ?></td>
                            <td class="col-nombre">
                                <a href="asistencias_integrante.php?id=<?php echo (int) $fila["p"]["id"]; ?>">
                                    <?php echo limpiar(nombre_completo($fila["p"])); ?>
                                </a>
                            </td>

                            <?php foreach ($reuniones as $rid => $_) {
                                $e = $fila["est"][$rid] ?? null; ?>
                                <td class="c">
                                    <?php if ($e && isset(ASIST_ESTADOS[$e])) { ?>
                                        <span class="chip-as as-<?php echo $e; ?>"><?php echo ASIST_ESTADOS[$e]["corto"]; ?></span>
                                    <?php } else { ?>
                                        <span class="sin-dato">–</span>
                                    <?php } ?>
                                </td>
                            <?php } ?>

                            <td class="col-tot"><?php echo $fila["c"]["presente"]; ?></td>
                            <td class="col-tot"><?php echo $fila["c"]["tardanza"]; ?></td>
                            <td class="col-tot"><?php echo $fila["c"]["falta"]; ?></td>
                            <td class="col-tot"><?php echo $fila["c"]["permiso"]; ?></td>
                            <td class="col-tot <?php echo asist_clase_pct($fila["pct"]); ?>">
                                <?php echo $fila["pct"] === null ? "–" : $fila["pct"] . "%"; ?>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>

                <tfoot>
                    <tr>
                        <td class="col-n"></td>
                        <td class="col-nombre">Asistencia de la reunión</td>
                        <?php foreach ($reuniones as $rid => $_) {
                            $t = $totReunion[$rid];
                            $pct = asist_porcentaje($t["presente"], $t["tardanza"], $t["falta"]); ?>
                            <td class="c <?php echo asist_clase_pct($pct); ?>">
                                <?php echo $pct === null ? "–" : $pct . "%"; ?>
                            </td>
                        <?php } ?>
                        <td colspan="5"></td>
                    </tr>
                </tfoot>
            </table>
        </div>

    <?php } ?>

</div>

<script>
const buscador = document.getElementById("buscador");
if (buscador) {
    buscador.addEventListener("input", function () {
        const texto = this.value.toLowerCase();
        document.querySelectorAll("#matriz tbody tr").forEach(tr => {
            const nombre = tr.querySelector(".col-nombre").textContent.toLowerCase();
            tr.style.display = nombre.includes(texto) ? "" : "none";
        });
    });
}
</script>

</body>
</html>
