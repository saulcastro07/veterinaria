
<?php
session_start();
require_once "conexion.php";

if (
    !isset($_SESSION['cliente_id']) ||
    ($_SESSION['rol'] ?? '') !== 'cliente'
) {
    header("Location: cliente_login.php");
    exit;
}

$error = "";
$exito = "";

$tipos = [
    "Perro",
    "Gato",
    "Ave",
    "Conejo",
    "Reptil",
    "Otro"
];

$horarios = [
    "09:00", "10:00", "11:00",
    "12:00", "13:00", "14:00",
    "15:00", "16:00", "17:00"
];

$hoy = date('Y-m-d');

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $asunto = trim($_POST['asunto'] ?? '');
    $fecha = $_POST['fecha'] ?? '';
    $horario = $_POST['horario'] ?? '';
    $tipo = $_POST['tipo_animal'] ?? '';
    $mascota = trim($_POST['nombre_mascota'] ?? '');
    $observaciones = trim($_POST['observaciones'] ?? '');

    if (
        $asunto === '' || $fecha === '' ||
        $horario === '' || $tipo === '' ||
        $mascota === ''
    ) {
        $error = "Completa todos los campos obligatorios.";

    } elseif (
        !DateTime::createFromFormat('Y-m-d', $fecha) ||
        $fecha < $hoy
    ) {
        $error = "Selecciona una fecha válida a partir de hoy.";

    } elseif (!in_array($horario, $horarios, true)) {
        $error = "Selecciona un horario válido.";

    } elseif (!in_array($tipo, $tipos, true)) {
        $error = "Selecciona un tipo de animal válido.";

    } else {

        $id_cliente = $_SESSION['cliente_id'];

        $stmt = $conexion->prepare(
            "INSERT INTO citas
            (id_cliente, asunto, fecha, horario,
             tipo_animal, nombre_mascota, observaciones)
            VALUES (?, ?, ?, ?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "issssss",
            $id_cliente,
            $asunto,
            $fecha,
            $horario,
            $tipo,
            $mascota,
            $observaciones
        );

        if ($stmt->execute()) {
            $exito = "Tu solicitud de cita se registró correctamente. Está pendiente de confirmación.";
        } else {
            $error = "No fue posible registrar tu cita. Intenta nuevamente.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Agendar cita | PetCare</title>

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
    min-height: 100vh;
}

/* ENCABEZADO */

header {
    background: white;
    padding: 18px 7%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 2px 12px #0000000b;
}

.logo {
    color: #27865b;
    font-size: 25px;
    font-weight: 900;
}

.usuario {
    font-size: 14px;
    color: #68766e;
}

.usuario strong {
    color: #27865b;
}

/* CONTENEDOR */

.contenedor {
    width: 92%;
    max-width: 800px;
    margin: 45px auto;
    background: white;
    padding: 40px;
    border-radius: 18px;
    box-shadow: 0 8px 30px #00000009;
}

.titulo {
    margin-bottom: 30px;
}

.titulo span {
    color: #27865b;
    font-size: 12px;
    font-weight: 900;
    letter-spacing: 2px;
}

.titulo h1 {
    font-size: 30px;
    margin: 8px 0;
}

.titulo p {
    color: #68766e;
    font-size: 14px;
    line-height: 1.6;
}

/* FORMULARIO */

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.campo {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.campo.completo {
    grid-column: 1 / -1;
}

label {
    font-size: 13px;
    font-weight: 800;
}

input, select, textarea {
    width: 100%;
    padding: 13px;
    border: 1px solid #dce5de;
    border-radius: 8px;
    font-family: inherit;
    font-size: 14px;
    outline: none;
    background: white;
    color: #263b32;
}

input:focus, select:focus, textarea:focus {
    border-color: #27865b;
    box-shadow: 0 0 0 3px #27865b15;
}

textarea {
    resize: vertical;
    min-height: 110px;
}

.ayuda {
    color: #849087;
    font-size: 11px;
}

/* MENSAJES */

.error, .exito {
    padding: 14px;
    border-radius: 8px;
    margin-bottom: 22px;
    font-size: 14px;
}

.error {
    background: #fff0f0;
    color: #b52c2c;
}

.exito {
    background: #eaf6ef;
    color: #176344;
}

/* BOTONES */

.botones {
    display: flex;
    gap: 12px;
    margin-top: 28px;
}

.btn {
    display: inline-block;
    padding: 14px 22px;
    border-radius: 8px;
    text-align: center;
    font-weight: 900;
    font-size: 14px;
    cursor: pointer;
    border: none;
    font-family: inherit;
    text-decoration: none;
}

.btn-verde {
    background: #27865b;
    color: white;
    flex: 1;
}

.btn-verde:hover {
    background: #176344;
}

.btn-volver {
    background: #edf3ee;
    color: #34483b;
}

/* PIE */

footer {
    text-align: center;
    color: #849087;
    padding: 20px;
    font-size: 12px;
}

/* RESPONSIVE */

@media(max-width:600px) {

    header {
        padding: 16px 5%;
        gap: 10px;
    }

    .usuario {
        font-size: 12px;
        text-align: right;
    }

    .contenedor {
        padding: 25px 20px;
        margin: 25px auto;
    }

    .titulo h1 {
        font-size: 25px;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .campo.completo {
        grid-column: auto;
    }

    .botones {
        flex-direction: column;
    }

}

</style>

</head>

<body>

<header>

    <div class="logo">Veterinaria</div>

    <div class="usuario">
        Bienvenido,
        <strong>
            <?= htmlspecialchars($_SESSION['cliente_nombre']) ?>
        </strong>
    </div>

</header>

<main class="contenedor">

    <div class="titulo">

        <span>SERVICIO DE ATENCIÓN VETERINARIA</span>

        <h1>Agenda tu cita</h1>

        <p>
            Completa los siguientes datos para solicitar
            una consulta para tu mascota.
        </p>

    </div>

    <?php if ($error !== ""): ?>

        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>

    <?php if ($exito !== ""): ?>

        <div class="exito">
            <?= htmlspecialchars($exito) ?>
        </div>

    <?php endif; ?>

    <form method="POST">

        <div class="form-grid">

            <div class="campo completo">

                <label for="asunto">Asunto de la cita *</label>

                <input
                    type="text"
                    id="asunto"
                    name="asunto"
                    placeholder="Ej. Consulta general, vacunación, revisión..."
                    maxlength="150"
                    required
                >

            </div>

            <div class="campo">

                <label for="fecha">Día de la cita *</label>

                <input
                    type="date"
                    id="fecha"
                    name="fecha"
                    min="<?= htmlspecialchars($hoy) ?>"
                    required
                >

            </div>

            <div class="campo">

                <label for="horario">Horario *</label>

                <select id="horario" name="horario" required>

                    <option value="">Selecciona un horario</option>

                    <?php foreach ($horarios as $hora): ?>
                        <option value="<?= $hora ?>">
                            <?= date("g:i A", strtotime($hora)) ?>
                        </option>
                    <?php endforeach; ?>

                </select>

                <small class="ayuda">
                    Horarios sujetos a confirmación.
                </small>

            </div>

            <div class="campo">

                <label for="tipo_animal">Tipo de animal *</label>

                <select id="tipo_animal" name="tipo_animal" required>

                    <option value="">Selecciona el animal</option>

                    <?php foreach ($tipos as $tipo): ?>
                        <option value="<?= htmlspecialchars($tipo) ?>">
                            <?= htmlspecialchars($tipo) ?>
                        </option>
                    <?php endforeach; ?>

                </select>

            </div>

            <div class="campo">

                <label for="nombre_mascota">Nombre de la mascota *</label>

                <input
                    type="text"
                    id="nombre_mascota"
                    name="nombre_mascota"
                    placeholder="Nombre de tu mascota"
                    maxlength="100"
                    required
                >

            </div>

            <div class="campo completo">

                <label for="observaciones">
                    Observaciones adicionales
                </label>

                <textarea
                    id="observaciones"
                    name="observaciones"
                    placeholder="Describe los síntomas o algún detalle importante de tu mascota..."
                ></textarea>

            </div>

        </div>

        <div class="botones">

            <a href="index.php" class="btn btn-volver">
                Volver al inicio
            </a>

            <button type="submit" class="btn btn-verde">
                Solicitar cita
            </button>

        </div>

    </form>

</main>

<footer>
    PetCare - Clínica Veterinaria
</footer>

</body>
</html>
