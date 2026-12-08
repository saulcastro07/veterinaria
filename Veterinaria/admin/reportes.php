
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

$nombre_admin = $_SESSION["admin_nombre"] ?? "Administrador";

function limpiar($valor) {
    return htmlspecialchars((string)$valor, ENT_QUOTES, "UTF-8");
}

// ======================================
// FUNCIONES PARA COMPROBAR TABLAS
// ======================================

function existeTabla($conexion, $tabla) {
    $tabla = $conexion->real_escape_string($tabla);

    $resultado = $conexion->query(
        "SHOW TABLES LIKE '$tabla'"
    );

    return $resultado && $resultado->num_rows > 0;
}

function obtenerColumnas($conexion, $tabla) {

    if (!existeTabla($conexion, $tabla)) {
        return [];
    }

    $columnas = [];
    $resultado = $conexion->query("SHOW COLUMNS FROM `$tabla`");

    if ($resultado) {
        while ($fila = $resultado->fetch_assoc()) {
            $columnas[] = $fila["Field"];
        }
    }

    return $columnas;
}

function tieneColumnas($columnas, $nombres) {
    foreach ($nombres as $nombre) {
        if (!in_array($nombre, $columnas, true)) {
            return false;
        }
    }
    return true;
}

function obtenerValor($conexion, $sql, $campo = "total") {
    $resultado = $conexion->query($sql);

    if ($resultado && $fila = $resultado->fetch_assoc()) {
        return $fila[$campo] ?? 0;
    }

    return 0;
}

function formatoDinero($cantidad) {
    return "$" . number_format((float)$cantidad, 2);
}

// ======================================
// FILTRO DE FECHAS
// ======================================

$fecha_desde = $_GET["desde"] ?? "";
$fecha_hasta = $_GET["hasta"] ?? "";

$fechaValida = function($fecha) {
    $d = DateTime::createFromFormat("Y-m-d", $fecha);
    return $d && $d->format("Y-m-d") === $fecha;
};

if ($fecha_desde !== "" && !$fechaValida($fecha_desde)) {
    $fecha_desde = "";
}

if ($fecha_hasta !== "" && !$fechaValida($fecha_hasta)) {
    $fecha_hasta = "";
}

if (
    $fecha_desde !== "" &&
    $fecha_hasta !== "" &&
    $fecha_desde > $fecha_hasta
) {
    $fecha_hasta = "";
}

// ======================================
// OBTENER ESTRUCTURAS
// ======================================

$columnasClientes = obtenerColumnas($conexion, "clientes");
$columnasEmpleados = obtenerColumnas($conexion, "empleados");
$columnasMascotas = obtenerColumnas($conexion, "mascotas");
$columnasCitas = obtenerColumnas($conexion, "citas");
$columnasProductos = obtenerColumnas($conexion, "productos");
$columnasPedidos = obtenerColumnas($conexion, "pedidos");

// ======================================
// CLIENTES
// ======================================

$total_clientes = 0;

if (existeTabla($conexion, "clientes")) {
    $total_clientes = (int)obtenerValor(
        $conexion,
        "SELECT COUNT(*) AS total FROM clientes"
    );
}

// ======================================
// EMPLEADOS
// ======================================

$total_empleados = 0;
$empleados_activos = 0;
$empleados_baja = 0;

if (tieneColumnas($columnasEmpleados, ["id_empleado", "estado"])) {

    $total_empleados = (int)obtenerValor(
        $conexion,
        "SELECT COUNT(*) AS total FROM empleados"
    );

    $empleados_activos = (int)obtenerValor(
        $conexion,
        "SELECT COUNT(*) AS total FROM empleados WHERE estado = 'Activo'"
    );

    $empleados_baja = (int)obtenerValor(
        $conexion,
        "SELECT COUNT(*) AS total FROM empleados WHERE estado = 'Baja'"
    );
}

// ======================================
// MASCOTAS
// ======================================

$total_mascotas = 0;

if (existeTabla($conexion, "mascotas") &&
    in_array("id_mascota", $columnasMascotas, true)) {

    $total_mascotas = (int)obtenerValor(
        $conexion,
        "SELECT COUNT(*) AS total FROM mascotas"
    );
}

// ======================================
// CITAS
// ======================================

$total_citas = 0;
$citas_pendientes = 0;
$citas_confirmadas = 0;
$citas_canceladas = 0;

if (tieneColumnas($columnasCitas, ["id_cita", "estado"])) {

    $total_citas = (int)obtenerValor(
        $conexion,
        "SELECT COUNT(*) AS total FROM citas"
    );

    $citas_pendientes = (int)obtenerValor(
        $conexion,
        "SELECT COUNT(*) AS total FROM citas WHERE estado = 'Pendiente'"
    );

    $citas_confirmadas = (int)obtenerValor(
        $conexion,
        "SELECT COUNT(*) AS total FROM citas WHERE estado = 'Confirmada'"
    );

    $citas_canceladas = (int)obtenerValor(
        $conexion,
        "SELECT COUNT(*) AS total FROM citas WHERE estado = 'Cancelada'"
    );
}

// ======================================
// PRODUCTOS E INVENTARIO
// ======================================

$total_productos = 0;
$productos_activos = 0;
$productos_inactivos = 0;
$productos_stock_bajo = 0;
$unidades_inventario = 0;

if (tieneColumnas($columnasProductos, ["id_producto", "activo", "stock"])) {

    $total_productos = (int)obtenerValor(
        $conexion,
        "SELECT COUNT(*) AS total FROM productos"
    );

    $productos_activos = (int)obtenerValor(
        $conexion,
        "SELECT COUNT(*) AS total FROM productos WHERE activo = 1"
    );

    $productos_inactivos = (int)obtenerValor(
        $conexion,
        "SELECT COUNT(*) AS total FROM productos WHERE activo = 0"
    );

    $productos_stock_bajo = (int)obtenerValor(
        $conexion,
        "SELECT COUNT(*) AS total
         FROM productos
         WHERE activo = 1 AND stock <= 5"
    );

    $unidades_inventario = (int)obtenerValor(
        $conexion,
        "SELECT COALESCE(SUM(stock), 0) AS total
         FROM productos
         WHERE activo = 1"
    );
}

// ======================================
// PEDIDOS Y VENTAS
// ======================================

$total_pedidos = 0;
$pedidos_pendientes = 0;
$pedidos_entregados = 0;
$pedidos_cancelados = 0;
$total_ventas = 0;
$pedidos_periodo = 0;
$ventas_periodo = 0;
$pedidosDisponibles = tieneColumnas(
    $columnasPedidos,
    ["id_pedido", "estado", "total"]
);

if ($pedidosDisponibles) {

    $total_pedidos = (int)obtenerValor(
        $conexion,
        "SELECT COUNT(*) AS total FROM pedidos"
    );

    $pedidos_pendientes = (int)obtenerValor(
        $conexion,
        "SELECT COUNT(*) AS total
         FROM pedidos
         WHERE estado = 'Pendiente'"
    );

    $pedidos_entregados = (int)obtenerValor(
        $conexion,
        "SELECT COUNT(*) AS total
         FROM pedidos
         WHERE estado = 'Entregado'"
    );

    $pedidos_cancelados = (int)obtenerValor(
        $conexion,
        "SELECT COUNT(*) AS total
         FROM pedidos
         WHERE estado = 'Cancelado'"
    );

    $total_ventas = (float)obtenerValor(
        $conexion,
        "SELECT COALESCE(SUM(total), 0) AS total
         FROM pedidos
         WHERE estado = 'Entregado'"
    );

    $pedidos_periodo = $total_pedidos;
    $ventas_periodo = $total_ventas;

    if (
        in_array("fecha_pedido", $columnasPedidos, true) &&
        ($fecha_desde !== "" || $fecha_hasta !== "")
    ) {

        $condiciones = [];
        $params = [];
        $tipos = "";

        if ($fecha_desde !== "") {
            $condiciones[] = "fecha_pedido >= ?";
            $params[] = $fecha_desde . " 00:00:00";
            $tipos .= "s";
        }

        if ($fecha_hasta !== "") {
            $condiciones[] = "fecha_pedido <= ?";
            $params[] = $fecha_hasta . " 23:59:59";
            $tipos .= "s";
        }

        $where = implode(" AND ", $condiciones);

        $sqlPeriodo = "SELECT
                            COUNT(*) AS pedidos,
                            COALESCE(SUM(
                                CASE
                                    WHEN estado = 'Entregado' THEN total
                                    ELSE 0
                                END
                            ), 0) AS ventas
                       FROM pedidos
                       WHERE $where";

        $stmtPeriodo = $conexion->prepare($sqlPeriodo);

        if ($stmtPeriodo) {
            $stmtPeriodo->bind_param($tipos, ...$params);
            $stmtPeriodo->execute();

            $resultadoPeriodo = $stmtPeriodo->get_result();

            if ($filaPeriodo = $resultadoPeriodo->fetch_assoc()) {
                $pedidos_periodo = (int)$filaPeriodo["pedidos"];
                $ventas_periodo = (float)$filaPeriodo["ventas"];
            }

            $stmtPeriodo->close();
        }
    }
}

// ======================================
// CITAS DEL PERIODO
// ======================================

$citas_periodo = $total_citas;

if (
    tieneColumnas($columnasCitas, ["id_cita", "fecha"]) &&
    ($fecha_desde !== "" || $fecha_hasta !== "")
) {

    $condiciones = [];
    $params = [];
    $tipos = "";

    if ($fecha_desde !== "") {
        $condiciones[] = "fecha >= ?";
        $params[] = $fecha_desde;
        $tipos .= "s";
    }

    if ($fecha_hasta !== "") {
        $condiciones[] = "fecha <= ?";
        $params[] = $fecha_hasta;
        $tipos .= "s";
    }

    $where = implode(" AND ", $condiciones);

    $stmtCitas = $conexion->prepare(
        "SELECT COUNT(*) AS total FROM citas WHERE $where"
    );

    if ($stmtCitas) {
        $stmtCitas->bind_param($tipos, ...$params);
        $stmtCitas->execute();

        $citas_periodo = (int)$stmtCitas->get_result()
            ->fetch_assoc()["total"];

        $stmtCitas->close();
    }
}

// ======================================
// VENTAS DE LOS ÚLTIMOS SEIS MESES
// ======================================

$ventas_mensuales = [];
$etiquetas_meses = [];

for ($i = 5; $i >= 0; $i--) {

    $fechaMes = new DateTime("first day of this month");
    $fechaMes->modify("-$i months");

    $clave = $fechaMes->format("Y-m");
    $etiquetas_meses[$clave] = $fechaMes->format("M Y");
    $ventas_mensuales[$clave] = 0;
}

if (
    $pedidosDisponibles &&
    in_array("fecha_pedido", $columnasPedidos, true)
) {

    $fechaInicio = array_key_first($ventas_mensuales) . "-01";
    $fechaFin = date("Y-m-t");

    $stmtVentas = $conexion->prepare(
        "SELECT
            DATE_FORMAT(fecha_pedido, '%Y-%m') AS mes,
            SUM(total) AS ventas
         FROM pedidos
         WHERE estado = 'Entregado'
           AND fecha_pedido >= ?
           AND fecha_pedido <= ?
         GROUP BY DATE_FORMAT(fecha_pedido, '%Y-%m')
         ORDER BY mes"
    );

    if ($stmtVentas) {

        $stmtVentas->bind_param(
            "ss",
            $fechaInicio,
            $fechaFin
        );

        $stmtVentas->execute();
        $resultadoVentas = $stmtVentas->get_result();

        while ($fila = $resultadoVentas->fetch_assoc()) {

            if (isset($ventas_mensuales[$fila["mes"]])) {
                $ventas_mensuales[$fila["mes"]] =
                    (float)$fila["ventas"];
            }
        }

        $stmtVentas->close();
    }
}

$maxVentas = max(array_merge([1], array_values($ventas_mensuales)));

// ======================================
// DISTRIBUCIÓN DE CITAS
// ======================================

$estados_citas = [
    "Pendientes" => $citas_pendientes,
    "Confirmadas" => $citas_confirmadas,
    "Canceladas" => $citas_canceladas
];

$maxCitas = max(array_merge([1], array_values($estados_citas)));

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reportes</title>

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

        .filtros {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: end;
            padding: 18px;
            background: white;
            border: 1px solid #e4eee7;
            border-radius: 12px;
            margin-bottom: 25px;
        }

        .campo-filtro {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .campo-filtro label {
            color: #344b3e;
            font-size: 12px;
            font-weight: 600;
        }

        .campo-filtro input {
            padding: 10px;
            border: 1px solid #d8e5dc;
            border-radius: 8px;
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
            font-size: 13px;
        }

        .seccion-titulo {
            color: #176344;
            font-size: 19px;
            margin: 28px 0 15px;
        }

        .estadisticas {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
        }

        .estadistica {
            background: white;
            border: 1px solid #e4eee7;
            border-radius: 12px;
            padding: 19px;
        }

        .estadistica span {
            color: #68766e;
            font-size: 13px;
        }

        .estadistica h2 {
            color: #176344;
            font-size: 27px;
            margin: 10px 0 0;
        }

        .estadistica small {
            color: #68766e;
            display: block;
            margin-top: 6px;
        }

        .graficos {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 18px;
            margin-top: 18px;
        }

        .tarjeta-grafico {
            background: white;
            border: 1px solid #e4eee7;
            border-radius: 12px;
            padding: 22px;
            min-width: 0;
        }

        .tarjeta-grafico h3 {
            color: #176344;
            margin: 0 0 22px;
            font-size: 16px;
        }

        .grafico-barras {
            display: flex;
            align-items: end;
            gap: 12px;
            height: 210px;
            border-bottom: 1px solid #dce8df;
            padding: 0 5px;
        }

        .barra-mes {
            flex: 1;
            min-width: 0;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: end;
            align-items: center;
            gap: 7px;
        }

        .barra {
            width: 65%;
            min-height: 3px;
            background: #27865b;
            border-radius: 6px 6px 0 0;
        }

        .barra-mes small {
            color: #68766e;
            font-size: 11px;
            text-align: center;
        }

        .barra-mes strong {
            font-size: 10px;
            color: #176344;
            text-align: center;
        }

        .grafico-estados {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .estado-fila {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .estado-info {
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            color: #344b3e;
        }

        .barra-fondo {
            width: 100%;
            height: 11px;
            background: #edf2ee;
            border-radius: 10px;
            overflow: hidden;
        }

        .barra-estado {
            height: 100%;
            background: #27865b;
            border-radius: 10px;
        }

        .tabla-resumen {
            background: white;
            border: 1px solid #e4eee7;
            border-radius: 12px;
            padding: 20px;
            margin-top: 18px;
            overflow-x: auto;
        }

        .tabla-resumen table {
            width: 100%;
            border-collapse: collapse;
        }

        .tabla-resumen th,
        .tabla-resumen td {
            padding: 14px;
            border-bottom: 1px solid #edf1ee;
            text-align: left;
            font-size: 13px;
        }

        .tabla-resumen th {
            color: #176344;
            background: #f1f8f3;
        }

        .nota {
            padding: 14px;
            background: #f1f8f3;
            color: #176344;
            border-radius: 8px;
            font-size: 13px;
            margin-top: 20px;
        }

        @media(max-width: 1000px) {
            .estadisticas {
                grid-template-columns: repeat(2, 1fr);
            }

            .graficos {
                grid-template-columns: 1fr;
            }
        }

        @media(max-width: 550px) {
            .estadisticas {
                grid-template-columns: 1fr;
            }
        }

        @media print {
            .sidebar,
            .topbar,
            .filtros,
            .btn-verde,
            .btn-limpiar {
                display: none !important;
            }

            .panel-layout {
                display: block;
            }

            .contenido {
                width: 100%;
            }

            .estadistica,
            .tarjeta-grafico,
            .tabla-resumen {
                break-inside: avoid;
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
            <a href="actividad.php">Actividad</a>
            <a href="reportes.php" class="activo">Reportes</a>

        </nav>

        <div class="sidebar-footer">
            <a href="logout.php">Cerrar sesión</a>
        </div>

    </aside>

    <!-- CONTENIDO -->

    <main class="contenido">

        <header class="topbar">

            <div>
                <strong>Reportes generales</strong>
            </div>

            <div class="usuario">
                <div class="avatar">A</div>
                <span><?php echo limpiar($nombre_admin); ?></span>
            </div>

        </header>

        <section class="contenido-principal">

            <div class="encabezado-pagina">

                <div>
                    <h1>Reportes y estadísticas</h1>
                    <p>Consulta el rendimiento y la información general .</p>
                </div>

                <button class="btn-verde" onclick="window.print()">
                    Imprimir reporte
                </button>

            </div>

            <!-- FILTROS -->

            <form method="GET" class="filtros">

                <div class="campo-filtro">
                    <label>Fecha inicial</label>
                    <input
                        type="date"
                        name="desde"
                        value="<?php echo limpiar($fecha_desde); ?>"
                    >
                </div>

                <div class="campo-filtro">
                    <label>Fecha final</label>
                    <input
                        type="date"
                        name="hasta"
                        value="<?php echo limpiar($fecha_hasta); ?>"
                    >
                </div>

                <button type="submit" class="btn-verde">
                    Aplicar filtros
                </button>

                <a href="reportes.php" class="btn-limpiar">
                    Limpiar filtros
                </a>

            </form>

            <!-- RESUMEN GENERAL -->

            <h2 class="seccion-titulo">Resumen general</h2>

            <div class="estadisticas">

                <div class="estadistica">
                    <span>Clientes registrados</span>
                    <h2><?php echo $total_clientes; ?></h2>
                </div>

                <div class="estadistica">
                    <span>Empleados activos</span>
                    <h2><?php echo $empleados_activos; ?></h2>
                    <small><?php echo $empleados_baja; ?> dados de baja</small>
                </div>

                <div class="estadistica">
                    <span>Mascotas registradas</span>
                    <h2><?php echo $total_mascotas; ?></h2>
                </div>

                <div class="estadistica">
                    <span>Total de citas</span>
                    <h2><?php echo $total_citas; ?></h2>
                </div>

                <div class="estadistica">
                    <span>Productos activos</span>
                    <h2><?php echo $productos_activos; ?></h2>
                </div>

                <div class="estadistica">
                    <span>Unidades en inventario</span>
                    <h2><?php echo $unidades_inventario; ?></h2>
                </div>

                <div class="estadistica">
                    <span>Pedidos registrados</span>
                    <h2><?php echo $total_pedidos; ?></h2>
                </div>

                <div class="estadistica">
                    <span>Ingresos por pedidos entregados</span>
                    <h2><?php echo formatoDinero($total_ventas); ?></h2>
                </div>

            </div>

            <!-- GRÁFICOS -->

            <h2 class="seccion-titulo">Análisis de actividad</h2>

            <div class="graficos">

                <!-- VENTAS MENSUALES -->

                <div class="tarjeta-grafico">

                    <h3>Ventas de los últimos seis meses</h3>

                    <div class="grafico-barras">

                        <?php foreach ($ventas_mensuales as $mes => $venta): ?>

                            <?php
                            $altura = $maxVentas > 0
                                ? ($venta / $maxVentas) * 100
                                : 0;
                            ?>

                            <div class="barra-mes">

                                <strong>
                                    <?php echo formatoDinero($venta); ?>
                                </strong>

                                <div
                                    class="barra"
                                    style="height: <?php echo max(2, $altura); ?>%;"
                                    title="<?php echo limpiar($etiquetas_meses[$mes]); ?>"
                                ></div>

                                <small>
                                    <?php echo limpiar($etiquetas_meses[$mes]); ?>
                                </small>

                            </div>

                        <?php endforeach; ?>

                    </div>

                </div>

                <!-- CITAS POR ESTADO -->

                <div class="tarjeta-grafico">

                    <h3>Estado de las citas</h3>

                    <div class="grafico-estados">

                        <?php foreach ($estados_citas as $estado => $cantidad): ?>

                            <?php
                            $porcentaje = $maxCitas > 0
                                ? ($cantidad / $maxCitas) * 100
                                : 0;
                            ?>

                            <div class="estado-fila">

                                <div class="estado-info">
                                    <span><?php echo limpiar($estado); ?></span>
                                    <strong><?php echo $cantidad; ?></strong>
                                </div>

                                <div class="barra-fondo">
                                    <div
                                        class="barra-estado"
                                        style="width: <?php echo $porcentaje; ?>%;"
                                    ></div>
                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                </div>

            </div>

            <!-- REPORTE DE CITAS -->

            <h2 class="seccion-titulo">Reporte de citas</h2>

            <div class="tabla-resumen">

                <table>

                    <thead>
                        <tr>
                            <th>Estado</th>
                            <th>Cantidad</th>
                        </tr>
                    </thead>

                    <tbody>

                        <tr>
                            <td>Pendientes</td>
                            <td><?php echo $citas_pendientes; ?></td>
                        </tr>

                        <tr>
                            <td>Confirmadas</td>
                            <td><?php echo $citas_confirmadas; ?></td>
                        </tr>

                        <tr>
                            <td>Canceladas</td>
                            <td><?php echo $citas_canceladas; ?></td>
                        </tr>

                        <tr>
                            <th>Total de citas</th>
                            <th><?php echo $total_citas; ?></th>
                        </tr>

                    </tbody>

                </table>

            </div>

            <!-- REPORTE DE INVENTARIO -->

            <h2 class="seccion-titulo">Reporte de inventario</h2>

            <div class="tabla-resumen">

                <table>

                    <thead>
                        <tr>
                            <th>Indicador</th>
                            <th>Cantidad</th>
                        </tr>
                    </thead>

                    <tbody>

                        <tr>
                            <td>Total de productos</td>
                            <td><?php echo $total_productos; ?></td>
                        </tr>

                        <tr>
                            <td>Productos activos</td>
                            <td><?php echo $productos_activos; ?></td>
                        </tr>

                        <tr>
                            <td>Productos inactivos</td>
                            <td><?php echo $productos_inactivos; ?></td>
                        </tr>

                        <tr>
                            <td>Productos con stock bajo (5 o menos)</td>
                            <td><?php echo $productos_stock_bajo; ?></td>
                        </tr>

                        <tr>
                            <td>Unidades disponibles</td>
                            <td><?php echo $unidades_inventario; ?></td>
                        </tr>

                    </tbody>

                </table>

            </div>

            <!-- REPORTE DE VENTAS -->

            <h2 class="seccion-titulo">Reporte de ventas y pedidos</h2>

            <div class="tabla-resumen">

                <table>

                    <thead>
                        <tr>
                            <th>Indicador</th>
                            <th>Resultado</th>
                        </tr>
                    </thead>

                    <tbody>

                        <tr>
                            <td>Total de pedidos</td>
                            <td><?php echo $total_pedidos; ?></td>
                        </tr>

                        <tr>
                            <td>Pedidos pendientes</td>
                            <td><?php echo $pedidos_pendientes; ?></td>
                        </tr>

                        <tr>
                            <td>Pedidos entregados</td>
                            <td><?php echo $pedidos_entregados; ?></td>
                        </tr>

                        <tr>
                            <td>Pedidos cancelados</td>
                            <td><?php echo $pedidos_cancelados; ?></td>
                        </tr>

                        <tr>
                            <th>Ingresos por pedidos entregados</th>
                            <th><?php echo formatoDinero($total_ventas); ?></th>
                        </tr>

                    </tbody>

                </table>

            </div>

            <!-- RESULTADOS DEL PERIODO -->

            <h2 class="seccion-titulo">Resultados del periodo seleccionado</h2>

            <div class="estadisticas">

                <div class="estadistica">
                    <span>Citas del periodo</span>
                    <h2><?php echo $citas_periodo; ?></h2>
                </div>

                <div class="estadistica">
                    <span>Pedidos del periodo</span>
                    <h2><?php echo $pedidos_periodo; ?></h2>
                </div>

                <div class="estadistica">
                    <span>Ventas del periodo</span>
                    <h2><?php echo formatoDinero($ventas_periodo); ?></h2>
                </div>

                <div class="estadistica">
                    <span>Empleados registrados</span>
                    <h2><?php echo $total_empleados; ?></h2>
                </div>

            </div>

            <div class="nota">
                Los ingresos se calculan únicamente con pedidos cuyo estado
                sea "Entregado". Las gráficas de ventas muestran los últimos
                seis meses y utilizan las fechas de los pedidos.
            </div>

        </section>

    </main>

</div>

</body>
</html>
