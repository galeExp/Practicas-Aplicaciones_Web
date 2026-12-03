<?php
session_start();

// Vacía los datos de la sesión y la destruye
$_SESSION = [];
session_destroy();

header("Location: index.php");
exit();
?>
