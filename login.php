<?php
declare(strict_types=1);
ini_set('display_errors', '1');
error_reporting(E_ALL);

session_start();

// ––– Conexión –––
$host = 'localhost';
$db   = 'ECommerceRopa'; // ← corregido
$user = 'root';
$pass = '';

$mysqli = new mysqli($host, $user, $pass, $db);
if ($mysqli->connect_error) {
    die('Error de conexión: ' . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');

// ––– Validar request –––
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.html');
    exit;
}

// ––– Validaciones básicas –––
$email    = trim($_POST['email']    ?? '');
$password =       $_POST['password']?? '';

$errores = [];
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errores[] = 'Email no válido.';
if ($password === '')                           $errores[] = 'La contraseña es obligatoria.';

if ($errores) {
    mostrarErrores($errores);
    exit;
}

// ––– Consultar usuario –––
$stmt = $mysqli->prepare(
    'SELECT id, nombre, password FROM usuarios WHERE email = ?'
);
if (!$stmt) {
    die('Error de preparación: ' . $mysqli->error);
}

$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();

if (!$user = $result->fetch_assoc()) {
    mostrarErrores(['No existe una cuenta con ese email.']);
    exit;
}

// ––– Verificar contraseña –––
if (!password_verify($password, $user['password'])) {
    mostrarErrores(['Contraseña incorrecta.']);
    exit;
}

// ––– Login exitoso –––
session_regenerate_id(true);
$_SESSION['usuario_id']     = $user['id'];
$_SESSION['usuario_nombre'] = $user['nombre'];
$_SESSION['ultimo_mov']     = time();

// Redirige a la portada dinámica
header('Location: index.php');
exit;

// ––– Función helper –––
function mostrarErrores(array $errs): void
{
    foreach ($errs as $e) {
        echo '<p style="color:red;">' . htmlspecialchars($e) . '</p>';
    }
}
