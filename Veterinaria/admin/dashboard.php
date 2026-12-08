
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

$nombre = $_SESSION["admin_nombre"] ?? "Administrador";

function contarRegistros($conexion, $sql) {
    $resultado = $conexion->query($sql);
    return $resultado ? (int)$resultado->fetch_assoc()["total"] : 0;
}

$empleados = contarRegistros(
    $conexion,
    "SELECT COUNT(*) AS total FROM empleados WHERE estado='Activo'"
);

$clientes = contarRegistros(
    $conexion,
    "SELECT COUNT(*) AS total FROM clientes"
);

$mascotas = contarRegistros(
    $conexion,
    "SELECT COUNT(*) AS total FROM mascotas"
);

$citas = contarRegistros(
    $conexion,
    "SELECT COUNT(*) AS total FROM citas WHERE estado='Pendiente'"
);

$productos = contarRegistros(
    $conexion,
    "SELECT COUNT(*) AS total FROM productos WHERE activo=1"
);

$pedidos = contarRegistros(
    $conexion,
    "SELECT COUNT(*) AS total FROM pedidos WHERE estado='Pendiente'"
);
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Administración </title>
<link rel="stylesheet" href="panel.css">
</head>

<body>

<div class="panel-layout">

    <aside class="sidebar">

        <div class="logo">
            <div class="logo-icon"></div>
            <div>
                
                <small>Administración</small>
            </div>
        </div>

        <p class="menu-titulo">Panel principal</p>

        <nav class="menu">
            <a href="dashboard.php" class="activo"><span>01</span> Inicio</a>
            <a href="empleados.php"><span>02</span> Empleados</a>
            <a href="clientes.php"><span>03</span> Clientes</a>
            <a href="mascotas.php"><span>04</span> Mascotas</a>
            <a href="pacientes.php"><span>05</span> Pacientes</a>
            <a href="citas.php"><span>06</span> Citas</a>
            <a href="productos.php"><span>07</span> Productos</a>
            <a href="pedidos.php"><span>08</span> Pedidos</a>
            <a href="actividad.php"><span>09</span> Actividad</a>
            <a href="reportes.php"><span>10</span>Reportes</a>
        </nav>

        <div class="sidebar-footer">
            <a href="logout.php">Cerrar sesión</a>
        </div>

    </aside>

    <div class="contenido">

        <header class="topbar">
            <h3>Panel de administración</h3>

            <div class="usuario">
                <div class="avatar">A</div>
                <div>
                    <strong><?php echo htmlspecialchars($nombre); ?></strong>
                    <small>Administrador</small>
                </div>
            </div>
        </header>

        <main class="contenido-principal">

            <section class="bienvenida">
                <h1>Bienvenido, <?php echo htmlspecialchars($nombre); ?></h1>
                <p>Administra y supervisa las operaciones de PetCare.</p>
            </section>

            <section class="tarjetas">

                <article class="tarjeta">
                    <div class="tarjeta-cabecera">
                        Personal activo
                        <div class="tarjeta-icono">EM</div>
                    </div>
                    <p>Empleados</p>
                    <h2><?php echo $empleados; ?></h2>
                </article>

                <article class="tarjeta">
                    <div class="tarjeta-cabecera">
                        Usuarios registrados
                        <div class="tarjeta-icono">CL</div>
                    </div>
                    <p>Clientes</p>
                    <h2><?php echo $clientes; ?></h2>
                </article>

                <article class="tarjeta">
                    <div class="tarjeta-cabecera">
                        Pacientes registrados
                        <div class="tarjeta-icono">MA</div>
                    </div>
                    <p>Mascotas</p>
                    <h2><?php echo $mascotas; ?></h2>
                </article>

                <article class="tarjeta">
                    <div class="tarjeta-cabecera">
                        Requieren atención
                        <div class="tarjeta-icono">CI</div>
                    </div>
                    <p>Citas pendientes</p>
                    <h2><?php echo $citas; ?></h2>
                </article>

                <article class="tarjeta">
                    <div class="tarjeta-cabecera">
                        Catálogo disponible
                        <div class="tarjeta-icono">PR</div>
                    </div>
                    <p>Productos activos</p>
                    <h2><?php echo $productos; ?></h2>
                </article>

                <article class="tarjeta">
                    <div class="tarjeta-cabecera">
                        Por procesar
                        <div class="tarjeta-icono">PE</div>
                    </div>
                    <p>Pedidos pendientes</p>
                    <h2><?php echo $pedidos; ?></h2>
                </article>

            </section>

            <section class="titulo-modulos">
                <h2>Administración de PetCare</h2>
                <p>Selecciona el módulo que deseas gestionar.</p>
            </section>

            <section class="modulos">

                <a href="empleados.php" class="modulo">
                    <div class="modulo-icono">01</div>
                    <h3>Gestión de empleados</h3>
                    <p>Registrar empleados, administrar usuarios fijos y temporales, modificar datos y gestionar bajas.</p>
                </a>

                <a href="clientes.php" class="modulo">
                    <div class="modulo-icono">02</div>
                    <h3>Clientes</h3>
                    <p>Consultar propietarios y su información de contacto.</p>
                </a>

                <a href="mascotas.php" class="modulo">
                    <div class="modulo-icono">03</div>
                    <h3>Inventario de mascotas</h3>
                    <p>Consultar y administrar las mascotas registradas.</p>
                </a>

                <a href="pacientes.php" class="modulo">
                    <div class="modulo-icono">04</div>
                    <h3>Pacientes</h3>
                    <p>Consultar información de pacientes y propietarios.</p>
                </a>

                <a href="citas.php" class="modulo">
                    <div class="modulo-icono">05</div>
                    <h3>Citas veterinarias</h3>
                    <p>Supervisar solicitudes, confirmaciones y cancelaciones.</p>
                </a>

                <a href="productos.php" class="modulo">
                    <div class="modulo-icono">06</div>
                    <h3>Productos</h3>
                    <p>Administrar catálogo, precios y existencias.</p>
                </a>

                <a href="pedidos.php" class="modulo">
                    <div class="modulo-icono">07</div>
                    <h3>Pedidos</h3>
                    <p>Consultar y supervisar pedidos de clientes.</p>
                </a>

                <a href="actividad.php" class="modulo">
                    <div class="modulo-icono">08</div>
                    <h3>Actividad del personal</h3>
                    <p>Consultar las operaciones realizadas por los empleados.</p>
                </a>

            </section>

        </main>
    </div>
</div>

</body>
</html>
