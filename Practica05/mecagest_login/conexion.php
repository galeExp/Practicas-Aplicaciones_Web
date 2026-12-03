<?php
// Conexión a MySQL con mysqli procedural (entorno local, por ejemplo XAMPP)
$conexion = mysqli_connect(
    "localhost",
    "root",
    "",
    "db_login"
);

if (!$conexion) {
    die("Error de conexión: " . mysqli_connect_error());
}
?>
