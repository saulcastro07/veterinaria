
<?php
session_start();

// Eliminar únicamente los datos de sesión del empleado
unset(
    $_SESSION["empleado_id"],
    $_SESSION["empleado_nombre"],
    $_SESSION["empleado_usuario"]
);

// Si la sesión activa era de empleado, eliminar el rol
if (($_SESSION["rol"] ?? "") === "empleado") {
    unset($_SESSION["rol"]);
}

// Regenerar el identificador de sesión
session_regenerate_id(true);

// Regresar a la página principal
header("Location: ../index.php");
exit;
?>
