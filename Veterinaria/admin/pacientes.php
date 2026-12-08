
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

// BÚSQUEDA Y FILTROS
$buscar = trim($_GET["buscar"] ?? "");
$especie = trim($_GET["especie"] ?? "");

$sql = "SELECT
            m.id_mascota,
            m.nombre AS mascota,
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
        INNER JOIN clientes c ON m.id_cliente = c.id_cliente
        WHERE 1=1";

$parametros = [];
$tipos = "";

if ($buscar !== "") {
    $sql .= " AND (
        m.nombre LIKE ? OR
        m.especie LIKE ? OR
        m.raza LIKE ? OR
        c.nombre LIKE ? OR
        c.apellido LIKE ? OR
        c.correo LIKE ?
    )";

    $texto = "%$buscar%";

    $parametros = [
        $texto, $texto, $texto,
        $texto, $texto, $texto
    ];

    $tipos .= "ssssss";
}

if ($especie !== "") {
    $sql .= " AND m.especie = ?";
    $parametros[] = $especie;
    $tipos .= "s";
}

$sql .= " ORDER BY m.id_mascota DESC";

$stmt = $conexion->prepare($sql);

if (!empty($parametros)) {
    $stmt->bind_param($tipos, ...$parametros);
}

$stmt->execute();
$pacientes = $stmt->get_result();

// ESTADÍSTICAS
$totalPacientes = $conexion->query(
    "SELECT COUNT(*) AS total FROM mascotas"
)->fetch_assoc()["total"] ?? 0;

$totalPerros = $conexion->query(
    "SELECT COUNT(*) AS total FROM mascotas WHERE especie = 'Perro'"
)->fetch_assoc()["total"] ?? 0;

$totalGatos = $conexion->query(
    "SELECT COUNT(*) AS total FROM mascotas WHERE especie = 'Gato'"
)->fetch_assoc()["total"] ?? 0;

$totalPropietarios = $conexion->query(
    "SELECT COUNT(DISTINCT id_cliente) AS total FROM mascotas"
)->fetch_assoc()["total"] ?? 0;

?>

<!DOCTYPE html>
<html lang="es">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Pacientes </title>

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

/* ===== TARJETAS DE ESTADÍSTICAS ===== */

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

/* ===== CONTENEDOR DEL MÓDULO ===== */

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
    transition: background 0.2s;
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
    transition: background 0.2s;
}

.btn-secundario:hover {
    background: #d8eee0;
}

/* ===== BUSCADOR Y FILTROS ===== */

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

.filtros input {
    flex: 1;
    min-width: 200px;
}

.filtros select {
    min-width: 170px;
}

/* ===== CONTADOR DE RESULTADOS ===== */

.contador {
    color: #68766e;
    font-size: 13px;
    margin-bottom: 12px;
}

/* ===== TABLA DE PACIENTES ===== */

.tabla-contenedor {
    display: block;
    width: 100%;
    max-width: 100%;
    overflow: visible;
    box-sizing: border-box;
}

.tabla-pacientes {
    width: 100% !important;
    min-width: 0 !important;
    table-layout: auto;
    border-collapse: collapse;
    border-spacing: 0;
}

/* Celdas */
.tabla-pacientes th,
.tabla-pacientes td {
    padding: 13px 9px;
    text-align: center;
    vertical-align: middle;
    border-bottom: 1px solid #edf0ed;
    font-size: 13px;
    line-height: 1.4;
    white-space: normal;
    overflow-wrap: break-word;
    word-break: normal;
}

/* Encabezados */
.tabla-pacientes th {
    background: #f5faf6;
    color: #176344;
    font-weight: 700;
}

/* Datos */
.tabla-pacientes td {
    color: #405047;
}

/* Nombre de mascota */
.nombre-mascota {
    color: #176344 !important;
    font-weight: 700;
}

/* Propietario */
.propietario {
    font-weight: 600;
}

/* Correo y teléfono */
.tabla-pacientes td:nth-child(9),
.tabla-pacientes td:nth-child(10) {
    overflow-wrap: anywhere;
}

/* Mensaje sin resultados */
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

    .tabla-pacientes th,
    .tabla-pacientes td {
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

    .filtros input {
        min-width: 100%;
    }

    .tabla-pacientes th,
    .tabla-pacientes td {
        font-size: 9px;
        padding: 7px 3px;
    }

    .encabezado-modulo {
        align-items: flex-start;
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

    <!-- MENÚ LATERAL COMPLETO -->
    <aside class="sidebar">

        <div class="logo"></div>

        <p class="menu-titulo">ADMINISTRACIÓN</p>

        <nav class="menu">

            <a href="dashboard.php">Inicio</a>
            <a href="empleados.php">Empleados</a>
            <a href="clientes.php">Clientes</a>
            <a href="mascotas.php">Mascotas</a>
            <a href="pacientes.php" class="activo">Pacientes</a>
            <a href="citas.php">Citas</a>
            <a href="productos.php">Productos</a>
            <a href="pedidos.php">Pedidos</a>
            <a href="actividad.php">Actividad</a>
            <a href="reportes.php">Reportes</a>

        </nav>

        <div class="sidebar-footer">
            <a href="logout.php">Cerrar sesión</a>
        </div>

    </aside>

    <!-- CONTENIDO -->
    <main class="contenido">

        <header class="topbar">

            <h2>Pacientes</h2>

            <div class="usuario">
                <div class="avatar">A</div>

                <span>
                    <?= limpiar($_SESSION["admin_nombre"] ?? "Administrador") ?>
                </span>
            </div>

        </header>

        <section class="contenido-principal">

            <div class="bienvenida">

                <h2>Gestión de pacientes</h2>

                <p>
                    Consulta los expedientes de las mascotas y la información
                    de sus propietarios.
                </p>

            </div>

            <!-- ESTADÍSTICAS -->
            <div class="tarjetas">

                <div class="tarjeta">
                    <h3>Total de pacientes</h3>
                    <h2><?= (int)$totalPacientes ?></h2>
                </div>

                <div class="tarjeta">
                    <h3>Perros</h3>
                    <h2><?= (int)$totalPerros ?></h2>
                </div>

                <div class="tarjeta">
                    <h3>Gatos</h3>
                    <h2><?= (int)$totalGatos ?></h2>
                </div>

                <div class="tarjeta">
                    <h3>Propietarios</h3>
                    <h2><?= (int)$totalPropietarios ?></h2>
                </div>

            </div>

            <!-- TABLA -->
            <div class="modulos">

                <div class="modulo">

                    <div class="encabezado-modulo">

                        <div>
                            <h3>Pacientes registrados</h3>
                            <p>Listado general de mascotas y propietarios.</p>
                        </div>

                        <a href="mascotas.php" class="btn-principal">
                            Registrar mascota
                        </a>

                    </div>

                    <!-- BUSCADOR -->
                    <form method="GET" class="filtros">

                        <input
                            type="text"
                            name="buscar"
                            placeholder="Buscar mascota o propietario..."
                            value="<?= limpiar($buscar) ?>"
                        >

                        <select name="especie">

                            <option value="">Todas las especies</option>

                            <option value="Perro"
                                <?= $especie === "Perro" ? "selected" : "" ?>>
                                Perro
                            </option>

                            <option value="Gato"
                                <?= $especie === "Gato" ? "selected" : "" ?>>
                                Gato
                            </option>

                            <option value="Ave"
                                <?= $especie === "Ave" ? "selected" : "" ?>>
                                Ave
                            </option>

                            <option value="Conejo"
                                <?= $especie === "Conejo" ? "selected" : "" ?>>
                                Conejo
                            </option>

                            <option value="Otro"
                                <?= $especie === "Otro" ? "selected" : "" ?>>
                                Otro
                            </option>

                        </select>

                        <button type="submit" class="btn-principal">
                            Buscar
                        </button>

                        <a href="pacientes.php" class="btn-secundario">
                            Limpiar
                        </a>

                    </form>

                    <div class="contador">
                        Resultados encontrados: <?= $pacientes->num_rows ?>
                    </div>

                    <!-- TABLA SIN DESPLAZAMIENTO -->
                    <div class="tabla-contenedor">

                        <table class="tabla-pacientes">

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
                                    <th>Correo</th>
                                    <th>Teléfono</th>
                                </tr>
                            </thead>

                            <tbody>

                            <?php if ($pacientes->num_rows > 0): ?>

                                <?php while ($p = $pacientes->fetch_assoc()): ?>

                                    <tr>

                                        <td>
                                            <?= (int)$p["id_mascota"] ?>
                                        </td>

                                        <td class="nombre-mascota">
                                            <?= limpiar($p["mascota"]) ?>
                                        </td>

                                        <td>
                                            <?= limpiar($p["especie"]) ?>
                                        </td>

                                        <td>
                                            <?= limpiar($p["raza"] ?: "No especificada") ?>
                                        </td>

                                        <td>
                                            <?= (int)$p["edad"] ?> años
                                        </td>

                                        <td>
                                            <?= limpiar($p["sexo"] ?: "-") ?>
                                        </td>

                                        <td>
                                            <?= limpiar($p["peso"]) ?> kg
                                        </td>

                                        <td class="propietario">
                                            <?= limpiar(
                                                $p["nombre_cliente"] . " " .
                                                $p["apellido_cliente"]
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= limpiar($p["correo"]) ?>
                                        </td>

                                        <td>
                                            <?= limpiar($p["telefono"] ?: "Sin teléfono") ?>
                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="10" class="sin-resultados">
                                        No se encontraron pacientes registrados.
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
