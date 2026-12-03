<?php
// Protección: solo usuarios con sesión iniciada
session_start();
if (!isset($_SESSION["id"])) {
    header("Location: index.php");
    exit();
}

require "conexion.php";

// Token CSRF: se crea una vez por sesión y se envía en el formulario de eliminación
if (!isset($_SESSION["csrf"])) {
    $_SESSION["csrf"] = bin2hex(random_bytes(32));
}

// READ: la consulta no recibe datos externos, por eso no necesita preparación
$sql = "SELECT id, nombre, email, status FROM usuarios";
$resultado = mysqli_query($conexion, $sql);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Usuarios - MecaGest</title>
    <link rel="stylesheet" href="css/estilos.css">
    <?php include "tema.php"; ?>
</head>
<body>
    <h1>Listado de usuarios</h1>

    <?php if (isset($_GET["ok"])) { ?>
        <p>Operación realizada correctamente.</p>
    <?php } ?>

    <table border="1">
        <tr>
            <th>ID</th>
            <th>Nombre</th>
            <th>Correo</th>
            <th>Estado</th>
            <th>Acción</th>
            <th>Editar</th>
            <th>Eliminar</th>
        </tr>

        <?php while ($fila = mysqli_fetch_assoc($resultado)) { ?>
            <tr>
                <td><?php echo $fila["id"]; ?></td>
                <td><?php echo htmlspecialchars($fila["nombre"]); ?></td>
                <td><?php echo htmlspecialchars($fila["email"]); ?></td>
                <td><?php echo ($fila["status"] == 1) ? "Activo" : "Inactivo"; ?></td>

                <!-- Activar o desactivar (UPDATE) -->
                <td>
                    <form action="cambiar_estado.php" method="POST">
                        <input type="hidden" name="id" value="<?php echo $fila["id"]; ?>">
                        <input type="submit" value="<?php echo ($fila["status"] == 1) ? "Desactivar" : "Activar"; ?>">
                    </form>
                </td>

                <!-- Editar: envía el ID por GET -->
                <td><a href="editar_usuario.php?id=<?php echo $fila["id"]; ?>">Editar</a></td>

                <!-- Eliminar: requiere token CSRF y confirmación marcada -->
                <td>
                    <form action="eliminar_usuario.php" method="POST">
                        <input type="hidden" name="id" value="<?php echo $fila["id"]; ?>">
                        <input type="hidden" name="csrf" value="<?php echo $_SESSION["csrf"]; ?>">
                        <input type="checkbox" name="confirmar" value="1" required> Confirmo
                        <input type="submit" value="Eliminar">
                    </form>
                </td>
            </tr>
        <?php } ?>
    </table>

    <?php mysqli_free_result($resultado); mysqli_close($conexion); ?>

    <p><a href="mecagest.php">Menú</a> | <a href="logout.php">Cerrar sesión</a></p>
</body>
</html>
