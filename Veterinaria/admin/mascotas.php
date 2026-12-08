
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

// REGISTRAR MASCOTA
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["registrar"])) {

    $id_cliente = (int)($_POST["id_cliente"] ?? 0);
    $nombre = trim($_POST["nombre"] ?? "");
    $especie = trim($_POST["especie"] ?? "");
    $raza = trim($_POST["raza"] ?? "");
    $edad = (int)($_POST["edad"] ?? 0);
    $sexo = trim($_POST["sexo"] ?? "");
    $peso = (float)($_POST["peso"] ?? 0);
    $observaciones = trim($_POST["observaciones"] ?? "");

    if ($id_cliente <= 0 || $nombre === "" || $especie === "" || $edad < 0 || $peso < 0) {
        $mensaje = "Completa correctamente los campos obligatorios.";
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
            header("Location: mascotas.php?mensaje=registrada");
            exit;
        } else {
            $mensaje = "No se pudo registrar la mascota.";
            $tipoMensaje = "error";
        }
        $stmt->close();
    }
}

// EDITAR MASCOTA
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["editar"])) {

    $id_mascota = (int)($_POST["id_mascota"] ?? 0);
    $id_cliente = (int)($_POST["id_cliente"] ?? 0);
    $nombre = trim($_POST["nombre"] ?? "");
    $especie = trim($_POST["especie"] ?? "");
    $raza = trim($_POST["raza"] ?? "");
    $edad = (int)($_POST["edad"] ?? 0);
    $sexo = trim($_POST["sexo"] ?? "");
    $peso = (float)($_POST["peso"] ?? 0);
    $observaciones = trim($_POST["observaciones"] ?? "");

    if ($id_mascota <= 0 || $id_cliente <= 0 || $nombre === "" || $especie === "" || $edad < 0 || $peso < 0) {
        $mensaje = "Verifica los datos de la mascota.";
        $tipoMensaje = "error";
    } else {
        $sql = "UPDATE mascotas
                SET id_cliente = ?, nombre = ?, especie = ?,
                    raza = ?, edad = ?, sexo = ?, peso = ?,
                    observaciones = ?
                WHERE id_mascota = ?";

        $stmt = $conexion->prepare($sql);
        $stmt->bind_param(
            "isssisdsi",
            $id_cliente,
            $nombre,
            $especie,
            $raza,
            $edad,
            $sexo,
            $peso,
            $observaciones,
            $id_mascota
        );

        if ($stmt->execute()) {
            header("Location: mascotas.php?mensaje=actualizada");
            exit;
        } else {
            $mensaje = "No se pudieron actualizar los datos.";
            $tipoMensaje = "error";
        }
        $stmt->close();
    }
}

// MENSAJES
if (isset($_GET["mensaje"])) {
    if ($_GET["mensaje"] === "registrada") {
        $mensaje = "Mascota registrada correctamente.";
        $tipoMensaje = "exito";
    } elseif ($_GET["mensaje"] === "actualizada") {
        $mensaje = "Mascota actualizada correctamente.";
        $tipoMensaje = "exito";
    }
}

// CLIENTES
$clientes = $conexion->query("
    SELECT id_cliente, nombre, apellido
    FROM clientes
    ORDER BY nombre ASC
");

// BÚSQUEDA
$buscar = trim($_GET["buscar"] ?? "");
$especieFiltro = trim($_GET["especie"] ?? "");

$sql = "SELECT
            m.*,
            c.nombre AS nombre_cliente,
            c.apellido AS apellido_cliente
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
        c.apellido LIKE ?
    )";

    $texto = "%$buscar%";
    $parametros = [$texto, $texto, $texto, $texto, $texto];
    $tipos .= "sssss";
}

if ($especieFiltro !== "") {
    $sql .= " AND m.especie = ?";
    $parametros[] = $especieFiltro;
    $tipos .= "s";
}

$sql .= " ORDER BY m.id_mascota DESC";

$stmt = $conexion->prepare($sql);

if ($parametros) {
    $stmt->bind_param($tipos, ...$parametros);
}

$stmt->execute();
$mascotas = $stmt->get_result();

// ESTADÍSTICAS
$totalMascotas = $conexion->query(
    "SELECT COUNT(*) total FROM mascotas"
)->fetch_assoc()["total"] ?? 0;

$totalPerros = $conexion->query(
    "SELECT COUNT(*) total FROM mascotas WHERE especie='Perro'"
)->fetch_assoc()["total"] ?? 0;

$totalGatos = $conexion->query(
    "SELECT COUNT(*) total FROM mascotas WHERE especie='Gato'"
)->fetch_assoc()["total"] ?? 0;

$totalPropietarios = $conexion->query(
    "SELECT COUNT(DISTINCT id_cliente) total FROM mascotas"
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

/* ===== ENCABEZADO DEL MÓDULO ===== */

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
    padding: 9px 13px;
    cursor: pointer;
    font-weight: 600;
    text-decoration: none;
    display: inline-block;
    transition: background 0.2s;
}

.btn-secundario:hover {
    background: #d8eee0;
}

.btn-cancelar {
    background: #edf0ed;
    color: #405047;
    border: none;
    border-radius: 7px;
    padding: 10px 15px;
    cursor: pointer;
    font-weight: 600;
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

/* ===== TABLA DE MASCOTAS ===== */

/* La tabla ocupa todo el ancho de la tarjeta */
.tabla-contenedor {
    display: block;
    width: 100%;
    max-width: 100%;
    overflow: visible;
    box-sizing: border-box;
}

/* Distribución automática de columnas */
.tabla-mascotas {
    width: 100% !important;
    min-width: 0 !important;
    table-layout: auto;
    border-collapse: collapse;
    border-spacing: 0;
}

/* Celdas */
.tabla-mascotas th,
.tabla-mascotas td {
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
.tabla-mascotas th {
    background: #f5faf6;
    color: #176344;
    font-weight: 700;
}

/* Datos */
.tabla-mascotas td {
    color: #405047;
}

/* Nombre de la mascota */
.nombre-mascota {
    color: #176344 !important;
    font-weight: 700;
}

/* Propietario */
.propietario {
    font-weight: 600;
}

/* Botón editar */
.tabla-mascotas .btn-secundario {
    white-space: nowrap;
    padding: 9px 12px;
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

/* ===== MODALES ===== */

.modal {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,.5);
    z-index: 1000;
    align-items: center;
    justify-content: center;
    padding: 15px;
    box-sizing: border-box;
}

.modal-contenido {
    background: white;
    width: 100%;
    max-width: 650px;
    max-height: 90vh;
    overflow-y: auto;
    padding: 25px;
    border-radius: 12px;
    box-sizing: border-box;
}

.modal-contenido h2 {
    color: #176344;
    margin-top: 0;
}

/* ===== FORMULARIOS ===== */

.formulario {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 15px;
}

.campo {
    display: flex;
    flex-direction: column;
    gap: 7px;
    min-width: 0;
}

.campo.completo {
    grid-column: 1 / -1;
}

.campo label {
    font-weight: 600;
    color: #263b32;
}

.campo input,
.campo select,
.campo textarea {
    width: 100%;
    box-sizing: border-box;
    padding: 11px;
    border: 1px solid #dce5df;
    border-radius: 7px;
    font-family: inherit;
    font-size: 14px;
}

.campo input:focus,
.campo select:focus,
.campo textarea:focus {
    outline: none;
    border-color: #27865b;
    box-shadow: 0 0 0 2px rgba(39,134,91,.12);
}

.acciones-modal {
    display: flex;
    justify-content: flex-end;
    flex-direction: row;
    gap: 10px;
    margin-top: 8px;
}

/* ===== RESPONSIVE ===== */

@media(max-width: 1100px) {

    .tarjetas {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .tabla-mascotas th,
    .tabla-mascotas td {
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

    .tabla-mascotas th,
    .tabla-mascotas td {
        font-size: 10px;
        padding: 7px 3px;
    }

    .formulario {
        grid-template-columns: 1fr;
    }

    .campo.completo {
        grid-column: auto;
    }

    .encabezado-modulo {
        align-items: flex-start;
    }

}

@media(max-width: 420px) {

    .tarjetas {
        grid-template-columns: 1fr;
    }

    .modal-contenido {
        padding: 18px;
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
            <a href="mascotas.php" class="activo">Mascotas</a>
            <a href="pacientes.php">Pacientes</a>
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

    <!-- CONTENIDO PRINCIPAL -->
    <main class="contenido">

        <header class="topbar">

            <h2>Mascotas</h2>

            <div class="usuario">
                <div class="avatar">A</div>
                <span>
                    <?= limpiar($_SESSION["admin_nombre"] ?? "Administrador") ?>
                </span>
            </div>

        </header>

        <section class="contenido-principal">

            <div class="bienvenida">
                <h2>Gestión de mascotas</h2>
                <p>
                    Administra los registros de mascotas y sus propietarios.
                </p>
            </div>

            <?php if ($mensaje !== ""): ?>
                <div class="mensaje <?= limpiar($tipoMensaje) ?>">
                    <?= limpiar($mensaje) ?>
                </div>
            <?php endif; ?>

            <!-- ESTADÍSTICAS -->
            <div class="tarjetas">

                <div class="tarjeta">
                    <h3>Total de mascotas</h3>
                    <h2><?= (int)$totalMascotas ?></h2>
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

            <!-- TABLA Y REGISTROS -->
            <div class="modulos">

                <div class="modulo">

                    <div class="encabezado-modulo">

                        <div>
                            <h3>Mascotas registradas</h3>
                            <p>Consulta, registra y actualiza mascotas.</p>
                        </div>

                        <button class="btn-principal" onclick="abrirRegistro()">
                            + Registrar mascota
                        </button>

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
                            <option value="Perro" <?= $especieFiltro === "Perro" ? "selected" : "" ?>>Perro</option>
                            <option value="Gato" <?= $especieFiltro === "Gato" ? "selected" : "" ?>>Gato</option>
                            <option value="Ave" <?= $especieFiltro === "Ave" ? "selected" : "" ?>>Ave</option>
                            <option value="Conejo" <?= $especieFiltro === "Conejo" ? "selected" : "" ?>>Conejo</option>
                            <option value="Otro" <?= $especieFiltro === "Otro" ? "selected" : "" ?>>Otro</option>
                        </select>

                        <button type="submit" class="btn-principal">
                            Buscar
                        </button>

                        <a href="mascotas.php" class="btn-secundario" style="text-decoration:none;">
                            Limpiar
                        </a>

                    </form>

                    <!-- TABLA -->
                    <div class="tabla-contenedor">

                        <table class="tabla-mascotas">

                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nombre</th>
                                    <th>Especie</th>
                                    <th>Raza</th>
                                    <th>Edad</th>
                                    <th>Sexo</th>
                                    <th>Peso</th>
                                    <th>Propietario</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>

                            <tbody>

                            <?php if ($mascotas->num_rows > 0): ?>

                                <?php while ($m = $mascotas->fetch_assoc()): ?>

                                    <tr>

                                        <td><?= (int)$m["id_mascota"] ?></td>

                                        <td class="nombre-mascota">
                                            <?= limpiar($m["nombre"]) ?>
                                        </td>

                                        <td><?= limpiar($m["especie"]) ?></td>

                                        <td><?= limpiar($m["raza"] ?: "No especificada") ?></td>

                                        <td><?= (int)$m["edad"] ?> años</td>

                                        <td><?= limpiar($m["sexo"] ?: "-") ?></td>

                                        <td><?= limpiar($m["peso"]) ?> kg</td>

                                        <td class="propietario">
                                            <?= limpiar($m["nombre_cliente"] . " " . $m["apellido_cliente"]) ?>
                                        </td>

                                        <td>
                                            <button
                                                type="button"
                                                class="btn-secundario"
                                                onclick='abrirEdicion(<?= json_encode([
                                                    "id_mascota" => $m["id_mascota"],
                                                    "id_cliente" => $m["id_cliente"],
                                                    "nombre" => $m["nombre"],
                                                    "especie" => $m["especie"],
                                                    "raza" => $m["raza"],
                                                    "edad" => $m["edad"],
                                                    "sexo" => $m["sexo"],
                                                    "peso" => $m["peso"],
                                                    "observaciones" => $m["observaciones"]
                                                ], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>)'
                                            >
                                                Editar
                                            </button>
                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="9" style="text-align:center;padding:25px;">
                                        No hay mascotas registradas.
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

<!-- MODAL REGISTRAR -->
<div class="modal" id="modalRegistro">

    <div class="modal-contenido">

        <h2>Registrar mascota</h2>
        <p>Completa la información de la nueva mascota.</p>

        <form method="POST" class="formulario">

            <div class="campo completo">
                <label>Propietario *</label>

                <select name="id_cliente" required>
                    <option value="">Selecciona un cliente</option>

                    <?php
                    $clientes->data_seek(0);
                    while ($c = $clientes->fetch_assoc()):
                    ?>
                        <option value="<?= (int)$c["id_cliente"] ?>">
                            <?= limpiar($c["nombre"] . " " . $c["apellido"]) ?>
                        </option>
                    <?php endwhile; ?>

                </select>
            </div>

            <div class="campo">
                <label>Nombre *</label>
                <input type="text" name="nombre" required>
            </div>

            <div class="campo">
                <label>Especie *</label>
                <select name="especie" required>
                    <option value="">Seleccionar</option>
                    <option value="Perro">Perro</option>
                    <option value="Gato">Gato</option>
                    <option value="Ave">Ave</option>
                    <option value="Conejo">Conejo</option>
                    <option value="Otro">Otro</option>
                </select>
            </div>

            <div class="campo">
                <label>Raza</label>
                <input type="text" name="raza">
            </div>

            <div class="campo">
                <label>Edad (años)</label>
                <input type="number" name="edad" min="0" value="0">
            </div>

            <div class="campo">
                <label>Sexo</label>
                <select name="sexo">
                    <option value="">Sin especificar</option>
                    <option value="Macho">Macho</option>
                    <option value="Hembra">Hembra</option>
                </select>
            </div>

            <div class="campo">
                <label>Peso (kg)</label>
                <input type="number" name="peso" min="0" step="0.01" value="0">
            </div>

            <div class="campo completo">
                <label>Observaciones</label>
                <textarea name="observaciones" rows="3"></textarea>
            </div>

            <div class="campo completo acciones-modal">
                <button type="button" class="btn-cancelar" onclick="cerrarModales()">
                    Cancelar
                </button>

                <button type="submit" name="registrar" class="btn-principal">
                    Guardar mascota
                </button>
            </div>

        </form>

    </div>
</div>

<!-- MODAL EDITAR -->
<div class="modal" id="modalEdicion">

    <div class="modal-contenido">

        <h2>Editar mascota</h2>
        <p>Actualiza la información del paciente.</p>

        <form method="POST" class="formulario">

            <input type="hidden" name="id_mascota" id="edit_id_mascota">

            <div class="campo completo">
                <label>Propietario *</label>

                <select name="id_cliente" id="edit_id_cliente" required>
                    <option value="">Selecciona un cliente</option>

                    <?php
                    $clientes->data_seek(0);
                    while ($c = $clientes->fetch_assoc()):
                    ?>
                        <option value="<?= (int)$c["id_cliente"] ?>">
                            <?= limpiar($c["nombre"] . " " . $c["apellido"]) ?>
                        </option>
                    <?php endwhile; ?>

                </select>
            </div>

            <div class="campo">
                <label>Nombre *</label>
                <input type="text" name="nombre" id="edit_nombre" required>
            </div>

            <div class="campo">
                <label>Especie *</label>
                <select name="especie" id="edit_especie" required>
                    <option value="Perro">Perro</option>
                    <option value="Gato">Gato</option>
                    <option value="Ave">Ave</option>
                    <option value="Conejo">Conejo</option>
                    <option value="Otro">Otro</option>
                </select>
            </div>

            <div class="campo">
                <label>Raza</label>
                <input type="text" name="raza" id="edit_raza">
            </div>

            <div class="campo">
                <label>Edad (años)</label>
                <input type="number" name="edad" id="edit_edad" min="0">
            </div>

            <div class="campo">
                <label>Sexo</label>
                <select name="sexo" id="edit_sexo">
                    <option value="">Sin especificar</option>
                    <option value="Macho">Macho</option>
                    <option value="Hembra">Hembra</option>
                </select>
            </div>

            <div class="campo">
                <label>Peso (kg)</label>
                <input type="number" name="peso" id="edit_peso" min="0" step="0.01">
            </div>

            <div class="campo completo">
                <label>Observaciones</label>
                <textarea name="observaciones" id="edit_observaciones" rows="3"></textarea>
            </div>

            <div class="campo completo acciones-modal">
                <button type="button" class="btn-cancelar" onclick="cerrarModales()">
                    Cancelar
                </button>

                <button type="submit" name="editar" class="btn-principal">
                    Guardar cambios
                </button>
            </div>

        </form>

    </div>
</div>

<script>

function abrirRegistro() {
    document.getElementById("modalRegistro").style.display = "flex";
}

function abrirEdicion(m) {

    document.getElementById("edit_id_mascota").value = m.id_mascota;
    document.getElementById("edit_id_cliente").value = m.id_cliente;
    document.getElementById("edit_nombre").value = m.nombre;
    document.getElementById("edit_especie").value = m.especie;
    document.getElementById("edit_raza").value = m.raza ?? "";
    document.getElementById("edit_edad").value = m.edad;
    document.getElementById("edit_sexo").value = m.sexo ?? "";
    document.getElementById("edit_peso").value = m.peso;
    document.getElementById("edit_observaciones").value = m.observaciones ?? "";

    document.getElementById("modalEdicion").style.display = "flex";
}

function cerrarModales() {
    document.getElementById("modalRegistro").style.display = "none";
    document.getElementById("modalEdicion").style.display = "none";
}

window.addEventListener("click", function(event) {
    if (event.target.classList.contains("modal")) {
        cerrarModales();
    }
});

</script>

</body>
</html>
