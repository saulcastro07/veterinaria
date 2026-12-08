
<?php

require_once __DIR__ . '/carrito_funciones.php';

// Verificar que el cliente haya iniciado sesión
if (
    empty($_SESSION['cliente_id']) ||
    ($_SESSION['rol'] ?? '') !== 'cliente'
) {
    $_SESSION['volver_compra'] = 'checkout.php';
    header('Location: acceso.php?continuar=compra');
    exit;
}

$carrito = carritoProductos($conexion);

if (!$carrito['items']) {
    header('Location: carrito.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    validarToken();

    $nombre = trim($_POST['nombre'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');
    $referencias = trim($_POST['referencias'] ?? '');

    if (
        $nombre === '' ||
        $telefono === '' ||
        $direccion === '' ||
        mb_strlen($nombre) > 150 ||
        mb_strlen($telefono) > 25 ||
        mb_strlen($direccion) > 500 ||
        mb_strlen($referencias) > 500
    ) {

        $error = 'Completa los datos de entrega correctamente.';

    } else {

        try {

            $conexion->begin_transaction();

            $items = [];
            $total = 0;

            $bloqueo = $conexion->prepare(
                'SELECT nombre, precio, stock
                 FROM productos
                 WHERE id_producto = ? AND activo = 1
                 FOR UPDATE'
            );

            foreach ($_SESSION['carrito'] as $id => $cantidad) {

                $id = (int)$id;
                $cantidad = (int)$cantidad;

                if ($id < 1 || $cantidad < 1) {
                    throw new Exception('Cantidad inválida.');
                }

                $bloqueo->bind_param('i', $id);
                $bloqueo->execute();

                $p = $bloqueo->get_result()->fetch_assoc();

                if (!$p || (int)$p['stock'] < $cantidad) {
                    throw new Exception(
                        'No hay suficientes existencias. Revisa tu carrito.'
                    );
                }

                $items[] = [
                    'id' => $id,
                    'nombre' => $p['nombre'],
                    'precio' => (float)$p['precio'],
                    'cantidad' => $cantidad
                ];

                $total += (float)$p['precio'] * $cantidad;
            }

            $bloqueo->close();

            if (!$items) {
                throw new Exception('Tu carrito está vacío.');
            }

            $cliente = (int)$_SESSION['cliente_id'];

            // Guardar el pedido
            $pedido = $conexion->prepare(
                "INSERT INTO pedidos
                (id_cliente, nombre_receptor, telefono,
                 direccion, referencias, total, estado)
                VALUES (?, ?, ?, ?, ?, ?, 'Pendiente')"
            );

            $pedido->bind_param(
                'issssd',
                $cliente,
                $nombre,
                $telefono,
                $direccion,
                $referencias,
                $total
            );

            if (!$pedido->execute()) {
                throw new Exception('No se pudo guardar el pedido.');
            }

            $pedidoId = $conexion->insert_id;
            $pedido->close();

            // Guardar los detalles de los productos
            $detalle = $conexion->prepare(
                'INSERT INTO pedido_detalles
                (id_pedido, id_producto, nombre_producto,
                 precio_unitario, cantidad, subtotal)
                VALUES (?, ?, ?, ?, ?, ?)'
            );

            // Descontar existencias
            $stockStmt = $conexion->prepare(
                'UPDATE productos
                 SET stock = stock - ?
                 WHERE id_producto = ? AND stock >= ?'
            );

            foreach ($items as $item) {

                $id = $item['id'];
                $nombreP = $item['nombre'];
                $precio = $item['precio'];
                $cantidad = $item['cantidad'];

                $subtotal = round($precio * $cantidad, 2);

                $detalle->bind_param(
                    'iisdid',
                    $pedidoId,
                    $id,
                    $nombreP,
                    $precio,
                    $cantidad,
                    $subtotal
                );

                if (!$detalle->execute()) {
                    throw new Exception(
                        'Error al guardar los productos.'
                    );
                }

                $stockStmt->bind_param(
                    'iii',
                    $cantidad,
                    $id,
                    $cantidad
                );

                if (
                    !$stockStmt->execute() ||
                    $stockStmt->affected_rows !== 1
                ) {
                    throw new Exception(
                        'No hay existencias suficientes.'
                    );
                }
            }

            $detalle->close();
            $stockStmt->close();

            $conexion->commit();

            // Vaciar carrito
            $_SESSION['carrito'] = [];

            header('Location: pedido_exito.php?id=' . $pedidoId);
            exit;

        } catch (Throwable $e) {

            $conexion->rollback();

            $error = 'No se pudo registrar el pedido. Comprueba que los productos sigan disponibles e inténtalo de nuevo.';

            error_log('Error checkout: ' . $e->getMessage());
        }
    }
}

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Datos de entrega | PetCare</title>
    <link rel="stylesheet" href="tienda.css">
</head>

<body>

<header class="barra">
    <a class="marca" href="index.php">PetCare</a>
    <a href="carrito.php">Volver al carrito</a>
</header>

<main class="contenedor">

    <h1>Datos para tu pedido</h1>

    <div class="panel">

        <p>
            Hola,
            <?= escapar($_SESSION['cliente_nombre'] ?? 'cliente') ?>.
            Indica dónde deseas recibir tus productos.
        </p>

        <?php if ($error): ?>

            <p class="error">
                <?= escapar($error) ?>
            </p>

        <?php endif; ?>

        <form method="POST">

            <input
                type="hidden"
                name="csrf"
                value="<?= escapar(tokenCarrito()) ?>"
            >

            <label>
                Nombre de quien recibe

                <input
                    name="nombre"
                    maxlength="150"
                    required
                    value="<?= escapar(
                        $_POST['nombre'] ??
                        ($_SESSION['cliente_nombre'] ?? '')
                    ) ?>"
                >
            </label>

            <label>
                Teléfono

                <input
                    name="telefono"
                    type="tel"
                    maxlength="25"
                    required
                    value="<?= escapar($_POST['telefono'] ?? '') ?>"
                >
            </label>

            <label>
                Dirección completa (calle, número, colonia, municipio, estado y código postal)

                <textarea
                    name="direccion"
                    maxlength="500"
                    required
                ><?= escapar($_POST['direccion'] ?? '') ?></textarea>
            </label>

            <label>
                Referencias para encontrar el domicilio (opcional)

                <textarea
                    name="referencias"
                    maxlength="500"
                ><?= escapar($_POST['referencias'] ?? '') ?></textarea>
            </label>

            <div class="total">
                Total de productos:
                $<?= number_format($carrito['total'], 2) ?> MXN
            </div>

            <p class="nota">
                Esto envía una solicitud de pedido a la veterinaria.
                No se realizará ningún cobro en línea.
                La entrega y su costo se confirmarán posteriormente.
            </p>

            <button class="boton" type="submit">
                Enviar pedido
            </button>

        </form>

    </div>

</main>

</body>
</html>
