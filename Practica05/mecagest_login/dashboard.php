<?php
session_start();

// Protección: si no hay sesión válida, regresa al inicio de sesión
if (!isset($_SESSION["id"])) {
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel - MecaGest</title>
    <link rel="stylesheet" href="css/estilos.css">
    <?php include "tema.php"; ?>
</head>
<body>
    <h1>MecaGest</h1>
    <h2>Bienvenido, <?php echo htmlspecialchars($_SESSION["nombre"]); ?></h2>

    <nav>
        <a href="usuarios.php">Listado de usuarios</a> |
        <a href="logout.php">Cerrar sesión</a>
    </nav>
</body>
</html>
