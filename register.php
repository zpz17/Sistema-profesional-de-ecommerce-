<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: register.php');
    exit;
}

// 1. Recoger y validar datos
$nombre    = trim($_POST['nombre']    ?? '');
$email     = trim($_POST['email']     ?? '');
$pass1     =       $_POST['password'] ?? '';
$pass2     =       $_POST['confirm_password'] ?? '';
$direccion = trim($_POST['direccion'] ?? '');
$rol       = trim($_POST['rol']       ?? 'cliente'); // valor por defecto: cliente

$errores = [];

if ($nombre === '')                             $errores[] = 'El nombre es obligatorio.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errores[] = 'Email no válido.';
if ($pass1 !== $pass2)                          $errores[] = 'Las contraseñas no coinciden.';
if (strlen($pass1) < 8)                         $errores[] = 'La contraseña debe tener al menos 8 caracteres.';
if (!in_array($rol, ['cliente', 'admin']))      $errores[] = 'Rol no válido.';

if ($errores) {
    foreach ($errores as $e) echo "<p style='color:red;'>$e</p>";
    exit;
}

// 2. Conectar a la base de datos
$dsn  = 'mysql:host=localhost;dbname=ECommerceRopa;charset=utf8mb4';
$user = 'root';
$pw   = '';

try {
    $pdo = new PDO($dsn, $user, $pw, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
} catch (PDOException $e) {
    die('Error de conexión: ' . $e->getMessage());
}

// 3. Verificar que el correo no esté duplicado
$stmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = ?');
$stmt->execute([$email]);

if ($stmt->fetch()) {
    die('<p style="color:red;">Ese correo ya está registrado.</p>');
}

// 4. Hashear la contraseña e insertar el usuario
$hash = password_hash($pass1, PASSWORD_BCRYPT);

$stmt = $pdo->prepare(
    'INSERT INTO usuarios (nombre, email, password, direccion, rol) VALUES (?, ?, ?, ?, ?)'
);
$stmt->execute([$nombre, $email, $hash, $direccion, $rol]);

// 5. Redirigir tras éxito
header('Location: login.html?ok=1');
exit;
?>
