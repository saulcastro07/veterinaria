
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
// PROCESAR FORMULARIOS
// ======================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $accion = $_POST["accion"] ?? "";

    // ==================================
    // REGISTRAR PRODUCTO
    // ==================================

    if ($accion === "registrar" || $accion === "editar") {

        $nombre = trim($_POST["nombre"] ?? "");
        $descripcion = trim($_POST["descripcion"] ?? "");
        $precio = $_POST["precio"] ?? "";
        $stock = $_POST["stock"] ?? "";
        $imagen = trim($_POST["imagen"] ?? "");

        if (
            $nombre === "" ||
            $precio === "" ||
            $stock === ""
        ) {
            $error = "Completa los campos obligatorios.";

        } elseif (
            !is_numeric($precio) ||
            (float)$precio < 0 ||
            !is_numeric($stock) ||
            (int)$stock < 0 ||
            (string)(int)$stock !== (string)$stock
        ) {
            $error = "El precio y las existencias deben ser valores válidos. El stock debe ser un número entero.";

        } else {

            $precio = (float)$precio;
            $stock = (int)$stock;

            if ($accion === "registrar") {

                $sql = "INSERT INTO productos
                        (nombre, descripcion, precio, stock, imagen, activo)
                        VALUES (?, ?, ?, ?, ?, 1)";

                $stmt = $conexion->prepare($sql);

                if ($stmt) {

                    $stmt->bind_param(
                        "ssdis",
                        $nombre,
                        $descripcion,
                        $precio,
                        $stock,
                        $imagen
                    );

                    if ($stmt->execute()) {
                        $mensaje = "Producto registrado correctamente.";
                    } else {
                        $error = "No se pudo registrar el producto.";
                    }

                    $stmt->close();

                } else {
                    $error = "Error al preparar el registro.";
                }

            } else {

                $id_producto = (int)($_POST["id_producto"] ?? 0);

                if ($id_producto <= 0) {
                    $error = "El producto seleccionado no es válido.";

                } else {

                    $sql = "UPDATE productos
                            SET nombre = ?,
                                descripcion = ?,
                                precio = ?,
                                stock = ?,
                                imagen = ?
                            WHERE id_producto = ?";

                    $stmt = $conexion->prepare($sql);

                    if ($stmt) {

                        $stmt->bind_param(
                            "ssdisi",
                            $nombre,
                            $descripcion,
                            $precio,
                            $stock,
                            $imagen,
                            $id_producto
                        );

                        if ($stmt->execute()) {
                            $mensaje = "Producto actualizado correctamente.";
                        } else {
                            $error = "No se pudo actualizar el producto.";
                        }

                        $stmt->close();

                    } else {
                        $error = "Error al preparar la modificación.";
                    }
                }
            }
        }
    }

    // ==================================
    // ACTIVAR / DESACTIVAR PRODUCTO
    // ==================================

    elseif ($accion === "estado") {

        $id_producto = (int)($_POST["id_producto"] ?? 0);
        $nuevo_estado = (int)($_POST["activo"] ?? -1);

        if (
            $id_producto <= 0 ||
            !in_array($nuevo_estado, [0, 1], true)
        ) {
            $error = "Los datos del producto no son válidos.";

        } else {

            $sql = "UPDATE productos
                    SET activo = ?
                    WHERE id_producto = ?";

            $stmt = $conexion->prepare($sql);

            if ($stmt) {

                $stmt->bind_param(
                    "ii",
                    $nuevo_estado,
                    $id_producto
                );

                if ($stmt->execute()) {
                    $mensaje = $nuevo_estado === 1
                        ? "Producto activado correctamente."
                        : "Producto desactivado correctamente.";
                } else {
                    $error = "No se pudo cambiar el estado del producto.";
                }

                $stmt->close();

            } else {
                $error = "Error al preparar el cambio de estado.";
            }
        }
    }
}

// ======================================
// BUSCADOR Y FILTROS
// ======================================

$busqueda = trim($_GET["buscar"] ?? "");
$filtro = $_GET["estado"] ?? "todos";

if (!in_array($filtro, ["todos", "activos", "inactivos"], true)) {
    $filtro = "todos";
}

$condiciones = [];
$parametros = [];
$tipos = "";

if ($busqueda !== "") {

    $condiciones[] = "(nombre LIKE ? OR descripcion LIKE ?)";

    $buscar_sql = "%" . $busqueda . "%";

    $parametros[] = $buscar_sql;
    $parametros[] = $buscar_sql;

    $tipos .= "ss";
}

if ($filtro === "activos") {
    $condiciones[] = "activo = 1";
} elseif ($filtro === "inactivos") {
    $condiciones[] = "activo = 0";
}

$sql = "SELECT id_producto, nombre, descripcion, precio,
               stock, imagen, activo, fecha_registro
        FROM productos";

if (!empty($condiciones)) {
    $sql .= " WHERE " . implode(" AND ", $condiciones);
}

$sql .= " ORDER BY id_producto DESC";

if (!empty($parametros)) {

    $stmt = $conexion->prepare($sql);

    $stmt->bind_param($tipos, ...$parametros);
    $stmt->execute();

    $productos = $stmt->get_result();

} else {

    $productos = $conexion->query($sql);
}

// ======================================
// ESTADÍSTICAS
// ======================================

$total = (int)$conexion->query(
    "SELECT COUNT(*) AS total FROM productos"
)->fetch_assoc()["total"];

$activos = (int)$conexion->query(
    "SELECT COUNT(*) AS total FROM productos WHERE activo = 1"
)->fetch_assoc()["total"];

$inactivos = (int)$conexion->query(
    "SELECT COUNT(*) AS total FROM productos WHERE activo = 0"
)->fetch_assoc()["total"];

$stock_bajo = (int)$conexion->query(
    "SELECT COUNT(*) AS total
     FROM productos
     WHERE activo = 1 AND stock <= 5"
)->fetch_assoc()["total"];

$nombre_admin = $_SESSION["admin_nombre"] ?? "Administrador";

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Productos </title>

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

        .barra-filtros {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .barra-filtros input,
        .barra-filtros select {
            padding: 11px;
            border: 1px solid #d8e5dc;
            border-radius: 8px;
        }

        .barra-filtros input {
            flex: 1;
            min-width: 180px;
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

        .imagen-producto {
            width: 55px;
            height: 55px;
            object-fit: contain;
            border-radius: 8px;
            background: #f5f8f5;
            border: 1px solid #edf1ee;
        }

        .sin-imagen {
            width: 55px;
            height: 55px;
            border-radius: 8px;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #eaf6ef;
            color: #27865b;
            font-size: 11px;
        }

        .estado {
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
        }

        .estado-activo {
            background: #e1f5e8;
            color: #237747;
        }

        .estado-inactivo {
            background: #fde8e8;
            color: #b42318;
        }

        .stock-bajo {
            color: #b42318;
            font-weight: bold;
        }

        .stock-normal {
            color: #237747;
            font-weight: bold;
        }

        .acciones {
            display: flex;
            gap: 7px;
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

        .btn-desactivar {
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

        .campo input,
        .campo textarea {
            padding: 11px;
            border: 1px solid #d8e5dc;
            border-radius: 8px;
            width: 100%;
            box-sizing: border-box;
            font-family: inherit;
        }

        .campo textarea {
            resize: vertical;
            min-height: 90px;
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

        @media(max-width: 950px) {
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
            <a href="productos.php" class="activo">Productos</a>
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

    <!-- CONTENIDO PRINCIPAL -->

    <main class="contenido">

        <header class="topbar">

            <div>
                <strong>Gestión de productos</strong>
            </div>

            <div class="usuario">
                <div class="avatar">A</div>
                <span><?php echo limpiar($nombre_admin); ?></span>
            </div>

        </header>

        <section class="contenido-principal">

            <div class="encabezado-pagina">

                <div>
                    <h1>Productos</h1>
                    <p>Administra el catálogo y el inventario.</p>
                </div>

                <button class="btn-verde" onclick="abrirRegistro()">
                    + Registrar producto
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
                    <span>Total de productos</span>
                    <h2><?php echo $total; ?></h2>
                </div>

                <div class="estadistica">
                    <span>Productos activos</span>
                    <h2><?php echo $activos; ?></h2>
                </div>

                <div class="estadistica">
                    <span>Productos inactivos</span>
                    <h2><?php echo $inactivos; ?></h2>
                </div>

                <div class="estadistica">
                    <span>Con stock bajo (5 o menos)</span>
                    <h2><?php echo $stock_bajo; ?></h2>
                </div>

            </div>

            <!-- TABLA -->

            <div class="contenedor-tabla">

                <h3>Inventario de productos</h3>

                <form method="GET" class="barra-filtros">

                    <input
                        type="text"
                        name="buscar"
                        placeholder="Buscar por nombre o descripción..."
                        value="<?php echo limpiar($busqueda); ?>"
                    >

                    <select name="estado">
                        <option value="todos" <?php echo $filtro === "todos" ? "selected" : ""; ?>>
                            Todos los productos
                        </option>

                        <option value="activos" <?php echo $filtro === "activos" ? "selected" : ""; ?>>
                            Activos
                        </option>

                        <option value="inactivos" <?php echo $filtro === "inactivos" ? "selected" : ""; ?>>
                            Inactivos
                        </option>
                    </select>

                    <button type="submit" class="btn-verde">
                        Buscar
                    </button>

                    <a href="productos.php" class="btn-cancelar">
                        Limpiar
                    </a>

                </form>

                <table>

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Imagen</th>
                            <th>Producto</th>
                            <th>Precio</th>
                            <th>Stock</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($productos && $productos->num_rows > 0): ?>

                        <?php while ($producto = $productos->fetch_assoc()): ?>

                            <tr>

                                <td>
                                    #<?php echo (int)$producto["id_producto"]; ?>
                                </td>

                                <td>

                                    <?php if (!empty($producto["imagen"])): ?>

                                        <img
                                            src="<?php echo limpiar($producto["imagen"]); ?>"
                                            alt="Producto"
                                            class="imagen-producto"
                                            onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                                        >

                                        <div class="sin-imagen" style="display:none;">
                                            Sin imagen
                                        </div>

                                    <?php else: ?>

                                        <div class="sin-imagen">
                                            Sin imagen
                                        </div>

                                    <?php endif; ?>

                                </td>

                                <td>
                                    <strong><?php echo limpiar($producto["nombre"]); ?></strong>
                                    <br>
                                    <small>
                                        <?php
                                        echo limpiar(
                                            mb_strimwidth(
                                                $producto["descripcion"] ?? "",
                                                0,
                                                65,
                                                "..."
                                            )
                                        );
                                        ?>
                                    </small>
                                </td>

                                <td>
                                    $<?php echo number_format((float)$producto["precio"], 2); ?>
                                </td>

                                <td>
                                    <span class="<?php echo (int)$producto["stock"] <= 5 ? "stock-bajo" : "stock-normal"; ?>">
                                        <?php echo (int)$producto["stock"]; ?> unidades
                                    </span>
                                </td>

                                <td>

                                    <?php if ((int)$producto["activo"] === 1): ?>

                                        <span class="estado estado-activo">
                                            Activo
                                        </span>

                                    <?php else: ?>

                                        <span class="estado estado-inactivo">
                                            Inactivo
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
                                                    $producto,
                                                    JSON_HEX_TAG |
                                                    JSON_HEX_APOS |
                                                    JSON_HEX_QUOT |
                                                    JSON_HEX_AMP
                                                ); ?>
                                            )'
                                        >
                                            Editar
                                        </button>

                                        <form method="POST"
                                            onsubmit="return confirm('¿Deseas cambiar el estado de este producto?');">

                                            <input type="hidden" name="accion" value="estado">

                                            <input
                                                type="hidden"
                                                name="id_producto"
                                                value="<?php echo (int)$producto["id_producto"]; ?>"
                                            >

                                            <?php if ((int)$producto["activo"] === 1): ?>

                                                <input type="hidden" name="activo" value="0">

                                                <button type="submit" class="btn-accion btn-desactivar">
                                                    Desactivar
                                                </button>

                                            <?php else: ?>

                                                <input type="hidden" name="activo" value="1">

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
                            <td colspan="7" class="sin-resultados">
                                No se encontraron productos registrados.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

<!-- MODAL REGISTRAR / EDITAR -->

<div class="modal" id="modalProducto">

    <div class="modal-contenido">

        <h2 id="tituloModal">Registrar producto</h2>

        <form method="POST" id="formProducto">

            <input type="hidden" name="accion" id="accion" value="registrar">

            <input type="hidden" name="id_producto" id="id_producto">

            <div class="form-grid">

                <div class="campo completo">
                    <label>Nombre del producto *</label>
                    <input type="text" name="nombre" id="nombre" required>
                </div>

                <div class="campo completo">
                    <label>Descripción</label>
                    <textarea name="descripcion" id="descripcion"></textarea>
                </div>

                <div class="campo">
                    <label>Precio *</label>
                    <input
                        type="number"
                        name="precio"
                        id="precio"
                        min="0"
                        step="0.01"
                        required
                    >
                </div>

                <div class="campo">
                    <label>Existencias *</label>
                    <input
                        type="number"
                        name="stock"
                        id="stock"
                        min="0"
                        step="1"
                        required
                    >
                </div>

                <div class="campo completo">
                    <label>Ruta o URL de imagen</label>
                    <input
                        type="text"
                        name="imagen"
                        id="imagen"
                        placeholder="Ej. img/productos/alimento.jpg"
                    >
                    <small>
                        Puedes colocar una ruta relativa o una URL de imagen.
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
                    Guardar producto
                </button>

            </div>

        </form>

    </div>

</div>

<script>

const modal = document.getElementById("modalProducto");

function abrirRegistro() {

    document.getElementById("formProducto").reset();

    document.getElementById("tituloModal").textContent =
        "Registrar producto";

    document.getElementById("accion").value = "registrar";
    document.getElementById("id_producto").value = "";

    modal.style.display = "flex";
}

function abrirEdicion(producto) {

    document.getElementById("tituloModal").textContent =
        "Editar producto";

    document.getElementById("accion").value = "editar";

    document.getElementById("id_producto").value =
        producto.id_producto;

    document.getElementById("nombre").value =
        producto.nombre;

    document.getElementById("descripcion").value =
        producto.descripcion || "";

    document.getElementById("precio").value =
        producto.precio;

    document.getElementById("stock").value =
        producto.stock;

    document.getElementById("imagen").value =
        producto.imagen || "";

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
