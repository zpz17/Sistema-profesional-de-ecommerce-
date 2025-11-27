<?php
declare(strict_types=1);
ini_set('display_errors', '1');
error_reporting(E_ALL);

// Conexión
$mysqli = new mysqli('localhost', 'root', '', 'ecommerceropa');
if ($mysqli->connect_error) {
    die('Error de conexión: ' . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');

// Verificar método
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: recuperar.html');
    exit;
}

// Capturar datos
$email            = trim($_POST['email'] ?? '');
$password_actual  = $_POST['password_actual'] ?? '';
$nueva_password   = $_POST['nueva_password'] ?? '';
$repetir_password = $_POST['repetir_password'] ?? '';

// Validaciones
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    redirigir('Error: correo inválido');
}
if ($nueva_password !== $repetir_password) {
    redirigir('Error: las contraseñas no coinciden');
}

// Buscar usuario
$stmt = $mysqli->prepare("SELECT id, password FROM usuarios WHERE email = ?");
$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user || !password_verify($password_actual, $user['password'])) {
    redirigir('Error: correo o contraseña actual incorrectos');
}

// Actualizar contraseña
$nueva_hash = password_hash($nueva_password, PASSWORD_DEFAULT);
$stmt = $mysqli->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
$stmt->bind_param('si', $nueva_hash, $user['id']);
if ($stmt->execute()) {
    redirigir('Contraseña actualizada correctamente');
} else {
    redirigir('Error al actualizar la contraseña');
}

// Redirigir con mensaje por GET
function redirigir(string $mensaje): void {
    header('Location: recuperar.html?mensaje=' . urlencode($mensaje));
    exit;
}
?>