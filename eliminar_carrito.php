<?php
session_start();
require_once 'auth.php';

$mysqli = new mysqli('localhost', 'root', '', 'ECommerceRopa');
if ($mysqli->connect_error) die('Error: ' . $mysqli->connect_error);

$id = (int)($_POST['id_carrito'] ?? 0);  // Lo recibes por POST

if ($id > 0) {
    $stmt = $mysqli->prepare("DELETE FROM CarritoTemporal WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
}

header('Location: carrito.php');
exit;

