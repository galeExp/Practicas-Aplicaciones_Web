<?php
session_start();
if (!isset($_SESSION["id"])) {
    header("Location: index.php");
    exit();
}

require "conexion.php";

// READ: historial de movimientos con el nombre del artículo
$sql = "SELECT m.id, a.nombre, a.tipo, m.operacion, m.cantidad, m.created_at
        FROM movimientos m
        INNER JOIN articulos a ON a.id = m.articulo_id
        ORDER BY m.id DESC";
$resultado = mysqli_query($conexion, $sql);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Movimientos - MecaGest</title>
    <link rel="stylesheet" href="css/estilos.css">
    <?php include "tema.php"; ?>
</head>
<body>
    <h1>Historial de movimientos</h1>

    <?php if (isset($_GET["ok"])) { ?>
        <p>Movimiento registrado correctamente.</p>
    <?php } ?>

    <table border="1">
        <tr>
            <th>ID</th>
            <th>Artículo</th>
            <th>Tipo</th>
            <th>Operación</th>
            <th>Cantidad</th>
            <th>Fecha</th>
        </tr>
        <?php while ($fila = mysqli_fetch_assoc($resultado)) { ?>
            <tr>
                <td><?php echo $fila["id"]; ?></td>
                <td><?php echo htmlspecialchars($fila["nombre"]); ?></td>
                <td><?php echo ($fila["tipo"] == "pieza") ? "Pieza" : "Herramienta"; ?></td>
                <td><?php echo ($fila["operacion"] == "compra") ? "Entrada (compra)" : "Salida (venta)"; ?></td>
                <td><?php echo $fila["cantidad"]; ?></td>
                <td><?php echo $fila["created_at"]; ?></td>
            </tr>
        <?php } ?>
    </table>
    <?php mysqli_free_result($resultado); mysqli_close($conexion); ?>

    <p><a href="inventario.php">Inventario</a> | <a href="movimiento_nuevo.php">Nuevo movimiento</a> | <a href="mecagest.php">Menú</a></p>
</body>
</html>
