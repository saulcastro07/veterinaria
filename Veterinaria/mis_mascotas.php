
<?php
session_start();
require_once "Conexion.php";

// =====================================
// VALIDAR SESIÓN DEL CLIENTE
// =====================================

if (
    !isset($_SESSION["cliente_id"]) ||
    ($_SESSION["rol"] ?? "") !== "cliente"
) {
    header("Location: acceso.php");
    exit;
}

$id_cliente = (int)$_SESSION["cliente_id"];
$nombre_cliente = $_SESSION["cliente_nombre"] ?? "Cliente";

$error = "";
$exito = "";

// =====================================
// TIPOS DE ANIMALES
// =====================================

$especies = ["Perro", "Gato", "Ave", "Conejo", "Reptil", "Otro"];
$sexos = ["Macho", "Hembra"];

// =====================================
// TOKEN DE SEGURIDAD
// =====================================

if (empty($_SESSION["csrf_mascotas"])) {
    $_SESSION["csrf_mascotas"] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION["csrf_mascotas"];

// =====================================
// PROCESAR FORMULARIOS
// =====================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals($csrf, (string)($_POST["csrf"] ?? ""))) {
        $error = "La solicitud no es válida. Actualiza la página e intenta nuevamente.";
    } else {

        $accion = $_POST["accion"] ?? "";

        $nombre = trim($_POST["nombre"] ?? "");
        $especie = trim($_POST["especie"] ?? "");
        $raza = trim($_POST["raza"] ?? "");
        $edadTexto = $_POST["edad"] ?? "";
        $sexo = trim($_POST["sexo"] ?? "");
        $pesoTexto = $_POST["peso"] ?? "";
        $observaciones = trim($_POST["observaciones"] ?? "");

        $edad = filter_var($edadTexto, FILTER_VALIDATE_INT);
        $peso = filter_var($pesoTexto, FILTER_VALIDATE_FLOAT);

        if ($nombre === "" || !in_array($especie, $especies, true)) {
            $error = "Ingresa el nombre y selecciona una especie válida.";
        } elseif ($edad === false || $edad < 0) {
            $error = "Ingresa una edad válida.";
        } elseif ($peso === false || $peso < 0) {
            $error = "Ingresa un peso válido.";
        } elseif ($sexo !== "" && !in_array($sexo, $sexos, true)) {
            $error = "Selecciona un sexo válido.";
        } elseif (strlen($nombre) > 100 || strlen($raza) > 100) {
            $error = "El nombre o la raza son demasiado largos.";
        } else {

            if ($accion === "registrar") {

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
                    header("Location: mis_mascotas.php?mensaje=registrada");
                    exit;
                } else {
                    $error = "No se pudo registrar la mascota.";
                }

                $stmt->close();

            } elseif ($accion === "editar") {

                $id_mascota = (int)($_POST["id_mascota"] ?? 0);

                if ($id_mascota <= 0) {
                    $error = "La mascota seleccionada no es válida.";
                } else {

                    // La condición id_cliente impide editar mascotas ajenas.
                    $sql = "UPDATE mascotas
                            SET nombre = ?, especie = ?, raza = ?,
                                edad = ?, sexo = ?, peso = ?, observaciones = ?
                            WHERE id_mascota = ? AND id_cliente = ?";

                    $stmt = $conexion->prepare($sql);

                    $stmt->bind_param(
                        "sssisd sii",
                        $nombre,
                        $especie,
                        $raza,
                        $edad,
                        $sexo,
                        $peso,
                        $observaciones,
                        $id_mascota,
                        $id_cliente
                    );

                    if ($stmt->execute() && $stmt->affected_rows >= 0) {
                        header("Location: mis_mascotas.php?mensaje=actualizada");
                        exit;
                    } else {
                        $error = "No se pudieron actualizar los datos.";
                    }

                    $stmt->close();
                }

            } else {
                $error = "Acción no válida.";
            }
        }
    }
}

// =====================================
// MENSAJES
// =====================================

if (($_GET["mensaje"] ?? "") === "registrada") {
    $exito = "Tu mascota se registró correctamente.";
} elseif (($_GET["mensaje"] ?? "") === "actualizada") {
    $exito = "Los datos de tu mascota se actualizaron correctamente.";
}

// =====================================
// CONSULTAR SOLO MASCOTAS DEL CLIENTE
// =====================================

$stmt = $conexion->prepare(
    "SELECT id_mascota, nombre, especie, raza, edad,
            sexo, peso, observaciones
     FROM mascotas
     WHERE id_cliente = ?
     ORDER BY id_mascota DESC"
);

$stmt->bind_param("i", $id_cliente);
$stmt->execute();

$mascotas = $stmt->get_result();

$totalMascotas = $mascotas->num_rows;

$listaMascotas = [];

while ($fila = $mascotas->fetch_assoc()) {
    $listaMascotas[] = $fila;
}

$stmt->close();

function limpiar($valor) {
    return htmlspecialchars((string)$valor, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Mis mascotas | PetCare</title>

<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&display=swap" rel="stylesheet">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Nunito', sans-serif;
    background: #f2f7f3;
    color: #263b32;
}

header {
    background: white;
    padding: 18px 7%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    box-shadow: 0 2px 12px #0000000b;
}

.logo {
    color: #27865b;
    font-size: 25px;
    font-weight: 900;
    text-decoration: none;
}

.header-derecha {
    display: flex;
    align-items: center;
    gap: 18px;
}

.usuario {
    color: #68766e;
    font-size: 14px;
}

.usuario strong {
    color: #27865b;
}

.volver {
    color: #27865b;
    text-decoration: none;
    font-weight: 800;
}

.contenedor {
    width: 92%;
    max-width: 1100px;
    margin: 40px auto;
}

.encabezado {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    flex-wrap: wrap;
    margin-bottom: 25px;
}

.encabezado h1 {
    font-size: 30px;
    color: #263b32;
}

.encabezado p {
    color: #68766e;
    margin-top: 5px;
}

.btn {
    border: none;
    border-radius: 8px;
    padding: 12px 18px;
    font-family: inherit;
    font-weight: 800;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
    text-align: center;
}

.btn-verde {
    background: #27865b;
    color: white;
}

.btn-verde:hover {
    background: #176344;
}

.btn-claro {
    background: #eaf6ef;
    color: #176344;
}

.panel {
    background: white;
    padding: 25px;
    border-radius: 15px;
    box-shadow: 0 5px 20px #00000008;
    margin-bottom: 25px;
}

.resumen {
    color: #68766e;
    margin-bottom: 20px;
}

.mensaje {
    padding: 14px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-weight: 700;
}

.error {
    background: #fff0f0;
    color: #b42318;
}

.exito {
    background: #eaf6ef;
    color: #176344;
}

.grid-mascotas {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
}

.tarjeta {
    border: 1px solid #e5eee7;
    border-radius: 13px;
    padding: 22px;
    background: white;
}

.icono {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    display: flex;
    justify-content: center;
    align-items: center;
    background: #eaf6ef;
    color: #27865b;
    font-weight: 900;
    font-size: 19px;
    margin-bottom: 15px;
}

.tarjeta h3 {
    color: #176344;
    font-size: 20px;
    margin-bottom: 10px;
}

.detalle {
    color: #68766e;
    font-size: 14px;
    line-height: 1.9;
}

.tarjeta .btn {
    margin-top: 15px;
}

.vacio {
    text-align: center;
    padding: 40px 15px;
    color: #68766e;
}

.modal {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 1000;
    background: rgba(0,0,0,.5);
    justify-content: center;
    align-items: center;
    padding: 15px;
}

.modal-contenido {
    background: white;
    padding: 30px;
    width: 100%;
    max-width: 620px;
    max-height: 90vh;
    overflow-y: auto;
    border-radius: 15px;
}

.modal-contenido h2 {
    color: #176344;
    margin-bottom: 8px;
}

.modal-contenido > p {
    color: #68766e;
    margin-bottom: 20px;
}

.formulario {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}

.campo {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.campo.completo {
    grid-column: 1 / -1;
}

.campo label {
    font-size: 13px;
    font-weight: 800;
}

.campo input,
.campo select,
.campo textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #dce5de;
    border-radius: 8px;
    font-family: inherit;
    font-size: 14px;
}

.campo textarea {
    min-height: 90px;
    resize: vertical;
}

.acciones {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    margin-top: 5px;
}

@media(max-width: 600px) {
    header {
        padding: 16px 5%;
        flex-wrap: wrap;
    }

    .header-derecha {
        flex-wrap: wrap;
    }

    .contenedor {
        margin: 25px auto;
    }

    .encabezado h1 {
        font-size: 25px;
    }

    .formulario {
        grid-template-columns: 1fr;
    }

    .campo.completo {
        grid-column: auto;
    }

    .panel {
        padding: 18px;
    }
}
</style>
</head>

<body>

<header>
    <a href="index.php" class="logo">PetCare</a>

    <div class="header-derecha">
        <span class="usuario">
            Hola, <strong><?= limpiar($nombre_cliente) ?></strong>
        </span>

        <a href="index.php" class="volver">Volver al inicio</a>
    </div>
</header>

<main class="contenedor">

    <div class="encabezado">
        <div>
            <h1>Mis mascotas</h1>
            <p>Registra y administra la información de tus compañeros.</p>
        </div>

        <button class="btn btn-verde" onclick="abrirRegistro()">
            + Registrar mascota
        </button>
    </div>

    <?php if ($error !== ""): ?>
        <div class="mensaje error"><?= limpiar($error) ?></div>
    <?php endif; ?>

    <?php if ($exito !== ""): ?>
        <div class="mensaje exito"><?= limpiar($exito) ?></div>
    <?php endif; ?>

    <section class="panel">

        <p class="resumen">
            Tienes <strong><?= $totalMascotas ?></strong>
            mascota(s) registrada(s).
        </p>

        <?php if ($listaMascotas): ?>

            <div class="grid-mascotas">

                <?php foreach ($listaMascotas as $m): ?>

                    <article class="tarjeta">

                        <div class="icono">
                            <?= strtoupper(substr($m["nombre"], 0, 1)) ?>
                        </div>

                        <h3><?= limpiar($m["nombre"]) ?></h3>

                        <div class="detalle">
                            <div><strong>Especie:</strong> <?= limpiar($m["especie"]) ?></div>
                            <div><strong>Raza:</strong> <?= limpiar($m["raza"] ?: "No especificada") ?></div>
                            <div><strong>Edad:</strong> <?= (int)$m["edad"] ?> años</div>
                            <div><strong>Sexo:</strong> <?= limpiar($m["sexo"] ?: "No especificado") ?></div>
                            <div><strong>Peso:</strong> <?= limpiar($m["peso"]) ?> kg</div>
                            <div><strong>Observaciones:</strong> <?= limpiar($m["observaciones"] ?: "Sin observaciones") ?></div>
                        </div>

                        <button
                            class="btn btn-claro"
                            type="button"
                            onclick='abrirEdicion(<?= json_encode($m, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>)'
                        >
                            Editar información
                        </button>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="vacio">
                <h3>Aún no tienes mascotas registradas</h3>
                <p>Selecciona "Registrar mascota" para agregar la primera.</p>
            </div>

        <?php endif; ?>

    </section>

    <a href="cita.php" class="btn btn-verde">
        Solicitar una cita
    </a>

</main>

<!-- MODAL REGISTRAR -->

<div class="modal" id="modalRegistro">
    <div class="modal-contenido">

        <h2>Registrar mascota</h2>
        <p>Completa los datos de tu mascota.</p>

        <form method="POST" class="formulario">

            <input type="hidden" name="csrf" value="<?= limpiar($csrf) ?>">
            <input type="hidden" name="accion" value="registrar">

            <div class="campo completo">
                <label>Nombre de la mascota *</label>
                <input type="text" name="nombre" maxlength="100" required>
            </div>

            <div class="campo">
                <label>Especie *</label>
                <select name="especie" required>
                    <option value="">Selecciona</option>
                    <?php foreach ($especies as $e): ?>
                        <option value="<?= limpiar($e) ?>"><?= limpiar($e) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="campo">
                <label>Raza</label>
                <input type="text" name="raza" maxlength="100">
            </div>

            <div class="campo">
                <label>Edad (años) *</label>
                <input type="number" name="edad" min="0" max="100" value="0" required>
            </div>

            <div class="campo">
                <label>Sexo</label>
                <select name="sexo">
                    <option value="">Sin especificar</option>
                    <?php foreach ($sexos as $s): ?>
                        <option value="<?= limpiar($s) ?>"><?= limpiar($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="campo">
                <label>Peso (kg) *</label>
                <input type="number" name="peso" min="0" step="0.01" value="0" required>
            </div>

            <div class="campo completo">
                <label>Observaciones</label>
                <textarea name="observaciones"></textarea>
            </div>

            <div class="campo completo acciones">
                <button type="button" class="btn btn-claro" onclick="cerrarModales()">Cancelar</button>
                <button type="submit" class="btn btn-verde">Guardar mascota</button>
            </div>

        </form>
    </div>
</div>

<!-- MODAL EDITAR -->

<div class="modal" id="modalEdicion">
    <div class="modal-contenido">

        <h2>Editar mascota</h2>
        <p>Actualiza la información de tu mascota.</p>

        <form method="POST" class="formulario">

            <input type="hidden" name="csrf" value="<?= limpiar($csrf) ?>">
            <input type="hidden" name="accion" value="editar">
            <input type="hidden" name="id_mascota" id="edit_id">

            <div class="campo completo">
                <label>Nombre *</label>
                <input type="text" name="nombre" id="edit_nombre" maxlength="100" required>
            </div>

            <div class="campo">
                <label>Especie *</label>
                <select name="especie" id="edit_especie" required>
                    <?php foreach ($especies as $e): ?>
                        <option value="<?= limpiar($e) ?>"><?= limpiar($e) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="campo">
                <label>Raza</label>
                <input type="text" name="raza" id="edit_raza" maxlength="100">
            </div>

            <div class="campo">
                <label>Edad (años) *</label>
                <input type="number" name="edad" id="edit_edad" min="0" max="100" required>
            </div>

            <div class="campo">
                <label>Sexo</label>
                <select name="sexo" id="edit_sexo">
                    <option value="">Sin especificar</option>
                    <?php foreach ($sexos as $s): ?>
                        <option value="<?= limpiar($s) ?>"><?= limpiar($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="campo">
                <label>Peso (kg) *</label>
                <input type="number" name="peso" id="edit_peso" min="0" step="0.01" required>
            </div>

            <div class="campo completo">
                <label>Observaciones</label>
                <textarea name="observaciones" id="edit_observaciones"></textarea>
            </div>

            <div class="campo completo acciones">
                <button type="button" class="btn btn-claro" onclick="cerrarModales()">Cancelar</button>
                <button type="submit" class="btn btn-verde">Guardar cambios</button>
            </div>

        </form>
    </div>
</div>

<script>
function abrirRegistro() {
    document.getElementById("modalRegistro").style.display = "flex";
}

function abrirEdicion(m) {
    document.getElementById("edit_id").value = m.id_mascota;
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

window.addEventListener("click", function(e) {
    if (e.target.classList.contains("modal")) {
        cerrarModales();
    }
});
</script>

</body>
</html>
