<?php
session_start();
if (!isset($_SESSION["id"])) {
    header("Location: index.php");
    exit();
}

require "conexion.php";

// El ID llega por GET: editar_usuario.php?id=2
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
if (!$id) {
    header("Location: usuarios.php");
    exit();
}

// Consulta preparada con el ID recibido
$sql = "SELECT id, nombre, email FROM usuarios WHERE id = ?";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$resultado = mysqli_stmt_get_result($stmt);
$usuario = mysqli_fetch_assoc($resultado);
mysqli_stmt_close($stmt);

// Si el usuario no existe, regresa al listado
if (!$usuario) {
    mysqli_close($conexion);
    header("Location: usuarios.php");
    exit();
}

// Mensajes de error que llegan desde actualizar_usuario.php
$mensaje = "";
if (isset($_GET["error"])) {
    if ($_GET["error"] == "campos")   { $mensaje = "Completa todos los campos."; }
    if ($_GET["error"] == "email")    { $mensaje = "El correo no tiene un formato válido."; }
    if ($_GET["error"] == "longitud") { $mensaje = "Nombre o correo demasiado largo."; }
    if ($_GET["error"] == "existe")   { $mensaje = "Ese correo ya pertenece a otro usuario."; }
}

mysqli_close($conexion);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar usuario - MecaGest</title>
    <link rel="stylesheet" href="css/estilos.css">
    <?php include "tema.php"; ?>
</head>
<body>
    <h1>Editar usuario</h1>

    <?php if ($mensaje != "") { ?>
        <p><?php echo htmlspecialchars($mensaje); ?></p>
    <?php } ?>

    <form action="actualizar_usuario.php" method="POST">
        <!-- ID visible y deshabilitado: solo sirve para mostrarlo -->
        <label for="id_visible">ID:</label><br>
        <input type="text" id="id_visible" value="<?php echo $usuario["id"]; ?>" disabled><br><br>

        <!-- ID oculto: es el que viaja al servidor para localizar el registro -->
        <input type="hidden" name="id" value="<?php echo $usuario["id"]; ?>">

        <label for="nombre">Nombre:</label><br>
        <input type="text" id="nombre" name="nombre" maxlength="100"
               value="<?php echo htmlspecialchars($usuario["nombre"]); ?>" required><br><br>

        <label for="email">Correo electrónico:</label><br>
        <input type="email" id="email" name="email" maxlength="100"
               value="<?php echo htmlspecialchars($usuario["email"]); ?>" required><br><br>

        <input type="submit" value="Guardar cambios">
    </form>

    <p><a href="usuarios.php">Cancelar y volver al listado</a></p>
</body>
</html>
