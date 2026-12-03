<?php
// Wizard de registro de trabajadores (usuarios del sistema), 4 pasos
session_start();

// Si no hay wizard en curso, inicia en el paso 1
if (!isset($_SESSION["registro_paso"])) {
    $_SESSION["registro_paso"] = 1;
    $_SESSION["registro"] = [];
}
$paso = $_SESSION["registro_paso"];
$datos = $_SESSION["registro"];

$titulos = [1 => "Nombre", 2 => "Correo electrónico", 3 => "Contraseña", 4 => "Confirmación"];

// Mensajes de error que llegan desde registro_paso.php o guardar_usuario.php
$mensaje = "";
if (isset($_GET["error"])) {
    if ($_GET["error"] == "campos")   { $mensaje = "Completa el campo solicitado."; }
    if ($_GET["error"] == "email")    { $mensaje = "El correo no tiene un formato válido."; }
    if ($_GET["error"] == "existe")   { $mensaje = "Ese correo ya está registrado. Escribe otro."; }
    if ($_GET["error"] == "password") { $mensaje = "Las contraseñas no coinciden o tienen menos de 6 caracteres."; }
    if ($_GET["error"] == "longitud") { $mensaje = "El dato es demasiado largo."; }
    if ($_GET["error"] == "sesion")   { $mensaje = "No hay datos completos. Empieza de nuevo."; }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registro de trabajadores - MecaGest</title>
    <link rel="stylesheet" href="css/estilos.css">
    <?php include "tema.php"; ?>
</head>
<body>
    <h1>Registro de nuevos usuarios</h1>

    <!-- Barra de progreso del wizard (HTML puro, sin JavaScript) -->
    <p>Paso <?php echo $paso; ?> de 4: <?php echo $titulos[$paso]; ?></p>
    <progress value="<?php echo $paso; ?>" max="4"></progress>

    <?php if ($mensaje != "") { ?>
        <p><?php echo htmlspecialchars($mensaje); ?></p>
    <?php } ?>

    <?php if ($paso == 1) { ?>
        <form action="registro_paso.php" method="POST">
            <label for="nombre">Nombre completo:</label><br>
            <input type="text" id="nombre" name="nombre" maxlength="100"
                   value="<?php echo htmlspecialchars($datos["nombre"] ?? ""); ?>" required><br><br>
            <input type="submit" value="Siguiente">
        </form>
    <?php } elseif ($paso == 2) { ?>
        <form action="registro_paso.php" method="POST">
            <label for="email">Correo electrónico:</label><br>
            <input type="email" id="email" name="email" maxlength="100"
                   value="<?php echo htmlspecialchars($datos["email"] ?? ""); ?>" required><br><br>
            <input type="submit" value="Siguiente">
            <input type="submit" name="accion" value="Anterior" formnovalidate>
        </form>
    <?php } elseif ($paso == 3) { ?>
        <form action="registro_paso.php" method="POST">
            <label for="password">Contraseña (mínimo 6 caracteres):</label><br>
            <input type="password" id="password" name="password" required><br><br>

            <label for="confirmar">Confirmar contraseña:</label><br>
            <input type="password" id="confirmar" name="confirmar" required><br><br>

            <input type="submit" value="Siguiente">
            <input type="submit" name="accion" value="Anterior" formnovalidate>
        </form>
    <?php } else { ?>
        <!-- Paso 4: resumen y confirmación final -->
        <p>Nombre: <?php echo htmlspecialchars($datos["nombre"] ?? ""); ?></p>
        <p>Correo: <?php echo htmlspecialchars($datos["email"] ?? ""); ?></p>
        <form action="guardar_usuario.php" method="POST">
            <input type="submit" value="Confirmar registro">
        </form>
        <form action="registro_paso.php" method="POST">
            <input type="submit" name="accion" value="Anterior">
        </form>
    <?php } ?>

    <p><a href="index.php">Volver al inicio de sesión</a></p>
</body>
</html>
