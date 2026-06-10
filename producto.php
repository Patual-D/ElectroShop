<?php
include("db.php");
session_start();

// Función para verificar si el usuario está autenticado
function estaAutenticado()
{
    return isset($_SESSION['id_cliente']) && !empty($_SESSION['id_cliente']);
}

// Función para obtener el carrito del cliente o crear uno nuevo
function obtenerCarrito($conn, $id_cliente)
{
    $query = "SELECT id_carrito FROM carrito WHERE id_cliente = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id_cliente);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return $row['id_carrito'];
    } else {
        // Crear un nuevo carrito para el cliente
        $query = "INSERT INTO carrito (id_cliente) VALUES (?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $id_cliente);
        $stmt->execute();
        return $conn->insert_id;
    }
}

// Procesar la solicitud de agregar al carrito
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['producto_id']) && isset($_POST['cantidad'])) {
    $producto_id = $_POST['producto_id'];
    $cantidad = (int)$_POST['cantidad'];

    // Validar que la cantidad sea positiva
    if ($cantidad <= 0) {
        $error_carrito = "La cantidad debe ser mayor a cero.";
    } else {
        // Verificar si el usuario está autenticado
        if (!estaAutenticado()) {
            // Redirigir al usuario a la página de inicio de sesión
            header("Location: iniciar-sesion.php");
            exit();
        }

        // El usuario está autenticado, procedemos a agregar al carrito
        $id_cliente = $_SESSION['id_cliente'];

        // Verificar stock disponible
        $query = "SELECT precio, stock FROM producto WHERE id_producto = ? AND estado = 'activo'";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $producto_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $producto = $result->fetch_assoc();

            if ($cantidad > $producto['stock']) {
                $error_carrito = "No hay suficiente stock disponible. Stock actual: " . $producto['stock'];
            } else {
                // Obtener o crear el carrito del cliente
                $id_carrito = obtenerCarrito($conn, $id_cliente);

                // Verificar si el producto ya está en el carrito
                $query = "SELECT cantidad FROM carrito_producto WHERE id_carrito = ? AND id_producto = ?";
                $stmt = $conn->prepare($query);
                $stmt->bind_param("ii", $id_carrito, $producto_id);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows > 0) {
                    // El producto ya está en el carrito, actualizar la cantidad
                    $row = $result->fetch_assoc();
                    $nueva_cantidad = $row['cantidad'] + $cantidad;

                    // Verificar que la nueva cantidad no exceda el stock
                    if ($nueva_cantidad > $producto['stock']) {
                        $error_carrito = "No se puede agregar esa cantidad. Excedería el stock disponible.";
                    } else {
                        $query = "UPDATE carrito_producto SET cantidad = ? WHERE id_carrito = ? AND id_producto = ?";
                        $stmt = $conn->prepare($query);
                        $stmt->bind_param("iii", $nueva_cantidad, $id_carrito, $producto_id);

                        if ($stmt->execute()) {
                            $exito_carrito = "Producto actualizado en el carrito correctamente.";
                        } else {
                            $error_carrito = "Error al actualizar el producto en el carrito: " . $conn->error;
                        }
                    }
                } else {
                    // El producto no está en el carrito, agregarlo
                    $precio = $producto['precio'];
                    $query = "INSERT INTO carrito_producto (id_carrito, id_producto, cantidad, precio_unitario) VALUES (?, ?, ?, ?)";
                    $stmt = $conn->prepare($query);
                    $stmt->bind_param("iiid", $id_carrito, $producto_id, $cantidad, $precio);

                    if ($stmt->execute()) {
                        $exito_carrito = "Producto agregado al carrito correctamente.";
                    } else {
                        $error_carrito = "Error al agregar el producto al carrito: " . $conn->error;
                    }
                }
            }
        } else {
            $error_carrito = "El producto no existe o no está disponible.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<!-- El resto de tu código HTML sigue aquí -->

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="img/assets/ICONO.png" rel="icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="stylesFooter.css" rel="stylesheet">
    <link href="styles.css" rel="stylesheet">
    <title>ElectroShop</title>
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

    <!-- Detalle del Producto -->
    <?php if (isset($error_carrito)): ?>
        <div class="alert alert-danger" role="alert">
            <?php echo $error_carrito; ?>
        </div>
    <?php endif; ?>

    <?php if (isset($exito_carrito)): ?>
        <div class="alert alert-success" role="alert">
            <?php echo $exito_carrito; ?>
            <a href="carrito.php" class="alert-link">Ver carrito</a>
        </div>
    <?php endif; ?>

    <section class="product-detail py-5">
        <div class="container">
            <?php
            // Verificar que se recibió un ID de producto
            if (isset($_GET['id'])) {
                $id_producto = mysqli_real_escape_string($conn, $_GET['id']);

                // Consulta para obtener los datos del producto
                $query = "SELECT p.*, c.nombre_categoria 
                        FROM producto p 
                        LEFT JOIN categoria c ON p.id_categoria = c.id_categoria 
                        WHERE p.id_producto = '$id_producto' AND p.estado = 'activo'";

                $result = mysqli_query($conn, $query);

                if (mysqli_num_rows($result) > 0) {
                    $producto = mysqli_fetch_assoc($result);
                    $imagen_ruta = "img/productos/" . $producto['id_producto'] . "/imagen1.png";
            ?>

                    <div class="row">
                        <!-- Columna de la imagen -->
                        <div class="col-md-6">
                            <div class="product-image-container">
                                <img src="<?php echo $imagen_ruta; ?>" class="img-fluid product-main-image" alt="<?php echo $producto['nombre_producto']; ?>">
                            </div>
                        </div>

                        <!-- Columna de información del producto -->
                        <div class="col-md-6">
                            <h1 class="product-title"><?php echo $producto['nombre_producto']; ?></h1>

                            <div class="product-category mb-3">
                                <span class="text-muted">Categoría: <?php echo $producto['nombre_categoria']; ?></span>
                            </div>

                            <div class="product-price-container mb-4">
                                <div class="product-price">
                                    <span class="current-price">$<?php echo number_format($producto['precio'], 2); ?> MXN</span>
                                </div>
                            </div>

                            <div class="product-availability mb-3">
                                <span class="availability-label">Disponibles: </span>
                                <span class="availability-value"><?php echo $producto['stock']; ?></span>
                            </div>

                            <div class="product-description mb-4">
                                <?php
                                echo $producto['nombre_producto'];
                                ?>
                            </div>

                            <?php if ($producto['garantia'] > 0): ?>
                                <div class="product-warranty mb-4">
                                    <span class="warranty-label">Garantía: </span>
                                    <span class="warranty-value"><?php echo $producto['garantia']; ?> días</span>
                                </div>
                            <?php endif; ?>

                            <div class="product-sku mb-4">
                                <span class="sku-label">SKU: </span>
                                <span class="sku-value">PROD-<?php echo $producto['id_producto']; ?></span>
                            </div>

                            <form method="POST" action="" class="product-actions">
                                <!-- Campo oculto para el ID del producto (debes agregar esta variable) -->
                                <input type="hidden" name="producto_id" value="<?php echo $producto['id_producto']; ?>">

                                <div class="quantity-selector mb-3">
                                    <span class="quantity-label">Cantidad:</span>
                                    <div class="quantity-controls">
                                        <button type="button" class="btn btn-outline-secondary btn-sm quantity-btn" onclick="decrementQuantity()">-</button>
                                        <input type="number" id="quantity" name="cantidad" class="form-control quantity-input" value="1" min="1" max="<?php echo $producto['stock']; ?>">
                                        <button type="button" class="btn btn-outline-secondary btn-sm quantity-btn" onclick="incrementQuantity(<?php echo $producto['stock']; ?>)">+</button>
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-primary btn-lg add-to-cart-btn" <?php echo ($producto['stock'] <= 0) ? 'disabled' : ''; ?>>
                                    <i class="fas fa-shopping-cart me-2"></i>AGREGAR AL CARRITO
                                </button>
                            </form>
                        </div>
                    </div>

            <?php
                } else {
                    echo '<div class="alert alert-warning" role="alert">El producto no existe o no está disponible.</div>';
                }
            } else {
                echo '<div class="alert alert-danger" role="alert">No se especificó un producto para mostrar.</div>';
            }
            ?>
        </div>
    </section>
    <!-- Footer -->
<!--     <footer>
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
    </footer> -->
    <!-- Script para controlar la cantidad -->
    <script>
        function incrementQuantity(maxStock) {
            const quantityInput = document.getElementById('quantity');
            const currentValue = parseInt(quantityInput.value);
            if (currentValue < maxStock) {
                quantityInput.value = currentValue + 1;
            }
        }

        function decrementQuantity() {
            const quantityInput = document.getElementById('quantity');
            const currentValue = parseInt(quantityInput.value);
            if (currentValue > 1) {
                quantityInput.value = currentValue - 1;
            }
        }
    </script>

</body>

</html>