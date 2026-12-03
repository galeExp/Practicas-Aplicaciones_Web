<?php
// Menú principal de MecaGest (HTML y PHP, sin CSS ni JavaScript por ahora)
session_start();

// Acceso solo con sesión iniciada: sin sesión regresa al inicio de sesión
if (!isset($_SESSION["id"])) {
    header("Location: index.php");
    exit();
}
$sesionActiva = true;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>MecaGest</title>
    <link rel="stylesheet" href="css/estilos.css">
    <?php include "tema.php"; ?>
</head>
<body>
    <header>
        <h1>MecaGest</h1>
        <nav>
            <ul>
                <?php if ($sesionActiva) { ?>
                    <li><a href="inventario.php">Inventario</a></li>
                    <li><a href="movimientos.php">Movimientos</a></li>
                    <li><a href="usuarios.php">Usuarios</a></li>
                    <li><a href="configuracion.php">Configuración</a></li>
                    <li><a href="logout.php">Cerrar sesión</a></li>
                <?php } ?>
            </ul>
        </nav>
    </header>
    <main>
        <?php if ($sesionActiva) { ?>
            <?php if (!empty($_SESSION["foto"])) { ?>
                <img class="perfil" src="<?php echo htmlspecialchars($_SESSION["foto"]); ?>" alt="Foto de perfil">
            <?php } ?>
            <p>Bienvenido, <?php echo htmlspecialchars($_SESSION["nombre"]); ?>.</p>
        <?php } else { ?>
            <p>Inicia sesión para administrar el almacén y los usuarios.</p>
        <?php } ?>
    </main>
</body>
</html>
