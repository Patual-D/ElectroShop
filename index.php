<?php
include("db.php");
session_start();
?>


<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="img/assets/ICONO.png" rel="icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="stylesFooter.css" rel="stylesheet">
    <link href="styles.css" rel="stylesheet">
    <title>ElectroShop<?php echo isset($_GET['q']) ? ' - Búsqueda: ' . htmlspecialchars($_GET['q']) : ''; ?></title>
</head>

<body>
    <!-- Header Principal -->
    <header>
        <!-- Barra superior con logo, búsqueda e iconos -->
        <div class="header-top">
            <div class="container">
                <div class="row align-items-center">
                    <!-- Logo a la izquierda -->
                    <div class="col-md-3 d-flex align-items-center">
                        <a href="index.php" class="logo-container">
                            <img src="img/assets/LOGO_BLANCO.png" alt="ElectroShop" class="logo-image">
                        </a>
                    </div>

                    <!-- Barra de búsqueda en el centro -->
                    <div class="col-md-5">
                        <form class="d-flex mx-auto search-bar" action="index.php" method="GET">
                            <input class="form-control me-2" type="search" name="q" placeholder="Buscar productos..." aria-label="Search"
                                value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>">
                            <button class="btn btn-outline-light" type="submit">
                                <i class="fas fa-search"></i>
                            </button>
                        </form>
                    </div>
                    <!-- Iconos a la derecha -->
                    <div class="col-md-4 d-flex justify-content-end header-icons">
                        <a href="<?php echo isset($_SESSION['id_cliente']) ? 'mi-perfil' : 'iniciar-sesion.php'; ?>" title="Mi Perfil">
                            <i class="fas fa-user"></i>
                        </a>
                        <a href="carrito.php" title="Carrito de Compras">
                            <i class="fas fa-shopping-cart"></i>
                            <?php
                            // Obtener el número de productos en el carrito
                            $num_productos = 0;
                            if (isset($_SESSION['id_cliente'])) {
                                $id_cliente = $_SESSION['id_cliente'];

                                // Primero obtenemos el ID del carrito del cliente
                                $query = "SELECT id_carrito FROM carrito WHERE id_cliente = ?";
                                $stmt = $conn->prepare($query);
                                $stmt->bind_param("i", $id_cliente);
                                $stmt->execute();
                                $result = $stmt->get_result();

                                if ($result->num_rows > 0) {
                                    $row = $result->fetch_assoc();
                                    $id_carrito = $row['id_carrito'];

                                    // Ahora obtenemos la cantidad total de productos en el carrito
                                    $query = "SELECT SUM(cantidad) as total FROM carrito_producto WHERE id_carrito = ?";
                                    $stmt = $conn->prepare($query);
                                    $stmt->bind_param("i", $id_carrito);
                                    $stmt->execute();
                                    $result = $stmt->get_result();

                                    if ($result->num_rows > 0) {
                                        $row = $result->fetch_assoc();
                                        $num_productos = $row['total'] ?: 0; // Si es NULL, asignar 0
                                    }
                                }
                            }
                            ?>
                            <span class="badge bg-danger"><?php echo $num_productos; ?></span>
                        </a>
                        <a href="servicios.php" class="btn services-btn">
                            Servicios
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Barra de categorías -->
        <nav class="categories-nav">
            <div class="container">
                <ul class="nav justify-content-center">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php?id_categoria=1&nombre_categoria=Computadoras<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Computadoras</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php?id_categoria=2&nombre_categoria=Laptops<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Laptops</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php?id_categoria=3&nombre_categoria=Tablets<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Tablets</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php?id_categoria=4&nombre_categoria=Smartphones<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Smartphones</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php?id_categoria=5&nombre_categoria=Monitores<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Monitores</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php?id_categoria=6&nombre_categoria=Audio<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Audio</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php?id_categoria=7&nombre_categoria=Periféricos<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Periféricos</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php?id_categoria=8&nombre_categoria=Componentes<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Componentes</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php?id_categoria=9&nombre_categoria=Accesorios<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Accesorios</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php?id_categoria=10&nombre_categoria=Otros<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Otros</a>
                    </li>
                </ul>
            </div>
        </nav>
    </header>

    <!-- Catálogo de Productos -->
    <section class="product-catalog py-5">
        <div class="container">
            <?php
            // Determinar el título de la página
            $titulo = 'Nuestros Productos';

            if (isset($_GET['nombre_categoria'])) {
                $titulo = htmlspecialchars($_GET['nombre_categoria']);
            }

            if (isset($_GET['q']) && !empty($_GET['q'])) {
                $busqueda = htmlspecialchars($_GET['q']);
                if (isset($_GET['nombre_categoria'])) {
                    $titulo = "Resultados de \"$busqueda\" en $titulo";
                } else {
                    $titulo = "Resultados de búsqueda: \"$busqueda\"";
                }
            }
            ?>
            <h2 class="text-center mb-4"><?php echo $titulo; ?></h2>

            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-5 g-4">
                <?php
                // Verificar si hay término de búsqueda
                $busqueda = isset($_GET['q']) ? trim($_GET['q']) : '';

                // Preparar la consulta base
                $baseQuery = "SELECT p.id_producto, p.nombre_producto, p.precio, c.nombre_categoria 
                             FROM producto p 
                             LEFT JOIN categoria c ON p.id_categoria = c.id_categoria 
                             WHERE p.estado = 'activo' AND p.stock > 0";

                // Agregar filtro por categoría si existe
                if (isset($_GET['id_categoria'])) {
                    $id_categoria = mysqli_real_escape_string($conn, $_GET['id_categoria']);
                    $baseQuery .= " AND p.id_categoria = '$id_categoria'";
                }

                // Agregar filtro de búsqueda si existe
                if (!empty($busqueda)) {
                    // Escapar el término de búsqueda para evitar inyección SQL
                    $baseQuery .= " AND (p.nombre_producto LIKE '%$busqueda%' OR c.nombre_categoria LIKE '%$busqueda%')";
                }

                // Finalizar la consulta con ordenamiento
                if (!isset($_GET['id_categoria']) && empty($busqueda)) {
                    // Si no hay filtros, mostrar productos aleatorios con límite
                    $query = $baseQuery . " ORDER BY RAND() LIMIT 20";
                } else {
                    // Si hay filtros, mostrar todos los resultados que coincidan
                    $query = $baseQuery . " ORDER BY p.nombre_producto";
                }

                $result = mysqli_query($conn, $query);

                if (mysqli_num_rows($result) > 0) {
                    while ($row = mysqli_fetch_assoc($result)) {
                        $imagen_ruta = "img/productos/" . $row['id_producto'] . "/imagen1.png";
                ?>
                        <div class="col">
                            <div class="card h-100 product-card">
                                <a href="producto.php?id=<?php echo $row['id_producto']; ?>" class="text-decoration-none">
                                    <img src="<?php echo $imagen_ruta; ?>" class="card-img-top" alt="<?php echo $row['nombre_producto']; ?>">
                                    <div class="card-body">
                                        <h5 class="card-title"><?php echo $row['nombre_producto']; ?></h5>
                                        <p class="card-text small text-muted"><?php echo $row['nombre_categoria']; ?></p>
                                        <p class="card-price">$<?php echo number_format($row['precio'], 2); ?> MXN</p>
                                    </div>
                                </a>
                            </div>
                        </div>
                <?php
                    }
                } else {
                    if (!empty($busqueda)) {
                        echo '<div class="col-12 text-center"><p>No se encontraron productos que coincidan con "<strong>' . htmlspecialchars($busqueda) . '</strong>".</p></div>';
                    } else {
                        echo '<div class="col-12 text-center"><p>No hay productos disponibles en este momento.</p></div>';
                    }
                }
                ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-copyright">
                    <p>ElectroShop © <?php echo date('Y'); ?></p>
                    <p>Desarrollado por Equipo 4</p>
                </div>
                
                <div class="footer-social">
                    <a href="https://www.instagram.com" target="_blank" title="Instagram">
                        <i class="fab fa-instagram"></i>
                    </a>
                    <a href="https://www.facebook.com" target="_blank" title="Facebook">
                        <i class="fab fa-facebook"></i>
                    </a>
                    <a href="https://www.tiktok.com" target="_blank" title="TikTok">
                        <i class="fab fa-tiktok"></i>
                    </a>
                    <a href="https://www.twitter.com" target="_blank" title="Twitter">
                        <i class="fab fa-twitter"></i>
                    </a>
                    <a href="https://www.youtube.com" target="_blank" title="YouTube">
                        <i class="fab fa-youtube"></i>
                    </a>
                </div>
                
                <div class="footer-contact">
                    <p><i class="fas fa-phone"></i> (81) 1234 5678</p>
                    <p><i class="fas fa-envelope"></i> contacto@electroshop.com</p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Scripts de Bootstrap -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
