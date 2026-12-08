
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

// ======================================
// PROTEGER TEXTO HTML
// ======================================

function limpiarPaciente($valor) {
    return htmlspecialchars((string)$valor, ENT_QUOTES, "UTF-8");
}

// ======================================
// BUSCADOR
// ======================================

$busqueda = trim($_GET["buscar"] ?? "");

$sql = "SELECT
            m.id_mascota,
            m.nombre AS nombre_mascota,
            m.especie,
            m.raza,
            m.edad,
            m.sexo,
            m.peso,
            m.observaciones,
            c.id_cliente,
            c.nombre AS nombre_cliente,
            c.apellido AS apellido_cliente,
            c.correo,
            c.telefono
        FROM mascotas m
        INNER JOIN clientes c
            ON m.id_cliente = c.id_cliente";

if ($busqueda !== "") {

    $sql .= " WHERE
                m.nombre LIKE ?
                OR m.especie LIKE ?
                OR m.raza LIKE ?
                OR c.nombre LIKE ?
                OR c.apellido LIKE ?
                OR c.correo LIKE ?";

}

$sql .= " ORDER BY m.nombre ASC";

$stmt = $conexion->prepare($sql);

if ($busqueda !== "") {

    $termino = "%" . $busqueda . "%";

    $stmt->bind_param(
        "ssssss",
        $termino,
        $termino,
        $termino,
        $termino,
        $termino,
        $termino
    );

}

$stmt->execute();
$pacientes = $stmt->get_result();

// ======================================
// CONTADORES
// ======================================

$resultadoTotal = $conexion->query(
    "SELECT COUNT(*) AS total FROM mascotas"
);

$totalPacientes = (int)$resultadoTotal->fetch_assoc()["total"];

$resultadoClientes = $conexion->query(
    "SELECT COUNT(DISTINCT id_cliente) AS total FROM mascotas"
);

$totalPropietarios = (int)$resultadoClientes->fetch_assoc()["total"];

$resultadoEspecies = $conexion->query(
    "SELECT COUNT(DISTINCT especie) AS total FROM mascotas"
);

$totalEspecies = (int)$resultadoEspecies->fetch_assoc()["total"];

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Pacientes | PetCare</title>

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

.resumen-pacientes {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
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

/* PANEL */

.panel-pacientes {
    background: white;
    padding: 25px;
    border-radius: 13px;
    margin-bottom: 25px;
    border: 1px solid #edf2ee;
    box-shadow: 0 4px 15px rgba(0,0,0,.05);
}

.panel-pacientes h2 {
    color: #176344;
    margin-bottom: 8px;
}

.descripcion-panel {
    color: #68766e;
    font-size: 14px;
    margin-bottom: 22px;
}

/* BUSCADOR */

.buscador {
    display: flex;
    gap: 10px;
    margin-bottom: 22px;
}

.buscador input {
    flex: 1;
    min-width: 0;
    padding: 13px;
    border: 1px solid #d5e2d9;
    border-radius: 8px;
    outline: none;
    font-size: 14px;
}

.buscador input:focus {
    border-color: #27865b;
    box-shadow: 0 0 0 3px rgba(39,134,91,.08);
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

.btn-buscar {
    background: #27865b;
    color: white;
}

.btn-buscar:hover {
    background: #176344;
}

.btn-limpiar {
    background: #edf2ee;
    color: #45564c;
}

/* TABLA */

.tabla-contenedor {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1050px;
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
    vertical-align: middle;
}

.nombre-paciente {
    color: #176344;
    font-weight: bold;
}

.propietario {
    font-weight: bold;
    color: #263b32;
}

.propietario small {
    display: block;
    color: #68766e;
    font-weight: normal;
    margin-top: 4px;
}

.sin-registros {
    text-align: center;
    padding: 35px;
    color: #68766e;
}

.resultado-busqueda {
    color: #68766e;
    font-size: 13px;
    margin-bottom: 15px;
}

/* RESPONSIVE */

@media(max-width: 900px) {
    .resumen-pacientes {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 800px) {
    .contenido-principal {
        padding: 18px;
    }
}

@media(max-width: 550px) {
    .buscador {
        flex-direction: column;
    }

    .panel-pacientes {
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

            <a href="pacientes.php" class="activo">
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

            <h3>Expediente de pacientes</h3>

            <div class="usuario">

                <div class="avatar">E</div>

                <div>
                    <strong>
                        <?= limpiarPaciente($nombreEmpleado) ?>
                    </strong>

                    <small>Empleado</small>
                </div>

            </div>

        </header>

        <main class="contenido-principal">

            <!-- BIENVENIDA -->

            <section class="bienvenida">

                <h1>Pacientes </h1>

                <p>
                    Consulta los expedientes de las mascotas y la información
                    de sus propietarios.
                </p>

            </section>

            <!-- RESUMEN -->

            <section class="resumen-pacientes">

                <article class="resumen">

                    <span>Total de pacientes</span>

                    <h2>
                        <?= $totalPacientes ?>
                    </h2>

                </article>

                <article class="resumen">

                    <span>Propietarios registrados</span>

                    <h2>
                        <?= $totalPropietarios ?>
                    </h2>

                </article>

                <article class="resumen">

                    <span>Especies registradas</span>

                    <h2>
                        <?= $totalEspecies ?>
                    </h2>

                </article>

            </section>

            <!-- LISTADO DE PACIENTES -->

            <section class="panel-pacientes">

                <h2>Directorio de pacientes</h2>

                <p class="descripcion-panel">
                    Busca mascotas por nombre, especie, raza o propietario.
                </p>

                <!-- BUSCADOR -->

                <form method="GET" class="buscador">

                    <input
                        type="text"
                        name="buscar"
                        placeholder="Buscar mascota o propietario..."
                        value="<?= limpiarPaciente($busqueda) ?>"
                    >

                    <button type="submit" class="btn btn-buscar">
                        Buscar
                    </button>

                    <a href="pacientes.php" class="btn btn-limpiar">
                        Limpiar
                    </a>

                </form>

                <p class="resultado-busqueda">
                    <?= $pacientes->num_rows ?> paciente(s) encontrado(s).
                </p>

                <!-- TABLA -->

                <div class="tabla-contenedor">

                    <table>

                        <thead>

                            <tr>
                                <th>ID</th>
                                <th>Paciente</th>
                                <th>Especie</th>
                                <th>Raza</th>
                                <th>Edad</th>
                                <th>Sexo</th>
                                <th>Peso</th>
                                <th>Propietario</th>
                                <th>Teléfono</th>
                                <th>Observaciones</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php if ($pacientes->num_rows > 0): ?>

                                <?php while ($paciente = $pacientes->fetch_assoc()): ?>

                                    <tr>

                                        <td>
                                            #<?= (int)$paciente["id_mascota"] ?>
                                        </td>

                                        <td class="nombre-paciente">
                                            <?= limpiarPaciente($paciente["nombre_mascota"]) ?>
                                        </td>

                                        <td>
                                            <?= limpiarPaciente($paciente["especie"]) ?>
                                        </td>

                                        <td>
                                            <?= limpiarPaciente($paciente["raza"] ?: "No especificada") ?>
                                        </td>

                                        <td>
                                            <?= (int)$paciente["edad"] ?> años
                                        </td>

                                        <td>
                                            <?= limpiarPaciente($paciente["sexo"]) ?>
                                        </td>

                                        <td>
                                            <?= number_format((float)$paciente["peso"], 2) ?> kg
                                        </td>

                                        <td class="propietario">

                                            <?= limpiarPaciente(
                                                $paciente["nombre_cliente"] . " " .
                                                $paciente["apellido_cliente"]
                                            ) ?>

                                            <small>
                                                <?= limpiarPaciente($paciente["correo"]) ?>
                                            </small>

                                        </td>

                                        <td>
                                            <?= limpiarPaciente($paciente["telefono"] ?: "No registrado") ?>
                                        </td>

                                        <td>
                                            <?= limpiarPaciente(
                                                $paciente["observaciones"] ?: "Sin observaciones"
                                            ) ?>
                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <tr>

                                    <td colspan="10" class="sin-registros">

                                        No se encontraron pacientes.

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
$pacientes->free();
$stmt->close();
?>
