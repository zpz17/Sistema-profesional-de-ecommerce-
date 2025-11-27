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

// Obtener categorías
$categorias = [];
$result = $mysqli->query("SELECT id, nombre FROM Categorias");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $categorias[] = $row;
    }
}

// Verificamos si hay un ID de producto válido
$producto_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($producto_id <= 0) {
    echo "ID de producto no válido.";
    exit;
}

// Obtener datos del producto
$stmt = $mysqli->prepare("SELECT id, nombre, descripcion FROM Productos WHERE id = ?");
$stmt->bind_param("i", $producto_id);
$stmt->execute();
$resultado = $stmt->get_result();
$producto = $resultado->fetch_assoc();

if (!$producto) {
    echo "Producto no encontrado.";
    exit;
}

// Obtener variantes del producto
$stmt2 = $mysqli->prepare("SELECT * FROM ProductoVariantes WHERE producto_id = ?");
$stmt2->bind_param("i", $producto_id);
$stmt2->execute();
$variantes_result = $stmt2->get_result();
$variantes = $variantes_result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($producto['nombre'] ?? 'Producto') ?> | Avenue Fashion</title>
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="stylesheet" href="css/bulma.min.css">
    <link rel="stylesheet" href="css/material-design-iconic-font.css">
    <link rel="stylesheet" href="css/styles.css">
</head>


<body>
    <header>
        <nav class="navbar-top">
            <ul class="navbar-top-ul">
                <?php if (!usuarioAutenticado()): ?>
                    <li class="navbar-top-item">
                        <a href="login.php" class="navbar-top-links">Registro</a>
                    </li>
                    <li class="navbar-top-item">
                        <a href="login.php" class="navbar-top-links">Iniciar sesión</a>
                    </li>
                <?php else: ?>
                    <li class="navbar-top-item">
                        <span class="navbar-top-links">Hola <?= htmlspecialchars($_SESSION['usuario_nombre']) ?>!</span>
                    </li>
                    <li class="navbar-top-item">
                        <a href="logout.php" class="navbar-top-links">Cerrar sesión</a>
                    </li>
                <?php endif; ?>

                <li class="navbar-top-item">
                    <a href="carrito.php" class="navbar-top-links">
                        <i class="zmdi zmdi-shopping-cart"></i> Carrito
                        <!-- <i class="zmdi zmdi-chevron-down"></i> -->
                    </a>
                </li>
            </ul>
        </nav>
        <nav class="navbar">
            <header class="nabvar-mobile is-size-5-mobile">
                <a class="navbar-mobile-link has-text-white" href="#" id="btn-mobile"><i class="zmdi zmdi-menu"></i></a>
                <a class="navbar-mobile-link has-text-white" href="index.php">Avenue Fashion</a>
                <a class="navbar-mobile-link has-text-white" href="carrito.php"><i class="zmdi zmdi-shopping-cart"></i> Carrito</a>
            </header>
            <nav class="nav-menu --nav-dark-light" id="mySidenav">
                <form class="form-group " action="#">
                    <div class="form-group-container">
                        <span class="form-group-icon"><i class="zmdi zmdi-search"></i></span>
                        <input type="text" class="form-group-input" placeholder="Buscar...">
                    </div>
                </form>

                <a class="is-hidden-mobile brand is-uppercase has-text-weight-bold has-text-dark" href="index.php">Avenue
                    Fashion</a>
                <ul class="nav-menu-ul">

                    <?php foreach ($categorias as $categoria): ?>
                        <li class="nav-menu-item">
                            <a class="nav-menu-link link-submenu" href="#">
                                <?= htmlspecialchars($categoria['nombre']) ?> <i class="zmdi zmdi-chevron-down"></i>
                            </a>
                            <div class="container-sub-menu">
                                <?php
                                $stmt = $mysqli->prepare("SELECT id, nombre, descripcion FROM Productos WHERE categoria_id = ?");
                                $stmt->bind_param('i', $categoria['id']);
                                $stmt->execute();
                                $productos = $stmt->get_result();
                                ?>
                                <ul class="sub-menu-ul">
                                <?php while ($producto_menu = $productos->fetch_assoc()): ?>
                                    <li class="nav-menu-item">
                                        <a class="nav-menu-link" href="producto.php?id=<?= $producto_menu['id'] ?>">
                                            <?= htmlspecialchars($producto_menu['nombre']) ?>
                                        </a>
                                    </li>
                                <?php endwhile; ?>

                                </ul>
                            </div>
                        </li>
                    <?php endforeach; ?>
                    
                    <li class="nav-menu-item"><a href="brand.php" class="nav-menu-link">La Marca</a></li>
                    <li class="nav-menu-item"><a href="lookbook.php" class="nav-menu-link">Look Book</a></li>

                    <?php if (!usuarioAutenticado()): ?>
                        <li class="nav-menu-item"><a href="login.php" class="nav-menu-link">Registro</a></li>
                        <li class="nav-menu-item"><a href="login.php" class="nav-menu-link">Iniciar sesión</a></li>
                    <?php else: ?>
                        <li class="nav-menu-item">
                            <span class="nav-menu-link">Hola <?= htmlspecialchars($_SESSION['usuario_nombre']) ?>!</span>
                        </li>
                        <li class="nav-menu-item"><a href="logout.php" class="nav-menu-link">Cerrar sesión</a></li>
                    <?php endif; ?>
                </ul>

            </nav>
        </nav>
    </header>
    <!-- Banner -->
    <div class="banner banner-second">
        <div class="banner-container ">
            <h1>La marca</h1>
            <h2>Slogan de la compañia</h2>
        </div>
    </div>


    <div class="container">
            <div class="columns">
                <div class="column is-two-fifths-desktop">
                    <div class="slider" id="slider">
                        <div class="slider-img-container">
                            <?php
                                $imagenVariante = 'img/default.png'; // Valor por defecto
                                if (!empty($variantes)) {
                                    foreach ($variantes as $v) {
                                        if (!empty($v['imagen'])) {
                                            $imagenCorregida = str_replace('images/', 'web/images/', $v['imagen']);
                                            $imagenVariante = htmlspecialchars($imagenCorregida);
                                            break;
                                        }
                                    }
                                }
                                ?>
                                <img src="<?= $imagenVariante ?>" alt="producto" class="active slider-item">

                        </div>
                        
                    </div>
                </div>
                <div class="column">
                    <h3 class="is-size-4"><?= htmlspecialchars($producto['nombre'] ?? 'Producto sin nombre') ?></h3>
                    <div class="course-rating-container">
                        <div class="rating-stars" style="--rating: 86%"></div>
                    </div>
                    <p class=""> 3 comentarios | Compartir: 
                        <a class="icon-socials" href="#"><i class="zmdi zmdi-facebook"></i></a>
                        <a class="icon-socials" href="#"><i class="zmdi zmdi-twitter"></i></a>
                        <a class="icon-socials" href="#"><i class="zmdi zmdi-instagram"></i></a>
                        <a class="icon-socials" href="#"><i class="zmdi zmdi-pinterest"></i></a>
                        <a class="icon-socials" href="#"><i class="zmdi zmdi-email"></i></a>
                    </p>
                    <p class="has-text-grey">
                        <strong>ID del producto:</strong> <?= htmlspecialchars((string)$producto['id']) ?>
                    </p>

                    <p class="text-default">
                        <strong>Descripción:</strong><br>
                        <?= isset($producto['descripcion']) ? nl2br(htmlspecialchars($producto['descripcion'])) : 'Sin descripción disponible' ?>
                    </p>

                    <?php if (!empty($variantes)): ?>
                    <div class="field">
                        <label class="label">Selecciona una variante:</label>
                        <div class="control">
                            <div class="select">
                                <select id="selector-variante" onchange="mostrarDetallesVariante()">
                                    <option value="" disabled selected>Elige una opción</option>
                                    <?php foreach ($variantes as $variante): ?>
                                        <option value="<?= htmlspecialchars(json_encode($variante)) ?>">
                                            <?= "Color: {$variante['color']} - Talla: {$variante['talla']}" ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <script>
                    function mostrarDetallesVariante() {
                        const select = document.getElementById('selector-variante');
                        const datos = JSON.parse(select.value);

                        document.getElementById('var-precio').textContent = 'S/ ' + parseFloat(datos.precio).toFixed(2);
                        document.getElementById('var-stock').textContent = datos.stock + ' unidades';
                        document.getElementById('var-color').textContent = datos.color || 'N/A';
                        document.getElementById('var-talla').textContent = datos.talla || 'N/A';

                        document.getElementById('input-variante-id').value = datos.id;
                        document.getElementById('detalle-variante').style.display = 'block';

                        // ✅ Corregir ruta si es necesario
                        let imagenCorregida = datos.imagen.replace("images/", "web/images/");

                        // ✅ Actualizar la imagen mostrada
                        const imgElemento = document.querySelector('.slider-img-container img');
                        if (imgElemento) {
                            imgElemento.src = imagenCorregida;
                        }
                    }
                    </script>

                    <?php else: ?>
                        <p><em>No hay variantes disponibles para este producto.</em></p>
                    <?php endif; ?>
                    <div id="detalle-variante" style="margin-top: 1rem; display: none;">
                        <table class="table is-bordered is-striped is-hoverable is-fullwidth">
                            <tbody>
                                <tr><th>Precio</th><td id="var-precio"></td></tr>
                                <tr><th>Stock</th><td id="var-stock"></td></tr>
                                <tr><th>Color</th><td id="var-color"></td></tr>
                                <tr><th>Talla</th><td id="var-talla"></td></tr>
                            </tbody>
                        </table>

                        <!-- Formulario para añadir al carrito -->
                        <form action="agregar_carrito.php" method="post">
                            <input type="hidden" name="producto_id" value="<?= $producto['id'] ?>">
                            <input type="hidden" name="variante_id" id="input-variante-id">
                            <div class="field is-grouped is-align-items-center">
                                <div class="control">
                                    <label class="label" for="cantidad">Cantidad:</label>
                                    <input class="input" type="number" name="cantidad" id="cantidad" value="1" min="1">
                                </div>
                                <div class="control" style="align-self: flex-end;">
                                    <button type="submit" class="button is-primary">Añadir al carrito</button>
                                </div>
                            </div>
                        </form>
                    </div>

                </div>
            </div>

            <div class="columns is-tablet">
                <div class="column">
                    <div class="tabs-container">
                        <ul class="tabs" id="tabs">
                            <li class="tabs-item active-tab">Descripción</li>
                            <li class="tabs-item">Tamaños</li>
                            <li class="tabs-item">Envío y reembolso</li>
                            <li class="tabs-item">Comentarios</li>
                        </ul>
                        <div class="tabs-panels">
                            <div class="tab-panel active-panel">
                                <div class="container">
                                    <div class="columns">
                                        <div class="column">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="tab-panel">
                                <h2 class="is-size-4">Tamaños</h2>
                                <p><?= htmlspecialchars($producto['talla']) ?></p>
                            </div>
                            <div class="tab-panel">
                                <h2 class="is-size-4">Envíos y reembolsos</h2>
                                <p>Consulta nuestras políticas de envío y reembolsos en la sección de ayuda.</p>
                            </div>
                            <div class="tab-panel">
                                <h2 class="is-size-4">Comentarios</h2>
                                <p>Aún no hay comentarios para este producto.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <hr>
    </div>



    <!-- footer -->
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
                        <?php if (!usuarioAutenticado()): ?>
                            <li class="navbar-top-item">
                                <a href="login.php" class="navbar-top-links">Registro</a>
                            </li>
                            <li class="navbar-top-item">
                                <a href="login.php" class="navbar-top-links">Iniciar sesión</a>
                            </li>
                        <?php else: ?>
                            <li class="navbar-top-item">
                                <span class="navbar-top-links">Hola <?= htmlspecialchars($_SESSION['usuario_nombre']) ?>!</span>
                            </li>
                            <li class="navbar-top-item">
                                <a href="logout.php" class="navbar-top-links">Cerrar sesión</a>
                            </li>
                        <?php endif; ?>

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
                <a class="footer-bar-top-links" href="#">2019 Avenue Fashion</a>
            </div>
        </div>
    </footer>
    <script src="js/main.js"></script>
</body>

</html>