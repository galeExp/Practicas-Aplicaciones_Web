<?php
// Registra una entrada (compra) o salida (venta) de un artículo
session_start();
if (!isset($_SESSION["id"])) {
    header("Location: index.php");
    exit();
}

require "conexion.php";
$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $articulo = filter_input(INPUT_POST, "articulo", FILTER_VALIDATE_INT);
    $operacion = $_POST["operacion"] ?? "";
    $cantidad = filter_input(INPUT_POST, "cantidad", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);

    if (!$articulo || !$cantidad || !in_array($operacion, ["compra", "venta"])) {
        $mensaje = "Selecciona un artículo, una operación (compra o venta) y una cantidad mayor a cero.";
    } else {
        // Transacción: el cambio de existencia y el registro del movimiento se hacen juntos
        mysqli_report(MYSQLI_REPORT_OFF);
        mysqli_begin_transaction($conexion);

        if ($operacion == "compra") {
            // Entrada: suma la existencia
            $sql = "UPDATE articulos SET existencia = existencia + ? WHERE id = ?";
            $stmt = mysqli_prepare($conexion, $sql);
            mysqli_stmt_bind_param($stmt, "ii", $cantidad, $articulo);
        } else {
            // Salida: resta solo si hay existencia suficiente
            $sql = "UPDATE articulos SET existencia = existencia - ? WHERE id = ? AND existencia >= ?";
            $stmt = mysqli_prepare($conexion, $sql);
            mysqli_stmt_bind_param($stmt, "iii", $cantidad, $articulo, $cantidad);
        }
        mysqli_stmt_execute($stmt);
        $filas = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);

        if ($filas != 1) {
            mysqli_rollback($conexion);
            $mensaje = "No hay existencia suficiente o el artículo no existe.";
        } else {
            $sql = "INSERT INTO movimientos (articulo_id, operacion, cantidad, usuario_id) VALUES (?, ?, ?, ?)";
            $stmt = mysqli_prepare($conexion, $sql);
            mysqli_stmt_bind_param($stmt, "isii", $articulo, $operacion, $cantidad, $_SESSION["id"]);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            mysqli_commit($conexion);
            mysqli_close($conexion);
            header("Location: movimientos.php?ok=1");
            exit();
        }
    }
}

// Lista de artículos para el formulario
$articulos = mysqli_query($conexion, "SELECT id, nombre, tipo, existencia FROM articulos ORDER BY nombre");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Nuevo movimiento - MecaGest</title>
    <link rel="stylesheet" href="css/estilos.css">
    <?php include "tema.php"; ?>
</head>
<body>
    <h1>Registrar movimiento de almacén</h1>

    <?php if ($mensaje != "") { ?>
        <p><?php echo htmlspecialchars($mensaje); ?></p>
    <?php } ?>

    <form action="movimiento_nuevo.php" method="POST">
        <label for="articulo">Artículo:</label><br>
        <select id="articulo" name="articulo" required>
            <option value="">Selecciona...</option>
            <?php while ($a = mysqli_fetch_assoc($articulos)) { ?>
                <option value="<?php echo $a["id"]; ?>">
                    <?php echo htmlspecialchars($a["nombre"] . " (" . ($a["tipo"] == "pieza" ? "Pieza" : "Herramienta") . ", existencia: " . $a["existencia"] . ")"); ?>
                </option>
            <?php } ?>
        </select><br><br>

        <label for="operacion">Operación:</label><br>
        <select id="operacion" name="operacion" required>
            <option value="">Selecciona...</option>
            <option value="compra">Compra (entrada)</option>
            <option value="venta">Venta (salida)</option>
        </select><br><br>

        <label for="cantidad">Cantidad:</label><br>
        <input type="number" id="cantidad" name="cantidad" min="1" required><br><br>

        <input type="submit" value="Registrar">
    </form>

    <p><a href="inventario.php">Inventario</a> | <a href="mecagest.php">Menú</a></p>
</body>
</html>
