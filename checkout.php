<?php
declare(strict_types=1);
session_start();
require_once 'auth.php';

// Conexión a la base de datos
$mysqli = new mysqli('localhost', 'root', '', 'ECommerceRopa');
if ($mysqli->connect_error) {
    die('Error de conexión: ' . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');

// Validar que el usuario esté autenticado
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}
$usuario_id = (int)$_SESSION['usuario_id'];

// Obtener dirección del usuario
$stmt = $mysqli->prepare("SELECT direccion FROM Usuarios WHERE id = ?");
$stmt->bind_param('i', $usuario_id);
$stmt->execute();
$result = $stmt->get_result();
$usuario = $result->fetch_assoc();
$direccion_envio = $usuario['direccion'] ?? '';

// Obtener categorías para el menú lateral
$categorias = [];
$result = $mysqli->query("SELECT id, nombre FROM Categorias");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $categorias[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmación de Pedido</title>
    <link rel="stylesheet" href="css/bulma.min.css">
    <link rel="stylesheet" href="css/material-design-iconic-font.css">
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>

<!-- Header y navegación -->
<header>
    <nav class="navbar-top">
        <ul class="navbar-top-ul">
            <?php if (!usuarioAutenticado()): ?>
                <li class="navbar-top-item"><a href="login.php" class="navbar-top-links">Registro</a></li>
                <li class="navbar-top-item"><a href="login.php" class="navbar-top-links">Iniciar sesión</a></li>
            <?php else: ?>
                <li class="navbar-top-item">
                    <span class="navbar-top-links">Hola <?= htmlspecialchars($_SESSION['usuario_nombre']) ?>!</span>
                </li>
                <li class="navbar-top-item"><a href="logout.php" class="navbar-top-links">Cerrar sesión</a></li>
            <?php endif; ?>
            <li class="navbar-top-item">
                <a href="carrito.php" class="navbar-top-links"><i class="zmdi zmdi-shopping-cart"></i> Carrito</a>
            </li>
        </ul>
    </nav>

    <nav class="navbar">
        <header class="nabvar-mobile is-size-5-mobile">
            <a class="navbar-mobile-link has-text-white" href="#" id="btn-mobile"><i class="zmdi zmdi-menu"></i></a>
            <a class="navbar-mobile-link has-text-white" href="index.php">E‑commerce de Ropa</a>
            <a class="navbar-mobile-link has-text-white" href="carrito.php"><i class="zmdi zmdi-shopping-cart"></i></a>
        </header>
        <nav class="nav-menu --nav-dark-light" id="mySidenav">
            <form class="form-group" action="#">
                <div class="form-group-container">
                    <span class="form-group-icon"><i class="zmdi zmdi-search"></i></span>
                    <input type="text" class="form-group-input" placeholder="Buscar...">
                </div>
            </form>
            <a class="is-hidden-mobile brand is-uppercase has-text-weight-bold has-text-dark" href="index.php">
                E‑commerce de Ropa Fashion
            </a>
            <ul class="nav-menu-ul">
                <?php foreach ($categorias as $categoria): ?>
                    <li class="nav-menu-item">
                        <a class="nav-menu-link link-submenu" href="#"><?= htmlspecialchars($categoria['nombre']) ?> <i class="zmdi zmdi-chevron-down"></i></a>
                        <div class="container-sub-menu">
                            <?php
                            $stmt = $mysqli->prepare("SELECT id, nombre FROM Productos WHERE categoria_id = ?");
                            $stmt->bind_param('i', $categoria['id']);
                            $stmt->execute();
                            $productos = $stmt->get_result();
                            ?>
                            <ul class="sub-menu-ul">
                                <?php while ($producto = $productos->fetch_assoc()): ?>
                                    <li class="nav-menu-item">
                                        <a class="nav-menu-link" href="producto.php?id=<?= $producto['id'] ?>">
                                            <?= htmlspecialchars($producto['nombre']) ?>
                                        </a>
                                    </li>
                                <?php endwhile; ?>
                            </ul>
                        </div>
                    </li>
                <?php endforeach; ?>
                <li class="nav-menu-item"><a href="brand.php" class="nav-menu-link">La Marca</a></li>
                <li class="nav-menu-item"><a href="lookbook.php" class="nav-menu-link">Look Book</a></li>
            </ul>
        </nav>
    </nav>
</header>

<!-- Contenido principal -->
<main class="section">
    <div class="container">
        <?php
        if (!$usuario || empty($direccion_envio)) {
            echo "<h2 class='title is-4 has-text-danger'>No hay dirección registrada</h2>";
            echo "<p>Por favor edítala en tu perfil antes de realizar un pedido.</p>";
            echo "<a href='perfil.php' class='button is-link mt-4'>Editar dirección</a>";
            exit;
        }

        // Obtener carrito
        $stmt = $mysqli->prepare("
            SELECT CT.id AS carrito_id, CT.variante_id, CT.cantidad, PV.precio
            FROM CarritoTemporal CT
            JOIN ProductoVariantes PV ON CT.variante_id = PV.id
            WHERE CT.usuario_id = ?
        ");
        $stmt->bind_param('i', $usuario_id);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $carrito = $resultado->fetch_all(MYSQLI_ASSOC);

        if (empty($carrito)) {
            echo "<h2 class='title is-4 has-text-warning'>Tu carrito está vacío</h2>";
            echo "<a href='index.php' class='button is-primary mt-4'>Volver a la tienda</a>";
            exit;
        }

        // Calcular total
        $total = 0;
        foreach ($carrito as $item) {
            $total += $item['cantidad'] * $item['precio'];
        }

        // Iniciar transacción
        $mysqli->begin_transaction();

        try {
            // Insertar pedido
            $stmt = $mysqli->prepare("INSERT INTO Pedidos (usuario_id, total, direccion_envio) VALUES (?, ?, ?)");
            $stmt->bind_param('ids', $usuario_id, $total, $direccion_envio);
            $stmt->execute();
            $pedido_id = $stmt->insert_id;

            // Insertar detalles
            $stmt_detalle = $mysqli->prepare("
                INSERT INTO DetallesPedido (pedido_id, variante_id, cantidad, precio_unitario)
                VALUES (?, ?, ?, ?)
            ");

            foreach ($carrito as $item) {
                $stmt_detalle->bind_param('iiid', $pedido_id, $item['variante_id'], $item['cantidad'], $item['precio']);
                $stmt_detalle->execute();

                // Actualizar stock
                $stmt_stock = $mysqli->prepare("UPDATE ProductoVariantes SET stock = stock - ? WHERE id = ?");
                $stmt_stock->bind_param('ii', $item['cantidad'], $item['variante_id']);
                $stmt_stock->execute();
            }

            // Vaciar carrito
            $stmt = $mysqli->prepare("DELETE FROM CarritoTemporal WHERE usuario_id = ?");
            $stmt->bind_param('i', $usuario_id);
            $stmt->execute();

            // Confirmar
            $mysqli->commit();

            // Mostrar dirección de envío en tabla
            echo "
                <div class='box mb-5'>
                    <h2 class='title is-5'>Dirección de envío</h2>
                    <table class='table is-fullwidth is-bordered is-striped'>
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>Dirección</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>" . htmlspecialchars($_SESSION['usuario_nombre']) . "</td>
                                <td>" . htmlspecialchars($direccion_envio) . "</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            ";

            // Mensaje de éxito
            echo "<div class='notification is-success is-light'>
                    <h2 class='title is-4'>¡Gracias por tu compra!</h2>
                    <p>Tu pedido <strong>#{$pedido_id}</strong> ha sido registrado correctamente.</p>
                    <a href='index.php' class='button is-primary mt-3'>Volver a la tienda</a>
                </div>";


        } catch (Exception $e) {
            $mysqli->rollback();
            echo "<div class='notification is-danger is-light'>
                    <h2 class='title is-4'>Error al procesar el pedido</h2>
                    <p>" . htmlspecialchars($e->getMessage()) . "</p>
                    <a href='carrito.php' class='button is-danger mt-3'>Volver al carrito</a>
                  </div>";
        }
        ?>
    </div>
</main>

<!-- Footer -->
<footer class="footer">
    <div class="container">
        <div class="columns is-multiline">
            <!-- Aquí puedes reutilizar el mismo footer de tu plantilla anterior -->
            <!-- ... (idéntico a tu ejemplo anterior) ... -->
            <!-- Redúcelo o pídeme que lo copie entero si quieres -->
        </div>
    </div>
    <div class="footer-bar-top">
        <div class="container">
            <a class="footer-bar-top-links" href="#">2025 E‑commerce de Ropa</a>
        </div>
    </div>
</footer>

<script src="js/main.js"></script>
</body>
</html>
