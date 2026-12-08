
<?php
session_start();
require_once "../Conexion.php";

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

$mensaje = "";
$tipoMensaje = "";

// ESTADOS PERMITIDOS
$estados = [
    "Pendiente",
    "Confirmado",
    "En camino",
    "Entregado",
    "Cancelado"
];

// ACTUALIZAR ESTADO DEL PEDIDO
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["actualizar_estado"])) {

    $id_pedido = (int)($_POST["id_pedido"] ?? 0);
    $nuevo_estado = trim($_POST["estado"] ?? "");

    if ($id_pedido <= 0 || !in_array($nuevo_estado, $estados, true)) {
        $mensaje = "Los datos del pedido no son válidos.";
        $tipoMensaje = "error";
    } else {
        $stmt = $conexion->prepare("
            UPDATE pedidos
            SET estado = ?
            WHERE id_pedido = ?
        ");

        $stmt->bind_param("si", $nuevo_estado, $id_pedido);

        if ($stmt->execute() && $stmt->affected_rows >= 0) {
            header("Location: pedidos.php?mensaje=actualizado");
            exit;
        } else {
            $mensaje = "No se pudo actualizar el pedido.";
            $tipoMensaje = "error";
        }

        $stmt->close();
    }
}

// MENSAJES
if (isset($_GET["mensaje"]) && $_GET["mensaje"] === "actualizado") {
    $mensaje = "Estado del pedido actualizado correctamente.";
    $tipoMensaje = "exito";
}

// BÚSQUEDA Y FILTROS
$buscar = trim($_GET["buscar"] ?? "");
$filtroEstado = trim($_GET["estado"] ?? "");
$fechaInicio = trim($_GET["fecha_inicio"] ?? "");
$fechaFin = trim($_GET["fecha_fin"] ?? "");

if (!in_array($filtroEstado, $estados, true)) {
    $filtroEstado = "";
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaInicio)) {
    $fechaInicio = "";
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaFin)) {
    $fechaFin = "";
}

// CONSULTA DE PEDIDOS
$sql = "
    SELECT
        p.id_pedido,
        p.id_cliente,
        p.nombre_receptor,
        p.telefono,
        p.direccion,
        p.referencias,
        p.total,
        p.estado,
        p.fecha_pedido,
        c.nombre AS nombre_cliente,
        c.apellido AS apellido_cliente,
        c.correo
    FROM pedidos p
    INNER JOIN clientes c
        ON p.id_cliente = c.id_cliente
    WHERE 1=1
";

$parametros = [];
$tipos = "";

if ($buscar !== "") {
    $sql .= " AND (
        CAST(p.id_pedido AS CHAR) LIKE ? OR
        p.nombre_receptor LIKE ? OR
        c.nombre LIKE ? OR
        c.apellido LIKE ? OR
        c.correo LIKE ?
    )";

    $texto = "%" . $buscar . "%";

    $parametros = [
        $texto,
        $texto,
        $texto,
        $texto,
        $texto
    ];

    $tipos .= "sssss";
}

if ($filtroEstado !== "") {
    $sql .= " AND p.estado = ?";
    $parametros[] = $filtroEstado;
    $tipos .= "s";
}

if ($fechaInicio !== "") {
    $sql .= " AND DATE(p.fecha_pedido) >= ?";
    $parametros[] = $fechaInicio;
    $tipos .= "s";
}

if ($fechaFin !== "") {
    $sql .= " AND DATE(p.fecha_pedido) <= ?";
    $parametros[] = $fechaFin;
    $tipos .= "s";
}

$sql .= " ORDER BY p.id_pedido DESC";

$stmt = $conexion->prepare($sql);

if (!empty($parametros)) {
    $stmt->bind_param($tipos, ...$parametros);
}

$stmt->execute();
$pedidos = $stmt->get_result();

// ESTADÍSTICAS GENERALES
$totalPedidos = $conexion->query("
    SELECT COUNT(*) AS total
    FROM pedidos
")->fetch_assoc()["total"] ?? 0;

$totalPendientes = $conexion->query("
    SELECT COUNT(*) AS total
    FROM pedidos
    WHERE estado = 'Pendiente'
")->fetch_assoc()["total"] ?? 0;

$totalEntregados = $conexion->query("
    SELECT COUNT(*) AS total
    FROM pedidos
    WHERE estado = 'Entregado'
")->fetch_assoc()["total"] ?? 0;

$ventasEntregadas = $conexion->query("
    SELECT COALESCE(SUM(total), 0) AS total
    FROM pedidos
    WHERE estado = 'Entregado'
")->fetch_assoc()["total"] ?? 0;

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Pedidos </title>

<link rel="stylesheet" href="panel.css">

<style>

/* ===== CONTENIDO GENERAL ===== */

.contenido {
    width: 100%;
    min-width: 0;
}

.contenido-principal {
    width: 100%;
    min-width: 0;
    box-sizing: border-box;
}

/* ===== ESTADÍSTICAS ===== */

.tarjetas {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 18px;
    width: 100%;
    margin-bottom: 25px;
}

.tarjeta {
    min-width: 0;
    box-sizing: border-box;
}

/* ===== MÓDULO ===== */

.modulos {
    display: block !important;
    width: 100% !important;
    max-width: none !important;
    min-width: 0;
}

.modulo {
    display: block;
    width: 100% !important;
    max-width: none !important;
    min-width: 0;
    box-sizing: border-box;
}

/* ===== ENCABEZADO ===== */

.encabezado-modulo {
    display: flex;
    width: 100%;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

.encabezado-modulo h3 {
    margin-bottom: 5px;
}

/* ===== BOTONES ===== */

.btn-principal {
    background: #27865b;
    color: white;
    border: none;
    border-radius: 7px;
    padding: 11px 17px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
    transition: background .2s;
}

.btn-principal:hover {
    background: #176344;
}

.btn-secundario {
    background: #eaf6ef;
    color: #176344;
    border: none;
    border-radius: 7px;
    padding: 10px 14px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
}

.btn-secundario:hover {
    background: #d8eee0;
}

/* ===== FILTROS ===== */

.filtros {
    display: flex;
    width: 100%;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 18px;
    box-sizing: border-box;
}

.filtros input,
.filtros select {
    padding: 11px;
    border: 1px solid #dce5df;
    border-radius: 7px;
    font-size: 14px;
    background: white;
    color: #263b32;
    box-sizing: border-box;
}

.filtros input[name="buscar"] {
    flex: 1;
    min-width: 200px;
}

.filtros input[type="date"] {
    min-width: 145px;
}

/* ===== CONTADOR ===== */

.contador {
    color: #68766e;
    font-size: 13px;
    margin-bottom: 12px;
}

/* ===== TABLA ===== */

.tabla-contenedor {
    display: block;
    width: 100%;
    max-width: 100%;
    overflow: visible;
    box-sizing: border-box;
}

.tabla-pedidos {
    width: 100% !important;
    min-width: 0 !important;
    table-layout: auto;
    border-collapse: collapse;
    border-spacing: 0;
}

.tabla-pedidos th,
.tabla-pedidos td {
    padding: 13px 9px;
    text-align: center;
    vertical-align: middle;
    border-bottom: 1px solid #edf0ed;
    font-size: 13px;
    line-height: 1.4;
    white-space: normal;
    overflow-wrap: anywhere;
    word-break: normal;
}

.tabla-pedidos th {
    background: #f5faf6;
    color: #176344;
    font-weight: 700;
}

.tabla-pedidos td {
    color: #405047;
}

.numero-pedido {
    color: #176344 !important;
    font-weight: 700;
}

.cliente-pedido {
    font-weight: 600;
}

/* ===== ESTADOS ===== */

.estado {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

.estado-pendiente {
    background: #fff3cd;
    color: #856404;
}

.estado-confirmado {
    background: #eaf6ef;
    color: #176344;
}

.estado-camino {
    background: #e5f0ff;
    color: #245a9b;
}

.estado-entregado {
    background: #d9f2e3;
    color: #176344;
}

.estado-cancelado {
    background: #fdecec;
    color: #a12626;
}

/* ===== FORMULARIO DE ESTADO ===== */

.form-estado {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    flex-wrap: wrap;
}

.form-estado select {
    max-width: 125px;
    padding: 8px;
    border: 1px solid #dce5df;
    border-radius: 7px;
    background: white;
    font-size: 12px;
}

.form-estado button {
    padding: 8px 10px;
    font-size: 12px;
}

/* ===== MENSAJES ===== */

.mensaje {
    padding: 13px;
    border-radius: 8px;
    margin-bottom: 18px;
}

.mensaje.exito {
    background: #eaf6ef;
    color: #176344;
}

.mensaje.error {
    background: #fdecec;
    color: #a12626;
}

/* ===== SIN RESULTADOS ===== */

.sin-resultados {
    text-align: center;
    padding: 25px !important;
    color: #68766e !important;
}

/* ===== RESPONSIVE ===== */

@media(max-width: 1100px) {

    .tarjetas {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .tabla-pedidos th,
    .tabla-pedidos td {
        font-size: 11px;
        padding: 9px 5px;
    }

}

@media(max-width: 700px) {

    .tarjetas {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .filtros {
        flex-wrap: wrap;
    }

    .filtros input,
    .filtros select {
        min-width: 100%;
    }

    .tabla-pedidos th,
    .tabla-pedidos td {
        font-size: 9px;
        padding: 7px 3px;
    }

    .encabezado-modulo {
        align-items: flex-start;
    }

    .form-estado {
        flex-direction: column;
    }

}

@media(max-width: 420px) {

    .tarjetas {
        grid-template-columns: 1fr;
    }

}

</style>

</head>

<body>

<div class="panel-layout">

    <!-- ===== MENÚ LATERAL ===== -->

    <aside class="sidebar">

        <div class="logo"></div>

        <p class="menu-titulo">ADMINISTRACIÓN</p>

        <nav class="menu">

            <a href="dashboard.php">Inicio</a>
            <a href="empleados.php">Empleados</a>
            <a href="clientes.php">Clientes</a>
            <a href="mascotas.php">Mascotas</a>
            <a href="pacientes.php">Pacientes</a>
            <a href="citas.php">Citas</a>
            <a href="productos.php">Productos</a>
            <a href="pedidos.php" class="activo">Pedidos</a>
            <a href="actividad.php">Actividad</a>
            <a href="reportes.php">Reportes</a>

        </nav>

        <div class="sidebar-footer">
            <a href="logout.php">Cerrar sesión</a>
        </div>

    </aside>

    <!-- ===== CONTENIDO PRINCIPAL ===== -->

    <main class="contenido">

        <header class="topbar">

            <h2>Pedidos</h2>

            <div class="usuario">

                <div class="avatar">A</div>

                <span>
                    <?= limpiar($_SESSION["admin_nombre"] ?? "Administrador") ?>
                </span>

            </div>

        </header>

        <section class="contenido-principal">

            <!-- PRESENTACIÓN -->

            <div class="bienvenida">

                <h2>Gestión de pedidos</h2>

                <p>
                    Consulta los pedidos de los clientes y administra
                    el estado de cada compra.
                </p>

            </div>

            <!-- MENSAJES -->

            <?php if ($mensaje !== ""): ?>

                <div class="mensaje <?= limpiar($tipoMensaje) ?>">
                    <?= limpiar($mensaje) ?>
                </div>

            <?php endif; ?>

            <!-- ESTADÍSTICAS -->

            <div class="tarjetas">

                <div class="tarjeta">
                    <h3>Total de pedidos</h3>
                    <h2><?= (int)$totalPedidos ?></h2>
                </div>

                <div class="tarjeta">
                    <h3>Pedidos pendientes</h3>
                    <h2><?= (int)$totalPendientes ?></h2>
                </div>

                <div class="tarjeta">
                    <h3>Pedidos entregados</h3>
                    <h2><?= (int)$totalEntregados ?></h2>
                </div>

                <div class="tarjeta">
                    <h3>Ventas entregadas</h3>
                    <h2>
                        $<?= number_format((float)$ventasEntregadas, 2) ?>
                    </h2>
                </div>

            </div>

            <!-- TABLA DE PEDIDOS -->

            <div class="modulos">

                <div class="modulo">

                    <div class="encabezado-modulo">

                        <div>
                            <h3>Pedidos registrados</h3>

                            <p>
                                Consulta la información y actualiza
                                el estado de los pedidos.
                            </p>
                        </div>

                    </div>

                    <!-- BUSCADOR Y FILTROS -->

                    <form method="GET" class="filtros">

                        <input
                            type="text"
                            name="buscar"
                            placeholder="Buscar pedido o cliente..."
                            value="<?= limpiar($buscar) ?>"
                        >

                        <select name="estado">

                            <option value="">Todos los estados</option>

                            <?php foreach ($estados as $estado): ?>

                                <option
                                    value="<?= limpiar($estado) ?>"
                                    <?= $filtroEstado === $estado ? "selected" : "" ?>
                                >
                                    <?= limpiar($estado) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                        <input
                            type="date"
                            name="fecha_inicio"
                            value="<?= limpiar($fechaInicio) ?>"
                            title="Fecha inicial"
                        >

                        <input
                            type="date"
                            name="fecha_fin"
                            value="<?= limpiar($fechaFin) ?>"
                            title="Fecha final"
                        >

                        <button type="submit" class="btn-principal">
                            Buscar
                        </button>

                        <a href="pedidos.php" class="btn-secundario">
                            Limpiar
                        </a>

                    </form>

                    <div class="contador">
                        Pedidos encontrados: <?= $pedidos->num_rows ?>
                    </div>

                    <!-- TABLA -->

                    <div class="tabla-contenedor">

                        <table class="tabla-pedidos">

                            <thead>

                                <tr>
                                    <th>ID</th>
                                    <th>Cliente</th>
                                    <th>Receptor</th>
                                    <th>Teléfono</th>
                                    <th>Dirección</th>
                                    <th>Total</th>
                                    <th>Estado</th>
                                    <th>Fecha</th>
                                    <th>Actualizar</th>
                                </tr>

                            </thead>

                            <tbody>

                            <?php if ($pedidos->num_rows > 0): ?>

                                <?php while ($p = $pedidos->fetch_assoc()): ?>

                                    <?php
                                    $claseEstado = "estado-pendiente";

                                    switch ($p["estado"]) {
                                        case "Confirmado":
                                            $claseEstado = "estado-confirmado";
                                            break;

                                        case "En camino":
                                            $claseEstado = "estado-camino";
                                            break;

                                        case "Entregado":
                                            $claseEstado = "estado-entregado";
                                            break;

                                        case "Cancelado":
                                            $claseEstado = "estado-cancelado";
                                            break;
                                    }
                                    ?>

                                    <tr>

                                        <td class="numero-pedido">
                                            #<?= (int)$p["id_pedido"] ?>
                                        </td>

                                        <td class="cliente-pedido">
                                            <?= limpiar(
                                                $p["nombre_cliente"] . " " .
                                                $p["apellido_cliente"]
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= limpiar($p["nombre_receptor"]) ?>
                                        </td>

                                        <td>
                                            <?= limpiar($p["telefono"]) ?>
                                        </td>

                                        <td>
                                            <?= limpiar($p["direccion"]) ?>

                                            <?php if (!empty($p["referencias"])): ?>
                                                <br>
                                                <small>
                                                    <?= limpiar($p["referencias"]) ?>
                                                </small>
                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <strong>
                                                $<?= number_format((float)$p["total"], 2) ?>
                                            </strong>
                                        </td>

                                        <td>
                                            <span class="estado <?= $claseEstado ?>">
                                                <?= limpiar($p["estado"]) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <?= !empty($p["fecha_pedido"])
                                                ? date("d/m/Y", strtotime($p["fecha_pedido"]))
                                                : "-" ?>
                                        </td>

                                        <td>

                                            <form method="POST" class="form-estado">

                                                <input
                                                    type="hidden"
                                                    name="id_pedido"
                                                    value="<?= (int)$p["id_pedido"] ?>"
                                                >

                                                <select name="estado" required>

                                                    <?php foreach ($estados as $estado): ?>

                                                        <option
                                                            value="<?= limpiar($estado) ?>"
                                                            <?= $p["estado"] === $estado ? "selected" : "" ?>
                                                        >
                                                            <?= limpiar($estado) ?>
                                                        </option>

                                                    <?php endforeach; ?>

                                                </select>

                                                <button
                                                    type="submit"
                                                    name="actualizar_estado"
                                                    class="btn-secundario"
                                                >
                                                    Guardar
                                                </button>

                                            </form>

                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="9" class="sin-resultados">
                                        No se encontraron pedidos registrados.
                                    </td>
                                </tr>

                            <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

        </section>

    </main>

</div>

</body>
</html>
