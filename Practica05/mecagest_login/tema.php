<?php
// Aplica los colores personales del usuario mediante variables CSS.
// Los valores vienen de la sesión (validados al guardarse). Si no hay sesión, usa los predeterminados.
$color_fuente = $_SESSION["color_fuente"] ?? "#1F2937";
$color_fondo = $_SESSION["color_fondo"] ?? "#F8FAFC";
?>
<style>
:root {
    --color-fuente: <?php echo htmlspecialchars($color_fuente); ?>;
    --color-fondo: <?php echo htmlspecialchars($color_fondo); ?>;
}
</style>
