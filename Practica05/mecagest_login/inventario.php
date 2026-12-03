<?php
session_start();
if (!isset($_SESSION["id"])) {
    header("Location: index.php");
    exit();
}

require "conexion.php";

// READ: consulta sin datos externos
$resultado = mysqli_query($conexion, "SELECT id, nombre, descripcion, tipo, existencia FROM articulos ORDER BY nombre");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Inventario - MecaGest</title>
    <link rel="stylesheet" href="css/estilos.css">
    <?php include "tema.php"; ?>
</head>
<body>
    <h1>Inventario</h1>

    <?php if (isset($_GET["ok"])) { ?>
        <p>Operación realizada correctamente.</p>
    <?php } ?>

    <table border="1">
        <tr>
            <th>ID</th>
            <th>Nombre</th>
            <th>Descripción</th>
            <th>Tipo</th>
            <th>Existencia</th>
            <th>Movimiento</th>
        </tr>
        <?php while ($fila = mysqli_fetch_assoc($resultado)) { ?>
            <tr>
                <td><?php echo $fila["id"]; ?></td>
                <td><?php echo htmlspecialchars($fila["nombre"]); ?></td>
                <td><?php echo htmlspecialchars($fila["descripcion"] ?? ""); ?></td>
                <td><?php echo ($fila["tipo"] == "pieza") ? "Pieza" : "Herramienta"; ?></td>
                <td><?php echo $fila["existencia"]; ?></td>
                <td><a href="movimiento_nuevo.php">Registrar</a></td>
            </tr>
        <?php } ?>
    </table>
    <?php mysqli_free_result($resultado); mysqli_close($conexion); ?>

    <p><a href="articulo_nuevo.php">Nuevo artículo</a> | <a href="movimiento_nuevo.php">Nuevo movimiento</a> |
       <a href="movimientos.php">Historial</a> | <a href="mecagest.php">Menú</a></p>
</body>
</html>
