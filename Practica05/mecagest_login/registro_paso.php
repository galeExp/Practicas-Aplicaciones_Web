<?php
// Procesa cada paso del wizard y guarda los datos en la sesión
session_start();
require "conexion.php";

if ($_SERVER["REQUEST_METHOD"] != "POST" || !isset($_SESSION["registro_paso"])) {
    mysqli_close($conexion);
    header("Location: registro.php");
    exit();
}

$paso = $_SESSION["registro_paso"];
$accion = $_POST["accion"] ?? "siguiente";

// Botón Anterior: regresa un paso sin validar
if ($accion == "Anterior") {
    if ($paso > 1) {
        $_SESSION["registro_paso"] = $paso - 1;
    }
    mysqli_close($conexion);
    header("Location: registro.php");
    exit();
}

// Paso 1: nombre
if ($paso == 1) {
    $nombre = trim($_POST["nombre"] ?? "");
    if ($nombre == "") {
        mysqli_close($conexion);
        header("Location: registro.php?error=campos");
        exit();
    }
    if (strlen($nombre) > 100) {
        mysqli_close($conexion);
        header("Location: registro.php?error=longitud");
        exit();
    }
    $_SESSION["registro"]["nombre"] = $nombre;
}

// Paso 2: correo (formato y que no esté registrado)
if ($paso == 2) {
    $email = trim($_POST["email"] ?? "");
    if ($email == "") {
        mysqli_close($conexion);
        header("Location: registro.php?error=campos");
        exit();
    }
    if (!filter_input(INPUT_POST, "email", FILTER_VALIDATE_EMAIL)) {
        mysqli_close($conexion);
        header("Location: registro.php?error=email");
        exit();
    }
    if (strlen($email) > 100) {
        mysqli_close($conexion);
        header("Location: registro.php?error=longitud");
        exit();
    }

    $sql = "SELECT id FROM usuarios WHERE email = ?";
    $stmt = mysqli_prepare($conexion, $sql);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $resultado = mysqli_stmt_get_result($stmt);
    if (mysqli_num_rows($resultado) > 0) {
        mysqli_stmt_close($stmt);
        mysqli_close($conexion);
        header("Location: registro.php?error=existe");
        exit();
    }
    mysqli_stmt_close($stmt);

    $_SESSION["registro"]["email"] = $email;
}

// Paso 3: contraseña (se guarda solo el hash, nunca el texto)
if ($paso == 3) {
    $password = $_POST["password"] ?? "";
    $confirmar = $_POST["confirmar"] ?? "";
    if ($password == "" || $confirmar == "") {
        mysqli_close($conexion);
        header("Location: registro.php?error=campos");
        exit();
    }
    if ($password != $confirmar || strlen($password) < 6) {
        mysqli_close($conexion);
        header("Location: registro.php?error=password");
        exit();
    }
    $_SESSION["registro"]["password_hash"] = password_hash($password, PASSWORD_DEFAULT);
}

// Avanza al siguiente paso (el paso 4 es el resumen)
if ($paso < 4) {
    $_SESSION["registro_paso"] = $paso + 1;
}

mysqli_close($conexion);
header("Location: registro.php");
exit();
?>
