<?php
declare(strict_types=1);
session_start();
require_once 'auth.php';

// Conexión a la base de datos para obtener las categorías
$mysqli = new mysqli('localhost', 'root', '', 'ECommerceRopa');
if ($mysqli->connect_error) {
    die('Error de conexión: ' . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');

// Consulta de categorías
$categorias = [];
$result = $mysqli->query("SELECT id, nombre FROM Categorias");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $categorias[] = $row;
    }
}

// Obtener productos de esta categoría
$stmt = $mysqli->prepare("SELECT id, nombre FROM Productos WHERE categoria_id = ?");
$stmt->bind_param('i', $categoria['id']);
$stmt->execute();
$productos = $stmt->get_result();

?>
<!DOCTYPE html>
<html lang="en">
<!-- …tu head completo… -->


<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <link rel="stylesheet" href="css/bulma.min.css">
    <link rel="stylesheet" href="css/material-design-iconic-font.css">
    <link rel="stylesheet" href="css/styles.css">
    <title>Document</title>
</head>

<body>
    <!-- Barra de navegación -->
    <header>
        <nav class="navbar-top">
        <ul class="navbar-top-ul">
            <?php if (!usuarioAutenticado()): ?>
                <li class="navbar-top-item"><a href="login.php" class="navbar-top-links">Registro</a></li>
                <li class="navbar-top-item"><a href="login.php"    class="navbar-top-links">Iniciar sesión</a></li>
            <?php else: ?>
                <li class="navbar-top-item">
                    <!-- span con la misma clase para mantener estilo -->
                    <span class="navbar-top-links">Hola <?= htmlspecialchars($_SESSION['usuario_nombre']) ?>!</span>
                </li>
                <li class="navbar-top-item"><a href="logout.php" class="navbar-top-links">Cerrar sesión</a></li>
            <?php endif; ?>

            <li class="navbar-top-item">
                <a href="#" class="navbar-top-links">
                    <i class="zmdi zmdi-shopping-cart"></i> Carrito
                </a>
            </li>
        </ul>
        </nav>

        <nav class="navbar">
            <header class="nabvar-mobile is-size-5-mobile">
                <a class="navbar-mobile-link has-text-white" href="#" id="btn-mobile"><i class="zmdi zmdi-menu"></i></a>
                <a class="navbar-mobile-link has-text-white" href="index.php">E‑commerce de Ropa</a>
                <a class="navbar-mobile-link has-text-white" href="carrito.php"><i class="zmdi zmdi-shopping-cart"></i> Vacio</a>
            </header>
            <nav class="nav-menu --nav-dark-light" id="mySidenav">
                <form class="form-group " action="#">
                    <div class="form-group-container">
                        <span class="form-group-icon"><i class="zmdi zmdi-search"></i></span>
                        <input type="text" class="form-group-input" placeholder="Buscar...">
                    </div>
                </form>

                <a class="is-hidden-mobile brand is-uppercase has-text-weight-bold has-text-dark" href="index.php">E‑commerce de Ropa
                    Fashion</a>
                <ul class="nav-menu-ul">
                <?php foreach ($categorias as $categoria): ?>
                    <li class="nav-menu-item">
                        <a class="nav-menu-link link-submenu" href="#">
                            <?= htmlspecialchars($categoria['nombre']) ?> <i class="zmdi zmdi-chevron-down"></i>
                        </a>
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

                    <li class="nav-menu-item">
                        <a href="brand.php" class="nav-menu-link active">La Marca</a>
                    </li>
                    <li class="nav-menu-item">
                        <a href="lookbook.php" class="nav-menu-link">Look Book</a>
                    </li>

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
    <!-- Banner -->
    <div class="banner banner-second">
        <div class="banner-container ">
            <h1>E‑commerce de Ropa</h1>
            <h2>Tienda UNMSM</h2>
        </div>
    </div>
    <div class="container">
        <div class="columns">
            <div class="column is-half">
                <img src="img/img-brand-1.jpg" alt="">
            </div>
            <div class="column is-half">
                <h3 class="has-text-weight-bold">¿Quienes somos?</h3>
                <p>Somos un colectivo de estudiantes de la Facultad de Ingeniería de Sistemas e Informática de la UNMSM. Nuestro proyecto académico se convirtió en una plataforma real donde aplicamos buenas prácticas de <strong>desarrollo web</strong>, <strong>bases de datos</strong> y <strong>UX</strong> para ofrecerte ropa de calidad con identidad peruana.</p>
            </div>
        </div>
    </div>
    <div class="container">
        <div class="columns">
            <div class="column is-half">
                <img src="img/img-brand-3.jpg">
                <h3 class="has-text-weight-bold">Compromiso con la Sostenibilidad</h3>
                <p>Trabajamos con proveedores locales y materiales ecológicos. Cada compra impulsa el talento universitario y promueve la moda ética en el Perú.</p>
            </div>
            <div class="column is-half">

                <img src="img/img-brand-2.jpg">
                <h3 class="has-text-weight-bold">Nuestro Equipo</h3>
                <p>Desde desarrolladores back‑end hasta especialistas en marketing digital, nuestro equipo multidisciplinario pone en práctica lo aprendido en clase para crear una experiencia de compra segura y agradable.</p>
            </div>
        </div>
    </div>



    <footer class="footer">
        <div class="container">
            <div class="columns is-multiline">
                <div class="column">
                    <ul class="footer-ul">
                        <li class="footer-item">
                            <h3 class="has-text-weight-bold">Información</h3>
                        </li>
                        <li class="footer-item"><a class="footer-link" href="#">La marca</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Local stores</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Servicios </a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Privacidad y cookies</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Mapa del sitio</a></li>
                    </ul>
                </div>

                <div class="column">
                    <ul class="footer-ul">
                        <li class="footer-item">
                            <h3 class="has-text-weight-bold">Porqué comprar</h3>
                        </li>
                        <li class="footer-item"><a class="footer-link" href="#">Envios y retornos</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Envios seguros</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Testimonios </a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Award waining</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Etival trading</a></li>
                    </ul>
                </div>
                <div class="column">
                    <ul class="footer-ul">
                        <li class="footer-item">
                            <h3 class="has-text-weight-bold">Tu cuenta</h3>
                        </li>
                        <li class="footer-item"><a class="footer-link" href="#">Iniciar sesión</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Registro</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Ver carrito </a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Ver catálogo</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Track an order</a></li>
                    </ul>
                </div>
                <div class="column">
                    <ul class="footer-ul">
                        <li class="footer-item">
                            <h3 class="has-text-weight-bold">Catalogo</h3>
                        </li>
                        <li class="footer-item"><a class="footer-link" href="#">Catálogo para hombres</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Catálogo para mujeres</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Ver tu Catalogo </a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Privacidad y cookies</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Borrar tu catalogo</a></li>
                    </ul>
                </div>
                <div class="column">

                    <ul class="footer-ul">
                        <li class="footer-item">
                            <h3 class="has-text-weight-bold">Datos de contacto</h3>
                        </li>
                        <li class="footer-item"><a class="footer-link" href="#">Head</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Catálogo para mujeres</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Ver tu Catalogo </a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Privacidad y cookies</a></li>
                        <li class="footer-item"><a class="footer-link" href="#">Borrar tu catalogo</a></li>
                    </ul>
                </div>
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
                <a class="footer-bar-top-links" href="#">2019 E‑commerce de Ropa</a>
            </div>
        </div>
    </footer>
    <script src="js/main.js"></script>


</body>

</html>