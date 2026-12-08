
<?php

require_once __DIR__ . '/carrito_funciones.php';

if (
    empty($_SESSION['cliente_id']) ||
    ($_SESSION['rol'] ?? '') !== 'cliente'
) {
    header('Location: acceso.php');
    exit;
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    header('Location: index.php');
    exit;
}

$stmt = $conexion->prepare(
    'SELECT id_pedido, total, estado
     FROM pedidos
     WHERE id_pedido = ? AND id_cliente = ?'
);

$cliente = (int)$_SESSION['cliente_id'];

$stmt->bind_param('ii', $id, $cliente);
$stmt->execute();

$pedido = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$pedido) {
    http_response_code(404);
    exit('Pedido no encontrado.');
}

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedido recibido | PetCare</title>
    <link rel="stylesheet" href="tienda.css">
</head>

<body>

<header class="barra">
    <a class="marca" href="index.php">PetCare</a>
</header>

<main class="contenedor">

    <div class="panel" style="text-align:center">

        <h1>Tu pedido ha sido enviado correctamente</h1>

        <p>
            Pedido #<?= (int)$pedido['id_pedido'] ?>
            · Estado: <?= escapar($pedido['estado']) ?>
        </p>

        <p>
            Nos pondremos en contacto contigo para confirmar
            la entrega y el costo de envío, si corresponde.
        </p>

        <p>
            <strong>
                Total de productos:
                $<?= number_format($pedido['total'], 2) ?> MXN
            </strong>
        </p>

        <a class="boton" href="index.php">
            Volver al inicio
        </a>

    </div>

</main>

</body>
</html>
