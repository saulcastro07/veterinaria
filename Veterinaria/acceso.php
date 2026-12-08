
<?php
session_start();
require_once "Conexion.php";

$error = "";
$tipo = $_POST["tipo"] ?? "cliente";

// ======================================
// REDIRECCIONAR SI YA EXISTE UNA SESIÓN
// ======================================

if (isset($_SESSION["admin_id"]) && ($_SESSION["rol"] ?? "") === "administrador") {
    header("Location: admin/dashboard.php");
    exit;
}

if (isset($_SESSION["empleado_id"]) && ($_SESSION["rol"] ?? "") === "empleado") {
    header("Location: empleado/dashboard.php");
    exit;
}

if (isset($_SESSION["cliente_id"]) && ($_SESSION["rol"] ?? "") === "cliente") {
    header("Location: cita.php");
    exit;
}

// ======================================
// PROCESAR INICIO DE SESIÓN
// ======================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $identificador = trim($_POST["identificador"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($identificador === "" || $password === "") {
        $error = "Ingresa tu usuario y contraseña.";
    } else {

        // ======================================
        // CLIENTE
        // ======================================

        if ($tipo === "cliente") {

            $sql = "SELECT id_cliente, nombre, apellido, correo, password
                    FROM clientes
                    WHERE correo = ?
                    LIMIT 1";

            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("s", $identificador);
            $stmt->execute();

            $resultado = $stmt->get_result();
            $cliente = $resultado->fetch_assoc();

            if ($cliente && password_verify($password, $cliente["password"])) {

                session_regenerate_id(true);

                unset(
                    $_SESSION["admin_id"],
                    $_SESSION["admin_nombre"],
                    $_SESSION["admin_usuario"],
                    $_SESSION["empleado_id"],
                    $_SESSION["empleado_nombre"],
                    $_SESSION["empleado_usuario"]
                );

                $_SESSION["cliente_id"] = $cliente["id_cliente"];
                $_SESSION["cliente_nombre"] = $cliente["nombre"];
                $_SESSION["rol"] = "cliente";

                $stmt->close();

                header("Location: cita.php");
                exit;

            } else {
                $error = "Correo o contraseña incorrectos.";
            }

            $stmt->close();
        }

        // ======================================
        // ADMINISTRADOR (SIN HASH)
        // ======================================

        elseif ($tipo === "admin") {

            $sql = "SELECT id_admin, nombre, usuario, password
                    FROM administradores
                    WHERE usuario = ?
                    LIMIT 1";

            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("s", $identificador);
            $stmt->execute();

            $resultado = $stmt->get_result();
            $admin = $resultado->fetch_assoc();

            if (!$admin) {

                $error = "El nombre de usuario no existe.";

            } elseif ($password !== $admin["password"]) {

                $error = "La contraseña no coincide.";

            } else {

                session_regenerate_id(true);

                unset(
                    $_SESSION["cliente_id"],
                    $_SESSION["cliente_nombre"],
                    $_SESSION["empleado_id"],
                    $_SESSION["empleado_nombre"],
                    $_SESSION["empleado_usuario"]
                );

                $_SESSION["admin_id"] = $admin["id_admin"];
                $_SESSION["admin_nombre"] = $admin["nombre"];
                $_SESSION["admin_usuario"] = $admin["usuario"];
                $_SESSION["rol"] = "administrador";

                $stmt->close();

                header("Location: admin/dashboard.php");
                exit;
            }

            $stmt->close();
        }

        // ======================================
        // EMPLEADO (SIN HASH)
        // ======================================

        elseif ($tipo === "empleado") {

            $sql = "SELECT id_empleado, nombre, usuario, password, estado
                    FROM empleados
                    WHERE usuario = ?
                    LIMIT 1";

            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("s", $identificador);
            $stmt->execute();

            $resultado = $stmt->get_result();
            $empleado = $resultado->fetch_assoc();

            if (!$empleado) {

                $error = "El nombre de usuario no existe.";

            } elseif ($password !== $empleado["password"]) {

                $error = "La contraseña no coincide.";

            } elseif ($empleado["estado"] !== "Activo") {

                $error = "Tu cuenta está inactiva. Contacta al administrador.";

            } else {

                session_regenerate_id(true);

                unset(
                    $_SESSION["admin_id"],
                    $_SESSION["admin_nombre"],
                    $_SESSION["admin_usuario"],
                    $_SESSION["cliente_id"],
                    $_SESSION["cliente_nombre"]
                );

                $_SESSION["empleado_id"] = $empleado["id_empleado"];
                $_SESSION["empleado_nombre"] = $empleado["nombre"];
                $_SESSION["empleado_usuario"] = $empleado["usuario"];
                $_SESSION["rol"] = "empleado";

                $stmt->close();

                header("Location: empleado/dashboard.php");
                exit;
            }

            $stmt->close();
        }

        // ======================================
        // TIPO DE CUENTA INVÁLIDO
        // ======================================

        else {
            $error = "Selecciona un tipo de cuenta válido.";
        }
    }
}
?>


<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión | PetCare</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            background: #eaf6ef;
            font-family: Arial, sans-serif;
            color: #263b32;
        }

        .login-container {
            width: 100%;
            max-width: 470px;
            padding: 40px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 8px 30px rgba(0,0,0,.10);
        }

        h2 {
            text-align: center;
            color: #176344;
            margin-bottom: 8px;
            font-size: 28px;
        }

        .descripcion {
            text-align: center;
            color: #68766e;
            margin-bottom: 28px;
            font-size: 17px;
        }

        label {
            display: block;
            margin: 17px 0 8px;
            font-weight: bold;
            font-size: 16px;
        }

        input, select {
            width: 100%;
            padding: 15px;
            border: 1px solid #d5e2da;
            border-radius: 9px;
            font-size: 16px;
            outline: none;
            background: white;
        }

        input:focus, select:focus {
            border-color: #27865b;
            box-shadow: 0 0 0 3px rgba(39,134,91,.08);
        }

        button {
            width: 100%;
            padding: 16px;
            margin-top: 28px;
            border: none;
            border-radius: 9px;
            background: #27865b;
            color: white;
            font-size: 17px;
            font-weight: bold;
            cursor: pointer;
            transition: .3s;
        }

        button:hover {
            background: #176344;
        }

        .error {
            background: #ffe8e8;
            color: #b42318;
            padding: 13px;
            border-radius: 8px;
            margin: 15px 0;
            text-align: center;
            font-size: 14px;
        }

        .links {
            text-align: center;
            margin-top: 21px;
            font-size: 15px;
        }

        .links a {
            color: #27865b;
            text-decoration: none;
            font-weight: bold;
        }

        .links a:hover {
            color: #176344;
            text-decoration: underline;
        }

        @media(max-width: 480px) {
            .login-container {
                padding: 28px 22px;
            }

            h2 {
                font-size: 25px;
            }
        }
    </style>
</head>

<body>

<div class="login-container">

    <h2>PetCare</h2>
    <p class="descripcion">Accede a tu cuenta</p>

    <?php if ($error !== ""): ?>
        <div class="error">
            <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">

        <label for="tipo">Tipo de cuenta</label>

        <select name="tipo" id="tipo" onchange="cambiarFormulario()" required>
            <option value="cliente" <?= $tipo === "cliente" ? "selected" : "" ?>>
                Cliente
            </option>

            <option value="empleado" <?= $tipo === "empleado" ? "selected" : "" ?>>
                Empleado
            </option>

            <option value="admin" <?= $tipo === "admin" ? "selected" : "" ?>>
                Administrador
            </option>
        </select>

        <label id="labelIdentificador" for="identificador">
            Correo electrónico
        </label>

        <input
            type="text"
            name="identificador"
            id="identificador"
            placeholder="Ingresa tu correo electrónico"
            value="<?= htmlspecialchars($_POST["identificador"] ?? "", ENT_QUOTES, "UTF-8") ?>"
            required
        >

        <label for="password">Contraseña</label>

        <input
            type="password"
            name="password"
            id="password"
            placeholder="Ingresa tu contraseña"
            required
        >

        <button type="submit">Iniciar sesión</button>

    </form>

    <div class="links" id="linkRegistro">
        ¿No tienes una cuenta?
        <a href="registro.php">Regístrate aquí</a>
    </div>

    <div class="links">
        <a href="index.php">Volver al inicio</a>
    </div>

</div>

<script>
    function cambiarFormulario() {

        const tipo = document.getElementById("tipo").value;
        const label = document.getElementById("labelIdentificador");
        const input = document.getElementById("identificador");
        const registro = document.getElementById("linkRegistro");

        if (tipo === "cliente") {
            label.textContent = "Correo electrónico";
            input.placeholder = "Ingresa tu correo electrónico";
            input.type = "email";
            registro.style.display = "block";
        } else {
            label.textContent = "Nombre de usuario";
            input.placeholder = "Ingresa tu usuario";
            input.type = "text";
            registro.style.display = "none";
        }
    }

    cambiarFormulario();
</script>

</body>
</html>
