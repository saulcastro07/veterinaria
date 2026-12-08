
<?php
session_start();
require_once "conexion.php";

if (isset($_SESSION['cliente_id'])) {
    header("Location: cita.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nombre = trim($_POST['nombre'] ?? '');
    $apellido = trim($_POST['apellido'] ?? '');
    $correo = trim($_POST['correo'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmar = $_POST['confirmar'] ?? '';

    if (
        $nombre === '' || $apellido === '' ||
        $correo === '' || $telefono === '' ||
        $password === '' || $confirmar === ''
    ) {
        $error = "Todos los campos son obligatorios.";

    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = "Ingresa un correo electrónico válido.";

    } elseif (strlen($password) < 8) {
        $error = "La contraseña debe tener al menos 8 caracteres.";

    } elseif ($password !== $confirmar) {
        $error = "Las contraseñas no coinciden.";

    } else {

        $verificar = $conexion->prepare(
            "SELECT id_cliente FROM clientes WHERE correo = ? LIMIT 1"
        );

        $verificar->bind_param("s", $correo);
        $verificar->execute();

        $existe = $verificar->get_result()->num_rows > 0;
        $verificar->close();

        if ($existe) {

            $error = "Este correo ya se encuentra registrado.";

        } else {

            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conexion->prepare(
                "INSERT INTO clientes
                (nombre, apellido, correo, telefono, password)
                VALUES (?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "sssss",
                $nombre,
                $apellido,
                $correo,
                $telefono,
                $hash
            );

            if ($stmt->execute()) {

                $id = $conexion->insert_id;

                session_regenerate_id(true);

                $_SESSION['cliente_id'] = $id;
                $_SESSION['cliente_nombre'] = $nombre;
                $_SESSION['rol'] = 'cliente';

                header("Location: cita.php");
                exit;

            } else {
                $error = "No se pudo completar el registro.";
            }

            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Registro de clientes | PetCare</title>

<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&display=swap" rel="stylesheet">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Nunito', sans-serif;
    background: linear-gradient(135deg,#eaf6ef,#d9eddf);
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 25px;
}

.contenedor {
    width: 100%;
    max-width: 500px;
    background: white;
    padding: 38px;
    border-radius: 18px;
    box-shadow: 0 10px 35px #00000012;
}

.logo {
    text-align: center;
    color: #27865b;
    font-size: 30px;
    font-weight: 900;
}

.subtitulo {
    text-align: center;
    color: #68766e;
    font-size: 11px;
    letter-spacing: 2px;
    margin-bottom: 25px;
}

h2 {
    text-align: center;
    color: #263b32;
    margin-bottom: 8px;
}

.descripcion {
    text-align: center;
    color: #68766e;
    font-size: 14px;
    margin-bottom: 25px;
}

.campo {
    margin-bottom: 16px;
}

label {
    display: block;
    font-weight: 800;
    font-size: 13px;
    margin-bottom: 7px;
    color: #34483b;
}

input {
    width: 100%;
    padding: 13px;
    border: 1px solid #dce5de;
    border-radius: 8px;
    font-family: inherit;
    font-size: 14px;
    outline: none;
}

input:focus {
    border-color: #27865b;
}

button {
    width: 100%;
    padding: 14px;
    background: #27865b;
    color: white;
    border: none;
    border-radius: 8px;
    font-weight: 900;
    font-size: 15px;
    cursor: pointer;
}

button:hover {
    background: #176344;
}

.error {
    background: #fff0f0;
    color: #b52c2c;
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 18px;
    font-size: 13px;
}

.enlace {
    text-align: center;
    margin-top: 20px;
    font-size: 13px;
}

.enlace a {
    color: #27865b;
    font-weight: 800;
    text-decoration: none;
}

@media(max-width:500px) {
    .contenedor {
        padding: 27px 20px;
    }
}
</style>
</head>

<body>

<div class="contenedor">

    
    <div class="subtitulo">CLÍNICA VETERINARIA</div>

    <h2>Crear cuenta</h2>

    <p class="descripcion">
        Regístrate para solicitar tus citas veterinarias.
    </p>

    <?php if ($error !== ""): ?>
        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <div class="campo">
            <label>Nombre</label>
            <input type="text" name="nombre"
                   placeholder="Tu nombre" maxlength="100" required>
        </div>

        <div class="campo">
            <label>Apellido</label>
            <input type="text" name="apellido"
                   placeholder="Tus apellidos" maxlength="100" required>
        </div>

        <div class="campo">
            <label>Correo electrónico</label>
            <input type="email" name="correo"
                   placeholder="correo@ejemplo.com" maxlength="150" required>
        </div>

        <div class="campo">
            <label>Teléfono</label>
            <input type="tel" name="telefono"
                   placeholder="Tu número telefónico" maxlength="20" required>
        </div>

        <div class="campo">
            <label>Contraseña</label>
            <input type="password" name="password"
                   placeholder="Mínimo 8 caracteres"
                   minlength="8" required>
        </div>

        <div class="campo">
            <label>Confirmar contraseña</label>
            <input type="password" name="confirmar"
                   placeholder="Repite tu contraseña" required>
        </div>

        <button type="submit">Registrarme y continuar</button>

    </form>

    <div class="enlace">
        ¿Ya tienes cuenta?
        <a href="loginC.php">Iniciar sesión</a>
        <br><br>
        <a href="index.php">Volver al inicio</a>
    </div>

</div>

</body>
</html>
