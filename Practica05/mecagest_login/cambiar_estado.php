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

// Validar el ID recibido
$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);
if (!$id) {
    die("ID de usuario no válido.");
}

// UPDATE con consulta preparada: alterna entre 1 (activo) y 0 (inactivo)
// No elimina registros
$sql = "UPDATE usuarios SET status = IF(status = 1, 0, 1) WHERE id = ? AND status IN (0, 1)";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

mysqli_stmt_close($stmt);
mysqli_close($conexion);

header("Location: usuarios.php?ok=1");
exit();
?>
