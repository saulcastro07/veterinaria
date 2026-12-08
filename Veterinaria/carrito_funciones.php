
<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/Conexion.php';

if (!isset($_SESSION['carrito']) || !is_array($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

function carritoProductos(mysqli $conexion): array {

    $items = [];
    $total = 0;

    $stmt = $conexion->prepare(
        'SELECT id_producto, nombre, precio, stock, imagen
         FROM productos
         WHERE id_producto = ? AND activo = 1'
    );

    foreach ($_SESSION['carrito'] as $id => $cantidad) {

        $id = (int)$id;
        $cantidad = (int)$cantidad;

        if ($id < 1 || $cantidad < 1) {
            continue;
        }

        $stmt->bind_param('i', $id);
        $stmt->execute();

        $producto = $stmt->get_result()->fetch_assoc();

        if (!$producto || (int)$producto['stock'] < 1) {
            continue;
        }

        $cantidad = min($cantidad, (int)$producto['stock']);

        $producto['cantidad'] = $cantidad;

        $producto['subtotal'] = round(
            (float)$producto['precio'] * $cantidad,
            2
        );

        $items[] = $producto;

        $total += $producto['subtotal'];
    }

    $stmt->close();

    return [
        'items' => $items,
        'total' => round($total, 2)
    ];
}

function escapar($valor): string {
    return htmlspecialchars(
        (string)$valor,
        ENT_QUOTES,
        'UTF-8'
    );
}

function tokenCarrito(): string {

    if (empty($_SESSION['csrf_carrito'])) {
        $_SESSION['csrf_carrito'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_carrito'];
}

function validarToken(): void {

    if (
        !hash_equals(
            tokenCarrito(),
            (string)($_POST['csrf'] ?? '')
        )
    ) {
        http_response_code(403);
        exit('Solicitud no válida.');
    }
}
