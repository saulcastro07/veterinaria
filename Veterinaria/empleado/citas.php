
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

$nombre = $_SESSION["empleado_nombre"] ?? "Empleado";
$mensaje = "";
$tipoMensaje = "";

// ======================================
// ACTUALIZAR ESTADO DE UNA CITA
// ======================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id_cita = filter_input(INPUT_POST, "id_cita", FILTER_VALIDATE_INT);
    $nuevoEstado = $_POST["estado"] ?? "";

    $estadosPermitidos = ["Confirmada", "Cancelada"];

    if (!$id_cita || !in_array($nuevoEstado, $estadosPermitidos, true)) {

        $mensaje = "Los datos de la solicitud no son válidos.";
        $tipoMensaje = "error";

    } else {

        $sql = "UPDATE citas SET estado = ? WHERE id_cita = ?";

        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("si", $nuevoEstado, $id_cita);

        if ($stmt->execute() && $stmt->affected_rows >= 0) {
            $mensaje = "La cita se actualizó correctamente.";
            $tipoMensaje = "exito";
        } else {
            $mensaje = "No fue posible actualizar la cita.";
            $tipoMensaje = "error";
        }

        $stmt->close();
    }
}

// ======================================
// FILTRAR CITAS
// ======================================

$filtro = $_GET["estado"] ?? "Todas";

$estadosFiltro = ["Todas", "Pendiente", "Confirmada", "Cancelada"];

if (!in_array($filtro, $estadosFiltro, true)) {
    $filtro = "Todas";
}

// ======================================
// CONSULTAR CITAS
// ======================================

if ($filtro === "Todas") {

    $sql = "SELECT
                c.id_cita,
                c.asunto,
                c.fecha,
                c.horario,
                c.tipo_animal,
                c.nombre_mascota,
                c.observaciones,
                c.estado,
                cl.nombre,
                cl.apellido,
                cl.correo,
                cl.telefono
            FROM citas c
            INNER JOIN clientes cl
                ON c.id_cliente = cl.id_cliente
            ORDER BY c.fecha DESC, c.horario DESC";

    $stmt = $conexion->prepare($sql);

} else {

    $sql = "SELECT
                c.id_cita,
                c.asunto,
                c.fecha,
                c.horario,
                c.tipo_animal,
                c.nombre_mascota,
                c.observaciones,
                c.estado,
                cl.nombre,
                cl.apellido,
                cl.correo,
                cl.telefono
            FROM citas c
            INNER JOIN clientes cl
                ON c.id_cliente = cl.id_cliente
            WHERE c.estado = ?
            ORDER BY c.fecha DESC, c.horario DESC";

    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("s", $filtro);
}

$stmt->execute();
$citas = $stmt->get_result();

// ======================================
// CONTADORES
// ======================================

function contarCitas($conexion, $estado) {

    $sql = "SELECT COUNT(*) AS total FROM citas WHERE estado = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("s", $estado);
    $stmt->execute();

    $resultado = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return (int)$resultado["total"];
}

$pendientes = contarCitas($conexion, "Pendiente");
$confirmadas = contarCitas($conexion, "Confirmada");
$canceladas = contarCitas($conexion, "Cancelada");

?>

<!DOCTYPE html>
<html lang="es">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Citas </title>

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

.resumen-citas {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-bottom: 30px;
}

.resumen {
    background: white;
    padding: 22px;
    border-radius: 13px;
    box-shadow: 0 4px 15px rgba(0,0,0,.05);
    border: 1px solid #edf2ee;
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

.encabezado-tabla {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.encabezado-tabla h2 {
    color: #263b32;
}

.filtros {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.filtros a {
    text-decoration: none;
    padding: 9px 15px;
    border-radius: 7px;
    background: white;
    border: 1px solid #dce8df;
    color: #176344;
    font-size: 13px;
    font-weight: bold;
}

.filtros a.activo,
.filtros a:hover {
    background: #27865b;
    color: white;
}

.tabla-contenedor {
    background: white;
    border-radius: 13px;
    overflow-x: auto;
    box-shadow: 0 4px 18px rgba(0,0,0,.05);
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1050px;
}

th {
    background: #eaf6ef;
    color: #176344;
    padding: 16px;
    text-align: left;
    font-size: 13px;
}

td {
    padding: 16px;
    border-bottom: 1px solid #edf1ed;
    font-size: 13px;
    color: #45564c;
    vertical-align: middle;
}

.estado {
    display: inline-block;
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
}

.Pendiente {
    background: #fff3d9;
    color: #a36b00;
}

.Confirmada {
    background: #e2f5e9;
    color: #21834d;
}

.Cancelada {
    background: #ffe6e6;
    color: #b42318;
}

.acciones {
    display: flex;
    gap: 7px;
    flex-wrap: wrap;
}

.acciones button {
    border: none;
    border-radius: 6px;
    padding: 8px 11px;
    font-size: 11px;
    font-weight: bold;
    cursor: pointer;
}

.btn-confirmar {
    background: #27865b;
    color: white;
}

.btn-cancelar {
    background: #ffe8e8;
    color: #b42318;
}

.mensaje {
    padding: 14px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 14px;
}

.mensaje.exito {
    background: #e2f5e9;
    color: #176344;
}

.mensaje.error {
    background: #ffe8e8;
    color: #b42318;
}

.sin-resultados {
    text-align: center;
    padding: 40px;
    color: #68766e;
}

.observaciones {
    max-width: 180px;
    white-space: normal;
}

@media(max-width: 800px) {
    .resumen-citas {
        grid-template-columns: 1fr;
    }

    .contenido-principal {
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

            <a href="citas.php" class="activo">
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

    <!-- CONTENIDO -->

    <div class="contenido">

        <header class="topbar">

            <h3>Administración de citas</h3>

            <div class="usuario">

                <div class="avatar">E</div>

                <div>
                    <strong>
                        <?= htmlspecialchars($nombre) ?>
                    </strong>

                    <small>Empleado</small>
                </div>

            </div>

        </header>

        <main class="contenido-principal">

            <section class="bienvenida">

                <h1>Gestión de citas</h1>

                <p>
                    Consulta las solicitudes de los clientes y administra
                    las citas de sus mascotas.
                </p>

            </section>

            <!-- MENSAJES -->

            <?php if ($mensaje !== ""): ?>

                <div class="mensaje <?= $tipoMensaje ?>">
                    <?= htmlspecialchars($mensaje) ?>
                </div>

            <?php endif; ?>

            <!-- RESUMEN -->

            <section class="resumen-citas">

                <article class="resumen">
                    <span>Citas pendientes</span>
                    <h2><?= $pendientes ?></h2>
                </article>

                <article class="resumen">
                    <span>Citas confirmadas</span>
                    <h2><?= $confirmadas ?></h2>
                </article>

                <article class="resumen">
                    <span>Citas canceladas</span>
                    <h2><?= $canceladas ?></h2>
                </article>

            </section>

            <!-- LISTADO DE CITAS -->

            <section>

                <div class="encabezado-tabla">

                    <h2>Solicitudes de citas</h2>

                    <div class="filtros">

                        <a href="citas.php"
                           class="<?= $filtro === 'Todas' ? 'activo' : '' ?>">
                            Todas
                        </a>

                        <a href="citas.php?estado=Pendiente"
                           class="<?= $filtro === 'Pendiente' ? 'activo' : '' ?>">
                            Pendientes
                        </a>

                        <a href="citas.php?estado=Confirmada"
                           class="<?= $filtro === 'Confirmada' ? 'activo' : '' ?>">
                            Confirmadas
                        </a>

                        <a href="citas.php?estado=Cancelada"
                           class="<?= $filtro === 'Cancelada' ? 'activo' : '' ?>">
                            Canceladas
                        </a>

                    </div>

                </div>

                <div class="tabla-contenedor">

                    <table>

                        <thead>

                            <tr>
                                <th>ID</th>
                                <th>Cliente</th>
                                <th>Mascota</th>
                                <th>Tipo de animal</th>
                                <th>Servicio</th>
                                <th>Fecha</th>
                                <th>Horario</th>
                                <th>Observaciones</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>

                        </thead>

                        <tbody>

                        <?php if ($citas->num_rows > 0): ?>

                            <?php while ($cita = $citas->fetch_assoc()): ?>

                                <tr>

                                    <td>
                                        #<?= (int)$cita["id_cita"] ?>
                                    </td>

                                    <td>
                                        <strong>
                                            <?= htmlspecialchars(
                                                $cita["nombre"] . " " . $cita["apellido"]
                                            ) ?>
                                        </strong>

                                        <br>

                                        <small>
                                            <?= htmlspecialchars($cita["correo"]) ?>
                                        </small>

                                        <br>

                                        <small>
                                            <?= htmlspecialchars($cita["telefono"] ?? "") ?>
                                        </small>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($cita["nombre_mascota"]) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($cita["tipo_animal"]) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($cita["asunto"]) ?>
                                    </td>

                                    <td>
                                        <?= date(
                                            "d/m/Y",
                                            strtotime($cita["fecha"])
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= date(
                                            "h:i A",
                                            strtotime($cita["horario"])
                                        ) ?>
                                    </td>

                                    <td class="observaciones">
                                        <?= htmlspecialchars(
                                            $cita["observaciones"] ?: "Sin observaciones"
                                        ) ?>
                                    </td>

                                    <td>

                                        <span class="estado <?= htmlspecialchars($cita["estado"]) ?>">
                                            <?= htmlspecialchars($cita["estado"]) ?>
                                        </span>

                                    </td>

                                    <td>

                                        <div class="acciones">

                                            <?php if ($cita["estado"] === "Pendiente"): ?>

                                                <form method="POST">

                                                    <input
                                                        type="hidden"
                                                        name="id_cita"
                                                        value="<?= (int)$cita["id_cita"] ?>"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="estado"
                                                        value="Confirmada"
                                                    >

                                                    <button
                                                        type="submit"
                                                        class="btn-confirmar"
                                                    >
                                                        Confirmar
                                                    </button>

                                                </form>

                                                <form method="POST"
                                                      onsubmit="return confirm('¿Deseas cancelar esta cita?');">

                                                    <input
                                                        type="hidden"
                                                        name="id_cita"
                                                        value="<?= (int)$cita["id_cita"] ?>"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="estado"
                                                        value="Cancelada"
                                                    >

                                                    <button
                                                        type="submit"
                                                        class="btn-cancelar"
                                                    >
                                                        Cancelar
                                                    </button>

                                                </form>

                                            <?php else: ?>

                                                <span>Sin acciones</span>

                                            <?php endif; ?>

                                        </div>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="10" class="sin-resultados">
                                    No hay citas registradas en esta categoría.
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
$stmt->close();
?>
