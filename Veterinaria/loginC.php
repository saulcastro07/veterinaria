
<?php
session_start();
require_once "conexion.php";

if (isset($_SESSION['cliente_id'])) {
    header("Location: cita.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $correo = trim($_POST['correo'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conexion->prepare(
        "SELECT id_cliente, nombre, password
         FROM clientes
         WHERE correo = ?
         LIMIT 1"
    );

    $stmt->bind_param("s", $correo);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $cliente = $resultado->fetch_assoc();

    if ($cliente && password_verify($password, $cliente['password'])) {

        session_regenerate_id(true);

        $_SESSION['cliente_id'] = $cliente['id_cliente'];
        $_SESSION['cliente_nombre'] = $cliente['nombre'];
        $_SESSION['rol'] = 'cliente';

        header("Location: cita.php");
        exit;

    } else {
        $error = "Correo o contraseña incorrectos.";
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Acceso de clientes</title>
<style>
* { box-sizing: border-box; }

body {
    font-family: Arial, sans-serif;
    background: linear-gradient(135deg,#eaf6ef,#d9eddf);
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    margin: 0;
}

.login {
    width: 100%;
    max-width: 420px;
    background: white;
    padding: 38px;
    border-radius: 18px;
    box-shadow: 0 10px 35px #0001;
}

h1 {
    text-align: center;
    color: #27865b;
}

h2 {
    text-align: center;
    color: #263b32;
}

p {
    text-align: center;
    color: #68766e;
    font-size: 14px;
}

label {
    display: block;
    font-weight: bold;
    margin: 20px 0 8px;
}

input {
    width: 100%;
    padding: 13px;
    border: 1px solid #dce5de;
    border-radius: 8px;
}

button {
    width: 100%;
    padding: 14px;
    margin-top: 25px;
    background: #27865b;
    color: white;
    border: 0;
    border-radius: 8px;
    font-weight: bold;
    cursor: pointer;
}

.error {
    background: #fff0f0;
    color: #b52c2c;
    padding: 12px;
    border-radius: 8px;
    margin: 15px 0;
}

a {
    color: #27865b;
    text-decoration: none;
    font-weight: bold;
}

@media(max-width:450px) {
    .login { padding: 27px 20px; }
}
</style>
</head>

<body>

<div class="login">

    
    <h2>Acceso de clientes</h2>

    <p>Inicia sesión para solicitar una cita.</p>

    <?php if ($error !== ""): ?>
        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <label>Correo electrónico</label>
        <input type="email" name="correo"
               placeholder="correo@ejemplo.com" required>

        <label>Contraseña</label>
        <input type="password" name="password"
               placeholder="Tu contraseña" required>

        <button type="submit">Iniciar sesión</button>

    </form>

    <p>¿No tienes cuenta? <a href="registro.php">Regístrate</a></p>

    <p><a href="index.php">Volver al inicio</a></p>

</div>

</body>
</html>
