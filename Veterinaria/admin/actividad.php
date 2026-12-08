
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

function limpiar($valor) {
    return htmlspecialchars((string)$valor, ENT_QUOTES, "UTF-8");
}

$nombre_admin = $_SESSION["admin_nombre"] ?? "Administrador";

// ======================================
// FILTROS
// ======================================

$busqueda = trim($_GET["buscar"] ?? "");
$id_empleado = $_GET["empleado"] ?? "";
$desde = $_GET["desde"] ?? "";
$hasta = $_GET["hasta"] ?? "";

$condiciones = [];
$parametros = [];
$tipos = "";

// Buscar por nombre, usuario, acción o descripción
if ($busqueda !== "") {

    $condiciones[] = "(
        e.nombre LIKE ?
        OR e.apellido LIKE ?
        OR e.usuario LIKE ?
        OR a.accion LIKE ?
        OR a.descripcion LIKE ?
    )";

    $buscar_sql = "%" . $busqueda . "%";

    for ($i = 0; $i < 5; $i++) {
        $parametros[] = $buscar_sql;
        $tipos .= "s";
    }
}

// Filtrar por empleado
if ($id_empleado !== "" && ctype_digit((string)$id_empleado)) {

    $condiciones[] = "a.id_empleado = ?";
    $parametros[] = (int)$id_empleado;
    $tipos .= "i";
}

// Filtrar desde una fecha
if ($desde !== "" && preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) {

    $condiciones[] = "a.fecha >= ?";
    $parametros[] = $desde . " 00:00:00";
    $tipos .= "s";
}

// Filtrar hasta una fecha
if ($hasta !== "" && preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) {

    $condiciones[] = "a.fecha <= ?";
    $parametros[] = $hasta . " 23:59:59";
    $tipos .= "s";
}

// ======================================
// CONSULTAR ACTIVIDADES
// ======================================

$sql = "SELECT
            a.id_actividad,
            a.id_empleado,
            a.accion,
            a.descripcion,
            a.fecha,
            e.nombre,
            e.apellido,
            e.usuario,
            e.puesto
        FROM actividad_empleados a
        INNER JOIN empleados e
            ON a.id_empleado = e.id_empleado";

if (!empty($condiciones)) {
    $sql .= " WHERE " . implode(" AND ", $condiciones);
}

$sql .= " ORDER BY a.fecha DESC, a.id_actividad DESC";

if (!empty($parametros)) {

    $stmt = $conexion->prepare($sql);

    $stmt->bind_param($tipos, ...$parametros);
    $stmt->execute();

    $actividades = $stmt->get_result();

} else {

    $actividades = $conexion->query($sql);
}

// ======================================
// ESTADÍSTICAS GENERALES
// ======================================

$resultado_total = $conexion->query(
    "SELECT COUNT(*) AS total
     FROM actividad_empleados"
);

$total_actividades = $resultado_total
    ? (int)$resultado_total->fetch_assoc()["total"]
    : 0;

$resultado_hoy = $conexion->query(
    "SELECT COUNT(*) AS total
     FROM actividad_empleados
     WHERE DATE(fecha) = CURDATE()"
);

$actividades_hoy = $resultado_hoy
    ? (int)$resultado_hoy->fetch_assoc()["total"]
    : 0;

$resultado_empleados = $conexion->query(
    "SELECT COUNT(DISTINCT id_empleado) AS total
     FROM actividad_empleados"
);

$empleados_con_actividad = $resultado_empleados
    ? (int)$resultado_empleados->fetch_assoc()["total"]
    : 0;

// ======================================
// LISTA DE EMPLEADOS PARA EL FILTRO
// ======================================

$lista_empleados = $conexion->query(
    "SELECT id_empleado, nombre, apellido
     FROM empleados
     ORDER BY nombre ASC"
);

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Actividad </title>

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
            grid-template-columns: repeat(3, 1fr);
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

        .filtros {
            display: grid;
            grid-template-columns: 2fr 1.3fr 1fr 1fr auto auto;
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
            min-width: 0;
            width: 100%;
            box-sizing: border-box;
        }

        .btn-verde {
            background: #27865b;
            color: white;
            border: none;
            padding: 11px 16px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .btn-verde:hover {
            background: #176344;
        }

        .btn-limpiar {
            background: #edf1ee;
            color: #344b3e;
            padding: 11px 16px;
            border-radius: 8px;
            text-decoration: none;
            text-align: center;
            font-size: 13px;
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
            vertical-align: middle;
        }

        th {
            color: #176344;
            background: #f1f8f3;
        }

        .empleado-info strong {
            display: block;
            color: #263b32;
        }

        .empleado-info small {
            color: #68766e;
        }

        .actividad-etiqueta {
            display: inline-block;
            padding: 6px 10px;
            background: #eaf6ef;
            color: #176344;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .descripcion {
            max-width: 320px;
            color: #68766e;
            line-height: 1.5;
        }

        .fecha {
            white-space: nowrap;
            color: #344b3e;
        }

        .id-actividad {
            color: #68766e;
            font-weight: 600;
        }

        .sin-resultados {
            text-align: center;
            padding: 35px;
            color: #68766e;
        }

        .nota {
            margin-top: 18px;
            padding: 14px;
            background: #f1f8f3;
            border-radius: 8px;
            color: #176344;
            font-size: 13px;
        }

        @media(max-width: 1100px) {
            .filtros {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media(max-width: 750px) {
            .estadisticas {
                grid-template-columns: 1fr;
            }

            .filtros {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media(max-width: 450px) {
            .filtros {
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
            <a href="clientes.php">Clientes</a>
            <a href="productos.php">Productos</a>
            <a href="citas.php">Citas</a>
            <a href="mascotas.php">Mascotas</a>
            <a href="pacientes.php">Pacientes</a>
            <a href="pedidos.php">Pedidos</a>
            <a href="actividad.php" class="activo">Actividad</a>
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
                <strong>Historial de actividad</strong>
            </div>

            <div class="usuario">
                <div class="avatar">A</div>
                <span><?php echo limpiar($nombre_admin); ?></span>
            </div>

        </header>

        <section class="contenido-principal">

            <div class="encabezado-pagina">

                <div>
                    <h1>Actividad de empleados</h1>
                    <p>Supervisa las acciones realizadas por el personal.</p>
                </div>

            </div>

            <!-- ESTADÍSTICAS -->

            <div class="estadisticas">

                <div class="estadistica">
                    <span>Total de actividades</span>
                    <h2><?php echo $total_actividades; ?></h2>
                </div>

                <div class="estadistica">
                    <span>Actividades de hoy</span>
                    <h2><?php echo $actividades_hoy; ?></h2>
                </div>

                <div class="estadistica">
                    <span>Empleados con actividad registrada</span>
                    <h2><?php echo $empleados_con_actividad; ?></h2>
                </div>

            </div>

            <!-- HISTORIAL -->

            <div class="contenedor-tabla">

                <h3>Historial de acciones</h3>

                <form method="GET" class="filtros">

                    <div class="campo-filtro">

                        <label>Buscar actividad</label>

                        <input
                            type="text"
                            name="buscar"
                            placeholder="Empleado, acción o descripción..."
                            value="<?php echo limpiar($busqueda); ?>"
                        >

                    </div>

                    <div class="campo-filtro">

                        <label>Empleado</label>

                        <select name="empleado">

                            <option value="">Todos los empleados</option>

                            <?php if ($lista_empleados): ?>

                                <?php while ($emp = $lista_empleados->fetch_assoc()): ?>

                                    <option
                                        value="<?php echo (int)$emp["id_empleado"]; ?>"
                                        <?php echo (string)$id_empleado === (string)$emp["id_empleado"] ? "selected" : ""; ?>
                                    >
                                        <?php
                                        echo limpiar(
                                            $emp["nombre"] . " " . $emp["apellido"]
                                        );
                                        ?>
                                    </option>

                                <?php endwhile; ?>

                            <?php endif; ?>

                        </select>

                    </div>

                    <div class="campo-filtro">

                        <label>Desde</label>

                        <input
                            type="date"
                            name="desde"
                            value="<?php echo limpiar($desde); ?>"
                        >

                    </div>

                    <div class="campo-filtro">

                        <label>Hasta</label>

                        <input
                            type="date"
                            name="hasta"
                            value="<?php echo limpiar($hasta); ?>"
                        >

                    </div>

                    <button type="submit" class="btn-verde">
                        Filtrar
                    </button>

                    <a href="actividad.php" class="btn-limpiar">
                        Limpiar
                    </a>

                </form>

                <!-- TABLA -->

                <table>

                    <thead>

                        <tr>
                            <th>ID</th>
                            <th>Empleado</th>
                            <th>Acción</th>
                            <th>Descripción</th>
                            <th>Fecha y hora</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if ($actividades && $actividades->num_rows > 0): ?>

                        <?php while ($actividad = $actividades->fetch_assoc()): ?>

                            <tr>

                                <td class="id-actividad">
                                    #<?php echo (int)$actividad["id_actividad"]; ?>
                                </td>

                                <td>

                                    <div class="empleado-info">

                                        <strong>
                                            <?php
                                            echo limpiar(
                                                $actividad["nombre"] . " " .
                                                $actividad["apellido"]
                                            );
                                            ?>
                                        </strong>

                                        <small>
                                            @<?php echo limpiar($actividad["usuario"]); ?>
                                        </small>

                                    </div>

                                </td>

                                <td>
                                    <span class="actividad-etiqueta">
                                        <?php echo limpiar($actividad["accion"]); ?>
                                    </span>
                                </td>

                                <td>
                                    <div class="descripcion">
                                        <?php echo limpiar($actividad["descripcion"]); ?>
                                    </div>
                                </td>

                                <td class="fecha">

                                    <?php
                                    echo date(
                                        "d/m/Y",
                                        strtotime($actividad["fecha"])
                                    );
                                    ?>

                                    <br>

                                    <small>
                                        <?php
                                        echo date(
                                            "H:i:s",
                                            strtotime($actividad["fecha"])
                                        );
                                        ?>
                                    </small>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="sin-resultados">
                                No hay actividades registradas con los filtros seleccionados.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

                <div class="nota">
                    Este historial muestra las acciones que hayan sido guardadas
                    en la tabla actividad_empleados.
                </div>

            </div>

        </section>

    </main>

</div>

</body>
</html>
