
<?php
require_once "Conexion.php";

$usuario = "Saul";
$password = password_hash("saul123", PASSWORD_DEFAULT);

$sql = "UPDATE administradores
        SET nombre = 'Saúl',
            correo = 'saul@petcare.com',
            password = ?
        WHERE usuario = ?";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("ss", $password, $usuario);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        echo "Administrador Saúl actualizado correctamente.";
    } else {
        echo "No se encontró el usuario Saul o los datos ya estaban actualizados.";
    }
} else {
    echo "Error: " . $stmt->error;
}

$stmt->close();
$conexion->close();
?>
