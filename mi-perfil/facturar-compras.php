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

    // Verificar si el cliente tiene la información fiscal necesaria
    $info_fiscal_completa = !empty($cliente['rfc']) && !empty($cliente['razon_social']) && !empty($cliente['domicilio']);

    // Mensaje de éxito o error
    $mensaje = '';
    $tipo_mensaje = '';

    // Procesar la facturación si se envió el formulario
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['compras']) && is_array($_POST['compras'])) {
        // Verificar que el cliente tenga información fiscal completa
        if (!$info_fiscal_completa) {
            $mensaje = 'No se puede facturar sin información fiscal completa. Por favor, completa tu RFC, Razón Social y Domicilio Fiscal.';
            $tipo_mensaje = 'danger';
        } else {
            // Obtener los IDs de las compras seleccionadas
            $compras_ids = array_map('intval', $_POST['compras']);
            
            if (empty($compras_ids)) {
                $mensaje = 'No se seleccionaron compras para facturar.';
                $tipo_mensaje = 'warning';
            } else {
                // Iniciar transacción
                $conn->begin_transaction();
                
                try {
                    // Calcular el total de las compras seleccionadas
                    $placeholders = implode(',', array_fill(0, count($compras_ids), '?'));
                    $query = "SELECT SUM(total) as total_factura FROM compra WHERE id_compra IN ($placeholders) AND id_cliente = ?";
                    
                    $stmt = $conn->prepare($query);
                    $tipos = str_repeat('i', count($compras_ids)) . 'i';
                    $params = array_merge($compras_ids, [$id_cliente]);
                    $stmt->bind_param($tipos, ...$params);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $row = $result->fetch_assoc();
                    $total_factura = $row['total_factura'];
                    $stmt->close();
                    
                    // Verificar que todas las compras pertenezcan al cliente y no estén facturadas
                    $query = "SELECT COUNT(*) as count FROM compra c 
                              WHERE c.id_compra IN ($placeholders) 
                              AND (c.id_cliente != ? OR EXISTS (
                                  SELECT 1 FROM factura_compra fc 
                                  JOIN factura f ON fc.id_factura = f.id_factura 
                                  WHERE fc.id_compra = c.id_compra AND f.tipo_factura = 'venta'
                              ))";
                    
                    $stmt = $conn->prepare($query);
                    $stmt->bind_param($tipos, ...$params);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $row = $result->fetch_assoc();
                    
                    if ($row['count'] > 0) {
                        throw new Exception('Algunas de las compras seleccionadas no son válidas para facturar.');
                    }
                    
                    // Obtener el método de pago de la primera compra (para simplificar)
                    $query = "SELECT metodo_pago FROM compra WHERE id_compra = ? LIMIT 1";
                    $stmt = $conn->prepare($query);
                    $stmt->bind_param('i', $compras_ids[0]);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $row = $result->fetch_assoc();
                    $metodo_pago = $row['metodo_pago'];
                    $stmt->close();
                    
                    // Crear la factura
                    $query = "INSERT INTO factura (tipo_factura, id_cliente, fecha_factura, metodo_pago, total) 
                              VALUES ('venta', ?, CURRENT_DATE, ?, ?)";
                    $stmt = $conn->prepare($query);
                    $stmt->bind_param('isd', $id_cliente, $metodo_pago, $total_factura);
                    $stmt->execute();
                    $id_factura = $conn->insert_id;
                    $stmt->close();
                    
                    // Relacionar la factura con cada compra
                    $query = "INSERT INTO factura_compra (id_factura, id_compra) VALUES (?, ?)";
                    $stmt = $conn->prepare($query);
                    
                    foreach ($compras_ids as $id_compra) {
                        $stmt->bind_param('ii', $id_factura, $id_compra);
                        $stmt->execute();
                    }
                    $stmt->close();
                    
                    // Confirmar la transacción
                    $conn->commit();
                    
                    $mensaje = 'Factura generada correctamente con el número: ' . str_pad($id_factura, 4, '0', STR_PAD_LEFT);
                    $tipo_mensaje = 'success';
                    
                } catch (Exception $e) {
                    // Revertir la transacción en caso de error
                    $conn->rollback();
                    $mensaje = 'Error al generar la factura: ' . $e->getMessage();
                    $tipo_mensaje = 'danger';
                }
            }
        }
    }

    // Obtener compras no facturadas del cliente
    $query = "SELECT c.id_compra, c.fecha_compra, c.total, c.metodo_pago
              FROM compra c 
              WHERE c.id_cliente = ? 
              AND NOT EXISTS (
                  SELECT 1 FROM factura_compra fc 
                  JOIN factura f ON fc.id_factura = f.id_factura 
                  WHERE fc.id_compra = c.id_compra AND f.tipo_factura = 'venta'
              )
              ORDER BY c.fecha_compra DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $id_cliente);
    $stmt->execute();
    $compras_no_facturadas = $stmt->get_result();
    $stmt->close();

    // Obtener compras ya facturadas del cliente
    $query = "SELECT c.id_compra, c.fecha_compra, c.total, c.metodo_pago,
              f.id_factura, f.fecha_factura
              FROM compra c 
              JOIN factura_compra fc ON c.id_compra = fc.id_compra
              JOIN factura f ON fc.id_factura = f.id_factura
              WHERE c.id_cliente = ? AND f.tipo_factura = 'venta'
              ORDER BY f.fecha_factura DESC, c.fecha_compra DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $id_cliente);
    $stmt->execute();
    $compras_facturadas = $stmt->get_result();
    $stmt->close();

    // Agrupar compras facturadas por factura
    $facturas = [];
    while ($compra = $compras_facturadas->fetch_assoc()) {
        $id_factura = $compra['id_factura'];
        if (!isset($facturas[$id_factura])) {
            $facturas[$id_factura] = [
                'id_factura' => $id_factura,
                'fecha_factura' => $compra['fecha_factura'],
                'compras' => [],
                'total' => 0
            ];
        }
        $facturas[$id_factura]['compras'][] = $compra;
        $facturas[$id_factura]['total'] += $compra['total'];
    }
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Facturar Compras | ElectroShop</title>
  <link href="../img/assets/ICONO.png" rel="icon">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="stylesHeader.css">
  <link rel="stylesheet" href="styles.css">
  <link rel="stylesheet" href="stylesFactComp.css">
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
      <h1 class="mb-0">Facturar compras</h1>
    </div>
    
    <div class="row">
      <div class="col-md-9">
        <?php if (!empty($mensaje)): ?>
          <div class="alert alert-<?php echo $tipo_mensaje; ?>" role="alert">
            <?php echo $mensaje; ?>
          </div>
        <?php endif; ?>
        
        <?php if (!$info_fiscal_completa): ?>
          <div class="alert alert-warning fiscal-info-alert" role="alert">
            <h5><i class="fas fa-exclamation-triangle me-2"></i> Información fiscal incompleta</h5>
            <p>Para poder facturar tus compras, necesitas completar tu información fiscal (RFC, Razón Social y Domicilio Fiscal).</p>
            <a href="editar.php#info_fisc" class="btn btn-warning btn-sm mt-2">Completar información fiscal</a>
          </div>
        <?php endif; ?>
        
        <ul class="nav nav-tabs" id="invoiceTab" role="tablist">
          <li class="nav-item" role="presentation">
            <button class="nav-link active" id="pending-tab" data-bs-toggle="tab" data-bs-target="#pending" type="button" role="tab" aria-controls="pending" aria-selected="true">
              Compras por facturar
            </button>
          </li>
          <li class="nav-item" role="presentation">
            <button class="nav-link" id="invoiced-tab" data-bs-toggle="tab" data-bs-target="#invoiced" type="button" role="tab" aria-controls="invoiced" aria-selected="false">
              Compras facturadas
            </button>
          </li>
        </ul>
        
        <div class="tab-content" id="invoiceTabContent">
          <!-- Pestaña de compras por facturar -->
          <div class="tab-pane fade show active" id="pending" role="tabpanel" aria-labelledby="pending-tab">
            <div class="invoice-container">
              <div class="invoice-header">
                <div class="invoice-title">Selecciona las compras que deseas facturar</div>
                <div class="invoice-subtitle">Puedes facturar una o varias compras juntas</div>
              </div>
              
              <?php if ($compras_no_facturadas->num_rows > 0): ?>
                <form method="POST" action="">
                  <table class="order-table">
                    <thead>
                      <tr>
                        <th width="5%">
                          <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="selectAll">
                          </div>
                        </th>
                        <th width="15%"># Compra</th>
                        <th width="20%">Fecha</th>
                        <th width="30%">Método de pago</th>
                        <th width="20%">Total</th>
                        <th width="10%">Acciones</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php 
                      $total_seleccionado = 0;
                      while ($compra = $compras_no_facturadas->fetch_assoc()): 
                      ?>
                        <tr>
                          <td>
                            <div class="form-check">
                              <input class="form-check-input order-checkbox" type="checkbox" name="compras[]" value="<?php echo $compra['id_compra']; ?>" data-total="<?php echo $compra['total']; ?>">
                            </div>
                          </td>
                          <td class="order-number"><?php echo str_pad($compra['id_compra'], 4, '0', STR_PAD_LEFT); ?></td>
                          <td class="order-date"><?php echo date('d/m/Y', strtotime($compra['fecha_compra'])); ?></td>
                          <td><?php echo $compra['metodo_pago']; ?></td>
                          <td class="order-total">$<?php echo number_format($compra['total'], 2); ?></td>
                          <td>
                            <a href="detalle-compra.php?id=<?php echo $compra['id_compra']; ?>" class="btn btn-sm btn-outline-primary">
                              Ver
                            </a>
                          </td>
                        </tr>
                      <?php endwhile; ?>
                    </tbody>
                  </table>
                  
                  <div class="invoice-actions">
                    <div class="invoice-total">
                      Total seleccionado: <span id="totalAmount">$0.00</span>
                    </div>
                    <button type="submit" class="btn btn-primary" id="invoiceButton" disabled>
                      <i class="fas fa-file-invoice me-2"></i> Facturar selección
                    </button>
                  </div>
                </form>
              <?php else: ?>
                <div class="no-orders">
                  <i class="fas fa-file-invoice fa-3x mb-3"></i>
                  <h3>No tienes compras pendientes por facturar</h3>
                  <p>Todas tus compras ya han sido facturadas o aún no has realizado ninguna compra.</p>
                  <a href="../index.php" class="btn btn-primary mt-3">Ir a comprar</a>
                </div>
              <?php endif; ?>
            </div>
          </div>
          
          <!-- Pestaña de compras facturadas -->
          <div class="tab-pane fade" id="invoiced" role="tabpanel" aria-labelledby="invoiced-tab">
            <div class="invoice-container">
              <div class="invoice-header">
                <div class="invoice-title">Compras facturadas</div>
                <div class="invoice-subtitle">Historial de facturas emitidas</div>
              </div>
              
              <?php if (count($facturas) > 0): ?>
                <?php foreach ($facturas as $factura): ?>
                  <div class="invoice-card">
                    <div class="invoice-card-header">
                      <div class="invoice-card-title">
                        Factura #<?php echo str_pad($factura['id_factura'], 4, '0', STR_PAD_LEFT); ?>
                      </div>
                      <div class="invoice-card-date">
                        Fecha: <?php echo date('d/m/Y', strtotime($factura['fecha_factura'])); ?>
                      </div>
                    </div>
                    
                    <div class="invoice-card-content">
                      <p>Compras incluidas:</p>
                      <ul>
                        <?php foreach ($factura['compras'] as $compra): ?>
                          <li>
                            Compra #<?php echo str_pad($compra['id_compra'], 4, '0', STR_PAD_LEFT); ?> - 
                            <?php echo date('d/m/Y', strtotime($compra['fecha_compra'])); ?> - 
                            $<?php echo number_format($compra['total'], 2); ?>
                          </li>
                        <?php endforeach; ?>
                      </ul>
                    </div>
                    
                    <div class="invoice-card-footer">
                      <div class="invoice-card-total">
                        Total: $<?php echo number_format($factura['total'], 2); ?>
                      </div>
                    </div>
                  </div>
                <?php endforeach; ?>
              <?php else: ?>
                <div class="no-orders">
                  <i class="fas fa-file-invoice fa-3x mb-3"></i>
                  <h3>No tienes facturas emitidas</h3>
                  <p>Aún no has facturado ninguna de tus compras.</p>
                </div>
              <?php endif; ?>
            </div>
          </div>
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
          <a href="facturar-compras.php" class="account-menu-item active">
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
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const selectAllCheckbox = document.getElementById('selectAll');
      const orderCheckboxes = document.querySelectorAll('.order-checkbox');
      const totalAmountSpan = document.getElementById('totalAmount');
      const invoiceButton = document.getElementById('invoiceButton');
      
      // Función para actualizar el total seleccionado
      function updateTotal() {
        let total = 0;
        let selectedCount = 0;
        
        orderCheckboxes.forEach(function(checkbox) {
          if (checkbox.checked) {
            total += parseFloat(checkbox.getAttribute('data-total'));
            selectedCount++;
          }
        });
        
        totalAmountSpan.textContent = '$' + total.toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
        invoiceButton.disabled = selectedCount === 0;
      }
      
      // Evento para el checkbox "Seleccionar todos"
      if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function() {
          orderCheckboxes.forEach(function(checkbox) {
            checkbox.checked = selectAllCheckbox.checked;
          });
          updateTotal();
        });
      }
      
      // Eventos para los checkboxes individuales
      orderCheckboxes.forEach(function(checkbox) {
        checkbox.addEventListener('change', function() {
          updateTotal();
          
          // Actualizar el estado del checkbox "Seleccionar todos"
          if (selectAllCheckbox) {
            let allChecked = true;
            orderCheckboxes.forEach(function(cb) {
              if (!cb.checked) {
                allChecked = false;
              }
            });
            selectAllCheckbox.checked = allChecked;
          }
        });
      });
    });
  </script>
</body>
</html>
