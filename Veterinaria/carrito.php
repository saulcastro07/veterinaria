
<?php

require_once __DIR__ . '/carrito_funciones.php';

// Recuperar mensajes de la sesión
$mensaje = $_SESSION['mensaje_carrito'] ?? null;
unset($_SESSION['mensaje_carrito']);

// Consultar carrito
$carrito = carritoProductos($conexion);

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carrito | PetCare</title>
    <link rel="stylesheet" href="tienda.css">

    <style>
        .mensaje-carrito {
            padding: 15px 18px;
            border-radius: 10px;
            margin-bottom: 22px;
            font-weight: 700;
            line-height: 1.5;
        }

        .mensaje-error {
            background: #fff0f0;
            color: #b42318;
            border: 1px solid #f5b8b8;
        }

        .mensaje-exito {
            background: #eaf6ef;
            color: #176344;
            border: 1px solid #b8dfc7;
        }

        .stock-disponible {
            color: #27865b;
            font-weight: 700;
        }

        .controles input[type="number"] {
            width: 75px;
            padding: 10px;
            border: 1px solid #ccd8cf;
            border-radius: 7px;
            font-size: 15px;
        }

        .controles button {
            cursor: pointer;
        }

        .linea {
            gap: 15px;
        }

        .linea > div:first-child {
            flex: 1;
        }

        .boton {
            cursor: pointer;
        }
    </style>
</head>

<body>

<header class="barra">
    <a href="index.php#articulos" class="marca">PetCare</a>
    <a href="index.php#articulos">Seguir comprando</a>
</header>

<main class="contenedor">

    <h1>Tu carrito</h1>

    <?php if ($mensaje): ?>

        <div class="mensaje-carrito <?= 
            ($mensaje['tipo'] ?? '') === 'error'
            ? 'mensaje-error'
            : 'mensaje-exito'
        ?>">
            <?= escapar($mensaje['texto'] ?? '') ?>
        </div>

    <?php endif; ?>

    <?php if (!$carrito['items']): ?>

        <div class="panel">
            <p>Tu carrito está vacío.</p>

            <a class="boton" href="index.php#articulos">
                Ver productos
            </a>
        </div>

    <?php else: ?>

        <div class="panel">

            <?php foreach ($carrito['items'] as $item): ?>

                <div class="linea">

                    <div>
                        <strong>
                            <?= escapar($item['nombre']) ?>
                        </strong>

                        <small>
                            $<?= number_format($item['precio'], 2) ?>
                            por unidad
                        </small>

                        <small class="stock-disponible">
                            Disponible:
                            <?= (int)$item['stock'] ?> unidades
                        </small>

                        <small>
                            Cantidad en carrito:
                            <?= (int)$item['cantidad'] ?>
                        </small>
                    </div>

                    <form
                        action="carrito_accion.php"
                        method="POST"
                        class="controles"
                    >

                        <input
                            type="hidden"
                            name="csrf"
                            value="<?= escapar(tokenCarrito()) ?>"
                        >

                        <input
                            type="hidden"
                            name="id_producto"
                            value="<?= (int)$item['id_producto'] ?>"
                        >

                        <input
                            type="hidden"
                            name="accion"
                            value="actualizar"
                        >

                        <input
                            type="number"
                            name="cantidad"
                            min="1"
                            max="<?= (int)$item['stock'] ?>"
                            value="<?= (int)$item['cantidad'] ?>"
                            required
                        >

                        <button type="submit">
                            Actualizar
                        </button>

                    </form>

                    <form
                        action="carrito_accion.php"
                        method="POST"
                    >

                        <input
                            type="hidden"
                            name="csrf"
                            value="<?= escapar(tokenCarrito()) ?>"
                        >

                        <input
                            type="hidden"
                            name="id_producto"
                            value="<?= (int)$item['id_producto'] ?>"
                        >

                        <input
                            type="hidden"
                            name="accion"
                            value="quitar"
                        >

                        <button type="submit" class="enlace">
                            Quitar
                        </button>

                    </form>

                    <strong>
                        $<?= number_format($item['subtotal'], 2) ?>
                    </strong>

                </div>

            <?php endforeach; ?>

            <div class="total">
                Total de productos:
                $<?= number_format($carrito['total'], 2) ?> MXN
            </div>

            <p class="nota">
                El costo de envío, si aplica, se confirmará antes del pago.
            </p>

            <a class="boton" href="checkout.php">
                Finalizar compra
            </a>

        </div>

    <?php endif; ?>

</main>

</body>
</html>
