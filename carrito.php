<?php
declare(strict_types=1);
session_start();
require_once 'auth.php';

// ────────────────────────────────────────────────────────────────────────────────
// Conexión a la base de datos
// ────────────────────────────────────────────────────────────────────────────────
$mysqli = new mysqli('localhost', 'root', '', 'ECommerceRopa');
if ($mysqli->connect_error) {
    die('Error de conexión: ' . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');

// ────────────────────────────────────────────────────────────────────────────────
// Cargar categorías (para el menú principal)
// ────────────────────────────────────────────────────────────────────────────────
$categorias = [];
$catResult = $mysqli->query("SELECT id, nombre FROM Categorias");
if ($catResult) {
    while ($row = $catResult->fetch_assoc()) {
        $categorias[] = $row;
    }
}

// ────────────────────────────────────────────────────────────────────────────────
// Identificar carrito según usuario autenticado o sesión anónima
// ────────────────────────────────────────────────────────────────────────────────
$session_id = session_id();
$usuario_id = $_SESSION['usuario_id'] ?? null;

if ($usuario_id) {
    $stmt = $mysqli->prepare("SELECT CT.id, CT.cantidad, PV.precio, PV.color, PV.talla, PV.imagen, P.nombre AS nombre_producto
                               FROM CarritoTemporal CT
                               JOIN ProductoVariantes PV ON CT.variante_id = PV.id
                               JOIN Productos P          ON PV.producto_id = P.id
                               WHERE CT.usuario_id = ?");
    $stmt->bind_param('i', $usuario_id);
} else {
    $stmt = $mysqli->prepare("SELECT CT.id, CT.cantidad, PV.precio, PV.color, PV.talla, PV.imagen, P.nombre AS nombre_producto
                               FROM CarritoTemporal CT
                               JOIN ProductoVariantes PV ON CT.variante_id = PV.id
                               JOIN Productos P          ON PV.producto_id = P.id
                               WHERE CT.session_id = ?");
    $stmt->bind_param('s', $session_id);
}

$stmt->execute();
$carrito = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Calcular total
$total = array_reduce($carrito, fn($acc, $item) => $acc + ($item['cantidad'] * $item['precio']), 0.0);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Carrito de Compras | Avenue Fashion</title>

    <!-- Estilos -->
    <link rel="stylesheet" href="css/bulma.min.css">
    <link rel="stylesheet" href="css/material-design-iconic-font.css">
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <!-- ────────────────────────── HEADER / NAVBAR ─────────────────────────── -->
    <header>
        <!-- Barra superior -->
        <nav class="navbar-top">
            <ul class="navbar-top-ul">
                <?php if (!usuarioAutenticado()): ?>
                    <li class="navbar-top-item"><a href="login.php"  class="navbar-top-links">Registro</a></li>
                    <li class="navbar-top-item"><a href="login.html" class="navbar-top-links">Iniciar sesión</a></li>
                <?php else: ?>
                    <li class="navbar-top-item"><span class="navbar-top-links">Hola <?= htmlspecialchars($_SESSION['usuario_nombre']) ?>!</span></li>
                    <li class="navbar-top-item"><a href="logout.php" class="navbar-top-links">Cerrar sesión</a></li>
                <?php endif; ?>
                <li class="navbar-top-item">
                    <a href="carrito.php" class="navbar-top-links"><i class="zmdi zmdi-shopping-cart"></i> Carrito</a>
                </li>
            </ul>
        </nav>

        <!-- Menú principal -->
        <nav class="navbar">
            <header class="nabvar-mobile is-size-5-mobile">
                <a class="navbar-mobile-link has-text-white" href="#" id="btn-mobile"><i class="zmdi zmdi-menu"></i></a>
                <a class="navbar-mobile-link has-text-white" href="index.php">Avenue Fashion</a>
                <a class="navbar-mobile-link has-text-white" href="carrito.php"><i class="zmdi zmdi-shopping-cart"></i></a>
            </header>

            <nav class="nav-menu --nav-dark-light" id="mySidenav">
                <!-- Buscador -->
                <form class="form-group" action="buscar.php" method="get">
                    <div class="form-group-container">
                        <span class="form-group-icon"><i class="zmdi zmdi-search"></i></span>
                        <input type="text" name="q" class="form-group-input" placeholder="Buscar...">
                    </div>
                </form>

                <a class="is-hidden-mobile brand is-uppercase has-text-weight-bold has-text-dark" href="index.php">Avenue Fashion</a>

                <!-- Links de categorías -->
                <ul class="nav-menu-ul">
                    <?php foreach ($categorias as $categoria): ?>
                        <li class="nav-menu-item">
                            <a class="nav-menu-link link-submenu" href="#">
                                <?= htmlspecialchars($categoria['nombre']) ?> <i class="zmdi zmdi-chevron-down"></i>
                            </a>
                            <!-- Submenú de productos -->
                            <?php
                                $stmtProd = $mysqli->prepare("SELECT id, nombre FROM Productos WHERE categoria_id = ?");
                                $stmtProd->bind_param('i', $categoria['id']);
                                $stmtProd->execute();
                                $productos = $stmtProd->get_result();
                            ?>
                            <div class="container-sub-menu">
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

                    <!-- Enlaces estáticos -->
                    <li class="nav-menu-item"><a href="brand.php"    class="nav-menu-link">La Marca</a></li>
                    <li class="nav-menu-item"><a href="lookbook.php" class="nav-menu-link">Look Book</a></li>
                                        <?php if (!usuarioAutenticado()): ?>
                        <!-- Visitante (no hay sesión) -->
                        <li class="nav-menu-item">
                            <a href="login.php" class="nav-menu-link">Registro</a>
                        </li>
                        <li class="nav-menu-item">
                            <a href="login.php" class="nav-menu-link">Iniciar sesión</a>
                        </li>
                    <?php else: ?>
                        <!-- Usuario autenticado -->
                        <li class="nav-menu-item">
                            <span class="nav-menu-link">
                                Hola <?= htmlspecialchars($_SESSION['usuario_nombre']) ?>!
                            </span>
                        </li>
                        <li class="nav-menu-item">
                            <a href="logout.php" class="nav-menu-link">Cerrar sesión</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </nav>
    </header>

    <!-- ────────────────────────────── BANNER ─────────────────────────────── -->
    <div class="banner banner-second">
        <div class="banner-container">
            <h1>Tu Carrito</h1>
            <h2>Revisa tus productos antes de pagar</h2>
        </div>
    </div>

    <!-- ─────────────────────────── CONTENIDO ─────────────────────────────── -->
    <div class="container section">
        <?php if (empty($carrito)): ?>
            <div class="notification is-warning has-text-centered">
                <p>No tienes productos en tu carrito.</p>
                <a href="index.php" class="button is-primary mt-3">Volver a la tienda</a>
            </div>
        <?php else: ?>
            <div class="table-container">
                <table class="table is-fullwidth is-striped is-hoverable">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Variante</th>
                            <th class="has-text-centered">Precio</th>
                            <th class="has-text-centered">Cantidad</th>
                            <th class="has-text-centered">Subtotal</th>
                            <th class="has-text-centered">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($carrito as $item): ?>
                            <tr>
                                <td><?= htmlspecialchars($item['nombre_producto']) ?></td>
                                <td><?= htmlspecialchars($item['color']) ?> - <?= htmlspecialchars($item['talla']) ?></td>
                                <td class="has-text-centered">S/ <?= number_format((float)$item['precio'], 2) ?></td>
                                <td class="has-text-centered">
                                    <form action="actualizar_carrito.php" method="post" class="is-inline-flex">
                                        <input type="hidden" name="id_carrito" value="<?= $item['id'] ?>">
                                        <input type="number" name="cantidad" value="<?= $item['cantidad'] ?>" min="1" class="input is-small mr-2" style="width:70px;">
                                        <button type="submit" class="button is-small is-info">Actualizar</button>
                                    </form>
                                </td>
                                <td class="has-text-centered">S/ <?= number_format((float)($item['precio'] * $item['cantidad']), 2) ?></td>
                                <td class="has-text-centered">
                                    <form action="eliminar_carrito.php" method="post">
                                        <input type="hidden" name="id_carrito" value="<?= $item['id'] ?>">
                                        <button type="submit" class="button is-small is-danger">Eliminar</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="4" class="has-text-right">Total</th>
                            <th colspan="2" class="has-text-centered">S/ <?= number_format($total, 2) ?></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div class="has-text-right mt-4">
                <a href="checkout.php" class="button is-success is-medium">Finalizar compra</a>
            </div>
        <?php endif; ?>
    </div>

    <!-- ───────────────────────────── FOOTER ──────────────────────────────── -->
    <footer class="footer">
        <div class="container">
            <div class="columns is-multiline">
                <!-- Información -->
                <div class="column">
                    <ul class="footer-ul">
                        <li class="footer-item"><h3 class="has-text-weight-bold">Información</h3></li>
                        <li class="footer-item"><a class="footer-link" href="#">La marca</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Local stores</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Servicios</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Privacidad y cookies</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Mapa del sitio</a></li>
                    </ul>
                </div>
                <!-- Porqué comprar -->
                <div class="column">
                    <ul class="footer-ul">
                        <li class="footer-item"><h3 class="has-text-weight-bold">Porqué comprar</h3></li>
                        <li class="footer-item"><a class="footer-link" href="#">Envios y retornos</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Envios seguros</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Testimonios</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Award waining</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Etival trading</a></li>
                    </ul>
                </div>
                <!-- Tu cuenta -->
                <div class="column">
                    <ul class="footer-ul">
                        <li class="footer-item"><h3 class="has-text-weight-bold">Tu cuenta</h3></li>
                        <li class="footer-item"><a class="footer-link" href="#">Iniciar sesión</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Registro</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Ver carrito</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Ver catálogo</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Track an order</a></li>
                    </ul>
                </div>
                <!-- Catálogo -->
                <div class="column">
                    <ul class="footer-ul">
                        <li class="footer-item"><h3 class="has-text-weight-bold">Catálogo</h3></li>
                        <li class="footer-item"><a class="footer-link" href="#">Catálogo para hombres</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Catálogo para mujeres</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Ver tu Catálogo</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Privacidad y cookies</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Borrar tu catálogo</a></li>
                    </ul>
                </div>
                <!-- Datos de contacto -->
                <div class="column">
                    <ul class="footer-ul">
                        <li class="footer-item"><h3 class="has-text-weight-bold">Datos de contacto</h3></li>
                        <li class="footer-item"><a class="footer-link" href="#">Head</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Catálogo para mujeres</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Ver tu Catálogo</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Privacidad y cookies</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Borrar tu catálogo</a></li>
                    </ul>
                </div>
                <!-- Redes sociales -->
                <div class="column is-full">
                    <div class="footer-socials">
                        <a class="footer-solcials-link" href="#"><i class="zmdi zmdi-facebook"></i></a>
                        <a class="footer-solcials-link" href="#"><i class="zmdi zmdi-twitter"></i></a>
                        <a class="footer-solcials-link" href="#"><i class="zmdi zmdi-instagram"></i></a>
                        <a class="footer-solcials-link" href="#"><i class="zmdi zmdi-pinterest"></i></a>
                    </div>
                </div>
            </div>
        </div>
        <div class="footer-bar-top">
            <div class="container">
                <a class="footer-bar-top-links" href="#">2025 Avenue Fashion</a>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="js/main.js"></script>
</body>
</html>
