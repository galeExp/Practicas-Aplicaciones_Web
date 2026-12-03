<?php
// Guarda al nuevo usuario al confirmar el paso 4 del wizard
session_start();
require "conexion.php";

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    mysqli_close($conexion);
    header("Location: registro.php");
    exit();
}

// Verifica que el wizard esté completo
if (!isset($_SESSION["registro_paso"]) || $_SESSION["registro_paso"] != 4
    || !isset($_SESSION["registro"]["nombre"], $_SESSION["registro"]["email"], $_SESSION["registro"]["password_hash"])) {
    mysqli_close($conexion);
    header("Location: registro.php?error=sesion");
    exit();
}

$nombre = $_SESSION["registro"]["nombre"];
$email = $_SESSION["registro"]["email"];
$hash = $_SESSION["registro"]["password_hash"];

// INSERT con consulta preparada. Desactiva excepciones para manejar el duplicado
mysqli_report(MYSQLI_REPORT_OFF);
$sql = "INSERT INTO usuarios (nombre, email, password) VALUES (?, ?, ?)";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "sss", $nombre, $email, $hash);

if (!mysqli_stmt_execute($stmt)) {
    // Correo repetido entre el paso 2 y la confirmación (columna UNIQUE, error 1062)
    if (mysqli_stmt_errno($stmt) == 1062) {
        $_SESSION["registro_paso"] = 2;
        unset($_SESSION["registro"]["email"]);
        mysqli_stmt_close($stmt);
        mysqli_close($conexion);
        header("Location: registro.php?error=existe");
        exit();
    }
    mysqli_stmt_close($stmt);
    mysqli_close($conexion);
    die("No fue posible registrar al usuario. Intenta más tarde.");
}

mysqli_stmt_close($stmt);
mysqli_close($conexion);

// Limpia el wizard
unset($_SESSION["registro"]);
unset($_SESSION["registro_paso"]);

header("Location: index.php?registro=1");
exit();
?>
