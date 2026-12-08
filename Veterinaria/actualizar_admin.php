<?php
require_once "Conexion.php";

$nuevaPassword = "Amyr123";

$hash = password_hash($nuevaPassword, PASSWORD_DEFAULT);

$sql = "UPDATE administradores
        SET password = ?
        WHERE usuario = 'Amyr'";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("s", $hash);

if ($stmt->execute()) {
    echo "Contraseña actualizada correctamente.";
} else {
    echo "Error al actualizar la contraseña.";
}

$stmt->close();
?>