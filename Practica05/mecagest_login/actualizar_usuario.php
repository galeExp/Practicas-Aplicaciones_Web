<?php
session_start();
if (!isset($_SESSION["id"])) {
    header("Location: index.php");
    exit();
}

require "conexion.php";

// Solo se procesa si llega por POST
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: usuarios.php");
    exit();
}

$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);
$nombre = trim($_POST["nombre"] ?? "");
$email = trim($_POST["email"] ?? "");

if (!$id) {
    die("ID de usuario no válido.");
}

// 1. Campos obligatorios (si falla, regresa al formulario del mismo usuario)
if ($nombre == "" || $email == "") {
    mysqli_close($conexion);
    header("Location: editar_usuario.php?id=$id&error=campos");
    exit();
}

// 2. Formato del correo
if (!filter_input(INPUT_POST, "email", FILTER_VALIDATE_EMAIL)) {
    mysqli_close($conexion);
    header("Location: editar_usuario.php?id=$id&error=email");
    exit();
}

// 3. Longitud máxima de acuerdo con la tabla
if (strlen($nombre) > 100 || strlen($email) > 100) {
    mysqli_close($conexion);
    header("Location: editar_usuario.php?id=$id&error=longitud");
    exit();
}

// 4. El correo no debe pertenecer a OTRO usuario
$sql = "SELECT id FROM usuarios WHERE email = ? AND id <> ?";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "si", $email, $id);
mysqli_stmt_execute($stmt);
$resultado = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($resultado) > 0) {
    mysqli_stmt_close($stmt);
    mysqli_close($conexion);
    header("Location: editar_usuario.php?id=$id&error=existe");
    exit();
}
mysqli_stmt_close($stmt);

// 5. UPDATE de nombre y correo. El ID se usa solo para localizar el registro
// Desactiva excepciones para manejar el error de duplicado de forma procedural
mysqli_report(MYSQLI_REPORT_OFF);

$sql = "UPDATE usuarios SET nombre = ?, email = ? WHERE id = ?";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "ssi", $nombre, $email, $id);

if (!mysqli_stmt_execute($stmt)) {
    // Correo repetido entre la revisión y el UPDATE (columna UNIQUE, error 1062)
    if (mysqli_stmt_errno($stmt) == 1062) {
        mysqli_stmt_close($stmt);
        mysqli_close($conexion);
        header("Location: editar_usuario.php?id=$id&error=existe");
        exit();
    }
    mysqli_stmt_close($stmt);
    mysqli_close($conexion);
    die("No fue posible actualizar al usuario. Intenta más tarde.");
}

mysqli_stmt_close($stmt);
mysqli_close($conexion);

header("Location: usuarios.php?ok=1");
exit();
?>
