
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
$productoEditar = null;

// ======================================
// PROTEGER TEXTO HTML
// ======================================

function limpiar($valor) {
    return htmlspecialchars((string)$valor, ENT_QUOTES, "UTF-8");
}

// ======================================
// AGREGAR PRODUCTO
// ======================================

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["agregar"])) {

    $nombre = trim($_POST["nombre"] ?? "");
    $descripcion = trim($_POST["descripcion"] ?? "");
    $precio = (float)($_POST["precio"] ?? 0);
    $stock = (int)($_POST["stock"] ?? 0);
    $imagen = trim($_POST["imagen"] ?? "");

    if ($nombre === "" || $precio < 0 || $stock < 0) {

        $mensaje = "Verifica los datos del producto.";
        $tipoMensaje = "error";

    } else {

        $sql = "INSERT INTO productos
                (nombre, descripcion, precio, stock, imagen, activo)
                VALUES (?, ?, ?, ?, ?, 1)";

        $stmt = $conexion->prepare($sql);

        $stmt->bind_param(
            "ssdis",
            $nombre,
            $descripcion,
            $precio,
            $stock,
            $imagen
        );

        if ($stmt->execute()) {
            $mensaje = "Producto agregado correctamente.";
        } else {
            $mensaje = "Error al agregar el producto.";
            $tipoMensaje = "error";
        }

        $stmt->close();
    }
}

// ======================================
// MODIFICAR PRODUCTO
// ======================================

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["modificar"])) {

    $id = (int)($_POST["id_producto"] ?? 0);
    $nombre = trim($_POST["nombre"] ?? "");
    $descripcion = trim($_POST["descripcion"] ?? "");
    $precio = (float)($_POST["precio"] ?? 0);
    $stock = (int)($_POST["stock"] ?? 0);
    $imagen = trim($_POST["imagen"] ?? "");

    if ($id <= 0 || $nombre === "" || $precio < 0 || $stock < 0) {

        $mensaje = "Verifica los datos del producto.";
        $tipoMensaje = "error";

    } else {

        $sql = "UPDATE productos
                SET nombre = ?,
                    descripcion = ?,
                    precio = ?,
                    stock = ?,
                    imagen = ?
                WHERE id_producto = ? AND activo = 1";

        $stmt = $conexion->prepare($sql);

        $stmt->bind_param(
            "ssdisi",
            $nombre,
            $descripcion,
            $precio,
            $stock,
            $imagen,
            $id
        );

        if ($stmt->execute()) {
            $mensaje = "Producto modificado correctamente.";
        } else {
            $mensaje = "Error al modificar el producto.";
            $tipoMensaje = "error";
        }

        $stmt->close();
    }
}

// ======================================
// ELIMINAR PRODUCTO
// ======================================

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["eliminar"])) {

    $id = (int)($_POST["id_producto"] ?? 0);

    $sql = "UPDATE productos SET activo = 0 WHERE id_producto = ?";

    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $id);

    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $mensaje = "Producto eliminado de la tienda.";
    } else {
        $mensaje = "No se pudo eliminar el producto.";
        $tipoMensaje = "error";
    }

    $stmt->close();
}

// ======================================
// RECUPERAR PRODUCTO PARA EDITAR
// ======================================

if (isset($_GET["editar"])) {

    $id = (int)$_GET["editar"];

    $stmt = $conexion->prepare(
        "SELECT * FROM productos
         WHERE id_producto = ? AND activo = 1"
    );

    $stmt->bind_param("i", $id);
    $stmt->execute();

    $resultadoEditar = $stmt->get_result();
    $productoEditar = $resultadoEditar->fetch_assoc();

    $stmt->close();
}

// ======================================
// CONSULTAR PRODUCTOS ACTIVOS
// ======================================

$productos = $conexion->query(
    "SELECT *
     FROM productos
     WHERE activo = 1
     ORDER BY fecha_registro DESC"
);

// ======================================
// CONTADORES
// ======================================

$totalProductos = $conexion->query(
    "SELECT COUNT(*) AS total
     FROM productos
     WHERE activo = 1"
)->fetch_assoc()["total"] ?? 0;

$totalStock = $conexion->query(
    "SELECT COALESCE(SUM(stock), 0) AS total
     FROM productos
     WHERE activo = 1"
)->fetch_assoc()["total"] ?? 0;

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Productos</title>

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

.resumen-productos {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
    margin-bottom: 30px;
}

.resumen {
    background: white;
    padding: 23px;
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
    font-size: 30px;
    margin-top: 10px;
}

/* PANELES */

.panel-productos {
    background: white;
    padding: 25px;
    border-radius: 13px;
    margin-bottom: 25px;
    border: 1px solid #edf2ee;
    box-shadow: 0 4px 15px rgba(0,0,0,.05);
}

.panel-productos h2 {
    color: #176344;
    margin-bottom: 8px;
}

.descripcion-panel {
    color: #68766e;
    font-size: 14px;
    margin-bottom: 22px;
}

/* FORMULARIO */

.formulario {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
}

.campo {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.campo.completo {
    grid-column: 1 / -1;
}

.campo label {
    color: #263b32;
    font-size: 14px;
    font-weight: bold;
}

.campo input,
.campo textarea {
    width: 100%;
    padding: 13px;
    border: 1px solid #d5e2d9;
    border-radius: 8px;
    font-size: 14px;
    font-family: inherit;
    outline: none;
}

.campo input:focus,
.campo textarea:focus {
    border-color: #27865b;
    box-shadow: 0 0 0 3px rgba(39,134,91,.08);
}

.campo textarea {
    resize: vertical;
    min-height: 90px;
}

/* BOTONES */

.botones-formulario {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    align-items: center;
}

.btn {
    display: inline-block;
    padding: 11px 17px;
    border: none;
    border-radius: 8px;
    font-size: 13px;
    font-weight: bold;
    cursor: pointer;
    text-decoration: none;
    transition: .2s;
}

.btn-guardar {
    background: #27865b;
    color: white;
}

.btn-guardar:hover {
    background: #176344;
}

.btn-cancelar {
    background: #edf2ee;
    color: #45564c;
}

.btn-cancelar:hover {
    background: #dce8df;
}

/* TABLA */

.tabla-contenedor {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
}

th {
    background: #eaf6ef;
    color: #176344;
    padding: 15px;
    text-align: left;
    font-size: 13px;
}

td {
    padding: 14px;
    border-bottom: 1px solid #edf1ed;
    color: #45564c;
    font-size: 13px;
    vertical-align: middle;
}

.imagen-producto {
    width: 65px;
    height: 65px;
    object-fit: contain;
    border-radius: 8px;
    background: #f5f8f5;
}

.sin-imagen {
    width: 65px;
    height: 65px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #eaf6ef;
    color: #68766e;
    border-radius: 8px;
    font-size: 11px;
    text-align: center;
}

.acciones {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.btn-editar {
    background: #e6a23c;
    color: white;
}

.btn-eliminar {
    background: #ffe8e8;
    color: #b42318;
}

.btn-editar:hover {
    background: #c8892e;
}

.btn-eliminar:hover {
    background: #fbd3d3;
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

.sin-productos {
    text-align: center;
    padding: 35px;
    color: #68766e;
}

/* RESPONSIVE */

@media(max-width: 800px) {

    .contenido-principal {
        padding: 18px;
    }

    .resumen-productos {
        grid-template-columns: 1fr;
    }

}

@media(max-width: 600px) {

    .formulario {
        grid-template-columns: 1fr;
    }

    .campo.completo {
        grid-column: auto;
    }

    .panel-productos {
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

            <a href="productos.php" class="activo">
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

            <a href="pedidos.php">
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

            <h3>Productos e inventario</h3>

            <div class="usuario">

                <div class="avatar">E</div>

                <div>
                    <strong>
                        <?= limpiar($nombreEmpleado) ?>
                    </strong>

                    <small>Empleado</small>
                </div>

            </div>

        </header>

        <main class="contenido-principal">

            <!-- BIENVENIDA -->

            <section class="bienvenida">

                <h1>Gestión de productos</h1>

                <p>
                    Administra los productos, precios y existencias
                    disponibles en la tienda PetCare.
                </p>

            </section>

            <!-- MENSAJES -->

            <?php if ($mensaje !== ""): ?>

                <div class="mensaje <?= limpiar($tipoMensaje) ?>">
                    <?= limpiar($mensaje) ?>
                </div>

            <?php endif; ?>

            <!-- RESUMEN -->

            <section class="resumen-productos">

                <article class="resumen">

                    <span>Productos activos</span>

                    <h2>
                        <?= (int)$totalProductos ?>
                    </h2>

                </article>

                <article class="resumen">

                    <span>Existencias totales</span>

                    <h2>
                        <?= (int)$totalStock ?>
                    </h2>

                </article>

            </section>

            <!-- FORMULARIO -->

            <section class="panel-productos">

                <h2>
                    <?= $productoEditar ? "Modificar producto" : "Agregar nuevo producto" ?>
                </h2>

                <p class="descripcion-panel">
                    Completa los datos para registrar o actualizar un producto.
                </p>

                <form method="POST" class="formulario">

                    <?php if ($productoEditar): ?>

                        <input
                            type="hidden"
                            name="id_producto"
                            value="<?= (int)$productoEditar["id_producto"] ?>"
                        >

                    <?php endif; ?>

                    <div class="campo">

                        <label>Nombre del producto</label>

                        <input
                            type="text"
                            name="nombre"
                            required
                            value="<?= limpiar($productoEditar["nombre"] ?? "") ?>"
                            placeholder="Ej. Alimento para perro"
                        >

                    </div>

                    <div class="campo">

                        <label>Precio ($)</label>

                        <input
                            type="number"
                            name="precio"
                            step="0.01"
                            min="0"
                            required
                            value="<?= limpiar($productoEditar["precio"] ?? "") ?>"
                            placeholder="0.00"
                        >

                    </div>

                    <div class="campo">

                        <label>Existencias</label>

                        <input
                            type="number"
                            name="stock"
                            min="0"
                            required
                            value="<?= limpiar($productoEditar["stock"] ?? "") ?>"
                            placeholder="Cantidad disponible"
                        >

                    </div>

                    <div class="campo">

                        <label>URL de la imagen</label>

                        <input
                            type="text"
                            name="imagen"
                            value="<?= limpiar($productoEditar["imagen"] ?? "") ?>"
                            placeholder="https://ejemplo.com/imagen.jpg"
                        >

                    </div>

                    <div class="campo completo">

                        <label>Descripción</label>

                        <textarea
                            name="descripcion"
                            placeholder="Describe las características del producto..."
                        ><?= limpiar($productoEditar["descripcion"] ?? "") ?></textarea>

                    </div>

                    <div class="campo completo">

                        <div class="botones-formulario">

                            <?php if ($productoEditar): ?>

                                <button
                                    type="submit"
                                    name="modificar"
                                    class="btn btn-guardar"
                                >
                                    Guardar cambios
                                </button>

                                <a
                                    href="productos.php"
                                    class="btn btn-cancelar"
                                >
                                    Cancelar edición
                                </a>

                            <?php else: ?>

                                <button
                                    type="submit"
                                    name="agregar"
                                    class="btn btn-guardar"
                                >
                                    Agregar producto
                                </button>

                            <?php endif; ?>

                        </div>

                    </div>

                </form>

            </section>

            <!-- TABLA DE PRODUCTOS -->

            <section class="panel-productos">

                <h2>Productos registrados</h2>

                <p class="descripcion-panel">
                    Consulta, modifica o retira productos de la tienda.
                </p>

                <div class="tabla-contenedor">

                    <table>

                        <thead>

                            <tr>
                                <th>ID</th>
                                <th>Imagen</th>
                                <th>Producto</th>
                                <th>Precio</th>
                                <th>Stock</th>
                                <th>Acciones</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php if ($productos && $productos->num_rows > 0): ?>

                                <?php while ($producto = $productos->fetch_assoc()): ?>

                                    <tr>

                                        <td>
                                            #<?= (int)$producto["id_producto"] ?>
                                        </td>

                                        <td>

                                            <?php if (!empty($producto["imagen"])): ?>

                                                <img
                                                    src="<?= limpiar($producto["imagen"]) ?>"
                                                    class="imagen-producto"
                                                    alt="<?= limpiar($producto["nombre"]) ?>"
                                                >

                                            <?php else: ?>

                                                <div class="sin-imagen">
                                                    Sin imagen
                                                </div>

                                            <?php endif; ?>

                                        </td>

                                        <td>
                                            <strong>
                                                <?= limpiar($producto["nombre"]) ?>
                                            </strong>

                                            <br>

                                            <small>
                                                <?= limpiar($producto["descripcion"] ?? "") ?>
                                            </small>
                                        </td>

                                        <td>
                                            $<?= number_format((float)$producto["precio"], 2) ?>
                                        </td>

                                        <td>
                                            <?= (int)$producto["stock"] ?>
                                        </td>

                                        <td>

                                            <div class="acciones">

                                                <a
                                                    href="productos.php?editar=<?= (int)$producto["id_producto"] ?>"
                                                    class="btn btn-editar"
                                                >
                                                    Modificar
                                                </a>

                                                <form
                                                    method="POST"
                                                    onsubmit="return confirm('¿Seguro que deseas retirar este producto de la tienda?');"
                                                >

                                                    <input
                                                        type="hidden"
                                                        name="id_producto"
                                                        value="<?= (int)$producto["id_producto"] ?>"
                                                    >

                                                    <button
                                                        type="submit"
                                                        name="eliminar"
                                                        class="btn btn-eliminar"
                                                    >
                                                        Eliminar
                                                    </button>

                                                </form>

                                            </div>

                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="6" class="sin-productos">
                                        No hay productos registrados.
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
if ($productos instanceof mysqli_result) {
    $productos->free();
}
?>
