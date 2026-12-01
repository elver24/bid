<?php
require_once "auth.php";
require_once "conexion.php";
require_once "funciones.php";
require_once "memorandums_lib.php";

$id = (int) ($_GET["id"] ?? 0);

$stmt = $conexion->prepare(
    "SELECT id, apellido_paterno, apellido_materno, nombres
     FROM integrantes WHERE id = ?"
);
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    die("Integrante no encontrado.");
}
$p = $res->fetch_assoc();
$stmt->close();

$stmt = $conexion->prepare(
    "SELECT * FROM memorandums
     WHERE integrante_id = ?
     ORDER BY fecha DESC, creado DESC, id DESC"
);
if (!$stmt) {
    die("Falta la tabla 'memorandums'. Ejecuta primero crear_tabla_memorandums.sql en phpMyAdmin.");
}
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();

$docs = [];
while ($f = $res->fetch_assoc()) {
    $docs[] = $f;
}

$error = $_SESSION["memo_error"] ?? "";
unset($_SESSION["memo_error"]);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Memorándums del integrante</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>

<div class="pagina">

    <a href="ver.php?id=<?php echo $id; ?>" class="volver">← Volver a la ficha</a>

    <h1><?php echo limpiar(nombre_completo($p)); ?></h1>
    <p class="subtitulo">
        Memorándums y documentos ·
        <?php echo count($docs); ?> <?php echo count($docs) === 1 ? "documento" : "documentos"; ?>
    </p>

    <?php if (isset($_GET["ok"])) { ?>
        <div class="mensaje-exito">✔ Documento subido correctamente.</div>
    <?php } ?>

    <?php if (isset($_GET["eliminado"])) { ?>
        <div class="mensaje-exito">✔ Documento eliminado.</div>
    <?php } ?>

    <?php if ($error !== "") { ?>
        <div class="mensaje-error"><?php echo limpiar($error); ?></div>
    <?php } ?>

    <!-- Subir -->
    <details class="selector-edicion" <?php echo ($error !== "" || empty($docs)) ? "open" : ""; ?>>
        <summary>➕ Subir un memorándum</summary>

        <form action="guardar_memorandum.php?id=<?php echo $id; ?>" method="POST"
              enctype="multipart/form-data" id="form-memo">

            <input type="hidden" name="integrante_id" value="<?php echo $id; ?>">

            <label>Título o asunto (opcional)</label>
            <input type="text" name="titulo" maxlength="150"
                   placeholder="Ejemplo: Memorándum N.º 012-2026">

            <label>Fecha del documento (opcional)</label>
            <input type="date" name="fecha">

            <label>Archivo (PDF, JPG, PNG o WebP · máximo 5 MB)</label>
            <input type="file" name="archivo" id="archivo" required
                   accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/*">
            <p class="aviso-archivo" id="aviso-archivo">
                Las fotos se reducen automáticamente antes de subirlas.
            </p>

            <button type="submit" class="guardar" id="btn-subir">Subir documento</button>
        </form>
    </details>

    <!-- Lista -->
    <?php if (empty($docs)) { ?>
        <div class="vacio">Este integrante aún no tiene documentos subidos.</div>
    <?php } ?>

    <?php foreach ($docs as $d) {
        $esPdf = ($d["tipo"] === "application/pdf");
        $titulo = ($d["titulo"] !== null && $d["titulo"] !== "") ? $d["titulo"] : $d["nombre_original"];

        $partes = [];
        if (!empty($d["fecha"])) {
            $partes[] = date("d/m/Y", strtotime($d["fecha"]));
        }
        $partes[] = peso_legible($d["tamanio"]);
        $partes[] = "Subido el " . date("d/m/Y", strtotime($d["creado"]));
    ?>
        <div class="fila">
            <div class="estado memo-icono"><?php echo $esPdf ? "📄" : "🖼️"; ?></div>

            <div class="fila-info">
                <strong><?php echo limpiar($titulo); ?></strong>
                <small>
                    <span class="etiqueta"><?php echo $esPdf ? "PDF" : "Imagen"; ?></span>
                    <?php echo limpiar(implode(" · ", $partes)); ?>
                </small>
            </div>

            <div class="fila-acciones">
                <a class="editar-link" target="_blank" rel="noopener"
                   href="descargar_memorandum.php?id=<?php echo (int) $d["id"]; ?>">Ver</a>

                <a class="editar-link"
                   href="descargar_memorandum.php?id=<?php echo (int) $d["id"]; ?>&modo=bajar">Descargar</a>

                <form action="eliminar_memorandum.php" method="POST" class="form-inline"
                      onsubmit="return confirm('¿Eliminar este documento? Esta acción no se puede deshacer.');">
                    <input type="hidden" name="id" value="<?php echo (int) $d["id"]; ?>">
                    <button type="submit" class="btn-eliminar">Eliminar</button>
                </form>
            </div>
        </div>
    <?php } ?>

</div>

<script>
const MAX_LADO = 1600;      /* píxeles del lado más largo */
const CALIDAD = 0.72;       /* calidad JPG */
const MAX_BYTES = <?php echo (int) MEMO_MAX_BYTES; ?>;

const inputArchivo = document.getElementById("archivo");
const aviso = document.getElementById("aviso-archivo");
const botonSubir = document.getElementById("btn-subir");

function peso(bytes) {
    return bytes >= 1048576
        ? (bytes / 1048576).toFixed(1) + " MB"
        : Math.max(1, Math.round(bytes / 1024)) + " KB";
}

function cargarImagen(file) {
    return new Promise((resolve, reject) => {
        const url = URL.createObjectURL(file);
        const img = new Image();
        img.onload = () => { URL.revokeObjectURL(url); resolve(img); };
        img.onerror = () => { URL.revokeObjectURL(url); reject(new Error("imagen")); };
        img.src = url;
    });
}

async function reducirImagen(file) {
    let origen;
    try {
        origen = await createImageBitmap(file, { imageOrientation: "from-image" });
    } catch (e) {
        origen = await cargarImagen(file);
    }

    const ancho = origen.width, alto = origen.height;
    const escala = Math.min(1, MAX_LADO / Math.max(ancho, alto));

    const canvas = document.createElement("canvas");
    canvas.width = Math.round(ancho * escala);
    canvas.height = Math.round(alto * escala);

    const ctx = canvas.getContext("2d");
    ctx.fillStyle = "#ffffff";           /* fondo blanco (por si era PNG transparente) */
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    ctx.drawImage(origen, 0, 0, canvas.width, canvas.height);

    const blob = await new Promise(r => canvas.toBlob(r, "image/jpeg", CALIDAD));
    if (!blob) return null;

    const base = file.name.replace(/\.[^.]+$/, "") || "foto";
    return new File([blob], base + ".jpg", { type: "image/jpeg" });
}

inputArchivo.addEventListener("change", async function () {
    const file = this.files[0];
    aviso.textContent = "";
    if (!file) return;

    if (!file.type.startsWith("image/")) {
        aviso.textContent = "Tamaño: " + peso(file.size);
        return;
    }

    botonSubir.disabled = true;
    aviso.textContent = "Optimizando imagen…";

    try {
        const reducido = await reducirImagen(file);

        if (reducido && reducido.size < file.size) {
            const dt = new DataTransfer();
            dt.items.add(reducido);
            inputArchivo.files = dt.files;
            aviso.textContent = "Imagen optimizada: " + peso(file.size) + " → " + peso(reducido.size);
        } else {
            aviso.textContent = "Tamaño: " + peso(file.size);
        }
    } catch (e) {
        aviso.textContent = "No se pudo optimizar; se subirá el original (" + peso(file.size) + ").";
    }

    botonSubir.disabled = false;
});

document.getElementById("form-memo").addEventListener("submit", function (e) {
    const file = inputArchivo.files[0];
    if (file && file.size > MAX_BYTES) {
        e.preventDefault();
        alert("El archivo pesa " + peso(file.size) + " y el máximo es " + peso(MAX_BYTES) + ".");
    }
});
</script>

</body>
</html>
