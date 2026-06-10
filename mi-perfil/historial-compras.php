<?php 
    include('../db.php');
    session_start();

    // Verificar si el usuario está autenticado
    if (!isset($_SESSION['id_cliente'])) {
        header('Location: ../iniciar-sesion.php');
        exit();
    }

    $id_cliente = $_SESSION['id_cliente'];

    // Obtener información del cliente
    $stmt = $conn->prepare('SELECT nombre_cliente, apellido_paterno FROM cliente WHERE id_cliente = ?');
    $stmt->bind_param('i', $id_cliente);
    $stmt->execute();
    $result = $stmt->get_result();
    $cliente = $result->fetch_assoc();
    $stmt->close();

    // Obtener historial de compras del cliente
    $query = "SELECT c.id_compra, c.fecha_compra, c.total, c.metodo_pago, 
              cl.nombre_cliente, cl.apellido_paterno, cl.apellido_materno 
              FROM compra c 
              JOIN cliente cl ON c.id_cliente = cl.id_cliente 
              WHERE c.id_cliente = ? 
              ORDER BY c.fecha_compra DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $id_cliente);
    $stmt->execute();
    $compras = $stmt->get_result();
    $stmt->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Historial de Compras | ElectroShop</title>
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
      <h1 class="mb-0">Historial de compras</h1>
    </div>
    
    <div class="row">
      <div class="col-md-9">
        <div class="account-section">
          <?php if ($compras->num_rows > 0): ?>
            <table class="order-history-table">
              <thead>
                <tr>
                  <th># Compra</th>
                  <th>Cliente</th>
                  <th>Método de pago</th>
                  <th>Total</th>
                  <th>Fecha</th>
                  <th>Acciones</th>
                </tr>
              </thead>
              <tbody>
                <?php while ($compra = $compras->fetch_assoc()): ?>
                  <tr>
                    <td class="order-number"><?php echo str_pad($compra['id_compra'], 4, '0', STR_PAD_LEFT); ?></td>
                    <td><?php echo $compra['nombre_cliente'] . ' ' . $compra['apellido_paterno']; ?></td>
                    <td class="payment-method"><?php echo $compra['metodo_pago']; ?></td>
                    <td class="order-total">$<?php echo number_format($compra['total'], 2); ?> MXN</td>
                    <td class="order-date"><?php echo date('d/m/Y', strtotime($compra['fecha_compra'])); ?></td>
                    <td>
                      <a href="detalle-compra.php?id=<?php echo $compra['id_compra']; ?>" class="order-action">Ver compra</a>
                    </td>
                  </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          <?php else: ?>
            <div class="no-orders">
              <i class="fas fa-shopping-bag fa-3x mb-3"></i>
              <h3>No tienes compras realizadas</h3>
              <p>Cuando realices compras, aparecerán aquí.</p>
              <a href="../index.php" class="btn btn-primary mt-3">Ir a comprar</a>
            </div>
          <?php endif; ?>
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
