<?php
session_start();
if (!isset($_SESSION["id"])) {
    header("Location: index.php");
    exit();
}

require "conexion.php";
$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = trim($_POST["nombre"] ?? "");
    $descripcion = trim($_POST["descripcion"] ?? "");
    $tipo = $_POST["tipo"] ?? "";

    if ($nombre == "" || !in_array($tipo, ["pieza", "herramienta"])) {
        $mensaje = "El nombre es obligatorio y el tipo debe ser pieza o herramienta.";
    } elseif (strlen($nombre) > 100 || strlen($descripcion) > 255) {
        $mensaje = "El nombre o la descripción son demasiado largos.";
    } else {
        // INSERT con consulta preparada. La existencia inicia en 0
        $sql = "INSERT INTO articulos (nombre, descripcion, tipo) VALUES (?, ?, ?)";
        $stmt = mysqli_prepare($conexion, $sql);
        mysqli_stmt_bind_param($stmt, "sss", $nombre, $descripcion, $tipo);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        mysqli_close($conexion);
        header("Location: inventario.php?ok=1");
        exit();
    }
}
mysqli_close($conexion);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Nuevo artículo - MecaGest</title>
    <link rel="stylesheet" href="css/estilos.css">
    <?php include "tema.php"; ?>
</head>
<body>
    <h1>Registrar artículo</h1>

    <?php if ($mensaje != "") { ?>
        <p><?php echo htmlspecialchars($mensaje); ?></p>
    <?php } ?>

    <form action="articulo_nuevo.php" method="POST">
        <label for="nombre">Nombre:</label><br>
        <input type="text" id="nombre" name="nombre" maxlength="100" required><br><br>

        <label for="descripcion">Descripción:</label><br>
        <input type="text" id="descripcion" name="descripcion" maxlength="255"><br><br>

        <label for="tipo">Tipo:</label><br>
        <select id="tipo" name="tipo" required>
            <option value="">Selecciona...</option>
            <option value="pieza">Pieza</option>
            <option value="herramienta">Herramienta</option>
        </select><br><br>

        <input type="submit" value="Guardar artículo">
    </form>

    <p><a href="inventario.php">Inventario</a> | <a href="mecagest.php">Menú</a></p>
</body>
</html>
