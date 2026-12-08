
<?php
session_start();
require_once "../Conexion.php";

// ======================================
// VERIFICAR SESIÓN DEL EMPLEADO
// ======================================

if (
    !isset($_SESSION["empleado_id"]) ||
    ($_SESSION["rol"] ?? "") !== "empleado"
) {
    header("Location: ../acceso.php");
    exit;
}

$nombreEmpleado = $_SESSION["empleado_nombre"] ?? "Empleado";

$mensaje = "";
$tipoMensaje = "success";

// ======================================
// PROTEGER TEXTO HTML
// ======================================

function limpiarPedido($valor) {
    return htmlspecialchars((string)$valor, ENT_QUOTES, "UTF-8");
}

// ======================================
// ESTADOS PERMITIDOS
// ======================================

$estadosPermitidos = [
    "Pendiente",
    "Confirmado",
    "En camino",
    "Entregado",
    "Cancelado"
];

// ======================================
// ACTUALIZAR ESTADO DEL PEDIDO
// ======================================

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["actualizar_estado"])) {

    $idPedido = (int)($_POST["id_pedido"] ?? 0);
    $nuevoEstado = $_POST["estado"] ?? "";

    if (
        $idPedido <= 0 ||
        !in_array($nuevoEstado, $estadosPermitidos, true)
    ) {

        $mensaje = "Los datos del pedido no son válidos.";
        $tipoMensaje = "error";

    } else {

        $stmt = $conexion->prepare(
            "UPDATE pedidos SET estado = ? WHERE id_pedido = ?"
        );

        $stmt->bind_param("si", $nuevoEstado, $idPedido);

        if ($stmt->execute()) {

            if ($stmt->affected_rows > 0) {
                $mensaje = "El estado del pedido se actualizó correctamente.";
            } else {
                // Comprobar si el pedido existe aunque el estado no haya cambiado
                $verificar = $conexion->prepare(
                    "SELECT id_pedido FROM pedidos WHERE id_pedido = ?"
                );

                $verificar->bind_param("i", $idPedido);
                $verificar->execute();

                if ($verificar->get_result()->num_rows > 0) {
                    $mensaje = "El pedido conserva el mismo estado.";
                } else {
                    $mensaje = "No se encontró el pedido.";
                    $tipoMensaje = "error";
                }

                $verificar->close();
            }

        } else {

            $mensaje = "No fue posible actualizar el pedido.";
            $tipoMensaje = "error";

        }

        $stmt->close();
    }
}

// ======================================
// FILTRO DE PEDIDOS
// ======================================

$filtro = $_GET["estado"] ?? "Todos";

$filtrosPermitidos = array_merge(
    ["Todos"],
    $estadosPermitidos
);

if (!in_array($filtro, $filtrosPermitidos, true)) {
    $filtro = "Todos";
}

// ======================================
// CONSULTAR PEDIDOS
// ======================================

$sql = "SELECT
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
            ON p.id_cliente = c.id_cliente";

if ($filtro !== "Todos") {

    $sql .= " WHERE p.estado = ?";

}

$sql .= " ORDER BY p.fecha_pedido DESC, p.id_pedido DESC";

$stmt = $conexion->prepare($sql);

if ($filtro !== "Todos") {
    $stmt->bind_param("s", $filtro);
}

$stmt->execute();
$pedidos = $stmt->get_result();

// ======================================
// CONTADORES
// ======================================

function contarPedidos($conexion, $estado = null) {

    if ($estado === null) {

        $resultado = $conexion->query(
            "SELECT COUNT(*) AS total FROM pedidos"
        );

    } else {

        $stmt = $conexion->prepare(
            "SELECT COUNT(*) AS total FROM pedidos WHERE estado = ?"
        );

        $stmt->bind_param("s", $estado);
        $stmt->execute();

        $resultado = $stmt->get_result();
    }

    $total = (int)$resultado->fetch_assoc()["total"];

    if (isset($stmt)) {
        $stmt->close();
    }

    return $total;
}

$totalPedidos = contarPedidos($conexion);
$pendientes = contarPedidos($conexion, "Pendiente");
$enCamino = contarPedidos($conexion, "En camino");
$entregados = contarPedidos($conexion, "Entregado");

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Pedidos</title>

<link rel="stylesheet" href="panel.css">

<style>

.contenido-principal {
    padding: 30px;
}

.bienvenida {
    margin-bottom: 28px;
}

.bienvenida h1 {
    color: #176344;
    font-size: 28px;
}

.bienvenida p {
    color: #68766e;
    margin-top: 8px;
}

/* TARJETAS */

.resumen-pedidos {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 30px;
}

.resumen {
    background: white;
    padding: 22px;
    border-radius: 13px;
    border: 1px solid #edf2ee;
    box-shadow: 0 4px 15px rgba(0,0,0,.05);
}

.resumen span {
    color: #68766e;
    font-size: 14px;
}

.resumen h2 {
    color: #176344;
    font-size: 29px;
    margin-top: 10px;
}

/* PANEL */

.panel-pedidos {
    background: white;
    padding: 25px;
    border-radius: 13px;
    margin-bottom: 25px;
    border: 1px solid #edf2ee;
    box-shadow: 0 4px 15px rgba(0,0,0,.05);
}

.panel-pedidos h2 {
    color: #176344;
    margin-bottom: 8px;
}

.descripcion-panel {
    color: #68766e;
    font-size: 14px;
    margin-bottom: 22px;
}

/* FILTROS */

.filtros {
    display: flex;
    gap: 9px;
    flex-wrap: wrap;
    margin-bottom: 22px;
}

.filtros a {
    text-decoration: none;
    padding: 9px 13px;
    border-radius: 7px;
    background: #f5f8f5;
    border: 1px solid #dce8df;
    color: #176344;
    font-size: 12px;
    font-weight: bold;
}

.filtros a:hover,
.filtros a.activo {
    background: #27865b;
    color: white;
}

/* TABLA */

.tabla-contenedor {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1150px;
}

th {
    background: #eaf6ef;
    color: #176344;
    padding: 15px;
    text-align: left;
    font-size: 13px;
}

td {
    padding: 15px;
    border-bottom: 1px solid #edf1ed;
    color: #45564c;
    font-size: 13px;
    vertical-align: top;
}

.cliente {
    color: #263b32;
    font-weight: bold;
}

.cliente small {
    display: block;
    color: #68766e;
    font-weight: normal;
    margin-top: 4px;
}

.direccion {
    max-width: 190px;
    line-height: 1.5;
}

.estado {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
    white-space: nowrap;
}

.estado-Pendiente {
    background: #fff3d9;
    color: #a36b00;
}

.estado-Confirmado {
    background: #e2f5e9;
    color: #21834d;
}

.estado-En-camino {
    background: #e4efff;
    color: #2862a5;
}

.estado-Entregado {
    background: #e2f5e9;
    color: #176344;
}

.estado-Cancelado {
    background: #ffe6e6;
    color: #b42318;
}

/* PRODUCTOS DEL PEDIDO */

.detalles-pedido {
    min-width: 190px;
}

.detalles-pedido div {
    padding: 5px 0;
    border-bottom: 1px solid #edf1ed;
}

.detalles-pedido small {
    color: #68766e;
}

.total {
    color: #176344;
    font-weight: bold;
    white-space: nowrap;
}

/* FORMULARIO ESTADO */

.form-estado {
    display: flex;
    flex-direction: column;
    gap: 8px;
    min-width: 145px;
}

.form-estado select {
    padding: 9px;
    border: 1px solid #d5e2d9;
    border-radius: 7px;
    font-size: 12px;
    background: white;
}

.btn {
    display: inline-block;
    padding: 10px 13px;
    border: none;
    border-radius: 7px;
    font-size: 12px;
    font-weight: bold;
    cursor: pointer;
    text-decoration: none;
}

.btn-actualizar {
    background: #27865b;
    color: white;
}

.btn-actualizar:hover {
    background: #176344;
}

/* MENSAJES */

.mensaje {
    padding: 14px;
    border-radius: 8px;
    margin-bottom: 22px;
    font-size: 14px;
}

.mensaje.success {
    background: #e2f5e9;
    color: #176344;
}

.mensaje.error {
    background: #ffe8e8;
    color: #b42318;
}

.sin-registros {
    text-align: center;
    padding: 35px;
    color: #68766e;
}

/* RESPONSIVE */

@media(max-width: 1100px) {
    .resumen-pedidos {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 800px) {
    .contenido-principal {
        padding: 18px;
    }
}

@media(max-width: 550px) {
    .resumen-pedidos {
        grid-template-columns: 1fr;
    }

    .panel-pedidos {
        padding: 18px;
    }
}

</style>

</head>

<body>

<div class="panel-layout">

    <!-- MENÚ LATERAL -->

    <aside class="sidebar">

        <div class="logo">

            <div class="logo-icon">P</div>

            <div>
               
                <small>Área de trabajo</small>
            </div>

        </div>

        <p class="menu-titulo">Mi espacio de trabajo</p>

        <nav class="menu">

            <a href="dashboard.php">
                <span>01</span> Inicio
            </a>

            <a href="productos.php">
                <span>02</span> Productos
            </a>

            <a href="citas.php">
                <span>03</span> Citas
            </a>

            <a href="mascotas.php">
                <span>04</span> Mascotas
            </a>

            <a href="pacientes.php">
                <span>05</span> Pacientes
            </a>

            <a href="pedidos.php" class="activo">
                <span>06</span> Pedidos
            </a>

        </nav>

        <div class="sidebar-footer">
            <a href="logout.php">Cerrar sesión</a>
        </div>

    </aside>

    <!-- CONTENIDO PRINCIPAL -->

    <div class="contenido">

        <header class="topbar">

            <h3>Administración de pedidos</h3>

            <div class="usuario">

                <div class="avatar">E</div>

                <div>
                    <strong>
                        <?= limpiarPedido($nombreEmpleado) ?>
                    </strong>

                    <small>Empleado</small>
                </div>

            </div>

        </header>

        <main class="contenido-principal">

            <!-- BIENVENIDA -->

            <section class="bienvenida">

                <h1>Gestión de pedidos</h1>

                <p>
                    Consulta las compras de los clientes y actualiza
                    el seguimiento de sus entregas.
                </p>

            </section>

            <!-- MENSAJES -->

            <?php if ($mensaje !== ""): ?>

                <div class="mensaje <?= limpiarPedido($tipoMensaje) ?>">
                    <?= limpiarPedido($mensaje) ?>
                </div>

            <?php endif; ?>

            <!-- RESUMEN -->

            <section class="resumen-pedidos">

                <article class="resumen">
                    <span>Total de pedidos</span>
                    <h2><?= $totalPedidos ?></h2>
                </article>

                <article class="resumen">
                    <span>Pendientes</span>
                    <h2><?= $pendientes ?></h2>
                </article>

                <article class="resumen">
                    <span>En camino</span>
                    <h2><?= $enCamino ?></h2>
                </article>

                <article class="resumen">
                    <span>Entregados</span>
                    <h2><?= $entregados ?></h2>
                </article>

            </section>

            <!-- LISTADO -->

            <section class="panel-pedidos">

                <h2>Pedidos registrados</h2>

                <p class="descripcion-panel">
                    Consulta los productos comprados y administra el estado de cada pedido.
                </p>

                <!-- FILTROS -->

                <div class="filtros">

                    <a href="pedidos.php"
                       class="<?= $filtro === 'Todos' ? 'activo' : '' ?>">
                        Todos
                    </a>

                    <?php foreach ($estadosPermitidos as $estado): ?>

                        <a
                            href="pedidos.php?estado=<?= urlencode($estado) ?>"
                            class="<?= $filtro === $estado ? 'activo' : '' ?>"
                        >
                            <?= limpiarPedido($estado) ?>
                        </a>

                    <?php endforeach; ?>

                </div>

                <!-- TABLA -->

                <div class="tabla-contenedor">

                    <table>

                        <thead>

                            <tr>
                                <th>Pedido</th>
                                <th>Cliente</th>
                                <th>Receptor</th>
                                <th>Entrega</th>
                                <th>Productos</th>
                                <th>Total</th>
                                <th>Fecha</th>
                                <th>Estado</th>
                                <th>Actualizar</th>
                            </tr>

                        </thead>

                        <tbody>

                        <?php if ($pedidos->num_rows > 0): ?>

                            <?php while ($pedido = $pedidos->fetch_assoc()): ?>

                                <tr>

                                    <td>
                                        <strong>
                                            #<?= (int)$pedido["id_pedido"] ?>
                                        </strong>
                                    </td>

                                    <td class="cliente">

                                        <?= limpiarPedido(
                                            $pedido["nombre_cliente"] . " " .
                                            $pedido["apellido_cliente"]
                                        ) ?>

                                        <small>
                                            <?= limpiarPedido($pedido["correo"]) ?>
                                        </small>

                                    </td>

                                    <td>
                                        <?= limpiarPedido($pedido["nombre_receptor"]) ?>

                                        <br>

                                        <small>
                                            <?= limpiarPedido($pedido["telefono"]) ?>
                                        </small>
                                    </td>

                                    <td class="direccion">

                                        <?= limpiarPedido($pedido["direccion"]) ?>

                                        <?php if (!empty($pedido["referencias"])): ?>

                                            <br>

                                            <small>
                                                Referencias:
                                                <?= limpiarPedido($pedido["referencias"]) ?>
                                            </small>

                                        <?php endif; ?>

                                    </td>

                                    <td class="detalles-pedido">

                                        <?php

                                        $stmtDetalle = $conexion->prepare(
                                            "SELECT
                                                nombre_producto,
                                                precio_unitario,
                                                cantidad,
                                                subtotal
                                             FROM pedido_detalles
                                             WHERE id_pedido = ?"
                                        );

                                        $idDetalle = (int)$pedido["id_pedido"];

                                        $stmtDetalle->bind_param("i", $idDetalle);
                                        $stmtDetalle->execute();

                                        $detalles = $stmtDetalle->get_result();

                                        ?>

                                        <?php if ($detalles->num_rows > 0): ?>

                                            <?php while ($detalle = $detalles->fetch_assoc()): ?>

                                                <div>

                                                    <strong>
                                                        <?= limpiarPedido($detalle["nombre_producto"]) ?>
                                                    </strong>

                                                    <br>

                                                    <small>
                                                        <?= (int)$detalle["cantidad"] ?> ×
                                                        $<?= number_format((float)$detalle["precio_unitario"], 2) ?>
                                                        = $<?= number_format((float)$detalle["subtotal"], 2) ?>
                                                    </small>

                                                </div>

                                            <?php endwhile; ?>

                                        <?php else: ?>

                                            <small>Sin detalles registrados</small>

                                        <?php endif; ?>

                                        <?php
                                        $detalles->free();
                                        $stmtDetalle->close();
                                        ?>

                                    </td>

                                    <td class="total">
                                        $<?= number_format((float)$pedido["total"], 2) ?>
                                    </td>

                                    <td>
                                        <?= date(
                                            "d/m/Y H:i",
                                            strtotime($pedido["fecha_pedido"])
                                        ) ?>
                                    </td>

                                    <td>

                                        <span class="estado estado-<?= str_replace(" ", "-", limpiarPedido($pedido["estado"])) ?>">
                                            <?= limpiarPedido($pedido["estado"]) ?>
                                        </span>

                                    </td>

                                    <td>

                                        <form method="POST" class="form-estado">

                                            <input
                                                type="hidden"
                                                name="id_pedido"
                                                value="<?= (int)$pedido["id_pedido"] ?>"
                                            >

                                            <select name="estado" required>

                                                <?php foreach ($estadosPermitidos as $estado): ?>

                                                    <option
                                                        value="<?= limpiarPedido($estado) ?>"
                                                        <?= $pedido["estado"] === $estado ? "selected" : "" ?>
                                                    >
                                                        <?= limpiarPedido($estado) ?>
                                                    </option>

                                                <?php endforeach; ?>

                                            </select>

                                            <button
                                                type="submit"
                                                name="actualizar_estado"
                                                class="btn btn-actualizar"
                                            >
                                                Actualizar
                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="9" class="sin-registros">
                                    No hay pedidos registrados en esta categoría.
                                </td>
                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>

        </main>

    </div>

</div>

</body>
</html>

<?php
$pedidos->free();
$stmt->close();
?>
