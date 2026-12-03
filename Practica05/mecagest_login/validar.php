<?php
// Inicia la sesión para poder guardar los datos del usuario
session_start();
require "conexion.php";

// Solo se procesa si llega por POST
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: index.php");
    exit();
}

$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";

if ($email == "" || $password == "") {
    header("Location: index.php?error=1");
    exit();
}

// Consulta preparada: el correo viene del usuario, por eso no se concatena
// Solo busca usuarios con status = 1 (activos)
$sql = "SELECT id, nombre, password, foto, color_fuente, color_fondo FROM usuarios WHERE email = ? AND status = 1";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$resultado = mysqli_stmt_get_result($stmt);
$usuario = mysqli_fetch_assoc($resultado);

// password_verify compara la contraseña escrita con el hash guardado
if ($usuario && password_verify($password, $usuario["password"])) {
    // Regenera el ID de sesión para evitar que la sesión sea robada
    session_regenerate_id(true);

    $_SESSION["id"] = $usuario["id"];
    $_SESSION["nombre"] = $usuario["nombre"];
    $_SESSION["foto"] = $usuario["foto"];
    $_SESSION["color_fuente"] = $usuario["color_fuente"];
    $_SESSION["color_fondo"] = $usuario["color_fondo"];

    mysqli_stmt_close($stmt);
    mysqli_close($conexion);
    header("Location: dashboard.php");
    exit();
}

mysqli_stmt_close($stmt);
mysqli_close($conexion);
header("Location: index.php?error=1");
exit();
?>
