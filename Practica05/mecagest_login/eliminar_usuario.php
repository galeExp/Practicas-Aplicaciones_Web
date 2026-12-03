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

// Recibir y validar ID del usuario
$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);
if (!$id) {
    die("ID de usuario no válido.");
}

// Protección CSRF: el token debe coincidir con el de la sesión
$tokenRecibido = $_POST["csrf"] ?? "";
if (!isset($_SESSION["csrf"]) || !hash_equals($_SESSION["csrf"], $tokenRecibido)) {
    die("Solicitud no válida.");
}

// Protección contra eliminación accidental: el usuario debe marcar la confirmación
if (!isset($_POST["confirmar"])) {
    die("Debes confirmar la eliminación.");
}

// Evitar eliminar la propia cuenta
if ($id == $_SESSION["id"]) {
    die("No puedes eliminar tu propia cuenta.");
}

// Eliminación física (Hard Delete) con consulta preparada
$sql = "DELETE FROM usuarios WHERE id = ?";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

mysqli_stmt_close($stmt);
mysqli_close($conexion);

// Regresar al listado
header("Location: usuarios.php?ok=1");
exit();
?>
