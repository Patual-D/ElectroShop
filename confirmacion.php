<?php
    include("db.php");
    session_start();

    // Verificar si el usuario está autenticado
    if (!isset($_SESSION['id_cliente'])) {
        header("Location: login.php");
        exit();
    }

    $id_cliente = $_SESSION['id_cliente'];

    // Verificar que se recibió un ID de compra
    if (!isset($_GET['id'])) {
        header("Location: index.php");
        exit();
    }

    $id_compra = $_GET['id'];

    // Verificar que la compra pertenece al cliente actual
    $query = "SELECT c.*, cl.nombre_cliente, cl.apellido_paterno, cl.apellido_materno, cl.correo_electronico, cl.telefono 
              FROM compra c 
              JOIN cliente cl ON c.id_cliente = cl.id_cliente 
              WHERE c.id_compra = ? AND c.id_cliente = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $id_compra, $id_cliente);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 0) {
        // La compra no existe o no pertenece al cliente
        header("Location: index.php");
        exit();
    }

    $compra = $result->fetch_assoc();

    // Obtener los productos de la compra
    $query = "SELECT cp.id_producto, cp.cantidad, cp.precio_unitario, p.nombre_producto 
              FROM compra_producto cp 
              JOIN producto p ON cp.id_producto = p.id_producto 
              WHERE cp.id_compra = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id_compra);
    $stmt->execute();
    $productos = $stmt->get_result();

    // Verificar si se generó factura
    $query = "SELECT f.* FROM factura f 
              JOIN factura_compra fc ON f.id_factura = fc.id_factura 
              WHERE fc.id_compra = ? AND f.tipo_factura = 'venta'";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id_compra);
    $stmt->execute();
    $result_factura = $stmt->get_result();
    $tiene_factura = ($result_factura->num_rows > 0);
    
    if ($tiene_factura) {
        $factura = $result_factura->fetch_assoc();
    }
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmación de Compra - ElectroShop</title>
    <link href="img/assets/ICONO.png" rel="icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="stylesFooter.css" rel="stylesheet">
    <link href="confirmacionStyles.css" rel="stylesheet">
</head>
<body class="bg-light">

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

    <div class="confirmation-container">
        <div class="confirmation-header">
            <div class="confirmation-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h1 class="confirmation-title">¡Compra realizada con éxito!</h1>
            <p class="confirmation-subtitle">Gracias por tu compra. Hemos enviado un correo electrónico con los detalles de tu pedido.</p>
        </div>

        <div class="order-details">
            <h2 class="section-title">Detalles del pedido</h2>
            
            <div class="detail-row">
                <span class="detail-label">Número de pedido:</span>
                <span class="detail-value">#<?php echo str_pad($compra['id_compra'], 6, '0', STR_PAD_LEFT); ?></span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Fecha de compra:</span>
                <span class="detail-value"><?php echo date('d/m/Y', strtotime($compra['fecha_compra'])); ?></span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Método de pago:</span>
                <span class="detail-value"><?php echo $compra['metodo_pago']; ?></span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Cliente:</span>
                <span class="detail-value"><?php echo $compra['nombre_cliente'] . ' ' . $compra['apellido_paterno'] . ' ' . $compra['apellido_materno']; ?></span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Correo electrónico:</span>
                <span class="detail-value"><?php echo $compra['correo_electronico']; ?></span>
            </div>
            
            <?php if (!empty($compra['telefono'])): ?>
            <div class="detail-row">
                <span class="detail-label">Teléfono:</span>
                <span class="detail-value"><?php echo $compra['telefono']; ?></span>
            </div>
            <?php endif; ?>
            
            <?php if ($tiene_factura): ?>
            <div class="invoice-details">
                <h3 class="mb-3">Información de facturación</h3>
                
                <div class="detail-row">
                    <span class="detail-label">Número de factura:</span>
                    <span class="detail-value">#FAC-<?php echo str_pad($factura['id_factura'], 6, '0', STR_PAD_LEFT); ?></span>
                </div>
                
                <div class="detail-row">
                    <span class="detail-label">Fecha de factura:</span>
                    <span class="detail-value"><?php echo date('d/m/Y', strtotime($factura['fecha_factura'])); ?></span>
                </div>
                
                <?php
                // Obtener información fiscal del cliente
                $query = "SELECT rfc, razon_social, domicilio FROM cliente WHERE id_cliente = ?";
                $stmt = $conn->prepare($query);
                $stmt->bind_param("i", $id_cliente);
                $stmt->execute();
                $result = $stmt->get_result();
                $info_fiscal = $result->fetch_assoc();
                ?>
                
                <div class="detail-row">
                    <span class="detail-label">RFC:</span>
                    <span class="detail-value"><?php echo $info_fiscal['rfc']; ?></span>
                </div>
                
                <div class="detail-row">
                    <span class="detail-label">Razón Social:</span>
                    <span class="detail-value"><?php echo $info_fiscal['razon_social']; ?></span>
                </div>
                
                <div class="detail-row">
                    <span class="detail-label">Domicilio Fiscal:</span>
                    <span class="detail-value"><?php echo $info_fiscal['domicilio']; ?></span>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="products-list">
                <h3 class="mb-3">Productos comprados</h3>
                
                <?php 
                $subtotal = 0;
                while ($producto = $productos->fetch_assoc()): 
                    $total_producto = $producto['precio_unitario'] * $producto['cantidad'];
                    $subtotal += $total_producto;
                ?>
                <div class="product-item">
                    <img src="img/productos/<?php echo $producto['id_producto']; ?>/imagen1.png" alt="<?php echo $producto['nombre_producto']; ?>" class="product-image">
                    <div class="product-details">
                        <div class="product-name"><?php echo $producto['nombre_producto']; ?></div>
                        <div class="product-price">$<?php echo number_format($producto['precio_unitario'], 2); ?></div>
                    </div>
                    <div class="product-quantity">
                        <?php echo $producto['cantidad']; ?> unidad(es)
                    </div>
                    <div class="product-total">
                        $<?php echo number_format($total_producto, 2); ?>
                    </div>
                </div>
                <?php endwhile; ?>
                
                <div class="order-summary">
                    <div class="summary-row">
                        <span>Subtotal:</span>
                        <span>$<?php echo number_format($subtotal, 2); ?></span>
                    </div>
                    
                    <div class="summary-row summary-total">
                        <span>Total:</span>
                        <span>$<?php echo number_format($compra['total'], 2); ?></span>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="action-buttons">
            <a href="index.php" class="btn btn-primary action-button">
                <i class="fas fa-home me-2"></i>Volver a la tienda
            </a>
            <a href="mi-perfil/historial-compras.php" class="btn btn-outline-secondary action-button">
                <i class="fas fa-shopping-bag me-2"></i>Ver mis compras
            </a>
        </div>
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
</body>
</html>
