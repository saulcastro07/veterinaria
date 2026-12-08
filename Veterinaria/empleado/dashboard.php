
<?php
session_start();
require_once "../Conexion.php";

if (
    !isset($_SESSION["empleado_id"]) ||
    ($_SESSION["rol"] ?? "") !== "empleado"
) {
    header("Location: ../acceso.php");
    exit;
}

$nombre = $_SESSION["empleado_nombre"] ?? "Empleado";

function contarEmpleado($conexion, $sql) {
    $resultado = $conexion->query($sql);
    return $resultado ? (int)$resultado->fetch_assoc()["total"] : 0;
}

$mascotas = contarEmpleado(
    $conexion,
    "SELECT COUNT(*) AS total FROM mascotas"
);

$citas = contarEmpleado(
    $conexion,
    "SELECT COUNT(*) AS total FROM citas WHERE estado='Pendiente'"
);

$productos = contarEmpleado(
    $conexion,
    "SELECT COUNT(*) AS total FROM productos WHERE activo=1"
);

$pedidos = contarEmpleado(
    $conexion,
    "SELECT COUNT(*) AS total FROM pedidos WHERE estado='Pendiente'"
);
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Panel del empleado </title>
<link rel="stylesheet" href="panel.css">
</head>

<body>

<div class="panel-layout">

    <aside class="sidebar">

        <div class="logo">
            <div class="logo-icon">P</div>
            <div>
               
                <small>Área de trabajo</small>
            </div>
        </div>

        <p class="menu-titulo">Mi espacio de trabajo</p>

        <nav class="menu">

            <a href="dashboard.php" class="activo">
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

            <a href="pedidos.php">
                <span>06</span> Pedidos
            </a>

        </nav>

        <div class="sidebar-footer">
            <a href="logout.php">Cerrar sesión</a>
        </div>

    </aside>

    <div class="contenido">

        <header class="topbar">

            <h3>Panel del empleado</h3>

            <div class="usuario">
                <div class="avatar">E</div>
                <div>
                    <strong><?php echo htmlspecialchars($nombre); ?></strong>
                    <small>Empleado</small>
                </div>
            </div>

        </header>

        <main class="contenido-principal">

            <section class="bienvenida">
                <h1>¡Hola, <?php echo htmlspecialchars($nombre); ?>!</h1>
                <p>Bienvenido al sistema de trabajo.</p>
            </section>

            <section class="tarjetas">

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
                        Por atender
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
                
                <p>Selecciona la actividad que deseas realizar.</p>
            </section>

            <section class="modulos">

                <a href="productos.php" class="modulo">
                    <div class="modulo-icono">01</div>
                    <h3>Productos e inventario</h3>
                    <p>Agregar productos, modificar precios y actualizar existencias.</p>
                </a>

                <a href="citas.php" class="modulo">
                    <div class="modulo-icono">02</div>
                    <h3>Administrar citas</h3>
                    <p>Consultar solicitudes y confirmar o cancelar citas.</p>
                </a>

                <a href="mascotas.php" class="modulo">
                    <div class="modulo-icono">03</div>
                    <h3>Mascotas</h3>
                    <p>Registrar y consultar información de las mascotas.</p>
                </a>

                <a href="pacientes.php" class="modulo">
                    <div class="modulo-icono">04</div>
                    <h3>Pacientes</h3>
                    <p>Consultar información de pacientes y propietarios.</p>
                </a>

                <a href="pedidos.php" class="modulo">
                    <div class="modulo-icono">05</div>
                    <h3>Pedidos</h3>
                    <p>Consultar y actualizar el estado de los pedidos.</p>
                </a>

            </section>

        </main>
    </div>
</div>

</body>
</html>
