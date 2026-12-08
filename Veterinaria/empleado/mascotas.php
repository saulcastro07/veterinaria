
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
$mascotaEditar = null;

// ======================================
// PROTEGER TEXTO HTML
// ======================================

function limpiarMascota($valor) {
    return htmlspecialchars((string)$valor, ENT_QUOTES, "UTF-8");
}

// ======================================
// REGISTRAR MASCOTA
// ======================================

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["agregar"])) {

    $id_cliente = (int)($_POST["id_cliente"] ?? 0);
    $nombre = trim($_POST["nombre"] ?? "");
    $especie = trim($_POST["especie"] ?? "");
    $raza = trim($_POST["raza"] ?? "");
    $edad = (int)($_POST["edad"] ?? 0);
    $sexo = $_POST["sexo"] ?? "";
    $peso = (float)($_POST["peso"] ?? 0);
    $observaciones = trim($_POST["observaciones"] ?? "");

    if (
        $id_cliente <= 0 ||
        $nombre === "" ||
        $especie === "" ||
        $edad < 0 ||
        !in_array($sexo, ["Macho", "Hembra"], true) ||
        $peso < 0
    ) {

        $mensaje = "Verifica los datos de la mascota.";
        $tipoMensaje = "error";

    } else {

        // Comprobar que el cliente exista
        $verificar = $conexion->prepare(
            "SELECT id_cliente FROM clientes WHERE id_cliente = ?"
        );

        $verificar->bind_param("i", $id_cliente);
        $verificar->execute();

        $clienteExiste = $verificar->get_result()->num_rows > 0;
        $verificar->close();

        if (!$clienteExiste) {

            $mensaje = "El cliente seleccionado no existe.";
            $tipoMensaje = "error";

        } else {

            $sql = "INSERT INTO mascotas
                    (id_cliente, nombre, especie, raza, edad, sexo, peso, observaciones)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $conexion->prepare($sql);

            $stmt->bind_param(
                "isssisds",
                $id_cliente,
                $nombre,
                $especie,
                $raza,
                $edad,
                $sexo,
                $peso,
                $observaciones
            );

            if ($stmt->execute()) {
                $mensaje = "Mascota registrada correctamente.";
            } else {
                $mensaje = "No fue posible registrar la mascota.";
                $tipoMensaje = "error";
            }

            $stmt->close();
        }
    }
}

// ======================================
// MODIFICAR MASCOTA
// ======================================

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["modificar"])) {

    $id = (int)($_POST["id_mascota"] ?? 0);
    $id_cliente = (int)($_POST["id_cliente"] ?? 0);
    $nombre = trim($_POST["nombre"] ?? "");
    $especie = trim($_POST["especie"] ?? "");
    $raza = trim($_POST["raza"] ?? "");
    $edad = (int)($_POST["edad"] ?? 0);
    $sexo = $_POST["sexo"] ?? "";
    $peso = (float)($_POST["peso"] ?? 0);
    $observaciones = trim($_POST["observaciones"] ?? "");

    if (
        $id <= 0 ||
        $id_cliente <= 0 ||
        $nombre === "" ||
        $especie === "" ||
        $edad < 0 ||
        !in_array($sexo, ["Macho", "Hembra"], true) ||
        $peso < 0
    ) {

        $mensaje = "Verifica los datos de la mascota.";
        $tipoMensaje = "error";

    } else {

        $sql = "UPDATE mascotas
                SET id_cliente = ?,
                    nombre = ?,
                    especie = ?,
                    raza = ?,
                    edad = ?,
                    sexo = ?,
                    peso = ?,
                    observaciones = ?
                WHERE id_mascota = ?";

        $stmt = $conexion->prepare($sql);

        $stmt->bind_param(
            "isssis dsi",
            $id_cliente,
            $nombre,
            $especie,
            $raza,
            $edad,
            $sexo,
            $peso,
            $observaciones,
            $id
        );

        if ($stmt->execute()) {
            $mensaje = "Información de la mascota actualizada.";
        } else {
            $mensaje = "No fue posible modificar la mascota.";
            $tipoMensaje = "error";
        }

        $stmt->close();
    }
}

// ======================================
// RECUPERAR MASCOTA PARA EDITAR
// ======================================

if (isset($_GET["editar"])) {

    $id = (int)$_GET["editar"];

    $stmt = $conexion->prepare(
        "SELECT * FROM mascotas WHERE id_mascota = ?"
    );

    $stmt->bind_param("i", $id);
    $stmt->execute();

    $mascotaEditar = $stmt->get_result()->fetch_assoc();

    $stmt->close();
}

// ======================================
// CONSULTAR CLIENTES
// ======================================

$clientes = $conexion->query(
    "SELECT id_cliente, nombre, apellido
     FROM clientes
     ORDER BY nombre ASC"
);

// ======================================
// CONSULTAR MASCOTAS Y PROPIETARIOS
// ======================================

$sqlMascotas = "SELECT
                    m.id_mascota,
                    m.id_cliente,
                    m.nombre,
                    m.especie,
                    m.raza,
                    m.edad,
                    m.sexo,
                    m.peso,
                    m.observaciones,
                    m.fecha_registro,
                    c.nombre AS nombre_cliente,
                    c.apellido AS apellido_cliente
                FROM mascotas m
                INNER JOIN clientes c
                    ON m.id_cliente = c.id_cliente
                ORDER BY m.fecha_registro DESC";

$mascotas = $conexion->query($sqlMascotas);

// ======================================
// CONTADORES
// ======================================

$totalMascotas = $conexion->query(
    "SELECT COUNT(*) AS total FROM mascotas"
)->fetch_assoc()["total"] ?? 0;

$totalClientes = $conexion->query(
    "SELECT COUNT(DISTINCT id_cliente) AS total FROM mascotas"
)->fetch_assoc()["total"] ?? 0;

$totalEspecies = $conexion->query(
    "SELECT COUNT(DISTINCT especie) AS total FROM mascotas"
)->fetch_assoc()["total"] ?? 0;

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Mascotas </title>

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

.resumen-mascotas {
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

/* PANELES */

.panel-mascotas {
    background: white;
    padding: 25px;
    border-radius: 13px;
    margin-bottom: 25px;
    border: 1px solid #edf2ee;
    box-shadow: 0 4px 15px rgba(0,0,0,.05);
}

.panel-mascotas h2 {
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
.campo select,
.campo textarea {
    width: 100%;
    padding: 13px;
    border: 1px solid #d5e2d9;
    border-radius: 8px;
    font-size: 14px;
    font-family: inherit;
    outline: none;
    background: white;
}

.campo input:focus,
.campo select:focus,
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

.btn-editar {
    background: #e6a23c;
    color: white;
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
    padding: 14px;
    border-bottom: 1px solid #edf1ed;
    color: #45564c;
    font-size: 13px;
    vertical-align: middle;
}

.acciones {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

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

@media(max-width: 900px) {
    .resumen-mascotas {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 800px) {
    .contenido-principal {
        padding: 18px;
    }
}

@media(max-width: 600px) {
    .formulario {
        grid-template-columns: 1fr;
    }

    .campo.completo {
        grid-column: auto;
    }

    .panel-mascotas {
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

            <a href="mascotas.php" class="activo">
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

            <h3>Registro de mascotas</h3>

            <div class="usuario">

                <div class="avatar">E</div>

                <div>
                    <strong>
                        <?= limpiarMascota($nombreEmpleado) ?>
                    </strong>

                    <small>Empleado</small>
                </div>

            </div>

        </header>

        <main class="contenido-principal">

            <!-- BIENVENIDA -->

            <section class="bienvenida">

                <h1>Gestión de mascotas</h1>

                <p>
                    Registra y consulta la información de las mascotas
                    y sus propietarios.
                </p>

            </section>

            <!-- MENSAJES -->

            <?php if ($mensaje !== ""): ?>

                <div class="mensaje <?= limpiarMascota($tipoMensaje) ?>">
                    <?= limpiarMascota($mensaje) ?>
                </div>

            <?php endif; ?>

            <!-- RESUMEN -->

            <section class="resumen-mascotas">

                <article class="resumen">
                    <span>Mascotas registradas</span>
                    <h2><?= (int)$totalMascotas ?></h2>
                </article>

                <article class="resumen">
                    <span>Propietarios registrados</span>
                    <h2><?= (int)$totalClientes ?></h2>
                </article>

                <article class="resumen">
                    <span>Especies registradas</span>
                    <h2><?= (int)$totalEspecies ?></h2>
                </article>

            </section>

            <!-- FORMULARIO -->

            <section class="panel-mascotas">

                <h2>
                    <?= $mascotaEditar ? "Modificar mascota" : "Registrar nueva mascota" ?>
                </h2>

                <p class="descripcion-panel">
                    Ingresa los datos de la mascota y selecciona a su propietario.
                </p>

                <?php if (!$clientes || $clientes->num_rows === 0): ?>

                    <div class="mensaje error">
                        No hay clientes registrados. Primero debes registrar un cliente
                        para poder asignarle una mascota.
                    </div>

                <?php else: ?>

                    <form method="POST" class="formulario">

                        <?php if ($mascotaEditar): ?>

                            <input
                                type="hidden"
                                name="id_mascota"
                                value="<?= (int)$mascotaEditar["id_mascota"] ?>"
                            >

                        <?php endif; ?>

                        <div class="campo completo">

                            <label>Propietario de la mascota</label>

                            <select name="id_cliente" required>

                                <option value="">Selecciona un cliente</option>

                                <?php
                                $clientes->data_seek(0);
                                while ($cliente = $clientes->fetch_assoc()):
                                ?>

                                    <option
                                        value="<?= (int)$cliente["id_cliente"] ?>"
                                        <?= (
                                            (int)($mascotaEditar["id_cliente"] ?? 0)
                                            === (int)$cliente["id_cliente"]
                                        ) ? "selected" : "" ?>
                                    >

                                        <?= limpiarMascota(
                                            $cliente["nombre"] . " " . $cliente["apellido"]
                                        ) ?>

                                    </option>

                                <?php endwhile; ?>

                            </select>

                        </div>

                        <div class="campo">

                            <label>Nombre de la mascota</label>

                            <input
                                type="text"
                                name="nombre"
                                required
                                value="<?= limpiarMascota($mascotaEditar["nombre"] ?? "") ?>"
                                placeholder="Ej. Max"
                            >

                        </div>

                        <div class="campo">

                            <label>Especie</label>

                            <select name="especie" required>

                                <option value="">Selecciona una especie</option>

                                <?php
                                $especies = ["Perro", "Gato", "Ave", "Conejo", "Reptil", "Otro"];
                                foreach ($especies as $especie):
                                ?>

                                    <option
                                        value="<?= limpiarMascota($especie) ?>"
                                        <?= (
                                            ($mascotaEditar["especie"] ?? "") === $especie
                                        ) ? "selected" : "" ?>
                                    >
                                        <?= limpiarMascota($especie) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="campo">

                            <label>Raza</label>

                            <input
                                type="text"
                                name="raza"
                                value="<?= limpiarMascota($mascotaEditar["raza"] ?? "") ?>"
                                placeholder="Ej. Labrador"
                            >

                        </div>

                        <div class="campo">

                            <label>Edad (años)</label>

                            <input
                                type="number"
                                name="edad"
                                min="0"
                                required
                                value="<?= limpiarMascota($mascotaEditar["edad"] ?? 0) ?>"
                            >

                        </div>

                        <div class="campo">

                            <label>Sexo</label>

                            <select name="sexo" required>

                                <option value="">Selecciona el sexo</option>

                                <option
                                    value="Macho"
                                    <?= (($mascotaEditar["sexo"] ?? "") === "Macho") ? "selected" : "" ?>
                                >
                                    Macho
                                </option>

                                <option
                                    value="Hembra"
                                    <?= (($mascotaEditar["sexo"] ?? "") === "Hembra") ? "selected" : "" ?>
                                >
                                    Hembra
                                </option>

                            </select>

                        </div>

                        <div class="campo">

                            <label>Peso (kg)</label>

                            <input
                                type="number"
                                name="peso"
                                step="0.01"
                                min="0"
                                required
                                value="<?= limpiarMascota($mascotaEditar["peso"] ?? "") ?>"
                                placeholder="Ej. 8.50"
                            >

                        </div>

                        <div class="campo completo">

                            <label>Observaciones</label>

                            <textarea
                                name="observaciones"
                                placeholder="Alergias, características o información importante..."
                            ><?= limpiarMascota($mascotaEditar["observaciones"] ?? "") ?></textarea>

                        </div>

                        <div class="campo completo">

                            <div class="botones-formulario">

                                <?php if ($mascotaEditar): ?>

                                    <button
                                        type="submit"
                                        name="modificar"
                                        class="btn btn-guardar"
                                    >
                                        Guardar cambios
                                    </button>

                                    <a
                                        href="mascotas.php"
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
                                        Registrar mascota
                                    </button>

                                <?php endif; ?>

                            </div>

                        </div>

                    </form>

                <?php endif; ?>

            </section>

            <!-- TABLA DE MASCOTAS -->

            <section class="panel-mascotas">

                <h2>Mascotas registradas</h2>

                <p class="descripcion-panel">
                    Consulta la información de las mascotas y sus propietarios.
                </p>

                <div class="tabla-contenedor">

                    <table>

                        <thead>

                            <tr>
                                <th>ID</th>
                                <th>Mascota</th>
                                <th>Especie</th>
                                <th>Raza</th>
                                <th>Edad</th>
                                <th>Sexo</th>
                                <th>Peso</th>
                                <th>Propietario</th>
                                <th>Observaciones</th>
                                <th>Acciones</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php if ($mascotas && $mascotas->num_rows > 0): ?>

                                <?php while ($mascota = $mascotas->fetch_assoc()): ?>

                                    <tr>

                                        <td>
                                            #<?= (int)$mascota["id_mascota"] ?>
                                        </td>

                                        <td>
                                            <strong>
                                                <?= limpiarMascota($mascota["nombre"]) ?>
                                            </strong>
                                        </td>

                                        <td>
                                            <?= limpiarMascota($mascota["especie"]) ?>
                                        </td>

                                        <td>
                                            <?= limpiarMascota($mascota["raza"] ?: "No especificada") ?>
                                        </td>

                                        <td>
                                            <?= (int)$mascota["edad"] ?> años
                                        </td>

                                        <td>
                                            <?= limpiarMascota($mascota["sexo"]) ?>
                                        </td>

                                        <td>
                                            <?= number_format((float)$mascota["peso"], 2) ?> kg
                                        </td>

                                        <td>
                                            <strong>
                                                <?= limpiarMascota(
                                                    $mascota["nombre_cliente"] . " " .
                                                    $mascota["apellido_cliente"]
                                                ) ?>
                                            </strong>
                                        </td>

                                        <td>
                                            <?= limpiarMascota(
                                                $mascota["observaciones"] ?: "Sin observaciones"
                                            ) ?>
                                        </td>

                                        <td>

                                            <div class="acciones">

                                                <a
                                                    href="mascotas.php?editar=<?= (int)$mascota["id_mascota"] ?>"
                                                    class="btn btn-editar"
                                                >
                                                    Modificar
                                                </a>

                                            </div>

                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="10" class="sin-registros">
                                        No hay mascotas registradas.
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
if ($mascotas instanceof mysqli_result) {
    $mascotas->free();
}

if ($clientes instanceof mysqli_result) {
    $clientes->free();
}
?>
