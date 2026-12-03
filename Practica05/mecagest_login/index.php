<?php
session_start();
// Mensajes que llegan por la URL desde validar.php o guardar_usuario.php
$mensaje = "";
if (isset($_GET["error"])) {
    $mensaje = "Correo o contraseña incorrectos, o cuenta inactiva.";
}
if (isset($_GET["registro"])) {
    $mensaje = "Registro exitoso. Ya puedes iniciar sesión.";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Iniciar sesión - MecaGest</title>
    <link rel="stylesheet" href="css/estilos.css">
    <?php include "tema.php"; ?>
</head>
<body>
    <h1>MecaGest</h1>
    <h2>Iniciar sesión</h2>

    <?php if ($mensaje != "") { ?>
        <p><?php echo htmlspecialchars($mensaje); ?></p>
    <?php } ?>

    <!-- Formulario de inicio de sesión: envía por POST a validar.php -->
    <form action="validar.php" method="POST">
        <label for="email">Correo electrónico:</label><br>
        <input type="email" id="email" name="email" required><br><br>

        <label for="password">Contraseña:</label><br>
        <input type="password" id="password" name="password" required><br><br>

        <input type="submit" value="Entrar">
    </form>

    <p>¿No tienes cuenta? <a href="registro.php">Regístrate aquí</a></p>
</body>
</html>
