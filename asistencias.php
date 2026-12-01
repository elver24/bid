<?php
require_once "auth.php";
require_once "conexion.php";
require_once "funciones.php";
require_once "asistencias_lib.php";

$anioActual = (int) date("Y");

$res = $conexion->query(
    "SELECT r.id, r.fecha, r.titulo, r.tipo,
            COALESCE(SUM(a.estado = 'presente'), 0) AS presentes,
            COALESCE(SUM(a.estado = 'tardanza'), 0) AS tardanzas,
            COALESCE(SUM(a.estado = 'falta'), 0)    AS faltas,
            COALESCE(SUM(a.estado = 'permiso'), 0)  AS permisos
     FROM reuniones r
     LEFT JOIN asistencias a ON a.reunion_id = r.id
     GROUP BY r.id, r.fecha, r.titulo, r.tipo
     ORDER BY r.fecha DESC, r.id DESC
     LIMIT 30"
);

if (!$res) {
    die("Faltan las tablas de asistencias. Ejecuta primero crear_tablas_asistencias.sql en phpMyAdmin.");
}

$reuniones = [];
while ($f = $res->fetch_assoc()) {
    $reuniones[] = $f;
}

$r2 = $conexion->query("SELECT COUNT(*) AS n FROM reuniones WHERE YEAR(fecha) = " . $anioActual);
$nAnio = $r2 ? (int) $r2->fetch_assoc()["n"] : 0;

$ultima = $reuniones[0] ?? null;
$pctUltima = $ultima
    ? asist_porcentaje((int) $ultima["presentes"], (int) $ultima["tardanzas"], (int) $ultima["faltas"])
    : null;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asistencias</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>

<div class="pagina pagina-ancha">

    <a href="index.php" class="volver">← Volver al inicio</a>

    <div class="cabecera-modulo">
        <h1>Asistencias</h1>
        <a href="reunion_form.php" class="nuevo">+ Nueva reunión</a>
    </div>

    <div class="acciones" style="margin-top:15px">
        <a href="historico_asistencias.php" class="btn-sec">📊 Ver histórico de asistencias</a>
    </div>

    <?php if (isset($_GET["ok"])) { ?>
        <div class="mensaje-exito">✔ Reunión guardada correctamente.</div>
    <?php } ?>
    <?php if (isset($_GET["eliminada"])) { ?>
        <div class="mensaje-exito">✔ Reunión eliminada.</div>
    <?php } ?>

    <div class="stats">
        <div class="stat">
            <span>Reuniones en <?php echo $anioActual; ?></span>
            <strong><?php echo $nAnio; ?></strong>
        </div>
        <div class="stat">
            <span>Última reunión</span>
            <strong style="font-size:20px"><?php echo $ultima ? asist_fecha($ultima["fecha"]) : "—"; ?></strong>
        </div>
        <div class="stat stat-verde">
            <span>Asistencia de la última</span>
            <strong><?php echo $pctUltima === null ? "—" : $pctUltima . "%"; ?></strong>
        </div>
    </div>

    <h3>Últimas reuniones</h3>

    <?php if (empty($reuniones)) { ?>
        <div class="vacio">Aún no hay reuniones registradas. Usa «+ Nueva reunión» para empezar.</div>
    <?php } ?>

    <?php foreach ($reuniones as $r) {
        $pct = asist_porcentaje((int) $r["presentes"], (int) $r["tardanzas"], (int) $r["faltas"]);
    ?>
        <div class="fila">
            <div class="fecha-badge"><?php echo asist_fecha($r["fecha"]); ?></div>

            <div class="fila-info">
                <strong><?php echo limpiar(asist_titulo($r)); ?></strong>
                <small>
                    <span class="etiqueta"><?php echo limpiar($r["tipo"]); ?></span>
                    <span class="chip-as as-presente"><?php echo (int) $r["presentes"]; ?> P</span>
                    <span class="chip-as as-tardanza"><?php echo (int) $r["tardanzas"]; ?> T</span>
                    <span class="chip-as as-falta"><?php echo (int) $r["faltas"]; ?> F</span>
                    <span class="chip-as as-permiso"><?php echo (int) $r["permisos"]; ?> Pm</span>
                </small>
            </div>

            <span class="estado-texto <?php echo asist_clase_pct($pct); ?>">
                <?php echo $pct === null ? "—" : $pct . "%"; ?>
            </span>

            <a class="editar-link" href="reunion_form.php?id=<?php echo (int) $r["id"]; ?>">Abrir / editar</a>
        </div>
    <?php } ?>

    <?php if (count($reuniones) >= 30) { ?>
        <p class="subtitulo">Se muestran las 30 más recientes. El histórico tiene todas.</p>
    <?php } ?>

</div>

</body>
</html>
