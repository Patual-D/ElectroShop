<?php 
    include('../db.php');
    session_start();

    // Verificar si el usuario está autenticado
    if (!isset($_SESSION['id_cliente'])) {
        header('Location: ../iniciar-sesion.php');
        exit();
    }

    $id_cliente = $_SESSION['id_cliente'];

    // Verificar que se recibió un ID de compra
    if (!isset($_GET['id'])) {
        header('Location: historial-compras.php');
        exit();
    }

    $id_compra = (int)$_GET['id'];

    // Verificar que la compra pertenece al cliente actual
    $query = "SELECT c.*, cl.nombre_cliente, cl.apellido_paterno, cl.apellido_materno 
              FROM compra c 
              JOIN cliente cl ON c.id_cliente = cl.id_cliente 
              WHERE c.id_compra = ? AND c.id_cliente = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('ii', $id_compra, $id_cliente);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 0) {
        // La compra no existe o no pertenece al cliente
        header('Location: historial-compras.php');
        exit();
    }

    $compra = $result->fetch_assoc();
    $stmt->close();

    // Verificar si la compra ya está facturada
    $query = "SELECT COUNT(*) as facturada FROM factura f 
              JOIN factura_compra fc ON f.id_factura = fc.id_factura 
              WHERE fc.id_compra = ? AND f.tipo_factura = 'venta'";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $id_compra);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $compra_facturada = ($row['facturada'] > 0);
    $stmt->close();

    // Obtener los productos de la compra
    $query = "SELECT cp.id_producto, cp.cantidad, cp.precio_unitario, cp.devuelto,
              p.nombre_producto, p.garantia,
              fn_TieneGarantia(?, cp.id_producto) as tiene_garantia
              FROM compra_producto cp 
              JOIN producto p ON cp.id_producto = p.id_producto 
              WHERE cp.id_compra = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('ii', $id_compra, $id_compra);
    $stmt->execute();
    $productos = $stmt->get_result();
    $stmt->close();

    // Verificar si algún producto ha sido devuelto
    $query = "SELECT id_producto FROM devolucion WHERE id_compra = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $id_compra);
    $stmt->execute();
    $devoluciones = $stmt->get_result();
    $productos_devueltos = [];
    
    while ($devolucion = $devoluciones->fetch_assoc()) {
        $productos_devueltos[$devolucion['id_producto']] = true;
    }
    $stmt->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Detalle de Compra #<?php echo str_pad($compra['id_compra'], 4, '0', STR_PAD_LEFT); ?> | ElectroShop</title>
  <link href="../img/assets/ICONO.png" rel="icon">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="stylesHeader.css">
  <link rel="stylesheet" href="styles.css">
  <link rel="stylesheet" href="stylesDetComp.css">
</head>
<body class="bg-light">
  <header>
        <!-- Barra superior con logo, búsqueda e iconos -->
        <div class="header-top">
            <div class="container">
                <div class="row align-items-center">
                    <!-- Logo a la izquierda -->
                    <div class="col-md-3 d-flex align-items-center">
                        <a href="../index.php" class="logo-container">
                            <img src="../img/assets/LOGO_BLANCO.png" alt="ElectroShop" class="logo-image">
                        </a>
                    </div>

                    <!-- Barra de búsqueda en el centro -->
                    <div class="col-md-5">
                        <form class="d-flex mx-auto search-bar" action="../index.php" method="GET">
                            <input class="form-control me-2" type="search" name="q" placeholder="Buscar productos..." aria-label="Search"
                                value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>">
                            <button class="btn btn-outline-light" type="submit">
                                <i class="fas fa-search"></i>
                            </button>
                        </form>
                    </div>
                    <!-- Iconos a la derecha -->
                    <div class="col-md-4 d-flex justify-content-end header-icons">
                        <a href="<?php echo isset($_SESSION['id_cliente']) ? 'index.php' : '../iniciar-sesion.php'; ?>" title="Mi Perfil">
                            <i class="fas fa-user"></i>
                        </a>
                        <a href="../carrito.php" title="Carrito de Compras">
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
                        <a href="../servicios.php" class="btn services-btn">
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
                        <a class="nav-link" href="../index.php?id_categoria=1&nombre_categoria=Computadoras<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Computadoras</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php?id_categoria=2&nombre_categoria=Laptops<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Laptops</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php?id_categoria=3&nombre_categoria=Tablets<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Tablets</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php?id_categoria=4&nombre_categoria=Smartphones<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Smartphones</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php?id_categoria=5&nombre_categoria=Monitores<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Monitores</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php?id_categoria=6&nombre_categoria=Audio<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Audio</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php?id_categoria=7&nombre_categoria=Periféricos<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Periféricos</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php?id_categoria=8&nombre_categoria=Componentes<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Componentes</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php?id_categoria=9&nombre_categoria=Accesorios<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Accesorios</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php?id_categoria=10&nombre_categoria=Otros<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Otros</a>
                    </li>
                </ul>
            </div>
        </nav>
    </header>
  <div class="account-container">
    <div class="account-header">
      <h1 class="mb-0">Detalle de compra</h1>
      <a href="historial-compras.php" class="btn btn-outline-secondary btn-sm">
        <i class="fas fa-arrow-left me-1"></i> Volver al historial
      </a>
    </div>
    
    <div class="row">
      <div class="col-md-9">
        <div class="order-detail-container">
          <div class="order-header">
            <div>
              <div class="order-number"># Compra: <?php echo str_pad($compra['id_compra'], 4, '0', STR_PAD_LEFT); ?></div>
              <div class="order-status">Método de pago: <?php echo $compra['metodo_pago']; ?></div>
            </div>
          </div>
          
          <div class="order-info-grid">
            <div class="order-info-item">
              <div class="order-info-label">Fecha</div>
              <div class="order-info-value"><?php echo date('d/m/Y', strtotime($compra['fecha_compra'])); ?></div>
            </div>
            
            <div class="order-info-item">
              <div class="order-info-label">Cliente</div>
              <div class="order-info-value">
                <?php echo $compra['nombre_cliente'] . ' ' . $compra['apellido_paterno'] . ' ' . $compra['apellido_materno']; ?>
              </div>
            </div>
            
            <div class="order-info-item">
              <div class="order-info-label">Total de productos</div>
              <div class="order-info-value">$<?php echo number_format($compra['total'], 2); ?></div>
            </div>
          </div>
          
          <div class="order-products">
            <h3 class="order-products-title">Productos comprados</h3>
            
            <?php while ($producto = $productos->fetch_assoc()): ?>
              <div class="product-item">
                <img src="../img/productos/<?php echo $producto['id_producto']; ?>/imagen1.png" alt="<?php echo $producto['nombre_producto']; ?>" class="product-image">
                
                <div class="product-details">
                  <div class="product-name"><?php echo $producto['nombre_producto']; ?></div>
                  
                  <div class="product-meta">
                    <div>Cantidad: <?php echo $producto['cantidad']; ?></div>
                    
                    <?php if ($producto['tiene_garantia']): ?>
                      <div class="warranty-badge active">Con garantía</div>
                      
                      <?php if (isset($productos_devueltos[$producto['id_producto']])): ?>
                        <div class="returned-badge">Producto devuelto</div>
                      <?php else: ?>
                        <a href="devolver-producto.php?compra=<?php echo $id_compra; ?>&producto=<?php echo $producto['id_producto']; ?>" class="return-link">
                          Devolver producto
                        </a>
                      <?php endif; ?>
                      
                    <?php else: ?>
                      <div class="warranty-badge inactive">Sin garantía</div>
                    <?php endif; ?>
                  </div>
                </div>
                
                <div class="product-price">
                  <div class="product-unit-price">
                    Precio unitario: $<?php echo number_format($producto['precio_unitario'], 2); ?>
                  </div>
                  <div class="product-total-price">
                    Total: $<?php echo number_format($producto['precio_unitario'] * $producto['cantidad'], 2); ?>
                  </div>
                </div>
              </div>
            <?php endwhile; ?>
            
            <div class="order-total">
              <div class="order-total-label">TOTAL DEL PEDIDO:</div>
              <div class="order-total-value">$<?php echo number_format($compra['total'], 2); ?></div>
            </div>
            
            <?php if ($compra_facturada): ?>
              <div class="invoice-status">
                <i class="fas fa-file-invoice me-2"></i> Compra facturada
              </div>
            <?php else: ?>
              <a href="facturar-compras.php" class="btn btn-primary invoice-button">
                <i class="fas fa-file-invoice me-2"></i> Facturar compra
              </a>
            <?php endif; ?>
          </div>
        </div>
      </div>
      
      <div class="col-md-3">
        <div class="account-menu">
          <a href="index.php" class="account-menu-item">
            <span class="account-menu-icon"><i class="fas fa-user"></i></span>
            Mi cuenta
          </a>
          <a href="historial-compras.php" class="account-menu-item active">
            <span class="account-menu-icon"><i class="fas fa-history"></i></span>
            Historial de compras
          </a>
          <a href="facturar-compras.php" class="account-menu-item">
            <span class="account-menu-icon"><i class="fas fa-file-invoice"></i></span>
            Facturar compras
          </a>
          <a href="servicios-contratados.php" class="account-menu-item">
            <span class="account-menu-icon"><i class="fas fa-tools"></i></span>
            Servicios contratados
          </a>
          <a href="editar.php" class="account-menu-item">
            <span class="account-menu-icon"><i class="fas fa-user-edit"></i></span>
            Editar perfil
          </a>
          <a href="cerrar-sesion.php" class="account-menu-item">
            <span class="account-menu-icon"><i class="fas fa-sign-out-alt"></i></span>
            Cerrar sesión
          </a>
        </div>
      </div>
    </div>
  </div>
  

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
