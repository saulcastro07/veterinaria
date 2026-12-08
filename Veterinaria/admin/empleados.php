
<?php
session_start();
require_once "../Conexion.php";

// ======================================
// VALIDAR ACCESO DE ADMINISTRADOR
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

// ======================================
// FUNCIONES
// ======================================

function limpiar($valor) {
    return htmlspecialchars((string)$valor, ENT_QUOTES, "UTF-8");
}

// ======================================
// PROCESAR FORMULARIOS
// ======================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $accion = $_POST["accion"] ?? "";

    // ==================================
    // REGISTRAR EMPLEADO
    // ==================================

    if ($accion === "registrar") {

        $nombre = trim($_POST["nombre"] ?? "");
        $apellido = trim($_POST["apellido"] ?? "");
        $usuario = trim($_POST["usuario"] ?? "");
        $correo = trim($_POST["correo"] ?? "");
        $telefono = trim($_POST["telefono"] ?? "");
        $password = $_POST["password"] ?? "";
        $puesto = trim($_POST["puesto"] ?? "");
        $tipo_usuario = $_POST["tipo_usuario"] ?? "Temporal";

        if (
            $nombre === "" || $apellido === "" ||
            $usuario === "" || $correo === "" ||
            $password === "" || $puesto === ""
        ) {
            $error = "Completa todos los campos obligatorios.";

        } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $error = "Ingresa un correo electrónico válido.";

        } elseif (!in_array($tipo_usuario, ["Fijo", "Temporal"], true)) {
            $error = "Selecciona un tipo de empleado válido.";

        } else {

            $sql = "INSERT INTO empleados
                    (nombre, apellido, usuario, correo, telefono,
                     password, puesto, estado, tipo_usuario)
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'Activo', ?)";

            $stmt = $conexion->prepare($sql);

            if ($stmt) {

                $stmt->bind_param(
                    "ssssssss",
                    $nombre,
                    $apellido,
                    $usuario,
                    $correo,
                    $telefono,
                    $password,
                    $puesto,
                    $tipo_usuario
                );

                if ($stmt->execute()) {
                    $mensaje = "Empleado registrado correctamente.";
                } else {
                    $error = "No se pudo registrar. Verifica que el usuario y correo no estén registrados.";
                }

                $stmt->close();

            } else {
                $error = "Error al preparar el registro.";
            }
        }
    }

    // ==================================
    // EDITAR EMPLEADO
    // ==================================

    elseif ($accion === "editar") {

        $id = (int)($_POST["id_empleado"] ?? 0);

        $nombre = trim($_POST["nombre"] ?? "");
        $apellido = trim($_POST["apellido"] ?? "");
        $usuario = trim($_POST["usuario"] ?? "");
        $correo = trim($_POST["correo"] ?? "");
        $telefono = trim($_POST["telefono"] ?? "");
        $password = $_POST["password"] ?? "";
        $puesto = trim($_POST["puesto"] ?? "");
        $tipo_usuario = $_POST["tipo_usuario"] ?? "";

        if (
            $id <= 0 || $nombre === "" || $apellido === "" ||
            $usuario === "" || $correo === "" || $puesto === ""
        ) {
            $error = "Completa correctamente los datos del empleado.";

        } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $error = "Ingresa un correo electrónico válido.";

        } elseif (!in_array($tipo_usuario, ["Fijo", "Temporal"], true)) {
            $error = "Tipo de empleado inválido.";

        } else {

            if ($password !== "") {

                $sql = "UPDATE empleados
                        SET nombre = ?, apellido = ?, usuario = ?,
                            correo = ?, telefono = ?, password = ?,
                            puesto = ?, tipo_usuario = ?
                        WHERE id_empleado = ?";

                $stmt = $conexion->prepare($sql);

                if ($stmt) {
                    $stmt->bind_param(
                        "ssssssssi",
                        $nombre,
                        $apellido,
                        $usuario,
                        $correo,
                        $telefono,
                        $password,
                        $puesto,
                        $tipo_usuario,
                        $id
                    );
                }

            } else {

                $sql = "UPDATE empleados
                        SET nombre = ?, apellido = ?, usuario = ?,
                            correo = ?, telefono = ?, puesto = ?,
                            tipo_usuario = ?
                        WHERE id_empleado = ?";

                $stmt = $conexion->prepare($sql);

                if ($stmt) {
                    $stmt->bind_param(
                        "sssssssi",
                        $nombre,
                        $apellido,
                        $usuario,
                        $correo,
                        $telefono,
                        $puesto,
                        $tipo_usuario,
                        $id
                    );
                }
            }

            if (!$stmt) {
                $error = "Error al preparar la modificación.";
            } elseif ($stmt->execute()) {
                $mensaje = "Empleado actualizado correctamente.";
            } else {
                $error = "No se pudo actualizar. Revisa que el usuario y correo no estén duplicados.";
            }

            if ($stmt) {
                $stmt->close();
            }
        }
    }

    // ==================================
    // CAMBIAR ESTADO DEL EMPLEADO
    // ==================================

    elseif ($accion === "estado") {

        $id = (int)($_POST["id_empleado"] ?? 0);
        $nuevo_estado = $_POST["estado"] ?? "";

        if ($id <= 0 || !in_array($nuevo_estado, ["Activo", "Baja"], true)) {
            $error = "Datos de estado inválidos.";

        } elseif ($id === (int)$_SESSION["admin_id"]) {
            // Esta comparación no es válida para relacionar IDs de tablas
            // diferentes; el administrador no pertenece a empleados.
            $error = "No se pudo cambiar el estado.";

        } else {

            if ($nuevo_estado === "Baja") {
                $sql = "UPDATE empleados
                        SET estado = 'Baja', fecha_baja = NOW()
                        WHERE id_empleado = ?";
            } else {
                $sql = "UPDATE empleados
                        SET estado = 'Activo', fecha_baja = NULL
                        WHERE id_empleado = ?";
            }

            $stmt = $conexion->prepare($sql);

            if ($stmt) {
                $stmt->bind_param("i", $id);

                if ($stmt->execute() && $stmt->affected_rows >= 0) {
                    $mensaje = "Estado del empleado actualizado.";
                } else {
                    $error = "No se pudo cambiar el estado.";
                }

                $stmt->close();
            } else {
                $error = "Error al preparar el cambio de estado.";
            }
        }
    }
}

// ======================================
// BUSCADOR
// ======================================

$busqueda = trim($_GET["buscar"] ?? "");

if ($busqueda !== "") {

    $buscar_sql = "%" . $busqueda . "%";

    $sql = "SELECT *
            FROM empleados
            WHERE nombre LIKE ?
               OR apellido LIKE ?
               OR usuario LIKE ?
               OR correo LIKE ?
               OR puesto LIKE ?
            ORDER BY id_empleado DESC";

    $stmt = $conexion->prepare($sql);
    $stmt->bind_param(
        "sssss",
        $buscar_sql,
        $buscar_sql,
        $buscar_sql,
        $buscar_sql,
        $buscar_sql
    );

    $stmt->execute();
    $empleados = $stmt->get_result();

} else {

    $sql = "SELECT *
            FROM empleados
            ORDER BY id_empleado DESC";

    $empleados = $conexion->query($sql);
}

// ======================================
// CONTADORES
// ======================================

$total = $conexion->query(
    "SELECT COUNT(*) AS total FROM empleados"
)->fetch_assoc()["total"];

$activos = $conexion->query(
    "SELECT COUNT(*) AS total FROM empleados WHERE estado = 'Activo'"
)->fetch_assoc()["total"];

$bajas = $conexion->query(
    "SELECT COUNT(*) AS total FROM empleados WHERE estado = 'Baja'"
)->fetch_assoc()["total"];

$fijos = $conexion->query(
    "SELECT COUNT(*) AS total FROM empleados WHERE tipo_usuario = 'Fijo' AND estado = 'Activo'"
)->fetch_assoc()["total"];

$nombre_admin = $_SESSION["admin_nombre"] ?? "Administrador";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Empleados</title>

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
            grid-template-columns: repeat(4, 1fr);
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
            min-width: 850px;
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

        .estado {
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
        }

        .activo {
            background: #e1f5e8;
            color: #237747;
        }

        .baja {
            background: #fde8e8;
            color: #b42318;
        }

        .tipo {
            background: #eaf2fa;
            color: #285b85;
            padding: 5px 9px;
            border-radius: 15px;
            font-size: 11px;
        }

        .acciones {
            display: flex;
            gap: 7px;
            align-items: center;
        }

        .btn-accion {
            padding: 7px 10px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
        }

        .btn-editar {
            background: #eaf6ef;
            color: #176344;
        }

        .btn-baja {
            background: #fdecec;
            color: #b42318;
        }

        .btn-activar {
            background: #e1f5e8;
            color: #237747;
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
            max-width: 650px;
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

        .campo input, .campo select {
            padding: 11px;
            border: 1px solid #d8e5dc;
            border-radius: 8px;
            width: 100%;
            box-sizing: border-box;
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

        @media(max-width: 900px) {
            .estadisticas {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media(max-width: 550px) {
            .form-grid {
                grid-template-columns: 1fr;
            }

            .campo.completo {
                grid-column: auto;
            }

            .estadisticas {
                grid-template-columns: 1fr 1fr;
            }
        }
    </style>
</head>

<body>

<div class="panel-layout">

    <!-- =================================
         BARRA LATERAL
    ================================== -->

    <aside class="sidebar">

        <div class="logo">
            
            <small>Panel administrativo</small>
        </div>

        <div class="menu-titulo">MENÚ PRINCIPAL</div>

        <nav class="menu">
            <a href="dashboard.php">Inicio</a>
            <a href="empleados.php" class="activo">Empleados</a>
            <a href="clientes.php">Clientes</a>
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

    <!-- =================================
         CONTENIDO PRINCIPAL
    ================================== -->

    <main class="contenido">

        <header class="topbar">
            <div>
                <strong>Gestión de empleados</strong>
            </div>

            <div class="usuario">
                <div class="avatar">A</div>
                <span><?php echo limpiar($nombre_admin); ?></span>
            </div>
        </header>

        <section class="contenido-principal">

            <div class="encabezado-pagina">

                <div>
                    <h1>Empleados</h1>
                    <p>Administra el personal de la veterinaria.</p>
                </div>

                <button class="btn-verde" onclick="abrirRegistro()">
                    + Registrar empleado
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
                    <span>Total de empleados</span>
                    <h2><?php echo (int)$total; ?></h2>
                </div>

                <div class="estadistica">
                    <span>Empleados activos</span>
                    <h2><?php echo (int)$activos; ?></h2>
                </div>

                <div class="estadistica">
                    <span>Empleados de baja</span>
                    <h2><?php echo (int)$bajas; ?></h2>
                </div>

                <div class="estadistica">
                    <span>Empleados fijos activos</span>
                    <h2><?php echo (int)$fijos; ?></h2>
                </div>

            </div>

            <!-- TABLA -->

            <div class="contenedor-tabla">

                <h3>Personal registrado</h3>

                <form method="GET" class="barra-busqueda">

                    <input
                        type="text"
                        name="buscar"
                        placeholder="Buscar por nombre, usuario o puesto..."
                        value="<?php echo limpiar($busqueda); ?>"
                    >

                    <button class="btn-verde" type="submit">
                        Buscar
                    </button>

                    <a href="empleados.php" class="btn-cancelar">
                        Limpiar
                    </a>

                </form>

                <table>

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Empleado</th>
                            <th>Usuario</th>
                            <th>Correo</th>
                            <th>Puesto</th>
                            <th>Tipo</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($empleados && $empleados->num_rows > 0): ?>

                        <?php while ($empleado = $empleados->fetch_assoc()): ?>

                            <tr>

                                <td>
                                    #<?php echo (int)$empleado["id_empleado"]; ?>
                                </td>

                                <td>
                                    <strong>
                                        <?php
                                        echo limpiar(
                                            $empleado["nombre"] . " " .
                                            $empleado["apellido"]
                                        );
                                        ?>
                                    </strong>
                                </td>

                                <td><?php echo limpiar($empleado["usuario"]); ?></td>

                                <td><?php echo limpiar($empleado["correo"]); ?></td>

                                <td><?php echo limpiar($empleado["puesto"]); ?></td>

                                <td>
                                    <span class="tipo">
                                        <?php echo limpiar($empleado["tipo_usuario"]); ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if ($empleado["estado"] === "Activo"): ?>
                                        <span class="estado activo">Activo</span>
                                    <?php else: ?>
                                        <span class="estado baja">Baja</span>
                                    <?php endif; ?>
                                </td>

                                <td>

                                    <div class="acciones">

                                        <button
                                            type="button"
                                            class="btn-accion btn-editar"
                                            onclick='abrirEdicion(
                                                <?php echo json_encode($empleado, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>
                                            )'
                                        >
                                            Editar
                                        </button>

                                        <form method="POST"
                                              onsubmit="return confirm('¿Deseas cambiar el estado de este empleado?');">

                                            <input type="hidden" name="accion" value="estado">

                                            <input
                                                type="hidden"
                                                name="id_empleado"
                                                value="<?php echo (int)$empleado["id_empleado"]; ?>"
                                            >

                                            <?php if ($empleado["estado"] === "Activo"): ?>

                                                <input type="hidden" name="estado" value="Baja">

                                                <button type="submit" class="btn-accion btn-baja">
                                                    Dar de baja
                                                </button>

                                            <?php else: ?>

                                                <input type="hidden" name="estado" value="Activo">

                                                <button type="submit" class="btn-accion btn-activar">
                                                    Activar
                                                </button>

                                            <?php endif; ?>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8" class="sin-resultados">
                                No se encontraron empleados registrados.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

<!-- =====================================
     MODAL REGISTRAR / EDITAR
====================================== -->

<div class="modal" id="modalEmpleado">

    <div class="modal-contenido">

        <h2 id="tituloModal">Registrar empleado</h2>

        <form method="POST" id="formEmpleado">

            <input type="hidden" name="accion" id="accion" value="registrar">

            <input type="hidden" name="id_empleado" id="id_empleado">

            <div class="form-grid">

                <div class="campo">
                    <label>Nombre *</label>
                    <input type="text" name="nombre" id="nombre" required>
                </div>

                <div class="campo">
                    <label>Apellido *</label>
                    <input type="text" name="apellido" id="apellido" required>
                </div>

                <div class="campo">
                    <label>Usuario *</label>
                    <input type="text" name="usuario" id="usuario" required>
                </div>

                <div class="campo">
                    <label>Correo electrónico *</label>
                    <input type="email" name="correo" id="correo" required>
                </div>

                <div class="campo">
                    <label>Teléfono</label>
                    <input type="text" name="telefono" id="telefono">
                </div>

                <div class="campo">
                    <label>Contraseña *</label>
                    <input
                        type="password"
                        name="password"
                        id="password"
                        placeholder="Escribe una contraseña"
                    >
                    <small id="ayudaPassword">
                        Obligatoria para nuevos empleados.
                    </small>
                </div>

                <div class="campo">
                    <label>Puesto *</label>
                    <input
                        type="text"
                        name="puesto"
                        id="puesto"
                        placeholder="Ej. Recepcionista"
                        required
                    >
                </div>

                <div class="campo">
                    <label>Tipo de empleado *</label>
                    <select name="tipo_usuario" id="tipo_usuario" required>
                        <option value="Temporal">Temporal</option>
                        <option value="Fijo">Fijo</option>
                    </select>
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
                    Guardar empleado
                </button>

            </div>

        </form>

    </div>

</div>

<script>

const modal = document.getElementById("modalEmpleado");

function abrirRegistro() {

    document.getElementById("formEmpleado").reset();

    document.getElementById("tituloModal").textContent =
        "Registrar empleado";

    document.getElementById("accion").value = "registrar";
    document.getElementById("id_empleado").value = "";

    document.getElementById("password").required = true;
    document.getElementById("password").value = "";
    document.getElementById("password").placeholder =
        "Escribe una contraseña";

    document.getElementById("ayudaPassword").textContent =
        "Obligatoria para nuevos empleados.";

    modal.style.display = "flex";
}

function abrirEdicion(empleado) {

    document.getElementById("tituloModal").textContent =
        "Editar empleado";

    document.getElementById("accion").value = "editar";

    document.getElementById("id_empleado").value =
        empleado.id_empleado;

    document.getElementById("nombre").value =
        empleado.nombre;

    document.getElementById("apellido").value =
        empleado.apellido;

    document.getElementById("usuario").value =
        empleado.usuario;

    document.getElementById("correo").value =
        empleado.correo;

    document.getElementById("telefono").value =
        empleado.telefono || "";

    document.getElementById("puesto").value =
        empleado.puesto;

    document.getElementById("tipo_usuario").value =
        empleado.tipo_usuario;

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
