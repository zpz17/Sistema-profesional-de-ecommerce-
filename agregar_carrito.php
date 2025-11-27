<?php
declare(strict_types=1);
session_start();

// Conexión a la base de datos
$mysqli = new mysqli('localhost', 'root', '', 'ECommerceRopa');
if ($mysqli->connect_error) {
    die('Error de conexión: ' . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');

// Validar y limpiar inputs
$variante_id = isset($_POST['variante_id']) ? (int)$_POST['variante_id'] : 0;
$cantidad = isset($_POST['cantidad']) ? (int)$_POST['cantidad'] : 1;
$producto_id = isset($_POST['producto_id']) ? (int)$_POST['producto_id'] : 0;

if ($variante_id <= 0 || $cantidad <= 0) {
    header("Location: producto.php?id=$producto_id&error=invalid_input");
    exit;
}

// Verificar si existe la variante
$stmt = $mysqli->prepare("SELECT id, stock FROM ProductoVariantes WHERE id = ?");
$stmt->bind_param("i", $variante_id);
$stmt->execute();
$res = $stmt->get_result();
$variante = $res->fetch_assoc();

if (!$variante) {
    header("Location: producto.php?id=$producto_id&error=variante_not_found");
    exit;
}

if ($cantidad > $variante['stock']) {
    header("Location: producto.php?id=$producto_id&error=stock_insuficiente");
    exit;
}

// Obtener sesión o usuario
$session_id = session_id();
$usuario_id = $_SESSION['usuario_id'] ?? null;

// Verificar si ya existe en el carrito
$stmt = $mysqli->prepare("SELECT id, cantidad FROM CarritoTemporal WHERE session_id = ? AND variante_id = ?");
$stmt->bind_param("si", $session_id, $variante_id);
$stmt->execute();
$result = $stmt->get_result();
$carrito_existente = $result->fetch_assoc();

if ($carrito_existente) {
    $nueva_cantidad = $carrito_existente['cantidad'] + $cantidad;
    if ($nueva_cantidad > $variante['stock']) {
        $nueva_cantidad = $variante['stock'];
    }

    $stmt = $mysqli->prepare("UPDATE CarritoTemporal SET cantidad = ?, fecha_agregado = NOW() WHERE id = ?");
    $stmt->bind_param("ii", $nueva_cantidad, $carrito_existente['id']);
} else {
    $stmt = $mysqli->prepare("INSERT INTO CarritoTemporal (session_id, usuario_id, variante_id, cantidad) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("siii", $session_id, $usuario_id, $variante_id, $cantidad);
}

$stmt->execute();

// Redirigir de vuelta al producto con mensaje de éxito
header("Location: producto.php?id=$producto_id&success=1");
exit;
?>
