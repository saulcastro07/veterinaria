
<?php
session_start();
require_once "../Conexion.php";

// ======================================
// VALIDAR ADMINISTRADOR
// ======================================

if (
    !isset($_SESSION["admin_id"]) ||
    ($_SESSION["rol"] ?? "") !== "administrador"
) {
    header("Location: ../acceso.php");
    exit;
}

$mensaje = "";
$error = "";

function limpiar($valor) {
    return htmlspecialchars((string)$valor, ENT_QUOTES, "UTF-8");
}

// ======================================
// REGISTRAR Y EDITAR CLIENTES
// ======================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $accion = $_POST["accion"] ?? "";

    $nombre = trim($_POST["nombre"] ?? "");
    $apellido = trim($_POST["apellido"] ?? "");
    $correo = trim($_POST["correo"] ?? "");
    $telefono = trim($_POST["telefono"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($accion === "registrar" || $accion === "editar") {

        if (
            $nombre === "" ||
            $apellido === "" ||
            $correo === ""
        ) {
            $error = "Completa los campos obligatorios.";

        } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $error = "Ingresa un correo electrónico válido.";

        } else {

            // ==================================
            // REGISTRAR CLIENTE
            // ==================================

            if ($accion === "registrar") {

                if ($password === "") {
                    $error = "La contraseña es obligatoria para registrar un cliente.";

                } else {

                    $password_hash = password_hash($password, PASSWORD_DEFAULT);

                    $sql = "INSERT INTO clientes
                            (nombre, apellido, correo, telefono, password)
                            VALUES (?, ?, ?, ?, ?)";

                    $stmt = $conexion->prepare($sql);

                    if ($stmt) {

                        $stmt->bind_param(
                            "sssss",
                            $nombre,
                            $apellido,
                            $correo,
                            $telefono,
                            $password_hash
                        );

                        if ($stmt->execute()) {
                            $mensaje = "Cliente registrado correctamente.";
                        } else {
                            $error = "No se pudo registrar. Verifica que el correo no esté registrado.";
                        }

                        $stmt->close();

                    } else {
                        $error = "Error al preparar el registro.";
                    }
                }
            }

            // ==================================
            // EDITAR CLIENTE
            // ==================================

            elseif ($accion === "editar") {

                $id_cliente = (int)($_POST["id_cliente"] ?? 0);

                if ($id_cliente <= 0) {
                    $error = "El cliente seleccionado no es válido.";

                } else {

                    if ($password !== "") {

                        $password_hash = password_hash(
                            $password,
                            PASSWORD_DEFAULT
                        );

                        $sql = "UPDATE clientes
                                SET nombre = ?,
                                    apellido = ?,
                                    correo = ?,
                                    telefono = ?,
                                    password = ?
                                WHERE id_cliente = ?";

                        $stmt = $conexion->prepare($sql);

                        if ($stmt) {
                            $stmt->bind_param(
                                "sssssi",
                                $nombre,
                                $apellido,
                                $correo,
                                $telefono,
                                $password_hash,
                                $id_cliente
                            );
                        }

                    } else {

                        $sql = "UPDATE clientes
                                SET nombre = ?,
                                    apellido = ?,
                                    correo = ?,
                                    telefono = ?
                                WHERE id_cliente = ?";

                        $stmt = $conexion->prepare($sql);

                        if ($stmt) {
                            $stmt->bind_param(
                                "ssssi",
                                $nombre,
                                $apellido,
                                $correo,
                                $telefono,
                                $id_cliente
                            );
                        }
                    }

                    if (!$stmt) {
                        $error = "Error al preparar la modificación.";

                    } elseif ($stmt->execute()) {
                        $mensaje = "Información del cliente actualizada correctamente.";

                    } else {
                        $error = "No se pudo actualizar. Verifica que el correo no esté registrado por otro cliente.";
                    }

                    if ($stmt) {
                        $stmt->close();
                    }
                }
            }
        }
    }
}

// ======================================
// BUSCADOR DE CLIENTES
// ======================================

$busqueda = trim($_GET["buscar"] ?? "");

if ($busqueda !== "") {

    $buscar_sql = "%" . $busqueda . "%";

    $sql = "SELECT id_cliente, nombre, apellido, correo,
                   telefono, fecha_registro
            FROM clientes
            WHERE nombre LIKE ?
               OR apellido LIKE ?
               OR correo LIKE ?
               OR telefono LIKE ?
            ORDER BY id_cliente DESC";

    $stmt = $conexion->prepare($sql);

    $stmt->bind_param(
        "ssss",
        $buscar_sql,
        $buscar_sql,
        $buscar_sql,
        $buscar_sql
    );

    $stmt->execute();
    $clientes = $stmt->get_result();

} else {

    $sql = "SELECT id_cliente, nombre, apellido, correo,
                   telefono, fecha_registro
            FROM clientes
            ORDER BY id_cliente DESC";

    $clientes = $conexion->query($sql);
}

// ======================================
// ESTADÍSTICAS
// ======================================

$resultado_total = $conexion->query(
    "SELECT COUNT(*) AS total FROM clientes"
);

$total_clientes = $resultado_total
    ? (int)$resultado_total->fetch_assoc()["total"]
    : 0;

$resultado_mes = $conexion->query(
    "SELECT COUNT(*) AS total
     FROM clientes
     WHERE YEAR(fecha_registro) = YEAR(CURRENT_DATE())
       AND MONTH(fecha_registro) = MONTH(CURRENT_DATE())"
);

$clientes_mes = $resultado_mes
    ? (int)$resultado_mes->fetch_assoc()["total"]
    : 0;

$nombre_admin = $_SESSION["admin_nombre"] ?? "Administrador";
?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Clientes</title>

    <link rel="stylesheet" href="panel.css">

    <style>

        .encabezado-pagina {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
        }

        .encabezado-pagina h1 {
            margin: 0;
            color: #176344;
            font-size: 27px;
        }

        .encabezado-pagina p {
            color: #68766e;
            margin: 7px 0 0;
        }

        .btn-verde {
            background: #27865b;
            color: white;
            border: none;
            padding: 11px 18px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
        }

        .btn-verde:hover {
            background: #176344;
        }

        .estadisticas {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }

        .estadistica {
            background: white;
            border-radius: 12px;
            padding: 20px;
            border: 1px solid #e4eee7;
        }

        .estadistica span {
            color: #68766e;
            font-size: 13px;
        }

        .estadistica h2 {
            color: #176344;
            margin: 10px 0 0;
            font-size: 28px;
        }

        .contenedor-tabla {
            background: white;
            border-radius: 12px;
            padding: 20px;
            border: 1px solid #e4eee7;
            overflow-x: auto;
        }

        .barra-busqueda {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .barra-busqueda input {
            flex: 1;
            min-width: 150px;
            padding: 11px;
            border: 1px solid #d8e5dc;
            border-radius: 8px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        th, td {
            padding: 14px 12px;
            text-align: left;
            border-bottom: 1px solid #edf1ee;
            font-size: 13px;
        }

        th {
            color: #176344;
            background: #f1f8f3;
        }

        .cliente-nombre {
            color: #263b32;
            font-weight: 600;
        }

        .cliente-inicial {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: #e1f5e8;
            color: #176344;
            font-weight: bold;
            margin-right: 8px;
        }

        .btn-editar {
            background: #eaf6ef;
            color: #176344;
            border: none;
            padding: 8px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
        }

        .mensaje {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 18px;
        }

        .mensaje-ok {
            background: #e1f5e8;
            color: #237747;
        }

        .mensaje-error {
            background: #fdecec;
            color: #b42318;
        }

        .modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,.45);
            z-index: 1000;
            justify-content: center;
            align-items: center;
            padding: 15px;
        }

        .modal-contenido {
            background: white;
            width: 100%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            padding: 25px;
            border-radius: 14px;
        }

        .modal-contenido h2 {
            color: #176344;
            margin-top: 0;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .campo {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .campo.completo {
            grid-column: 1 / -1;
        }

        .campo label {
            font-size: 13px;
            font-weight: 600;
            color: #344b3e;
        }

        .campo input {
            padding: 11px;
            border: 1px solid #d8e5dc;
            border-radius: 8px;
            width: 100%;
            box-sizing: border-box;
        }

        .campo small {
            color: #68766e;
        }

        .modal-botones {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 22px;
        }

        .btn-cancelar {
            background: #edf1ee;
            color: #344b3e;
            padding: 10px 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
        }

        .sin-resultados {
            text-align: center;
            padding: 30px;
            color: #68766e;
        }

        @media(max-width: 600px) {
            .form-grid {
                grid-template-columns: 1fr;
            }

            .campo.completo {
                grid-column: auto;
            }

            .estadisticas {
                grid-template-columns: 1fr;
            }
        }

    </style>

</head>

<body>

<div class="panel-layout">

    <!-- BARRA LATERAL -->

    <aside class="sidebar">

        <div class="logo">
            
            <small>Panel administrativo</small>
        </div>

        <div class="menu-titulo">MENÚ PRINCIPAL</div>

        <nav class="menu">

            <a href="dashboard.php">Inicio</a>
            <a href="empleados.php">Empleados</a>
            <a href="clientes.php" class="activo">Clientes</a>
            <a href="productos.php">Productos</a>
            <a href="citas.php">Citas</a>
            <a href="mascotas.php">Mascotas</a>
            <a href="pacientes.php">Pacientes</a>
            <a href="pedidos.php">Pedidos</a>
            <a href="actividad.php">Actividad</a>
            <a href="reportes.php">Reportes</a>

        </nav>

        <div class="sidebar-footer">
            <a href="logout.php">Cerrar sesión</a>
        </div>

    </aside>

    <!-- CONTENIDO -->

    <main class="contenido">

        <header class="topbar">

            <div>
                <strong>Gestión de clientes</strong>
            </div>

            <div class="usuario">
                <div class="avatar">A</div>
                <span><?php echo limpiar($nombre_admin); ?></span>
            </div>

        </header>

        <section class="contenido-principal">

            <div class="encabezado-pagina">

                <div>
                    <h1>Clientes</h1>
                    <p>Consulta y administra los clientes registrados.</p>
                </div>

                <button class="btn-verde" onclick="abrirRegistro()">
                    + Registrar cliente
                </button>

            </div>

            <!-- MENSAJES -->

            <?php if ($mensaje !== ""): ?>
                <div class="mensaje mensaje-ok">
                    <?php echo limpiar($mensaje); ?>
                </div>
            <?php endif; ?>

            <?php if ($error !== ""): ?>
                <div class="mensaje mensaje-error">
                    <?php echo limpiar($error); ?>
                </div>
            <?php endif; ?>

            <!-- ESTADÍSTICAS -->

            <div class="estadisticas">

                <div class="estadistica">
                    <span>Total de clientes registrados</span>
                    <h2><?php echo $total_clientes; ?></h2>
                </div>

                <div class="estadistica">
                    <span>Clientes registrados este mes</span>
                    <h2><?php echo $clientes_mes; ?></h2>
                </div>

            </div>

            <!-- TABLA DE CLIENTES -->

            <div class="contenedor-tabla">

                <h3>Directorio de clientes</h3>

                <form method="GET" class="barra-busqueda">

                    <input
                        type="text"
                        name="buscar"
                        placeholder="Buscar por nombre, correo o teléfono..."
                        value="<?php echo limpiar($busqueda); ?>"
                    >

                    <button type="submit" class="btn-verde">
                        Buscar
                    </button>

                    <a href="clientes.php" class="btn-cancelar">
                        Limpiar
                    </a>

                </form>

                <table>

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Cliente</th>
                            <th>Correo electrónico</th>
                            <th>Teléfono</th>
                            <th>Fecha de registro</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($clientes && $clientes->num_rows > 0): ?>

                        <?php while ($cliente = $clientes->fetch_assoc()): ?>

                            <tr>

                                <td>
                                    #<?php echo (int)$cliente["id_cliente"]; ?>
                                </td>

                                <td>

                                    <span class="cliente-inicial">
                                        <?php
                                        echo limpiar(
                                            strtoupper(
                                                substr($cliente["nombre"], 0, 1)
                                            )
                                        );
                                        ?>
                                    </span>

                                    <span class="cliente-nombre">
                                        <?php
                                        echo limpiar(
                                            $cliente["nombre"] . " " .
                                            $cliente["apellido"]
                                        );
                                        ?>
                                    </span>

                                </td>

                                <td>
                                    <?php echo limpiar($cliente["correo"]); ?>
                                </td>

                                <td>
                                    <?php echo limpiar($cliente["telefono"] ?: "No registrado"); ?>
                                </td>

                                <td>
                                    <?php
                                    echo $cliente["fecha_registro"]
                                        ? date(
                                            "d/m/Y",
                                            strtotime($cliente["fecha_registro"])
                                        )
                                        : "Sin fecha";
                                    ?>
                                </td>

                                <td>

                                    <button
                                        type="button"
                                        class="btn-editar"
                                        onclick='abrirEdicion(
                                            <?php echo json_encode(
                                                $cliente,
                                                JSON_HEX_TAG |
                                                JSON_HEX_APOS |
                                                JSON_HEX_QUOT |
                                                JSON_HEX_AMP
                                            ); ?>
                                        )'
                                    >
                                        Editar
                                    </button>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="sin-resultados">
                                No se encontraron clientes registrados.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

<!-- MODAL DE REGISTRO Y EDICIÓN -->

<div class="modal" id="modalCliente">

    <div class="modal-contenido">

        <h2 id="tituloModal">Registrar cliente</h2>

        <form method="POST" id="formCliente">

            <input type="hidden" name="accion" id="accion" value="registrar">

            <input type="hidden" name="id_cliente" id="id_cliente">

            <div class="form-grid">

                <div class="campo">
                    <label>Nombre *</label>
                    <input type="text" name="nombre" id="nombre" required>
                </div>

                <div class="campo">
                    <label>Apellido *</label>
                    <input type="text" name="apellido" id="apellido" required>
                </div>

                <div class="campo completo">
                    <label>Correo electrónico *</label>
                    <input type="email" name="correo" id="correo" required>
                </div>

                <div class="campo">
                    <label>Teléfono</label>
                    <input type="text" name="telefono" id="telefono">
                </div>

                <div class="campo">
                    <label>Contraseña</label>
                    <input
                        type="password"
                        name="password"
                        id="password"
                        placeholder="Contraseña del cliente"
                    >
                    <small id="ayudaPassword">
                        Obligatoria para nuevos clientes.
                    </small>
                </div>

            </div>

            <div class="modal-botones">

                <button
                    type="button"
                    class="btn-cancelar"
                    onclick="cerrarModal()"
                >
                    Cancelar
                </button>

                <button type="submit" class="btn-verde">
                    Guardar cliente
                </button>

            </div>

        </form>

    </div>

</div>

<script>

const modal = document.getElementById("modalCliente");

function abrirRegistro() {

    document.getElementById("formCliente").reset();

    document.getElementById("tituloModal").textContent =
        "Registrar cliente";

    document.getElementById("accion").value = "registrar";
    document.getElementById("id_cliente").value = "";

    document.getElementById("password").required = true;
    document.getElementById("password").placeholder =
        "Contraseña del cliente";

    document.getElementById("ayudaPassword").textContent =
        "Obligatoria para nuevos clientes.";

    modal.style.display = "flex";
}

function abrirEdicion(cliente) {

    document.getElementById("tituloModal").textContent =
        "Editar cliente";

    document.getElementById("accion").value = "editar";

    document.getElementById("id_cliente").value =
        cliente.id_cliente;

    document.getElementById("nombre").value =
        cliente.nombre;

    document.getElementById("apellido").value =
        cliente.apellido;

    document.getElementById("correo").value =
        cliente.correo;

    document.getElementById("telefono").value =
        cliente.telefono || "";

    document.getElementById("password").value = "";
    document.getElementById("password").required = false;

    document.getElementById("password").placeholder =
        "Dejar vacío para conservar la contraseña";

    document.getElementById("ayudaPassword").textContent =
        "Solo escribe una contraseña si deseas cambiarla.";

    modal.style.display = "flex";
}

function cerrarModal() {
    modal.style.display = "none";
}

window.addEventListener("click", function(event) {

    if (event.target === modal) {
        cerrarModal();
    }

});

</script>

</body>
</html>
