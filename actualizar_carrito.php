<?php
session_start();
require_once 'auth.php';

$mysqli = new mysqli('localhost', 'root', '', 'ECommerceRopa');
if ($mysqli->connect_error) die('Error: ' . $mysqli->connect_error);

$id = (int)($_POST['id_carrito'] ?? 0);
$cantidad = (int)($_POST['cantidad'] ?? 1);

if ($id > 0 && $cantidad > 0) {
    $stmt = $mysqli->prepare("UPDATE CarritoTemporal SET cantidad = ?, fecha_agregado = NOW() WHERE id = ?");
    $stmt->bind_param('ii', $cantidad, $id);
    $stmt->execute();
}

header('Location: carrito.php');
exit;
