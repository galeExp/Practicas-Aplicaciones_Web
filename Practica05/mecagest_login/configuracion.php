<?php
// Configuración de la cuenta: nombre, contraseña, colores y foto de perfil
session_start();
if (!isset($_SESSION["id"])) {
    header("Location: index.php");
    exit();
}

require "conexion.php";
$id = $_SESSION["id"];
$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $accion = $_POST["accion"] ?? "";

    // Cambiar nombre
    if ($accion == "nombre") {
        $nombre = trim($_POST["nombre"] ?? "");
        if ($nombre == "" || strlen($nombre) > 100) {
            $mensaje = "El nombre es obligatorio y no debe pasar de 100 caracteres.";
        } else {
            $sql = "UPDATE usuarios SET nombre = ? WHERE id = ?";
            $stmt = mysqli_prepare($conexion, $sql);
            mysqli_stmt_bind_param($stmt, "si", $nombre, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $_SESSION["nombre"] = $nombre;
            $mensaje = "Nombre actualizado.";
        }
    }

    // Cambiar contraseña
    if ($accion == "password") {
        $actual = $_POST["actual"] ?? "";
        $nueva = $_POST["nueva"] ?? "";
        $confirmar = $_POST["confirmar"] ?? "";

        $sql = "SELECT password FROM usuarios WHERE id = ?";
        $stmt = mysqli_prepare($conexion, $sql);
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $fila = mysqli_fetch_assoc($resultado);
        mysqli_stmt_close($stmt);

        if (!$fila || !password_verify($actual, $fila["password"])) {
            $mensaje = "La contraseña actual no es correcta.";
        } elseif ($nueva != $confirmar || strlen($nueva) < 6) {
            $mensaje = "La nueva contraseña no coincide o tiene menos de 6 caracteres.";
        } else {
            $hash = password_hash($nueva, PASSWORD_DEFAULT);
            $sql = "UPDATE usuarios SET password = ? WHERE id = ?";
            $stmt = mysqli_prepare($conexion, $sql);
            mysqli_stmt_bind_param($stmt, "si", $hash, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $mensaje = "Contraseña actualizada.";
        }
    }

    // Colores personales (se validan como #RRGGBB)
    if ($accion == "apariencia") {
        $fuente = $_POST["color_fuente"] ?? "";
        $fondo = $_POST["color_fondo"] ?? "";
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $fuente) || !preg_match('/^#[0-9A-Fa-f]{6}$/', $fondo)) {
            $mensaje = "Los colores no son válidos.";
        } else {
            $sql = "UPDATE usuarios SET color_fuente = ?, color_fondo = ? WHERE id = ?";
            $stmt = mysqli_prepare($conexion, $sql);
            mysqli_stmt_bind_param($stmt, "ssi", $fuente, $fondo, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $_SESSION["color_fuente"] = $fuente;
            $_SESSION["color_fondo"] = $fondo;
            $mensaje = "Colores guardados.";
        }
    }

    // Foto de perfil: solo JPG, PNG o GIF de máximo 2 MB
    if ($accion == "foto") {
        if (!isset($_FILES["foto"]) || $_FILES["foto"]["error"] != UPLOAD_ERR_OK) {
            $mensaje = "No se recibió la imagen.";
        } elseif ($_FILES["foto"]["size"] > 2 * 1024 * 1024) {
            $mensaje = "La imagen no debe pesar más de 2 MB.";
        } else {
            $info = getimagesize($_FILES["foto"]["tmp_name"]);
            $extensiones = [IMAGETYPE_JPEG => "jpg", IMAGETYPE_PNG => "png", IMAGETYPE_GIF => "gif"];
            if ($info === false || !isset($extensiones[$info[2]])) {
                $mensaje = "El archivo debe ser una imagen JPG, PNG o GIF.";
            } else {
                // Nombre generado por el servidor (no usa el nombre que envió el usuario)
                $carpeta = "uploads/perfiles";
                if (!is_dir($carpeta)) {
                    mkdir($carpeta, 0755, true);
                }
                $ruta = $carpeta . "/usuario_" . $id . "." . $extensiones[$info[2]];
                $anterior = $_SESSION["foto"] ?? "";

                if (move_uploaded_file($_FILES["foto"]["tmp_name"], $ruta)) {
                    // Borra la foto anterior si tenía otra extensión
                    if ($anterior != "" && $anterior != $ruta && file_exists($anterior)) {
                        unlink($anterior);
                    }
                    $sql = "UPDATE usuarios SET foto = ? WHERE id = ?";
                    $stmt = mysqli_prepare($conexion, $sql);
                    mysqli_stmt_bind_param($stmt, "si", $ruta, $id);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                    $_SESSION["foto"] = $ruta;
                    $mensaje = "Foto de perfil actualizada.";
                } else {
                    $mensaje = "No fue posible guardar la imagen.";
                }
            }
        }
    }
}

// Datos actuales para mostrar en el formulario
$sql = "SELECT nombre, color_fuente, color_fondo FROM usuarios WHERE id = ?";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$resultado = mysqli_stmt_get_result($stmt);
$usuario = mysqli_fetch_assoc($resultado);
mysqli_stmt_close($stmt);
mysqli_close($conexion);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Configuración - MecaGest</title>
    <link rel="stylesheet" href="css/estilos.css">
    <?php include "tema.php"; ?>
</head>
<body>
    <h1>Configuración de mi cuenta</h1>

    <?php if ($mensaje != "") { ?>
        <p><?php echo htmlspecialchars($mensaje); ?></p>
    <?php } ?>

    <h2>Foto de perfil</h2>
    <?php if (!empty($_SESSION["foto"])) { ?>
        <p><img class="perfil" src="<?php echo htmlspecialchars($_SESSION["foto"]); ?>" alt="Foto de perfil"></p>
    <?php } ?>
    <form action="configuracion.php" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="accion" value="foto">
        <label for="foto">Imagen (JPG, PNG o GIF, máximo 2 MB):</label><br>
        <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/gif" required><br>
        <input type="submit" value="Subir foto">
    </form>

    <h2>Colores</h2>
    <form action="configuracion.php" method="POST">
        <input type="hidden" name="accion" value="apariencia">
        <label for="color_fuente">Color de la fuente:</label><br>
        <input type="color" id="color_fuente" name="color_fuente" value="<?php echo htmlspecialchars($usuario["color_fuente"]); ?>"><br><br>
        <label for="color_fondo">Color de fondo:</label><br>
        <input type="color" id="color_fondo" name="color_fondo" value="<?php echo htmlspecialchars($usuario["color_fondo"]); ?>"><br>
        <input type="submit" value="Guardar colores">
    </form>

    <h2>Nombre</h2>
    <form action="configuracion.php" method="POST">
        <input type="hidden" name="accion" value="nombre">
        <label for="nombre">Nombre:</label><br>
        <input type="text" id="nombre" name="nombre" maxlength="100"
               value="<?php echo htmlspecialchars($usuario["nombre"]); ?>" required><br>
        <input type="submit" value="Guardar nombre">
    </form>

    <h2>Cambiar contraseña</h2>
    <form action="configuracion.php" method="POST">
        <input type="hidden" name="accion" value="password">
        <label for="actual">Contraseña actual:</label><br>
        <input type="password" id="actual" name="actual" required><br><br>
        <label for="nueva">Nueva contraseña (mínimo 6 caracteres):</label><br>
        <input type="password" id="nueva" name="nueva" required><br><br>
        <label for="confirmar">Confirmar nueva contraseña:</label><br>
        <input type="password" id="confirmar" name="confirmar" required><br>
        <input type="submit" value="Cambiar contraseña">
    </form>

    <p><a href="mecagest.php">Menú</a></p>
</body>
</html>
