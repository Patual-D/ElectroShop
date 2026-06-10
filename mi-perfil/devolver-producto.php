<?php 
    include('../db.php');
    session_start();

    // Verificar si el usuario está autenticado
    if (!isset($_SESSION['id_cliente'])) {
        header('Location: ../iniciar-sesion.php');
        exit();
    }

    $id_cliente = $_SESSION['id_cliente'];

    // Verificar que se recibieron los parámetros necesarios
    if (!isset($_GET['compra']) || !isset($_GET['producto'])) {
        header('Location: historial-compras.php');
        exit();
    }

    $id_compra = (int)$_GET['compra'];
    $id_producto = (int)$_GET['producto'];

    // Verificar que la compra pertenece al cliente actual y el producto está en esa compra
    $query = "SELECT c.id_compra, c.fecha_compra, c.metodo_pago, 
              cp.cantidad, cp.precio_unitario, cp.devuelto,
              p.nombre_producto, p.garantia,
              fn_TieneGarantia(c.id_compra, p.id_producto) as tiene_garantia
              FROM compra c 
              JOIN compra_producto cp ON c.id_compra = cp.id_compra
              JOIN producto p ON cp.id_producto = p.id_producto
              WHERE c.id_compra = ? AND cp.id_producto = ? AND c.id_cliente = ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param('iii', $id_compra, $id_producto, $id_cliente);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 0) {
        // La compra o el producto no existen o no pertenecen al cliente
        header('Location: historial-compras.php');
        exit();
    }

    $producto = $result->fetch_assoc();
    $stmt->close();

    // Verificar si el producto ya fue devuelto
    $query = "SELECT COUNT(*) as devuelto FROM devolucion 
              WHERE id_compra = ? AND id_producto = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('ii', $id_compra, $id_producto);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    if ($row['devuelto'] > 0) {
        // El producto ya fue devuelto, redirigir
        header('Location: detalle-compra.php?id=' . $id_compra);
        exit();
    }

    // Verificar si el producto aún tiene garantía
    if (!$producto['tiene_garantia']) {
        // El producto ya no tiene garantía, redirigir
        header('Location: detalle-compra.php?id=' . $id_compra);
        exit();
    }

    $error = '';
    $success = '';

    // Procesar el formulario de devolución
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $motivo = trim($_POST['motivo']);
        
        if (empty($motivo)) {
            $error = 'Por favor, indique el motivo de la devolución.';
        } else {
            // Iniciar transacción
            $conn->begin_transaction();
            
            try {
                // Registrar la devolución
                $query = "INSERT INTO devolucion (id_compra, id_producto, fecha_devolucion, motivo, con_garantia) 
                          VALUES (?, ?, CURRENT_DATE, ?, TRUE)";
                $stmt = $conn->prepare($query);
                $stmt->bind_param('iis', $id_compra, $id_producto, $motivo);
                $stmt->execute();
                
                // Marcar el producto como devuelto en la tabla compra_producto
                $query = "UPDATE compra_producto SET devuelto = TRUE 
                          WHERE id_compra = ? AND id_producto = ?";
                $stmt = $conn->prepare($query);
                $stmt->bind_param('ii', $id_compra, $id_producto);
                $stmt->execute();
                
                // Confirmar la transacción
                $conn->commit();
                
                $success = 'La devolución se ha registrado correctamente. El producto será añadido al inventario.';
            } catch (Exception $e) {
                // Revertir la transacción en caso de error
                $conn->rollback();
                $error = 'Error al procesar la devolución: ' . $e->getMessage();
            }
        }
    }
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Devolver Producto | ElectroShop</title>
  <link href="../img/assets/ICONO.png" rel="icon">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="stylesHeader.css">
  <link rel="stylesheet" href="styles.css">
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
      <h1 class="mb-0">Devolver producto</h1>
      <a href="detalle-compra.php?id=<?php echo $id_compra; ?>" class="btn btn-outline-secondary btn-sm">
        <i class="fas fa-arrow-left me-1"></i> Volver a la compra
      </a>
    </div>
    
    <div class="row">
      <div class="col-md-9">
        <?php if (!empty($success)): ?>
          <div class="return-container">
            <div class="success-message">
              <div class="success-icon">
                <i class="fas fa-check-circle"></i>
              </div>
              <h3>¡Devolución registrada!</h3>
              <p><?php echo $success; ?></p>
              <div class="mt-4">
                <a href="detalle-compra.php?id=<?php echo $id_compra; ?>" class="btn btn-primary">
                  Ver detalles de la compra
                </a>
                <a href="historial-compras.php" class="btn btn-outline-secondary ms-2">
                  Volver al historial
                </a>
              </div>
            </div>
          </div>
        <?php else: ?>
          <div class="return-container">
            <div class="return-header">
              <div class="return-title">Solicitud de devolución</div>
              <div class="return-subtitle">Compra #<?php echo str_pad($id_compra, 4, '0', STR_PAD_LEFT); ?> - Fecha: <?php echo date('d/m/Y', strtotime($producto['fecha_compra'])); ?></div>
            </div>
            
            <?php if (!empty($error)): ?>
              <div class="alert alert-danger" role="alert">
                <?php echo $error; ?>
              </div>
            <?php endif; ?>
            
            <div class="product-summary">
              <img src="../img/productos/<?php echo $id_producto; ?>/imagen1.png" alt="<?php echo $producto['nombre_producto']; ?>" class="product-image">
              
              <div class="product-details">
                <div class="product-name"><?php echo $producto['nombre_producto']; ?></div>
                <div class="product-meta">
                  <div>Cantidad: <?php echo $producto['cantidad']; ?></div>
                  <div>Precio unitario: $<?php echo number_format($producto['precio_unitario'], 2); ?></div>
                </div>
              </div>
              
              <div class="product-price">
                <div class="product-total-price">
                  Total: $<?php echo number_format($producto['precio_unitario'] * $producto['cantidad'], 2); ?>
                </div>
              </div>
            </div>
            
            <div class="warranty-info">
              <div class="warranty-title">
                <i class="fas fa-shield-alt me-2"></i> Información de garantía
              </div>
              <p class="mb-0">
                Este producto cuenta con una garantía de <?php echo $producto['garantia']; ?> días a partir de la fecha de compra.
                La garantía es válida hasta el <?php echo date('d/m/Y', strtotime($producto['fecha_compra'] . ' + ' . $producto['garantia'] . ' days')); ?>.
              </p>
            </div>
            
            <div class="return-form-container">
              <h4 class="mb-4">Formulario de devolución</h4>
              
              <form method="POST" action="">
                <div class="mb-4">
                  <label for="motivo" class="form-label">Motivo de la devolución</label>
                  <textarea class="form-control" id="motivo" name="motivo" rows="5" required></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary">
                  <i class="fas fa-undo me-2"></i> Solicitar devolución
                </button>
              </form>
            </div>
          </div>
        <?php endif; ?>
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
