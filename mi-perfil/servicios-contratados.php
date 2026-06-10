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
    $stmt = $conn->prepare('SELECT * FROM cliente WHERE id_cliente = ?');
    $stmt->bind_param('i', $id_cliente);
    $stmt->execute();
    $result = $stmt->get_result();
    $cliente = $result->fetch_assoc();
    $stmt->close();

    // Mensaje de éxito o error
    $mensaje = '';
    $tipo_mensaje = '';

    // Procesar cancelación de servicio
    if (isset($_POST['cancelar_servicio']) && isset($_POST['id_servicio'])) {
        $id_servicio = (int)$_POST['id_servicio'];
        
        // Verificar que el servicio pertenece al cliente y está en estado pendiente
        $query = "SELECT id_servicio FROM servicio 
                  WHERE id_servicio = ? AND id_cliente = ? AND estado_servicio = 'pendiente'";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('ii', $id_servicio, $id_cliente);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            // Actualizar el estado del servicio a cancelado
            $query = "UPDATE servicio SET estado_servicio = 'cancelado' WHERE id_servicio = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param('i', $id_servicio);
            
            if ($stmt->execute()) {
                $mensaje = "El servicio #" . str_pad($id_servicio, 6, '0', STR_PAD_LEFT) . " ha sido cancelado correctamente.";
                $tipo_mensaje = "success";
            } else {
                $mensaje = "Error al cancelar el servicio: " . $conn->error;
                $tipo_mensaje = "danger";
            }
        } else {
            $mensaje = "No se puede cancelar el servicio. Verifica que el servicio esté pendiente y te pertenezca.";
            $tipo_mensaje = "warning";
        }
    }

    // Obtener los servicios contratados por el cliente
    $query = "SELECT s.id_servicio, s.fecha_inicio, s.fecha_termino, s.estado_servicio, s.descripcion,
              ts.nombre_servicio, ts.costo,
              CONCAT(e.nombre_empleado, ' ', e.apellido_paterno) as nombre_empleado,
              e.correo_electronico as correo_empleado
              FROM servicio s
              JOIN tipo_servicio ts ON s.id_tipo_servicio = ts.id_tipo_servicio
              LEFT JOIN empleado e ON s.id_empleado = e.id_empleado
              WHERE s.id_cliente = ?
              ORDER BY s.fecha_inicio DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $id_cliente);
    $stmt->execute();
    $servicios = $stmt->get_result();
    $stmt->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mis Servicios Contratados | ElectroShop</title>
  <link href="../img/assets/ICONO.png" rel="icon">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="stylesHeader.css">
  <link rel="stylesheet" href="styles.css">
  <link rel="stylesheet" href="stylesServicios.css">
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
      <h1 class="mb-0">Mis Servicios Contratados</h1>
    </div>
    
    <div class="row">
      <div class="col-md-9">
        <?php if (!empty($mensaje)): ?>
          <div class="alert alert-<?php echo $tipo_mensaje; ?>" role="alert">
            <?php echo $mensaje; ?>
          </div>
        <?php endif; ?>
        
        <div class="services-container">
          <div class="services-header">
            <h2 class="services-title">Historial de servicios</h2>
            <a href="../servicios.php" class="btn btn-primary btn-sm">
              <i class="fas fa-plus me-1"></i> Contratar nuevo servicio
            </a>
          </div>
          
          <?php if ($servicios->num_rows > 0): ?>
            <div class="services-list">
              <?php while ($servicio = $servicios->fetch_assoc()): 
                // Determinar la clase CSS según el estado del servicio
                $statusClass = '';
                $statusText = '';
                
                switch ($servicio['estado_servicio']) {
                  case 'pendiente':
                    $statusClass = 'pending';
                    $statusText = 'Pendiente';
                    break;
                  case 'en_proceso':
                    $statusClass = 'in-progress';
                    $statusText = 'En proceso';
                    break;
                  case 'concluido':
                    $statusClass = 'completed';
                    $statusText = 'Concluido';
                    break;
                  case 'cancelado':
                    $statusClass = 'cancelled';
                    $statusText = 'Cancelado';
                    break;
                }
              ?>
                <div class="service-card <?php echo $statusClass; ?>">
                  <div class="service-header">
                    <div>
                      <div class="service-name"><?php echo htmlspecialchars($servicio['nombre_servicio']); ?></div>
                      <div class="service-id">Servicio #<?php echo str_pad($servicio['id_servicio'], 6, '0', STR_PAD_LEFT); ?></div>
                    </div>
                    <span class="service-status <?php echo $statusClass; ?>"><?php echo $statusText; ?></span>
                  </div>
                  
                  <div class="service-details">
                    <div class="service-detail-item">
                      <div class="service-detail-label">Fecha de solicitud</div>
                      <div class="service-detail-value service-date">
                        <?php echo date('d/m/Y', strtotime($servicio['fecha_inicio'])); ?>
                      </div>
                    </div>
                    
                    <?php if ($servicio['fecha_termino']): ?>
                    <div class="service-detail-item">
                      <div class="service-detail-label">Fecha de conclusión</div>
                      <div class="service-detail-value service-date">
                        <?php echo date('d/m/Y', strtotime($servicio['fecha_termino'])); ?>
                      </div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="service-detail-item">
                      <div class="service-detail-label">Costo</div>
                      <div class="service-detail-value <?php echo $servicio['costo'] > 0 ? 'service-price' : 'service-price free'; ?>">
                        <?php echo $servicio['costo'] > 0 ? '$' . number_format($servicio['costo'], 2) : 'Gratis'; ?>
                      </div>
                    </div>
                  </div>
                  
                  <?php if ($servicio['descripcion']): ?>
                  <div class="service-description">
                    <div class="service-description-label">Descripción del servicio</div>
                    <div class="service-description-text"><?php echo nl2br(htmlspecialchars($servicio['descripcion'])); ?></div>
                  </div>
                  <?php endif; ?>
                  
                  <?php if ($servicio['nombre_empleado']): ?>
                  <div class="employee-info">
                    <div class="employee-avatar">
                      <i class="fas fa-user-tie"></i>
                    </div>
                    <div class="employee-details">
                      <div class="employee-name">Técnico asignado: <?php echo htmlspecialchars($servicio['nombre_empleado']); ?></div>
                      <div class="employee-contact">
                        <i class="fas fa-envelope me-1"></i> <?php echo htmlspecialchars($servicio['correo_empleado']); ?>
                      </div>
                    </div>
                  </div>
                  <?php endif; ?>
                  
                  <?php if ($servicio['estado_servicio'] === 'pendiente'): ?>
                  <div class="service-actions">
                    <form method="POST" action="" onsubmit="return confirm('¿Estás seguro de que deseas cancelar este servicio?');">
                      <input type="hidden" name="id_servicio" value="<?php echo $servicio['id_servicio']; ?>">
                      <button type="submit" name="cancelar_servicio" class="btn btn-danger service-button">
                        <i class="fas fa-times me-1"></i> Cancelar servicio
                      </button>
                    </form>
                  </div>
                  <?php endif; ?>
                </div>
              <?php endwhile; ?>
            </div>
          <?php else: ?>
            <div class="no-services">
              <div class="no-services-icon">
                <i class="fas fa-tools"></i>
              </div>
              <h3 class="no-services-title">No tienes servicios contratados</h3>
              <p class="no-services-text">Contrata un servicio técnico para mantener tus dispositivos en óptimas condiciones.</p>
              <a href="../servicios.php" class="btn btn-primary">Ver servicios disponibles</a>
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
          <a href="historial-compras.php" class="account-menu-item">
            <span class="account-menu-icon"><i class="fas fa-history"></i></span>
            Historial de compras
          </a>
          <a href="facturar-compras.php" class="account-menu-item">
            <span class="account-menu-icon"><i class="fas fa-file-invoice"></i></span>
            Facturar compras
          </a>
          <a href="servicios-contratados.php" class="account-menu-item active">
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
