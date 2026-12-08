
<?php

session_start();

// Eliminar solamente los datos de sesión del cliente
unset($_SESSION['cliente_id']);
unset($_SESSION['cliente_nombre']);

// Eliminar el rol de cliente si corresponde
if (($_SESSION['rol'] ?? '') === 'cliente') {
    unset($_SESSION['rol']);
}

// Renovar el identificador de sesión
session_regenerate_id(true);

header("Location: index.php");
exit;

?>
