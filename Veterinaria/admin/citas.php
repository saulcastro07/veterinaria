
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
// PROCESAR ACCIONES
// ======================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $accion = $_POST["accion"] ?? "";

    // ==================================
    // CAMBIAR ESTADO DE CITA
    // ==================================

    if ($accion === "estado") {

        $id_cita = (int)($_POST["id_cita"] ?? 0);
        $estado = $_POST["estado"] ?? "";

        $estados_validos = [
            "Pendiente",
            "Confirmada",
            "Cancelada"
        ];

        if (
            $id_cita <= 0 ||
            !in_array($estado, $estados_validos, true)
        ) {
            $error = "Los datos de la cita no son válidos.";

        } else {

            $sql = "UPDATE citas
                    SET estado = ?
                    WHERE id_cita = ?";

            $stmt = $conexion->prepare($sql);

            if ($stmt) {

                $stmt->bind_param("si", $estado, $id_cita);

                if ($stmt->execute()) {
                    $mensaje = "Estado de la cita actualizado correctamente.";
                } else {
                    $error = "No se pudo actualizar el estado de la cita.";
                }

                $stmt->close();

            } else {
                $error = "Error al preparar la actualización.";
            }
        }
    }

    // ==================================
    // EDITAR CITA
    // ==================================

    elseif ($accion === "editar") {

        $id_cita = (int)($_POST["id_cita"] ?? 0);
        $asunto = trim($_POST["asunto"] ?? "");
        $fecha = $_POST["fecha"] ?? "";
        $horario = $_POST["horario"] ?? "";
        $tipo_animal = trim($_POST["tipo_animal"] ?? "");
        $nombre_mascota = trim($_POST["nombre_mascota"] ?? "");
        $observaciones = trim($_POST["observaciones"] ?? "");

        $fecha_obj = DateTime::createFromFormat("Y-m-d", $fecha);
        $fecha_valida = $fecha_obj &&
            $fecha_obj->format("Y-m-d") === $fecha;

        $horario_valido = preg_match(
            '/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/',
            $horario
        );

        if (
            $id_cita <= 0 ||
            $asunto === "" ||
            !$fecha_valida ||
            !$horario_valido ||
            $tipo_animal === "" ||
            $nombre_mascota === ""
        ) {
            $error = "Verifica los datos obligatorios de la cita.";

        } else {

            $sql = "UPDATE citas
                    SET asunto = ?,
                        fecha = ?,
                        horario = ?,
                        tipo_animal = ?,
                        nombre_mascota = ?,
                        observaciones = ?
                    WHERE id_cita = ?";

            $stmt = $conexion->prepare($sql);

            if ($stmt) {

                $stmt->bind_param(
                    "ssssssi",
                    $asunto,
                    $fecha,
                    $horario,
                    $tipo_animal,
                    $nombre_mascota,
                    $observaciones,
                    $id_cita
                );

                if ($stmt->execute()) {
                    $mensaje = "Cita modificada correctamente.";
                } else {
                    $error = "No se pudo modificar la cita.";
                }

                $stmt->close();

            } else {
                $error = "Error al preparar la modificación.";
            }
        }
    }

    else {
        $error = "Acción no válida.";
    }
}

// ======================================
// FILTROS
// ======================================

$busqueda = trim($_GET["buscar"] ?? "");
$filtro_estado = $_GET["estado"] ?? "todos";
$fecha_desde = $_GET["desde"] ?? "";
$fecha_hasta = $_GET["hasta"] ?? "";

if (!in_array(
    $filtro_estado,
    ["todos", "Pendiente", "Confirmada", "Cancelada"],
    true
)) {
    $filtro_estado = "todos";
}

function fechaValida($fecha) {
    if ($fecha === "") {
        return true;
    }

    $d = DateTime::createFromFormat("Y-m-d", $fecha);

    return $d && $d->format("Y-m-d") === $fecha;
}

if (!fechaValida($fecha_desde)) {
    $fecha_desde = "";
}

if (!fechaValida($fecha_hasta)) {
    $fecha_hasta = "";
}

if (
    $fecha_desde !== "" &&
    $fecha_hasta !== "" &&
    $fecha_desde > $fecha_hasta
) {
    $fecha_hasta = "";
}

$condiciones = [];
$parametros = [];
$tipos = "";

// Buscar por cliente, correo, asunto o mascota
if ($busqueda !== "") {

    $condiciones[] = "(
        c.nombre LIKE ?
        OR c.apellido LIKE ?
        OR c.correo LIKE ?
        OR ci.asunto LIKE ?
        OR ci.nombre_mascota LIKE ?
        OR ci.tipo_animal LIKE ?
    )";

    $buscar_sql = "%" . $busqueda . "%";

    for ($i = 0; $i < 6; $i++) {
        $parametros[] = $buscar_sql;
        $tipos .= "s";
    }
}

// Filtrar por estado
if ($filtro_estado !== "todos") {
    $condiciones[] = "ci.estado = ?";
    $parametros[] = $filtro_estado;
    $tipos .= "s";
}

// Filtrar desde
if ($fecha_desde !== "") {
    $condiciones[] = "ci.fecha >= ?";
    $parametros[] = $fecha_desde;
    $tipos .= "s";
}

// Filtrar hasta
if ($fecha_hasta !== "") {
    $condiciones[] = "ci.fecha <= ?";
    $parametros[] = $fecha_hasta;
    $tipos .= "s";
}

// ======================================
// CONSULTAR CITAS
// ======================================

$sql = "SELECT
            ci.id_cita,
            ci.id_cliente,
            ci.asunto,
            ci.fecha,
            ci.horario,
            ci.tipo_animal,
            ci.nombre_mascota,
            ci.observaciones,
            ci.estado,
            ci.fecha_solicitud,
            c.nombre AS cliente_nombre,
            c.apellido AS cliente_apellido,
            c.correo,
            c.telefono
        FROM citas ci
        INNER JOIN clientes c
            ON ci.id_cliente = c.id_cliente";

if (!empty($condiciones)) {
    $sql .= " WHERE " . implode(" AND ", $condiciones);
}

$sql .= " ORDER BY ci.fecha DESC, ci.horario DESC";

if (!empty($parametros)) {

    $stmt = $conexion->prepare($sql);
    $stmt->bind_param($tipos, ...$parametros);
    $stmt->execute();

    $citas = $stmt->get_result();

} else {

    $citas = $conexion->query($sql);
}

// ======================================
// ESTADÍSTICAS GENERALES
// ======================================

$total_citas = (int)$conexion->query(
    "SELECT COUNT(*) AS total FROM citas"
)->fetch_assoc()["total"];

$pendientes = (int)$conexion->query(
    "SELECT COUNT(*) AS total
     FROM citas
     WHERE estado = 'Pendiente'"
)->fetch_assoc()["total"];

$confirmadas = (int)$conexion->query(
    "SELECT COUNT(*) AS total
     FROM citas
     WHERE estado = 'Confirmada'"
)->fetch_assoc()["total"];

$canceladas = (int)$conexion->query(
    "SELECT COUNT(*) AS total
     FROM citas
     WHERE estado = 'Cancelada'"
)->fetch_assoc()["total"];

$citas_hoy = (int)$conexion->query(
    "SELECT COUNT(*) AS total
     FROM citas
     WHERE fecha = CURDATE()
       AND estado != 'Cancelada'"
)->fetch_assoc()["total"];

$nombre_admin = $_SESSION["admin_nombre"] ?? "Administrador";

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Citas </title>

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

        .estadisticas {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 13px;
            margin-bottom: 25px;
        }

        .estadistica {
            background: white;
            border-radius: 12px;
            padding: 18px;
            border: 1px solid #e4eee7;
        }

        .estadistica span {
            color: #68766e;
            font-size: 12px;
        }

        .estadistica h2 {
            color: #176344;
            margin: 10px 0 0;
            font-size: 27px;
        }

        .contenedor-tabla {
            background: white;
            border-radius: 12px;
            padding: 20px;
            border: 1px solid #e4eee7;
            overflow-x: auto;
        }

        .filtros {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr auto auto;
            gap: 10px;
            margin-bottom: 20px;
            align-items: end;
        }

        .campo-filtro {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .campo-filtro label {
            font-size: 12px;
            font-weight: 600;
            color: #344b3e;
        }

        .campo-filtro input,
        .campo-filtro select {
            padding: 11px;
            border: 1px solid #d8e5dc;
            border-radius: 8px;
            width: 100%;
            box-sizing: border-box;
        }

        .btn-verde {
            background: #27865b;
            color: white;
            border: none;
            padding: 10px 14px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
        }

        .btn-verde:hover {
            background: #176344;
        }

        .btn-limpiar {
            background: #edf1ee;
            color: #344b3e;
            padding: 10px 14px;
            border-radius: 8px;
            text-decoration: none;
            text-align: center;
            font-size: 13px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1050px;
        }

        th, td {
            padding: 13px 11px;
            text-align: left;
            border-bottom: 1px solid #edf1ee;
            font-size: 12px;
            vertical-align: middle;
        }

        th {
            color: #176344;
            background: #f1f8f3;
        }

        .cliente-info strong,
        .mascota-info strong {
            display: block;
            color: #263b32;
        }

        .cliente-info small,
        .mascota-info small {
            color: #68766e;
        }

        .estado {
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            white-space: nowrap;
        }

        .pendiente {
            background: #fff4d9;
            color: #946200;
        }

        .confirmada {
            background: #e1f5e8;
            color: #237747;
        }

        .cancelada {
            background: #fde8e8;
            color: #b42318;
        }

        .acciones {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }

        .btn-accion {
            padding: 7px 9px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 11px;
            font-weight: 600;
        }

        .btn-editar {
            background: #eaf6ef;
            color: #176344;
        }

        .btn-confirmar {
            background: #e1f5e8;
            color: #237747;
        }

        .btn-cancelar-cita {
            background: #fdecec;
            color: #b42318;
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

        .sin-resultados {
            text-align: center;
            padding: 35px;
            color: #68766e;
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

        .campo input,
        .campo select,
        .campo textarea {
            padding: 11px;
            border: 1px solid #d8e5dc;
            border-radius: 8px;
            width: 100%;
            box-sizing: border-box;
            font-family: inherit;
        }

        .campo textarea {
            min-height: 85px;
            resize: vertical;
        }

        .modal-botones {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 22px;
        }

        .btn-cerrar {
            background: #edf1ee;
            color: #344b3e;
            padding: 10px 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
        }

        .detalle-observaciones {
            max-width: 180px;
            white-space: normal;
            color: #68766e;
        }

        @media(max-width: 1100px) {
            .estadisticas {
                grid-template-columns: repeat(3, 1fr);
            }

            .filtros {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media(max-width: 650px) {
            .estadisticas {
                grid-template-columns: repeat(2, 1fr);
            }

            .filtros {
                grid-template-columns: 1fr 1fr;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .campo.completo {
                grid-column: auto;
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
            <a href="clientes.php">Clientes</a>
            <a href="productos.php">Productos</a>
            <a href="citas.php" class="activo">Citas</a>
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

    <!-- CONTENIDO PRINCIPAL -->

    <main class="contenido">

        <header class="topbar">

            <div>
                <strong>Gestión de citas</strong>
            </div>

            <div class="usuario">
                <div class="avatar">A</div>
                <span><?php echo limpiar($nombre_admin); ?></span>
            </div>

        </header>

        <section class="contenido-principal">

            <div class="encabezado-pagina">

                <div>
                    <h1>Citas</h1>
                    <p>Administra y supervisa las citas de los clientes.</p>
                </div>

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
                    <span>Total de citas</span>
                    <h2><?php echo $total_citas; ?></h2>
                </div>

                <div class="estadistica">
                    <span>Pendientes</span>
                    <h2><?php echo $pendientes; ?></h2>
                </div>

                <div class="estadistica">
                    <span>Confirmadas</span>
                    <h2><?php echo $confirmadas; ?></h2>
                </div>

                <div class="estadistica">
                    <span>Canceladas</span>
                    <h2><?php echo $canceladas; ?></h2>
                </div>

                <div class="estadistica">
                    <span>Citas de hoy</span>
                    <h2><?php echo $citas_hoy; ?></h2>
                </div>

            </div>

            <!-- TABLA DE CITAS -->

            <div class="contenedor-tabla">

                <h3>Listado de citas</h3>

                <form method="GET" class="filtros">

                    <div class="campo-filtro">
                        <label>Buscar</label>
                        <input
                            type="text"
                            name="buscar"
                            placeholder="Cliente, mascota, correo..."
                            value="<?php echo limpiar($busqueda); ?>"
                        >
                    </div>

                    <div class="campo-filtro">
                        <label>Estado</label>

                        <select name="estado">

                            <option value="todos" <?php echo $filtro_estado === "todos" ? "selected" : ""; ?>>
                                Todos
                            </option>

                            <option value="Pendiente" <?php echo $filtro_estado === "Pendiente" ? "selected" : ""; ?>>
                                Pendientes
                            </option>

                            <option value="Confirmada" <?php echo $filtro_estado === "Confirmada" ? "selected" : ""; ?>>
                                Confirmadas
                            </option>

                            <option value="Cancelada" <?php echo $filtro_estado === "Cancelada" ? "selected" : ""; ?>>
                                Canceladas
                            </option>

                        </select>
                    </div>

                    <div class="campo-filtro">
                        <label>Desde</label>
                        <input
                            type="date"
                            name="desde"
                            value="<?php echo limpiar($fecha_desde); ?>"
                        >
                    </div>

                    <div class="campo-filtro">
                        <label>Hasta</label>
                        <input
                            type="date"
                            name="hasta"
                            value="<?php echo limpiar($fecha_hasta); ?>"
                        >
                    </div>

                    <button type="submit" class="btn-verde">
                        Filtrar
                    </button>

                    <a href="citas.php" class="btn-limpiar">
                        Limpiar
                    </a>

                </form>

                <table>

                    <thead>

                        <tr>
                            <th>ID</th>
                            <th>Cliente</th>
                            <th>Mascota</th>
                            <th>Asunto</th>
                            <th>Fecha</th>
                            <th>Horario</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if ($citas && $citas->num_rows > 0): ?>

                        <?php while ($cita = $citas->fetch_assoc()): ?>

                            <tr>

                                <td>
                                    #<?php echo (int)$cita["id_cita"]; ?>
                                </td>

                                <td>

                                    <div class="cliente-info">

                                        <strong>
                                            <?php
                                            echo limpiar(
                                                $cita["cliente_nombre"] . " " .
                                                $cita["cliente_apellido"]
                                            );
                                            ?>
                                        </strong>

                                        <small>
                                            <?php echo limpiar($cita["correo"]); ?>
                                        </small>

                                    </div>

                                </td>

                                <td>

                                    <div class="mascota-info">

                                        <strong>
                                            <?php echo limpiar($cita["nombre_mascota"]); ?>
                                        </strong>

                                        <small>
                                            <?php echo limpiar($cita["tipo_animal"]); ?>
                                        </small>

                                    </div>

                                </td>

                                <td><?php echo limpiar($cita["asunto"]); ?></td>

                                <td>
                                    <?php
                                    echo date(
                                        "d/m/Y",
                                        strtotime($cita["fecha"])
                                    );
                                    ?>
                                </td>

                                <td>
                                    <?php
                                    echo date(
                                        "H:i",
                                        strtotime($cita["horario"])
                                    );
                                    ?>
                                </td>

                                <td>

                                    <?php if ($cita["estado"] === "Pendiente"): ?>

                                        <span class="estado pendiente">
                                            Pendiente
                                        </span>

                                    <?php elseif ($cita["estado"] === "Confirmada"): ?>

                                        <span class="estado confirmada">
                                            Confirmada
                                        </span>

                                    <?php else: ?>

                                        <span class="estado cancelada">
                                            Cancelada
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <div class="acciones">

                                        <button
                                            type="button"
                                            class="btn-accion btn-editar"
                                            onclick='abrirEdicion(
                                                <?php echo json_encode(
                                                    $cita,
                                                    JSON_HEX_TAG |
                                                    JSON_HEX_APOS |
                                                    JSON_HEX_QUOT |
                                                    JSON_HEX_AMP
                                                ); ?>
                                            )'
                                        >
                                            Editar
                                        </button>

                                        <?php if ($cita["estado"] === "Pendiente"): ?>

                                            <form method="POST"
                                                onsubmit="return confirm('¿Confirmar esta cita?');">

                                                <input type="hidden" name="accion" value="estado">
                                                <input type="hidden" name="id_cita" value="<?php echo (int)$cita["id_cita"]; ?>">
                                                <input type="hidden" name="estado" value="Confirmada">

                                                <button type="submit" class="btn-accion btn-confirmar">
                                                    Confirmar
                                                </button>

                                            </form>

                                        <?php endif; ?>

                                        <?php if ($cita["estado"] !== "Cancelada"): ?>

                                            <form method="POST"
                                                onsubmit="return confirm('¿Estás seguro de cancelar esta cita?');">

                                                <input type="hidden" name="accion" value="estado">
                                                <input type="hidden" name="id_cita" value="<?php echo (int)$cita["id_cita"]; ?>">
                                                <input type="hidden" name="estado" value="Cancelada">

                                                <button type="submit" class="btn-accion btn-cancelar-cita">
                                                    Cancelar
                                                </button>

                                            </form>

                                        <?php endif; ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8" class="sin-resultados">
                                No se encontraron citas con los filtros seleccionados.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

<!-- MODAL EDITAR CITA -->

<div class="modal" id="modalCita">

    <div class="modal-contenido">

        <h2>Editar cita</h2>

        <form method="POST" id="formCita">

            <input type="hidden" name="accion" value="editar">

            <input type="hidden" name="id_cita" id="id_cita">

            <div class="form-grid">

                <div class="campo completo">
                    <label>Asunto de la cita *</label>
                    <input type="text" name="asunto" id="asunto" required>
                </div>

                <div class="campo">
                    <label>Fecha *</label>
                    <input type="date" name="fecha" id="fecha" required>
                </div>

                <div class="campo">
                    <label>Horario *</label>
                    <input type="time" name="horario" id="horario" required>
                </div>

                <div class="campo">
                    <label>Tipo de animal *</label>
                    <input type="text" name="tipo_animal" id="tipo_animal" required>
                </div>

                <div class="campo">
                    <label>Nombre de la mascota *</label>
                    <input type="text" name="nombre_mascota" id="nombre_mascota" required>
                </div>

                <div class="campo completo">
                    <label>Observaciones</label>
                    <textarea name="observaciones" id="observaciones"></textarea>
                </div>

            </div>

            <div class="modal-botones">

                <button
                    type="button"
                    class="btn-cerrar"
                    onclick="cerrarModal()"
                >
                    Cerrar
                </button>

                <button type="submit" class="btn-verde">
                    Guardar cambios
                </button>

            </div>

        </form>

    </div>

</div>

<script>

const modal = document.getElementById("modalCita");

function abrirEdicion(cita) {

    document.getElementById("id_cita").value =
        cita.id_cita;

    document.getElementById("asunto").value =
        cita.asunto;

    document.getElementById("fecha").value =
        cita.fecha;

    document.getElementById("horario").value =
        cita.horario.substring(0, 5);

    document.getElementById("tipo_animal").value =
        cita.tipo_animal;

    document.getElementById("nombre_mascota").value =
        cita.nombre_mascota;

    document.getElementById("observaciones").value =
        cita.observaciones || "";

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
