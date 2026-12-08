
<?php

require_once __DIR__ . '/carrito_funciones.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}

validarToken();

$id = filter_input(INPUT_POST, 'id_producto', FILTER_VALIDATE_INT);
$accion = $_POST['accion'] ?? '';

if (
    !$id ||
    $id < 1 ||
    !in_array($accion, ['agregar', 'actualizar', 'quitar'], true)
) {
    $_SESSION['mensaje_carrito'] = [
        'tipo' => 'error',
        'texto' => 'La solicitud no es válida.'
    ];

    header('Location: carrito.php');
    exit;
}

// =====================================
// QUITAR PRODUCTO
// =====================================

if ($accion === 'quitar') {

    unset($_SESSION['carrito'][$id]);

    $_SESSION['mensaje_carrito'] = [
        'tipo' => 'exito',
        'texto' => 'Producto eliminado del carrito.'
    ];

    header('Location: carrito.php');
    exit;
}

// =====================================
// CONSULTAR EXISTENCIAS
// =====================================

$stmt = $conexion->prepare(
    'SELECT nombre, stock
     FROM productos
     WHERE id_producto = ? AND activo = 1'
);

$stmt->bind_param('i', $id);
$stmt->execute();

$producto = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$producto) {

    $_SESSION['mensaje_carrito'] = [
        'tipo' => 'error',
        'texto' => 'El producto ya no está disponible.'
    ];

    header('Location: carrito.php');
    exit;
}

$stock = (int)$producto['stock'];
$nombre = $producto['nombre'];

// =====================================
// VALIDAR CANTIDAD
// =====================================

$cantidad = filter_input(
    INPUT_POST,
    'cantidad',
    FILTER_VALIDATE_INT
);

if ($cantidad === false || $cantidad === null || $cantidad < 1) {

    $_SESSION['mensaje_carrito'] = [
        'tipo' => 'error',
        'texto' => 'La cantidad debe ser de al menos una unidad.'
    ];

    header('Location: carrito.php');
    exit;
}

// =====================================
// CALCULAR CANTIDAD FINAL
// =====================================

if ($accion === 'agregar') {

    $cantidadFinal = (int)($_SESSION['carrito'][$id] ?? 0) + $cantidad;

} else {

    $cantidadFinal = $cantidad;
}

// =====================================
// VALIDAR EXISTENCIAS
// =====================================

if ($stock <= 0) {

    $_SESSION['mensaje_carrito'] = [
        'tipo' => 'error',
        'texto' => "Lo sentimos, $nombre está agotado."
    ];

    header('Location: carrito.php');
    exit;
}

if ($cantidadFinal > $stock) {

    $_SESSION['mensaje_carrito'] = [
        'tipo' => 'error',
        'texto' => "Stock insuficiente de $nombre. Solamente hay $stock unidades disponibles. Solicitaste $cantidadFinal."
    ];

    header('Location: carrito.php');
    exit;
}

// =====================================
// GUARDAR EN EL CARRITO
// =====================================

$_SESSION['carrito'][$id] = $cantidadFinal;

$_SESSION['mensaje_carrito'] = [
    'tipo' => 'exito',
    'texto' => "Se agregó correctamente $nombre al carrito."
];

header('Location: carrito.php');
exit;

