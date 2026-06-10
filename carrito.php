<?php
    include("db.php");
    session_start();

    // Verificar si el usuario está autenticado
    if (!isset($_SESSION['id_cliente'])) {
        header("Location: iniciar-sesion.php");
        exit();
    }

    $id_cliente = $_SESSION['id_cliente'];

    // Obtener el ID del carrito del cliente
    $query = "SELECT id_carrito FROM carrito WHERE id_cliente = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id_cliente);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 0) {
        // Si no tiene carrito, crear uno nuevo
        $query = "INSERT INTO carrito (id_cliente) VALUES (?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $id_cliente);
        $stmt->execute();
        $id_carrito = $conn->insert_id;
    } else {
        $row = $result->fetch_assoc();
        $id_carrito = $row['id_carrito'];
    }

    // Procesar acciones sobre el carrito
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Eliminar todo el carrito
        if (isset($_POST['eliminar_todo'])) {
            $query = "DELETE FROM carrito_producto WHERE id_carrito = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("i", $id_carrito);
            $stmt->execute();
            header("Location: carrito.php");
            exit();
        }
        
        // Eliminar un producto específico
        if (isset($_POST['eliminar_producto'])) {
            $producto_id = $_POST['producto_id'];
            $query = "DELETE FROM carrito_producto WHERE id_carrito = ? AND id_producto = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("ii", $id_carrito, $producto_id);
            $stmt->execute();
            header("Location: carrito.php");
            exit();
        }
        
        // Actualizar cantidad de un producto
        if (isset($_POST['actualizar_cantidad'])) {
            $producto_id = $_POST['producto_id'];
            $cantidad = (int)$_POST['cantidad'];
            
            // Verificar stock disponible
            $query = "SELECT stock FROM producto WHERE id_producto = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("i", $producto_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $producto = $result->fetch_assoc();
            
            if ($cantidad <= 0) {
                // Si la cantidad es 0 o negativa, eliminar el producto del carrito
                $query = "DELETE FROM carrito_producto WHERE id_carrito = ? AND id_producto = ?";
                $stmt = $conn->prepare($query);
                $stmt->bind_param("ii", $id_carrito, $producto_id);
                $stmt->execute();
            } elseif ($cantidad <= $producto['stock']) {
                // Actualizar la cantidad si hay suficiente stock
                $query = "UPDATE carrito_producto SET cantidad = ? WHERE id_carrito = ? AND id_producto = ?";
                $stmt = $conn->prepare($query);
                $stmt->bind_param("iii", $cantidad, $id_carrito, $producto_id);
                $stmt->execute();
            } else {
                $mensaje_error = "No hay suficiente stock disponible. Stock actual: " . $producto['stock'];
            }
            
            header("Location: carrito.php");
            exit();
        }
    }

    // Obtener los productos en el carrito
    $query = "SELECT cp.id_producto, cp.cantidad, cp.precio_unitario, p.nombre_producto, p.stock 
              FROM carrito_producto cp 
              JOIN producto p ON cp.id_producto = p.id_producto 
              WHERE cp.id_carrito = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id_carrito);
    $stmt->execute();
    $productos = $stmt->get_result();
    
    // Calcular el total del carrito usando la función MySQL
    $query = "SELECT fn_ObtenerTotalCarritoCliente(?) AS total";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id_carrito);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $total_carrito = $row['total'];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carrito de Compras - ElectroShop</title>
    <link href="img/assets/ICONO.png" rel="icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="styles.css" rel="stylesheet">
    <link href="stylesFooter.css" rel="stylesheet">
    <link href="carritoStyles.css" rel="stylesheet">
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

    <div class="container py-5">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center cart-header">
                    <h1>Artículos en tu carrito</h1>
                    <form method="POST" class="d-inline">
                        <button type="submit" name="eliminar_todo" class="btn btn-danger" onclick="return confirm('¿Estás seguro de eliminar todos los productos del carrito?')">
                            Eliminar todo
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <?php if (isset($mensaje_error)): ?>
        <div class="alert alert-danger" role="alert">
            <?php echo $mensaje_error; ?>
        </div>
        <?php endif; ?>

        <?php if ($productos->num_rows == 0): ?>
        <div class="row">
            <div class="col-12">
                <div class="alert alert-info" role="alert">
                    Tu carrito está vacío. <a href="index.php">Continuar comprando</a>
                </div>
            </div>
        </div>
        <?php else: ?>
        <div class="row">
            <div class="col-lg-8">
                <?php while ($producto = $productos->fetch_assoc()): ?>
                <div class="cart-item">
                    <div class="row align-items-center">
                        <div class="col-md-2">
                            <img src="img/productos/<?php echo $producto['id_producto']; ?>/imagen1.png" alt="<?php echo $producto['nombre_producto']; ?>" class="img-fluid">
                        </div>
                        <div class="col-md-5">
                            <h5><?php echo $producto['nombre_producto']; ?></h5>
                            <form method="POST" class="mt-2">
                                <input type="hidden" name="producto_id" value="<?php echo $producto['id_producto']; ?>">
                                <div class="quantity-controls">
                                    <button type="button" class="quantity-btn" onclick="decrementQuantity(this)">-</button>
                                    <input type="number" name="cantidad" class="quantity-input" value="<?php echo $producto['cantidad']; ?>" min="1" max="<?php echo $producto['stock']; ?>">
                                    <button type="button" class="quantity-btn" onclick="incrementQuantity(this, <?php echo $producto['stock']; ?>)">+</button>
                                    <button type="submit" name="actualizar_cantidad" class="btn btn-sm btn-outline-secondary ms-2">Actualizar</button>
                                </div>
                                <button type="submit" name="eliminar_producto" class="remove-link btn btn-link p-0 mt-2">Quitar</button>
                            </form>
                        </div>
                        <div class="col-md-3 text-end">
                            <p class="fw-bold">$<?php echo number_format($producto['precio_unitario'], 2); ?> c/u</p>
                            <p>Total: $<?php echo number_format($producto['precio_unitario'] * $producto['cantidad'], 2); ?></p>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            
            <div class="col-lg-4">
                <div class="order-summary">
                    <h3 class="mb-4">Resumen del pedido</h3>
                    <div class="summary-item">
                        <span>Subtotal</span>
                        <span>$<?php echo number_format($total_carrito, 2); ?></span>
                    </div>
                    <div class="summary-item summary-total">
                        <span>Total</span>
                        <span>$<?php echo number_format($total_carrito, 2); ?></span>
                    </div>
                    <a href="checkout.php" class="btn btn-primary checkout-btn">Continuar con la compra</a>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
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
    <script>
        function incrementQuantity(button, maxStock) {
            const input = button.parentNode.querySelector('input');
            const currentValue = parseInt(input.value);
            if (currentValue < maxStock) {
                input.value = currentValue + 1;
            }
        }
        
        function decrementQuantity(button) {
            const input = button.parentNode.querySelector('input');
            const currentValue = parseInt(input.value);
            if (currentValue > 1) {
                input.value = currentValue - 1;
            }
        }
    </script>
</body>
</html>
