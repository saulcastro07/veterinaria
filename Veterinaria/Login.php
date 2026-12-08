
<?php
session_start();
require_once "Conexion.php";

// Si ya inició sesión como administrador
if (
    isset($_SESSION['admin_id']) &&
    isset($_SESSION['rol']) &&
    $_SESSION['rol'] === 'administrador'
) {
    header("Location: admin/dashboard.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $usuario = trim($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($usuario === "" || $password === "") {

        $error = "Ingresa tu usuario y contraseña.";

    } else {

        $stmt = $conexion->prepare(
            "SELECT id_admin, nombre, usuario, password
             FROM administradores
             WHERE usuario = ?
             LIMIT 1"
        );

        $stmt->bind_param("s", $usuario);
        $stmt->execute();

        $resultado = $stmt->get_result();
        $admin = $resultado->fetch_assoc();

        if ($admin && password_verify($password, $admin['password'])) {

            session_regenerate_id(true);

            $_SESSION['admin_id'] = $admin['id_admin'];
            $_SESSION['admin_nombre'] = $admin['nombre'];
            $_SESSION['admin_usuario'] = $admin['usuario'];
            $_SESSION['rol'] = 'administrador';

            header("Location: admin/dashboard.php");
            exit;

        } else {

            $error = "Usuario o contraseña incorrectos.";

        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Acceso Administrativo | Veterinaria</title>

<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Nunito', sans-serif;
    min-height: 100vh;
    background: linear-gradient(135deg, #eaf6ef, #d9eddf);
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 20px;
}

/* CONTENEDOR */

.login-container {
    width: 100%;
    max-width: 430px;
    background: white;
    padding: 42px;
    border-radius: 20px;
    box-shadow: 0 12px 40px rgba(0,0,0,.08);
}

/* LOGOTIPO */

.logo {
    text-align: center;
    margin-bottom: 32px;
}

.logo-icon {
    width: 65px;
    height: 65px;
    margin: auto;
    background: #eaf6ef;
    border-radius: 17px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #27865b;
    font-size: 29px;
    font-weight: 900;
}

.logo h1 {
    color: #27865b;
    font-size: 31px;
    font-weight: 900;
    margin-top: 10px;
}

.logo p {
    color: #68766e;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 2px;
}

/* TITULOS */

.titulo {
    text-align: center;
    margin-bottom: 30px;
}

.titulo h2 {
    color: #263b32;
    font-size: 25px;
    font-weight: 900;
    margin-bottom: 7px;
}

.titulo p {
    color: #849087;
    font-size: 14px;
}

/* FORMULARIO */

.grupo {
    margin-bottom: 21px;
}

.grupo label {
    display: block;
    font-size: 13px;
    font-weight: 800;
    color: #34483b;
    margin-bottom: 8px;
}

.input-box {
    position: relative;
}

.input-box input {
    width: 100%;
    padding: 14px 45px 14px 14px;
    border: 1px solid #dce5de;
    border-radius: 9px;
    font-family: inherit;
    font-size: 14px;
    outline: none;
    transition: .3s;
}

.input-box input:focus {
    border-color: #27865b;
    box-shadow: 0 0 0 3px rgba(39,134,91,.10);
}

.input-icon {
    position: absolute;
    right: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #8b9a8e;
    font-size: 15px;
}

/* MOSTRAR CONTRASEÑA */

.ver-password {
    position: absolute;
    right: 13px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    cursor: pointer;
    color: #68766e;
    font-size: 12px;
    font-weight: bold;
}

/* MENSAJE DE ERROR */

.error {
    background: #fff0f0;
    color: #b52c2c;
    padding: 12px;
    border-radius: 8px;
    font-size: 13px;
    margin-bottom: 20px;
    text-align: center;
}

/* BOTON */

.btn-login {
    width: 100%;
    padding: 15px;
    background: #27865b;
    color: white;
    border: none;
    border-radius: 9px;
    font-family: inherit;
    font-size: 15px;
    font-weight: 900;
    cursor: pointer;
    transition: .3s;
}

.btn-login:hover {
    background: #176344;
    transform: translateY(-2px);
}

/* PIE */

.footer-login {
    margin-top: 28px;
    padding-top: 20px;
    border-top: 1px solid #edf0ed;
    text-align: center;
}

.footer-login a {
    color: #27865b;
    text-decoration: none;
    font-size: 13px;
    font-weight: 800;
}

.footer-login p {
    color: #a0aaa3;
    font-size: 11px;
    margin-top: 15px;
}

/* RESPONSIVE */

@media(max-width: 480px) {

    .login-container {
        padding: 30px 22px;
    }

    .titulo h2 {
        font-size: 22px;
    }

}

</style>

</head>

<body>

<div class="login-container">

    <!-- LOGOTIPO -->

    <div class="logo">

        <div class="logo-icon">P</div>

        <h1>Veterinaria</h1>

        <p>CLÍNICA VETERINARIA</p>

    </div>

    <!-- TITULO -->

    <div class="titulo">

        <h2>Bienvenido de nuevo</h2>

        <p>Acceso exclusivo para administradores</p>

    </div>

    <!-- ERROR -->

    <?php if ($error !== ""): ?>

        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>

    <!-- FORMULARIO -->

    <form method="POST" action="">

        <div class="grupo">

            <label for="usuario">Nombre de usuario</label>

            <div class="input-box">

                <input
                    type="text"
                    id="usuario"
                    name="usuario"
                    placeholder="Ingresa tu usuario"
                    autocomplete="username"
                    required
                    autofocus
                >

                <span class="input-icon">U</span>

            </div>

        </div>

        <div class="grupo">

            <label for="password">Contraseña</label>

            <div class="input-box">

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Ingresa tu contraseña"
                    autocomplete="current-password"
                    required
                >

                <button
                    type="button"
                    class="ver-password"
                    id="verPassword"
                    aria-label="Mostrar contraseña"
                >
                    Ver
                </button>

            </div>

        </div>

        <button type="submit" class="btn-login">
            Iniciar sesión
        </button>

    </form>

    <!-- PIE -->

    <div class="footer-login">

        <a href="index.php">Volver al inicio</a>

        <p>
            Acceso seguro para personal autorizado.
        </p>

        <p>
            © <?php echo date("Y"); ?> Vetrinaria
        </p>

    </div>

</div>

<script>

const password = document.getElementById('password');
const verPassword = document.getElementById('verPassword');

verPassword.addEventListener('click', function() {

    if (password.type === 'password') {

        password.type = 'text';
        verPassword.textContent = 'Ocultar';
        verPassword.setAttribute('aria-label', 'Ocultar contraseña');

    } else {

        password.type = 'password';
        verPassword.textContent = 'Ver';
        verPassword.setAttribute('aria-label', 'Mostrar contraseña');

    }

});

</script>

</body>
</html>
